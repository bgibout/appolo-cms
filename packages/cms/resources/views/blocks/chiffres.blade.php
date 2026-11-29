<div class="in">
    <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
    <div class="figures">
        @foreach ($data['chiffres'] ?? [] as $c)
            <div><b>{{ $c['valeur'] ?? '' }}</b>{{ $c['libelle'] ?? '' }}@if (filled($c['source'] ?? null))<small>Source : {{ $c['source'] }}</small>@endif</div>
        @endforeach
    </div>
</div>
