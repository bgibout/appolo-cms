<?php

namespace Appolo\Cms\Http\Controllers;

use Appolo\Cms\Boutique\Offre;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
use Appolo\Cms\Models\Redirect;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Seo;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rubrique Boutique : accueil (catégories, produits mis en avant), catégorie, fiche produit. Introuvable si le module
 * est désactivé ; une fiche dont la gestion ne propose plus l'article est introuvable aussi.
 */
class BoutiqueController
{
    public function index(): Response
    {
        abort_unless(Produit::active(), 404);
        $produits = Produit::enVente();
        $categories = ProduitCategorie::query()->visibles()->ouvertes()->get()
            ->filter(fn (ProduitCategorie $c) => $produits->contains('categorie_id', $c->id))->values();
        $titre = (string) Setting::get('boutique_titre');

        return response()->view('cms::boutique.index', [
            'titre' => $titre,
            'categories' => $categories,
            'produits' => $produits,
            'title' => $titre.' · '.Setting::siteName(),
            'description' => Setting::get('boutique_intro'),
            'canonical' => url('/boutique'),
            'shareImage' => Setting::get('image_partage_media'),
            'jsonLd' => [Seo::breadcrumb([['Accueil', '/'], [$titre, '/boutique']])],
        ]);
    }

    public function categorie(string $categorie): Response
    {
        abort_unless(Produit::active(), 404);
        $trouvee = ProduitCategorie::query()->where('active', true)->where('slug', $categorie)->first();
        if (! $trouvee) {
            return Redirect::pour(request()) ?? abort(404);
        }
        $categorie = $trouvee;
        $titre = (string) Setting::get('boutique_titre');

        return response()->view('cms::boutique.categorie', [
            'rubrique' => $titre,
            'categorie' => $categorie,
            'categories' => ProduitCategorie::query()->visibles()->ouvertes()->get(),
            'produits' => Produit::enVente(Produit::query()->where('categorie_id', $categorie->id)),
            'title' => $categorie->seo('title') ?: $categorie->title.' · '.Setting::siteName(),
            'description' => $categorie->seo('description') ?: Str::limit((string) $categorie->chapo, 155),
            'canonical' => $categorie->url(),
            'noindex' => (bool) $categorie->seo('noindex'),
            'shareImage' => $categorie->seo('image_media') ?: $categorie->cover_media,
            'jsonLd' => [Seo::breadcrumb([['Accueil', '/'], [$titre, '/boutique'], [$categorie->title, $categorie->path()]])],
        ]);
    }

    public function produit(string $categorie, string $produit): Response
    {
        abort_unless(Produit::active(), 404);
        $fiche = Produit::query()->published()->with('categorie')->where('slug', $produit)->firstOrFail();
        abort_unless($fiche->article() !== null, 404);
        // Ancienne catégorie dans l'adresse : une seule adresse par fiche.
        if ($fiche->categorie?->slug !== $categorie) {
            return redirect($fiche->path(), 301);
        }

        return response()->view('cms::boutique.produit', self::viewData($fiche));
    }

    /** Aperçu d'une fiche, publiée ou non, par lien signé (bouton « Aperçu » de l'admin). */
    public function preview(Produit $produit): Response
    {
        return response()->view('cms::boutique.produit', self::viewData($produit, preview: true))
            ->withHeaders(['X-Robots-Tag' => 'noindex, nofollow']);
    }

    /** Variables du gabarit d'une fiche, reprises par l'aperçu en direct de l'éditeur. */
    public static function viewData(Produit $produit, bool $preview = false): array
    {
        $titre = (string) Setting::get('boutique_titre');
        $offre = Offre::pour($produit);
        $ariane = [['Accueil', '/'], [$titre, '/boutique']];
        if ($produit->categorie) {
            $ariane[] = [$produit->categorie->title, $produit->categorie->path()];
        }
        $ariane[] = [$produit->title, $produit->path()];

        return [
            'produit' => $produit,
            'offre' => $offre,
            'rubrique' => $titre,
            'ariane' => $ariane,
            'title' => $produit->seo('title') ?: $produit->title.' · '.Setting::siteName(),
            'description' => $produit->seo('description') ?: Str::limit((string) $produit->chapo, 155),
            'canonical' => $produit->url(),
            'noindex' => $preview || $produit->seo('noindex'),
            'shareImage' => $produit->seo('image_media') ?: $produit->vignette(),
            'preview' => $preview,
            'jsonLd' => [self::jsonLd($produit, $offre), Seo::breadcrumb($ariane)],
        ];
    }

    public static function previewUrl(Produit $produit): string
    {
        return URL::temporarySignedRoute('boutique.preview', now()->addHour(), $produit);
    }

    /** Données structurées Product : l'offre seulement si le prix est public (jamais le prix pro). */
    private static function jsonLd(Produit $produit, array $offre): array
    {
        $images = array_values(array_filter(array_map(fn (int $id) => Media::cached($id)?->url(1600), $produit->photosListe())));

        return array_filter([
            '@type' => 'Product',
            'name' => $produit->title,
            'description' => $produit->seo('description') ?: $produit->chapo,
            'sku' => $produit->sku,
            'gtin13' => preg_match('/^\d{13}$/', (string) ($produit->article()['ean'] ?? '')) ? $produit->article()['ean'] : null,
            'image' => $images ?: null,
            'brand' => ['@type' => 'Brand', 'name' => filled($produit->marque) ? $produit->marque : Setting::siteName()],
            'url' => $produit->url(),
            'offers' => $offre['prix_ttc'] !== null ? [
                '@type' => 'Offer',
                'price' => number_format((float) $offre['prix_ttc'], 2, '.', ''),
                'priceCurrency' => 'EUR',
                'availability' => $offre['disponible'] ? 'https://schema.org/InStock' : 'https://schema.org/BackOrder',
                'url' => $produit->url(),
                'seller' => ['@id' => url('/').'#appolo'],
            ] : null,
        ]);
    }
}
