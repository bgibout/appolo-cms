{{-- Carte d'un guide : liste des guides, bloc « Derniers guides », « À lire aussi ». --}}
<article class="gcard">
    @php($couverture = \Appolo\Cms\Models\Media::cached($guide->cover_media))
    {{-- Couverture aux proportions d'un écran en hauteur : montrée entière dans un cadre, sur fond teinté, plutôt que recadrée. --}}
    @if ($guide->cover_media)<a @class(['vignette', 'ecran' => $couverture?->estEcranEnHauteur()]) href="{{ $guide->path() }}" tabindex="-1" aria-hidden="true"><x-media :id="$guide->cover_media" sizes="(max-width: 700px) 100vw, 380px" alt="" /></a>@endif
    <p class="eyebrow">{{ $guide->categorieLabel() }}</p>
    <h3><a href="{{ $guide->path() }}">{{ $guide->title }}</a></h3>
    @if (filled($guide->chapo))<p>{{ \Appolo\Cms\Support\Texte::resume($guide->chapo, 150) }}</p>@endif
    <small>{{ $guide->readingMinutes() }} min de lecture</small>
</article>
