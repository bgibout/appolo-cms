<?php

namespace Tests\Feature;

use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Models\User;
use Appolo\Cms\Support\MediaStore;
use Appolo\Cms\Support\Texte;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Rubrique Guides, plan du site, robots.txt et données structurées. */
class GuidesSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function guide(array $attrs = []): Guide
    {
        return Guide::create($attrs + [
            'title' => 'Taux de fréquence : calcul', 'slug' => 'taux-de-frequence', 'categorie' => 'regles', 'status' => 'publiee',
            'chapo' => 'Le TF compte les accidents avec arrêt par million d\'heures travaillées.',
            'blocks' => [['type' => 'texte', 'data' => ['titre' => 'La formule', 'contenu' => '<p>TF = accidents × 1 000 000 / heures.</p>', 'options' => []]]],
            'faq' => [['question' => 'Les trajets comptent-ils ?', 'reponse' => 'En général non.']],
        ]);
    }

    public function test_guide_publie_avec_un_seul_h1_faq_et_article(): void
    {
        $guide = $this->guide();

        $html = $this->get('/guides/taux-de-frequence')->assertOk()
            ->assertSee('Le TF compte les accidents')->assertSee('La formule')->assertSee('Les trajets comptent-ils ?')
            ->assertSee('"@type":"Article"', false)->assertSee('"@type":"FAQPage"', false)->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('Demander une démo')->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        // Chaque bloc de données structurées est un JSON valide avec son « @context » (et non une directive Blade compilée).
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $jsons);
        $this->assertNotEmpty($jsons[1]);
        foreach ($jsons[1] as $json) {
            $this->assertSame('https://schema.org', json_decode($json, true, flags: JSON_THROW_ON_ERROR)['@context']);
        }
        $this->assertNotNull($guide->published_at);
        $this->get('/guides')->assertOk()->assertSee('Taux de fréquence : calcul');
    }

    public function test_reperes_du_guide_dans_l_encadre_en_bref(): void
    {
        $this->guide();

        $html = $this->get('/guides/taux-de-frequence')->assertOk()->getContent();
        // Une seule colonne de lecture (textes puis FAQ) ; « En bref » et le sommaire dans la colonne d'à côté.
        $corps = substr($html, strpos($html, 'class="article-corps"'), strpos($html, 'class="article-cote"') - strpos($html, 'class="article-corps"'));
        $cote = substr($html, strpos($html, 'class="article-cote"'), strpos($html, '</aside>') - strpos($html, 'class="article-cote"'));
        $this->assertStringContainsString('La formule', $corps);
        $this->assertStringContainsString('Les trajets comptent-ils ?', $corps);
        $this->assertStringContainsString('<dt>Lecture</dt>', $cote);
        $this->assertStringContainsString('href="#s-questions-frequentes"', $cote);
        $this->assertStringContainsString('class="article avec-encadre"', $html);
        $this->assertStringNotContainsString('class="guide-meta"', $html);
        // Titre en typographie française : pas de deux-points en début de ligne.
        $this->assertStringContainsString("Taux de fréquence\u{00A0}: calcul", $html);

        // Sans rien à lire, les repères restent sous le chapô.
        $this->guide(['slug' => 'sans-texte', 'blocks' => [], 'faq' => []]);
        $this->get('/guides/sans-texte')->assertOk()->assertSee('class="guide-meta"', false)->assertDontSee('article-grille');
    }

    public function test_mise_en_page_colonne_description_et_appel_de_la_liste(): void
    {
        $this->guide();
        Setting::put(['guides_mise_en_page' => 'colonne', 'guides_description' => 'Conseils pratiques pour vos écrans.',
            'guides_appel' => ['titre' => 'Voyons vos écrans.', 'texte' => 'Avec des exemples de votre secteur.', 'boutons' => []],
            'guides_appel_liste' => ['titre' => 'Voyons vos écrans.', 'texte' => 'Avec vos exemples.', 'boutons' => [['libelle' => 'Voir les tarifs', 'lien' => '/tarifs', 'style' => 'principal']]],
            'mention_editeur' => 'Édité par APPOLO, Artix (64).']);

        // Colonne d'origine : repères sous le chapô, sans encadré, textes à la suite.
        $this->get('/guides/taux-de-frequence')->assertOk()->assertSee('class="guide-meta"', false)->assertSee('La formule')
            ->assertDontSee('article-grille')->assertDontSee('class="lecture"', false)->assertSee('Avec des exemples de votre secteur.')
            ->assertSee('Édité par APPOLO, Artix (64).');
        // Liste : sa propre description et son propre appel.
        $this->get('/guides')->assertOk()->assertSee('<meta name="description" content="Conseils pratiques pour vos écrans.">', false)
            ->assertSee('Avec vos exemples.')->assertSee('Voir les tarifs')->assertDontSee('Avec des exemples de votre secteur.');
        // Titre pour les moteurs distinct du titre affiché.
        Setting::put(['guides_titre' => 'Guides pour réussir', 'guides_titre_seo' => 'Guides pour organiser un jeu']);
        $this->get('/guides')->assertSee('<title>Guides pour organiser un jeu · ', false)->assertSee('<h1>Guides pour réussir</h1>', false);
    }

    public function test_mise_en_page_article_avec_sommaire_et_couverture_portrait(): void
    {
        $this->guide(['blocks' => [
            ['type' => 'texte', 'data' => ['titre' => 'La formule', 'contenu' => '<p>TF = accidents × 1 000 000 / heures.</p>', 'options' => []]],
            ['type' => 'texte', 'data' => ['titre' => 'La formule', 'contenu' => '<p>Même titre, autre ancre.</p>', 'options' => []]],
            ['type' => 'texte_visuel', 'data' => ['titre' => 'Dans l\'appli', 'texte' => 'Des tuiles.', 'cadre' => 'image', 'options' => ['fond' => 'teinte']]],
        ]]);
        Setting::put(['guides_mise_en_page' => 'article', 'guides_appel' => ['titre' => 'Voyons vos écrans.', 'texte' => 'Une démo de 30 minutes.', 'boutons' => [['libelle' => 'Demander une démo', 'lien' => '/demo', 'style' => 'principal']]]]);

        $html = $this->get('/guides/taux-de-frequence')->assertOk()->assertSee('class="article"', false)->assertSee('class="guide-meta"', false)
            ->assertDontSee('avec-encadre')->assertSee('<h2 id="s-la-formule"', false)->assertSee('<h2 id="s-la-formule-2"', false)
            ->assertSee('href="#s-dans-l-appli"', false)->getContent();
        $cote = substr($html, strpos($html, 'class="article-cote"'));
        $this->assertStringContainsString('Une démo de 30 minutes.', $cote);
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_brouillon_et_programme_invisibles_sauf_apercu(): void
    {
        $brouillon = $this->guide(['status' => 'brouillon']);
        $this->guide(['slug' => 'plus-tard', 'title' => 'Plus tard', 'status' => 'programmee', 'published_at' => now()->addDay()]);

        $this->get('/guides/taux-de-frequence')->assertNotFound();
        $this->get('/guides/plus-tard')->assertNotFound();
        $this->get('/guides')->assertDontSee('Plus tard');
        $this->get(URL::temporarySignedRoute('guides.preview', now()->addHour(), $brouillon))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->travel(2)->days();
        $this->get('/guides/plus-tard')->assertOk();
    }

    public function test_filtre_par_categorie_non_indexe(): void
    {
        $this->guide();
        $this->guide(['slug' => 'menu-ecran', 'title' => 'Menu sur écran', 'categorie' => 'idees']);

        $this->get('/guides?categorie=idees')->assertOk()->assertSee('Menu sur écran')->assertDontSee('Taux de fréquence : calcul')
            ->assertSee('<meta name="robots" content="noindex">', false)->assertSee('<link rel="canonical" href="'.url('/guides').'">', false);
    }

    public function test_bloc_derniers_guides_par_categorie(): void
    {
        $this->guide();
        Page::create(['title' => 'Industrie', 'slug' => 'industrie', 'status' => 'publiee', 'published_at' => now(), 'blocks' => [
            ['type' => 'derniers_guides', 'data' => ['titre' => 'À lire', 'nombre' => 2, 'categorie' => 'regles', 'options' => []]],
        ]]);
        Page::create(['title' => 'Commerce', 'slug' => 'commerce', 'status' => 'publiee', 'published_at' => now(), 'blocks' => [
            ['type' => 'derniers_guides', 'data' => ['titre' => 'À lire', 'nombre' => 2, 'categorie' => 'idees', 'options' => []]],
        ]]);

        $this->get('/industrie')->assertSee('Taux de fréquence : calcul');
        $this->get('/commerce')->assertDontSee('À lire');
    }

    public function test_plan_du_site_et_robots(): void
    {
        $this->guide();
        Page::create(['title' => 'Accueil', 'is_home' => true, 'status' => 'publiee', 'published_at' => now(), 'blocks' => []]);
        Page::create(['title' => 'Merci', 'slug' => 'merci', 'status' => 'publiee', 'published_at' => now(), 'blocks' => [], 'seo' => ['noindex' => true]]);
        Page::create(['title' => 'Brouillon', 'slug' => 'brouillon', 'status' => 'brouillon', 'blocks' => []]);

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $this->assertStringContainsString('<loc>'.url('/').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/guides/taux-de-frequence').'</loc>', $xml);
        $this->assertStringNotContainsString('/merci', $xml);
        $this->assertStringNotContainsString('/brouillon', $xml);

        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
        $this->app['env'] = 'production';
        $this->get('/robots.txt')->assertSee('Sitemap: '.url('/sitemap.xml'))->assertSee('Disallow: /admin');
    }

    public function test_donnees_structurees_de_l_accueil(): void
    {
        Page::create(['title' => 'Accueil', 'is_home' => true, 'status' => 'publiee', 'published_at' => now(), 'blocks' => []]);

        $this->get('/')->assertSee('"@type":"LocalBusiness"', false)->assertSee('"@type":"SoftwareApplication"', false)
            ->assertSee('"valueAddedTaxIncluded":false', false)->assertSee('"postalCode":"64170"', false)
            ->assertDontSee('fonts.bunny.net')->assertDontSee('"areaServed"', false);

        Setting::put(['annee_creation' => '2008', 'zones_desservies' => 'Pau, Béarn ,, Pyrénées-Atlantiques']);
        $this->get('/')->assertSee('"foundingDate":"2008"', false)
            ->assertSee('"areaServed":[{"@type":"Place","name":"Pau"},{"@type":"Place","name":"Béarn"},{"@type":"Place","name":"Pyrénées-Atlantiques"}]', false);
    }

    public function test_admin_des_guides(): void
    {
        $guide = $this->guide();
        $this->actingAs(User::factory()->create());

        $this->get('/admin/guides')->assertOk()->assertSee('Taux de fréquence : calcul');
        $this->get('/admin/guides/create')->assertOk();
        $this->get("/admin/guides/{$guide->id}/edit")->assertOk();
    }

    public function test_resume_du_chapo_par_phrases_entieres(): void
    {
        $chapo = 'Un jeu de Noël fait circuler les clients. Voici comment l\'organiser avec les commerçants, du calendrier au bilan boutique par boutique, sans rien oublier en chemin.';
        $this->assertSame('Un jeu de Noël fait circuler les clients.', Texte::resume($chapo, 120));
        $this->assertSame($chapo, Texte::resume($chapo, 400));
        $this->assertSame('Une phrase très…', Texte::resume('Une phrase très longue sans point final', 18));
    }

    public function test_couverture_aux_proportions_d_un_ecran_dans_un_cadre(): void
    {
        Storage::fake('public');
        $png = function (int $w, int $h): string {
            $file = tempnam(sys_get_temp_dir(), 'img');
            $img = imagecreatetruecolor($w, $h);
            imagepng($img, $file);

            return $file;
        };
        $ecran = MediaStore::create($png(500, 800), 'ecran.png');
        $photo = MediaStore::create($png(600, 800), 'photo.png');
        $this->guide(['cover_media' => $ecran->id]);
        $this->guide(['slug' => 'photo', 'title' => 'Une photo', 'cover_media' => $photo->id]);

        // Capture d'écran en hauteur : entière, dans un cadre ; une photo en hauteur reste recadrée.
        $this->get('/guides')->assertOk()->assertSee('class="vignette ecran"', false)->assertSee('class="vignette"', false);
        $this->get('/guides/taux-de-frequence')->assertSee('class="guide-cover portrait ecran"', false);
        $this->get('/guides/photo')->assertSee('class="guide-cover portrait"', false);

        // Photo en hauteur dans un guide à intertitres : « À retenir » à côté, plus de vide à droite.
        $this->guide(['slug' => 'photo-texte', 'title' => 'Photo et texte', 'cover_media' => $photo->id, 'blocks' => [
            ['type' => 'texte', 'data' => ['titre' => 'Deux unités', 'contenu' => '<p>g/l et mg/l.</p>', 'options' => []]],
            ['type' => 'texte', 'data' => ['titre' => 'Les repères', 'contenu' => '<p>0,5 g/l.</p>', 'options' => []]],
        ]]);
        $this->get('/guides/photo-texte')->assertOk()
            ->assertSeeInOrder(['class="guide-cover-duo"', 'class="guide-cover portrait"', 'À retenir', 'href="#s-deux-unites"', 'href="#s-les-reperes"'], false);
    }
}
