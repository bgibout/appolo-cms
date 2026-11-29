@php($cadre = $data['cadre'] ?? (! empty($data['en_ecran']) ? 'ecran' : 'image'))
<div class="in split {{ ($data['cote'] ?? 'droite') === 'gauche' ? 'rev' : '' }}">
    <div>
        @if (filled($data['surtitre'] ?? null))<p class="eyebrow">{{ $data['surtitre'] }}</p>@endif
        <h2>{{ $data['titre'] ?? '' }}</h2>
        @if (filled($data['texte'] ?? null))<p class="lede">{{ $data['texte'] }}</p>@endif
        @if (count($data['puces'] ?? []))
            <ul class="checks">@foreach ($data['puces'] as $puce)<li>{{ $puce }}</li>@endforeach</ul>
        @endif
        @if (count($data['etiquettes'] ?? []))
            <ul class="chips">@foreach ($data['etiquettes'] as $e)<li>{{ $e }}</li>@endforeach</ul>
        @endif
        @if (filled($data['bouton_libelle'] ?? null) && filled($data['bouton_lien'] ?? null))
            <p class="more"><a class="btn s" href="{{ $data['bouton_lien'] }}">{{ $data['bouton_libelle'] }}</a></p>
        @endif
    </div>
    @switch($cadre)
        @case('prix')
            <div class="price-hook">
                <div class="big">{{ $data['prix'] ?? '' }}@if (filled($data['prix_mention'] ?? null))<small>{{ $data['prix_mention'] }}</small>@endif</div>
                @if (filled($data['prix_texte'] ?? null))<p>{{ $data['prix_texte'] }}</p>@endif
                @if (filled($data['prix_bouton_libelle'] ?? null) && filled($data['prix_bouton_lien'] ?? null))
                    <a class="btn p" href="{{ $data['prix_bouton_lien'] }}">{{ $data['prix_bouton_libelle'] }}</a>
                @endif
            </div>
            @break
        @case('ecran')
            <x-ecran :id="$data['media'] ?? null" :format="$data['format'] ?? 'paysage'" :tag="$data['legende_ecran'] ?? null" />
            @break
        @case('navigateur')
            <x-navigateur :id="$data['media'] ?? null" :barre="$data['barre'] ?? null" />
            @break
        @case('capture')
            <x-media class="shot" :id="$data['media'] ?? null" sizes="(max-width: 900px) 100vw, 640px" />
            @break
        @default
            <x-media class="plain" :id="$data['media'] ?? null" sizes="(max-width: 900px) 100vw, 640px" />
    @endswitch
</div>
