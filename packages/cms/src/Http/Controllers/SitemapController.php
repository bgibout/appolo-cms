<?php

namespace Appolo\Cms\Http\Controllers;

use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * Plan du site pour les moteurs : pages publiées et indexables (sans adresse canonique ailleurs), liste et articles
 * des guides. Une seule adresse par page, sur l'hôte canonique (CANONICAL_HOST en production).
 */
class SitemapController
{
    public function sitemap(): Response
    {
        // toBase() : sans page indexable, map() garderait une collection Eloquent, qui refuse ensuite les tableaux.
        $urls = Page::published()->orderBy('path')->get()->toBase()
            ->reject(fn (Page $p) => $p->seo('noindex') || filled($p->seo('canonical')))
            ->map(fn (Page $p) => ['loc' => url($p->path), 'lastmod' => $p->updated_at]);

        $guides = Guide::published()->latest('published_at')->get()->reject(fn (Guide $g) => $g->seo('noindex'));
        if ($guides->isNotEmpty()) {
            // Une page du site peut porter la rubrique : elle est déjà dans la liste.
            if (! $urls->contains('loc', url(Guide::racine()))) {
                $urls->push(['loc' => url(Guide::racine()), 'lastmod' => $guides->max('updated_at')]);
            }
            $urls = $urls->merge($guides->map(fn (Guide $g) => ['loc' => $g->url(), 'lastmod' => $g->updated_at]));
        }

        $realisations = Realisation::active() ? Realisation::published()->ordered()->get()->reject(fn (Realisation $r) => $r->seo('noindex')) : collect();
        if ($realisations->isNotEmpty()) {
            $urls->push(['loc' => url('/realisations'), 'lastmod' => $realisations->max('updated_at')]);
            $urls = $urls->merge($realisations->map(fn (Realisation $r) => ['loc' => $r->url(), 'lastmod' => $r->updated_at]));
        }

        $produits = Produit::active() ? Produit::enVente()->reject(fn (Produit $p) => $p->seo('noindex')) : collect();
        if ($produits->isNotEmpty()) {
            $urls->push(['loc' => url('/boutique'), 'lastmod' => $produits->max('updated_at')]);
            $categories = ProduitCategorie::query()->visibles()->ouvertes(false)->get()->filter(fn (ProduitCategorie $c) => $produits->contains('categorie_id', $c->id) && ! $c->seo('noindex'));
            $urls = $urls->merge($categories->map(fn (ProduitCategorie $c) => ['loc' => $c->url(), 'lastmod' => $c->updated_at]));
            $urls = $urls->merge($produits->map(fn (Produit $p) => ['loc' => $p->url(), 'lastmod' => $p->updated_at]));
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($u['loc']).'</loc>'.($u['lastmod'] ? '<lastmod>'.$u['lastmod']->toAtomString().'</lastmod>' : '').'</url>'."\n";
        }

        return response($xml.'</urlset>'."\n")->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** Hors production, rien n'est à explorer ; en production, tout sauf l'admin, l'aperçu et les formulaires. */
    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /apercu/', 'Disallow: /formulaires/', '', 'Sitemap: '.url('/sitemap.xml')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** /favicon.ico : redirection vers l'icône réglée en admin, 404 sans icône. */
    public function favicon(): RedirectResponse
    {
        $icone = Media::cached(Setting::get('icone_media'));
        abort_unless($icone, 404);

        return redirect()->away($icone->url(), 301);
    }
}
