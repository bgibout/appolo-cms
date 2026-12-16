@extends('cms::layouts.site')

@section('content')
    <section class="sec esp-normal panier">
        <div class="in">
            @include('cms::boutique._ariane')
            <h1>{{ $titre }}</h1>
            @if (\Appolo\Cms\Boutique\Panier::lignes())@include('cms::boutique._etapes', ['etape' => 1])@endif
            @if (session('statut'))<p class="ep-statut" role="status">{{ session('statut') }}</p>@endif
            @if ($annule)<p class="ep-etat" role="status">Paiement annulé : votre panier est gardé.</p>@endif
            @foreach ($erreurs as $erreur)<p class="f-err" role="alert">{{ $erreur }}</p>@endforeach

            @if (! \Appolo\Cms\Boutique\Panier::lignes())
                {{-- Panier vide : encadré centré qui renvoie vers les catégories ouvertes. --}}
                @php($rayons = \Appolo\Cms\Models\Produit::active() ? \Appolo\Cms\Models\ProduitCategorie::query()->visibles()->ouvertes()->get() : collect())
                <div class="panier-vide">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                    <p class="lede">Votre panier est vide.</p>
                    @if ($rayons->isNotEmpty())
                        <ul class="panier-vide-rayons">@foreach ($rayons as $r)<li><a href="{{ $r->path() }}">{{ $r->title }}</a></li>@endforeach</ul>
                    @endif
                    <p><a class="btn p" href="/boutique">Voir la boutique</a></p>
                </div>
            @else
                <form method="post" action="{{ route('boutique.panier.changer') }}" class="panier-form">
                    @csrf
                    <div class="ep-table" role="region" aria-label="Articles du panier" tabindex="0">
                        <table>
                            <thead><tr><th>Article</th><th class="n">Prix unitaire {{ ($devis['pro'] ?? false) ? 'HT' : 'TTC' }}</th><th>Quantité</th><th class="n">Total HT</th><th><span class="sr">Retirer</span></th></tr></thead>
                            <tbody>
                                @foreach (\Appolo\Cms\Boutique\Panier::lignes() as $sku => $quantite)
                                    @php($ligne = collect($devis['lines'] ?? [])->firstWhere('sku', $sku))
                                    @php($fiche = $fiches[$sku] ?? null)
                                    <tr>
                                        <td>@if ($fiche)<a href="{{ $fiche->path() }}">{{ $fiche->codes()[$sku] ?? $fiche->title }}</a>@if ($lot = $fiche->conditionnementLibelle())<br><small>{{ $lot }}</small>@endif @else{{ $ligne['label'] ?? $sku }}@endif <small class="muted">{{ $sku }}</small></td>
                                        <td class="n">{{ $ligne ? \Appolo\Cms\Boutique\Offre::euros((string) (($devis['pro'] ?? false) ? $ligne['unit_price_ht'] : $ligne['unit_price_ttc'])) : '—' }}</td>
                                        <td><label class="sr" for="qte-{{ $loop->index }}">Quantité</label><input id="qte-{{ $loop->index }}" class="panier-qte" type="number" name="quantites[{{ $sku }}]" value="{{ $quantite }}" min="0" max="{{ \Appolo\Cms\Boutique\Panier::QUANTITE_MAX }}" inputmode="numeric"></td>
                                        <td class="n">{{ $ligne ? \Appolo\Cms\Boutique\Offre::euros((string) $ligne['line_total_ht']) : '—' }}</td>
                                        <td><button class="lien" type="submit" name="retirer" value="{{ $sku }}">Retirer</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="panier-actions"><a href="/boutique">← Continuer mes achats</a><button class="btn s" type="submit">Mettre à jour les quantités</button></p>
                </form>
                @if ($devis)
                    <div class="panier-bas">
                        <p class="muted">{{ ($devis['pro'] ?? false) ? 'Prix pros HT.' : 'Prix publics TTC.' }} Livraison en France métropolitaine.@if ($entreprises ?? false) Ce panier compte un article réservé aux entreprises : SIRET demandé à la commande.@endif</p>
                        <div>
                            @include('cms::boutique._totaux')
                            <p><a class="btn p panier-go" href="{{ route('boutique.commande') }}">Commander</a></p>
                            @include('cms::boutique._atouts', ['classe' => 'compact'])
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
