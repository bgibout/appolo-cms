{{-- Carte d'un produit : accueil de la boutique, catégorie, bloc « Produits », « Dans la même catégorie ». --}}
@php($offre = \Appolo\Cms\Boutique\Offre::pour($produit))
<article class="pcard">
    <a class="pcard-img" href="{{ $produit->path() }}" tabindex="-1" aria-hidden="true">
        @if ($produit->vignette())<x-media :id="$produit->vignette()" sizes="(max-width: 700px) 100vw, 380px" alt="" />@else<span></span>@endif
    </a>
    @if ($produit->categorie)<p class="eyebrow">{{ $produit->categorie->title }}</p>@endif
    <h3><a href="{{ $produit->path() }}">{{ $produit->title }}</a></h3>
    @if (filled($produit->chapo))<p>{{ \Appolo\Cms\Support\Texte::resume($produit->chapo, 110) }}</p>@endif
    <p class="pcard-prix">
        @if ($offre['prix_pro'])<b class="pcard-pro">{{ $offre['prix_pro'] }}</b> <span class="muted">prix pro</span>
        @elseif ($offre['prix'])<b>{{ $offre['prix'] }}</b>
        @elseif ($offre['abonnement'])<b>{{ $offre['abonnement']['mensualite'] }} / mois</b> <span class="muted">avec abonnement</span>
        @else<span class="muted">Prix professionnel</span>@endif
    </p>
</article>
