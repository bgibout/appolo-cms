<?php

namespace Appolo\Cms\Http\Controllers;

use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Redirect;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Seo;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Affiche une page du site par son adresse ; sinon suit une redirection enregistrée ; sinon 404. */
class PageController
{
    public function show(Request $request): Response
    {
        $path = Redirect::normalize($request->getPathInfo());
        $page = Page::published()->where('path', $path)->first();

        // Rubrique des guides à une autre adresse que /guides (Configuration › Rubriques).
        if (! $page && ($racine = Guide::racine()) !== '/guides') {
            if ($path === $racine) {
                return app(GuideController::class)->index($request);
            }
            if (preg_match('#^'.preg_quote($racine, '#').'/([a-z0-9-]+)$#', $path, $m) && Guide::published()->where('slug', $m[1])->exists()) {
                return app(GuideController::class)->show($request, $m[1]);
            }
        }

        if (! $page) {
            return Redirect::pour($request) ?? abort(404);
        }

        return $this->render($page);
    }

    /** Aperçu d'une page, publiée ou non, par lien signé (bouton « Aperçu » de l'admin). */
    public function preview(Page $page): Response
    {
        return $this->render($page, preview: true)->withHeaders(['X-Robots-Tag' => 'noindex, nofollow']);
    }

    private function render(Page $page, bool $preview = false): Response
    {
        return response()->view('cms::page', self::viewData($page, $preview));
    }

    /** Variables du gabarit d'une page, reprises par l'aperçu en direct de l'éditeur. */
    public static function viewData(Page $page, bool $preview = false): array
    {
        $title = $page->seo('title') ?: $page->title.($page->is_home ? '' : ' · '.Setting::siteName());

        return [
            'page' => $page,
            'title' => $title,
            'description' => $page->seo('description'),
            'canonical' => $page->seo('canonical') ?: url($page->path),
            'noindex' => $preview || $page->seo('noindex'),
            'shareImage' => $page->seo('image_media') ?: Setting::get('image_partage_media'),
            'preview' => $preview,
            'jsonLd' => self::jsonLd($page),
        ];
    }

    /** Données structurées : l'éditeur et le logiciel sur l'accueil, l'éditeur sur À propos, l'offre sur Tarifs, le fil d'Ariane ailleurs. */
    private static function jsonLd(Page $page): array
    {
        $nodes = [];
        if ($page->is_home || $page->path === '/a-propos') {
            $nodes[] = Seo::organization();
        }
        if (($page->is_home || $page->path === '/tarifs') && ($software = Seo::software())) {
            $nodes[] = $software;
        }
        if (! $page->is_home) {
            $nodes[] = Seo::breadcrumb(Seo::pageTrail($page));
        }

        return $nodes;
    }
}
