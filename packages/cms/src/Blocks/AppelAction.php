<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Bandeau : titre, texte et un ou deux boutons. */
class AppelAction extends Block
{
    public static function name(): string
    {
        return 'appel_action';
    }

    public static function label(): string
    {
        return 'Appel à l\'action';
    }

    public static function icon(): string
    {
        return 'heroicon-o-megaphone';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('titre')->label('Titre')->required()->maxLength(140),
            Textarea::make('texte')->label('Texte')->rows(2)->maxLength(300),
            Fields::buttons()->minItems(1),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Voyons ensemble le jeu qui animera votre clientèle.', 'texte' => 'Une démonstration en visio de 30 minutes, avec vos exemples.', 'boutons' => [['libelle' => 'Demander une démo', 'lien' => '/demo', 'style' => 'principal']]];
    }
}
