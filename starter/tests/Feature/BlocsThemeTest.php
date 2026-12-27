<?php

namespace Tests\Feature;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Blocks\Colonnes;
use Appolo\Cms\Blocks\Hero;
use Appolo\Cms\Blocks\Schema;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Models\User;
use Appolo\Cms\Paquet\References;
use Appolo\Cms\Support\Texte;
use Appolo\Cms\Support\Theme;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Lot L2 : thème à jetons, blocs proposés par installation, versions de schéma, variantes fusionnées. */
class BlocsThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function page(array $blocks, array $attributes = []): Page
    {
        return Page::create($attributes + ['title' => 'Essai', 'slug' => 'essai', 'status' => 'publiee', 'blocks' => $blocks]);
    }

    public function test_le_theme_par_defaut_est_insere_dans_chaque_page(): void
    {
        $this->page([['type' => 'hero', 'data' => ['titre' => 'Bonjour', 'visuel' => 'aucun']]]);

        $this->get('/essai')->assertOk()
            ->assertSee('<style id="cms-theme">', false)
            ->assertSee('--brand: #115c40;', false)
            ->assertSee('prefers-color-scheme: dark', false)
            ->assertSee('vendor/cms/fonts/figtree-latin.woff2', false)
            ->assertDontSee('inter-latin.woff2', false);
    }

    public function test_bouton_du_son_d_une_video(): void
    {
        $video = Media::create(['uuid' => (string) Str::uuid(), 'name' => 'film', 'original_name' => 'film.mp4', 'type' => 'video', 'mime' => 'video/mp4', 'size' => 10]);
        $bloc = fn (array $data) => ['type' => 'video', 'data' => ['media' => $video->id] + $data];

        $this->page([$bloc([])]);
        $this->get('/essai')->assertOk()->assertSee('muted loop autoplay', false)->assertDontSee('video-son', false);

        $this->page([$bloc(['son' => true]), $bloc(['son' => true])], ['slug' => 'sonore']);
        $r = $this->get('/sonore')->assertOk()->assertSee('muted loop autoplay', false)->assertSee('Activer le son', false);
        $this->assertSame(2, substr_count($r->getContent(), 'class="video-son"'));
        $this->assertSame(1, substr_count($r->getContent(), 'Bouton du son'));
    }

    public function test_entete_pleine_largeur_des_pages_sans_visuel(): void
    {
        $this->page([['type' => 'hero', 'data' => ['titre' => 'Bonjour', 'visuel' => 'aucun']], ['type' => 'texte', 'data' => ['titre' => 'Suite', 'contenu' => '<p>Texte.</p>']]]);
        $this->page([['type' => 'hero', 'data' => ['titre' => 'Avec visuel', 'visuel' => 'image']]], ['title' => 'Visuel', 'slug' => 'visuel']);

        $this->get('/essai')->assertOk()->assertSee('hero sans-visuel', false)->assertDontSee('entete-large');
        Setting::put(['pages_entete' => 'large']);
        $this->get('/essai')->assertOk()->assertSee('hero sans-visuel entete-large', false);
        $this->get('/visuel')->assertOk()->assertDontSee('entete-large', false);
    }

    public function test_preselections_polices_et_couleurs_remplacees(): void
    {
        $oscar = Theme::css(Theme::resolve(['preset' => 'oscar']));
        $this->assertStringContainsString('"Schibsted Grotesk"', $oscar);
        $this->assertStringContainsString('jetbrains-mono-latin.woff2', $oscar);
        $this->assertStringContainsString('--accent: #2ed08a;', $oscar);

        $perso = Theme::resolve(['preset' => 'irisplay', 'clair' => ['brand' => '#AA0000', 'accent' => 'rouge'], 'mode' => 'clair', 'police_texte' => 'systeme']);
        $this->assertSame('#aa0000', $perso['clair']['brand']);
        $this->assertSame('#0743f7', $perso['clair']['accent'], 'une valeur invalide reprend le préréglage');
        $this->assertStringStartsWith('color-mix(', $perso['clair']['brand-soft'], 'les déclinaisons suivent la couleur remplacée');
        $css = Theme::css($perso);
        $this->assertStringNotContainsString('prefers-color-scheme', $css, 'mode toujours clair');
        $this->assertStringContainsString('--f-body: system-ui', $css);

        $this->assertSame('appolo', Theme::resolve(['preset' => 'inconnu'])['preset']);
    }

    public function test_preselection_agence_et_polices_deposees_par_le_site(): void
    {
        $agence = Theme::css(Theme::resolve(['preset' => 'agence']));
        $this->assertStringContainsString('"Geist"', $agence);
        $this->assertStringContainsString('geist-mono-latin.woff2', $agence);
        $this->assertStringContainsString('--brand: #e61b48;', $agence);

        $reglages = ['preset' => 'agence', 'police_titres' => 'site-ma-police', 'police_texte' => 'site-fausse', 'polices' => [
            ['nom' => 'Ma police', 'famille' => 'serif', 'fichier' => 'polices/ma-police.woff2'],
            ['nom' => 'Fausse', 'fichier' => '../.env'],
        ]];
        $theme = Theme::resolve($reglages);
        $this->assertSame('site-ma-police', $theme['police_titres']);
        $this->assertSame('geist', $theme['police_texte'], 'un fichier refusé laisse la police du préréglage');
        $css = Theme::css($theme);
        $this->assertStringContainsString('font-family: "Ma police"', $css);
        $this->assertStringContainsString('/storage/polices/ma-police.woff2', $css);
        $this->assertStringContainsString('--f-display: "Ma police", Georgia', $css);
        $this->assertStringNotContainsString('.env', $css);
        $this->assertArrayHasKey('site-ma-police', Theme::fontOptions($reglages));
        $this->assertArrayNotHasKey('site-fausse', Theme::fontOptions($reglages));
    }

    public function test_essai_d_un_preselection_par_l_adresse_reserve_aux_personnes_connectees(): void
    {
        $this->page([['type' => 'texte', 'data' => ['contenu' => '<p>Texte</p>']]]);

        $this->get('/essai?theme=oscar')->assertDontSee('--accent: #2ed08a;', false);
        $this->actingAs(User::factory()->create())->get('/essai?theme=oscar&mode=sombre')
            ->assertSee('--accent: #3edc97;', false)->assertDontSee('prefers-color-scheme', false);
    }

    public function test_les_reglages_du_theme_s_appliquent(): void
    {
        Setting::put(['theme' => ['preset' => 'irisplay', 'clair' => ['brand' => '#123456']]]);
        $this->page([['type' => 'texte', 'data' => ['contenu' => '<p>Texte</p>']]]);

        $this->get('/essai')->assertSee('--brand: #123456;', false)->assertSee('"Inter"', false)
            ->assertSee('<html lang="fr" class="allure-sobre">', false);

        // Allure : celle du préréglage (sobre pour IrisPlay), remplaçable par le réglage.
        Setting::put(['theme' => ['preset' => 'irisplay', 'allure' => 'affirmee']]);
        $this->get('/essai')->assertSee('<html lang="fr">', false);
        Setting::put(['theme' => ['preset' => 'appolo', 'allure' => 'sobre']]);
        $this->assertSame('allure-sobre', Theme::classe());
        Setting::put(['theme' => ['preset' => 'appolo', 'allure' => 'inconnue']]);
        $this->assertSame('', Theme::classe());
    }

    public function test_preselection_dessinee_et_mots_mis_en_valeur(): void
    {
        Setting::put(['theme' => ['preset' => 'ethylia']]);
        $this->page([['type' => 'grille_fonctions', 'data' => ['titre' => 'Adaptée à votre *secteur* <b>', 'style' => 'decalees', 'colonnes' => 3,
            'cartes' => [['icone' => 'verre', 'titre' => 'Test rapide', 'texte' => 'Un souffle suffit.']]]]]);

        $this->get('/essai')->assertSee('<html lang="fr" class="allure-dessinee">', false)
            ->assertSee('"Plus Jakarta Sans"', false)->assertSee('"Caveat"', false)->assertSee('--titres: #02074e;', false)
            // Les astérisques deviennent une mise en valeur, le reste du titre reste échappé.
            ->assertSee('Adaptée à votre <em class="emphase">secteur</em> &lt;b&gt;', false)
            ->assertSee('class="dec"', false);
        $this->assertSame('Adaptée à votre secteur', Texte::sansEmphase('Adaptée à votre *secteur*'));
    }

    public function test_blocs_proposes_par_installation(): void
    {
        // Modules désactivés par défaut : leurs blocs ne sont pas proposés.
        $this->assertCount(count(Catalogue::BLOCKS) - 4, Catalogue::builderBlocks());
        Setting::put(['realisations_actives' => true, 'diagnostic_actif' => true, 'boutique_active' => true]);
        $this->assertCount(count(Catalogue::BLOCKS), Catalogue::builderBlocks());

        Setting::put(['blocs' => ['hero', 'texte', 'inconnu']]);
        $this->assertSame(['hero', 'texte'], Catalogue::enabled());
        $names = array_map(fn ($b) => $b->getName(), Catalogue::builderBlocks());
        $this->assertSame(['hero', 'texte'], $names);

        // Un bloc décoché reste modifiable dans le contenu qui l'emploie déjà.
        $names = array_map(fn ($b) => $b->getName(), Catalogue::builderBlocks([['type' => 'faq'], ['type' => 'hero']]));
        $this->assertSame(['hero', 'texte', 'faq'], $names);
    }

    public function test_version_de_schema_et_convertisseur(): void
    {
        $page = $this->page([
            ['type' => 'texte_visuel', 'data' => ['titre' => 'Ancien', 'bouton_libelle' => 'En savoir plus', 'bouton_lien' => '/tarifs']],
            ['type' => 'bloc_disparu', 'data' => ['titre' => 'Gardé']],
        ]);

        $blocks = $page->fresh()->blocks;
        $this->assertSame(2, $blocks[0]['data']['_v']);
        $this->assertSame([['libelle' => 'En savoir plus', 'lien' => '/tarifs', 'style' => 'secondaire']], $blocks[0]['data']['boutons']);
        $this->assertArrayNotHasKey('bouton_libelle', $blocks[0]['data']);
        $this->assertSame(['titre' => 'Gardé'], $blocks[1]['data'], 'un bloc inconnu est gardé tel quel');
        $this->assertSame(['bloc_disparu' => null, 'texte_visuel' => 2], Schema::manifest($blocks));

        $this->get('/essai')->assertSee('href="/tarifs">En savoir plus</a>', false);
    }

    public function test_variantes_reprises_d_oscar_et_de_mon_ge(): void
    {
        $parent = $this->page([], ['title' => 'Contrôles', 'slug' => 'controles']);
        Page::create(['title' => 'Extincteurs', 'slug' => 'extincteurs', 'parent_id' => $parent->id, 'status' => 'publiee', 'blocks' => [], 'seo' => ['description' => 'Vérification annuelle.']]);
        Page::create(['title' => 'Électricité', 'slug' => 'electricite', 'parent_id' => $parent->id, 'status' => 'publiee', 'blocks' => [], 'seo' => ['description' => 'Description pour Google.', 'resume' => 'Résumé court.']]);
        Page::create(['title' => 'Brouillon caché', 'slug' => 'cache', 'parent_id' => $parent->id, 'status' => 'brouillon', 'blocks' => []]);

        $this->page([
            ['type' => 'hero', 'data' => Hero::variants()[0]],
            ['type' => 'hero', 'data' => ['titre' => 'Tarifs', 'visuel' => 'aucun', 'ariane' => true, 'etiquette' => 'Début 2027']],
            ['type' => 'colonnes', 'data' => Colonnes::sample()],
            ['type' => 'cartes_secteurs', 'data' => ['titre' => 'Nos contrôles', 'style' => 'resumes', 'source' => 'enfants', 'parent' => $parent->id]],
            ['type' => 'texte', 'data' => ['titre' => 'À savoir', 'style' => 'encadre', 'ton' => 'attention', 'contenu' => '<p>Encadré</p>']],
            ['type' => 'appel_action', 'data' => ['style' => 'boutons', 'boutons' => [['libelle' => 'Bouton seul', 'lien' => '/demo']]]],
        ], ['title' => 'Essai', 'slug' => 'essai', 'parent_id' => $parent->id]);

        $this->get('/controles/essai')->assertOk()
            ->assertSee('<em class="emphase">à l&#039;heure et prouvées</em>', false)
            ->assertSee('class="carnet"', false)->assertSee('Vérification nacelle (En retard)')
            ->assertSee('aria-label="Fil d\'Ariane"', false)->assertSee('<span class="etiq">Début 2027</span>', false)
            ->assertSee('class="tbl-prix"', false)->assertSee('Habilitations')
            ->assertSee('<b>Extincteurs</b><span>Vérification annuelle.</span>', false)->assertDontSee('Brouillon caché')
            ->assertSee('<b>Électricité</b><span>Résumé court.</span>', false)->assertDontSee('Description pour Google.')
            ->assertSee('prose c encadre ton-attention', false)
            ->assertSee('<div class="cta-seul">', false);
    }

    public function test_captures_agrandies_au_clic_en_option(): void
    {
        $this->page([], ['title' => 'Captures', 'slug' => 'captures']);
        $this->get('/captures')->assertOk()->assertDontSee("d.className = 'agrandi'", false);

        Setting::put(['captures_agrandir' => true]);
        $this->get('/captures')->assertOk()->assertSee("d.className = 'agrandi'", false);
    }

    public function test_hero_mosaique_de_captures_etiquetees(): void
    {
        $this->page([['type' => 'hero', 'data' => ['titre' => 'L\'agence', 'visuel' => 'mosaique', 'tuiles' => [
            ['media' => null, 'cadre' => 'navigateur', 'nom' => 'OSCAR', 'nature' => 'Notre logiciel', 'accent' => true],
            ['media' => null, 'cadre' => 'navigateur', 'nom' => 'Pause Pyrénées', 'nature' => 'Site client', 'accent' => false],
            ['media' => null, 'cadre' => 'ecran', 'nom' => 'IrisPlay', 'nature' => 'Notre logiciel', 'accent' => true],
        ]]]]);

        $html = $this->get('/essai')->assertOk()
            ->assertSee('class="mosaique" role="group" aria-label="Notre logiciel OSCAR, Site client Pause Pyrénées, Notre logiciel IrisPlay"', false)
            ->assertSee('<figcaption class="mos-tag a"><span class="pt" aria-hidden="true"></span><span class="k">Notre logiciel · </span><b>OSCAR</b></figcaption>', false)
            ->assertSee('<figcaption class="mos-tag"><span class="pt" aria-hidden="true"></span><span class="k">Site client · </span><b>Pause Pyrénées</b></figcaption>', false)
            ->assertSee('mos-tuile sur-pied', false)->assertSee('class="pied"', false)
            ->getContent();

        // Quinconce : 1re et 3e capture à gauche, 2e à droite.
        $gauche = strpos($html, 'class="mos-col"');
        $droite = strpos($html, 'class="mos-col b"');
        $this->assertTrue($gauche < strpos($html, '<b>OSCAR</b>') && strpos($html, '<b>IrisPlay</b>') < $droite && $droite < strpos($html, '<b>Pause Pyrénées</b>'));
    }

    public function test_feuille_de_style_bien_formee(): void
    {
        $css = file_get_contents(base_path('../packages/cms/resources/dist/css/site.css'));
        $sans = preg_replace('#/\*.*?\*/#s', '', $css);
        $this->assertStringNotContainsString('*/', $sans, 'commentaire CSS coupé');
        $this->assertSame(substr_count($sans, '{'), substr_count($sans, '}'), 'accolades CSS déséquilibrées');
        $this->assertStringContainsString('.site-h.sombre, .allure-dessinee .site-h.sombre {', $sans);
        $this->assertStringContainsString('  .bulle.avant { grid-column: 1; grid-row: 1; }', $css, 'témoignage mis en avant sur une colonne en mobile');
    }

    public function test_bouton_en_lien_simple(): void
    {
        $html = Blade::render('<x-boutons :boutons="$b" />', ['b' => [
            ['libelle' => 'Choisir', 'lien' => '/a', 'style' => 'principal'],
            ['libelle' => 'Demander un devis', 'lien' => '/devis', 'style' => 'lien'],
        ]]);
        $this->assertStringContainsString('class="btn p" href="/a"', $html);
        $this->assertStringContainsString('class="lien-fleche" href="/devis">Demander un devis', $html);
    }

    public function test_journee_cartes_illustrees_scene_et_tableau_a_points(): void
    {
        $btp = Page::create(['title' => 'BTP', 'slug' => 'btp', 'status' => 'publiee', 'blocks' => [], 'seo' => ['resume' => 'Résumé du BTP']]);
        $brouillon = Page::create(['title' => 'Pas en ligne', 'slug' => 'pas-en-ligne', 'status' => 'brouillon', 'blocks' => []]);
        $this->page([
            ['type' => 'hero', 'data' => ['titre' => 'Titre', 'visuel' => 'scene', 'ariane' => true, 'sol' => true, 'options' => ['fond' => 'accent']]],
            ['type' => 'cartes_secteurs', 'data' => ['style' => 'illustrees', 'colonnes' => 3, 'vedette' => true, 'illustrees' => [
                ['page' => $btp->id, 'accroche' => 'Est-elle à jour ?', 'lien_libelle' => 'Suivre une journée'], ['page' => $brouillon->id, 'accroche' => 'Jamais montrée']]]],
            ['type' => 'journee', 'data' => ['titre' => 'Une journée', 'moments' => [['heure' => '6 h 45', 'lieu' => 'Au dépôt', 'titre' => 'Départ', 'lien' => '/btp', 'lien_libelle' => 'Le magasin'], ['heure' => '8 h', 'titre' => 'Bureau']]]],
            ['type' => 'tableau', 'data' => ['titre' => 'Repères', 'intro' => 'Un repère', 'disposition' => 'cote', 'marques' => 'points', 'colonnes' => ['', 'BTP'], 'lignes' => [['cellules' => ['Levage', 'oui'], 'lien' => '/btp']]]],
        ]);

        $this->get('/essai')->assertOk()
            ->assertSee('ac esp-normal hero avec-scene avec-sol', false)->assertSee('class="crumbs"', false)
            ->assertSee('illustrees c3 vedette', false)->assertSee('Est-elle à jour ?')->assertSee('Résumé du BTP')->assertSee('Suivre une journée')->assertDontSee('Jamais montrée')
            ->assertSee('<b>6 h 45</b> · Au dépôt', false)->assertSee('Le magasin')
            ->assertSee('tab-cote', false)->assertSee('pt-oui', false)->assertSee('<a href="/btp">Levage</a>', false);
    }

    public function test_liste_sobre_de_pages(): void
    {
        $btp = Page::create(['title' => 'BTP', 'slug' => 'btp', 'status' => 'publiee', 'blocks' => [], 'seo' => ['resume' => 'Résumé du BTP']]);
        $brouillon = Page::create(['title' => 'Pas en ligne', 'slug' => 'pas-en-ligne', 'status' => 'brouillon', 'blocks' => []]);
        $this->page([['type' => 'cartes_secteurs', 'data' => ['style' => 'liste', 'pages' => [$btp->id, $brouillon->id], 'autres' => [['libelle' => 'Tarifs', 'lien' => '/tarifs']]]]]);

        $this->get('/essai')->assertOk()->assertSee('<ul class="liste-pages"><li><a href="/btp"><b>BTP</b><span>Résumé du BTP</span></a></li><li><a href="/tarifs"><b>Tarifs</b><span></span></a></li></ul>', false)->assertDontSee('Pas en ligne');
    }

    public function test_les_pages_des_cartes_illustrees_suivent_dans_le_paquet(): void
    {
        $btp = $this->page([], ['title' => 'BTP', 'slug' => 'btp']);
        $bloc = ['type' => 'cartes_secteurs', 'data' => ['style' => 'illustrees', 'illustrees' => [['page' => $btp->id, 'accroche' => 'A']]]];

        $portable = References::pourExport()->blocs([$bloc]);
        $this->assertSame('page:/btp', $portable[0]['data']['illustrees'][0]['page']);
        $this->assertSame($btp->id, References::pourImport()->blocs($portable)[0]['data']['illustrees'][0]['page']);
    }

    public function test_hero_a_questions_et_cartes_a_ecran(): void
    {
        $this->page([
            ['type' => 'hero', 'data' => ['titre' => 'Qui est où ?', 'visuel' => 'questions', 'questions' => [
                ['question' => 'Est-ce à jour ?', 'sujet' => 'Contrôles'], ['question' => 'Qui l\'a ?', 'libelle' => 'Voir le magasin', 'lien' => '/magasin', 'ouverte' => true], ['question' => '']]]],
            ['type' => 'grille_fonctions', 'data' => ['style' => 'ecrans', 'cartes' => [['surtitre' => 'Équiper', 'titre' => 'Qui a quoi', 'mention' => 'Pro', 'lien' => '/magasin']]]],
            ['type' => 'grille_fonctions', 'data' => ['style' => 'fil', 'cartes' => [['titre' => 'Rappel', 'etiquette' => 'Bientôt'], ['titre' => 'Signalé', 'etiquette' => 'Expirée', 'statut' => 'late']]]],
        ]);

        $html = $this->get('/essai')->assertOk()->assertSee('hero avec-questions', false)->assertDontSee('class="visuel"', false)
            ->assertSee('<a class="lien-fort" href="/magasin">Voir le magasin</a>', false)
            ->assertSee('<h3><a href="/magasin">Qui a quoi</a></h3>', false)
            ->assertSee('<span class="etat soon">Bientôt</span>', false)->assertSee('<span class="etat late">Expirée</span>', false)->getContent();
        $this->assertSame(2, substr_count($html, 'type="radio"'));
        $this->assertMatchesRegularExpression('~checked><b>Qui l&#039;a~', $html);
        $this->assertSame(1, substr_count($html, ' checked>'));
    }

    public function test_hero_a_questions_avec_bouton_sous_la_liste(): void
    {
        $questions = [['question' => 'BTP', 'libelle' => 'Créer mon espace BTP', 'lien' => 'https://appli.test/essai?metier=btp'], ['question' => 'Industrie', 'lien' => '/industrie']];
        $this->page([['type' => 'hero', 'data' => ['titre' => 'Quel métier ?', 'visuel' => 'questions', 'questions_bouton' => true, 'questions' => $questions]]]);

        $this->get('/essai')->assertOk()->assertSee('class="qst a-bouton"', false)->assertDontSee('lien-fort', false)
            ->assertSee('<p class="qst-b"><a class="btn p" href="https://appli.test/essai?metier=btp">Créer mon espace BTP</a></p>', false)
            ->assertSee('<a class="btn p" href="/industrie">Continuer</a>', false);
    }

    public function test_etapes_sans_cadre_et_tableau_a_filets(): void
    {
        $this->page([
            ['type' => 'grille_fonctions', 'data' => ['style' => 'etapes_sobres', 'cartes' => [['titre' => 'Compte'], ['titre' => 'Choix', 'numero' => 'B']]]],
            ['type' => 'tableau', 'data' => ['presentation' => 'filets', 'colonnes' => ['Votre choix', 'Suite'], 'lignes' => [['cellules' => ['Vous arrêtez', 'Aucune démarche.']]]]],
        ]);

        $this->get('/essai')->assertOk()->assertSee('<ol class="etapes-sobres c3">', false)->assertSee('<span class="n" aria-hidden="true">1</span>', false)->assertSee('<span class="n" aria-hidden="true">B</span>', false)
            ->assertSee('class="compare a-filets"', false)->assertSee('<th scope="col">Votre choix</th>', false);
    }

    public function test_grille_tarifaire_en_tableau(): void
    {
        $this->page([['type' => 'grille_tarifaire', 'data' => ['titre' => 'Prix', 'presentation' => 'tableau', 'libelle_lignes' => 'Taille', 'note' => '<p>Prix HT.</p>',
            'offres' => [['nom' => 'Base'], ['nom' => 'Plus', 'accroche' => 'Pour <b>tous</b>', 'mise_en_avant' => true]],
            'lignes' => [['libelle' => "Jusqu'à 100", 'prix' => ['59 €', '129 €']], ['libelle' => 'Incomplet', 'prix' => []], ['libelle' => 'Au-delà', 'prix' => ['Sur devis']]]]]]);

        $this->get('/essai')->assertOk()->assertDontSee('class="plans', false)
            ->assertSee('<th scope="col">Taille</th>', false)
            ->assertSee('<th scope="col" class="hl">Plus <small>Pour &lt;b&gt;tous&lt;/b&gt;</small></th>', false)
            ->assertSee('<td class="">59 €</td><td class="hl">129 €</td>', false)
            ->assertSee('<td class="">–</td><td class="hl">–</td>', false)
            ->assertSee('<tr class="commun"><th scope="row">Au-delà</th><td colspan="2">Sur devis</td></tr>', false)
            ->assertSee('Prix HT.', false);
    }

    public function test_image_pour_telephone_et_acces_rapides(): void
    {
        [$grande, $petite] = array_map(fn ($n) => Media::create(['uuid' => (string) Str::uuid(), 'name' => $n, 'original_name' => $n.'.png', 'type' => 'image', 'mime' => 'image/png', 'size' => 10, 'width' => 800, 'height' => 600]), ['ordinateur', 'telephone']);
        Page::create(['title' => 'Écrans', 'slug' => 'ecrans', 'status' => 'publiee', 'blocks' => [
            ['type' => 'hero', 'data' => ['titre' => 'Tout voir', 'visuel' => 'image', 'ariane' => true, 'media' => $grande->id, 'mobile_media' => $petite->id, 'acces' => [['libelle' => 'Le planning', 'lien' => '#planning'], ['libelle' => 'Vide', 'lien' => '']]]],
            ['type' => 'texte_visuel', 'data' => ['titre' => 'Planning', 'cadre' => 'image', 'media' => $grande->id, 'mobile_media' => $petite->id, 'options' => ['ancre' => 'planning']]],
            ['type' => 'texte_visuel', 'data' => ['titre' => 'Sans version', 'cadre' => 'image', 'media' => $grande->id]],
            ['type' => 'journee', 'data' => ['titre' => 'Une journée', 'moments' => [['heure' => '8 h', 'titre' => 'Au *bureau*', 'cadre' => 'image', 'media' => $grande->id, 'mobile_media' => $petite->id], ['heure' => '9 h', 'titre' => 'Sans version', 'cadre' => 'image', 'media' => $grande->id]]]],
            ['type' => 'galerie', 'data' => ['cadre' => 'aucun', 'images' => [['media' => $grande->id, 'mobile_media' => $petite->id], ['media' => $grande->id]]]],
            ['type' => 'grille_fonctions', 'data' => ['style' => 'cartes', 'cartes' => [['titre' => 'Une carte']], 'media' => $grande->id, 'mobile_media' => $petite->id]],
        ]]);

        $html = $this->get('/ecrans')->assertOk()->assertSee('class="crumbs"', false)->assertSee('<li><a href="#planning">Le planning</a></li>', false)->assertDontSee('Vide')->getContent();
        $this->assertSame(5, substr_count($html, '<source media="(max-width: 700px)"'));
        $this->assertSame(1, substr_count($html, 'photo-cadre'));
        $this->assertStringContainsString('id="planning"', $html);
        $this->assertStringContainsString('<h3>Au <em class="emphase">bureau</em></h3>', $html);
    }

    public function test_tutoriels_sommaire_et_page_sous_la_rubrique_des_guides(): void
    {
        $affiche = Media::create(['uuid' => (string) Str::uuid(), 'name' => 'Affiche', 'original_name' => 'a.jpg', 'type' => 'image', 'mime' => 'image/jpeg', 'size' => 10, 'width' => 1280, 'height' => 720]);
        $sommaire = Page::create(['title' => 'Tutos', 'slug' => 'guides/tutos', 'status' => 'publiee', 'blocks' => []]);
        $pages = collect(['premier' => '4:39', 'deuxieme' => '3:21', 'brouillon' => '1:00'])->map(fn ($duree, $slug) => Page::create([
            'title' => ucfirst($slug), 'slug' => $slug, 'parent_id' => $sommaire->id, 'status' => $slug === 'brouillon' ? 'brouillon' : 'publiee', 'seo' => ['resume' => "Résumé $slug"],
            'blocks' => [['type' => 'tutoriel', 'data' => ['titre' => "Tuto $slug", 'intro' => 'En bref.', 'youtube' => 'https://www.youtube.com/watch?v=GPOCgXgi12s&t=3s', 'duree' => $duree, 'media' => $affiche->id, 'publie_le' => '2026-12-24',
                'chapitres' => "0:00 Introduction\nligne ignorée\n1:29 Ouvrir", 'avant' => 'Voyez [la suite](/tarifs) <script>x</script> [non](javascript:alert)',
                'etapes' => [['titre' => 'Ouvrez', 'temps' => '1:29', 'texte' => "Cliquez sur **Ouvrir**.\n\nPuis fermez.", 'media' => $affiche->id]], 'cas' => [['titre' => 'Rien ne se passe', 'texte' => 'Attendez.']]]]],
        ]));
        $sommaire->update(['blocks' => [['type' => 'tutoriels', 'data' => ['titre' => 'Pas à pas', 'groupes' => [['titre' => 'Démarrer', 'pages' => $pages->pluck('id')->all()]], 'parcours' => [['titre' => 'Magasinier', 'pages' => [$pages['deuxieme']->id]]], 'lien' => 'https://www.youtube.com/playlist?list=x']]]]);

        $this->get('/guides/tutos')->assertOk()->assertSee('<h1>Pas à pas</h1>', false)->assertSee('<a href="/guides">Guides</a>', false)->assertSee('Résumé premier')->assertSee("4 min\u{00A0}39", false)->assertDontSee('Résumé brouillon')
            ->assertSee('Les 2 tutos')->assertSee('Magasinier')->assertSee('Tout regarder sur YouTube');
        $html = $this->get('/guides/tutos/premier')->assertOk()->assertSee('<h1>Tuto premier</h1>', false)->assertSee('Tuto 1 sur 2')->assertSee('Tuto suivant')->assertDontSee('Tuto précédent')
            ->assertSee('<b>Ouvrir</b>', false)->assertSee('<a href="/tarifs">la suite</a>', false)->assertDontSee('<script>x</script>', false)->assertDontSee('href="javascript', false)
            ->assertSee('data-t="89"', false)->assertSee('"@type":"VideoObject"', false)->assertSee('"duration":"PT4M39S"', false)->assertSee('"name":"Guides"', false)->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('ligne ignorée', $html);
        $this->get('/guides')->assertOk()->assertSee('<li><a href="/guides/tutos">Tutos</a></li>', false);
        $this->get('/guides/inconnu')->assertNotFound();
    }
}
