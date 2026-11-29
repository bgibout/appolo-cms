<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

/** Colonnes et lignes libres. Une cellule « oui » s'affiche en coche, « non » en tiret. */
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
            Repeater::make('colonnes')->label('Colonnes')->simple(TextInput::make('libelle')->maxLength(60))->minItems(2)->maxItems(6)->addActionLabel('Ajouter une colonne')
                ->helperText('La première colonne porte le libellé des lignes.'),
            Repeater::make('lignes')->label('Lignes')->minItems(1)->addActionLabel('Ajouter une ligne')->collapsible()
                ->itemLabel(fn (array $state) => $state['cellules'][array_key_first($state['cellules'] ?? []) ?? 0] ?? null)
                ->schema([Repeater::make('cellules')->label('Cellules, dans l\'ordre des colonnes')->simple(TextInput::make('valeur')->maxLength(200))->grid(3)->addActionLabel('Ajouter une cellule')]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Trois façons d\'afficher', 'colonnes' => ['', 'Formule unique', 'Android TV', 'Navigateur'], 'lignes' => [['cellules' => ['Démarrage automatique', 'oui', 'oui', 'non']], ['cellules' => ['Installation', 'Branché en HDMI', 'Appli sur Google Play', 'Ouvrir app.concours-en-ligne.fr/tv']]]];
    }
}
