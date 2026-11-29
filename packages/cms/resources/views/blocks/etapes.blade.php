<div class="in">
    <x-tete :titre="$data['titre'] ?? null" :options="$options" />
    <ol class="steps">
        @foreach ($data['etapes'] ?? [] as $etape)
            <li class="step">
                <span class="num">{{ $etape['titre'] ?? '' }}</span>
                <x-media :id="$etape['media'] ?? null" sizes="(max-width: 900px) 100vw, 380px" />
                @if (filled($etape['texte'] ?? null))<p>{{ $etape['texte'] }}</p>@endif
            </li>
        @endforeach
    </ol>
</div>
