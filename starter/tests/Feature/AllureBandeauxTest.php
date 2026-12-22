<?php

namespace Tests\Feature;

use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\AntiSpam;
use Appolo\Cms\Support\MediaStore;
use Appolo\Cms\Support\Theme;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Allure « bandeaux », photos de fond, bascule des tarifs, rubrique renommée, avertissement d'arrivée, formulaire court. */
class AllureBandeauxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
        Page::create(['title' => 'Accueil', 'slug' => 'accueil', 'is_home' => true, 'status' => 'publiee', 'published_at' => now(), 'blocks' => []]);
    }

    private function page(string $slug, array $blocs): Page
    {
        return Page::create(['title' => ucfirst($slug), 'slug' => $slug, 'status' => 'publiee', 'published_at' => now(), 'blocks' => $blocs]);
    }

    private function article(array $attrs = []): Guide
    {
        return Guide::create($attrs + ['title' => 'Salon de Pau', 'slug' => 'salon-de-pau', 'categorie' => 'conseils', 'status' => 'publiee', 'published_at' => '2024-06-19 09:00:00',
            'blocks' => [['type' => 'texte', 'data' => ['titre' => null, 'contenu' => '<p>Court.</p><p>Le salon réunit les <strong>professionnels</strong> de l\'emballage pendant deux jours à Pau.</p>', 'options' => []]]]]);
    }

    public function test_prereglage_ecoeco_pose_l_allure_et_la_police(): void
    {
        Setting::put(['theme' => ['preset' => 'ecoeco', 'mode' => 'clair']]);

        $this->get('/')->assertOk()->assertSee('allure-bandeaux', false)->assertSee('open-sans', false);
        $this->assertArrayHasKey('bandeaux', Theme::ALLURES);
        foreach (['open-sans-latin.woff2', 'open-sans-latin-ext.woff2'] as $police) {
            $this->assertFileExists(base_path('../packages/cms/resources/dist/fonts/'.$police));
        }
    }

    public function test_photo_de_fond_et_voile_d_une_section(): void
    {
        $photo = UploadedFile::fake()->image('fond.jpg', 1200, 800);
        $media = MediaStore::create($photo->getPathname(), 'fond.jpg', ['alt' => 'Fond', 'name' => 'Fond']);
        $texte = fn (array $options) => ['type' => 'texte', 'data' => ['titre' => 'Bandeau', 'contenu' => null, 'options' => $options]];
        $this->page('avec', [$texte(['fond' => 'sombre', 'fond_media' => $media->id, 'voile' => 65])]);
        $this->page('sans', [$texte(['fond' => 'sombre'])]);

        $this->get('/avec')->assertOk()->assertSee('fond-photo', false)->assertSee('--voile: 65%', false)->assertSee($media->uuid ?? 'media/', false);
        $this->get('/sans')->assertOk()->assertDontSee('fond-photo', false);
    }

    public function test_bascule_des_tarifs_seulement_avec_deux_series(): void
    {
        $offre = fn (string $nom, ?string $prix, ?string $mention = null) => ['nom' => $nom, 'prix' => $prix, 'mention_prix' => $mention, 'liste' => [], 'ht' => false];
        $data = ['offres' => [$offre('Niveau 1', '96 €')], 'offres_2' => [$offre('Niveau 1', null, 'Paiement annuel seulement')], 'options' => []];
        $this->page('deux', [['type' => 'grille_tarifaire', 'data' => $data + ['onglet_1' => 'Annuel', 'onglet_2' => 'Mensuel']]]);
        $this->page('une', [['type' => 'grille_tarifaire', 'data' => $data]]);

        $this->get('/deux')->assertOk()->assertSee('bascule-choix', false)->assertSee('Mensuel')->assertSee('Paiement annuel seulement')->assertDontSee('Sur devis');
        $this->get('/une')->assertOk()->assertDontSee('bascule-choix', false)->assertDontSee('Paiement annuel seulement');
    }

    public function test_rubrique_des_guides_a_une_autre_adresse(): void
    {
        $this->article();
        $this->get('/guides/salon-de-pau')->assertOk();
        Setting::put(['guides_nom' => 'Actualités', 'guides_chemin' => 'les-actualites', 'guides_titre' => 'Nos actualités']);

        $this->get('/les-actualites')->assertOk()->assertSee('Nos actualités')->assertSee('/les-actualites/salon-de-pau', false);
        $this->get('/les-actualites/salon-de-pau')->assertOk()->assertSee('Actualités')->assertSee('<link rel="canonical" href="'.url('/les-actualites/salon-de-pau').'"', false);
        $this->get('/les-actualites/inconnu')->assertNotFound();
        $this->get('/guides?categorie=conseils')->assertStatus(301)->assertRedirect('/les-actualites?categorie=conseils');
        $this->get('/guides/salon-de-pau')->assertStatus(301)->assertRedirect('/les-actualites/salon-de-pau');

        // Une page du site peut porter la rubrique : ses articles restent servis, et le plan du site ne la cite qu'une fois.
        $this->page('les-actualites', [['type' => 'derniers_guides', 'data' => ['titre' => '', 'nombre' => 24, 'extraits' => true, 'dates' => true, 'sans_lien' => true, 'options' => []]]]);
        $this->get('/les-actualites')->assertOk()->assertSee('Le salon réunit les professionnels')->assertSee('19 juin 2024')->assertDontSee('guides-all', false);
        $this->get('/les-actualites/salon-de-pau')->assertOk();
        $this->assertSame(1, substr_count($this->get('/sitemap.xml')->getContent(), '<loc>'.url('/les-actualites').'</loc>'));
    }

    public function test_adresse_de_rubrique_invalide_garde_guides(): void
    {
        $this->article();
        Setting::put(['guides_chemin' => 'nos actus !']);

        $this->assertSame('/guides', Guide::racine());
        $this->get('/guides/salon-de-pau')->assertOk();
    }

    public function test_avertissement_d_arrivee_seulement_s_il_est_ecrit(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="avertissement"', false);
        Setting::put(['avertissement_texte' => '<p>Adhésion <strong>facultative</strong>.</p><script>alert(1)</script>', 'avertissement_bouton' => 'Compris']);

        $this->get('/')->assertOk()->assertSee('id="avertissement"', false)->assertSee('<strong>facultative</strong>', false)->assertSee('Compris')->assertDontSee('alert(1)', false);
    }

    public function test_animations_seulement_si_le_site_les_active(): void
    {
        $this->page('anime', [
            ['type' => 'hero', 'data' => ['titre' => 'Un *titre*', 'visuel' => 'moitie', 'fleche' => true, 'options' => ['fond' => 'sombre']]],
            ['type' => 'texte', 'data' => ['titre' => 'Fixe', 'contenu' => '<p>Texte</p>', 'options' => ['sans_animation' => true]]],
        ]);
        $this->get('/anime')->assertOk()->assertDontSee('animations.js', false)->assertSee('href="#suite"', false)->assertSee('id="suite"', false)->assertSee('sans-anim', false);
        Setting::put(['animations' => true]);

        // La page arrive entière : c'est le script qui pose l'état de départ, jamais le HTML.
        $this->get('/anime')->assertOk()->assertSee('js/animations.js', false)->assertSee('prefers-reduced-motion', false);
        $this->assertFileExists(base_path('../packages/cms/resources/dist/js/animations.js'));
    }

    public function test_formulaire_court_sans_telephone_ni_structure(): void
    {
        Mail::fake();
        $this->withoutMiddleware(ThrottleRequests::class);
        // « Obligatoire » resté coché ne bloque pas un champ qui n'est plus demandé.
        $page = $this->page('ecrire', [['type' => 'formulaire', 'data' => ['type' => 'contact', 'titre' => 'Écrire', 'telephone_obligatoire' => true, 'societe_obligatoire' => true,
            'sans_telephone' => true, 'sans_societe' => true, 'sans_fonction' => true, 'encart' => '<p>64000 Pau</p>', 'options' => []]]]);

        $this->get('/ecrire')->assertOk()->assertSee('64000 Pau')->assertDontSee('name="telephone"', false)->assertDontSee('name="societe"', false)->assertDontSee('name="fonction"', false);
        $this->post(route('demandes.store', 'contact'), ['prenom' => 'Léa', 'nom' => 'Martin', 'email' => 'lea@example.fr', 'message' => 'Bonjour, une question.', 'consentement' => '1', 'jeton' => AntiSpam::jeton(now()->subSeconds(30)->timestamp), 'page' => $page->id, 'bloc' => 0])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Demande::count());
    }
}
