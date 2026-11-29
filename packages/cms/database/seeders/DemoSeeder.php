<?php

namespace Appolo\Cms\Database\Seeders;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Illuminate\Database\Seeder;

/** Page « Démonstration des blocs » avec chaque bloc dans chacune de ses variantes, et une page d'accueil si aucune n'existe. */
class DemoSeeder extends Seeder
{
    /** Titre SEO de l'accueil de démonstration : les contenus du site remplacent cet accueil, et lui seul. */
    public const HOME_SEO_TITLE = 'Accueil de démonstration';

    public function run(): void
    {
        $this->call(CmsSeeder::class);

        // Chaque bloc avec son exemple puis chacune de ses variantes, sur des fonds qui alternent.
        $blocks = [];
        foreach (Catalogue::BLOCKS as $block) {
            foreach ([$block::sample(), ...$block::variants()] as $data) {
                $blocks[] = ['type' => $block::name(), 'data' => $data + ['_v' => $block::version(), 'options' => ['fond' => ['clair', 'teinte', 'clair', 'sombre'][count($blocks) % 4], 'espacement' => 'normal']]];
            }
        }

        $home = Page::firstOrCreate(['is_home' => true], [
            'title' => 'Accueil', 'status' => 'publiee', 'published_at' => now(),
            'blocks' => array_values(array_filter($blocks, fn ($b) => in_array($b['type'], ['hero', 'reassurance', 'etapes', 'logos', 'appel_action'], true))),
            'seo' => ['title' => self::HOME_SEO_TITLE, 'description' => 'Accueil de démonstration d\'APPOLO CMS : à remplacer par l\'import du paquet de site.', 'noindex' => true],
        ]);
        // Les blocs « Liens vers des pages » sans page choisie pointent vers l'accueil.
        foreach ($blocks as &$block) {
            if ($block['type'] === 'cartes_secteurs' && empty($block['data']['pages'])) {
                $block['data']['pages'] = [$home->id];
            }
        }
        unset($block);
        $demo = Page::updateOrCreate(['slug' => 'demonstration-des-blocs', 'parent_id' => null], [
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
