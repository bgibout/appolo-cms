<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Images avec légendes, en grille, en carrousel ou en polaroïds (petites photos, pour des images de faible définition). */
class Galerie extends Block
{
    public const CADRES = ['aucun' => 'Aucun', 'capture' => 'Capture (bordure et ombre)', 'navigateur' => 'Fenêtre de navigateur', 'ecran' => 'Écran', 'telephone' => 'Téléphone'];

    public static function name(): string
    {
        return 'galerie';
    }

    public static function label(): string
    {
        return 'Galerie';
    }

    public static function icon(): string
    {
        return 'heroicon-o-rectangle-stack';
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('titre')->label('Titre de section')->maxLength(140), Select::make('disposition')->label('Disposition')->options(['grille' => 'Grille', 'carrousel' => 'Carrousel', 'polaroids' => 'Polaroïds (petites photos inclinées)'])->default('grille')->selectablePlaceholder(false)]),
            Fields::row([
                TextInput::make('surtitre')->label('Surtitre')->maxLength(80),
                Select::make('cadre')->label('Cadre des images')->options(self::CADRES)->default('aucun')->selectablePlaceholder(false),
            ]),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(400),
            Repeater::make('images')->label('Images')->minItems(1)->maxItems(24)->grid(2)->addActionLabel('Ajouter une image')
                ->schema([Fields::media()->required(), Fields::media('mobile_media', 'Version pour téléphone (facultatif)')->visible(fn ($get) => $get('../../cadre') === 'aucun'), TextInput::make('legende')->label('Légende')->maxLength(160)]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'En situation', 'disposition' => 'grille', 'images' => []];
    }

    public static function variants(): array
    {
        return [['titre' => 'Sur le terrain', 'disposition' => 'polaroids', 'images' => []]];
    }
}
