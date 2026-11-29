<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

/** Références clients : logo (ou nom en attendant), lien. Seules celles dont l'accord est coché s'affichent. */
class Logos extends Block
{
    public static function name(): string
    {
        return 'logos';
    }

    public static function label(): string
    {
        return 'Logos clients';
    }

    public static function icon(): string
    {
        return 'heroicon-o-building-office-2';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('surtitre')->label('Surtitre')->maxLength(80),
            Fields::row([
                TextInput::make('titre')->label('Titre de section')->maxLength(140),
                Select::make('style')->label('Présentation')->options(['cartes' => 'Cartes (nom, précision, logo)', 'partenaires' => 'Logos seuls, en ligne'])->default('cartes')->selectablePlaceholder(false),
            ]),
            Repeater::make('clients')->label('Clients')->minItems(1)->columns(2)->addActionLabel('Ajouter un client')->collapsible()
                ->itemLabel(fn (array $state) => $state['nom'] ?? null)
                ->schema([TextInput::make('nom')->label('Nom')->required()->maxLength(80), TextInput::make('precision')->label('Précision')->maxLength(80)->placeholder('Secteur, ville'), Fields::media('logo_media', 'Logo'), Fields::link(), Checkbox::make('accord')->label('Accord écrit du client pour être cité')->columnSpanFull()]),
        ];
    }

    public static function sample(): array
    {
        return ['surtitre' => 'Ils jouent avec nous', 'titre' => 'Ils animent leur clientèle avec notre solution.', 'clients' => [['nom' => 'ITS Pierre Bourdieu', 'precision' => 'Formation en travail social · Pau', 'logo_media' => null, 'lien' => null, 'accord' => true], ['nom' => 'Aquitaine Isol', 'precision' => 'Isolation et rénovation énergétique', 'logo_media' => null, 'lien' => null, 'accord' => true], ['nom' => 'Client non validé', 'precision' => null, 'logo_media' => null, 'lien' => null, 'accord' => false]]];
    }
}
