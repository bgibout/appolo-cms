<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Colonnes et lignes libres. Une cellule « oui » s'affiche en coche (ou en point plein), « non » en tiret. Chaque ligne peut mener à une page. */
class Tableau extends Block
{
    public static function name(): string
    {
        return 'tableau';
    }

    public static function label(): string
    {
        return 'Tableau comparatif';
    }

    public static function icon(): string
    {
        return 'heroicon-o-table-cells';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('titre')->label('Titre de section')->maxLength(140),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(400),
            Fields::row([
                Select::make('disposition')->label('Disposition')->options(['dessous' => 'Tableau sous le titre', 'cote' => 'Titre à gauche, tableau à droite'])->default('dessous')->selectablePlaceholder(false),
                Select::make('marques')->label('Cellules « oui »')->options(['coches' => 'Coche', 'points' => 'Point plein'])->default('coches')->selectablePlaceholder(false),
            ]),
            Select::make('presentation')->label('Présentation')->options(['cadre' => 'Tableau encadré', 'filets' => 'Lignes séparées par un filet, sans en-têtes (deux colonnes)'])->default('cadre')->selectablePlaceholder(false)
                ->helperText('Sans en-têtes, le libellé des colonnes reste lu par les lecteurs d\'écran ; sur téléphone, le texte passe sous son libellé.'),
            Repeater::make('colonnes')->label('Colonnes')->simple(TextInput::make('libelle')->maxLength(60))->minItems(2)->maxItems(6)->addActionLabel('Ajouter une colonne')
                ->helperText('La première colonne porte le libellé des lignes.'),
            Repeater::make('lignes')->label('Lignes')->minItems(1)->addActionLabel('Ajouter une ligne')->collapsible()
                ->itemLabel(fn (array $state) => $state['cellules'][array_key_first($state['cellules'] ?? []) ?? 0] ?? null)
                ->schema([Fields::link('lien', 'Lien du libellé (facultatif)'), Repeater::make('cellules')->label('Cellules, dans l\'ordre des colonnes')->simple(TextInput::make('valeur')->maxLength(200))->grid(3)->addActionLabel('Ajouter une cellule')]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Trois façons d\'afficher', 'colonnes' => ['', 'Formule unique', 'Android TV', 'Navigateur'], 'lignes' => [['cellules' => ['Démarrage automatique', 'oui', 'oui', 'non']], ['cellules' => ['Installation', 'Branché en HDMI', 'Appli sur Google Play', 'Ouvrir app.concours-en-ligne.fr/tv']]]];
    }

    public static function variants(): array
    {
        return [['titre' => 'Tableau à côté du titre, en points', 'intro' => 'Un repère, pas une limite.', 'disposition' => 'cote', 'marques' => 'points', 'colonnes' => ['Contrôle', 'BTP', 'Industrie'],
            'lignes' => [['cellules' => ['Levage', 'oui', 'oui'], 'lien' => '/tarifs'], ['cellules' => ['Véhicules', 'oui', 'non']]]],
            ['titre' => 'Lignes à filets', 'intro' => 'Une réponse par ligne.', 'disposition' => 'cote', 'presentation' => 'filets', 'colonnes' => ['Votre choix', 'Ce qui se passe'],
                'lignes' => [['cellules' => ['Vous continuez', 'Vos données restent en place.']], ['cellules' => ['Vous arrêtez', 'Aucune démarche.']]]]];
    }
}
