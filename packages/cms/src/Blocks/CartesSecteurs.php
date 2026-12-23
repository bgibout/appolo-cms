<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Models\Page;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Cartes vers des pages choisies : titre, image de partage et description de chaque page reprises automatiquement.
 * Présentation « liste sobre » : une ligne par page, titre et résumé court, entre deux filets.
 * Présentation « grandes cartes illustrées » : chaque page a son image, une accroche et son texte de lien, choisis dans le bloc.
 */
class CartesSecteurs extends Block
{
    public const STYLES = ['visuels' => 'Cartes avec visuel', 'resumes' => 'Cartes avec résumé', 'liste' => 'Liste sobre, une ligne par page', 'pastilles' => 'Pastilles', 'illustrees' => 'Grandes cartes illustrées'];

    public static function name(): string
    {
        return 'cartes_secteurs';
    }

    public static function label(): string
    {
        return 'Liens vers des pages';
    }

    public static function icon(): string
    {
        return 'heroicon-o-building-storefront';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('surtitre')->label('Surtitre')->maxLength(80),
            TextInput::make('titre')->label('Titre de section')->maxLength(140),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(400),
            Fields::row([
                Select::make('style')->label('Présentation')->options(self::STYLES)->default('visuels')->live()->selectablePlaceholder(false),
                Select::make('source')->label('Pages')->options(['choix' => 'Pages choisies', 'enfants' => 'Les sous-pages d\'une page'])->default('choix')->live()->selectablePlaceholder(false)->visible(fn ($get) => $get('style') !== 'illustrees'),
                Select::make('colonnes')->label('Colonnes')->options([2 => '2', 3 => '3'])->default(2)->selectablePlaceholder(false)->visible(fn ($get) => $get('style') === 'illustrees'),
            ]),
            Toggle::make('vedette')->label('Première carte sur toute la largeur')->visible(fn ($get) => $get('style') === 'illustrees'),
            Repeater::make('illustrees')->label('Cartes')->visible(fn ($get) => $get('style') === 'illustrees')->columns(2)->defaultItems(0)->maxItems(12)->reorderable()->collapsible()
                ->itemLabel(fn (array $state) => $state['titre'] ?? Page::find($state['page'] ?? null)?->title)->addActionLabel('Ajouter une carte')
                ->schema([
                    Select::make('page')->label('Page')->searchable()->required()->options(fn () => Page::query()->orderBy('path')->pluck('path', 'id')->all()),
                    TextInput::make('titre')->label('Titre')->maxLength(80)->helperText('À défaut, le titre de la page.'),
                    Fields::media('media', 'Illustration'),
                    Fields::media('mobile_media', 'Version pour téléphone (facultatif)'),
                    TextInput::make('accroche')->label('Accroche')->maxLength(160)->placeholder('La question que se pose le lecteur')->columnSpanFull(),
                    Textarea::make('texte')->label('Texte')->rows(2)->maxLength(300)->helperText('À défaut, le résumé court de la page.'),
                    TextInput::make('lien_libelle')->label('Texte du lien')->maxLength(60)->placeholder('Voir la page'),
                ]),
            TextInput::make('lien_libelle')->label('Texte du lien sous chaque carte')->maxLength(40)->placeholder('Voir la page')->visible(fn ($get) => ($get('style') ?? 'visuels') === 'visuels'),
            Select::make('parent')->label('Page dont on liste les sous-pages')->searchable()
                ->options(fn () => Page::query()->orderBy('path')->pluck('path', 'id')->all())
                ->required(fn ($get) => $get('source') === 'enfants' && $get('style') !== 'illustrees')->visible(fn ($get) => $get('source') === 'enfants' && $get('style') !== 'illustrees'),
            Fields::pages('pages', 'Pages')->required(fn ($get) => $get('source') !== 'enfants' && $get('style') !== 'illustrees' && blank($get('autres')))->visible(fn ($get) => $get('source') !== 'enfants' && $get('style') !== 'illustrees')
                ->helperText('Le visuel et l\'accroche viennent de l\'image de partage et du résumé court de chaque page (Référencement), à défaut de sa description.'),
            Repeater::make('autres')->label('Autres liens, à la suite')->columns(2)->defaultItems(0)->reorderable()->addActionLabel('Ajouter un lien')->visible(fn ($get) => $get('style') !== 'illustrees')
                ->schema([TextInput::make('libelle')->label('Libellé')->required()->maxLength(60), Fields::link()->required()]),
            Fields::row([Fields::media('media', 'Visuel sous les liens'), TextInput::make('legende')->label('Légende')->maxLength(160)]),
        ];
    }

    public static function references(): array
    {
        return ['pages' => 'page', 'parent' => 'page', 'page' => 'page'];
    }

    public static function sample(): array
    {
        return ['surtitre' => 'Secteurs', 'titre' => 'Des écrans utiles, quel que soit votre métier.', 'pages' => []];
    }

    /**
     * Pages en ligne dans l'ordre voulu, puis les autres liens.
     *
     * @return list<array{label: string, url: string, resume: ?string, page: ?Page}>
     */
    public static function items(array $data): array
    {
        if (($data['source'] ?? 'choix') === 'enfants') {
            $pages = Page::published()->where('parent_id', (int) ($data['parent'] ?? 0))->orderBy('id')->get();
        } else {
            $ids = array_map('intval', $data['pages'] ?? []);
            $pages = Page::published()->whereIn('id', $ids)->get()->sortBy(fn (Page $p) => array_search($p->id, $ids, true))->values();
        }
        $items = $pages->map(fn (Page $p) => ['label' => $p->title, 'url' => $p->path, 'resume' => $p->seo('resume') ?: $p->seo('description'), 'page' => $p])->all();
        foreach ($data['autres'] ?? [] as $l) {
            if (filled($l['libelle'] ?? null) && filled($l['lien'] ?? null)) {
                $items[] = ['label' => (string) $l['libelle'], 'url' => (string) $l['lien'], 'resume' => null, 'page' => null];
            }
        }

        return $items;
    }

    /**
     * Grandes cartes illustrées, dans l'ordre choisi ; une carte dont la page n'est pas en ligne n'est pas montrée.
     *
     * @return list<array{titre: string, url: string, texte: ?string, accroche: ?string, lien: string, media: mixed, mobile: mixed}>
     */
    public static function illustrees(array $data): array
    {
        $cartes = array_values(array_filter($data['illustrees'] ?? [], fn ($c) => filled($c['page'] ?? null)));
        $pages = Page::published()->whereIn('id', array_map(fn ($c) => (int) $c['page'], $cartes))->get()->keyBy('id');

        return collect($cartes)->filter(fn ($c) => $pages->has((int) $c['page']))->map(function ($c) use ($pages) {
            $p = $pages[(int) $c['page']];

            return ['titre' => (string) (($c['titre'] ?? null) ?: $p->title), 'url' => $p->path, 'texte' => ($c['texte'] ?? null) ?: ($p->seo('resume') ?: $p->seo('description')),
                'accroche' => $c['accroche'] ?? null, 'lien' => (string) (($c['lien_libelle'] ?? null) ?: 'Voir la page'), 'media' => $c['media'] ?? null, 'mobile' => $c['mobile_media'] ?? null];
        })->values()->all();
    }

    public static function variants(): array
    {
        return [
            ['surtitre' => 'Voir aussi', 'titre' => 'Présentation « pastilles »', 'style' => 'pastilles', 'pages' => [], 'autres' => [['libelle' => 'Tarifs', 'lien' => '/tarifs'], ['libelle' => 'Démonstration', 'lien' => '/demo'], ['libelle' => 'Guides', 'lien' => '/guides']]],
            ['titre' => 'Présentation « cartes avec résumé »', 'style' => 'resumes', 'pages' => [], 'autres' => [['libelle' => 'Tarifs', 'lien' => '/tarifs'], ['libelle' => 'Guides', 'lien' => '/guides']]],
            ['titre' => 'Présentation « liste sobre »', 'style' => 'liste', 'pages' => [], 'autres' => [['libelle' => 'Tarifs', 'lien' => '/tarifs'], ['libelle' => 'Démonstration', 'lien' => '/demo'], ['libelle' => 'Guides', 'lien' => '/guides']]],
            ['titre' => 'Présentation « grandes cartes illustrées »', 'style' => 'illustrees', 'colonnes' => 2, 'vedette' => false, 'illustrees' => []],
        ];
    }
}
