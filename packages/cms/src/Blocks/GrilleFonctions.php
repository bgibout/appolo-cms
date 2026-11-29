<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** De 3 à 12 cartes : icône, titre, texte, lien. Styles sans cadre : liens texte (titre fléché et texte) et lignes séparées par un filet. */
class GrilleFonctions extends Block
{
    public const STYLES = ['icones' => 'Icônes en mosaïque', 'cartes' => 'Cartes', 'etapes' => 'Étapes numérotées', 'profils' => 'Profils (qui, question, texte)', 'liens' => 'Liens texte, sans cadre', 'lignes' => 'Lignes séparées par un filet'];

    public static function name(): string
    {
        return 'grille_fonctions';
    }

    public static function label(): string
    {
        return 'Grille de cartes';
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
            Fields::row([
                Select::make('style')->label('Style')->options(self::STYLES)->default('icones')->live()->selectablePlaceholder(false),
                Select::make('colonnes')->label('Colonnes')->options([2 => '2', 3 => '3', 4 => '4'])->default(3)->selectablePlaceholder(false),
            ]),
            Repeater::make('cartes')->label('Cartes')->minItems(1)->maxItems(12)->columns(2)->addActionLabel('Ajouter une carte')
                ->itemLabel(fn (array $state) => $state['titre'] ?? $state['citation'] ?? null)->collapsible()->cloneable()->reorderable()
                ->schema([
                    Fields::icon()->visible(fn ($get) => in_array($get('../../style'), ['icones', null], true)),
                    TextInput::make('numero')->label('Numéro')->maxLength(4)->visible(fn ($get) => in_array($get('../../style'), ['cartes', 'etapes'], true)),
                    TextInput::make('surtitre')->label('Qui')->maxLength(40)->visible(fn ($get) => $get('../../style') === 'profils'),
                    TextInput::make('citation')->label('Question ou citation')->maxLength(120)->visible(fn ($get) => $get('../../style') === 'profils'),
                    TextInput::make('titre')->label('Titre')->maxLength(80)->required(fn ($get) => $get('../../style') !== 'profils')->visible(fn ($get) => $get('../../style') !== 'profils'),
                    Textarea::make('texte')->label('Texte')->rows(2)->maxLength(400)->columnSpanFull(),
                    TextInput::make('etiquette')->label('Étiquette après le titre')->maxLength(40)->placeholder('Début 2027'),
                    TextInput::make('mention')->label('Mention en petit (prix…)')->maxLength(60),
                    Fields::link()->helperText('Le titre devient un lien (toute la carte, hors style « icônes »).'),
                ]),
            Fields::row([Fields::media('media', 'Visuel sous les cartes'), TextInput::make('legende')->label('Légende du visuel')->maxLength(160)]),
            Fields::buttons(),
            Fields::row([TextInput::make('liens_titre')->label('Titre des liens')->maxLength(80), Fields::pages('liens', 'Liens vers des pages, en pastilles')]),
        ];
    }

    public static function references(): array
    {
        return ['liens' => 'page'];
    }

    public static function sample(): array
    {
        return ['surtitre' => 'Piloter', 'titre' => 'Une équipe, une médiathèque, un thème.', 'intro' => null, 'cartes' => [['icone' => 'equipe', 'titre' => 'Membres illimités', 'texte' => 'Gestionnaires et utilisateurs.', 'lien' => null], ['icone' => 'image', 'titre' => 'Médiathèque', 'texte' => '500 Mo par écran.', 'lien' => null], ['icone' => 'palette', 'titre' => 'Thème', 'texte' => 'Vos polices et vos couleurs.', 'lien' => null]]];
    }

    public static function variants(): array
    {
        return [
            ['surtitre' => 'Le constat', 'titre' => 'Style « cartes » sur quatre colonnes', 'style' => 'cartes', 'colonnes' => 4, 'cartes' => [
                ['titre' => 'Des échéances dispersées', 'texte' => 'Chaque équipement a ses dates.', 'etiquette' => 'Fréquent'],
                ['titre' => 'Un tableur ne relance personne', 'texte' => 'Une date dépassée se découvre trop tard.'],
                ['titre' => 'Des preuves introuvables', 'texte' => 'Les rapports sont dans les boîtes mail.', 'mention' => 'Dès 49 € HT / mois'],
                ['titre' => 'Des audits stressants', 'texte' => 'On reconstitue tout la veille.', 'lien' => '/tarifs'],
            ]],
            ['titre' => 'Style « étapes numérotées »', 'style' => 'etapes', 'colonnes' => 3, 'cartes' => [
                ['numero' => '01', 'titre' => 'Recenser', 'texte' => 'Importez votre parc.'], ['numero' => '02', 'titre' => 'Planifier', 'texte' => 'Chaque contrôle a sa date.'], ['numero' => '03', 'titre' => 'Prouver', 'texte' => 'Les rapports sont classés.'],
            ], 'boutons' => [['libelle' => 'Demander une démo', 'lien' => '/demo', 'style' => 'principal']]],
            ['titre' => 'Style « liens texte »', 'style' => 'liens', 'colonnes' => 3, 'cartes' => [
                ['titre' => 'Sites web', 'texte' => 'Vitrines, catalogues et refontes.', 'lien' => '/sites-web'], ['titre' => 'Applications', 'texte' => 'Web et mobiles, sur iOS et Android.', 'lien' => '/applications'],
                ['titre' => 'Logiciels métier', 'texte' => 'Plateformes et outils internes.', 'lien' => '/logiciels'],
            ]],
            ['titre' => 'Style « lignes »', 'style' => 'lignes', 'cartes' => [
                ['titre' => 'OSCAR', 'texte' => 'Échéances réglementaires et preuves de contrôle.', 'etiquette' => 'QHSE', 'lien' => '/oscar'],
                ['titre' => 'Concours en ligne', 'texte' => 'Jeux concours aux couleurs du commerce.', 'etiquette' => 'Commerce', 'lien' => '/concours'],
                ['titre' => 'Mon-GE', 'texte' => 'Gestion des groupements d\'employeurs.', 'mention' => 'Dès 49 € HT / mois'],
            ]],
            ['titre' => 'Style « profils »', 'style' => 'profils', 'colonnes' => 3, 'cartes' => [
                ['surtitre' => 'Responsable QHSE', 'citation' => '« Où en sont nos vérifications ? »', 'texte' => 'Un tableau de bord par site.'],
                ['surtitre' => 'Chef d\'atelier', 'citation' => '« Ce matériel est-il utilisable ? »', 'texte' => 'L\'état de chaque équipement.'],
                ['surtitre' => 'Direction', 'citation' => '« Sommes-nous en règle ? »', 'texte' => 'Une synthèse prête pour l\'audit.'],
            ]],
        ];
    }
}
