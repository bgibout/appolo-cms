<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Haut de page : surtitre, titre (H1 de la page), texte, deux boutons, arguments courts et un visuel.
 * Visuels : aucun, image, un ou deux téléphones inclinés sur des confettis (accueil de la maquette), capture dans un cadre, « diffusion » (l'éditeur dans un navigateur et le slide
 * sur deux écrans, comme sur l'accueil de la maquette) ou vidéo.
 */
class Hero extends Block
{
    public const VISUELS = ['aucun' => 'Aucun (titre de page seul)', 'image' => 'Image', 'telephones' => 'Un ou deux téléphones (jeu en cours)', 'ecran' => 'Capture dans un cadre', 'diffusion' => 'Éditeur diffusé sur deux écrans', 'video' => 'Vidéo', 'carnet' => 'Tableau d\'exemple (échéances, tâches…)'];

    public const STATUTS = ['late' => 'En retard (rouge)', 'soon' => 'À venir (orange)', 'ok' => 'Conforme (vert)'];

    public static function name(): string
    {
        return 'hero';
    }

    public static function label(): string
    {
        return 'Hero';
    }

    public static function icon(): string
    {
        return 'heroicon-o-sparkles';
    }

    public static function sectionClass(array $data): string
    {
        $visuel = $data['visuel'] ?? 'image';

        return trim('hero '.($visuel === 'aucun' ? 'sans-visuel' : '').' '.match ($data['mise_en_page'] ?? 'texte-gauche') {
            'texte-droite' => 'visuel-gauche',
            'centre' => 'centre',
            default => '',
        });
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), Select::make('mise_en_page')->label('Mise en page')->options(['texte-gauche' => 'Texte à gauche, visuel à droite', 'texte-droite' => 'Visuel à gauche', 'centre' => 'Centré'])->default('texte-gauche')->selectablePlaceholder(false)]),
            TextInput::make('titre')->label('Titre')->required()->maxLength(140)->helperText('C\'est le titre principal (H1) de la page.'),
            Fields::row([
                TextInput::make('emphase')->label('Fin du titre mise en valeur')->maxLength(80)->helperText('Affichée dans la couleur des actions, après le titre.'),
                TextInput::make('etiquette')->label('Étiquette au-dessus du titre')->maxLength(60)->placeholder('Nouveau · disponible en 2027'),
            ]),
            Textarea::make('texte')->label('Texte')->rows(3)->maxLength(500),
            Fields::buttons(),
            Repeater::make('preuves')->label('Arguments courts sous les boutons')->simple(TextInput::make('texte')->required()->maxLength(60))->defaultItems(0)->maxItems(5)->addActionLabel('Ajouter un argument'),
            Fields::row([
                Select::make('visuel')->label('Visuel')->options(self::VISUELS)->default('ecran')->live()->selectablePlaceholder(false),
                Fields::screenFormat()->visible(fn ($get) => $get('visuel') === 'ecran'),
            ]),
            Fields::row([
                Fields::media('media', 'Image ou capture')->visible(fn ($get) => in_array($get('visuel'), ['image', 'ecran', 'diffusion', 'telephones'], true)),
                Fields::media('second_media', 'Second téléphone (facultatif)')->visible(fn ($get) => $get('visuel') === 'telephones'),
                TextInput::make('legende_ecran')->label('Légende sous l\'écran')->maxLength(60)->placeholder('Vitrine centre-ville')->visible(fn ($get) => in_array($get('visuel'), ['ecran', 'diffusion'], true)),
            ]),
            Fields::row([
                Fields::media('capture_media', 'Capture de l\'éditeur'),
                TextInput::make('barre')->label('Texte de la barre du navigateur')->maxLength(80)->placeholder('app.exemple.fr · Tableau de bord'),
                TextInput::make('legende_ecran_2')->label('Légende du second écran')->maxLength(60)->placeholder('Comptoir'),
            ], 3)->visible(fn ($get) => $get('visuel') === 'diffusion'),
            Fields::video('video_media')->visible(fn ($get) => $get('visuel') === 'video'),
            Toggle::make('ariane')->label('Fil d\'Ariane au-dessus du titre')->visible(fn ($get) => $get('visuel') === 'aucun'),
            TextInput::make('legende')->label('Légende sous l\'image')->maxLength(160)->visible(fn ($get) => $get('visuel') === 'image'),
            Fields::row([
                TextInput::make('carnet_titre')->label('Titre du tableau')->maxLength(60)->default('Échéances de la semaine'),
                TextInput::make('carnet_mention')->label('Mention')->maxLength(30)->default('Exemple'),
            ])->visible(fn ($get) => $get('visuel') === 'carnet'),
            Repeater::make('echeances')->label('Lignes du tableau')->visible(fn ($get) => $get('visuel') === 'carnet')
                ->columns(4)->maxItems(6)->defaultItems(0)->reorderable()->addActionLabel('Ajouter une ligne')
                ->schema([
                    TextInput::make('jour')->label('Jour')->required()->maxLength(8)->placeholder('J+6'),
                    TextInput::make('titre')->label('Intitulé')->required()->maxLength(60),
                    TextInput::make('detail')->label('Détail')->maxLength(80),
                    Select::make('statut')->label('État')->options(self::STATUTS)->default('soon')->selectablePlaceholder(false),
                    TextInput::make('libelle')->label('Libellé de l\'état')->required()->maxLength(30)->columnSpan(2),
                ]),
            TextInput::make('carnet_note')->label('Note sous le tableau')->maxLength(200)->visible(fn ($get) => $get('visuel') === 'carnet'),
        ];
    }

    public static function sample(): array
    {
        return ['surtitre' => 'Logiciel en ligne', 'titre' => 'Votre outil prêt en quelques minutes.', 'texte' => 'Jeu à gratter, roulette, bandit manchot ou morpion, aux couleurs de votre commerce.', 'boutons' => [['libelle' => 'Demander une démo', 'lien' => '/demo', 'style' => 'principal'], ['libelle' => 'Voir les tarifs', 'lien' => '/tarifs', 'style' => 'secondaire']], 'preuves' => ['Sans logiciel à installer', 'Hébergé en France chez OVHcloud'], 'visuel' => 'telephones', 'format' => 'telephone', 'second_media' => null, 'mise_en_page' => 'texte-gauche', 'media' => null, 'legende_ecran' => 'Vitrine centre-ville'];
    }

    public static function variants(): array
    {
        return [
            ['surtitre' => 'Logiciel en ligne', 'titre' => 'Le logiciel qui suit vos échéances,', 'emphase' => 'à l\'heure et prouvées', 'texte' => 'Il vous prévient avant chaque date.',
                'boutons' => [['libelle' => 'Demander une démo', 'lien' => '/demo', 'style' => 'principal']], 'visuel' => 'carnet', 'mise_en_page' => 'texte-gauche',
                'carnet_titre' => 'Échéances de la semaine', 'carnet_mention' => 'Exemple', 'carnet_note' => 'Données d\'exemple.',
                'echeances' => [['jour' => 'J-2', 'titre' => 'Vérification nacelle', 'detail' => 'Appareil de levage', 'statut' => 'late', 'libelle' => 'En retard'],
                    ['jour' => 'J+3', 'titre' => 'Extincteurs', 'detail' => 'Site de Pau', 'statut' => 'soon', 'libelle' => 'À venir'],
                    ['jour' => 'J+9', 'titre' => 'Habilitation électrique', 'detail' => '3 personnes', 'statut' => 'ok', 'libelle' => 'Conforme']]],
            ['titre' => 'Tarifs', 'etiquette' => 'Mise en service début 2027', 'texte' => 'Un abonnement selon le nombre de ressources suivies.', 'visuel' => 'aucun', 'ariane' => true, 'boutons' => []],
            ['surtitre' => 'Démonstration', 'titre' => 'Un titre centré, sans visuel.', 'texte' => 'Mise en page « centré ».', 'visuel' => 'aucun', 'mise_en_page' => 'centre',
                'boutons' => [['libelle' => 'Voir les tarifs', 'lien' => '/tarifs', 'style' => 'secondaire']], 'preuves' => ['Sans engagement', 'Hébergé en France']],
        ];
    }
}
