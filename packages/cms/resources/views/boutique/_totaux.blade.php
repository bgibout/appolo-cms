{{-- Totaux d'un devis de la gestion : marchandises, port, TVA, TTC. --}}
@php($e = fn ($m) => \Appolo\Cms\Boutique\Offre::euros((string) $m))
<dl class="panier-totaux">
    <div><dt>Articles HT</dt><dd>{{ $e($devis['goods_ht'] ?? 0) }}</dd></div>
    <div><dt>Livraison HT</dt><dd>{{ (float) ($devis['shipping_ht'] ?? 0) > 0 ? $e($devis['shipping_ht']) : 'Offerte' }}</dd></div>
    @if (filled($devis['shipping_note'] ?? null))<p class="muted">{{ $devis['shipping_note'] }}</p>@endif
    <div><dt>TVA</dt><dd>{{ $e($devis['total_vat'] ?? 0) }}</dd></div>
    <div class="total"><dt>Total TTC</dt><dd>{{ $e($devis['total_ttc'] ?? 0) }}</dd></div>
</dl>
