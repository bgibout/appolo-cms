<x-mail::message>
Bonjour {{ $commande->nom }},

@if ($commande->type === \Appolo\Cms\Models\Commande::ABONNEMENT)
merci : votre abonnement est souscrit (commande **{{ $commande->numero }}**). Nous préparons l'expédition de votre borne.
@else
merci : votre paiement est bien reçu (commande **{{ $commande->numero }}**). Nous préparons votre colis.
@endif

<x-mail::table>
| Article | Quantité |
|:--|--:|
@foreach ($commande->lignes as $ligne)
| {{ $ligne['label'] ?? $ligne['sku'] }} | {{ $ligne['quantity'] ?? 1 }} |
@endforeach
</x-mail::table>

@if ($commande->montant_ttc)
**Payé : {{ \Appolo\Cms\Boutique\Offre::euros((string) $commande->montant_ttc) }} TTC**
@endif

@if ($commande->client?->estPro())
Retrouvez vos commandes et vos factures dans votre espace pro.

<x-mail::button :url="route('espace-pro')">
Mon espace pro
</x-mail::button>
@endif

Une question ? Répondez simplement à ce message.

{{ \Appolo\Cms\Models\Setting::siteName() }}
</x-mail::message>
