<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Bandeau : titre, texte et un ou deux boutons. */
class AppelAction extends Block
{
    public const STYLES = ['bandeau' => 'Bandeau coloré', 'sobre' => 'Sobre, centré', 'ligne' => 'En ligne (texte à gauche, bouton à droite)', 'boutons' => 'Boutons seuls, centrés'];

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
            Select::make('style')->label('Présentation')->options(self::STYLES)->default('bandeau')->live()->selectablePlaceholder(false),
            TextInput::make('titre')->label('Titre')->required(fn ($get) => $get('style') !== 'boutons')->maxLength(140)->visible(fn ($get) => $get('style') !== 'boutons'),
            Textarea::make('texte')->label('Texte')->rows(2)->maxLength(300)->visible(fn ($get) => $get('style') !== 'boutons'),
            Fields::buttons()->minItems(1),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Voyons ensemble le jeu qui animera votre clientèle.', 'texte' => 'Une démonstration en visio de 30 minutes, avec vos exemples.', 'boutons' => [['libelle' => 'Demander une démo', 'lien' => '/demo', 'style' => 'principal']]];
    }

    public static function variants(): array
    {
        return [
            ['style' => 'sobre', 'titre' => 'Présentation « sobre »', 'texte' => 'Centrée, sur le fond de la section.', 'boutons' => [['libelle' => 'Demander une démo', 'lien' => '/demo', 'style' => 'principal'], ['libelle' => 'Voir les tarifs', 'lien' => '/tarifs', 'style' => 'secondaire']]],
            ['style' => 'ligne', 'titre' => 'Présentation « en ligne »', 'texte' => 'Texte à gauche, bouton à droite.', 'boutons' => [['libelle' => 'Nous rejoindre', 'lien' => '/demo', 'style' => 'principal']], 'options' => ['fond' => 'sombre']],
            ['style' => 'boutons', 'boutons' => [['libelle' => 'Bouton seul', 'lien' => '/demo', 'style' => 'principal']]],
        ];
    }
}
