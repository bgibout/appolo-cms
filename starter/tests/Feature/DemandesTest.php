<?php

namespace Tests\Feature;

use Appolo\Cms\Filament\Resources\Demandes\Pages\ManageDemandes;
use Appolo\Cms\Mail\DemandeRecue;
use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Models\User;
use Appolo\Cms\Support\AntiSpam;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** Formulaires de démo, de devis et de contact : enregistrement, anti-spam, envoi signé vers APPOLO Gestion, secours par e-mail. */
class DemandesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['cms.gestion.url' => 'https://gestion.test/prospects/appolo', 'cms.gestion.secret' => 'secret-de-test', 'cms.gestion.source' => 'exemple.fr', 'cms.demandes_destinataires' => ['equipe@appolo.test']]);
        Mail::fake();

        $demo = Page::create(['title' => 'Démo', 'slug' => 'demo', 'status' => 'publiee', 'published_at' => now(),
            'blocks' => [['type' => 'formulaire', 'data' => self::DEMO]]]);
        Page::create(['title' => 'Merci', 'slug' => 'merci', 'parent_id' => $demo->id, 'status' => 'publiee', 'published_at' => now(), 'blocks' => []]);
        Page::create(['title' => 'Devis', 'slug' => 'devis', 'status' => 'publiee', 'published_at' => now(),
            'blocks' => [['type' => 'formulaire', 'data' => self::DEVIS]]]);
    }

    /** Démo : étapes et champs complémentaires réglés dans le bloc. */
    private const DEMO = ['type' => 'demo', 'etapes_titre' => 'Pendant la démo', 'etapes' => ['On crée une campagne.', 'On regarde les statistiques.'],
        'champs' => [
            ['libelle' => 'Secteur', 'type' => 'liste', 'obligatoire' => false, 'choix' => ['Commerces et unions commerciales', 'Collectivité']],
            ['libelle' => 'Jeu envisagé', 'type' => 'liste', 'obligatoire' => true, 'choix' => ['Jeu à gratter', 'Roulette']],
        ], 'options' => []];

    /** Devis : téléphone facultatif, structure renommée, nombre, mois et case à cocher. */
    private const DEVIS = ['type' => 'devis', 'telephone_obligatoire' => false, 'libelle_societe' => 'Votre commune',
        'champs' => [
            ['libelle' => 'Campagnes prévues par an', 'type' => 'nombre', 'obligatoire' => true],
            ['libelle' => 'Premier jeu', 'type' => 'mois', 'obligatoire' => false],
            ['libelle' => 'Déjà client', 'type' => 'case', 'obligatoire' => false],
            ['libelle' => 'Supports', 'type' => 'cases', 'obligatoire' => false, 'choix' => ['Affiches', 'Écrans', 'Réseaux sociaux']],
        ], 'options' => []];

    /** Champs d'un envoi depuis le bloc de rang 0 de la page donnée. */
    private function depuis(string $path): array
    {
        return ['page' => Page::where('path', $path)->value('id'), 'bloc' => 0];
    }

    private function demo(array $champs = []): array
    {
        return $champs + [
            'prenom' => 'Camille', 'nom' => 'Martin', 'email' => 'camille@union-orthez.test', 'telephone' => '05 47 00 00 00',
            'societe' => 'Union commerciale d\'Orthez', 'extra_secteur' => 'Commerces et unions commerciales', 'extra_jeu_envisage' => 'Jeu à gratter',
            'message' => 'Jeu de Noël pour 30 commerces du centre-ville.', 'consentement' => '1', 'origine' => 'http://localhost/tarifs', 'bouton' => 'Demander une démo · /tarifs',
            'jeton' => AntiSpam::jeton(now()->subSeconds(30)->timestamp),
        ] + $this->depuis('/demo');
    }

    public function test_le_formulaire_s_affiche_avec_son_anti_spam(): void
    {
        $this->get('/demo')->assertOk()->assertSee('action="'.route('demandes.store', 'demo').'"', false)
            ->assertSee('name="site_web"', false)->assertSee('name="jeton"', false)->assertDontSee('disabled title=', false)
            ->assertSee('name="extra_jeu_envisage"', false)->assertSee('<option value="Roulette"', false)->assertSee('Pendant la démo')
            ->assertSee('On regarde les statistiques.')->assertSee('name="bloc" value="0"', false);
        $this->get('/devis')->assertOk()->assertSee('name="extra_campagnes_prevues_par_an"', false)->assertSee('type="month"', false)
            ->assertSee('Votre commune')->assertSee('Téléphone (facultatif)')->assertDontSee('name="extra_jeu_envisage"', false)
            ->assertSee('name="extra_supports[]" value="Réseaux sociaux"', false);
    }

    public function test_une_demande_de_demo_part_dans_gestion_signee(): void
    {
        Http::fake(['gestion.test/*' => Http::response(['id' => 42, 'status' => 'created'], 201)]);

        $this->from('/demo')->post('/formulaires/demo', $this->demo())->assertRedirect('/demo/merci');

        $demande = Demande::sole();
        $this->assertSame(['envoyee', 42, '/demo', '/tarifs'], [$demande->gestion_status, $demande->gestion_opportunity_id, $demande->page_source, $demande->origine]);
        Http::assertSent(function (ClientRequest $request) {
            $time = $request->header('X-Appolo-Timestamp')[0];
            $body = json_decode($request->body(), true);

            return $request->header('X-Appolo-Signature')[0] === 'sha256='.hash_hmac('sha256', $time.'.'.$request->body(), 'secret-de-test')
                && $body['source'] === 'exemple.fr' && $body['subject'] === 'Démo Exemple' && $body['name'] === 'Camille Martin'
                && $body['company'] === 'Union commerciale d\'Orthez' && str_contains($body['message'], 'Jeu envisagé : Jeu à gratter')
                && str_contains($body['message'], 'Secteur : Commerces et unions commerciales') && str_contains($body['message'], 'Demande de démo Exemple.')
                && str_contains($body['message'], 'Bouton cliqué : Demander une démo · /tarifs') && str_contains($body['message'], '30 commerces');
        });
        Mail::assertNothingSent();
    }

    public function test_demande_de_devis_et_confirmation_sur_place_sans_page_merci(): void
    {
        Http::fake(['gestion.test/*' => Http::response(['id' => 7], 201)]);

        $this->from('/devis')->post('/formulaires/devis', $this->demo(['telephone' => null, 'extra_campagnes_prevues_par_an' => 6, 'extra_premier_jeu' => '2027-03', 'extra_deja_client' => '1', 'extra_supports' => ['Réseaux sociaux', 'Affiches']] + $this->depuis('/devis')))
            ->assertRedirect('/devis#formulaire')->assertSessionHas('demande_envoyee', 'devis');

        // Seuls les champs du bloc Devis sont gardés : ceux de la démo, envoyés en trop, sont ignorés.
        $this->assertSame(['Campagnes prévues par an' => '6', 'Premier jeu' => 'mars 2027', 'Déjà client' => 'Oui', 'Supports' => 'Affiches, Réseaux sociaux'], Demande::sole()->details,
            'plusieurs cases : dans l\'ordre des choix');
        Http::assertSent(fn (ClientRequest $r) => json_decode($r->body(), true)['subject'] === 'Devis Exemple'
            && str_contains(json_decode($r->body(), true)['message'], 'Campagnes prévues par an : 6')
            && str_contains(json_decode($r->body(), true)['message'], 'Premier jeu : mars 2027'));
        $this->get('/devis')->assertSee('votre demande est bien reçue');
    }

    public function test_prise_de_contact_structure_facultative_et_message_obligatoire(): void
    {
        Http::fake(['gestion.test/*' => Http::response(['id' => 9], 201)]);
        Page::create(['title' => 'Contact', 'slug' => 'contact', 'status' => 'publiee', 'published_at' => now(),
            'blocks' => [['type' => 'formulaire', 'data' => ['type' => 'contact', 'options' => []]]]]);

        $this->get('/contact')->assertOk()->assertSee('Nous écrire</h1>', false)->assertSee('Structure (facultatif)')
            ->assertSee('Téléphone (facultatif)')->assertSee('Envoyer mon message')->assertSee('action="'.route('demandes.store', 'contact').'"', false);

        $envoi = fn (array $champs) => $this->from('/contact')->post('/formulaires/contact', $champs + [
            'prenom' => 'Lou', 'nom' => 'Durand', 'email' => 'lou@exemple.test', 'consentement' => '1',
            'jeton' => AntiSpam::jeton(now()->subSeconds(30)->timestamp),
        ] + $this->depuis('/contact'));

        $envoi(['message' => ''])->assertSessionHasErrors(['message' => 'Écrivez-nous quelques mots.'])->assertSessionDoesntHaveErrors(['societe', 'telephone']);
        $envoi(['message' => 'Bonjour, une question sur vos tarifs.'])->assertRedirect('/contact#formulaire')->assertSessionHas('demande_envoyee', 'contact');

        $this->assertSame(['contact', null], [Demande::sole()->type, Demande::sole()->societe]);
        Http::assertSent(fn (ClientRequest $r) => json_decode($r->body(), true)['subject'] === 'Contact Exemple'
            && str_starts_with(json_decode($r->body(), true)['message'], 'Prise de contact Exemple.')
            && ! array_key_exists('company', json_decode($r->body(), true)));
    }

    public function test_choix_preselectionne_message_replie_et_consentement_regle(): void
    {
        $page = Page::where('path', '/demo')->sole();
        $data = self::DEMO;
        $data['champs'][1]['defaut'] = 'Roulette';
        $data['champs'][0]['defaut'] = 'Inconnu';
        $page->update(['blocks' => [['type' => 'formulaire', 'data' => $data + ['message_replie' => true, 'sans_mention_facultatif' => true]]]]);
        Setting::put(['formulaires_consentement' => 'J\'accepte, comme expliqué dans la page Confidentialité.']);

        $html = $this->get('/demo')->assertOk()->assertSee('<option value="Roulette" selected>', false)
            ->assertSee('<details', false)->assertSee('Ajouter une précision')->assertDontSee('Secteur (facultatif)')
            ->assertSee('comme expliqué dans la page <a', false)->getContent();
        // Un défaut absent des choix est ignoré : la liste garde « Choisir… ».
        $this->assertSame(1, substr_count($html, 'Choisir…'));
    }

    public function test_lien_sous_les_etapes_exemple_de_message_et_nombre_propose(): void
    {
        $page = Page::where('path', '/demo')->sole();
        $data = self::DEMO;
        $data['champs'][] = ['libelle' => 'Campagnes par an', 'type' => 'nombre', 'defaut' => '4'];
        $data['champs'][] = ['libelle' => 'Écrans', 'type' => 'nombre', 'defaut' => 'beaucoup'];
        $page->update(['blocks' => [['type' => 'formulaire', 'data' => $data + ['etapes' => ['Une étape.'], 'lien_libelle' => 'Plutôt un devis ?', 'lien_url' => '/devis', 'exemple_message' => 'Par exemple : jeu de Noël']]]]);
        Setting::put(['raison_sociale' => 'APPOLO', 'formulaires_consentement' => null]);

        $html = $this->get('/demo')->assertOk()->assertSee('<p class="next-l"><a href="/devis">Plutôt un devis ?</a></p>', false)
            ->assertSee('placeholder="Par exemple : jeu de Noël"', false)
            ->assertSee('J\'accepte qu&#039;APPOLO utilise', false)->getContent();
        $this->assertMatchesRegularExpression('~name="extra_campagnes_par_an" type="number"[^>]*value="4"~', $html);
        // Une valeur proposée qui n'est pas un nombre est ignorée.
        $this->assertMatchesRegularExpression('~name="extra_ecrans" type="number"[^>]*value=""~', $html);

        // Une adresse qui n'est ni un chemin ni une adresse web ne donne pas de lien.
        $page->update(['blocks' => [['type' => 'formulaire', 'data' => $data + ['lien_libelle' => 'Piège', 'lien_url' => 'javascript:alert(1)']]]]);
        Setting::put(['raison_sociale' => 'Mon-GE']);
        $this->get('/demo')->assertOk()->assertDontSee('Piège')->assertSee('J\'accepte que Mon-GE utilise', false);
    }

    public function test_champs_obligatoires(): void
    {
        $this->from('/demo')->post('/formulaires/demo', $this->demo(['telephone' => '', 'consentement' => null, 'email' => 'pas-un-email']))
            ->assertRedirect('/demo')->assertSessionHasErrors(['telephone', 'consentement', 'email']);
        $this->from('/demo')->post('/formulaires/demo', $this->demo(['extra_jeu_envisage' => 'Morpion', 'extra_secteur' => 'Autre chose']))
            ->assertSessionHasErrors(['extra_jeu_envisage', 'extra_secteur']);
        $this->from('/devis')->post('/formulaires/devis', $this->demo(['extra_premier_jeu' => 'mars', 'extra_campagnes_prevues_par_an' => null, 'extra_supports' => ['Télévision']] + $this->depuis('/devis')))
            ->assertSessionHasErrors(['extra_premier_jeu', 'extra_campagnes_prevues_par_an', 'extra_supports.0'])->assertSessionDoesntHaveErrors('telephone');
        $this->assertSame(0, Demande::count());
    }

    public function test_robots_ecartes_sans_enregistrement(): void
    {
        Http::fake();
        Log::spy();
        $this->withoutMiddleware(ThrottleRequests::class);
        $sans = $this->demo();
        unset($sans['jeton']);

        foreach ([
            'champ-piege' => $this->demo(['site_web' => 'http://spam.test']),
            'jeton-absent' => $sans,
            'trop-rapide' => $this->demo(['jeton' => AntiSpam::jeton(now()->subSecond()->timestamp)]),
            'alphabet' => $this->demo(['message' => 'Привет, лучшие цены']),
            'liens' => $this->demo(['nom' => 'https://spam.test']),
        ] + ['falsifie' => $this->demo(['jeton' => 'invalide']), 'trois-liens' => $this->demo(['message' => 'http://a.test www.b.test https://c.test'])] as $cas => $donnees) {
            $this->from('/demo')->post('/formulaires/demo', $donnees)->assertRedirect('/demo/merci');
        }

        $this->assertSame(0, Demande::count());
        Http::assertNothingSent();
        Log::shouldHaveReceived('info')->times(7)->withArgs(fn ($message, $contexte) => str_contains($message, 'écarté comme indésirable')
            && array_keys($contexte) === ['motif'] && in_array($contexte['motif'], ['champ-piege', 'jeton-absent', 'trop-rapide', 'alphabet', 'liens'], true));
    }

    public function test_un_message_francais_avec_accents_et_un_lien_passe(): void
    {
        Http::fake(['gestion.test/*' => Http::response(['id' => 3], 201)]);

        $this->from('/demo')->post('/formulaires/demo', $this->demo(['prenom' => 'Hélène', 'nom' => 'Lefèvre-Çağan',
            'message' => 'Bonjour, nous préparons la braderie d\'été ; notre site : https://www.union-orthez.test. Merci !']))->assertRedirect('/demo/merci');

        $this->assertSame('Hélène', Demande::sole()->prenom);
    }

    public function test_gestion_en_echec_e_mail_de_secours_puis_renvoi(): void
    {
        Http::fakeSequence('gestion.test/*')->push('Erreur', 500)->push(['id' => 9], 201);

        $this->from('/demo')->post('/formulaires/demo', $this->demo())->assertRedirect('/demo/merci');

        $demande = Demande::sole();
        $this->assertSame('echec', $demande->gestion_status);
        Mail::assertSent(DemandeRecue::class, fn (DemandeRecue $m) => $m->hasTo('equipe@appolo.test') && $m->hasReplyTo('camille@union-orthez.test'));

        $this->travel(2)->minutes();
        $this->artisan('cms:renvoyer-demandes')->expectsOutputToContain('1 demande(s) envoyée(s) sur 1')->assertSuccessful();
        $this->assertSame(['envoyee', 9, 2], [$demande->fresh()->gestion_status, $demande->fresh()->gestion_opportunity_id, $demande->fresh()->gestion_attempts]);
    }

    public function test_gestion_non_configure_e_mail_de_secours(): void
    {
        config(['cms.gestion.url' => null]);
        Http::fake();

        $this->from('/demo')->post('/formulaires/demo', $this->demo());

        $this->assertSame('non-configure', Demande::sole()->gestion_status);
        Mail::assertSent(DemandeRecue::class);
        Http::assertNothingSent();
    }

    public function test_demandes_de_plus_de_trois_ans_supprimees(): void
    {
        Http::fake(['gestion.test/*' => Http::response(['id' => 1], 201)]);
        $this->from('/demo')->post('/formulaires/demo', $this->demo());
        Demande::query()->update(['created_at' => now()->subYears(3)->subDay()]);

        $this->artisan('model:prune', ['--model' => [Demande::class]])->assertSuccessful();
        $this->assertSame(0, Demande::count());
    }

    /** Une demande indésirable se supprime depuis l'admin, une par une ou en lot. */
    public function test_supprimer_des_demandes_depuis_l_admin(): void
    {
        $this->actingAs(User::factory()->create());
        $creer = fn (string $email) => Demande::create(['type' => 'contact', 'prenom' => 'Spam', 'nom' => 'Bot', 'societe' => 'Spam', 'email' => $email, 'message' => 'Achetez']);
        [$a, $b, $c] = [$creer('a@spam.test'), $creer('b@spam.test'), $creer('c@spam.test')];

        Livewire::test(ManageDemandes::class)
            ->callAction(TestAction::make('delete')->table($a))
            ->callTableBulkAction('delete', [$b, $c]);

        $this->assertSame(0, Demande::count());
    }
}
