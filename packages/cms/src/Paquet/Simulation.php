<?php

namespace Appolo\Cms\Paquet;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Database\Seeders\DemoSeeder;
use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Redirect;
use Illuminate\Support\Facades\Storage;

/**
 * Ce que ferait l'import d'un paquet sur ce site, calculé sur son contenu réel, sans rien modifier : contenus
 * nouveaux, modifiés (différences bloc par bloc), identiques ou absents du paquet, médias, redirections, réglages,
 * thème, et ce qui bloque l'import (blocs inconnus, site non vierge pour une installation).
 */
class Simulation
{
    public const MODES = [
        'installation' => 'Installation (CMS vierge)',
        'mise-a-jour' => 'Mise à jour (choix par contenu)',
        'remplacement' => 'Remplacement du contenu',
    ];

    public const CHOIX = ['remplacer' => 'Remplacer', 'ajouter' => 'Ajouter si nouveau', 'ignorer' => 'Ignorer'];

    public const ETATS = ['nouveau' => 'Nouveau', 'modifie' => 'Modifié', 'identique' => 'Identique', 'absent' => 'Absent du paquet'];

    /** Contenus choisis un par un en mise à jour ; les autres groupes se choisissent d'un bloc. */
    public const PAR_CONTENU = ['pages', 'guides', 'realisations', 'categories', 'produits'];

    public const GROUPES = ['medias', 'menus', 'redirections', 'reglages', 'theme'];

    public static function calculer(Paquet $paquet, string $mode): array
    {
        $r = References::pourExport();
        $prerequis = Prerequis::verifier($paquet->manifeste);
        $sim = ['mode' => $mode, 'prerequis' => $prerequis, 'commandes' => Prerequis::commandes($prerequis), 'bloquants' => Prerequis::bloquants($prerequis),
            'avertissements' => [], 'manifeste' => array_diff_key($paquet->manifeste, ['fichiers' => 1])];

        if ($mode === 'installation' && ($raison = self::nonVierge())) {
            $sim['bloquants'][] = 'Ce site n\'est pas vierge ('.$raison.') : choisissez « Mise à jour » ou « Remplacement ».';
        }

        // Pages, guides et réalisations : comparés sous leur forme portable.
        $sim['pages'] = self::comparer($paquet->pages, Page::query()->orderBy('path')->get()->keyBy('path')->all(),
            fn (Page $p) => Portable::page($p, $r), fn (array $x) => $x['title'], fn (Page $p) => $p->title);
        $sim['guides'] = self::comparer($paquet->guides, Guide::query()->get()->keyBy('slug')->all(),
            fn (Guide $g) => Portable::guide($g, $r), fn (array $x) => $x['title'], fn (Guide $g) => $g->title);
        $sim['realisations'] = self::comparer($paquet->realisations, Realisation::query()->get()->keyBy('slug')->all(),
            fn (Realisation $x) => Portable::realisation($x, $r), fn (array $x) => $x['title'], fn (Realisation $x) => $x->title);
        $sim['categories'] = self::comparer($paquet->categories, ProduitCategorie::query()->get()->keyBy('slug')->all(),
            fn (ProduitCategorie $c) => Portable::categorie($c, $r), fn (array $x) => $x['title'], fn (ProduitCategorie $c) => $c->title);
        $sim['produits'] = self::comparer($paquet->produits, Produit::query()->get()->keyBy('sku')->all(),
            fn (Produit $p) => Portable::produit($p, $r), fn (array $x) => $x['title'], fn (Produit $p) => $p->title);
        // Fiche nouvelle dont l'adresse est déjà prise par une autre fiche du site : l'import échouerait.
        $adresses = Produit::query()->pluck('sku', 'slug')->all();
        foreach ($paquet->produits as $sku => $produit) {
            $autre = $adresses[$produit['slug'] ?? ''] ?? null;
            if ($autre !== null && $autre !== $sku && ! array_key_exists($autre, $paquet->produits)) {
                $sim['bloquants'][] = "La fiche « {$produit['title']} » ($sku) a l'adresse « {$produit['slug']} », déjà prise ici par la fiche $autre : renommez l'une des deux avant d'importer.";
            }
        }
        if ($mode === 'installation') {
            // Sur un CMS vierge, seules les pages de démonstration sont « absentes » : elles seront supprimées.
            $sim['pages'] = array_map(fn ($l) => $l['etat'] === 'absent' ? $l + ['demo' => true] : $l, $sim['pages']);
        }

        $menus = Menu::query()->get()->keyBy('location')->all();
        $sim['menus'] = [];
        foreach ($paquet->menus as $location => $menu) {
            $local = $menus[$location] ?? null;
            $sim['menus'][] = ['cle' => $location, 'titre' => $menu['name'] ?? $location,
                'etat' => ! $local ? 'nouveau' : (Portable::egal(Portable::menu($local, $r), $menu) ? 'identique' : 'modifie')];
        }

        $redirections = Redirect::query()->get()->keyBy('from_path')->all();
        $sim['redirections'] = [];
        foreach ($paquet->redirections as $from => $redirection) {
            $local = $redirections[$from] ?? null;
            $sim['redirections'][] = ['cle' => $from, 'titre' => $from.' → '.$redirection['to_path'],
                'etat' => ! $local ? 'nouveau' : (Portable::egal(Portable::redirection($local), $redirection) ? 'identique' : 'modifie')];
        }

        $reglages = Portable::reglages($r);
        $cles = array_keys(array_filter($paquet->reglages, fn ($v, $k) => ! array_key_exists($k, $reglages) || ! Portable::egal($reglages[$k], $v), ARRAY_FILTER_USE_BOTH));
        $sim['reglages'] = ['etat' => $cles ? 'modifie' : 'identique', 'cles' => $cles];
        $sim['theme'] = ['etat' => $paquet->theme === null || Portable::egal(Portable::theme(), $paquet->theme) ? 'identique' : (Portable::theme() ? 'modifie' : 'nouveau')];

        $locaux = Media::query()->get()->keyBy('uuid')->all();
        $sim['medias'] = [];
        foreach ($paquet->medias as $uuid => $fiche) {
            $local = $locaux[$uuid] ?? null;
            $sim['medias'][] = ['cle' => $uuid, 'titre' => $fiche['name'] ?? $uuid,
                'etat' => ! $local ? 'nouveau' : (self::empreinteLocale($local) === $paquet->empreinteMedia($uuid) && Portable::egal(array_diff_key(Portable::media($local), ['folder' => 1]), array_diff_key($fiche, ['files' => 1, 'folder' => 1])) ? 'identique' : 'modifie')];
        }

        // Références vers des contenus que ni le site ni le paquet ne connaissent : elles seront retirées.
        $connues = ['page' => array_merge(array_keys($paquet->pages), Page::query()->pluck('path')->all()),
            'realisation' => array_merge(array_keys($paquet->realisations), Realisation::query()->pluck('slug')->all()),
            'media' => array_merge(array_keys($paquet->medias), Media::query()->pluck('uuid')->all())];
        foreach (self::referencesDuPaquet($paquet) as $ref) {
            [$type, $cle] = explode(':', $ref, 2) + [1 => ''];
            if (isset($connues[$type]) && ! in_array($cle, $connues[$type], true)) {
                $sim['avertissements'][] = "Référence introuvable, retirée à l'import : $ref";
            }
        }
        foreach ((array) ($paquet->manifeste['references_perdues'] ?? []) as $perdue) {
            $sim['avertissements'][] = "Référence déjà absente du site d'origine : $perdue";
        }
        $sim['avertissements'] = array_values(array_unique($sim['avertissements']));

        return $sim;
    }

    /** Choix par défaut : tout remplacer en installation et en remplacement ; en mise à jour, n'ajouter que le nouveau. */
    public static function choixParDefaut(array $sim, ?string $choix = null): array
    {
        $choix ??= $sim['mode'] === 'mise-a-jour' ? 'ajouter' : 'remplacer';
        $tous = [];
        foreach (self::PAR_CONTENU as $groupe) {
            foreach ($sim[$groupe] ?? [] as $ligne) {
                if ($ligne['etat'] !== 'absent') {
                    $tous["$groupe:{$ligne['cle']}"] = $choix;
                }
            }
        }
        foreach (self::GROUPES as $groupe) {
            $tous[$groupe] = $choix;
        }

        return $tous;
    }

    /** Effet d'un choix sur un contenu : créer, remplacer, passer en brouillon, supprimer (démo), ou rien. */
    public static function action(string $etat, string $choix, string $mode, bool $demo = false): ?string
    {
        return match ($etat) {
            'nouveau' => $choix === 'ignorer' ? null : 'creer',
            'modifie' => $choix === 'remplacer' ? 'remplacer' : null,
            'absent' => match ($mode) {
                'remplacement' => 'brouillon',
                'installation' => $demo ? 'supprimer' : null,
                default => null,
            },
            default => null,
        };
    }

    /** Résumé en chiffres : « 12 nouveaux, 3 modifiés… » par groupe. */
    public static function resume(array $sim): array
    {
        $resume = [];
        foreach ([...self::PAR_CONTENU, 'medias', 'menus', 'redirections'] as $groupe) {
            $resume[$groupe] = array_count_values(array_column($sim[$groupe] ?? [], 'etat'));
        }

        return $resume;
    }

    /** Raison pour laquelle le site n'est pas vierge, ou null. Les pages de démonstration ne comptent pas. */
    public static function nonVierge(): ?string
    {
        $pages = Page::query()->get()->reject(fn (Page $p) => self::estDemo($p));
        $raisons = array_filter([
            $pages->count() ? $pages->count().' page(s)' : null,
            Guide::count() ? Guide::count().' guide(s)' : null,
            Realisation::count() ? Realisation::count().' réalisation(s)' : null,
            Produit::count() ? Produit::count().' fiche(s) produit' : null,
            Media::count() ? Media::count().' média(s)' : null,
        ]);

        return $raisons ? implode(', ', $raisons) : null;
    }

    public static function estDemo(Page $page): bool
    {
        return ($page->is_home && $page->seo('title') === DemoSeeder::HOME_SEO_TITLE) || $page->path === '/demonstration-des-blocs';
    }

    public static function empreinteLocale(Media $media): string
    {
        $disque = Storage::disk('public');
        $fichiers = [];
        foreach ($disque->files('media/'.$media->uuid) as $chemin) {
            $fichiers[basename($chemin)] = hash('sha256', (string) $disque->get($chemin));
        }
        ksort($fichiers);

        return hash('sha256', json_encode($fichiers));
    }

    /**
     * Différences bloc par bloc entre deux listes de blocs portables.
     *
     * @return list<array{rang: int, type: string, etat: string, champs: list<string>}>
     */
    public static function diffBlocs(array $avant, array $apres): array
    {
        $lignes = [];
        $n = max(count($avant), count($apres));
        for ($i = 0; $i < $n; $i++) {
            $a = $avant[$i] ?? null;
            $b = $apres[$i] ?? null;
            $type = (string) (($b ?? $a)['type'] ?? '?');
            $label = ($classe = Catalogue::find($type)) ? $classe::label() : $type;
            if ($a === null || $b === null) {
                $lignes[] = ['rang' => $i + 1, 'type' => $label, 'etat' => $a === null ? 'ajoute' : 'retire', 'champs' => []];
            } elseif (($a['type'] ?? null) !== ($b['type'] ?? null)) {
                $lignes[] = ['rang' => $i + 1, 'type' => $label, 'etat' => 'modifie', 'champs' => ['type de bloc : '.(($c = Catalogue::find((string) $a['type'])) ? $c::label() : $a['type']).' → '.$label]];
            } elseif (! Portable::egal($a, $b)) {
                $da = (array) ($a['data'] ?? []);
                $db = (array) ($b['data'] ?? []);
                $champs = array_values(array_filter(array_unique([...array_keys($da), ...array_keys($db)]),
                    fn ($k) => ! Portable::egal($da[$k] ?? null, $db[$k] ?? null)));
                $lignes[] = ['rang' => $i + 1, 'type' => $label, 'etat' => 'modifie', 'champs' => $champs];
            }
        }

        return $lignes;
    }

    /**
     * @param  array<string, array>  $paquet  contenus du paquet par clé
     * @param  array<string, object>  $site  contenus du site par clé
     */
    private static function comparer(array $paquet, array $site, callable $portable, callable $titrePaquet, callable $titreSite): array
    {
        $lignes = [];
        foreach ($paquet as $cle => $item) {
            $local = $site[$cle] ?? null;
            if (! $local) {
                $lignes[] = ['cle' => (string) $cle, 'titre' => $titrePaquet($item), 'etat' => 'nouveau', 'champs' => [], 'blocs' => []];

                continue;
            }
            $avant = array_diff_key($portable($local), Portable::HORS_COMPARAISON);
            $item = array_diff_key($item, Portable::HORS_COMPARAISON);
            if (Portable::egal($avant, $item)) {
                $lignes[] = ['cle' => (string) $cle, 'titre' => $titrePaquet($item), 'etat' => 'identique', 'champs' => [], 'blocs' => []];

                continue;
            }
            $champs = array_values(array_filter(array_keys(array_diff_key($item, ['blocks' => 1])), fn ($k) => ! Portable::egal($avant[$k] ?? null, $item[$k])));
            $lignes[] = ['cle' => (string) $cle, 'titre' => $titrePaquet($item), 'etat' => 'modifie', 'champs' => $champs,
                'blocs' => self::diffBlocs((array) ($avant['blocks'] ?? []), (array) ($item['blocks'] ?? []))];
        }
        foreach ($site as $cle => $local) {
            if (! array_key_exists($cle, $paquet)) {
                $lignes[] = ['cle' => (string) $cle, 'titre' => $titreSite($local), 'etat' => 'absent', 'champs' => [], 'blocs' => []];
            }
        }

        return $lignes;
    }

    /** @return list<string> toutes les références portables du paquet (« page:/tarifs »…) */
    private static function referencesDuPaquet(Paquet $paquet): array
    {
        $refs = [];
        $walk = function ($node) use (&$walk, &$refs) {
            if (is_string($node) && preg_match('/^(page|media|realisation):/', $node)) {
                $refs[] = $node;
            } elseif (is_array($node)) {
                array_walk($node, $walk);
            }
        };
        $walk([$paquet->pages, $paquet->guides, $paquet->realisations, $paquet->categories, $paquet->produits, $paquet->menus, $paquet->reglages]);

        return array_values(array_unique($refs));
    }
}
