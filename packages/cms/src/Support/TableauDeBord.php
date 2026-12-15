<?php

namespace Appolo\Cms\Support;

use Appolo\Cms\Distribution\Depot;
use Appolo\Cms\Distribution\Version;
use Appolo\Cms\Models\Commande;
use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Diagnostic;
use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Realisation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Chiffres et listes du tableau de bord de l'admin : ce qui attend une action (demandes, commandes, diagnostics)
 * et l'état du site (contenus modifiés, points à corriger pour le référencement, version du CMS).
 */
class TableauDeBord
{
    /** Nombre d'éléments montrés par liste ; le reste est résumé par « et N autres ». */
    public const LIGNES = 5;

    /** @return array{nouvelles: int, echecs: int, dernieres: Collection<int, Demande>} */
    public static function demandes(): array
    {
        return [
            'nouvelles' => Demande::where('statut', 'nouvelle')->count(),
            'echecs' => Demande::where('gestion_status', 'echec')->count(),
            'dernieres' => Demande::where('statut', 'nouvelle')->latest()->limit(self::LIGNES)->get(),
        ];
    }

    /** @return array{payees: int, montant: float, a_payer: int, dernieres: Collection<int, Commande>} */
    public static function commandes(): array
    {
        $semaine = Commande::where('statut', Commande::PAYEE)->where('payee_at', '>=', now()->subDays(7));

        return [
            'payees' => (clone $semaine)->count(),
            'montant' => (float) (clone $semaine)->sum('montant_ttc'),
            'a_payer' => Commande::where('statut', Commande::A_PAYER)->count(),
            'dernieres' => Commande::latest()->limit(self::LIGNES)->get(),
        ];
    }

    /** @return array{semaine: int, moyenne: ?int, derniers: Collection<int, Diagnostic>} */
    public static function diagnostics(): array
    {
        $semaine = Diagnostic::where('created_at', '>=', now()->subDays(7));
        $moyenne = (clone $semaine)->where('statut', 'termine')->avg('score');

        return [
            'semaine' => (clone $semaine)->count(),
            'moyenne' => $moyenne === null ? null : (int) round((float) $moyenne),
            'derniers' => Diagnostic::latest()->limit(self::LIGNES)->get(),
        ];
    }

    /**
     * Pages, guides et réalisations modifiés en dernier, tous types confondus.
     *
     * @return Collection<int, array{type: string, titre: string, statut: string, date: Carbon, par: ?string, url: string}>
     */
    public static function modifies(): Collection
    {
        $lignes = Page::with('editor')->latest('updated_at')->limit(self::LIGNES)->get()
            ->map(fn (Page $p) => self::ligne('Page', $p, $p->editor?->name, route('filament.admin.resources.pages.edit', $p)));
        $lignes = $lignes->concat(Guide::latest('updated_at')->limit(self::LIGNES)->get()
            ->map(fn (Guide $g) => self::ligne('Guide', $g, null, route('filament.admin.resources.guides.edit', $g))));
        if (Realisation::active()) {
            $lignes = $lignes->concat(Realisation::latest('updated_at')->limit(self::LIGNES)->get()
                ->map(fn (Realisation $r) => self::ligne('Réalisation', $r, null, route('filament.admin.resources.realisations.edit', $r))));
        }

        return $lignes->sortByDesc('date')->take(self::LIGNES)->values();
    }

    /** @return array{brouillons: int, programmees: int} */
    public static function enAttente(): array
    {
        $modeles = array_filter([Page::class, Guide::class, Realisation::active() ? Realisation::class : null]);

        return [
            'brouillons' => array_sum(array_map(fn ($m) => $m::where('status', 'brouillon')->count(), $modeles)),
            'programmees' => array_sum(array_map(fn ($m) => $m::where('status', 'programmee')->count(), $modeles)),
        ];
    }

    /**
     * Points à corriger pour le référencement, avec un lien vers chaque élément. Une page publiée sans description
     * n'en a aucune dans les résultats (les guides et réalisations prennent leur chapô à défaut) ; une image employée
     * sans texte alternatif est muette pour les lecteurs d'écran et les moteurs.
     *
     * @return list<array{titre: string, aide: string, total: int, elements: list<array{nom: string, url: string}>}>
     */
    public static function aCorriger(): array
    {
        $sansDescription = fn (Model $m) => blank($m->seo['description'] ?? null);
        $points = [];

        $pages = Page::whereIn('status', ['publiee', 'programmee'])->orderBy('title')->get(['id', 'title', 'is_home', 'seo'])->filter($sansDescription);
        $points[] = [
            'titre' => 'Pages publiées sans description',
            'aide' => 'Le texte sous le titre dans Google : à écrire dans l\'onglet Référencement de la page.',
            'total' => $pages->count(),
            'elements' => $pages->take(self::LIGNES)->map(fn (Page $p) => ['nom' => $p->title, 'url' => route('filament.admin.resources.pages.edit', $p)])->values()->all(),
        ];

        $contenus = Guide::whereIn('status', ['publiee', 'programmee'])->orderBy('title')->get(['id', 'title', 'chapo', 'seo'])
            ->filter(fn (Guide $g) => $sansDescription($g) && blank($g->chapo))
            ->map(fn (Guide $g) => ['nom' => 'Guide « '.$g->title.' »', 'url' => route('filament.admin.resources.guides.edit', $g)]);
        if (Realisation::active()) {
            $contenus = $contenus->concat(Realisation::whereIn('status', ['publiee', 'programmee'])->orderBy('title')->get(['id', 'title', 'chapo', 'seo'])
                ->filter(fn (Realisation $r) => $sansDescription($r) && blank($r->chapo))
                ->map(fn (Realisation $r) => ['nom' => 'Réalisation « '.$r->title.' »', 'url' => route('filament.admin.resources.realisations.edit', $r)]));
        }
        $points[] = [
            'titre' => 'Guides et réalisations sans description ni chapô',
            'aide' => 'Un chapô de deux phrases sert aussi de description dans Google.',
            'total' => $contenus->count(),
            'elements' => $contenus->take(self::LIGNES)->values()->all(),
        ];

        $images = Media::whereIn('type', ['image', 'svg'])->whereIn('id', MediaUsage::idsEmployes())
            ->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', ''))->orderBy('name')->get(['id', 'name']);
        $points[] = [
            'titre' => 'Images employées sans texte alternatif',
            'aide' => 'Une phrase qui décrit l\'image, lue par les lecteurs d\'écran et les moteurs.',
            'total' => $images->count(),
            'elements' => $images->take(self::LIGNES)->map(fn (Media $m) => ['nom' => $m->name, 'url' => route('filament.admin.resources.medias.edit', $m)])->values()->all(),
        ];

        return $points;
    }

    /** @return array{actuelle: string, disponible: ?string} version installée et, pour une installation par archive, dernière publiée */
    public static function version(): array
    {
        $actuelle = Version::actuelle();
        $disponible = null;
        if (Version::parArchive()) {
            $derniere = Cache::remember('cms.tableau-de-bord.derniere-version', now()->addHours(6),
                fn () => rescue(fn () => (string) (new Depot)->fiche()['version'], '', report: false));
            if ($derniere !== '' && Version::nature($actuelle, $derniere) !== null) {
                $disponible = Version::normaliser($derniere);
            }
        }

        return ['actuelle' => $actuelle, 'disponible' => $disponible];
    }

    private static function ligne(string $type, Model $modele, ?string $par, string $url): array
    {
        return [
            'type' => $type,
            'titre' => (string) $modele->title,
            'statut' => Page::STATUSES[$modele->status] ?? (string) $modele->status,
            'date' => $modele->updated_at,
            'par' => $par,
            'url' => $url,
        ];
    }
}
