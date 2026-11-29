<div class="in">
    <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
    <div class="features">
        @foreach ($data['cartes'] ?? [] as $carte)
            <div class="feat">
                @if (filled($carte['icone'] ?? null))<span class="ic"><x-icone :nom="$carte['icone']" /></span>@endif
                <h3>@if (filled($carte['lien'] ?? null))<a href="{{ $carte['lien'] }}">{{ $carte['titre'] ?? '' }}</a>@else{{ $carte['titre'] ?? '' }}@endif</h3>
                @if (filled($carte['texte'] ?? null))<p>{{ $carte['texte'] }}</p>@endif
            </div>
        @endforeach
    </div>
</div>
