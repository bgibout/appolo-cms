@props(['boutons' => []])
@php($boutons = array_filter($boutons ?? [], fn ($b) => filled($b['libelle'] ?? null) && filled($b['lien'] ?? null)))
@if (count($boutons))
    <div class="cta">
        @foreach ($boutons as $b)
            <a class="btn {{ ($b['style'] ?? 'principal') === 'secondaire' ? 's' : 'p' }}" href="{{ $b['lien'] }}">{{ $b['libelle'] }}</a>
        @endforeach
    </div>
@endif
