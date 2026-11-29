<?php

namespace Appolo\Cms\Database\Seeders;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Page « Démonstration des blocs » avec chaque bloc dans chacune de ses variantes, une page d'accueil si aucune n'existe,
 * et trois réalisations d'exemple (rubrique activée) si la rubrique est vide, pour le bloc « Dernières réalisations ».
 */
class DemoSeeder extends Seeder
{
    /** Titre SEO de l'accueil de démonstration : les contenus du site remplacent cet accueil, et lui seul. */
    public const HOME_SEO_TITLE = 'Accueil de démonstration';

    public function run(): void
    {
        $this->call(CmsSeeder::class);

        if (! Realisation::exists()) {
            Setting::put(['realisations_actives' => true, 'realisations_services' => Setting::get('realisations_services') ?: [
                ['cle' => 'sites', 'libelle' => 'Sites web'], ['cle' => 'applis', 'libelle' => 'Applications'], ['cle' => 'studio', 'libelle' => 'Studio graphique'],
            ]]);
            foreach ([
                ['Un site vitrine qui génère des demandes', 'site-vitrine', 'Menuiserie Lafitte', 2026, ['sites'], true],
                ['Une appli de menus pour les familles', 'appli-menus', 'Popoton', 2026, ['applis', 'studio'], false],
                ['Une identité pour une union commerciale', 'identite-union', 'Union commerciale d\'Orthez', 2025, ['studio'], false],
            ] as $i => [$titre, $slug, $client, $annee, $services, $avant]) {
                Realisation::create([
                    'title' => $titre, 'slug' => $slug, 'client' => $client, 'annee' => $annee, 'services' => $services, 'en_avant' => $avant,
                    'chapo' => 'Exemple de réalisation : le besoin du client et ce qui a été fait, en deux phrases.',
                    'equipe' => [['nom' => 'Camille', 'role' => 'Cheffe de projet'], ['nom' => 'Lou', 'role' => 'Développeur']], 'outils' => ['Laravel', 'Figma'],
                    'blocks' => [['type' => 'texte', 'data' => ['titre' => 'Le contexte', 'contenu' => '<p>Ce que le client attendait, et pourquoi.</p>', '_v' => 1]]],
                    'status' => 'publiee', 'published_at' => now()->subDays($i),
                ]);
            }
        }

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
