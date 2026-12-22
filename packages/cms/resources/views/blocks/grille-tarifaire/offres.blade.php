{{-- Cartes d'offres d'une série. --}}
<div @class(['plans', 'n4' => count($offres) === 4])>
    @foreach ($offres as $o)
        <div @class(['plan', 'hl' => ! empty($o['mise_en_avant'])])>
            @if (filled($o['icone'] ?? null))<x-icone :nom="$o['icone']" />@endif
            <h3>{{ $o['nom'] ?? '' }}</h3>
            @if (filled($o['accroche'] ?? null))<p class="accroche">{{ $o['accroche'] }}</p>@endif
            @if (filled($o['prix'] ?? null))
                <div class="pr">{{ $o['prix'] }} <small>{{ trim((($o['ht'] ?? true) ? 'HT ' : '').($o['unite'] ?? '')) }}</small></div>
            @elseif (filled($o['mention_prix'] ?? null))
                <p class="mention-prix">{{ $o['mention_prix'] }}</p>
            @else
                <div class="pr devis">Sur devis</div>
            @endif
            @if (count($o['liste'] ?? []))<ul>@foreach ($o['liste'] as $l)<li>{{ $l }}</li>@endforeach</ul>@endif
            @if (filled($o['bouton_libelle'] ?? null) && filled($o['bouton_lien'] ?? null))
                <a class="btn {{ ! empty($o['mise_en_avant']) ? 'p' : 's' }}" href="{{ $o['bouton_lien'] }}">{{ $o['bouton_libelle'] }}</a>
            @endif
        </div>
    @endforeach
</div>
