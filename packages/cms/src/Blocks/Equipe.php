<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Membres de l'équipe : photo (ou initiale), prénom et rôles. */
class Equipe extends Block
{
    public static function name(): string
    {
        return 'equipe';
    }

    public static function label(): string
    {
        return 'Équipe';
    }

    public static function icon(): string
    {
        return 'heroicon-o-user-group';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('surtitre')->label('Surtitre')->maxLength(80),
            TextInput::make('titre')->label('Titre de section')->default('L\'équipe')->maxLength(140),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(400),
            Repeater::make('membres')->label('Membres')->minItems(1)->columns(3)->addActionLabel('Ajouter un membre')->collapsible()
                ->itemLabel(fn (array $state) => $state['prenom'] ?? null)
                ->schema([TextInput::make('prenom')->label('Prénom')->required()->maxLength(40), TextInput::make('roles')->label('Rôles')->maxLength(120), Fields::media('photo_media', 'Photo')]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'L\'équipe', 'membres' => [['prenom' => 'Vanessa', 'roles' => 'Cheffe de projet · Développeuse backend', 'photo_media' => null], ['prenom' => 'Bernard', 'roles' => 'Cofondateur et gérant · Infrastructure', 'photo_media' => null]]];
    }
}
