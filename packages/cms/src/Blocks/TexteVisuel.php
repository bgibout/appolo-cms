<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

/**
 * Titre, texte, liste à puces, étiquettes et bouton à côté d'un visuel : image, capture de l'appli,
 * slide dans un cadre d'écran, capture dans un navigateur, ou encadré de prix.
 */
class TexteVisuel extends Block
{
    public const DISPOSITIONS = ['simple' => 'Un texte et un visuel', 'rangees' => 'Rangées alternées (texte et visuel, plusieurs fois)'];

    public const TAILLES = ['grand' => 'Grand', 'moyen' => 'Moyen'];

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
            Select::make('disposition')->label('Disposition')->options(self::DISPOSITIONS)->default('simple')->live()->selectablePlaceholder(false),
            Fields::row([
                TextInput::make('titre')->label('Titre')->required(fn ($get) => $get('disposition') !== 'rangees')->maxLength(140),
                Select::make('taille')->label('Taille du titre')->options(self::TAILLES)->default('grand')->selectablePlaceholder(false),
            ]),
            TextInput::make('etiquette')->label('Étiquette au-dessus du titre')->maxLength(60)->placeholder('Début 2027 · sur devis'),
            Textarea::make('texte')->label('Texte')->rows(3)->maxLength(700),
            Repeater::make('puces')->label('Liste à puces')->simple(TextInput::make('texte')->required()->maxLength(200))->defaultItems(0)->addActionLabel('Ajouter une ligne'),
            Repeater::make('etiquettes')->label('Étiquettes')->simple(TextInput::make('texte')->required()->maxLength(40))->defaultItems(0)->addActionLabel('Ajouter une étiquette')
                ->helperText('Petites pastilles sous le texte (liste de widgets, par exemple).'),
            RichEditor::make('note')->label('Note en petit')->toolbarButtons([['bold', 'italic', 'link']]),
            Fields::buttons(),
            Section::make('Rangées')->visible(fn ($get) => $get('disposition') === 'rangees')->compact()->schema([
                Toggle::make('numeroter')->label('Numéroter les surtitres (« 1 · Recenser »)'),
                Repeater::make('rangees')->hiddenLabel()->columns(2)->reorderable()->collapsible()->cloneable()->addActionLabel('Ajouter une rangée')
                    ->itemLabel(fn (array $state) => $state['titre'] ?? null)
                    ->schema([
                        TextInput::make('surtitre')->label('Surtitre')->maxLength(80),
                        TextInput::make('etiquette')->label('Étiquette au-dessus du titre')->maxLength(60),
                        TextInput::make('titre')->label('Titre')->required()->maxLength(140)->columnSpanFull(),
                        Textarea::make('texte')->label('Texte')->rows(3)->maxLength(600)->columnSpanFull(),
                        Fields::media('media', 'Visuel'),
                        TextInput::make('legende')->label('Légende')->maxLength(160),
                    ]),
            ]),
            Select::make('cadre')->label('Visuel')->options(self::CADRES)->default('capture')->live()->selectablePlaceholder(false),
            Fields::row([
                Fields::media(),
                TextInput::make('barre')->label('Texte de la barre du navigateur')->maxLength(80)->visible(fn ($get) => $get('cadre') === 'navigateur'),
                TextInput::make('legende_ecran')->label('Légende sous l\'écran')->maxLength(60)->visible(fn ($get) => $get('cadre') === 'ecran'),
                Fields::screenFormat()->visible(fn ($get) => $get('cadre') === 'ecran'),
                Fields::media('mobile_media', 'Version pour téléphone (facultatif)')->helperText('La même image, avec moins de détails et des textes plus gros.')->visible(fn ($get) => $get('cadre') === 'image'),
                Fields::media('incruste_media', 'Petit visuel incrusté (coin bas)')->helperText('Une capture d\'écran posée sur le coin de l\'image, du côté du texte.')->visible(fn ($get) => $get('cadre') === 'image'),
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

    /** v2 : le bouton unique (bouton_libelle, bouton_lien) devient la liste « boutons ». */
    public static function version(): int
    {
        return 2;
    }

    public static function upgrade(array $data, int $from): array
    {
        if ($from === 1) {
            if (filled($data['bouton_libelle'] ?? null) && filled($data['bouton_lien'] ?? null) && empty($data['boutons'])) {
                $data['boutons'] = [['libelle' => $data['bouton_libelle'], 'lien' => $data['bouton_lien'], 'style' => 'secondaire']];
            }
            unset($data['bouton_libelle'], $data['bouton_lien']);
        }

        return $data;
    }

    public static function variants(): array
    {
        return [
            ['surtitre' => 'Simple, rapide et efficace', 'titre' => 'Une image et une capture incrustée', 'texte' => 'Cadre « image seule » avec un petit visuel posé sur son coin.', 'cote' => 'gauche', 'cadre' => 'image',
                'puces' => ['Un test en libre accès', 'Un résultat instantané', 'Une décision éclairée'], 'boutons' => [['libelle' => 'Découvrir la borne', 'lien' => '/la-borne', 'style' => 'principal']]],
            ['surtitre' => 'Avec le logiciel', 'etiquette' => 'Nouveau', 'titre' => 'Une capture à gauche, un titre moyen', 'taille' => 'moyen', 'texte' => 'Côté « gauche », cadre navigateur, note et deux boutons.',
                'puces' => ['Une fiche par équipement', 'Rappel avant l\'échéance'], 'note' => '<p><em>Données fictives.</em></p>', 'cote' => 'gauche', 'cadre' => 'navigateur', 'barre' => 'app.exemple.fr',
                'boutons' => [['libelle' => 'Demander une démo', 'lien' => '/demo', 'style' => 'principal'], ['libelle' => 'Voir les tarifs', 'lien' => '/tarifs', 'style' => 'secondaire']]],
            ['disposition' => 'rangees', 'numeroter' => true, 'cadre' => 'capture', 'rangees' => [
                ['surtitre' => 'Recenser', 'titre' => 'Recensez votre matériel et vos équipes', 'texte' => 'Par site et par service.'],
                ['surtitre' => 'Planifier', 'etiquette' => 'Début 2027', 'titre' => 'Chaque échéance a sa date', 'texte' => 'Les rappels partent seuls.'],
            ]],
            ['disposition' => 'rangees', 'numeroter' => false, 'cadre' => 'ecran', 'format' => 'tablette', 'rangees' => [
                ['surtitre' => 'Sur la tablette', 'titre' => 'Des captures dans un cadre de tablette', 'texte' => 'Le cadre garde les proportions de chaque capture.'],
                ['surtitre' => 'À l\'écran', 'titre' => 'Lisibles sur un fond clair', 'texte' => 'Cadre sombre et ombre marquée.'],
            ]],
            ['titre' => 'Un prix simple', 'texte' => 'Encadré de prix à droite.', 'cadre' => 'prix', 'prix' => '29 €', 'prix_mention' => 'HT par mois', 'prix_texte' => 'Sans engagement.', 'prix_bouton_libelle' => 'Demander une démo', 'prix_bouton_lien' => '/demo'],
        ];
    }
}
