@php($cadre = $data['cadre'] ?? (! empty($data['en_ecran']) ? 'ecran' : 'image'))
@if (($data['disposition'] ?? 'simple') === 'rangees')
    {{-- Rangées alternées : le visuel change de côté à chaque rangée, en commençant par le côté choisi. --}}
    <div class="in">
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['texte'] ?? null" :options="$options" />
        <div class="rangees">
            @foreach ($data['rangees'] ?? [] as $i => $r)
                <div class="split {{ ($i % 2 === 1) === (($data['cote'] ?? 'droite') === 'droite') ? 'rev' : '' }}">
                    <div>
                        @if (filled($r['etiquette'] ?? null))<span class="etiq">{{ $r['etiquette'] }}</span>@endif
                        @if (filled($r['surtitre'] ?? null))<p class="eyebrow">{{ ! empty($data['numeroter']) ? ($i + 1).' · ' : '' }}{{ $r['surtitre'] }}</p>@endif
                        <h2 class="t-moyen">{{ \Appolo\Cms\Support\Texte::emphase($r['titre'] ?? '') }}</h2>
                        @if (filled($r['texte'] ?? null))<p class="lede">{{ $r['texte'] }}</p>@endif
                    </div>
                    <figure>
                        @switch($data['cadre'] ?? 'capture')
                            @case('ecran')<x-ecran :id="$r['media'] ?? null" :format="$data['format'] ?? 'paysage'" />@break
                            @case('navigateur')<x-navigateur :id="$r['media'] ?? null" :barre="$data['barre'] ?? null" />@break
                            @default<x-media :class="($data['cadre'] ?? 'capture') === 'image' ? 'plain' : 'shot'" :id="$r['media'] ?? null" sizes="(max-width: 900px) 100vw, 640px" />
                        @endswitch
                        @if (filled($r['legende'] ?? null))<figcaption>{{ $r['legende'] }}</figcaption>@endif
                    </figure>
                </div>
            @endforeach
        </div>
    </div>
@else
<div class="in split {{ ($data['cote'] ?? 'droite') === 'gauche' ? 'rev' : '' }}">
    <div>
        @if (filled($data['etiquette'] ?? null))<span class="etiq">{{ $data['etiquette'] }}</span>@endif
        @if (filled($data['surtitre'] ?? null))<p class="eyebrow">{{ $data['surtitre'] }}</p>@endif
        <h2 @class(['t-moyen' => ($data['taille'] ?? 'grand') === 'moyen'])>{{ \Appolo\Cms\Support\Texte::emphase($data['titre'] ?? '') }}</h2>
        @if (filled($data['texte'] ?? null))<p class="lede">{{ $data['texte'] }}</p>@endif
        @if (count($data['puces'] ?? []))
            <ul class="checks">@foreach ($data['puces'] as $puce)<li>{{ $puce }}</li>@endforeach</ul>
        @endif
        @if (count($data['etiquettes'] ?? []))
            <ul class="chips">@foreach ($data['etiquettes'] as $e)<li>{{ $e }}</li>@endforeach</ul>
        @endif
        @if (filled($data['note'] ?? null))<div class="note">{!! str($data['note'])->sanitizeHtml() !!}</div>@endif
        <x-boutons :boutons="$data['boutons'] ?? []" />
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
            @if (\Appolo\Cms\Models\Media::cached($data['incruste_media'] ?? null))
                <div class="incruste">
                    <x-media class="plain" :id="$data['media'] ?? null" sizes="(max-width: 900px) 100vw, 640px" />
                    <x-media class="mini" :id="$data['incruste_media']" sizes="220px" />
                </div>
            @elseif (\Appolo\Cms\Models\Media::cached($data['mobile_media'] ?? null))
                <x-illustration :id="$data['media'] ?? null" :mobile="$data['mobile_media']" sizes="(max-width: 900px) 100vw, 640px" />
            @else
                <div class="photo-cadre"><x-media class="plain" :id="$data['media'] ?? null" sizes="(max-width: 900px) 100vw, 640px" /></div>
            @endif
    @endswitch
</div>
@endif
