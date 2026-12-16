@props(['boutons' => []])
@php($boutons = array_filter($boutons ?? [], fn ($b) => filled($b['libelle'] ?? null) && filled($b['lien'] ?? null)))
@if (count($boutons))
    <div class="cta">
        @foreach ($boutons as $b)
            @if (($b['style'] ?? 'principal') === 'lien')
                {{-- Lien simple : troisième choix discret à côté des boutons, sans faire passer la rangée sur deux lignes. --}}
                <a class="lien-fleche" href="{{ $b['lien'] }}">{{ $b['libelle'] }}<span aria-hidden="true"> →</span></a>
            @else
                <a class="btn {{ ($b['style'] ?? 'principal') === 'secondaire' ? 's' : 'p' }}" href="{{ $b['lien'] }}">{{ $b['libelle'] }}</a>
            @endif
        @endforeach
    </div>
@endif
