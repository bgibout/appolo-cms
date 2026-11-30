{{-- Carte d'une réalisation : liste, bloc « Dernières réalisations », « Autres réalisations ». --}}
<article class="rcard">
    <a class="rcard-img" href="{{ $realisation->path() }}" tabindex="-1" aria-hidden="true">
        @if ($realisation->cover_media)<x-media :id="$realisation->cover_media" sizes="(max-width: 700px) 100vw, 560px" alt="" />@else<span></span>@endif
    </a>
    @if (count($labels = $realisation->serviceLabels()))<p class="eyebrow">{{ implode(' · ', $labels) }}</p>@endif
    <h3><a href="{{ $realisation->path() }}">{{ $realisation->title }}</a></h3>
    @if (filled($realisation->client))<p class="rcard-client">{{ $realisation->client }}@if ($realisation->annee) · {{ $realisation->annee }}@endif</p>@endif
    @if (filled($realisation->chapo))<p>{{ \Appolo\Cms\Support\Texte::resume($realisation->chapo, 140) }}</p>@endif
</article>
