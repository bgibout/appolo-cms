<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Citation d'un client. Elle ne s'affiche que si l'accord du client est coché. */
class Temoignage extends Block
{
    public static function name(): string
    {
        return 'temoignage';
    }

    public static function label(): string
    {
        return 'Témoignage';
    }

    public static function icon(): string
    {
        return 'heroicon-o-chat-bubble-left-right';
    }

    public static function titleField(): ?string
    {
        return 'nom';
    }

    public static function fields(): array
    {
        return [
            Textarea::make('citation')->label('Citation')->required()->rows(3)->maxLength(600),
            Fields::row([TextInput::make('nom')->label('Nom')->required()->maxLength(80), TextInput::make('fonction')->label('Fonction')->maxLength(80), TextInput::make('societe')->label('Société')->maxLength(80)], 3),
            Fields::media('logo_media', 'Logo de la société'),
            Checkbox::make('accord')->label('Le client a donné son accord écrit pour être cité')->accepted(),
        ];
    }

    public static function sample(): array
    {
        return ['citation' => 'Nos écrans d\'accueil se mettent à jour sans que personne ne se déplace.', 'nom' => 'Prénom Nom', 'fonction' => 'Responsable communication', 'societe' => 'Client exemple', 'logo_media' => null, 'accord' => true];
    }
}
