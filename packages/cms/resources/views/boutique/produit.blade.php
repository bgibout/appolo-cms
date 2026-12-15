@extends('cms::layouts.site')

@section('content')
    @php($photos = $produit->photosListe())
    @php($caracteristiques = $produit->caracteristiquesListe())
    <section class="sec esp-compact">
        <div class="in">
            @include('cms::boutique.barre')
            <nav class="ariane" aria-label="Fil d'Ariane">
                @foreach ($ariane as $i => [$libelle, $adresse])
                    @if ($i > 0)<span aria-hidden="true">›</span>@endif
                    @if ($loop->last)<span aria-current="page">{{ $libelle }}</span>@else<a href="{{ $adresse }}">{{ $libelle }}</a>@endif
                @endforeach
            </nav>
            <div class="fiche">
                <div class="fiche-photos">
                    @if (count($photos))
                        <figure class="fiche-photo"><x-media :id="$photos[0]" eager sizes="(max-width: 900px) 100vw, 620px" /></figure>
                        @if (count($photos) > 1)
                            <ul class="fiche-vignettes">
                                @foreach (array_slice($photos, 1) as $photo)<li><x-media :id="$photo" sizes="160px" /></li>@endforeach
                            </ul>
                        @endif
                    @else
                        <div class="fiche-photo vide" aria-hidden="true"></div>
                    @endif
                </div>
                <div class="fiche-infos">
                    @if ($produit->categorie)<p class="eyebrow">{{ $produit->categorie->title }}</p>@endif
                    <h1>{{ \Appolo\Cms\Support\Texte::insecables($produit->title) }}</h1>
                    @if (filled($produit->chapo))<p class="lede chapo">{{ \Appolo\Cms\Support\Texte::insecables($produit->chapo) }}</p>@endif

                    <div class="fiche-offre">
                        @if (! $offre['connu'])
                            <p class="muted">Prix et disponibilité momentanément indisponibles.</p>
                        @else
                            @if ($offre['prix_pro'])<p class="fiche-prix">{{ $offre['prix_pro'] }}</p><p class="fiche-prix-pro">Votre prix pro{{ $offre['prix'] ? ' · prix public '.$offre['prix'] : '' }}</p>
                            @elseif ($offre['prix'])<p class="fiche-prix">{{ $offre['prix'] }}</p>@endif
                            @if ($offre['abonnement'])
                                <div class="fiche-abonnement">
                                    <p class="t-petit">{{ $offre['abonnement']['libelle'] }}</p>
                                    <p class="fiche-prix">{{ $offre['abonnement']['mensualite'] }}<small> / mois</small></p>
                                    <p class="muted">{{ $offre['abonnement']['entree'] }} à la commande, {{ $offre['abonnement']['engagement'] ? 'engagement de '.$offre['abonnement']['engagement'].' mois puis sans engagement' : 'sans engagement, résiliable chaque mois' }}. Réservé aux entreprises.</p>
                                </div>
                            @endif
                            @if ($offre['mention_pro'])<p class="fiche-pro">{{ $offre['mention_pro'] }}</p><p><a href="{{ route('espace-pro') }}">Se connecter ou demander un compte pro</a></p>@endif
                            <p @class(['fiche-stock', 'ok' => $offre['disponible']])>{{ $offre['stock'] }}</p>
                            @if ($offre['sous_reserve'])<p class="muted"><small>Prix sous réserve : mise à jour en cours.</small></p>@endif
                        @endif
                        @if (empty($preview) && $offre['connu'] && $offre['abonnement'])
                            <p><a class="btn p" href="{{ route('boutique.abonnement', $produit->slug) }}">Souscrire</a></p>
                        @elseif (empty($preview) && $offre['connu'] && $offre['disponible'] && ($offre['prix'] || $offre['prix_pro']))
                            <form class="fiche-achat" method="post" action="{{ route('boutique.panier.ajouter') }}">
                                @csrf
                                <input type="hidden" name="sku" value="{{ $produit->sku }}">
                                <label for="fiche-qte">Quantité</label>
                                <input id="fiche-qte" type="number" name="quantite" value="1" min="1" max="{{ \Appolo\Cms\Boutique\Panier::QUANTITE_MAX }}" inputmode="numeric">
                                <button class="btn p" type="submit">Ajouter au panier</button>
                            </form>
                        @endif
                        @if (filled($lien = \Appolo\Cms\Models\Setting::get('boutique_lien_commande')))
                            <p class="fiche-question"><a href="{{ $lien }}">Une question ? Nous contacter</a></p>
                        @endif
                    </div>

                    @if (count($caracteristiques))
                        <dl class="fiche-carac">
                            @foreach ($caracteristiques as $c)<div><dt>{{ $c['libelle'] }}</dt><dd>{{ $c['valeur'] }}</dd></div>@endforeach
                        </dl>
                    @endif
                    <p class="fiche-ref muted"><small>Référence {{ $produit->sku }}</small></p>
                </div>
            </div>
        </div>
    </section>

    @include('cms::partials.blocs', ['blocks' => $produit->visibleBlocks(), 'page' => null, 'avecH1' => true])

    @php($voisins = $produit->exists ? $produit->voisins() : collect())
    @if ($voisins->isNotEmpty())
        <section class="sec esp-normal">
            <div class="in">
                <x-tete titre="Dans la même catégorie" :options="['titre_centre' => true]" />
                <div class="produits">
                    @foreach ($voisins as $autre)
                        @include('cms::boutique.carte', ['produit' => $autre])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
