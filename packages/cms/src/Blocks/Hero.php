<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Models\Setting;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Haut de page : surtitre, titre (H1 de la page), texte, deux boutons, arguments courts et un visuel.
 * Visuels : aucun, image, un ou deux téléphones inclinés sur des confettis (accueil de la maquette), capture dans un cadre, « diffusion » (l'éditeur dans un navigateur et le slide
 * sur deux écrans, comme sur l'accueil de la maquette), vidéo, tableau d'exemple, carte de diagnostic (score sur 100 et points relevés, sur fond foncé)
 * ou photo carrée avec des pastilles qui débordent sur son bord droit (les étapes d'un parcours, la dernière en vert),
 * ou scène illustrée (image détourée) posée au bas du bandeau, sur une bande de sol facultative, avec une version pour téléphone,
 * ou questions : une liste de deux à six questions sous le texte, chacune ouvrant son écran (à droite, ou sous la question au téléphone), sans JavaScript
 * (`questions_bouton` : le lien de la question choisie devient un bouton sous la liste, pour choisir un métier, une offre…),
 * ou mosaïque de deux à quatre captures (fenêtres de navigateur ou écrans sur pied) avec une étiquette chacune, sur deux colonnes décalées.
 */
class Hero extends Block
{
    public const VISUELS = ['aucun' => 'Aucun (titre de page seul)', 'image' => 'Image', 'telephones' => 'Un ou deux téléphones (jeu en cours)', 'ecran' => 'Capture dans un cadre', 'diffusion' => 'Éditeur diffusé sur deux écrans', 'video' => 'Vidéo', 'carnet' => 'Tableau d\'exemple (échéances, tâches…)', 'diagnostic' => 'Carte de diagnostic (score et points relevés)', 'pastilles' => 'Photo avec des pastilles sur son bord (étapes d\'un parcours)', 'mosaique' => 'Mosaïque de captures (logiciels, sites clients…)', 'duo' => 'Deux photos qui se chevauchent, annotées à la main', 'scene' => 'Scène illustrée, posée au bas du bandeau', 'moitie' => 'Photo sur la moitié droite, bord à bord', 'questions' => 'Questions, chacune avec son écran'];

    public const CADRES = ['navigateur' => 'Fenêtre de navigateur', 'ecran' => 'Écran sur pied'];

    public const ETATS_PASTILLE = ['normal' => 'Normale', 'ok' => 'Réussite (verte, décalée)'];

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

        $large = $visuel === 'aucun' && Setting::get('pages_entete') === 'large';

        return trim('hero '.($visuel === 'aucun' ? 'sans-visuel' : '').($visuel === 'scene' ? 'avec-scene'.(! empty($data['sol']) ? ' avec-sol' : '') : '').($visuel === 'moitie' ? 'photo-moitie' : '').($visuel === 'questions' ? 'avec-questions' : '').($large ? ' entete-large' : '').' '.match ($data['mise_en_page'] ?? 'texte-gauche') {
            'texte-droite' => 'visuel-gauche',
            'centre' => 'centre',
            default => '',
        });
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), Select::make('mise_en_page')->label('Mise en page')->options(['texte-gauche' => 'Texte à gauche, visuel à droite', 'texte-droite' => 'Visuel à gauche', 'centre' => 'Centré'])->default('texte-gauche')->selectablePlaceholder(false)]),
            TextInput::make('titre')->label('Titre')->required()->maxLength(140)->helperText('C\'est le titre principal (H1) de la page. Entourez un mot d\'astérisques pour le mettre en valeur : « pour les *bars* ».'),
            Fields::row([
                TextInput::make('emphase')->label('Fin du titre mise en valeur')->maxLength(80)->helperText('Affichée dans la couleur des actions, après le titre.'),
                TextInput::make('etiquette')->label('Étiquette au-dessus du titre')->maxLength(60)->placeholder('Nouveau · disponible en 2027'),
            ]),
            Textarea::make('texte')->label('Texte')->rows(3)->maxLength(500),
            Fields::buttons(),
            Toggle::make('fleche')->label('Flèche vers la suite de la page'),
            Repeater::make('preuves')->label('Arguments courts sous les boutons')->simple(TextInput::make('texte')->required()->maxLength(60))->defaultItems(0)->maxItems(5)->addActionLabel('Ajouter un argument'),
            Fields::row([
                Select::make('visuel')->label('Visuel')->options(self::VISUELS)->default('ecran')->live()->selectablePlaceholder(false),
                Fields::screenFormat()->visible(fn ($get) => $get('visuel') === 'ecran'),
            ]),
            Fields::row([
                Fields::media('media', 'Image ou capture')->visible(fn ($get) => in_array($get('visuel'), ['image', 'ecran', 'diffusion', 'telephones', 'pastilles', 'duo', 'scene', 'moitie'], true)),
                Fields::media('second_media', 'Second téléphone (facultatif)')->label(fn ($get) => $get('visuel') === 'duo' ? 'Seconde photo (devant, en bas à gauche)' : 'Second téléphone (facultatif)')->visible(fn ($get) => in_array($get('visuel'), ['telephones', 'duo'], true)),
                TextInput::make('annotation')->label('Annotation manuscrite sur les photos')->maxLength(60)->placeholder('Quelques secondes, sans personnel')->visible(fn ($get) => $get('visuel') === 'duo'),
                TextInput::make('legende_ecran')->label('Légende sous l\'écran')->maxLength(60)->placeholder('Vitrine centre-ville')->visible(fn ($get) => in_array($get('visuel'), ['ecran', 'diffusion'], true)),
            ]),
            Fields::row([
                Fields::media('capture_media', 'Capture de l\'éditeur'),
                TextInput::make('barre')->label('Texte de la barre du navigateur')->maxLength(80)->placeholder('app.exemple.fr · Tableau de bord'),
                TextInput::make('legende_ecran_2')->label('Légende du second écran')->maxLength(60)->placeholder('Comptoir'),
            ], 3)->visible(fn ($get) => $get('visuel') === 'diffusion'),
            Fields::video('video_media')->visible(fn ($get) => $get('visuel') === 'video'),
            Fields::row([
                Fields::media('mobile_media', 'Version pour téléphone (facultatif)')->helperText('Même scène, avec moins de détails.'),
                Toggle::make('sol')->label('Bande de sol sous la scène, sur toute la largeur')->inline(false)->visible(fn ($get) => $get('visuel') === 'scene'),
            ])->visible(fn ($get) => in_array($get('visuel'), ['scene', 'image'], true)),
            Toggle::make('ariane')->label('Fil d\'Ariane au-dessus du titre')->visible(fn ($get) => in_array($get('visuel'), ['aucun', 'scene', 'image'], true)),
            Repeater::make('acces')->label('Accès rapides sous le bandeau')->columns(2)->defaultItems(0)->maxItems(10)->reorderable()->addActionLabel('Ajouter un accès')
                ->helperText('Une ligne de liens vers les parties de la page (adresse de la forme #ancre) ou vers d\'autres pages. Masquée sur téléphone.')
                ->schema([TextInput::make('libelle')->label('Texte')->required()->maxLength(40), TextInput::make('lien')->label('Adresse')->required()->maxLength(200)->placeholder('#planning')->regex('~^(#[A-Za-z][\w-]*|/(?!/)\S*)$~')]),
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
            Fields::row([
                TextInput::make('diag_score')->label('Score sur 100')->numeric()->minValue(0)->maxValue(100)->default(72),
                TextInput::make('diag_titre')->label('Constat')->maxLength(40)->placeholder('Lent sur mobile'),
                TextInput::make('diag_detail')->label('Précision')->maxLength(60)->placeholder('3 points à corriger'),
            ], 3)->visible(fn ($get) => $get('visuel') === 'diagnostic'),
            Repeater::make('diag_lignes')->label('Points relevés')->visible(fn ($get) => $get('visuel') === 'diagnostic')
                ->columns(3)->maxItems(6)->defaultItems(0)->reorderable()->addActionLabel('Ajouter un point')
                ->schema([
                    TextInput::make('libelle')->label('Point')->required()->maxLength(50),
                    TextInput::make('valeur')->label('Valeur')->required()->maxLength(20)->placeholder('4,8 s'),
                    Select::make('statut')->label('État')->options(self::STATUTS)->default('ok')->selectablePlaceholder(false),
                ]),
            Repeater::make('pastilles')->label('Pastilles sur le bord de la photo')->visible(fn ($get) => $get('visuel') === 'pastilles')
                ->columns(2)->maxItems(4)->defaultItems(0)->reorderable()->addActionLabel('Ajouter une pastille')
                ->schema([
                    TextInput::make('titre')->label('Texte en gras')->required()->maxLength(30)->placeholder('Je souffle'),
                    TextInput::make('detail')->label('Suite, en petit')->maxLength(40)->placeholder('dans l\'éthylotest'),
                    Fields::icon(),
                    Select::make('etat')->label('Présentation')->options(self::ETATS_PASTILLE)->default('normal')->selectablePlaceholder(false),
                ]),
            Repeater::make('tuiles')->label('Captures de la mosaïque')->visible(fn ($get) => $get('visuel') === 'mosaique')
                ->helperText('Deux à quatre captures, en quinconce sur deux colonnes : la 1re et la 3e à gauche, la 2e et la 4e à droite.')
                ->columns(2)->minItems(2)->maxItems(4)->defaultItems(0)->reorderable()->addActionLabel('Ajouter une capture')
                ->schema([
                    Fields::media('media', 'Capture'),
                    Select::make('cadre')->label('Cadre')->options(self::CADRES)->default('navigateur')->selectablePlaceholder(false),
                    TextInput::make('nom')->label('Nom')->required()->maxLength(40)->placeholder('OSCAR'),
                    TextInput::make('nature')->label('Avant le nom')->maxLength(30)->placeholder('Notre logiciel')->helperText('Masqué sur téléphone.'),
                    Toggle::make('accent')->label('Point dans la couleur d\'accent (sinon gris)'),
                ]),
            Repeater::make('questions')->label('Questions')->visible(fn ($get) => $get('visuel') === 'questions')
                ->helperText('Deux à six questions. Un clic sur une question affiche son écran, à droite sur ordinateur, sous la question au téléphone.')
                ->columns(2)->minItems(2)->maxItems(6)->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state) => $state['question'] ?? null)->addActionLabel('Ajouter une question')
                ->schema([
                    TextInput::make('question')->label('Question')->required()->maxLength(60)->placeholder('Qui envoyer lundi ?'),
                    TextInput::make('sujet')->label('Sujet, à droite de la question')->maxLength(40)->placeholder('Planning')->helperText('Masqué sur téléphone.'),
                    Fields::media('media', 'Écran')->required(),
                    Fields::media('mobile_media', 'Version pour téléphone (facultatif)'),
                    TextInput::make('libelle')->label('Texte du lien sous l\'écran')->maxLength(60)->placeholder('Voir le planning'),
                    Fields::link(),
                    Toggle::make('ouverte')->label('Affichée à l\'arrivée')->helperText('Sinon, la première.'),
                ]),
            Toggle::make('questions_bouton')->label('Lien de la question choisie en bouton, sous la liste')->visible(fn ($get) => $get('visuel') === 'questions')
                ->helperText('Pour faire choisir (un métier, une offre…) puis avancer. Sinon, un lien sous l\'écran.'),
            TextInput::make('diag_note')->label('Note sous la carte')->maxLength(120)->visible(fn ($get) => $get('visuel') === 'diagnostic'),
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
            ['surtitre' => 'Artix · Béarn', 'titre' => 'Carte de diagnostic à droite du titre.', 'texte' => 'Visuel « carte de diagnostic ».', 'visuel' => 'diagnostic',
                'boutons' => [['libelle' => 'Lancer le diagnostic', 'lien' => '/diagnostic', 'style' => 'principal'], ['libelle' => 'Voir les réalisations', 'lien' => '/realisations', 'style' => 'secondaire']],
                'diag_score' => 72, 'diag_titre' => 'Lent sur mobile', 'diag_detail' => '3 points à corriger', 'diag_note' => 'Exemple de résultat.',
                'diag_lignes' => [['libelle' => 'Affichage sur mobile', 'valeur' => '4,8 s', 'statut' => 'late'], ['libelle' => 'Balises de titre', 'valeur' => '2 manquantes', 'statut' => 'soon'], ['libelle' => 'HTTPS', 'valeur' => 'OK', 'statut' => 'ok']]],
            ['titre' => 'Borne éthylotest pour les *bars* et *discothèques*', 'texte' => 'Visuel « photo avec pastilles ».', 'visuel' => 'pastilles',
                'boutons' => [['libelle' => 'Demander un devis', 'lien' => '/devis', 'style' => 'principal']], 'preuves' => ['Homologué NF EN 16280', 'Étalonnage inclus'],
                'pastilles' => [['titre' => 'J\'ai consommé', 'detail' => 'de l\'alcool', 'icone' => 'verre', 'etat' => 'normal'], ['titre' => 'Je souffle', 'detail' => 'dans l\'éthylotest', 'icone' => 'souffle', 'etat' => 'normal'],
                    ['titre' => 'Test négatif', 'detail' => 'Je peux reprendre la route !', 'icone' => 'pouce', 'etat' => 'ok']]],
            ['titre' => 'Tarifs', 'etiquette' => 'Mise en service début 2027', 'texte' => 'Un abonnement selon le nombre de ressources suivies.', 'visuel' => 'aucun', 'ariane' => true, 'boutons' => []],
            ['surtitre' => 'Démonstration', 'titre' => 'Un titre centré, sans visuel.', 'texte' => 'Mise en page « centré ».', 'visuel' => 'aucun', 'mise_en_page' => 'centre',
                'boutons' => [['libelle' => 'Voir les tarifs', 'lien' => '/tarifs', 'style' => 'secondaire']], 'preuves' => ['Sans engagement', 'Hébergé en France']],
            ['surtitre' => 'Bars, discothèques', 'titre' => 'Vos clients repartent en sécurité.', 'emphase' => 'Vous, en règle.', 'texte' => 'Deux photos qui se chevauchent.', 'visuel' => 'duo', 'media' => null, 'second_media' => null, 'annotation' => 'Quelques secondes, sans personnel', 'options' => ['fond' => 'sombre']],
            ['titre' => 'Une scène posée au bas du bandeau.', 'texte' => 'Visuel « scène illustrée », fond de la couleur des boutons.', 'visuel' => 'scene', 'ariane' => true, 'sol' => true, 'media' => null, 'mobile_media' => null,
                'boutons' => [['libelle' => 'Demander une démo', 'lien' => '/demo', 'style' => 'principal']], 'options' => ['fond' => 'accent']],
            ['titre' => 'Une solution *pour les particuliers*', 'texte' => 'Photo bord à bord, sur la moitié droite de l\'écran.', 'visuel' => 'moitie', 'media' => null, 'fleche' => true, 'options' => ['fond' => 'sombre']],
            ['surtitre' => 'Logiciel métier', 'titre' => 'Qui est où, avec quel matériel,', 'emphase' => 'et est-ce en règle ?', 'texte' => 'Chaque question ouvre son écran.', 'visuel' => 'questions', 'options' => ['fond' => 'sombre'],
                'boutons' => [['libelle' => 'Demander une démo', 'lien' => '/demo', 'style' => 'principal']],
                'questions' => [['question' => 'Est-ce à jour ?', 'sujet' => 'Contrôles', 'media' => null], ['question' => 'Qui l\'a ?', 'sujet' => 'Magasin', 'media' => null, 'libelle' => 'Voir le magasin', 'lien' => '/magasin', 'ouverte' => true], ['question' => 'Où est la preuve ?', 'sujet' => 'Dossiers', 'media' => null]]],
            ['surtitre' => 'Essai gratuit', 'titre' => 'Quel est *votre métier ?*', 'texte' => 'Le bouton suit le choix.', 'visuel' => 'questions', 'questions_bouton' => true, 'preuves' => ['Sans carte bancaire'], 'options' => ['fond' => 'sombre'],
                'questions' => [['question' => 'Commerce', 'sujet' => 'Boutique, restaurant', 'media' => null, 'libelle' => 'Créer mon espace commerce', 'lien' => '/demo?metier=commerce'], ['question' => 'Atelier', 'sujet' => 'Fabrication', 'media' => null, 'libelle' => 'Créer mon espace atelier', 'lien' => '/demo?metier=atelier']]],
        ];
    }
}
