<?php

namespace Tests\Feature;

use Appolo\Cms\Filament\Pages\Configuration\Liaisons;
use Appolo\Cms\Filament\Resources\Demandes\Pages\ManageDemandes;
use Appolo\Cms\Gestion\EnvoiAppli;
use Appolo\Cms\Mail\DemandeRecue;
use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Models\User;
use Appolo\Cms\Paquet\Portable;
use Appolo\Cms\Paquet\References;
use Appolo\Cms\Support\AntiSpam;
use Appolo\Cms\Support\Integrations;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** Destination « appli » des formulaires : envoi signé et structuré vers l'application reliée, en plus de Gestion. */
class EnvoiAppliTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['cms.gestion.url' => 'https://gestion.test/prospects/appolo', 'cms.gestion.secret' => 'secret-gestion', 'cms.demandes_destinataires' => ['equipe@appolo.test']]);
        Setting::put(['appli_url' => 'https://app.test/integrations/demandes', 'appli_nom' => 'Portail']);
        Integrations::enregistrerSecret('appli_secret', 'secret-appli');
        Mail::fake();
        Page::create(['title' => 'Démo', 'slug' => 'demo', 'status' => 'publiee', 'published_at' => now(),
            'blocks' => [['type' => 'formulaire', 'data' => ['type' => 'demo', 'options' => [],
                'champs' => [['libelle' => 'Adhérents', 'type' => 'nombre', 'obligatoire' => true]]]]]]);
    }

    private function envoyer(): void
    {
        $this->from('/demo')->post('/formulaires/demo', [
            'prenom' => 'Camille', 'nom' => 'Martin', 'email' => 'camille@orthez.test', 'telephone' => '05 47 00 00 00',
            'societe' => 'Union commerciale d\'Orthez', 'extra_adherents' => '45', 'message' => 'Bonjour', 'consentement' => '1',
            'origine' => 'http://localhost/tarifs', 'jeton' => AntiSpam::jeton(now()->subSeconds(30)->timestamp),
            'page' => Page::where('path', '/demo')->value('id'), 'bloc' => 0,
        ]);
    }

    public function test_la_demande_part_signee_vers_l_appli_et_vers_gestion(): void
    {
        Http::fake(['app.test/*' => Http::response(['id' => 'lead-7'], 201), 'gestion.test/*' => Http::response(['id' => 42], 201)]);

        $this->envoyer();

        $d = Demande::sole();
        $this->assertSame(['envoyee', 'lead-7', 1, 'envoyee'], [$d->appli_status, $d->appli_reference, $d->appli_attempts, $d->gestion_status]);
        Http::assertSent(function (ClientRequest $r) use ($d) {
            if (! str_starts_with($r->url(), 'https://app.test/')) {
                return false;
            }
            $time = $r->header('X-Appolo-Timestamp')[0];
            $body = json_decode($r->body(), true);

            return $r->header('X-Appolo-Signature')[0] === 'sha256='.hash_hmac('sha256', $time.'.'.$r->body(), 'secret-appli')
                && $r->header('X-Appolo-Demande')[0] === 'localhost/'.$d->id
                && $body['format'] === 'appolo-cms/demande-1' && $body['type'] === 'demo'
                && $body['contact'] === ['prenom' => 'Camille', 'nom' => 'Martin', 'email' => 'camille@orthez.test', 'telephone' => '05 47 00 00 00',
                    'societe' => 'Union commerciale d\'Orthez', 'fonction' => null]
                && $body['details'] === ['Adhérents' => '45'] && $body['page'] === rtrim(config('app.url'), '/').'/demo' && $body['origine'] === '/tarifs';
        });
        Http::assertSentCount(2);
        Mail::assertNothingSent();
    }

    public function test_appli_seule_suffit_sinon_secours_puis_renvoi(): void
    {
        config(['cms.gestion.url' => null]);
        Http::fakeSequence('app.test/*')->push('Panne', 503)->push(['id' => 8], 200);

        $this->envoyer();
        $d = Demande::sole();
        $this->assertSame(['echec', 'non-configure'], [$d->appli_status, $d->gestion_status]);
        $this->assertStringContainsString('Réponse 503', $d->appli_error);
        Mail::assertSent(DemandeRecue::class); // personne n'a pris la demande : copie de secours

        $this->travel(2)->minutes();
        $this->artisan('cms:renvoyer-demandes')->expectsOutputToContain('Application reliée : 1 demande(s) envoyée(s) sur 1')->assertSuccessful();
        $d->refresh();
        $this->assertSame(['envoyee', '8', 2], [$d->appli_status, $d->appli_reference, $d->appli_attempts]);
        Http::assertSent(fn (ClientRequest $r) => $r->header('X-Appolo-Demande')[0] === 'localhost/'.$d->id);
    }

    public function test_appli_acceptee_et_gestion_absente_pas_de_secours(): void
    {
        config(['cms.gestion.url' => null]);
        Http::fake(['app.test/*' => Http::response(['id' => 1], 201)]);
        $this->envoyer();
        Mail::assertNothingSent();
    }

    public function test_sans_appli_rien_ne_change(): void
    {
        Setting::put(['appli_url' => null]);
        Http::fake(['gestion.test/*' => Http::response(['id' => 42], 201)]);
        $this->envoyer();
        $this->assertNull(Demande::sole()->appli_status);
        Http::assertSentCount(1);
    }

    public function test_reglages_jamais_exportes_et_ecrans(): void
    {
        $reglages = Portable::reglages(References::pourExport());
        foreach (['appli_url', 'appli_nom', 'appli_secret'] as $cle) {
            $this->assertArrayNotHasKey($cle, $reglages);
        }
        $this->assertNotSame('secret-appli', Setting::get('appli_secret'), 'secret chiffré en base');

        // Demande créée sans passer par le formulaire : en test, l'envoi « après la réponse » se rejouerait à chaque
        // requête Livewire suivante (les rappels de fin de requête restent sur l'application de test).
        Http::fakeSequence('app.test/*')->push('Panne', 500)->push(['id' => 3], 201);
        $d = Demande::create(['type' => 'demo', 'prenom' => 'Camille', 'nom' => 'Martin', 'email' => 'camille@orthez.test', 'societe' => 'Union']);
        $this->assertFalse(app(EnvoiAppli::class)->push($d));
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(ManageDemandes::class)->assertSee('Portail')->assertSee('En attente (échec)');
        Livewire::test(ManageDemandes::class)->assertTableActionVisible('renvoyerAppli', Demande::sole())
            ->callTableAction('renvoyerAppli', Demande::sole())->assertHasNoTableActionErrors();
        $this->assertSame('envoyee', Demande::sole()->appli_status);

        Livewire::test(Liaisons::class)->set('data.appli_url', 'http://app.test/x')->call('save')->assertHasErrors(['data.appli_url']);
        Livewire::test(Liaisons::class)->set('data.appli_url', 'https://app.test/y')->call('save')->assertHasNoErrors();
        $this->assertSame('https://app.test/y', Setting::get('appli_url'));
        $this->assertSame('secret-appli', Integrations::appliSecret(), 'secret gardé quand le champ reste vide');
    }
}
