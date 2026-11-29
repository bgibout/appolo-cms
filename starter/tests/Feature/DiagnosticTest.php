<?php

namespace Tests\Feature;

use Appolo\Cms\Diagnostic\AdressePublique;
use Appolo\Cms\Diagnostic\Analyse;
use Appolo\Cms\Mail\RapportDiagnostic;
use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Diagnostic;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\AntiSpam;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Diagnostic offert : garde-fous d'adresse, analyse, score et priorités, page de résultat, rapport par e-mail, demande vers Gestion. */
class DiagnosticTest extends TestCase
{
    use RefreshDatabase;

    private const SITE_SOIGNE = '<!doctype html><html lang="fr"><head><meta name="viewport" content="width=device-width, initial-scale=1">'
        .'<title>Boulangerie Martin, pain au levain à Orthez</title><meta name="description" content="Boulangerie artisanale à Orthez : pain au levain, viennoiseries et gâteaux de fête, ouverte du mardi au dimanche.">'
        .'<link rel="canonical" href="https://www.exemple.fr/"><meta property="og:title" content="Boulangerie Martin"><meta property="og:image" content="https://www.exemple.fr/og.jpg">'
        .'<script type="application/ld+json">{"@type":"Bakery"}</script></head><body><h1>Boulangerie Martin</h1><img src="a.jpg" alt="Pain"></body></html>';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['cms.gestion.url' => 'https://gestion.test/prospects/appolo', 'cms.gestion.secret' => 'secret-de-test', 'cms.demandes_destinataires' => ['equipe@appolo.test']]);
        Setting::put(['diagnostic_actif' => true]);
        Mail::fake();
        AdressePublique::$resolveur = fn (string $hote) => match ($hote) {
            'www.exemple.fr', 'exemple.fr' => ['93.184.216.34'],
            'intranet.exemple.fr' => ['10.0.0.12'],
            default => [],
        };
        Page::create(['title' => 'Diagnostic', 'slug' => 'diagnostic', 'status' => 'publiee', 'published_at' => now(),
            'blocks' => [['type' => 'diagnostic', 'data' => \Appolo\Cms\Blocks\Diagnostic::sample() + ['options' => []]]]]);
        Page::create(['title' => 'Politique de confidentialité', 'slug' => 'politique-de-confidentialite', 'status' => 'publiee', 'published_at' => now(), 'blocks' => []]);
    }

    protected function tearDown(): void
    {
        AdressePublique::$resolveur = null;
        parent::tearDown();
    }

    /** Site, robots.txt, plan du site, http → https, PageSpeed et Gestion simulés. */
    private function simuler(string $html = self::SITE_SOIGNE, int $mobile = 92, array $site = []): void
    {
        $psi = fn (int $score) => Http::response(['lighthouseResult' => ['categories' => ['performance' => ['score' => $score / 100]],
            'audits' => ['largest-contentful-paint' => ['numericValue' => 1800], 'cumulative-layout-shift' => ['numericValue' => 0.02], 'total-blocking-time' => ['numericValue' => 90]]]]);
        Http::fake($site + [
            'https://www.googleapis.com/pagespeedonline/*' => Http::sequence()->pushResponse($psi($mobile))->pushResponse($psi(98))->whenEmpty($psi(98)),
            'gestion.test/*' => Http::response(['id' => 77], 201),
            'https://www.exemple.fr/robots.txt' => Http::response("User-agent: *\nDisallow: /admin\nSitemap: https://www.exemple.fr/sitemap.xml"),
            'http://www.exemple.fr/' => Http::response('', 301, ['Location' => 'https://www.exemple.fr/']),
            'https://www.exemple.fr/' => Http::response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']),
        ]);
    }

    private function envoi(array $champs = []): array
    {
        return $champs + ['site' => 'www.exemple.fr', 'prenom' => 'Camille', 'nom' => 'Martin', 'email' => 'camille@exemple.test',
            'telephone' => '05 59 00 00 00', 'consentement' => '1', 'jeton' => AntiSpam::jeton(now()->subSeconds(30)->timestamp)];
    }

    public function test_le_bloc_affiche_le_formulaire(): void
    {
        $this->get('/diagnostic')->assertOk()->assertSee('action="'.route('diagnostics.store').'"', false)->assertSee('name="site"', false)
            ->assertSee('name="site_web"', false)->assertSee('Ce que nous regardons')->assertSee('href="/politique-de-confidentialite"', false);
    }

    public function test_adresses_internes_ou_invalides_refusees(): void
    {
        Http::fake();
        $this->withoutMiddleware(ThrottleRequests::class);
        foreach (['intranet.exemple.fr', 'http://127.0.0.1/', 'http://169.254.169.254/latest', 'https://www.exemple.fr:8443/', 'pas une adresse', 'inconnu.exemple.fr'] as $site) {
            $this->from('/diagnostic')->post('/diagnostic-offert', $this->envoi(['site' => $site]))->assertRedirect('/diagnostic')->assertSessionHasErrors('site');
        }
        $this->assertSame(0, Diagnostic::count());
        Http::assertNothingSent();
    }

    public function test_diagnostic_complet_rapport_et_demande_dans_gestion(): void
    {
        $this->simuler();
        $reponse = $this->from('/diagnostic')->post('/diagnostic-offert', $this->envoi());

        $d = Diagnostic::sole();
        $reponse->assertRedirect(route('diagnostics.show', $d->uuid));
        $this->assertSame('termine', $d->statut);
        $this->assertSame('https://www.exemple.fr/', $d->url_finale);
        $this->assertGreaterThanOrEqual(90, $d->score);
        $this->assertTrue($d->resultats['mesure_google']);
        $this->assertSame('ok', collect($d->controles())->firstWhere('cle', 'redirection')['statut']);

        Mail::assertSent(RapportDiagnostic::class, fn (RapportDiagnostic $m) => $m->hasTo('camille@exemple.test') && $m->hasReplyTo('equipe@appolo.test'));
        $demande = Demande::sole();
        $this->assertSame('diagnostic', $demande->type);
        $this->assertSame($demande->id, $d->demande_id);
        $this->assertSame('envoyee', $demande->gestion_status);
        Http::assertSent(fn (ClientRequest $r) => str_contains($r->url(), 'gestion.test') && json_decode($r->body(), true)['subject'] === 'Diagnostic Exemple'
            && str_contains(json_decode($r->body(), true)['message'], 'Site analysé : www.exemple.fr') && str_contains(json_decode($r->body(), true)['message'], $d->uuid));

        $this->get(route('diagnostics.show', $d->uuid))->assertOk()->assertSee('www.exemple.fr')->assertSee('Bon état général')
            ->assertSee('<meta name="robots" content="noindex">', false)->assertDontSee('http-equiv="refresh"', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_site_neglige_score_bas_et_trois_priorites(): void
    {
        $this->simuler('<html><head><meta name="robots" content="noindex"></head><body><p>Bienvenue</p><img src="a.jpg"></body></html>', 31,
            ['https://www.exemple.fr/robots.txt' => Http::response('', 404), 'https://www.exemple.fr/sitemap.xml' => Http::response('', 404),
                'http://www.exemple.fr/' => Http::response('<html></html>', 200, ['Content-Type' => 'text/html'])]);
        $this->post('/diagnostic-offert', $this->envoi());

        $d = Diagnostic::sole();
        $this->assertLessThan(50, $d->score);
        $this->assertSame(['indexation', 'mobile', 'perf_mobile'], array_column($d->priorites(), 'cle'));
        $this->get($d->lien())->assertSee('Les trois points à traiter en premier')->assertSee('Visible par Google')->assertSee('À reprendre en priorité');
    }

    public function test_sans_reponse_de_google_le_diagnostic_se_fait_quand_meme(): void
    {
        $this->simuler(site: ['https://www.googleapis.com/pagespeedonline/*' => Http::response(['error' => ['code' => 429]], 429)]);
        $this->post('/diagnostic-offert', $this->envoi());

        $d = Diagnostic::sole();
        $this->assertSame('termine', $d->statut);
        $this->assertFalse($d->resultats['mesure_google']);
        $this->assertNull(collect($d->controles())->firstWhere('cle', 'perf_mobile'));
        $this->get($d->lien())->assertSee('La mesure de vitesse de Google n\'a pas répondu à temps', false);
    }

    public function test_redirection_vers_une_adresse_interne_arrete_l_analyse(): void
    {
        $this->simuler(site: ['https://www.exemple.fr/' => Http::response('', 302, ['Location' => 'http://intranet.exemple.fr/'])]);
        $this->post('/diagnostic-offert', $this->envoi());

        $d = Diagnostic::sole();
        $this->assertSame('echec', $d->statut);
        $this->assertSame('Cette adresse ne peut pas être analysée.', $d->erreur);
        Mail::assertNotSent(RapportDiagnostic::class);
        $this->assertStringContainsString('Analyse impossible', Demande::sole()->details['Résultat']);
        $this->get($d->lien())->assertSee('Cette adresse ne peut pas être analysée.')->assertSee('Revenir au formulaire');
    }

    public function test_page_en_attente_se_recharge_seule(): void
    {
        $d = Diagnostic::create(['url' => 'https://www.exemple.fr/', 'prenom' => 'Camille', 'nom' => 'Martin', 'email' => 'camille@exemple.test']);
        $this->get($d->lien())->assertOk()->assertSee('Analyse en cours')->assertSee('<meta http-equiv="refresh" content="4">', false);

        $d->forceFill(['created_at' => now()->subMinutes(10)])->save();
        $this->get($d->lien())->assertOk()->assertDontSee('Analyse en cours')->assertDontSee('http-equiv="refresh"', false);
        $this->get('/diagnostic/resultat/'.Str::uuid())->assertNotFound();
    }

    public function test_limite_par_e_mail_et_anti_spam(): void
    {
        $this->simuler();
        Setting::put(['diagnostic_par_email' => 2]);
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->post('/diagnostic-offert', $this->envoi())->assertSessionHasNoErrors();
        $this->post('/diagnostic-offert', $this->envoi(['email' => 'CAMILLE@exemple.test']))->assertSessionHasNoErrors();
        $this->from('/diagnostic')->post('/diagnostic-offert', $this->envoi())->assertSessionHasErrors('email');
        $this->post('/diagnostic-offert', $this->envoi(['email' => 'autre@exemple.test', 'site_web' => 'http://spam.test']));
        $this->assertSame(2, Diagnostic::count());
    }

    public function test_score_et_priorites(): void
    {
        $analyse = app(Analyse::class);
        $c = fn (string $cle, string $statut, int $poids, float $note) => compact('cle', 'statut', 'poids', 'note');
        $controles = [$c('a', 'ok', 2, 1), $c('b', 'late', 3, 0), $c('c', 'soon', 1, 0.5), $c('d', 'soon', 4, 0.5), $c('e', 'late', 1, 0)];
        $this->assertSame(41, $analyse->score($controles));
        $this->assertSame(['b', 'd', 'e'], array_column($analyse->priorites($controles), 'cle'));
    }

    public function test_normalisation_des_adresses(): void
    {
        $this->assertSame('https://exemple.fr/', AdressePublique::normaliser(' exemple.fr '));
        $this->assertSame('http://www.exemple.fr/tarifs?x=1', AdressePublique::normaliser('HTTP://www.Exemple.fr/tarifs?x=1'));
        $this->assertNull(AdressePublique::normaliser('https://user:mdp@exemple.fr'));
        $this->assertNull(AdressePublique::normaliser('javascript:alert(1)'));
        $this->assertNull(AdressePublique::normaliser('exemple'));
    }

    public function test_diagnostics_de_plus_d_un_an_supprimes(): void
    {
        $vieux = Diagnostic::create(['url' => 'https://www.exemple.fr/', 'prenom' => 'A', 'nom' => 'B', 'email' => 'a@b.test']);
        $vieux->forceFill(['created_at' => now()->subMonths(13)])->save();
        Diagnostic::create(['url' => 'https://www.exemple.fr/', 'prenom' => 'A', 'nom' => 'B', 'email' => 'a@b.test']);
        $this->artisan('model:prune', ['--model' => [Diagnostic::class]])->assertSuccessful();
        $this->assertSame(1, Diagnostic::count());
    }

    public function test_le_formulaire_de_demande_ne_propose_pas_le_diagnostic(): void
    {
        $this->assertArrayNotHasKey('diagnostic', Demande::FORMULAIRES);
        $this->assertContains($this->post('/formulaires/diagnostic', [])->status(), [404, 405]);
    }
}
