{{-- Contenu du tiroir du panier, renvoyé après un ajout fait depuis une fiche (PanierController::tiroir) :
     message, lignes et total calculés par la gestion, message du port, une suggestion, Commander. --}}
@php($pro = (bool) ($devis['pro'] ?? false))
@php($e = fn ($m) => \Appolo\Cms\Boutique\Offre::euros((string) $m))
<div class="tiroir-tete">
    <h2 id="tiroir-titre">Votre panier</h2>
    <button class="tiroir-fermer" type="button" data-tiroir-fermer aria-label="Fermer le panier">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
</div>
<p class="tiroir-ok" role="status">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7"/></svg>
    {{ $message }}
</p>
@foreach ($erreurs as $erreur)<p class="f-err" role="alert">{{ $erreur }}</p>@endforeach

<ul class="tiroir-lignes">
    @foreach (\Appolo\Cms\Boutique\Panier::lignes() as $sku => $quantite)
        @php($ligne = collect($devis['lines'] ?? [])->firstWhere('sku', $sku))
        @php($fiche = $fiches[$sku] ?? null)
        <li>
            <span class="tiroir-vignette">@if ($fiche?->vignette())<x-media :id="$fiche->vignette()" sizes="72px" alt="" />@endif</span>
            <span class="tiroir-nom">
                @if ($fiche)<a href="{{ $fiche->path() }}">{{ $fiche->codes()[$sku] ?? $fiche->title }}</a>@else{{ $ligne['label'] ?? $sku }}@endif
                <small class="muted">Quantité {{ $quantite }}@if ($lot = $fiche?->conditionnementLibelle()) · {{ $lot }}@endif</small>
            </span>
            @if ($ligne)<span class="tiroir-prix">{{ $e(round((float) ($pro ? $ligne['unit_price_ht'] : $ligne['unit_price_ttc']) * $quantite, 2)) }}</span>@endif
        </li>
    @endforeach
</ul>

@if ($devis)
    <div class="tiroir-total">
        <p><span>Total {{ $pro ? 'HT' : 'TTC' }}</span><strong>{{ $e($pro ? round((float) ($devis['total_ttc'] ?? 0) - (float) ($devis['total_vat'] ?? 0), 2) : ($devis['total_ttc'] ?? 0)) }}</strong></p>
        <p class="muted">
            @if ((float) ($devis['shipping_ht'] ?? 0) > 0)Livraison comprise ({{ $e($devis['shipping_ht']) }} HT).@else Livraison offerte.@endif
            @if (filled($devis['shipping_note'] ?? null)) {{ $devis['shipping_note'] }}@endif
        </p>
    </div>
@endif

@if ($suggestion)
    @php($o = \Appolo\Cms\Boutique\Offre::pour($suggestion))
    <div class="tiroir-suggestion">
        <p class="eyebrow">Complète bien</p>
        <div>
            <span class="tiroir-vignette">@if ($suggestion->vignette())<x-media :id="$suggestion->vignette()" sizes="72px" alt="" />@endif</span>
            <span class="tiroir-nom"><a href="{{ $suggestion->path() }}">{{ $suggestion->title }}</a><small class="muted">{{ $o['prix_pro'] ?: $o['prix'] }}</small></span>
            <form method="post" action="{{ route('boutique.panier.ajouter') }}" data-tiroir-ajout>
                @csrf
                <input type="hidden" name="sku" value="{{ $suggestion->sku }}">
                <input type="hidden" name="quantite" value="1">
                <button class="btn s sm" type="submit" aria-label="Ajouter {{ $suggestion->title }} au panier">Ajouter</button>
            </form>
        </div>
    </div>
@endif

<div class="tiroir-actions">
    <a class="btn p" href="{{ route('boutique.commande') }}">Commander</a>
    <a class="btn s" href="{{ route('boutique.panier') }}">Voir le panier</a>
    <button class="lien" type="button" data-tiroir-fermer>Continuer mes achats</button>
</div>
@include('cms::boutique._atouts', ['classe' => 'compact'])
