<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Models\Guide;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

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
            Fields::row([TextInput::make('nombre')->label('Nombre de guides')->numeric()->minValue(1)->maxValue(24)->default(3), Select::make('categorie')->label('Catégorie')->options(Guide::categories())->placeholder('Toutes')]),
            TextInput::make('lien_libelle')->label('Lien sous la liste')->maxLength(60)->placeholder('Tous les guides'),
            Fields::row([Toggle::make('extraits')->label('Début du texte sous le titre')->helperText('Pour les articles sans chapô.'), Toggle::make('dates')->label('Date de publication')]),
            Toggle::make('sans_lien')->label('Sans lien vers la rubrique')->helperText('Pour une page qui est elle-même la liste des articles.'),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Nos guides', 'nombre' => 3, 'categorie' => null];
    }

    public static function variants(): array
    {
        return [['titre' => 'Les dernières actualités', 'nombre' => 6, 'extraits' => true, 'dates' => true, 'sans_lien' => true]];
    }
}
