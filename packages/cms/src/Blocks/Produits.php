<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Collection;

/**
 * Produits de la boutique : ceux d'une catégorie, mis en avant d'abord, ou un choix fait à la main (par code d'article,
 * qui suit la fiche d'un site à l'autre). Rien ne s'affiche si le module est désactivé ou qu'aucun produit n'est en vente.
 */
class Produits extends Block
{
    public static function name(): string
    {
        return 'produits';
    }

    public static function label(): string
    {
        return 'Produits';
    }

    public static function icon(): string
    {
        return 'heroicon-o-shopping-bag';
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), TextInput::make('titre')->label('Titre de section')->default('Nos produits')->maxLength(140)]),
            Fields::row([
                TextInput::make('nombre')->label('Nombre de produits')->numeric()->minValue(1)->maxValue(9)->default(3),
                Select::make('categorie')->label('Catégorie')->options(fn () => ProduitCategorie::query()->visibles()->pluck('title', 'slug')->all())->placeholder('Toutes'),
                Toggle::make('lien_boutique')->label('Lien vers la boutique')->default(true)->inline(false),
            ], 3),
            Select::make('choix')->label('Ou choisir les produits')->multiple()->searchable()
                ->options(fn () => Produit::query()->orderBy('title')->get()->mapWithKeys(fn (Produit $p) => [$p->sku => $p->title.' ('.$p->sku.')'])->all())
                ->helperText('Vide : ceux de la catégorie, mis en avant d\'abord. Rempli : ceux-ci, dans cet ordre.'),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Nos produits', 'nombre' => 3, 'categorie' => null, 'lien_boutique' => true, 'choix' => []];
    }

    /** Produits en vente à afficher pour ces réglages de bloc. */
    public static function items(array $data): Collection
    {
        if (! Produit::active()) {
            return collect();
        }
        $choix = array_values(array_filter(array_map('strval', (array) ($data['choix'] ?? []))));
        if ($choix) {
            return Produit::enVente(Produit::query()->whereIn('sku', $choix))->sortBy(fn (Produit $p) => array_search($p->sku, $choix, true))->values();
        }
        $nombre = max(1, min(9, (int) ($data['nombre'] ?? 3) ?: 3));
        $categorie = filled($data['categorie'] ?? null) ? ProduitCategorie::query()->where('slug', $data['categorie'])->value('id') : null;

        // Sans catégorie choisie : jamais les catégories réservées aux pros (présentoirs) pour le public.
        $query = $categorie ? Produit::query()->where('categorie_id', $categorie)
            : Produit::query()->where(fn ($q) => $q->whereNull('categorie_id')->orWhereIn('categorie_id', ProduitCategorie::query()->ouvertes()->select('id')));

        return Produit::enVente($query)->take($nombre)->values();
    }
}
