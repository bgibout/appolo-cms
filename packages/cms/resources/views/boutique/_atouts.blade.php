{{-- Atouts de la boutique (réglage boutique_atouts, une ligne par atout) : accueil de la boutique et sous l'offre des fiches. --}}
@if (count($atouts = \Appolo\Cms\Boutique\Offre::atouts()))
    <ul @class(['boutique-atouts', $classe ?? null])>
        @foreach ($atouts as $atout)<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>{{ $atout }}</li>@endforeach
    </ul>
@endif
