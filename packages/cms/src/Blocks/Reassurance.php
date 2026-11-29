<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

/** Trois ou quatre arguments courts avec icône. */
class Reassurance extends Block
{
    public static function name(): string
    {
        return 'reassurance';
    }

    public static function label(): string
    {
        return 'Réassurance';
    }

    public static function icon(): string
    {
        return 'heroicon-o-check-badge';
    }

    public static function titleField(): ?string
    {
        return null;
    }

    public static function fields(): array
    {
        return [
            Repeater::make('elements')->label('Éléments')->minItems(1)->maxItems(6)->columns(2)->addActionLabel('Ajouter un élément')
                ->schema([Fields::icon(), TextInput::make('texte')->label('Texte')->required()->maxLength(80)]),
        ];
    }

    public static function sample(): array
    {
        return ['elements' => [['icone' => 'eclair', 'texte' => 'Sans logiciel à installer'], ['icone' => 'qrcode', 'texte' => 'Écran activé avec un code à 6 chiffres'], ['icone' => 'france', 'texte' => 'Hébergé en France chez OVHcloud']]];
    }
}
