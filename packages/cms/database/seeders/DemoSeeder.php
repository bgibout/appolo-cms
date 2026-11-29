<?php

namespace Appolo\Cms\Database\Seeders;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Illuminate\Database\Seeder;

/** Page « Démonstration des blocs » (brouillon) avec un exemple de chaque bloc, et une page d'accueil si aucune n'existe. */
class DemoSeeder extends Seeder
{
    /** Titre SEO de l'accueil de démonstration : les contenus du site remplacent cet accueil, et lui seul. */
    public const HOME_SEO_TITLE = 'Accueil de démonstration';

    public function run(): void
    {
        $this->call(CmsSeeder::class);

        $blocks = array_map(fn (string $block) => ['type' => $block::name(), 'data' => $block::sample() + ['options' => ['fond' => 'clair', 'espacement' => 'normal']]], Catalogue::BLOCKS);
        foreach ($blocks as $i => &$block) {
            $block['data']['options']['fond'] = ['clair', 'teinte', 'clair', 'sombre'][$i % 4];
        }

        $home = Page::firstOrCreate(['is_home' => true], [
            'title' => 'Accueil', 'status' => 'publiee', 'published_at' => now(),
            'blocks' => array_values(array_filter($blocks, fn ($b) => in_array($b['type'], ['hero', 'reassurance', 'etapes', 'logos', 'appel_action'], true))),
            'seo' => ['title' => self::HOME_SEO_TITLE, 'description' => 'Accueil de démonstration d\'APPOLO CMS : à remplacer par l\'import du paquet de site.', 'noindex' => true],
        ]);
        $demo = Page::firstOrCreate(['slug' => 'demonstration-des-blocs', 'parent_id' => null], [
            'title' => 'Démonstration des blocs', 'status' => 'publiee', 'published_at' => now(),
            'blocks' => $blocks, 'seo' => ['noindex' => true],
        ]);

        Menu::where('location', 'principal')->update(['items' => json_encode([
            ['type' => 'page', 'page_id' => $home->id, 'label' => 'Accueil'],
            ['type' => 'page', 'page_id' => $demo->id, 'label' => 'Blocs', 'enfants' => [
                ['type' => 'ancre', 'url' => 'faq', 'label' => 'FAQ', 'description' => 'Questions fréquentes'],
            ]],
        ])]);
        Menu::where('location', 'entete-action')->update(['items' => json_encode([['type' => 'bouton', 'url' => '/demo', 'label' => 'Demander une démo']])]);
    }
}
