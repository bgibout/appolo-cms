<?php

namespace Appolo\Cms\Paquet;

use Appolo\Cms\Blocks\Schema as BlockSchema;
use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Redirect;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Theme;
use Composer\InstalledVersions;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Fabrique le paquet du site (.cmspack.zip, format appolo-cms/1) : pages, guides, réalisations, menus, redirections,
 * réglages, thème (avec les polices déposées), catégories et fiches de la boutique, et médias avec leurs fichiers. Jamais dedans :
 * comptes (équipe et clients de la boutique), demandes, commandes, révisions, secrets (fichier .env).
 */
class Exporteur
{
    public const FORMAT = 'appolo-cms/1';

    /** Écrit le paquet dans $fichier et renvoie le manifeste. */
    public function exporter(string $fichier): array
    {
        $r = References::pourExport();
        $zip = new ZipArchive;
        if ($zip->open($fichier, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Impossible d'écrire le paquet : $fichier");
        }
        $empreintes = [];
        $ecrire = function (string $chemin, string $contenu) use ($zip, &$empreintes) {
            $zip->addFromString($chemin, $contenu);
            $empreintes[$chemin] = hash('sha256', $contenu);
        };
        $json = fn (mixed $data) => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $blocs = [];
        $pages = Page::query()->orderBy('path')->get();
        foreach ($pages as $page) {
            $ecrire('pages/'.self::nomFichier($page->path).'.json', $json(Portable::page($page, $r)));
            $blocs = array_merge($blocs, $page->blocks ?? []);
        }
        foreach (Guide::query()->orderBy('slug')->get() as $guide) {
            $ecrire("guides/{$guide->slug}.json", $json(Portable::guide($guide, $r)));
            $blocs = array_merge($blocs, $guide->blocks ?? []);
        }
        foreach (Realisation::query()->orderBy('slug')->get() as $realisation) {
            $ecrire("realisations/{$realisation->slug}.json", $json(Portable::realisation($realisation, $r)));
            $blocs = array_merge($blocs, $realisation->blocks ?? []);
        }
        foreach (ProduitCategorie::query()->orderBy('slug')->get() as $categorie) {
            $ecrire("boutique/categories/{$categorie->slug}.json", $json(Portable::categorie($categorie, $r)));
        }
        $produits = Produit::query()->orderBy('slug')->get();
        foreach ($produits as $produit) {
            $ecrire("boutique/produits/{$produit->slug}.json", $json(Portable::produit($produit, $r)));
            $blocs = array_merge($blocs, $produit->blocks ?? []);
        }
        $ecrire('menus.json', $json(Menu::query()->orderBy('location')->get()->map(fn (Menu $m) => Portable::menu($m, $r))->values()));
        $ecrire('redirections.json', $json(Redirect::query()->orderBy('from_path')->get()->map(fn (Redirect $x) => Portable::redirection($x))->values()));
        $ecrire('reglages.json', $json(Portable::reglages($r)));
        $ecrire('theme/jetons.json', $json($theme = Portable::theme()));

        $disque = Storage::disk('public');
        // Polices déposées par le site : leurs fichiers voyagent sous polices/, à côté du thème.
        foreach ((array) ($theme['polices'] ?? []) as $police) {
            $chemin = Theme::fichierPolice($police['fichier'] ?? null);
            if ($chemin !== null && $disque->exists($chemin)) {
                $ecrire($chemin, (string) $disque->get($chemin));
            }
        }
        $medias = [];
        foreach (Media::query()->with('folder')->orderBy('id')->get() as $media) {
            $fiche = Portable::media($media);
            $fiche['files'] = [];
            foreach ($disque->files('media/'.$media->uuid) as $chemin) {
                $nom = basename($chemin);
                $ecrire("medias/{$media->uuid}/$nom", (string) $disque->get($chemin));
                $fiche['files'][] = $nom;
            }
            sort($fiche['files']);
            $medias[] = $fiche;
        }
        $ecrire('medias/medias.json', $json($medias));

        $manifeste = [
            'format' => self::FORMAT,
            'cms' => self::versionCms(),
            'site' => Setting::siteName(),
            'origine' => config('app.url'),
            'cree_le' => now()->toIso8601String(),
            'blocs' => $manifesteBlocs = BlockSchema::manifest($blocs),
            'requis' => Prerequis::pourExport($manifesteBlocs),
            'contenus' => ['pages' => $pages->count(), 'guides' => Guide::count(), 'realisations' => Realisation::count(),
                'categories' => ProduitCategorie::count(), 'produits' => $produits->count(), 'medias' => count($medias)],
            'references_perdues' => array_values(array_unique($r->manquantes)),
            'fichiers' => $empreintes,
        ];
        $zip->addFromString('manifest.json', $json($manifeste));
        $zip->close();

        return $manifeste;
    }

    /** « / » → _accueil (aucune adresse ne commence par « _ »), « /offres/tarifs » → offres--tarifs. */
    public static function nomFichier(string $path): string
    {
        return $path === '/' ? '_accueil' : str_replace('/', '--', trim($path, '/'));
    }

    public static function versionCms(): string
    {
        try {
            return (string) InstalledVersions::getPrettyVersion('appolo/cms');
        } catch (\Throwable) {
            return 'inconnue';
        }
    }
}
