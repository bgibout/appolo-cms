@if (($data['style'] ?? 'numeros') === 'epingles')
    {{-- Carte ou plan sur toute la largeur de l'écran : chaque épingle porte son étiquette. --}}
    @if (filled($data['titre'] ?? null) || filled($data['texte'] ?? null))<div class="in"><x-tete :titre="$data['titre'] ?? null" :options="$options" /></div>@endif
    <figure class="plan-large">
        <div class="plan-cadre"><div class="plan-dalle">
            <x-media :id="$data['media'] ?? null" sizes="100vw" />
            @foreach ($data['reperes'] ?? [] as $r)
                <span class="epingle" style="left: {{ (float) ($r['x'] ?? 0) }}%; top: {{ (float) ($r['y'] ?? 0) }}%"><x-icone nom="localisation" /><span>{{ $r['legende'] ?? '' }}</span></span>
            @endforeach
        </div></div>
        @if (filled($data['texte'] ?? null))<figcaption>{{ $data['texte'] }}</figcaption>@endif
    </figure>
@else
<div class="in">
    <x-tete :titre="$data['titre'] ?? null" :intro="$data['texte'] ?? null" :options="$options" />
    <div class="annot">
        <x-media class="shot" :id="$data['media'] ?? null" sizes="(max-width: 1200px) 100vw, 1170px" />
        @foreach ($data['reperes'] ?? [] as $r)
            <span class="pt" style="left: {{ (float) ($r['x'] ?? 0) }}%; top: {{ (float) ($r['y'] ?? 0) }}%" aria-hidden="true">{{ $loop->iteration }}</span>
        @endforeach
    </div>
    @if (count($data['reperes'] ?? []))
        <ol class="legendes">@foreach ($data['reperes'] as $r)<li>{{ $r['legende'] ?? '' }}</li>@endforeach</ol>
    @endif
</div>
@endif
