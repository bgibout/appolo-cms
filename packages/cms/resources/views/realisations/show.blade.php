@extends('cms::layouts.site')

@section('content')
    {{-- En-tête sur toute la largeur ; sous la capture, les premiers textes à gauche d'un encadré « En bref »
         (fiche du projet), puis le reste sur toute la largeur. Sans texte au début, la fiche reste sous le chapô. --}}
    <div class="lecture">
    @php($blocks = $realisation->visibleBlocks())
    @php([$debut, $suite] = \Appolo\Cms\Support\Lecture::scinder($blocks))
    @php($labels = $realisation->serviceLabels())
    @php($membres = $realisation->membres())
    @php($outils = $realisation->outilsListe())
    @php($meta = view('cms::realisations.meta', ['realisation' => $realisation, 'labels' => $labels])->render())
    @php($couverture = \Appolo\Cms\Models\Media::cached($realisation->cover_media))
    @php($portrait = $couverture && $couverture->height > $couverture->width)
    <section class="sec esp-compact real-head">
        {{-- Couverture en portrait : à droite du titre et du chapô (dessous sur mobile). --}}
        <div @class(['in', 'avec-portrait' => $portrait])>
            <nav class="ariane" aria-label="Fil d'Ariane"><a href="/">Accueil</a><span aria-hidden="true">›</span><a href="/realisations">{{ $rubrique }}</a><span aria-hidden="true">›</span><span aria-current="page">{{ $realisation->title }}</span></nav>
            <div class="real-titre">
                @if (count($labels))<p class="eyebrow">{{ implode(' · ', $labels) }}</p>@endif
                <h1>{{ $realisation->title }}</h1>
                @if (filled($realisation->chapo))<p class="lede chapo">{{ $realisation->chapo }}</p>@endif
            </div>
            @if (! count($debut))<dl class="real-meta">{!! $meta !!}</dl>@endif
            @if ($realisation->cover_media)<figure @class(['real-cover', 'portrait' => $portrait])><x-media :id="$realisation->cover_media" eager sizes="(max-width: 1200px) 100vw, 1170px" /></figure>@endif
        </div>
    </section>

    @if (count($debut))
        @php($encadre = view('cms::realisations.en-bref', compact('realisation', 'meta', 'membres', 'outils'))->render())
        @include('cms::partials.lecture', ['debut' => $debut, 'suite' => $suite, 'encadre' => $encadre])
    @else
        @include('cms::partials.blocs', ['blocks' => $blocks, 'page' => null, 'avecH1' => true])
    @endif

    @if (! count($debut) && (count($membres) || count($outils)))
        <section class="sec t esp-normal">
            <div class="in real-fiche">
                @if (count($membres))
                    <div>
                        <h2 class="t-petit">L'équipe du projet</h2>
                        <ul class="real-equipe">
                            @foreach ($membres as $m)<li><b>{{ $m['nom'] }}</b>@if (filled($m['role'] ?? null))<span>{{ $m['role'] }}</span>@endif</li>@endforeach
                        </ul>
                    </div>
                @endif
                @if (count($outils))
                    <div>
                        <h2 class="t-petit">Outils et technologies</h2>
                        <ul class="real-outils">@foreach ($outils as $o)<li>{{ $o }}</li>@endforeach</ul>
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if (! collect($blocks)->contains('type', 'appel_action') && ($appel = \Appolo\Cms\Models\Setting::realisationsAppel()))
        <section class="sec d esp-normal appel-fin">
            @include('cms::blocks.appel-action', ['data' => $appel, 'options' => []])
        </section>
    @endif

    @php($related = $realisation->related())
    @if ($related->isNotEmpty())
        <section class="sec esp-normal">
            <div class="in">
                <x-tete titre="Autres réalisations" :options="['titre_centre' => true]" />
                <div class="reals">
                    @foreach ($related as $other)
                        @include('cms::realisations.carte', ['realisation' => $other])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
    </div>
@endsection
