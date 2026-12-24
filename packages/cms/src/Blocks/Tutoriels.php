<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Models\Page;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Sommaire de tutoriels : des groupes de pages dans l'ordre de découverte et, en option, un choix par métier.
 * Titre, résumé, image, durée et condition d'accès sont lus dans chaque page et son bloc Tutoriel.
 */
class Tutoriels extends Block
{
    public static function name(): string
    {
        return 'tutoriels';
    }

    public static function label(): string
    {
        return 'Sommaire de tutoriels';
    }

    public static function icon(): string
    {
        return 'heroicon-o-play-circle';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('titre')->label('Titre')->maxLength(140),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(400),
            Repeater::make('groupes')->label('Groupes, dans l\'ordre de découverte')->required()->defaultItems(1)->maxItems(12)->reorderable()->collapsible()->itemLabel(fn (array $state) => $state['titre'] ?? null)->addActionLabel('Ajouter un groupe')
                ->schema([TextInput::make('titre')->label('Titre')->required()->maxLength(80), Fields::pages('pages', 'Tutoriels')->required()]),
            Repeater::make('parcours')->label('Choix par métier (facultatif)')->defaultItems(0)->maxItems(10)->reorderable()->collapsible()->itemLabel(fn (array $state) => $state['titre'] ?? null)->addActionLabel('Ajouter un métier')
                ->schema([TextInput::make('titre')->label('Métier')->required()->maxLength(60), Fields::pages('pages', 'Tutoriels')->required()]),
            Fields::row([Fields::link('lien', 'Lien vers toutes les vidéos'), TextInput::make('lien_libelle')->label('Texte du lien')->maxLength(60)->placeholder('Tout regarder sur YouTube')]),
        ];
    }

    public static function references(): array
    {
        return ['pages' => 'page'];
    }

    public static function sample(): array
    {
        return ['titre' => 'Apprendre pas à pas', 'intro' => 'Des tutoriels en vidéo et en version écrite.', 'groupes' => [], 'parcours' => []];
    }

    /**
     * Groupes et leurs tutoriels en ligne, numérotés à la suite. Une page déjà citée ou sans bloc Tutoriel est ignorée.
     *
     * @return list<array{titre: string, tutos: list<array{n: int, page: Page, data: array, secondes: int}>}>
     */
    public static function groupes(array $data): array
    {
        $ids = collect($data['groupes'] ?? [])->flatMap(fn ($g) => array_map('intval', $g['pages'] ?? []))->unique();
        $pages = Page::published()->whereIn('id', $ids)->get()->keyBy('id');
        $n = 0;
        $vus = $groupes = [];
        foreach ($data['groupes'] ?? [] as $g) {
            $tutos = [];
            foreach (array_map('intval', $g['pages'] ?? []) as $id) {
                if (isset($vus[$id]) || ! ($page = $pages->get($id)) || ! ($tuto = Tutoriel::de($page))) {
                    continue;
                }
                $vus[$id] = true;
                $tutos[] = ['n' => ++$n, 'page' => $page, 'data' => $tuto, 'secondes' => Tutoriel::secondes($tuto['duree'] ?? null) ?? 0];
            }
            if ($tutos) {
                $groupes[] = ['titre' => (string) ($g['titre'] ?? ''), 'tutos' => $tutos];
            }
        }

        return $groupes;
    }

    /**
     * Choix par métier, avec la phrase affichée pour chacun ; le premier montre tout.
     *
     * @return list<array{titre: string, pages: list<int>, info: string}>
     */
    public static function parcours(array $data, array $groupes): array
    {
        $tutos = collect($groupes)->flatMap(fn ($g) => $g['tutos'])->keyBy(fn ($t) => $t['page']->id);
        $minutes = fn ($liste) => ($m = (int) round($liste->sum('secondes') / 60)) ? ', '.$m.' minutes' : '';
        $choix = collect($data['parcours'] ?? [])->map(function ($p) use ($tutos, $minutes) {
            $liste = $tutos->only(array_map('intval', $p['pages'] ?? []));

            return ['titre' => (string) ($p['titre'] ?? ''), 'pages' => $liste->keys()->all(), 'info' => ($p['titre'] ?? '').' : '.$liste->count().($liste->count() > 1 ? ' tutos' : ' tuto').$minutes($liste).'.'];
        })->filter(fn ($p) => $p['titre'] !== '' && $p['pages'])->values()->all();

        return $choix ? [['titre' => 'Les '.$tutos->count().' tutos', 'pages' => $tutos->keys()->all(), 'info' => 'Les '.$tutos->count().' tutos, dans l\'ordre de découverte'.$minutes($tutos).' en tout.'], ...$choix] : [];
    }

    /**
     * Place d'un tutoriel dans le sommaire de sa page parente.
     *
     * @return array{n: int, total: int, precedent: ?array, suivant: ?array}|null
     */
    public static function place(?Page $page): ?array
    {
        $parent = $page?->parent_id ? Page::find($page->parent_id) : null;
        $bloc = $parent ? collect($parent->visibleBlocks())->firstWhere('type', self::name()) : null;
        $tutos = $bloc ? collect(self::groupes($bloc['data'] ?? []))->flatMap(fn ($g) => $g['tutos'])->values() : collect();
        $i = $tutos->search(fn ($t) => $t['page']->id === $page->id);

        return $i === false ? null : ['n' => $i + 1, 'total' => $tutos->count(), 'precedent' => $i ? $tutos[$i - 1] : null, 'suivant' => $tutos->get($i + 1)];
    }
}
