@extends('cms::layouts.site')

@section('content')
    <section class="sec esp-normal">
        <div class="in">
            <nav class="ariane" aria-label="Fil d'Ariane"><a href="/">Accueil</a><span aria-hidden="true">›</span><span aria-current="page">Guides</span></nav>
            <div class="sec-head">
                <p class="eyebrow">Guides</p>
                <h1>{{ $categorie ? $categories[$categorie] ?? 'Guides' : \Appolo\Cms\Models\Setting::get('guides_titre') }}</h1>
                @if (filled($intro = \Appolo\Cms\Models\Setting::get('guides_intro')))<p class="lede">{{ $intro }}</p>@endif
            </div>
            @if (count($categories) > 1)
                <ul class="cats" aria-label="Catégories">
                    <li><a href="/guides" @if (! $categorie) aria-current="true" @endif>Tous les guides</a></li>
                    @foreach ($categories as $k => $v)
                        <li><a href="/guides?categorie={{ $k }}" @if ($categorie === $k) aria-current="true" @endif>{{ $v }}</a></li>
                    @endforeach
                </ul>
            @endif
            @if ($guides->isEmpty())
                <p class="lede">Les premiers guides arrivent bientôt.</p>
            @else
                <div class="guides">
                    @foreach ($guides as $guide)
                        @include('cms::guides.carte', ['guide' => $guide])
                    @endforeach
                </div>
            @endif
        </div>
    </section>
    @if ($appel = \Appolo\Cms\Models\Setting::guidesAppel(liste: true))
        <section class="sec d esp-normal appel-fin">
            @include('cms::blocks.appel-action', ['data' => $appel, 'options' => []])
        </section>
    @endif
@endsection
