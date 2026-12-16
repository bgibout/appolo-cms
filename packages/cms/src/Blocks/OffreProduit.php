<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Boutique\Offre;
use Appolo\Cms\Models\Produit;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Offre d'un produit de la boutique posée dans une page (la borne sur sa page de présentation) : photo, formules côte à
 * côte avec prix, disponibilité et boutons, comme sur la fiche. Rien ne s'affiche si le produit n'est pas en vente.
 */
class OffreProduit extends Block
{
    public static function name(): string
    {
        return 'offre_produit';
    }

    public static function label(): string
    {
        return 'Offre d\'un produit';
    }

    public static function icon(): string
    {
        return 'heroicon-o-tag';
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), TextInput::make('titre')->label('Titre de section')->maxLength(140)]),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(300),
            Select::make('produit')->label('Produit')->required()->searchable()
                ->options(fn () => Produit::query()->orderBy('title')->get()->mapWithKeys(fn (Produit $p) => [$p->sku => $p->title.' ('.$p->sku.')'])->all())
                ->helperText('Désigné par son code : il suit la fiche d\'un site à l\'autre.'),
        ];
    }

    public static function sample(): array
    {
        return ['surtitre' => 'Commander', 'titre' => 'Choisissez votre formule', 'intro' => null, 'produit' => null];
    }

    /** Fiche en vente désignée par le bloc, sinon null. */
    public static function fiche(array $data): ?Produit
    {
        if (! Produit::active() || blank($data['produit'] ?? null)) {
            return null;
        }

        return Produit::enVente(Produit::query()->where('sku', (string) $data['produit']))->first();
    }

    /** @return array{produit: Produit, offre: array<string, mixed>, formules: list<array<string, mixed>>}|null */
    public static function vue(array $data): ?array
    {
        $produit = self::fiche($data);

        return $produit ? ['produit' => $produit, 'offre' => Offre::pour($produit), 'formules' => $produit->formulesListe()] : null;
    }
}
