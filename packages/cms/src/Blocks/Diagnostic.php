<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Diagnostic offert : le visiteur donne l'adresse de son site et ses coordonnées ; l'analyse (vitesse par PageSpeed
 * Insights, référencement, technique) se lance aussitôt, le score et trois priorités s'affichent sur une page de
 * résultat, le rapport part par e-mail et la demande arrive dans APPOLO Gestion (DiagnosticController).
 */
class Diagnostic extends Block
{
    public static function name(): string
    {
        return 'diagnostic';
    }

    public static function label(): string
    {
        return 'Diagnostic offert';
    }

    public static function icon(): string
    {
        return 'heroicon-o-presentation-chart-line';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('titre')->label('Titre')->maxLength(140)->placeholder('Le diagnostic offert de votre site'),
            Textarea::make('texte')->label('Texte d\'accompagnement')->rows(2)->maxLength(400),
            Fields::row([
                TextInput::make('etapes_titre')->label('Titre au-dessus des points')->maxLength(80)->placeholder('Ce que nous regardons'),
                TextInput::make('bouton')->label('Texte du bouton')->maxLength(60)->placeholder('Lancer le diagnostic'),
            ]),
            Repeater::make('etapes')->label('Points affichés à côté du formulaire')->simple(TextInput::make('texte')->required()->maxLength(160))
                ->defaultItems(0)->maxItems(5)->addActionLabel('Ajouter un point'),
            Fields::row([
                Toggle::make('telephone')->label('Demander le téléphone (facultatif)')->default(true),
                Toggle::make('societe')->label('Demander la structure (facultatif)')->default(true),
            ]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Le diagnostic offert de votre site', 'texte' => 'Résultat en une minute, rapport détaillé par e-mail.',
            'etapes_titre' => 'Ce que nous regardons', 'etapes' => ['La vitesse sur mobile et sur ordinateur', 'Le référencement de la page d\'accueil', 'La sécurité et l\'affichage sur téléphone'],
            'bouton' => 'Lancer le diagnostic', 'telephone' => true, 'societe' => true];
    }

    public static function variants(): array
    {
        return [['titre' => 'Votre site est-il à la hauteur ?', 'texte' => null, 'etapes' => [], 'telephone' => false, 'societe' => false]];
    }
}
