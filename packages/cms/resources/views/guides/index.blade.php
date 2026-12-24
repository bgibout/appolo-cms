@extends('cms::layouts.site')

@section('content')
    <section class="sec esp-normal">
        <div class="in">
            <nav class="ariane" aria-label="Fil d'Ariane"><a href="/">Accueil</a><span aria-hidden="true">›</span><span aria-current="page">{{ \Appolo\Cms\Models\Guide::rubrique() }}</span></nav>
            <div class="sec-head">
                <p class="eyebrow">{{ \Appolo\Cms\Models\Guide::rubrique() }}</p>
                <h1>{{ $categorie ? $categories[$categorie] ?? \Appolo\Cms\Models\Guide::rubrique() : \Appolo\Cms\Models\Setting::get('guides_titre') }}</h1>
                @if (filled($intro = \Appolo\Cms\Models\Setting::get('guides_intro')))<p class="lede">{{ $intro }}</p>@endif
            </div>
            @if (count($categories) > 1 || $rangees->isNotEmpty())
                <ul class="cats" aria-label="Catégories">
                    <li><a href="{{ \Appolo\Cms\Models\Guide::racine() }}" @if (! $categorie) aria-current="true" @endif>{{ \Appolo\Cms\Models\Guide::rubrique() === 'Guides' ? 'Tous les guides' : 'Tout voir' }}</a></li>
                    @foreach (count($categories) > 1 ? $categories : [] as $k => $v)
                        <li><a href="{{ \Appolo\Cms\Models\Guide::racine() }}?categorie={{ $k }}" @if ($categorie === $k) aria-current="true" @endif>{{ $v }}</a></li>
                    @endforeach
                    @foreach ($rangees as $p)
                        <li><a href="{{ $p->path }}">{{ $p->title }}</a></li>
                    @endforeach
                </ul>
            @endif
            @if ($guides->isEmpty())
                <p class="lede">Les premiers articles arrivent bientôt.</p>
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
