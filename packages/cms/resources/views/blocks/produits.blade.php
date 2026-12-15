{{-- Produits de la boutique. Rien n'est affiché si le module est désactivé ou qu'aucun produit n'est en vente. --}}
@php($produits = \Appolo\Cms\Blocks\Produits::items($data))
@if ($produits->isNotEmpty())
    <div class="in">
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? 'Nos produits'" :options="$options" />
        <div class="produits">
            @foreach ($produits as $produit)
                @include('cms::boutique.carte', ['produit' => $produit])
            @endforeach
        </div>
        @if ($data['lien_boutique'] ?? true)
            <p class="reals-all"><a href="{{ filled($data['categorie'] ?? null) ? '/boutique/'.$data['categorie'] : '/boutique' }}">Toute la boutique →</a></p>
        @endif
    </div>
@endif
