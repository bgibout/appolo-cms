{{-- Carte d'un produit : accueil de la boutique, catégorie, bloc « Produits », « Dans la même catégorie ».
     Toute la carte mène à la fiche (lien du titre étendu). $sansCategorie : surtitre masqué quand la page est déjà rangée par catégorie. --}}
@php($offre = \Appolo\Cms\Boutique\Offre::pour($produit))
@php($formules = $produit->formulesListe())
<article class="pcard">
    <div class="pcard-img" aria-hidden="true">
        @if ($produit->vignette())<x-media :id="$produit->vignette()" sizes="(max-width: 700px) 100vw, 380px" alt="" />@else<span></span>@endif
        @if ($offre['connu'] && ! $offre['disponible'] && ! $offre['abonnement'] && count($formules) < 2)<span class="pcard-badge">{{ $offre['stock'] }}</span>
        @elseif ($offre['prix_pro'] === null && $offre['mention_pro'])<span class="pcard-badge">Réservé aux pros</span>
        @elseif ($offre['entreprises'] || $offre['abonnement'])<span class="pcard-badge">Entreprises</span>@endif
    </div>
    @if ($produit->categorie && empty($sansCategorie))<p class="eyebrow">{{ $produit->categorie->title }}</p>@endif
    <h3><a href="{{ $produit->path() }}">{{ \Appolo\Cms\Support\Texte::insecables($produit->title) }}</a></h3>
    @if (filled($produit->chapo))<p>{{ \Appolo\Cms\Support\Texte::resume($produit->chapo, 110) }}</p>@endif
    <p class="pcard-prix">
        @if ($offre['prix_pro'])<b class="pcard-pro">{{ $offre['prix_pro'] }}</b> <span class="muted">prix pro</span>
        @elseif (count($formules) > 1)<span class="muted">{{ implode(' ou ', array_filter(array_column($formules, 'titre'))) ?: count($formules).' formules' }}</span>
        @elseif ($offre['prix'])<b>{{ $offre['prix'] }}</b>@if ($offre['unitaire']) <span class="muted">soit {{ $offre['unitaire'] }}</span>@endif
        @elseif ($offre['abonnement'])<b>{{ $offre['abonnement']['mensualite'] }} / mois</b> <span class="muted">avec abonnement</span>
        @else<span class="muted">Prix professionnel</span>@endif
    </p>
    <span class="pcard-suite" aria-hidden="true">Voir le produit →</span>
</article>
