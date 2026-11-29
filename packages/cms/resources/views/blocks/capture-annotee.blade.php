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
