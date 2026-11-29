<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Adresse, téléphone, e-mail et lien de carte, repris des réglages du site. */
class Coordonnees extends Block
{
    public static function name(): string
    {
        return 'coordonnees';
    }

    public static function label(): string
    {
        return 'Coordonnées';
    }

    public static function icon(): string
    {
        return 'heroicon-o-map-pin';
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), TextInput::make('titre')->label('Titre de section')->default('Nous trouver')->maxLength(140)]),
            Textarea::make('texte')->label('Texte')->rows(2)->maxLength(300)->helperText('Les coordonnées viennent des réglages du site.'),
            Fields::buttons(),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Nous trouver', 'texte' => null];
    }
}
