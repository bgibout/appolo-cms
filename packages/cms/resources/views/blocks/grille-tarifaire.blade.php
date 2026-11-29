<div class="in">
    <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
    <div class="plans">
        @foreach ($data['offres'] ?? [] as $o)
            <div @class(['plan', 'hl' => ! empty($o['mise_en_avant'])])>
                <h3>{{ $o['nom'] ?? '' }}</h3>
                @if (filled($o['accroche'] ?? null))<p class="accroche">{{ $o['accroche'] }}</p>@endif
                @if (filled($o['prix'] ?? null))
                    <div class="pr">{{ $o['prix'] }} <small>{{ trim((($o['ht'] ?? true) ? 'HT ' : '').($o['unite'] ?? '')) }}</small></div>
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
    @if (filled($data['note'] ?? null))<div class="note c">{!! str($data['note'])->sanitizeHtml() !!}</div>@endif
</div>
