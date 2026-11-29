<?php

namespace Tests\Feature;

use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
