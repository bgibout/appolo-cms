<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Deux à quatre chiffres, chacun avec son libellé et sa source. */
class Chiffres extends Block
{
    public static function name(): string
    {
        return 'chiffres';
    }

    public static function label(): string
    {
        return 'Chiffres clés';
    }

    public static function icon(): string
    {
        return 'heroicon-o-chart-bar';
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), TextInput::make('titre')->label('Titre de section')->maxLength(140)]),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(400),
            Repeater::make('chiffres')->label('Chiffres')->minItems(2)->maxItems(4)->columns(3)->addActionLabel('Ajouter un chiffre')
                ->schema([TextInput::make('valeur')->label('Valeur')->required()->maxLength(20), TextInput::make('libelle')->label('Libellé')->required()->maxLength(80), TextInput::make('source')->label('Source')->maxLength(120)->helperText('Obligatoire pour un chiffre public.')]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'APPOLO en bref', 'chiffres' => [['valeur' => '2008', 'libelle' => 'Création d\'APPOLO', 'source' => 'Registre du commerce'], ['valeur' => '6 chiffres', 'libelle' => 'pour activer un écran', 'source' => null]]];
    }
}
