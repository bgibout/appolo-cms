{{-- Produits des catégories réservées aux pros (présentoirs…) : catalogue du compte pro, et vitrine de la page de connexion. --}}
@php($categoriesPros = \Appolo\Cms\Models\ProduitCategorie::query()->visibles()->where('pros', true)->pluck('id'))
@php($produitsPros = $categoriesPros->isEmpty() ? collect() : \Appolo\Cms\Models\Produit::enVente(\Appolo\Cms\Models\Produit::query()->whereIn('categorie_id', $categoriesPros)))
@if ($produitsPros->isNotEmpty())
    <section class="ep-catalogue">
        <h2>{{ $titreCatalogue }}</h2>
        <div class="produits">
            @foreach ($produitsPros as $produit)
                @include('cms::boutique.carte', ['produit' => $produit, 'sansCategorie' => true])
            @endforeach
        </div>
    </section>
@endif
