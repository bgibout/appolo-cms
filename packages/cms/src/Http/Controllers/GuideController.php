<?php

namespace Appolo\Cms\Http\Controllers;

use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Rubrique Guides : liste (filtrable par catégorie) et article. */
class GuideController
{
    public function index(Request $request): Response
    {
        if ($ailleurs = $this->ailleurs($request)) {
            return $ailleurs;
        }
        $categorie = array_key_exists((string) $request->query('categorie'), Guide::categories()) ? $request->query('categorie') : null;
        $guides = Guide::published()->when($categorie, fn ($q) => $q->where('categorie', $categorie))->latest('published_at')->get();

        return response()->view('cms::guides.index', [
            'guides' => $guides,
            'categorie' => $categorie,
            'categories' => array_intersect_key(Guide::categories(), array_flip(Guide::published()->distinct()->pluck('categorie')->all())),
            'rangees' => Guide::pagesRangees(),
            'title' => ($categorie ? Guide::categories()[$categorie].' : '.mb_strtolower(Guide::rubrique()) : (Setting::get('guides_titre_seo') ?: Setting::get('guides_titre'))).' · '.Setting::siteName(),
            'description' => Setting::get('guides_description') ?: Setting::get('guides_intro'),
            // Une seule adresse indexée pour la liste : les filtres par catégorie renvoient vers /guides.
            'canonical' => url(Guide::racine()),
            'noindex' => $categorie !== null,
            'shareImage' => Setting::get('image_partage_media'),
            'jsonLd' => [Seo::breadcrumb([['Accueil', '/'], [Guide::rubrique(), Guide::racine()]])],
        ]);
    }

    /** Rubrique à une autre adresse : /guides et /guides/{slug} y renvoient. */
    private function ailleurs(Request $request, string $suite = ''): ?Response
    {
        return $request->is('guides', 'guides/*') && Guide::racine() !== '/guides'
            ? redirect(Guide::racine().$suite.($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301) : null;
    }

    public function show(Request $request, string $slug): Response
    {
        if ($ailleurs = $this->ailleurs($request, '/'.$slug)) {
            return $ailleurs;
        }
        $guide = Guide::published()->where('slug', $slug)->first();

        // Une page peut être rangée sous la rubrique (« /guides/tutos ») ; sinon redirection enregistrée ou 404.
        return $guide ? $this->render($guide) : app(PageController::class)->show($request);
    }

    /** Aperçu d'un guide, publié ou non, par lien signé (bouton « Aperçu » de l'admin). */
    public function preview(Guide $guide): Response
    {
        return $this->render($guide, preview: true)->withHeaders(['X-Robots-Tag' => 'noindex, nofollow']);
    }

    private function render(Guide $guide, bool $preview = false): Response
    {
        return response()->view('cms::guides.show', self::viewData($guide, $preview));
    }

    /** Variables du gabarit d'un guide, reprises par l'aperçu en direct de l'éditeur. */
    public static function viewData(Guide $guide, bool $preview = false): array
    {
        return [
            'guide' => $guide,
            'title' => $guide->seo('title') ?: $guide->title.' · '.Setting::siteName(),
            'description' => $guide->seo('description') ?: Str::limit((string) $guide->chapo, 155),
            'canonical' => $guide->url(),
            'noindex' => $preview || $guide->seo('noindex'),
            'shareImage' => $guide->seo('image_media') ?: $guide->cover_media,
            'ogType' => 'article',
            'preview' => $preview,
            'jsonLd' => array_values(array_filter([
                Seo::article($guide),
                Seo::breadcrumb([['Accueil', '/'], [Guide::rubrique(), Guide::racine()], [$guide->title, $guide->path()]]),
                Seo::faq($guide->questions()),
            ])),
        ];
    }

    public static function previewUrl(Guide $guide): string
    {
        return URL::temporarySignedRoute('guides.preview', now()->addHour(), $guide);
    }
}
