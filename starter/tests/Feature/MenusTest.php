<?php

namespace Tests\Feature;

use Appolo\Cms\Filament\Resources\Menus\Pages\EditMenu;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\User;
use Appolo\Cms\Paquet\References;
use Appolo\Cms\Support\MediaUsage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MenusTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_menus_suivent_les_pages_et_cachent_le_reste(): void
    {
        $this->seed(DatabaseSeeder::class);
        $tarifs = Page::create(['title' => 'Tarifs', 'slug' => 'tarifs', 'status' => 'publiee']);
        $brouillon = Page::create(['title' => 'Bientôt', 'slug' => 'bientot']);
        $commerce = Page::create(['title' => 'Commerce', 'slug' => 'commerce', 'status' => 'publiee']);
        Menu::where('location', 'principal')->first()->update(['items' => [
            ['type' => 'page', 'page_id' => $tarifs->id],
            ['type' => 'page', 'page_id' => $brouillon->id],
            ['type' => 'externe', 'url' => 'https://app.exemple.fr', 'label' => 'Connexion'],
            ['type' => 'ancre', 'url' => 'faq', 'label' => 'FAQ', 'masque' => true],
            ['type' => 'ancre', 'url' => '#', 'label' => 'Secteurs', 'enfants' => [
                ['type' => 'page', 'page_id' => $commerce->id, 'description' => 'Boutiques et restaurants'],
            ]],
        ]]);

        $tarifs->update(['slug' => 'prix']);
        $menu = Menu::resolved('principal');

        $this->assertSame(['Tarifs', 'Connexion', 'Secteurs'], array_column($menu, 'label'));
        $this->assertSame('/prix', $menu[0]['url']);
        $this->assertTrue($menu[1]['nouvel_onglet']);
        $this->assertSame('/commerce', $menu[2]['enfants'][0]['url']);

        Page::create(['title' => 'Accueil', 'is_home' => true, 'status' => 'publiee']);
        $this->get('/')->assertSee('href="/prix"', false)->assertSee('Boutiques et restaurants')->assertDontSee('Bientôt');
    }

    public function test_le_grand_menu_affiche_la_liste_et_ses_images(): void
    {
        $this->seed(DatabaseSeeder::class);
        Page::create(['title' => 'Accueil', 'is_home' => true, 'status' => 'publiee']);
        $secteurs = Page::create(['title' => 'Secteurs', 'slug' => 'secteurs', 'status' => 'publiee']);
        $btp = Page::create(['title' => 'BTP', 'slug' => 'btp', 'status' => 'publiee']);
        $prevention = Page::create(['title' => 'Prévention', 'slug' => 'prevention', 'status' => 'publiee']);
        $media = Media::create(['uuid' => 'chantier-1', 'width' => 10, 'height' => 5, 'name' => 'Chantier', 'type' => 'image', 'original_name' => 'chantier.png', 'mime' => 'image/png', 'size' => 10, 'alt' => 'Chantier']);
        $elements = [
            ['type' => 'page', 'page_id' => $secteurs->id, 'grand' => true, 'tout_libelle' => 'Tous les secteurs', 'enfants' => [
                ['type' => 'page', 'page_id' => $btp->id, 'media' => $media->id, 'description' => 'La nacelle est-elle à jour ?'],
                ['type' => 'page', 'page_id' => $prevention->id],
            ]],
            ['type' => 'page', 'page_id' => $prevention->id],
        ];
        $menu = Menu::where('location', 'principal')->first();
        $menu->update(['items' => $elements]);

        $this->get('/')->assertOk()->assertSee('class="nav avec-grand"', false)->assertSee('aria-controls="gm-0"', false)
            ->assertSee('Tous les secteurs')->assertSee('La nacelle est-elle à jour ?')->assertSee('chantier-1', false);
        // Une page présente aussi au premier niveau n'allume pas la rubrique du grand menu.
        $this->get('/prevention')->assertSee('class="grand"', false)->assertDontSee('class="grand on"', false);
        $this->get('/btp')->assertSee('class="grand on"', false);

        // L'image compte comme utilisée et voyage dans le paquet du site.
        $this->assertNotEmpty(MediaUsage::of($media));
        $portable = References::pourExport()->menu($elements);
        $this->assertSame('media:'.$media->uuid, $portable[0]['enfants'][0]['media']);
        $this->assertSame($media->id, References::pourImport()->menu($portable)[0]['enfants'][0]['media']);

        // Sans sous-élément visible, l'entrée redevient un simple lien.
        $menu->update(['items' => [['type' => 'page', 'page_id' => $secteurs->id, 'grand' => true, 'enfants' => []]]]);
        $this->get('/')->assertDontSee('avec-grand', false);
    }

    public function test_le_grand_menu_se_regle_dans_l_administration(): void
    {
        $this->seed(DatabaseSeeder::class);
        $page = Page::create(['title' => 'Secteurs', 'slug' => 'secteurs', 'status' => 'publiee']);
        $menu = Menu::where('location', 'principal')->first();
        $menu->update(['items' => [['type' => 'page', 'page_id' => $page->id, 'grand' => true, 'tout_libelle' => 'Tous les secteurs', 'enfants' => [['type' => 'page', 'page_id' => $page->id]]]]]);
        $this->actingAs(User::factory()->create());

        Livewire::test(EditMenu::class, ['record' => $menu->id])->assertOk()->assertSee('Lien vers la page complète')->assertSee('Image du grand menu')
            ->call('save')->assertHasNoFormErrors();
        $this->assertTrue($menu->fresh()->items[0]['grand']);
        $this->assertSame('Tous les secteurs', $menu->fresh()->items[0]['tout_libelle']);
    }
}
