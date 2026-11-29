@extends('cms::layouts.site')

@section('content')
    {{-- Mise en page de lecture : en-tête et textes dans une colonne centrée, visuels et grilles sur toute la largeur. --}}
    <div class="lecture">
    @php($blocks = $guide->visibleBlocks())
    <section class="sec esp-compact guide-head">
        <div class="in">
            <nav class="ariane" aria-label="Fil d'Ariane"><a href="/">Accueil</a><span aria-hidden="true">›</span><a href="/guides">Guides</a><span aria-hidden="true">›</span><a href="/guides?categorie={{ $guide->categorie }}">{{ $guide->categorieLabel() }}</a></nav>
            <div class="prose">
                <p class="eyebrow">{{ $guide->categorieLabel() }}</p>
                <h1>{{ $guide->title }}</h1>
                @if (filled($guide->chapo))<p class="lede chapo">{{ $guide->chapo }}</p>@endif
                <p class="guide-meta">
                    @if ($guide->published_at)<span>Publié le <time datetime="{{ $guide->published_at->toDateString() }}">{{ $guide->published_at->translatedFormat('j F Y') }}</time></span>@endif
                    @if ($guide->published_at && $guide->updated_at->startOfDay()->gt($guide->published_at->copy()->startOfDay()))<span>Mis à jour le {{ $guide->updated_at->translatedFormat('j F Y') }}</span>@endif
                    <span>{{ $guide->readingMinutes() }} min de lecture</span>
                    <span>{{ $guide->authorName() }}</span>
                </p>
            </div>
            @if ($guide->cover_media)<figure class="guide-cover"><x-media :id="$guide->cover_media" eager sizes="(max-width: 860px) 100vw, 760px" /></figure>@endif
        </div>
    </section>

    @include('cms::partials.blocs', ['blocks' => $blocks, 'page' => null, 'avecH1' => true])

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
