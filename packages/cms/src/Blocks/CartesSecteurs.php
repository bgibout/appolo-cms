<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\TextInput;

/** Cartes vers des pages choisies : titre, image de partage et description de chaque page reprises automatiquement. */
class CartesSecteurs extends Block
{
    public static function name(): string
    {
        return 'cartes_secteurs';
    }

    public static function label(): string
    {
        return 'Cartes secteurs';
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
            TextInput::make('lien_libelle')->label('Texte du lien sous chaque carte')->maxLength(40)->placeholder('Voir le secteur'),
            Fields::pages('pages', 'Pages secteur')->required()->helperText('Le visuel et l\'accroche viennent de l\'image de partage et de la description SEO de chaque page.'),
        ];
    }

    public static function sample(): array
    {
        return ['surtitre' => 'Secteurs', 'titre' => 'Des écrans utiles, quel que soit votre métier.', 'pages' => []];
    }
}
