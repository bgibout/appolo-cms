@extends('cms::layouts.site')

@section('content')
    <section class="sec esp-normal">
        <div class="in">
            @include('cms::boutique.barre')
            <nav class="ariane" aria-label="Fil d'Ariane"><a href="/">Accueil</a><span aria-hidden="true">›</span><a href="/boutique">{{ $rubrique }}</a><span aria-hidden="true">›</span><span aria-current="page">{{ $categorie->title }}</span></nav>
            <div class="sec-head">
                <h1>{{ $categorie->title }}</h1>
                @if (filled($categorie->chapo))<p class="lede">{{ $categorie->chapo }}</p>@endif
            </div>
            @if ($categories->count() > 1)
                <ul class="cats" aria-label="Catégories">
                    @foreach ($categories as $c)<li><a href="{{ $c->path() }}" @if ($c->is($categorie)) aria-current="true" @endif>{{ $c->title }}</a></li>@endforeach
                </ul>
            @endif
            @if ($produits->isEmpty())
                <p class="lede">Aucun produit en vente dans cette catégorie pour le moment.</p>
            @else
                <div class="produits">
                    @foreach ($produits as $produit)
                        @include('cms::boutique.carte', ['produit' => $produit, 'sansCategorie' => true])
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
