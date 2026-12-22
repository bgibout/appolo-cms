@extends('cms::layouts.site')

@section('content')
    {{-- Mises en page « encadre » (par défaut) et « article » : en-tête resserré (catégorie, titre, chapô), puis une seule
         colonne de lecture (couverture, textes, tableaux, encadrés, FAQ) à côté d'une colonne qui reste visible :
         encadré « En bref » (mise en page « encadre » seulement), sommaire tiré des H2, appel. En « article », les repères
         (dates, lecture, auteur) restent sous le chapô. Sans contenu à lire, repères sous le chapô et couverture en tête. --}}
    {{-- Mise en page « colonne » (Configuration › Rubriques) : colonne de lecture d'origine, repères sous le chapô, sans encadré. --}}
    @php($mise = \Appolo\Cms\Models\Setting::get('guides_mise_en_page'))
    @php($colonne = $mise === 'colonne')
    @php($blocks = $guide->visibleBlocks())
    @php($questions = $guide->questions())
    @php($grille = ! $colonne && (count($blocks) || count($questions)))
    @php($encadre = $grille && $mise !== 'article')
    @php($couverture = \Appolo\Cms\Models\Media::cached($guide->cover_media))
    {{-- Une couverture en portrait garde une taille d'affiche, quelle que soit la mise en page. --}}
    @php($figure = $guide->cover_media ? view('cms::guides.couverture', ['guide' => $guide, 'portrait' => $couverture && $couverture->height > $couverture->width, 'ecran' => $couverture?->estEcranEnHauteur(), 'sizes' => $colonne ? '(max-width: 860px) 100vw, 760px' : '(max-width: 960px) 100vw, 760px'])->render() : '')
    <div @class(['article' => ! $colonne, 'avec-encadre' => $encadre])>
    <section class="sec esp-compact guide-head">
        <div class="in">
            <nav class="ariane" aria-label="Fil d'Ariane"><a href="/">Accueil</a><span aria-hidden="true">›</span><a href="{{ \Appolo\Cms\Models\Guide::racine() }}">{{ \Appolo\Cms\Models\Guide::rubrique() }}</a><span aria-hidden="true">›</span><a href="{{ \Appolo\Cms\Models\Guide::racine() }}?categorie={{ $guide->categorie }}">{{ $guide->categorieLabel() }}</a></nav>
            <div @class(['guide-titre' => ! $colonne, 'prose' => $colonne])>
                <p class="eyebrow">{{ $guide->categorieLabel() }}</p>
                <h1>{{ \Appolo\Cms\Support\Texte::insecables($guide->title) }}</h1>
                @if (filled($guide->chapo))<p class="lede chapo">{{ \Appolo\Cms\Support\Texte::insecables($guide->chapo) }}</p>@endif
                @if (! $encadre)
                <p class="guide-meta">
                    @if ($guide->published_at)<span>Publié le <time datetime="{{ $guide->published_at->toDateString() }}">{{ $guide->published_at->translatedFormat('j F Y') }}</time></span>@endif
                    @if ($guide->published_at && $guide->updated_at?->copy()->startOfDay()->gt($guide->published_at->copy()->startOfDay()))<span>Mis à jour le {{ $guide->updated_at->translatedFormat('j F Y') }}</span>@endif
                    <span>{{ $guide->readingMinutes() }} min de lecture</span>
                    <span>{{ $guide->authorName() }}</span>
                </p>
                @endif
            </div>
            @if (! $grille){!! $figure !!}@endif
        </div>
    </section>

    @if ($grille)
        @php($faq = count($questions) ? view('cms::guides.faq', ['questions' => $questions])->render() : '')
        @php([$corps, $sommaire] = \Appolo\Cms\Support\Sommaire::ancrer(view('cms::partials.blocs', ['blocks' => $blocks, 'page' => null, 'avecH1' => true])->render().$faq))
        <div class="sec esp-normal article-zone">
            <div class="in article-grille">
                {{-- Couverture en portrait : à côté, les premiers intertitres en « À retenir » pour ne pas laisser de vide. --}}
                @if ($figure !== '' && $couverture && $couverture->height > $couverture->width && count($sommaire) > 1)
                    @php($figure = '<div class="guide-cover-duo">'.$figure.view('cms::guides.a-retenir', ['entrees' => array_slice($sommaire, 0, 3)])->render().'</div>')
                @endif
                <div class="article-corps">{!! $figure !!}{!! $corps !!}</div>
                <aside class="article-cote">
                    @if ($encadre)
                        <div class="en-bref" aria-label="En bref">@include('cms::guides.en-bref', ['guide' => $guide])</div>
                    @endif
                    @if (count($sommaire) > 1)
                        <nav class="sommaire" aria-label="Sommaire">
                            <p class="en-bref-titre">Sommaire</p>
                            <ol>@foreach ($sommaire as $entree)<li><a href="#{{ $entree['id'] }}">{{ $entree['titre'] }}</a></li>@endforeach</ol>
                        </nav>
                    @endif
                    @if ($appelCote = \Appolo\Cms\Models\Setting::guidesAppel())
                        @php($bouton = collect($appelCote['boutons'] ?? [])->first())
                        @if ($bouton && filled($bouton['lien'] ?? null))
                            <div class="article-appel">
                                <p>{{ $appelCote['texte'] ?? $appelCote['titre'] }}</p>
                                <a class="btn p" href="{{ $bouton['lien'] }}">{{ $bouton['libelle'] ?? '' }}</a>
                            </div>
                        @endif
                    @endif
                </aside>
            </div>
        </div>
    @else
        @include('cms::partials.blocs', ['blocks' => $blocks, 'page' => null, 'avecH1' => true])
        @if (count($questions))
            <section class="sec t esp-normal bloc-faq"><div class="in">{!! view('cms::guides.faq', ['questions' => $questions, 'centre' => true])->render() !!}</div></section>
        @endif
    @endif

    @if (! collect($blocks)->contains('type', 'appel_action') && ($appel = \Appolo\Cms\Models\Setting::guidesAppel()))
        <section class="sec d esp-normal appel-fin">
            @include('cms::blocks.appel-action', ['data' => $appel, 'options' => []])
        </section>
    @endif

    @php($related = $guide->related())
    @if ($related->isNotEmpty())
        <section class="sec esp-normal">
            <div class="in">
                <x-tete titre="À lire aussi" />
                <div class="guides">
                    @foreach ($related as $other)
                        @include('cms::guides.carte', ['guide' => $other])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
    </div>
@endsection
