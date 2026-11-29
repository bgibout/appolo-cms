<?php

namespace Appolo\Cms\Http\Controllers;

use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Rubrique Réalisations : liste (filtrable par service) et fiche projet. Introuvable si la rubrique est désactivée. */
class RealisationController
{
    public function index(Request $request): Response
    {
        abort_unless(Realisation::active(), 404);
        $services = Realisation::services();
        $service = array_key_exists((string) $request->query('service'), $services) ? $request->query('service') : null;
        $realisations = Realisation::published()->ordered()->get()
            ->when($service, fn ($c) => $c->filter(fn (Realisation $r) => in_array($service, (array) $r->services, true))->values());
        $presents = Realisation::published()->get()->flatMap(fn (Realisation $r) => (array) $r->services)->unique()->all();
        $titre = (string) Setting::get('realisations_titre');

        return response()->view('cms::realisations.index', [
            'realisations' => $realisations,
            'service' => $service,
            'services' => array_intersect_key($services, array_flip($presents)),
            'titre' => $titre,
            'title' => ($service ? $services[$service].' : '.Str::lower($titre) : $titre).' · '.Setting::siteName(),
            'description' => Setting::get('realisations_intro'),
            // Une seule adresse indexée pour la liste : les filtres par service renvoient vers /realisations.
            'canonical' => url('/realisations'),
            'noindex' => $service !== null,
            'shareImage' => Setting::get('image_partage_media'),
            'jsonLd' => [Seo::breadcrumb([['Accueil', '/'], [$titre, '/realisations']])],
        ]);
    }

    public function show(string $slug): Response
    {
        abort_unless(Realisation::active(), 404);

        return response()->view('cms::realisations.show', self::viewData(Realisation::published()->where('slug', $slug)->firstOrFail()));
    }

    /** Aperçu d'une réalisation, publiée ou non, par lien signé (bouton « Aperçu » de l'admin). */
    public function preview(Realisation $realisation): Response
    {
        return response()->view('cms::realisations.show', self::viewData($realisation, preview: true))
            ->withHeaders(['X-Robots-Tag' => 'noindex, nofollow']);
    }

    /** Variables du gabarit d'une fiche, reprises par l'aperçu en direct de l'éditeur. */
    public static function viewData(Realisation $realisation, bool $preview = false): array
    {
        $titre = (string) Setting::get('realisations_titre');

        return [
            'realisation' => $realisation,
            'rubrique' => $titre,
            'title' => $realisation->seo('title') ?: $realisation->title.' · '.Setting::siteName(),
            'description' => $realisation->seo('description') ?: Str::limit((string) $realisation->chapo, 155),
            'canonical' => $realisation->url(),
            'noindex' => $preview || $realisation->seo('noindex'),
            'shareImage' => $realisation->seo('image_media') ?: $realisation->cover_media,
            'preview' => $preview,
            'jsonLd' => [
                Seo::creativeWork($realisation),
                Seo::breadcrumb([['Accueil', '/'], [$titre, '/realisations'], [$realisation->title, $realisation->path()]]),
            ],
        ];
    }

    public static function previewUrl(Realisation $realisation): string
    {
        return URL::temporarySignedRoute('realisations.preview', now()->addHour(), $realisation);
    }
}
