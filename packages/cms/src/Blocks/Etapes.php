<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Deux à cinq étapes numérotées, avec visuel facultatif. */
class Etapes extends Block
{
    public static function name(): string
    {
        return 'etapes';
    }

    public static function label(): string
    {
        return 'Étapes';
    }

    public static function icon(): string
    {
        return 'heroicon-o-queue-list';
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), TextInput::make('titre')->label('Titre de section')->maxLength(140)]),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(400),
            Repeater::make('etapes')->label('Étapes')->minItems(2)->maxItems(5)->addActionLabel('Ajouter une étape')
                ->itemLabel(fn (array $state) => $state['titre'] ?? null)->collapsible()
                ->schema([TextInput::make('titre')->label('Titre')->required()->maxLength(80), Textarea::make('texte')->label('Texte')->rows(2)->maxLength(300), Fields::media()]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'De l\'idée à l\'écran allumé, en trois étapes.', 'etapes' => [['titre' => 'Créez', 'texte' => 'Composez vos slides dans l\'éditeur.', 'media' => null], ['titre' => 'Activez', 'texte' => 'Saisissez le code à 6 chiffres affiché par l\'écran.', 'media' => null], ['titre' => 'Diffusez', 'texte' => 'L\'écran se met à jour en quelques secondes.', 'media' => null]]];
    }
}
