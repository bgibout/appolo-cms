<?php

namespace Tests\Feature;

use Appolo\Cms\Filament\Resources\Guides\Pages\EditGuide;
use Appolo\Cms\Filament\Resources\Pages\Pages\EditPage;
use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\User;
use Appolo\Cms\Support\Apercu;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Lot L3 : aperçu des blocs dans l'éditeur, aperçu en direct pendant la saisie, page entière côte à côte. */
class ApercuTest extends TestCase
{
    use RefreshDatabase;

    private Page $page;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::factory()->create());
        $this->page = Page::create(['title' => 'Essai', 'slug' => 'essai', 'status' => 'brouillon', 'blocks' => [
            ['type' => 'hero', 'data' => ['titre' => 'Titre enregistré', 'visuel' => 'aucun', 'preuves' => ['Sans engagement', 'Hébergé en France']]],
            ['type' => 'texte', 'data' => ['titre' => 'Mentions', 'contenu' => '<p>Texte <strong>riche</strong></p>']],
        ]]);
    }

    /** Écran de modification avec la fenêtre de saisie du premier bloc ouverte. */
    private function fenetre(): Testable
    {
        $test = Livewire::test(EditPage::class, ['record' => $this->page->id]);
        $cle = array_key_first($test->get('data.blocks'));

        return $test->mountAction(TestAction::make('edit')->schemaComponent('blocks')->arguments(['item' => $cle]));
    }

    /** Appel comme depuis le navigateur, avec la valeur renvoyée. */
    private function appel(Testable $test, string $methode, ...$params): mixed
    {
        return $test->call($methode, ...$params)->effects['returns'][0];
    }

    public function test_document_d_un_bloc_avec_la_feuille_et_le_theme_du_site(): void
    {
        $html = Apercu::bloc('hero', ['titre' => 'Bonjour', 'visuel' => 'aucun']);

        $this->assertStringContainsString('vendor/cms/css/site.css', $html);
        $this->assertStringContainsString('--brand: #115c40;', $html);
        $this->assertStringContainsString('<h1>Bonjour</h1>', $html);
        $this->assertStringContainsString('Bloc inconnu', Apercu::bloc('inconnu', []));
    }

    public function test_chaque_bloc_replie_montre_son_rendu_reel(): void
    {
        $html = $this->get('/admin/pages/'.$this->page->id.'/edit')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'class="cms-apercu-cadre"'));
        $this->assertStringContainsString(e('<h1>Titre enregistré'), $html);
        // Liste simple et texte riche arrivent mis en forme, comme sur le site.
        $this->assertStringContainsString(e('<span>Sans engagement</span>'), $html);
        $this->assertStringContainsString(e('<strong>riche</strong>'), $html);
        $this->assertStringContainsString('Côte à côte', $html);
    }

    public function test_saisie_visible_dans_l_apercu_sans_enregistrer(): void
    {
        $test = $this->fenetre()->set('mountedActions.0.data.titre', 'Titre en cours de saisie');

        $html = $this->appel($test, 'cmsApercuModale', 'hero', 0);
        $this->assertStringContainsString('<h1>Titre en cours de saisie</h1>', $html);
        $this->assertStringContainsString('<span>Sans engagement</span>', $html);

        $page = $this->appel($test, 'cmsApercuPage');
        $this->assertSame(0, $page['bloc']);
        $this->assertStringContainsString('data-cms-bloc="0"', $page['html']);
        $this->assertStringContainsString('Titre en cours de saisie', $page['html']);

        $this->assertSame('Titre enregistré', $this->page->fresh()->blocks[0]['data']['titre'], 'rien n\'est enregistré');
    }

    public function test_valider_la_saisie_garde_les_listes_simples_intactes(): void
    {
        $this->fenetre()
            ->assertSet('mountedActions.0.data.preuves', fn ($p) => array_column($p, 'texte') === ['Sans engagement', 'Hébergé en France'])
            ->set('mountedActions.0.data.titre', 'Nouveau titre')
            ->callMountedAction()
            ->call('save')
            ->assertHasNoFormErrors();

        $data = $this->page->fresh()->blocks[0]['data'];
        $this->assertSame('Nouveau titre', $data['titre']);
        $this->assertSame(['Sans engagement', 'Hébergé en France'], $data['preuves']);
    }

    public function test_page_entiere_suit_le_formulaire_non_enregistre(): void
    {
        $page = $this->appel(Livewire::test(EditPage::class, ['record' => $this->page->id])->set('data.title', 'Titre de page modifié'), 'cmsApercuPage');

        $this->assertNull($page['bloc']);
        $this->assertStringContainsString('<title>Titre de page modifié · Exemple</title>', $page['html']);
        $this->assertStringContainsString('data-cms-bloc="1"', $page['html']);
        $this->assertSame('Essai', $this->page->fresh()->title);
    }

    public function test_apercu_d_un_guide(): void
    {
        $guide = Guide::create(['title' => 'Bien démarrer', 'slug' => 'bien-demarrer', 'categorie' => 'organiser', 'chapo' => 'Le chapô.', 'status' => 'brouillon',
            'blocks' => [['type' => 'texte', 'data' => ['contenu' => '<p>Premier conseil</p>']]]]);

        $page = $this->appel(Livewire::test(EditGuide::class, ['record' => $guide->id]), 'cmsApercuPage');

        $this->assertStringContainsString('Bien démarrer', $page['html']);
        $this->assertStringContainsString('Premier conseil', $page['html']);
    }

    public function test_apercu_d_un_guide_publie_puis_mis_a_jour(): void
    {
        $guide = Guide::create(['title' => 'Bien démarrer', 'slug' => 'bien-demarrer', 'categorie' => 'organiser', 'chapo' => 'Le chapô.', 'status' => 'publiee',
            'published_at' => now()->subDays(3), 'blocks' => [['type' => 'texte', 'data' => ['contenu' => '<p>Premier conseil</p>']]]]);

        $page = $this->appel(Livewire::test(EditGuide::class, ['record' => $guide->id]), 'cmsApercuPage');

        $this->assertStringNotContainsString('Aperçu indisponible', $page['html']);
        $this->assertStringContainsString('Mis à jour le', $page['html']);
    }
}
