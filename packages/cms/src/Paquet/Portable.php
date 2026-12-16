<?php

namespace Appolo\Cms\Paquet;

use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Redirect;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Integrations;

/**
 * Forme portable de chaque contenu, telle qu'elle est écrite dans le paquet. La simulation compare la forme portable
 * du site à celle du paquet : deux contenus égaux sous cette forme sont « identiques ».
 */
class Portable
{
    /** Champs qui voyagent sans compter dans la comparaison (la date de modification d'origine, gardée à l'import). */
    public const HORS_COMPARAISON = ['modifie_le' => 1];

    /** Réglages qui ne voyagent pas : propres à l'installation (le thème a son propre fichier). */
    // Thème (transporté à part) et liaisons propres à l'installation (Gestion, destinataires, clés).
    public const REGLAGES_EXCLUS = ['theme', ...Integrations::CLES];

    public static function page(Page $page, References $r): array
    {
        return [
            'path' => $page->path,
            'parent' => $page->parent_id ? Page::query()->whereKey($page->parent_id)->value('path') : null,
            'slug' => $page->slug,
            'is_home' => (bool) $page->is_home,
            'title' => $page->title,
            'status' => $page->status,
            'published_at' => $page->published_at?->toIso8601String(),
            'modifie_le' => $page->updated_at?->toIso8601String(),
            'seo' => $r->structure($page->seo ?? []),
            'blocks' => $r->blocs($page->blocks),
        ];
    }

    public static function guide(Guide $guide, References $r): array
    {
        return [
            'slug' => $guide->slug,
            'title' => $guide->title,
            'categorie' => $guide->categorie,
            'chapo' => $guide->chapo,
            'cover_media' => $r->valeur('media', $guide->cover_media),
            'author' => $guide->author,
            'faq' => array_values($guide->faq ?? []),
            'status' => $guide->status,
            'published_at' => $guide->published_at?->toIso8601String(),
            'modifie_le' => $guide->updated_at?->toIso8601String(),
            'seo' => $r->structure($guide->seo ?? []),
            'blocks' => $r->blocs($guide->blocks),
        ];
    }

    public static function realisation(Realisation $realisation, References $r): array
    {
        return [
            'slug' => $realisation->slug,
            'title' => $realisation->title,
            'client' => $realisation->client,
            'annee' => $realisation->annee,
            'services' => array_values($realisation->services ?? []),
            'chapo' => $realisation->chapo,
            'cover_media' => $r->valeur('media', $realisation->cover_media),
            'lien' => $realisation->lien,
            'equipe' => array_values($realisation->equipe ?? []),
            'outils' => array_values($realisation->outils ?? []),
            'en_avant' => (bool) $realisation->en_avant,
            'status' => $realisation->status,
            'published_at' => $realisation->published_at?->toIso8601String(),
            'modifie_le' => $realisation->updated_at?->toIso8601String(),
            'seo' => $r->structure($realisation->seo ?? []),
            'blocks' => $r->blocs($realisation->blocks),
        ];
    }

    /** Catégorie de la boutique, désignée par son adresse (slug). */
    public static function categorie(ProduitCategorie $categorie, References $r): array
    {
        return [
            'slug' => $categorie->slug,
            'title' => $categorie->title,
            'chapo' => $categorie->chapo,
            'cover_media' => $r->valeur('media', $categorie->cover_media),
            'ordre' => (int) $categorie->ordre,
            'active' => (bool) $categorie->active,
            'pros' => (bool) $categorie->pros,
            'modifie_le' => $categorie->updated_at?->toIso8601String(),
            'seo' => $r->structure($categorie->seo ?? []),
        ];
    }

    /** Fiche produit, désignée par son code (sku) : celui de l'article dans APPOLO Gestion. Prix et stock n'y sont pas. */
    public static function produit(Produit $produit, References $r): array
    {
        return [
            'sku' => $produit->sku,
            'slug' => $produit->slug,
            'title' => $produit->title,
            'categorie' => $produit->categorie_id ? ProduitCategorie::query()->whereKey($produit->categorie_id)->value('slug') : null,
            'chapo' => $produit->chapo,
            'photos' => array_values(array_filter(array_map(fn ($id) => $r->valeur('media', $id), (array) ($produit->photos ?? [])))),
            'caracteristiques' => array_values($produit->caracteristiques ?? []),
            'marque' => $produit->marque,
            'conditionnement' => $produit->conditionnement,
            'unite' => $produit->unite,
            'formules' => array_values($produit->formules ?? []),
            'options' => array_values($produit->options ?? []),
            'en_avant' => (bool) $produit->en_avant,
            'ordre' => (int) $produit->ordre,
            'status' => $produit->status,
            'published_at' => $produit->published_at?->toIso8601String(),
            'modifie_le' => $produit->updated_at?->toIso8601String(),
            'seo' => $r->structure($produit->seo ?? []),
            'blocks' => $r->blocs($produit->blocks),
        ];
    }

    public static function menu(Menu $menu, References $r): array
    {
        return ['location' => $menu->location, 'name' => $menu->name, 'items' => $r->menu($menu->items)];
    }

    public static function redirection(Redirect $redirect): array
    {
        return ['from_path' => $redirect->from_path, 'to_path' => $redirect->to_path, 'status_code' => (int) $redirect->status_code, 'note' => $redirect->note];
    }

    /** Réglages enregistrés (pas les valeurs par défaut), sans le thème. */
    public static function reglages(References $r): array
    {
        $valeurs = Setting::query()->pluck('value', 'key')->except(self::REGLAGES_EXCLUS)->all();
        ksort($valeurs);

        return $r->structure($valeurs);
    }

    public static function theme(): ?array
    {
        $theme = Setting::query()->where('key', 'theme')->value('value');

        return is_array($theme) ? $theme : null;
    }

    /** Fiche d'un média ; ses fichiers voyagent à côté, sous medias/{uuid}/. */
    public static function media(Media $media): array
    {
        return [
            'uuid' => $media->uuid,
            'folder' => $media->folder?->name,
            'type' => $media->type,
            'name' => $media->name,
            'original_name' => $media->original_name,
            'mime' => $media->mime,
            'size' => (int) $media->size,
            'width' => $media->width,
            'height' => $media->height,
            'variants' => $media->variants,
            'alt' => $media->alt,
            'credit' => $media->credit,
            'caption' => $media->caption,
            'focal_x' => (int) $media->focal_x,
            'focal_y' => (int) $media->focal_y,
        ];
    }

    /** Tableau rangé (clés triées à toute profondeur), pour comparer deux formes portables. */
    public static function normaliser(mixed $data): mixed
    {
        if (! is_array($data)) {
            return $data;
        }
        $data = array_map([self::class, 'normaliser'], $data);
        if (! array_is_list($data)) {
            ksort($data);
        }

        return $data;
    }

    public static function egal(mixed $a, mixed $b): bool
    {
        return json_encode(self::normaliser($a)) === json_encode(self::normaliser($b));
    }
}
