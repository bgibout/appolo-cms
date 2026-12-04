@extends('cms::layouts.site')

@section('content')
    <section class="sec esp-normal">
        <div class="in">
            <nav class="ariane" aria-label="Fil d'Ariane"><a href="/">Accueil</a><span aria-hidden="true">›</span><span aria-current="page">{{ $titre }}</span></nav>
            <div class="sec-head">
                <h1>{{ $service ? $services[$service] ?? $titre : $titre }}</h1>
                @if (filled($intro = \Appolo\Cms\Models\Setting::get('realisations_intro')))<p class="lede">{{ $intro }}</p>@endif
            </div>
            @if (count($services) > 1)
                <ul class="cats" aria-label="Services">
                    <li><a href="/realisations" @if (! $service) aria-current="true" @endif>Toutes</a></li>
                    @foreach ($services as $k => $v)
                        <li><a href="/realisations?service={{ $k }}" @if ($service === $k) aria-current="true" @endif>{{ $v }}</a></li>
                    @endforeach
                </ul>
            @endif
            @if ($realisations->isEmpty())
                <p class="lede">Les premières réalisations arrivent bientôt.</p>
            @else
                <div class="reals">
                    @foreach ($realisations as $realisation)
                        @include('cms::realisations.carte', ['realisation' => $realisation])
                    @endforeach
                </div>
            @endif
        </div>
    </section>
    @if ($appel = \Appolo\Cms\Models\Setting::realisationsAppel())
        <section class="sec d esp-normal appel-fin">
            @include('cms::blocks.appel-action', ['data' => $appel, 'options' => []])
        </section>
    @endif
@endsection
