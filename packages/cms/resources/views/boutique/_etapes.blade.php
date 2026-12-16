{{-- Étapes de l'achat : 1 panier (ou formule), 2 coordonnées, 3 paiement chez Stripe. $etape : rang de l'étape en cours. --}}
<ol class="boutique-etapes" aria-label="Étapes de la commande">
    @foreach ([$premiere ?? 'Panier', 'Coordonnées', 'Paiement'] as $i => $libelle)
        <li @class(['fait' => $i + 1 < $etape, 'en-cours' => $i + 1 === $etape]) @if ($i + 1 === $etape) aria-current="step" @endif><span>{{ $i + 1 }}</span>{{ $libelle }}</li>
    @endforeach
</ol>
