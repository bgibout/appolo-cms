<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Une ou deux colonnes côte à côte (repris d'OSCAR) : chacune avec surtitre, titre, texte, liste cochée,
 * petit tableau de prix, questions fréquentes et note, à plat ou en carte.
 */
class Colonnes extends Block
{
    public const TAILLES = ['grand' => 'Grand', 'moyen' => 'Moyen', 'petit' => 'Petit'];

    public static function name(): string
    {
        return 'colonnes';
    }

    public static function label(): string
    {
        return 'Colonnes';
    }

    public static function icon(): string
    {
        return 'heroicon-o-view-columns';
    }

    public static function titleField(): ?string
    {
        return null;
    }

    public static function fields(): array
    {
        return [
            Repeater::make('colonnes')->label('Colonnes')->minItems(1)->maxItems(2)->defaultItems(2)->reorderable()->collapsible()
                ->itemLabel(fn (array $state) => $state['titre'] ?? $state['surtitre'] ?? null)
                ->schema([
                    Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), Toggle::make('carte')->label('En carte')->inline(false)]),
                    Fields::row([TextInput::make('titre')->label('Titre')->maxLength(140), Select::make('taille')->label('Taille du titre')->options(self::TAILLES)->default('moyen')->selectablePlaceholder(false)]),
                    Textarea::make('intro')->label('Chapeau')->rows(2)->maxLength(400),
                    RichEditor::make('texte')->label('Texte')->toolbarButtons([['bold', 'italic', 'link'], ['bulletList']]),
                    Repeater::make('puces')->label('Liste cochée')->simple(TextInput::make('texte')->required()->maxLength(160))->defaultItems(0)->reorderable()->addActionLabel('Ajouter une ligne'),
                    Fields::row([TextInput::make('tableau_colonne')->label('Tableau : 1re colonne')->maxLength(40), TextInput::make('tableau_prix')->label('Tableau : 2e colonne')->maxLength(40)]),
                    Repeater::make('lignes')->label('Lignes du tableau')->columns(3)->defaultItems(0)->reorderable()->addActionLabel('Ajouter une ligne')
                        ->schema([TextInput::make('nom')->label('Nom')->required()->maxLength(80), TextInput::make('prix')->label('Prix')->maxLength(40), TextInput::make('etiquette')->label('Étiquette')->maxLength(30)]),
                    Faq::questions(),
                    RichEditor::make('note')->label('Note en petit')->toolbarButtons([['bold', 'italic', 'link']]),
                    Fields::buttons(),
                ]),
        ];
    }

    public static function sample(): array
    {
        return ['colonnes' => [
            ['surtitre' => 'L\'obligation', 'titre' => 'Ce que dit la réglementation', 'taille' => 'moyen', 'texte' => '<p>Les vérifications périodiques s\'imposent aux <strong>équipements de travail</strong>.</p>',
                'puces' => ['Une vérification par an au moins', 'Un rapport à conserver']],
            ['surtitre' => 'Options', 'titre' => 'Modules complémentaires', 'taille' => 'petit', 'carte' => true, 'tableau_colonne' => 'Module', 'tableau_prix' => 'HT / mois',
                'lignes' => [['nom' => 'Habilitations', 'prix' => '19 €'], ['nom' => 'Visites et audits', 'prix' => '29 €', 'etiquette' => '2027']], 'note' => '<p>Sans engagement.</p>'],
        ]];
    }

    public static function variants(): array
    {
        return [['colonnes' => [
            ['titre' => 'Questions sur l\'abonnement', 'taille' => 'petit', 'questions' => [['question' => 'Y a-t-il un engagement ?', 'reponse' => 'Non, l\'abonnement est mensuel.'], ['question' => 'Où sont les données ?', 'reponse' => 'En France.']]],
            ['surtitre' => 'Contact', 'titre' => 'Une question ?', 'intro' => 'Nous répondons sous un jour ouvré.', 'carte' => true, 'boutons' => [['libelle' => 'Nous écrire', 'lien' => '/contact', 'style' => 'principal']]],
        ]]];
    }
}
