<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Capture de l'appli avec repères numérotés placés en pourcentage et légendés. */
class CaptureAnnotee extends Block
{
    public const STYLES = ['numeros' => 'Repères numérotés, légendes dessous', 'epingles' => 'Carte ou plan bord à bord, épingles avec étiquette'];

    public static function name(): string
    {
        return 'capture_annotee';
    }

    public static function label(): string
    {
        return 'Capture annotée';
    }

    public static function icon(): string
    {
        return 'heroicon-o-cursor-arrow-rays';
    }

    public static function fields(): array
    {
        return [
            Fields::row([
                TextInput::make('titre')->label('Titre de section')->maxLength(140),
                Select::make('style')->label('Présentation')->options(self::STYLES)->default('numeros')->selectablePlaceholder(false),
            ]),
            Textarea::make('texte')->label('Texte')->rows(2)->maxLength(400),
            Fields::media('media', 'Capture')->required(),
            Repeater::make('reperes')->label('Repères')->maxItems(8)->columns(3)->addActionLabel('Ajouter un repère')
                ->schema([TextInput::make('x')->label('Position horizontale (%)')->numeric()->minValue(0)->maxValue(100)->required(), TextInput::make('y')->label('Position verticale (%)')->numeric()->minValue(0)->maxValue(100)->required(), TextInput::make('legende')->label('Légende')->required()->maxLength(160)]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Tous vos diaporamas au même endroit', 'texte' => null, 'media' => null, 'reperes' => [['x' => 12, 'y' => 20, 'legende' => 'Créer un diaporama'], ['x' => 70, 'y' => 45, 'legende' => 'Aperçu de chaque slide']]];
    }

    public static function variants(): array
    {
        return [['style' => 'epingles', 'titre' => 'Où nous trouver', 'media' => null, 'reperes' => [['x' => 40, 'y' => 60, 'legende' => 'Point de collecte']]]];
    }
}
