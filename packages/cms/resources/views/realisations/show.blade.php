@extends('cms::layouts.site')

@section('content')
    {{-- Mise en page de lecture : en-tête et textes dans une colonne centrée, visuels et grilles sur toute la largeur. --}}
    <div class="lecture">
    @php($blocks = $realisation->visibleBlocks())
    @php($labels = $realisation->serviceLabels())
    <section class="sec esp-compact real-head">
        <div class="in">
            <nav class="ariane" aria-label="Fil d'Ariane"><a href="/">Accueil</a><span aria-hidden="true">›</span><a href="/realisations">{{ $rubrique }}</a><span aria-hidden="true">›</span><span aria-current="page">{{ $realisation->title }}</span></nav>
            <div class="real-titre">
                @if (count($labels))<p class="eyebrow">{{ implode(' · ', $labels) }}</p>@endif
                <h1>{{ $realisation->title }}</h1>
                @if (filled($realisation->chapo))<p class="lede chapo">{{ $realisation->chapo }}</p>@endif
            </div>
            <dl class="real-meta">
                @if (filled($realisation->client))<div><dt>Client</dt><dd>{{ $realisation->client }}</dd></div>@endif
                @if ($realisation->annee)<div><dt>Année</dt><dd>{{ $realisation->annee }}</dd></div>@endif
                @if (count($labels))<div><dt>{{ count($labels) > 1 ? 'Services' : 'Service' }}</dt><dd>{{ implode(', ', $labels) }}</dd></div>@endif
                @if (filled($realisation->lien))<div><dt>En ligne</dt><dd><a href="{{ $realisation->lien }}" rel="noopener" target="_blank">{{ preg_replace('~^https?://(www\.)?~', '', rtrim($realisation->lien, '/')) }} ↗</a></dd></div>@endif
            </dl>
            @if ($realisation->cover_media)<figure class="real-cover"><x-media :id="$realisation->cover_media" eager sizes="(max-width: 1200px) 100vw, 1140px" /></figure>@endif
        </div>
    </section>

    @include('cms::partials.blocs', ['blocks' => $blocks, 'page' => null, 'avecH1' => true])

    @php($membres = $realisation->membres())
    @php($outils = $realisation->outilsListe())
    @if (count($membres) || count($outils))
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
        <section class="sec d esp-normal">
            @include('cms::blocks.appel-action', ['data' => $appel, 'options' => []])
        </section>
    @endif

    @php($related = $realisation->related())
    @if ($related->isNotEmpty())
        <section class="sec esp-normal">
            <div class="in">
                <x-tete titre="Autres réalisations" />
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
