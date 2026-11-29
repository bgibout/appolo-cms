<div class="in"><div class="cta-band">
    <h2>{{ $data['titre'] ?? '' }}</h2>
    @if (filled($data['texte'] ?? null))<p class="lede">{{ $data['texte'] }}</p>@endif
    <x-boutons :boutons="$data['boutons'] ?? []" />
</div>
</div>
