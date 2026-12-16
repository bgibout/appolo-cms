@extends('cms::layouts.site')

@section('content')
    <section class="sec esp-normal panier ep-centre">
        <div class="in">
            @include('cms::boutique._ariane')
            <h1>{{ $titre }}</h1>
            @if ($commande->estPayee())
                <div class="ep-etat ok">
                    <p><b>{{ $commande->type === \Appolo\Cms\Models\Commande::ABONNEMENT ? 'Abonnement souscrit.' : 'Paiement reçu.' }}</b> Commande n° {{ $commande->numero }}{{ $commande->montant_ttc ? ', '.\Appolo\Cms\Boutique\Offre::euros((string) $commande->montant_ttc).' TTC' : '' }}.</p>
                    <p>Une confirmation part à {{ $commande->email }}. Nous préparons l'expédition.</p>
                </div>
            @elseif ($commande->statut === \Appolo\Cms\Models\Commande::EXPIREE)
                <div class="ep-etat refuse"><p><b>Paiement non abouti.</b> Rien n'a été débité. Vous pouvez reprendre votre commande.</p></div>
                <p><a class="btn s" href="{{ $commande->type === \Appolo\Cms\Models\Commande::ABONNEMENT ? '/boutique' : route('boutique.panier') }}">Reprendre</a></p>
            @else
                <div class="ep-etat attente">
                    <p><b>Paiement en cours de confirmation.</b> Commande n° {{ $commande->numero }}.</p>
                    <p>{{ $rafraichir ? 'Cette page se met à jour toute seule.' : 'Un prélèvement SEPA se confirme en quelques jours : nous vous écrivons dès qu\'il est reçu.' }}</p>
                </div>
            @endif
            <p class="panier-suite"><a href="/boutique">Retour à la boutique</a>@if ($commande->client?->estPro()) · <a href="{{ route('espace-pro') }}">Mon espace pro</a>@endif</p>
        </div>
    </section>
@endsection
