<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Une journée racontée heure par heure : une frise, et à chaque moment un lieu, un texte, un lien et un écran. */
class Journee extends Block
{
    public const CADRES = ['navigateur' => 'Fenêtre de navigateur', 'telephone' => 'Téléphone', 'tablette' => 'Tablette', 'image' => 'Image seule'];

    public static function name(): string
    {
        return 'journee';
    }

    public static function label(): string
    {
        return 'Journée heure par heure';
    }

    public static function icon(): string
    {
        return 'heroicon-o-clock';
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), TextInput::make('titre')->label('Titre de section')->maxLength(140)]),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(400),
            Repeater::make('moments')->label('Moments')->minItems(2)->maxItems(8)->columns(2)->addActionLabel('Ajouter un moment')->reorderable()->collapsible()->cloneable()
                ->itemLabel(fn (array $state) => trim(($state['heure'] ?? '').' · '.($state['titre'] ?? ''), ' ·') ?: null)
                ->schema([
                    TextInput::make('heure')->label('Heure')->required()->maxLength(20)->placeholder('6 h 45'),
                    TextInput::make('lieu')->label('Lieu')->maxLength(40)->placeholder('Au dépôt'),
                    TextInput::make('titre')->label('Titre')->required()->maxLength(120)->columnSpanFull(),
                    Textarea::make('texte')->label('Texte')->rows(3)->maxLength(400)->columnSpanFull(),
                    Fields::media('media', 'Écran ou image'),
                    Select::make('cadre')->label('Cadre')->options(self::CADRES)->default('navigateur')->selectablePlaceholder(false),
                    Fields::media('mobile_media', 'Version pour téléphone (facultatif)')->helperText('La même image, avec moins de détails et des textes plus gros.')->visible(fn ($get) => $get('cadre') === 'image')->columnSpanFull(),
                    TextInput::make('lien_libelle')->label('Texte du lien')->maxLength(60),
                    Fields::link(),
                ]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Une journée avec le logiciel', 'intro' => 'Du dépôt au bureau.', 'moments' => [
            ['heure' => '6 h 45', 'lieu' => 'Au dépôt', 'titre' => 'Le camion se charge, le matériel est signé', 'texte' => 'Chaque matériel est scanné avant de sortir.', 'cadre' => 'telephone', 'media' => null, 'lien_libelle' => 'Voir le magasin', 'lien' => '/magasin'],
            ['heure' => '8 h', 'lieu' => 'Au bureau', 'titre' => 'Les échéances du jour sont triées', 'texte' => 'Retards, à venir, à valider.', 'cadre' => 'navigateur', 'media' => null],
        ]];
    }
}
