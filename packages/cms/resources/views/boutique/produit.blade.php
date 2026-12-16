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
                        {{-- Galerie : toutes les photos sont dans la page ; les vignettes (boutons) montrent la photo choisie, sans JavaScript elles restent visibles en dessous. --}}
                        <div class="fiche-galerie" data-galerie>
                            @foreach ($photos as $photo)
                                <figure @class(['fiche-photo', 'autre' => ! $loop->first]) data-photo="{{ $loop->index }}"><x-media :id="$photo" :eager="$loop->first" sizes="(max-width: 900px) 100vw, 620px" /></figure>
                            @endforeach
                        </div>
                        @if (count($photos) > 1)
                            <ul class="fiche-vignettes" hidden>
                                @foreach ($photos as $photo)<li><button type="button" data-voir="{{ $loop->index }}" @if ($loop->first) aria-current="true" @endif aria-label="Photo {{ $loop->iteration }} sur {{ count($photos) }}"><x-media :id="$photo" sizes="160px" alt="" /></button></li>@endforeach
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
                    <span id="offre" class="ancre" aria-hidden="true"></span>
                    @if (count($formules))
                        {{-- Formules côte à côte (achat, abonnement…) : chacune son article de la gestion, son prix et son bouton. --}}
                        <div @class(['fiche-formules', 'n'.min(count($formules), 3)])>
                            @foreach ($formules as $formule)
                                <div class="fiche-offre formule">
                                    @if ($formule['titre'] !== '')<h2 class="t-petit">{{ $formule['titre'] }}</h2>@endif
                                    @include('cms::boutique._offre', ['offre' => \Appolo\Cms\Boutique\Offre::pour($produit, sku: $formule['sku']), 'cle' => $loop->index, 'points' => $formule['points'], 'titreFormule' => $formule['titre']])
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
                    @include('cms::boutique._atouts', ['classe' => 'compact'])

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

    @if (empty($preview))
        {{-- Barre d'achat sur mobile : nom, prix et bouton restent en bas de l'écran une fois l'offre dépassée. Une seule offre achetable :
             le bouton envoie son formulaire (attribut form) ; plusieurs formules ou un abonnement : il remonte aux formules. --}}
        @php($offres = count($formules) ? collect($formules)->map(fn ($f, $i) => [$i, \Appolo\Cms\Boutique\Offre::pour($produit, sku: $f['sku'])]) : collect([['x', $offre]]))
        @php($achetables = $offres->filter(fn ($o) => $o[1]['connu'] && $o[1]['disponible'] && ($o[1]['prix'] || $o[1]['prix_pro'] || $o[1]['abonnement'])))
        @if ($achetables->isNotEmpty())
            @php([$cleBarre, $offreBarre] = $achetables->first())
            @php($prixBarre = $offreBarre['abonnement'] ? $offreBarre['abonnement']['mensualite'].' / mois' : ($offreBarre['prix_pro'] ?: $offreBarre['prix']))
            <div class="fiche-barre" data-fiche-barre>
                <div><p class="fiche-barre-nom">{{ $produit->title }}</p>@if ($prixBarre)<p class="fiche-barre-prix">{{ $achetables->count() > 1 ? 'Dès ' : '' }}{{ $prixBarre }}</p>@endif</div>
                @if ($achetables->count() === 1 && ! $offreBarre['abonnement'] && ($offreBarre['prix'] || $offreBarre['prix_pro']))
                    <button class="btn p" type="submit" form="fiche-achat-{{ $cleBarre }}">Ajouter au panier</button>
                @else
                    <a class="btn p" href="#offre">{{ count($formules) > 1 ? 'Choisir ma formule' : 'Voir l\'offre' }}</a>
                @endif
            </div>
            <script>
                (() => {
                    // La barre s'efface tant que l'offre elle-même est à l'écran.
                    const barre = document.querySelector('[data-fiche-barre]'), offre = document.querySelector('.fiche-formules, .fiche-offre');
                    if (!barre || !offre || !('IntersectionObserver' in window)) return;
                    new IntersectionObserver(([e]) => barre.classList.toggle('cachee', e.isIntersecting)).observe(offre);
                })();
            </script>
        @endif
    @endif

    @if (count($photos) > 1 && empty($preview))
        <script>
            (() => {
                const g = document.querySelector('[data-galerie]'), v = document.querySelector('.fiche-vignettes');
                if (!g || !v) return;
                g.classList.add('js'); v.hidden = false;
                v.addEventListener('click', (e) => {
                    const b = e.target.closest('[data-voir]'); if (!b) return;
                    g.querySelectorAll('[data-photo]').forEach((f) => f.classList.toggle('vue', f.dataset.photo === b.dataset.voir));
                    v.querySelectorAll('[data-voir]').forEach((x) => x.toggleAttribute('aria-current', x === b));
                });
                g.querySelector('[data-photo="0"]').classList.add('vue');
            })();
        </script>
    @endif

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
