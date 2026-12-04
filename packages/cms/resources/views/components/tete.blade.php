{{-- En-tête de section : surtitre, titre (H2) et introduction, centré si l'option du bloc le demande. --}}
@props(['surtitre' => null, 'titre' => null, 'intro' => null, 'options' => []])
@if (filled($surtitre) || filled($titre) || filled($intro))
    <div @class(['sec-head', 'c' => ! empty($options['titre_centre'])])>
        @if (filled($surtitre))<p class="eyebrow">{{ $surtitre }}</p>@endif
        @if (filled($titre))<h2>{{ \Appolo\Cms\Support\Texte::emphase($titre) }}</h2>@endif
        @if (filled($intro))<p class="lede">{{ $intro }}</p>@endif
    </div>
@endif
