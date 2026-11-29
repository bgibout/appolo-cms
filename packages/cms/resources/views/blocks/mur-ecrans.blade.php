<div class="in">
    <x-tete :titre="$data['titre'] ?? null" :intro="$data['texte'] ?? null" :options="$options" />
    <div class="wall">
        @foreach ($data['ecrans'] ?? [] as $e)
            <figure>
                <x-ecran :id="$e['media'] ?? null" :format="$e['format'] ?? 'paysage'" sizes="(max-width: 900px) 100vw, 400px" />
                @if (filled($e['legende'] ?? null))<figcaption>{{ $e['legende'] }}</figcaption>@endif
            </figure>
        @endforeach
    </div>
</div>
