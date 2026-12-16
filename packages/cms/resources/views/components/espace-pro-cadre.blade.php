{{-- Cadre des pages de l'espace pro : fil d'Ariane, titre, message de confirmation. --}}
@props(['titre', 'centre' => false])
{{-- centre : petite page (un formulaire court, un état) en colonne centrée plutôt que collée à gauche. --}}
<section @class(['sec esp-normal espace-pro', 'ep-centre' => $centre])>
    <div class="in">
        <nav class="ariane" aria-label="Fil d'Ariane"><a href="/">Accueil</a><span aria-hidden="true">›</span><a href="/boutique">{{ \Appolo\Cms\Models\Setting::get('boutique_titre') }}</a><span aria-hidden="true">›</span><span aria-current="page">{{ $titre }}</span></nav>
        <h1>{{ $titre }}</h1>
        @if (session('statut'))<p class="ep-statut" role="status">{{ session('statut') }}</p>@endif
        {{ $slot }}
    </div>
</section>
