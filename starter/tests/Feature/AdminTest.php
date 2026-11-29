<?php

namespace Tests\Feature;

use Appolo\Cms\Filament\Pages\Configuration\Identite;
use Appolo\Cms\Filament\Resources\Menus\Pages\EditMenu;
use Appolo\Cms\Filament\Resources\Pages\Pages\CreatePage;
use Appolo\Cms\Filament\Resources\Pages\Pages\EditPage;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_tous_les_ecrans_de_l_admin_s_ouvrent(): void
    {
        $this->actingAs(User::factory()->create());
        $page = Page::create(['title' => 'Tarifs', 'slug' => 'tarifs']);

        foreach (['/admin', '/admin/pages', '/admin/pages/create', "/admin/pages/{$page->id}/edit", '/admin/menus', '/admin/menus/1/edit',
            '/admin/medias', '/admin/redirects', '/admin/users', '/admin/demandes', '/admin/paquet-imports',
            '/admin/configuration/identite', '/admin/configuration/apparence', '/admin/configuration/rubriques', '/admin/configuration/modules',
            '/admin/configuration/referencement', '/admin/configuration/liaisons', '/admin/administration/fichiers'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_le_redacteur_n_a_ni_reglages_ni_redirections_ni_comptes(): void
    {
        $this->actingAs(User::factory()->redacteur()->create());

        $this->get('/admin/pages')->assertOk();
        $this->get('/admin/medias')->assertOk();
        $this->get('/admin/menus')->assertOk();
        foreach (['identite', 'apparence', 'rubriques', 'modules', 'referencement', 'liaisons'] as $page) {
            $this->get("/admin/configuration/$page")->assertForbidden();
        }
        $this->get('/admin/administration/fichiers')->assertForbidden();
        $this->get('/admin/redirects')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/demandes')->assertForbidden();
    }

    public function test_creer_une_page_en_blocs_depuis_l_admin(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Indicateurs QSE',
                'slug' => 'indicateurs-qse',
                'status' => 'publiee',
                'blocks' => [
                    ['type' => 'hero', 'data' => ['titre' => 'Vos indicateurs sur les écrans', 'visuel' => 'ecran', 'format' => 'paysage', 'mise_en_page' => 'texte-gauche', 'options' => ['fond' => 'clair', 'espacement' => 'normal']]],
                    ['type' => 'faq', 'data' => ['titre' => 'Questions', 'questions' => [['question' => 'Combien de sites ?', 'reponse' => 'Autant que nécessaire.']], 'options' => ['fond' => 'teinte', 'espacement' => 'normal']]],
                ],
                'seo' => ['title' => 'Indicateurs QSE sur écran', 'description' => 'Taux de fréquence affichés en atelier.'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::firstWhere('slug', 'indicateurs-qse');
        $this->assertSame('/indicateurs-qse', $page->path);
        $this->assertCount(2, $page->blocks);
        $this->assertSame(1, $page->revisions()->count());
        $this->get('/indicateurs-qse')->assertOk()->assertSee('Vos indicateurs sur les écrans')->assertSee('<title>Indicateurs QSE sur écran</title>', false);
    }

    public function test_une_adresse_deja_prise_est_refusee(): void
    {
        $this->actingAs(User::factory()->create());
        Page::create(['title' => 'Tarifs', 'slug' => 'tarifs']);

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Autre', 'slug' => 'tarifs', 'status' => 'brouillon'])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_modifier_l_adresse_depuis_l_admin_redirige(): void
    {
        $this->actingAs(User::factory()->create());
        $page = Page::create(['title' => 'Tarifs', 'slug' => 'tarifs', 'status' => 'publiee']);

        Livewire::test(EditPage::class, ['record' => $page->id])
            ->fillForm(['slug' => 'prix'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/tarifs')->assertRedirect('/prix');
    }

    public function test_une_nouvelle_page_d_accueil_remplace_l_ancienne(): void
    {
        $this->actingAs(User::factory()->create());
        Page::create(['title' => 'Ancienne', 'is_home' => true, 'status' => 'publiee']);

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Nouvelle', 'is_home' => true, 'status' => 'publiee'])
            ->call('create')->assertHasNoFormErrors();

        $this->assertSame('Nouvelle', Page::where('is_home', true)->sole()->title);
        $this->assertSame('/accueil-precedent', Page::firstWhere('title', 'Ancienne')->path);
    }

    public function test_menu_et_reglages_s_enregistrent(): void
    {
        $this->actingAs(User::factory()->create());
        $page = Page::create(['title' => 'Tarifs', 'slug' => 'tarifs', 'status' => 'publiee']);
        $menu = Menu::firstWhere('location', 'pied-1');

        Livewire::test(EditMenu::class, ['record' => $menu->id])
            ->fillForm(['name' => 'Produit', 'items' => [['type' => 'page', 'page_id' => $page->id, 'enfants' => []]]])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame($page->id, (int) $menu->fresh()->items[0]['page_id']);

        Livewire::test(Identite::class)
            ->fillForm(['telephone' => '05 00 00 00 00'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('05 00 00 00 00', Setting::get('telephone'));
    }
}
