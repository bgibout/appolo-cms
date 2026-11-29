<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** De 3 à 12 cartes : icône, titre, texte, lien. */
class GrilleFonctions extends Block
{
    public static function name(): string
    {
        return 'grille_fonctions';
    }

    public static function label(): string
    {
        return 'Grille de fonctions';
    }

    public static function icon(): string
    {
        return 'heroicon-o-squares-2x2';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('surtitre')->label('Surtitre')->maxLength(80),
            TextInput::make('titre')->label('Titre de section')->maxLength(140),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(300),
            Repeater::make('cartes')->label('Cartes')->minItems(3)->maxItems(12)->columns(2)->addActionLabel('Ajouter une carte')
                ->itemLabel(fn (array $state) => $state['titre'] ?? null)->collapsible()
                ->schema([Fields::icon(), TextInput::make('titre')->label('Titre')->required()->maxLength(80), Textarea::make('texte')->label('Texte')->rows(2)->maxLength(240)->columnSpanFull(), Fields::link()]),
        ];
    }

    public static function sample(): array
    {
        return ['surtitre' => 'Piloter', 'titre' => 'Une équipe, une médiathèque, un thème.', 'intro' => null, 'cartes' => [['icone' => 'equipe', 'titre' => 'Membres illimités', 'texte' => 'Gestionnaires et utilisateurs.', 'lien' => null], ['icone' => 'image', 'titre' => 'Médiathèque', 'texte' => '500 Mo par écran.', 'lien' => null], ['icone' => 'palette', 'titre' => 'Thème', 'texte' => 'Vos polices et vos couleurs.', 'lien' => null]]];
    }
}
