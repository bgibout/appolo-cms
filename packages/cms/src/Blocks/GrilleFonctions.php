<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * De 3 à 12 cartes : icône, titre, texte, lien. Styles sans cadre : liens texte (titre fléché et texte) et lignes séparées par un filet.
 * Écrans : image d'écran sur fond pâle, coupée en bas, puis surtitre, titre et texte. Fil : une suite d'événements en colonnes, chacun avec son état coloré.
 * Styles illustrés : cartes photo en hauteur (photo, icône et titre en bas), cartes autour du visuel du bloc (moitié à gauche,
 * moitié à droite), cartes ombrées décalées en hauteur, et bulles de témoignage (la première en avant, entre les deux suivantes).
 */
class GrilleFonctions extends Block
{
    public const STYLES = ['icones' => 'Icônes en mosaïque', 'cartes' => 'Cartes', 'etapes' => 'Étapes numérotées', 'etapes_sobres' => 'Étapes numérotées, sans cadre', 'profils' => 'Profils (qui, question, texte)', 'liens' => 'Liens texte, sans cadre', 'lignes' => 'Lignes séparées par un filet', 'portraits' => 'Cartes photo en hauteur', 'autour' => 'Autour du visuel (au centre)', 'decalees' => 'Cartes décalées en hauteur', 'bulles' => 'Bulles de témoignage', 'portes' => 'Deux portes (grandes cartes avec photo)', 'filets' => 'Colonnes séparées par un filet', 'ecrans' => 'Cartes avec un écran sur fond pâle', 'fil' => 'Suite d\'événements, avec un état (3 à 5)'];

    /** Styles où chaque carte a une icône. */
    public const AVEC_ICONE = ['icones', 'portraits', 'autour', 'decalees'];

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
                    Fields::icon()->visible(fn ($get) => in_array($get('../../style'), [...self::AVEC_ICONE, null], true)),
                    Fields::media('media', 'Photo')->visible(fn ($get) => in_array($get('../../style'), ['portraits', 'portes', 'ecrans'], true)),
                    TextInput::make('numero')->label('Numéro')->maxLength(4)->visible(fn ($get) => in_array($get('../../style'), ['cartes', 'etapes', 'etapes_sobres'], true)),
                    TextInput::make('surtitre')->label(fn ($get) => $get('../../style') === 'profils' ? 'Qui' : 'Surtitre')->maxLength(60)->visible(fn ($get) => in_array($get('../../style'), ['profils', 'portes', 'ecrans', 'fil'], true)),
                    TextInput::make('citation')->label('Question ou citation')->maxLength(120)->visible(fn ($get) => $get('../../style') === 'profils'),
                    TextInput::make('titre')->label(fn ($get) => $get('../../style') === 'bulles' ? 'Qui (sous la bulle)' : 'Titre')->maxLength(80)->required(fn ($get) => $get('../../style') !== 'profils')->visible(fn ($get) => $get('../../style') !== 'profils'),
                    Textarea::make('texte')->label(fn ($get) => $get('../../style') === 'bulles' ? 'Texte de la bulle' : 'Texte')->rows(2)->maxLength(400)->columnSpanFull(),
                    TextInput::make('etiquette')->label('Étiquette après le titre')->maxLength(40)->placeholder('Début 2027'),
                    Select::make('statut')->label('Couleur de l\'étiquette')->options(Hero::STATUTS)->default('soon')->selectablePlaceholder(false)->visible(fn ($get) => $get('../../style') === 'fil'),
                    TextInput::make('mention')->label('Mention en petit (prix…)')->maxLength(60)->helperText(fn ($get) => $get('../../style') === 'filets' ? 'Texte du lien.' : null),
                    Fields::link()->helperText('Le titre devient un lien (toute la carte, hors style « icônes »).'),
                ]),
            Fields::media('mobile_media', 'Version du visuel pour téléphone (facultatif)')->helperText('Avec une version pour téléphone, le visuel s\'affiche sans bordure ni ombre.'),
            Fields::row([Fields::media('media', 'Visuel sous les cartes')->helperText('Au centre des cartes en style « autour du visuel ».'), TextInput::make('legende')->label('Légende du visuel')->maxLength(160)]),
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
            ['titre' => 'Style « deux portes »', 'style' => 'portes', 'colonnes' => 2, 'cartes' => [
                ['surtitre' => 'Vous tenez un établissement', 'titre' => 'La borne, en abonnement ou à l\'achat', 'texte' => 'Commandée en ligne avec votre SIRET.', 'mention' => 'Découvrir la borne', 'lien' => '/la-borne'],
                ['surtitre' => 'Vous sortez ce soir', 'titre' => 'Protégez votre verre', 'texte' => 'Des produits simples à glisser dans la poche.', 'mention' => 'Voir les produits', 'lien' => '/boutique'],
            ]],
            ['titre' => 'Style « colonnes séparées par un filet »', 'style' => 'filets', 'colonnes' => 3, 'cartes' => [
                ['titre' => 'Levage', 'texte' => 'Nacelles, grues, chariots.', 'mention' => 'Suivi des VGP', 'lien' => '/vgp'], ['titre' => 'Véhicules', 'texte' => 'Utilitaires et camions.', 'mention' => 'Suivi de la flotte', 'lien' => '/flotte'], ['titre' => 'Équipes', 'texte' => 'Titres et formations.'],
            ]],
            ['titre' => 'Style « écrans sur fond pâle »', 'style' => 'ecrans', 'colonnes' => 3, 'cartes' => [
                ['surtitre' => 'Contrôler', 'titre' => 'Vos échéances tenues', 'texte' => 'Un rappel avant chaque date.', 'mention' => 'Toutes les formules', 'lien' => '/controles'], ['surtitre' => 'Équiper', 'titre' => 'Qui a quoi', 'texte' => 'Remise et retour signés.', 'mention' => 'Pro'], ['surtitre' => 'Planifier', 'titre' => 'La bonne équipe', 'texte' => 'Les absences sont visibles.'],
            ]],
            ['titre' => 'Style « suite d\'événements »', 'style' => 'fil', 'options' => ['fond' => 'sombre'], 'cartes' => [
                ['surtitre' => 'Contrôles', 'titre' => 'Le rappel part', 'texte' => 'Avant l\'échéance.', 'etiquette' => 'Dans 30 jours', 'statut' => 'soon'], ['surtitre' => 'Planning', 'titre' => 'La personne est signalée', 'texte' => 'Avant l\'affectation.', 'etiquette' => 'Expirée', 'statut' => 'late'], ['surtitre' => 'Partout', 'titre' => 'C\'est renouvelé', 'texte' => 'Une seule saisie.', 'etiquette' => 'En règle', 'statut' => 'ok'],
            ]],
            ['titre' => 'Style « étapes numérotées »', 'style' => 'etapes', 'colonnes' => 3, 'cartes' => [
                ['numero' => '01', 'titre' => 'Recenser', 'texte' => 'Importez votre parc.'], ['numero' => '02', 'titre' => 'Planifier', 'texte' => 'Chaque contrôle a sa date.'], ['numero' => '03', 'titre' => 'Prouver', 'texte' => 'Les rapports sont classés.'],
            ], 'boutons' => [['libelle' => 'Demander une démo', 'lien' => '/demo', 'style' => 'principal']]],
            ['titre' => 'Style « étapes numérotées, sans cadre »', 'style' => 'etapes_sobres', 'colonnes' => 3, 'cartes' => [
                ['titre' => 'Vous créez votre compte', 'texte' => 'Deux minutes.'], ['titre' => 'Vous choisissez', 'texte' => 'La liste est déjà remplie.'], ['titre' => 'Vous essayez', 'texte' => 'Avec vos données.'],
            ]],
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
            ['titre' => 'Style « cartes photo » : la prévention adaptée à votre *secteur*', 'style' => 'portraits', 'colonnes' => 4, 'options' => ['titre_centre' => true], 'cartes' => [
                ['icone' => 'musique', 'titre' => 'Bars et discothèques', 'texte' => 'Achat ou abonnement', 'lien' => '/bars'], ['icone' => 'ballon', 'titre' => 'Organisateurs d\'événements', 'texte' => 'Location pour 3 jours', 'lien' => '/evenements'],
                ['icone' => 'mairie', 'titre' => 'Collectivités', 'texte' => 'Dispositifs clés en main'], ['icone' => 'voiture', 'titre' => 'Acteurs de la prévention', 'texte' => 'Appli de dépistage'],
            ]],
            ['titre' => 'Style « autour du visuel »', 'intro' => 'Quatre cartes, deux de chaque côté du visuel.', 'style' => 'autour', 'options' => ['fond' => 'bleu', 'titre_centre' => true], 'cartes' => [
                ['icone' => 'balance', 'titre' => 'Une aide face à la réglementation', 'texte' => 'Un éthylotest homologué.'], ['icone' => 'coeur', 'titre' => 'Des clients rassurés', 'texte' => 'Un test discret.'],
                ['icone' => 'ecran', 'titre' => 'Un écran qui travaille', 'texte' => 'Vos offres entre deux tests.'], ['icone' => 'horloge', 'titre' => 'Une installation rapide', 'texte' => 'Livrée configurée.'],
            ], 'boutons' => [['libelle' => 'Voir les tarifs', 'lien' => '/tarifs', 'style' => 'secondaire']]],
            ['titre' => 'Style « cartes décalées »', 'style' => 'decalees', 'colonnes' => 3, 'cartes' => [
                ['icone' => 'eclair', 'titre' => 'Test rapide', 'texte' => 'Un résultat en quelques secondes.'], ['icone' => 'message', 'titre' => 'Messages adaptés', 'texte' => 'Selon le taux et le permis.'],
                ['icone' => 'voiture', 'titre' => 'Aide à la décision', 'texte' => 'Taxis, VTC, transports.'], ['icone' => 'graphique', 'titre' => 'Statistiques', 'texte' => 'L\'usage de la borne.'],
                ['icone' => 'outil', 'titre' => 'Installation express', 'texte' => 'Au comptoir ou au mur.'], ['icone' => 'ecran', 'titre' => 'Écran publicitaire', 'texte' => 'Vos visuels en veille.'],
            ]],
            ['titre' => 'Style « bulles de témoignage »', 'style' => 'bulles', 'options' => ['titre_centre' => true], 'cartes' => [
                ['titre' => 'Collectivité locale', 'texte' => 'Cinq jours de maraudes et 1 615 dépistages volontaires.', 'mention' => 'Fêtes de Bayonne 2026'],
                ['titre' => 'Événement d\'entreprise', 'texte' => '2 500 participants, environ 250 tests sur la soirée.'],
                ['titre' => 'Festival', 'texte' => 'Environ 500 festivaliers testés sur le stand.'],
            ]],
        ];
    }
}
