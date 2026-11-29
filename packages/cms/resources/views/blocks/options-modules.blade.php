<div class="in">
    <x-tete :titre="$data['titre'] ?? null" :options="$options" />
    <div class="mods">
        @foreach ($data['lignes'] ?? [] as $l)
            <div class="mod">
                <div><b>{{ $l['nom'] ?? '' }}</b>@if (filled($l['description'] ?? null))<p>{{ $l['description'] }}</p>@endif</div>
                @if (filled($l['lien'] ?? null))<a class="q" href="{{ $l['lien'] }}">{{ ($l['prix'] ?? null) ?: 'Sur devis' }} →</a>@else<span class="q">{{ ($l['prix'] ?? null) ?: 'Sur devis' }}</span>@endif
            </div>
        @endforeach
    </div>
</div>
