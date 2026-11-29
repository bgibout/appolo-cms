<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/** Offres : nom, prix, unité, mention HT, liste, bouton, mise en avant. */
class GrilleTarifaire extends Block
{
    public static function name(): string
    {
        return 'grille_tarifaire';
    }

    public static function label(): string
    {
        return 'Grille tarifaire';
    }

    public static function icon(): string
    {
        return 'heroicon-o-currency-euro';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('titre')->label('Titre de section')->maxLength(140),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(300),
            Repeater::make('offres')->label('Offres')->minItems(1)->maxItems(4)->addActionLabel('Ajouter une offre')
                ->itemLabel(fn (array $state) => $state['nom'] ?? null)->collapsible()
                ->schema([
                    Fields::row([TextInput::make('nom')->label('Nom')->required()->maxLength(60), TextInput::make('prix')->label('Prix')->required()->maxLength(20)->placeholder('29 €'), TextInput::make('unite')->label('Unité')->maxLength(40)->placeholder('/ mois / écran')], 3),
                    Fields::row([Toggle::make('ht')->label('Mention HT')->default(true), Toggle::make('mise_en_avant')->label('Mettre en avant')]),
                    Repeater::make('liste')->label('Ce qui est compris')->simple(TextInput::make('texte')->required()->maxLength(120))->defaultItems(0),
                    Fields::row([TextInput::make('bouton_libelle')->label('Texte du bouton')->maxLength(40), Fields::link('bouton_lien', 'Lien du bouton')]),
                ]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Un prix unique, sans surprise.', 'intro' => null, 'offres' => [['nom' => 'Abonnement notre solution', 'prix' => '29 €', 'unite' => '/ mois / écran', 'ht' => true, 'mise_en_avant' => true, 'liste' => ['Éditeur et widgets', 'Médiathèque, 500 Mo par écran'], 'bouton_libelle' => 'Demander une démo', 'bouton_lien' => '/demo'], ['nom' => 'Player IrisPlay', 'prix' => '129 €', 'unite' => 'l\'unité', 'ht' => true, 'mise_en_avant' => false, 'liste' => ['Boîtier HDMI préconfiguré', 'Garantie 2 ans'], 'bouton_libelle' => 'Demander un devis', 'bouton_lien' => '/devis']]];
    }
}
