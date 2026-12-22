<?php

namespace Tests\Feature;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Blocks\Faq;
use Appolo\Cms\Blocks\Logos;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\PageRevision;
use Appolo\Cms\Models\Redirect;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Texte;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function page(array $attributes = []): Page
    {
        return Page::create($attributes + ['title' => 'Tarifs', 'slug' => 'tarifs', 'status' => 'publiee', 'blocks' => [
            ['type' => 'hero', 'data' => ['titre' => 'Un prix par écran']],
        ]]);
    }

    public function test_une_page_publiee_s_affiche_a_son_adresse(): void
    {
        $this->page();

        $this->get('/tarifs')->assertOk()->assertSee('<h1>Un prix par écran</h1>', false)->assertSee('<title>Tarifs · Exemple</title>', false);
    }

    public function test_l_accueil_est_servi_a_la_racine(): void
    {
        Page::create(['title' => 'Accueil', 'is_home' => true, 'status' => 'publiee', 'blocks' => [['type' => 'hero', 'data' => ['titre' => 'Créez une fois']]]]);

        $this->get('/')->assertOk()->assertSee('Créez une fois');
        $this->assertSame('/', Page::first()->path);
    }

    public function test_brouillon_et_publication_programmee(): void
    {
        $this->page(['status' => 'brouillon']);
        $this->get('/tarifs')->assertNotFound();

        $page = Page::first();
        $page->update(['status' => 'programmee', 'published_at' => now()->addDay()]);
        $this->get('/tarifs')->assertNotFound();

        $this->travel(2)->days();
        $this->get('/tarifs')->assertOk();
    }

    public function test_apercu_par_lien_signe_seulement(): void
    {
        $page = $this->page(['status' => 'brouillon']);

        $this->get(route('pages.preview', $page))->assertForbidden();
        $this->get(URL::temporarySignedRoute('pages.preview', now()->addHour(), $page))
            ->assertOk()->assertSee('Aperçu')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_changer_l_adresse_cree_une_redirection_301_sans_chaine(): void
    {
        $page = $this->page();
        $page->update(['slug' => 'prix']);
        $page->update(['slug' => 'nos-tarifs']);

        $this->get('/tarifs')->assertRedirect('/nos-tarifs')->assertStatus(301);
        $this->get('/prix?utm=x')->assertRedirect('/nos-tarifs?utm=x');
        $this->get('/nos-tarifs')->assertOk();
        $this->assertSame(2, Redirect::count());
        $this->assertSame(1, Redirect::where('from_path', '/tarifs')->value('hits'));
    }

    public function test_les_sous_pages_suivent_leur_parente(): void
    {
        $secteurs = $this->page(['title' => 'Secteurs', 'slug' => 'secteurs']);
        $commerce = Page::create(['title' => 'Commerce', 'slug' => 'commerce', 'parent_id' => $secteurs->id, 'status' => 'publiee']);
        $this->assertSame('/secteurs/commerce', $commerce->path);

        $secteurs->update(['slug' => 'metiers']);

        $this->assertSame('/metiers/commerce', $commerce->fresh()->path);
        $this->get('/secteurs/commerce')->assertRedirect('/metiers/commerce');
    }

    public function test_une_page_creee_a_une_adresse_redirigee_l_emporte(): void
    {
        Redirect::create(['from_path' => '/tarifs', 'to_path' => '/ailleurs']);
        $this->page();

        $this->assertSame(0, Redirect::where('from_path', '/tarifs')->count());
        $this->get('/tarifs')->assertOk();
    }

    public function test_revisions_limitees_a_vingt_et_restauration(): void
    {
        $page = $this->page();
        foreach (range(1, 25) as $i) {
            $page->update(['title' => "Tarifs $i"]);
        }

        $this->assertSame(Page::MAX_REVISIONS, $page->revisions()->count());

        $old = PageRevision::where('page_id', $page->id)->get()->first(fn ($r) => $r->data['title'] === 'Tarifs 10');
        $page->restore($old);
        $this->assertSame('Tarifs 10', $page->fresh()->title);
    }

    public function test_dupliquer_cree_un_brouillon(): void
    {
        $copy = $this->page()->duplicate();

        $this->assertSame('brouillon', $copy->status);
        $this->assertSame('/tarifs-copie', $copy->path);
        $this->assertSame('Un prix par écran', $copy->blocks[0]['data']['titre']);
    }

    public function test_blocs_masques_et_dates_d_affichage(): void
    {
        $this->page(['blocks' => [
            ['type' => 'appel_action', 'data' => ['titre' => 'Visible']],
            ['type' => 'appel_action', 'data' => ['titre' => 'Masqué', 'options' => ['masque' => true]]],
            ['type' => 'appel_action', 'data' => ['titre' => 'Futur', 'options' => ['visible_du' => now()->addWeek()->toDateString()]]],
            ['type' => 'appel_action', 'data' => ['titre' => 'Passé', 'options' => ['visible_au' => now()->subDay()->toDateString()]]],
            ['type' => 'appel_action', 'data' => ['titre' => 'Ancré', 'options' => ['ancre' => 'contact', 'fond' => 'sombre']]],
        ]]);

        $this->get('/tarifs')->assertSee('Visible')->assertDontSee('Masqué')->assertDontSee('Futur')->assertDontSee('Passé')
            ->assertSee('id="contact"', false)->assertSee('class="sec bloc-appel-action d esp-normal', false);
    }

    public function test_chaque_bloc_du_catalogue_s_affiche_avec_son_exemple(): void
    {
        Setting::put(['diagnostic_actif' => true]);
        $blocks = [];
        foreach (Catalogue::BLOCKS as $b) {
            foreach ([$b::sample(), ...$b::variants()] as $data) {
                $blocks[] = ['type' => $b::name(), 'data' => $data];
            }
        }
        $this->page(['blocks' => $blocks]);

        $response = $this->get('/tarifs')->assertOk();
        foreach ($blocks as $block) {
            $title = $block['data']['titre'] ?? null;
            // Sans média ni page choisie, ces blocs n'ont rien à montrer et ne s'affichent pas.
            if ($title && ! in_array($block['type'], ['derniers_guides', 'dernieres_realisations', 'produits', 'offre_produit', 'galerie', 'video'], true) && ! ($block['type'] === 'cartes_secteurs' && empty($block['data']['autres']))) {
                $response->assertSee((string) Texte::emphase($title), false);
            }
        }
        $this->assertCount(29, Catalogue::BLOCKS);
    }

    public function test_faq_balisee_et_references_sans_accord_masquees(): void
    {
        $this->page(['blocks' => [
            ['type' => 'faq', 'data' => Faq::sample()],
            ['type' => 'logos', 'data' => Logos::sample()],
            ['type' => 'temoignage', 'data' => ['citation' => 'Sans accord', 'nom' => 'X', 'accord' => false]],
        ]]);

        $this->get('/tarifs')->assertSee('"@type":"FAQPage"', false)
            ->assertSee('ITS Pierre Bourdieu')->assertDontSee('Client non validé')->assertDontSee('Sans accord');
    }

    public function test_redirection_manuelle_et_404(): void
    {
        Redirect::create(['from_path' => '/page/tarifs/', 'to_path' => 'https://www.exemple.fr/tarifs', 'status_code' => 302]);

        $this->get('/page/tarifs')->assertRedirect('https://www.exemple.fr/tarifs')->assertStatus(302);
        $this->get('/rien-ici')->assertNotFound();
    }

    public function test_liste_de_redirections_collee(): void
    {
        Redirect::create(['from_path' => '/projet/pau', 'to_path' => '/ancien', 'status_code' => 301]);
        $bilan = Redirect::importerListe(implode("\n", [
            '# anciennes adresses du site',
            '/page/sites-web /sur-mesure/sites-web',
            'https://www.appolo.fr/projet/pau/ → /realisations/pau',
            "/page/temporaire\t/offres\t302",
            '/page/boucle /page/boucle',
            'sans-barre /x',
            '/a /b 404',
            '',
        ]), 'Refonte');

        $this->assertSame(2, $bilan['ajoutees']);
        $this->assertSame(1, $bilan['modifiees']);
        $this->assertSame(['/page/boucle /page/boucle', 'sans-barre /x', '/a /b 404'], $bilan['refusees']);
        $this->get('/page/sites-web')->assertRedirect('/sur-mesure/sites-web')->assertStatus(301);
        $this->get('/projet/pau')->assertRedirect('/realisations/pau');
        $this->get('/page/temporaire')->assertStatus(302);
        $this->assertSame('Refonte', Redirect::where('from_path', '/projet/pau')->value('note'));
    }
}
