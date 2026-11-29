<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Deux à six slides affichés dans des cadres d'écran, paysage ou portrait. */
class MurEcrans extends Block
{
    public static function name(): string
    {
        return 'mur_ecrans';
    }

    public static function label(): string
    {
        return 'Mur d\'écrans';
    }

    public static function icon(): string
    {
        return 'heroicon-o-tv';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('titre')->label('Titre de section')->maxLength(140),
            Textarea::make('texte')->label('Texte')->rows(2)->maxLength(300),
            Repeater::make('ecrans')->label('Écrans')->minItems(2)->maxItems(6)->columns(3)->addActionLabel('Ajouter un écran')
                ->schema([Fields::media()->required(), Fields::screenFormat(), TextInput::make('legende')->label('Légende')->maxLength(80)]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Ce que vos écrans peuvent afficher', 'texte' => null, 'ecrans' => [['media' => null, 'format' => 'paysage', 'legende' => 'Vitrine de boulangerie'], ['media' => null, 'format' => 'portrait', 'legende' => 'Panneau de mairie']]];
    }
}
