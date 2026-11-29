<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Titre, texte, liste à puces, étiquettes et bouton à côté d'un visuel : image, capture de l'appli,
 * slide dans un cadre d'écran, capture dans un navigateur, ou encadré de prix.
 */
class TexteVisuel extends Block
{
    public const CADRES = ['capture' => 'Capture de l\'appli (bordure et ombre)', 'ecran' => 'Capture dans un cadre (téléphone ou écran)', 'navigateur' => 'Capture dans une fenêtre de navigateur', 'image' => 'Image seule', 'prix' => 'Encadré de prix'];

    public static function name(): string
    {
        return 'texte_visuel';
    }

    public static function label(): string
    {
        return 'Texte + visuel';
    }

    public static function icon(): string
    {
        return 'heroicon-o-photo';
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), Select::make('cote')->label('Côté du visuel')->options(['droite' => 'À droite', 'gauche' => 'À gauche'])->default('droite')->selectablePlaceholder(false)]),
            TextInput::make('titre')->label('Titre')->required()->maxLength(140),
            Textarea::make('texte')->label('Texte')->rows(3)->maxLength(700),
            Repeater::make('puces')->label('Liste à puces')->simple(TextInput::make('texte')->required()->maxLength(200))->defaultItems(0)->addActionLabel('Ajouter une ligne'),
            Repeater::make('etiquettes')->label('Étiquettes')->simple(TextInput::make('texte')->required()->maxLength(40))->defaultItems(0)->addActionLabel('Ajouter une étiquette')
                ->helperText('Petites pastilles sous le texte (liste de widgets, par exemple).'),
            Fields::row([TextInput::make('bouton_libelle')->label('Texte du bouton')->maxLength(40), Fields::link('bouton_lien', 'Lien du bouton')]),
            Select::make('cadre')->label('Visuel')->options(self::CADRES)->default('capture')->live()->selectablePlaceholder(false),
            Fields::row([
                Fields::media(),
                TextInput::make('barre')->label('Texte de la barre du navigateur')->maxLength(80)->visible(fn ($get) => $get('cadre') === 'navigateur'),
                TextInput::make('legende_ecran')->label('Légende sous l\'écran')->maxLength(60)->visible(fn ($get) => $get('cadre') === 'ecran'),
                Fields::screenFormat()->visible(fn ($get) => $get('cadre') === 'ecran'),
            ])->visible(fn ($get) => $get('cadre') !== 'prix'),
            Fields::row([
                TextInput::make('prix')->label('Prix')->maxLength(20)->placeholder('29 €'),
                TextInput::make('prix_mention')->label('Sous le prix')->maxLength(60)->placeholder('HT par mois et par écran'),
                Textarea::make('prix_texte')->label('Texte de l\'encadré')->rows(2)->maxLength(240)->columnSpanFull(),
                TextInput::make('prix_bouton_libelle')->label('Bouton de l\'encadré')->maxLength(40),
                Fields::link('prix_bouton_lien', 'Lien du bouton de l\'encadré'),
            ])->visible(fn ($get) => $get('cadre') === 'prix'),
        ];
    }

    public static function sample(): array
    {
        return ['surtitre' => 'Créer', 'titre' => 'Un éditeur à la souris, à vos couleurs.', 'texte' => 'Composez vos slides sans compétence en design.', 'puces' => ['Format paysage ou portrait', 'Textes, formes, icônes et mises en page prêtes'], 'etiquettes' => ['Horloge', 'Météo'], 'bouton_libelle' => 'Voir les fonctionnalités', 'bouton_lien' => '/fonctionnalites', 'cote' => 'droite', 'cadre' => 'navigateur', 'barre' => 'Hall d\'accueil', 'media' => null];
    }
}
