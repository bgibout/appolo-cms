<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Models\Guide;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

/** Les derniers guides publiés. La rubrique Guides arrive avec le lot L5 : d'ici là, le bloc ne s'affiche pas. */
class DerniersGuides extends Block
{
    public static function name(): string
    {
        return 'derniers_guides';
    }

    public static function label(): string
    {
        return 'Derniers guides';
    }

    public static function icon(): string
    {
        return 'heroicon-o-book-open';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('surtitre')->label('Surtitre')->maxLength(80),
            TextInput::make('titre')->label('Titre de section')->default('Nos guides')->maxLength(140),
            Fields::row([TextInput::make('nombre')->label('Nombre de guides')->numeric()->minValue(1)->maxValue(6)->default(3), Select::make('categorie')->label('Catégorie')->options(Guide::categories())->placeholder('Toutes')]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Nos guides', 'nombre' => 3, 'categorie' => null];
    }
}
