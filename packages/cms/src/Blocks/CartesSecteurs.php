<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Models\Page;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Cartes vers des pages choisies : titre, image de partage et description de chaque page reprises automatiquement. */
class CartesSecteurs extends Block
{
    public const STYLES = ['visuels' => 'Cartes avec visuel', 'resumes' => 'Cartes avec résumé', 'pastilles' => 'Pastilles'];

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
                Select::make('source')->label('Pages')->options(['choix' => 'Pages choisies', 'enfants' => 'Les sous-pages d\'une page'])->default('choix')->live()->selectablePlaceholder(false),
            ]),
            TextInput::make('lien_libelle')->label('Texte du lien sous chaque carte')->maxLength(40)->placeholder('Voir la page')->visible(fn ($get) => ($get('style') ?? 'visuels') === 'visuels'),
            Select::make('parent')->label('Page dont on liste les sous-pages')->searchable()
                ->options(fn () => Page::query()->orderBy('path')->pluck('path', 'id')->all())
                ->required(fn ($get) => $get('source') === 'enfants')->visible(fn ($get) => $get('source') === 'enfants'),
            Fields::pages('pages', 'Pages')->required(fn ($get) => $get('source') !== 'enfants' && blank($get('autres')))->visible(fn ($get) => $get('source') !== 'enfants')
                ->helperText('Le visuel et l\'accroche viennent de l\'image de partage et du résumé court de chaque page (Référencement), à défaut de sa description.'),
            Repeater::make('autres')->label('Autres liens, à la suite')->columns(2)->defaultItems(0)->reorderable()->addActionLabel('Ajouter un lien')
                ->schema([TextInput::make('libelle')->label('Libellé')->required()->maxLength(60), Fields::link()->required()]),
            Fields::row([Fields::media('media', 'Visuel sous les liens'), TextInput::make('legende')->label('Légende')->maxLength(160)]),
        ];
    }

    public static function references(): array
    {
        return ['pages' => 'page', 'parent' => 'page'];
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

    public static function variants(): array
    {
        return [
            ['surtitre' => 'Voir aussi', 'titre' => 'Présentation « pastilles »', 'style' => 'pastilles', 'pages' => [], 'autres' => [['libelle' => 'Tarifs', 'lien' => '/tarifs'], ['libelle' => 'Démonstration', 'lien' => '/demo'], ['libelle' => 'Guides', 'lien' => '/guides']]],
            ['titre' => 'Présentation « cartes avec résumé »', 'style' => 'resumes', 'pages' => [], 'autres' => [['libelle' => 'Tarifs', 'lien' => '/tarifs'], ['libelle' => 'Guides', 'lien' => '/guides']]],
        ];
    }
}
