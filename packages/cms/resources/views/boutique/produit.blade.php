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

                    @php($formules = $produit->formulesListe())
                    @if (count($formules))
                        {{-- Formules côte à côte (achat, abonnement…) : chacune son article de la gestion, son prix et son bouton. --}}
                        <div @class(['fiche-formules', 'n'.min(count($formules), 3)])>
                            @foreach ($formules as $formule)
                                <div class="fiche-offre formule">
                                    @if ($formule['titre'] !== '')<h2 class="t-petit">{{ $formule['titre'] }}</h2>@endif
                                    @include('cms::boutique._offre', ['offre' => \Appolo\Cms\Boutique\Offre::pour($produit, sku: $formule['sku']), 'cle' => $loop->index, 'points' => $formule['points']])
                                </div>
                            @endforeach
                        </div>
                        @if (filled($lien = \Appolo\Cms\Models\Setting::get('boutique_lien_commande')))
                            <p class="fiche-question"><a href="{{ $lien }}">Une question ? Nous contacter</a></p>
                        @endif
                    @else
                    <div class="fiche-offre">
                        @include('cms::boutique._offre', ['offre' => $offre, 'cle' => 'x'])
                        @if (filled($lien = \Appolo\Cms\Models\Setting::get('boutique_lien_commande')))
                            <p class="fiche-question"><a href="{{ $lien }}">Une question ? Nous contacter</a></p>
                        @endif
                    </div>
                    @endif

                    @if (count($caracteristiques) || filled($produit->marque) || $produit->conditionnementLibelle())
                        <dl class="fiche-carac">
                            @if (filled($produit->marque))<div><dt>Marque</dt><dd>{{ $produit->marque }}</dd></div>@endif
                            @if ($lot = $produit->conditionnementLibelle())<div><dt>Conditionnement</dt><dd>{{ $lot }}</dd></div>@endif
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
