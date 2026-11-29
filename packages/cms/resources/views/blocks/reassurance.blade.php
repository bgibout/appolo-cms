<div class="in reass">
    @foreach ($data['elements'] ?? [] as $el)
        <div><x-icone :nom="$el['icone'] ?? null" />{{ $el['texte'] ?? '' }}</div>
    @endforeach
</div>
