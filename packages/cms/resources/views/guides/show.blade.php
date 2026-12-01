@extends('cms::layouts.site')

@section('content')
    {{-- En-tête sur toute la largeur ; ensuite les premiers textes à gauche d'un encadré « En bref » (catégorie, dates,
         temps de lecture, auteur), puis le reste sur toute la largeur. Sans texte au début, ces repères restent sous le chapô. --}}
    {{-- Mise en page « colonne » (Configuration › Rubriques) : colonne de lecture d'origine, repères sous le chapô, sans encadré. --}}
    {{-- Mise en page « article » : en-tête resserré, puis tout le guide dans une colonne de lecture, à côté d'une colonne
         qui reste visible (sommaire des titres, repères, appel) ; les visuels se placent dans le fil du texte. --}}
    @php($mise = \Appolo\Cms\Models\Setting::get('guides_mise_en_page'))
    @php($colonne = $mise === 'colonne')
    @php($article = $mise === 'article')
    <div @class(['lecture' => ! $colonne && ! $article, 'article' => $article])>
    @php($blocks = $guide->visibleBlocks())
    @php([$debut, $suite] = ($colonne || $article) ? [[], $blocks] : \Appolo\Cms\Support\Lecture::scinder($blocks))
    <section class="sec esp-compact guide-head">
        <div class="in">
            <nav class="ariane" aria-label="Fil d'Ariane"><a href="/">Accueil</a><span aria-hidden="true">›</span><a href="/guides">Guides</a><span aria-hidden="true">›</span><a href="/guides?categorie={{ $guide->categorie }}">{{ $guide->categorieLabel() }}</a></nav>
            <div @class(['guide-titre' => ! $colonne, 'prose' => $colonne])>
                <p class="eyebrow">{{ $guide->categorieLabel() }}</p>
                <h1>{{ $guide->title }}</h1>
                @if (filled($guide->chapo))<p class="lede chapo">{{ $guide->chapo }}</p>@endif
                @if (! count($debut))
                <p class="guide-meta">
                    @if ($guide->published_at)<span>Publié le <time datetime="{{ $guide->published_at->toDateString() }}">{{ $guide->published_at->translatedFormat('j F Y') }}</time></span>@endif
                    @if ($guide->published_at && $guide->updated_at?->copy()->startOfDay()->gt($guide->published_at->copy()->startOfDay()))<span>Mis à jour le {{ $guide->updated_at->translatedFormat('j F Y') }}</span>@endif
                    <span>{{ $guide->readingMinutes() }} min de lecture</span>
                    <span>{{ $guide->authorName() }}</span>
                </p>
                @endif
            </div>
            @php($couverture = \Appolo\Cms\Models\Media::cached($guide->cover_media))
            {{-- Une couverture en portrait garde une taille d'affiche, quelle que soit la mise en page. --}}
            @if ($guide->cover_media)<figure @class(['guide-cover', 'portrait' => $couverture && $couverture->height > $couverture->width])><x-media :id="$guide->cover_media" eager :sizes="$colonne ? '(max-width: 860px) 100vw, 760px' : ($article ? '(max-width: 800px) 100vw, 720px' : '(max-width: 1200px) 100vw, 1170px')" /></figure>@endif
        </div>
    </section>

    @if ($article)
        @php([$corps, $sommaire] = \Appolo\Cms\Support\Sommaire::ancrer(view('cms::partials.blocs', ['blocks' => $blocks, 'page' => null, 'avecH1' => true])->render()))
        <div class="sec esp-normal article-zone">
            <div class="in article-grille">
                <div class="article-corps">{!! $corps !!}</div>
                <aside class="article-cote">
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
    @elseif (count($debut))
        @include('cms::partials.lecture', ['debut' => $debut, 'suite' => $suite, 'encadre' => view('cms::guides.en-bref', ['guide' => $guide])->render()])
    @else
        @include('cms::partials.blocs', ['blocks' => $blocks, 'page' => null, 'avecH1' => true])
    @endif

    @if (count($guide->questions()))
        <section class="sec t esp-normal bloc-faq">
            {{-- Le balisage FAQPage du guide est déjà dans l'en-tête de la page. --}}
            <div class="in">
                <x-tete titre="Questions fréquentes" :options="['titre_centre' => true]" />
                <div class="faq">
                    @foreach ($guide->questions() as $q)
                        <details @if ($loop->first) open @endif><summary>{{ $q['question'] }}</summary><p>{!! nl2br(e($q['reponse'])) !!}</p></details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if (! collect($blocks)->contains('type', 'appel_action') && ($appel = \Appolo\Cms\Models\Setting::guidesAppel()))
        <section class="sec d esp-normal">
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
