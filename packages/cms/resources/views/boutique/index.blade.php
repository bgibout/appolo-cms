@extends('cms::layouts.site')

@section('content')
    <section class="sec esp-normal">
        <div class="in">
            @include('cms::boutique.barre')
            <nav class="ariane" aria-label="Fil d'Ariane"><a href="/">Accueil</a><span aria-hidden="true">›</span><span aria-current="page">{{ $titre }}</span></nav>
            <div class="sec-head">
                <h1>{{ $titre }}</h1>
                @if (filled($intro = \Appolo\Cms\Models\Setting::get('boutique_intro')))<p class="lede">{{ $intro }}</p>@endif
            </div>
            @if ($produits->isEmpty())
                <p class="lede">La boutique ouvre bientôt.</p>
            @else
                @if ($categories->count() > 1)
                    <ul class="cats" aria-label="Catégories">
                        @foreach ($categories as $c)<li><a href="{{ $c->path() }}">{{ $c->title }}</a></li>@endforeach
                    </ul>
                @endif
                @foreach ($categories as $c)
                    @php($liste = $produits->where('categorie_id', $c->id)->values())
                    <section class="boutique-cat">
                        <div class="boutique-cat-tete">
                            <h2><a href="{{ $c->path() }}">{{ $c->title }}</a></h2>
                            @if ($liste->count() > 3)<a class="ghost" href="{{ $c->path() }}">Tous les produits ({{ $liste->count() }}) →</a>@endif
                        </div>
                        <div class="produits">
                            @foreach ($liste->take(3) as $produit)
                                @include('cms::boutique.carte', ['produit' => $produit])
                            @endforeach
                        </div>
                    </section>
                @endforeach
            @endif
        </div>
    </section>
@endsection
