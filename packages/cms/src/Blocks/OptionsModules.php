<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Lignes d'options : nom, description, prix ou « Sur devis ». */
class OptionsModules extends Block
{
    public static function name(): string
    {
        return 'options_modules';
    }

    public static function label(): string
    {
        return 'Options et modules';
    }

    public static function icon(): string
    {
        return 'heroicon-o-puzzle-piece';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('titre')->label('Titre de section')->maxLength(140),
            Repeater::make('lignes')->label('Options')->minItems(1)->columns(2)->addActionLabel('Ajouter une option')
                ->schema([TextInput::make('nom')->label('Nom')->required()->maxLength(80), TextInput::make('prix')->label('Prix')->maxLength(40)->placeholder('Vide : « Sur devis »'), Textarea::make('description')->label('Description')->rows(2)->maxLength(240)->columnSpanFull(), Fields::link()]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Modules en option', 'lignes' => [['nom' => 'Module Indicateurs QSE', 'prix' => null, 'description' => 'Indicateurs, saisie par site, jours sans accident.', 'lien' => '/devis'], ['nom' => 'Module Planning', 'prix' => null, 'description' => 'Widget relié à votre outil de planning.', 'lien' => '/devis']]];
    }
}
