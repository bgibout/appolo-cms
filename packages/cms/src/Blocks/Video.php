<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/** Vidéo MP4 de la médiathèque, lue en muet et en boucle, avec image d'attente. Bouton pour activer le son, si la vidéo en a un. */
class Video extends Block
{
    public static function name(): string
    {
        return 'video';
    }

    public static function label(): string
    {
        return 'Vidéo';
    }

    public static function icon(): string
    {
        return 'heroicon-o-film';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('titre')->label('Titre de section')->maxLength(140),
            Fields::row([Fields::video()->required(), Fields::media('poster_media', 'Image d\'attente')]),
            Fields::row([TextInput::make('legende')->label('Légende')->maxLength(160), Toggle::make('en_ecran')->label('Dans un cadre d\'écran')->inline(false)]),
            Toggle::make('son')->label('Bouton « Activer le son »')->helperText('Pour une vidéo avec voix ou musique : elle démarre sans le son, le visiteur l\'active s\'il le veut.'),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => null, 'media' => null, 'poster_media' => null, 'legende' => 'Un diaporama en cours de diffusion', 'en_ecran' => true];
    }
}
