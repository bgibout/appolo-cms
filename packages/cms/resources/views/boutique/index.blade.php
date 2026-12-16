@extends('cms::layouts.site')

@section('content')
    {{-- Avec l'en-tête sombre, le haut de la boutique devient une bande à la couleur principale ; avec une photo réglée, texte à gauche et photos à droite. --}}
    @php($s = \Appolo\Cms\Models\Setting::class)
    @php($visuel = \Appolo\Cms\Models\Media::cached($s::get('boutique_visuel_media')))
    @php($visuel2 = \Appolo\Cms\Models\Media::cached($s::get('boutique_visuel_2_media')))
    <section @class(['sec esp-compact boutique-tete', 'b' => (bool) $s::get('entete_sombre'), 'avec-visuel' => $visuel])>
        <div class="in">
            @include('cms::boutique.barre')
            <nav class="ariane" aria-label="Fil d'Ariane"><a href="/">Accueil</a><span aria-hidden="true">›</span><span aria-current="page">{{ $titre }}</span></nav>
            <div class="boutique-tete-grille">
                <div class="boutique-tete-texte">
                    <div class="sec-head">
                        @if (filled($s::get('boutique_surtitre')))<p class="eyebrow">{{ $s::get('boutique_surtitre') }}</p>@endif
                        <h1>{{ \Appolo\Cms\Support\Texte::insecables($titre) }}</h1>
                        @if (filled($intro = $s::get('boutique_intro')))<p class="lede">{{ \Appolo\Cms\Support\Texte::insecables($intro) }}</p>@endif
                    </div>
                    @include('cms::boutique._atouts')
                </div>
                @if ($visuel)
                    <div class="boutique-tete-visuel">
                        <x-media class="plain v1" :id="$visuel->id" sizes="(max-width: 900px) 100vw, 520px" eager />
                        @if ($visuel2)<x-media class="plain v2" :id="$visuel2->id" sizes="220px" />@endif
                    </div>
                @endif
            </div>
        </div>
    </section>
    <section class="sec esp-normal boutique-corps">
        <div class="in">
            @if ($produits->isEmpty())
                <p class="lede">La boutique ouvre bientôt.</p>
            @else
                @if ($categories->count() > 1)
                    @if (filled($titreTuiles = $s::get('boutique_tuiles_titre')))<h2 class="boutique-tuiles-titre">{{ $titreTuiles }}</h2>@endif
                    {{-- Tuiles des catégories : image de la catégorie, sinon la photo de son premier produit. --}}
                    <ul class="boutique-tuiles" aria-label="Catégories">
                        @foreach ($categories as $c)
                            @php($liste = $produits->where('categorie_id', $c->id))
                            @php($image = $c->cover_media ?: $liste->first()?->vignette())
                            <li>
                                <a href="{{ $c->path() }}">
                                    <span class="boutique-tuile-img" aria-hidden="true">@if ($image)<x-media :id="$image" sizes="(max-width: 700px) 100vw, 400px" alt="" />@endif</span>
                                    <span class="boutique-tuile-txt">
                                        <b>{{ \Appolo\Cms\Support\Texte::insecables($c->title) }}</b>
                                        <span class="muted">{{ $liste->count() }} produit{{ $liste->count() > 1 ? 's' : '' }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @foreach ($categories as $c)
                    @php($liste = $produits->where('categorie_id', $c->id)->values())
                    <section class="boutique-cat" aria-labelledby="cat-{{ $c->slug }}">
                        <div class="boutique-cat-tete">
                            <div>
                                <h2 id="cat-{{ $c->slug }}"><a href="{{ $c->path() }}">{{ \Appolo\Cms\Support\Texte::insecables($c->title) }}</a></h2>
                                @if (filled($c->chapo))<p class="muted">{{ \Appolo\Cms\Support\Texte::resume($c->chapo, 160) }}</p>@endif
                            </div>
                            @if ($liste->count() > 3)<a class="ghost" href="{{ $c->path() }}">Tous les produits ({{ $liste->count() }}) →</a>@endif
                        </div>
                        <div class="produits">
                            @foreach ($liste->take(3) as $produit)
                                @include('cms::boutique.carte', ['produit' => $produit, 'sansCategorie' => true])
                            @endforeach
                        </div>
                    </section>
                @endforeach
            @endif
        </div>
    </section>
@endsection
