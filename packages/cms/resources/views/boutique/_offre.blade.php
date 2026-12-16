{{-- Prix, disponibilité et bouton d'une offre de la fiche ($offre de Boutique\Offre, $cle : rang de la formule pour les identifiants, $points : ce que comprend la formule). --}}
@if (! $offre['connu'])
    <p class="muted">Prix et disponibilité momentanément indisponibles.</p>
@else
    @if ($offre['prix_pro'])<p class="fiche-prix">{{ $offre['prix_pro'] }}</p><p class="fiche-prix-pro">Votre prix pro{{ $offre['prix'] ? ' · prix public '.$offre['prix'] : '' }}</p>
    @elseif ($offre['prix'])<p class="fiche-prix">{{ $offre['prix'] }}</p>@endif
    @if ($offre['unitaire'])<p class="fiche-unitaire muted">{{ $produit->conditionnementLibelle() }} · soit {{ $offre['unitaire'] }}</p>@endif
    @if ($offre['entreprises'])<p class="fiche-entreprises muted">Réservé aux entreprises : SIRET demandé à la commande.</p>@endif
    @if ($offre['abonnement'])
        <div class="fiche-abonnement">
            @if (empty($titreFormule) || mb_strtolower($titreFormule) !== mb_strtolower($offre['abonnement']['libelle']) && ! str_contains(mb_strtolower($offre['abonnement']['libelle']), mb_strtolower($titreFormule)))<p class="t-petit">{{ $offre['abonnement']['libelle'] }}</p>@endif
            <p class="fiche-prix">{{ $offre['abonnement']['mensualite'] }}<small> / mois</small></p>
            <p class="muted">{{ $offre['abonnement']['entree'] }} à la commande, {{ $offre['abonnement']['engagement'] ? 'engagement de '.$offre['abonnement']['engagement'].' mois puis sans engagement' : 'sans engagement, résiliable chaque mois' }}. Réservé aux entreprises.</p>
        </div>
    @endif
    @if ($offre['mention_pro'])<p class="fiche-pro">{{ $offre['mention_pro'] }}</p><p><a href="{{ route('espace-pro') }}">Se connecter ou demander un compte pro</a></p>@endif
    <p @class(['fiche-stock', 'ok' => $offre['disponible']])>{{ $offre['stock'] }}</p>
    @if ($offre['sous_reserve'])<p class="muted"><small>Prix sous réserve : mise à jour en cours.</small></p>@endif
@endif
@if (count($points ?? []))
    <ul class="formule-points">@foreach ($points as $point)<li>{{ $point }}</li>@endforeach</ul>
@endif
@if (empty($preview) && $offre['connu'] && $offre['abonnement'] && $offre['disponible'])
    @if (count($optionsOffre ?? []))
        {{-- Options cochées emportées vers la souscription, où elles restent modifiables. --}}
        <form class="fiche-achat" method="get" action="{{ route('boutique.abonnement', $produit->slug) }}">
            @if ($offre['sku'] !== $produit->sku)<input type="hidden" name="formule" value="{{ $offre['sku'] }}">@endif
            @include('cms::boutique._options', ['optionsOffre' => $optionsOffre, 'court' => $court ?? false])
            <button class="btn p" type="submit">Souscrire</button>
        </form>
    @else
        <p><a class="btn p" href="{{ route('boutique.abonnement', [$produit->slug, ...($offre['sku'] !== $produit->sku ? ['formule' => $offre['sku']] : [])]) }}">Souscrire</a></p>
    @endif
@elseif (empty($preview) && $offre['connu'] && $offre['disponible'] && ($offre['prix'] || $offre['prix_pro']))
    <form class="fiche-achat" id="fiche-achat-{{ $cle }}" method="post" action="{{ route('boutique.panier.ajouter') }}">
        @csrf
        <input type="hidden" name="sku" value="{{ $offre['sku'] }}">
        <label for="fiche-qte-{{ $cle }}">Quantité</label>
        <input id="fiche-qte-{{ $cle }}" type="number" name="quantite" value="1" min="1" max="{{ \Appolo\Cms\Boutique\Panier::QUANTITE_MAX }}" inputmode="numeric">
        @include('cms::boutique._options', ['optionsOffre' => $optionsOffre ?? [], 'court' => $court ?? false])
        <button class="btn p" type="submit">Ajouter au panier</button>
    </form>
@endif
