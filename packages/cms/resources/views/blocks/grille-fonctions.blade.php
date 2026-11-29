{{-- Grille de cartes : icônes en mosaïque (style d'origine), cartes, étapes numérotées, profils, liens texte ou lignes. --}}
@php($style = $data['style'] ?? 'icones')
@php($colonnes = in_array((int) ($data['colonnes'] ?? 3), [2, 3, 4], true) ? (int) ($data['colonnes'] ?? 3) : 3)
@php($liens = \Appolo\Cms\Blocks\CartesSecteurs::items(['source' => 'choix', 'pages' => $data['liens'] ?? []]))
<div class="in">
    <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
    @if ($style === 'icones')
        <div class="features c{{ $colonnes }}">
            @foreach ($data['cartes'] ?? [] as $carte)
                <div class="feat">
                    @if (filled($carte['icone'] ?? null))<span class="ic"><x-icone :nom="$carte['icone']" /></span>@endif
                    <h3>@if (filled($carte['lien'] ?? null))<a href="{{ $carte['lien'] }}">{{ $carte['titre'] ?? '' }}</a>@else{{ $carte['titre'] ?? '' }}@endif @if (filled($carte['etiquette'] ?? null))<span class="etiq">{{ $carte['etiquette'] }}</span>@endif</h3>
                    @if (filled($carte['texte'] ?? null))<p>{{ $carte['texte'] }}</p>@endif
                    @if (filled($carte['mention'] ?? null))<p class="mention">{{ $carte['mention'] }}</p>@endif
                </div>
            @endforeach
        </div>
    @elseif ($style === 'liens')
        <div class="liens-texte c{{ $colonnes }}">
            @foreach ($data['cartes'] ?? [] as $c)
                @php($tag = filled($c['lien'] ?? null) ? 'a' : 'div')
                <{{ $tag }} class="lt" @if ($tag === 'a') href="{{ $c['lien'] }}" @endif>
                    <h3>{{ $c['titre'] ?? '' }}@if ($tag === 'a') <span aria-hidden="true">→</span>@endif @if (filled($c['etiquette'] ?? null))<span class="etiq">{{ $c['etiquette'] }}</span>@endif</h3>
                    @if (filled($c['texte'] ?? null))<p>{{ $c['texte'] }}</p>@endif
                    @if (filled($c['mention'] ?? null))<p class="mention">{{ $c['mention'] }}</p>@endif
                </{{ $tag }}>
            @endforeach
        </div>
    @elseif ($style === 'lignes')
        <div class="lignes">
            @foreach ($data['cartes'] ?? [] as $c)
                @php($tag = filled($c['lien'] ?? null) ? 'a' : 'div')
                <{{ $tag }} class="ligne" @if ($tag === 'a') href="{{ $c['lien'] }}" @endif>
                    <h3>{{ $c['titre'] ?? '' }}</h3>
                    <p>{{ $c['texte'] ?? '' }}@if (filled($c['mention'] ?? null)) <span class="mention">{{ $c['mention'] }}</span>@endif</p>
                    <span class="bout">@if (filled($c['etiquette'] ?? null))<span class="etiq">{{ $c['etiquette'] }}</span>@endif @if ($tag === 'a')<span aria-hidden="true">→</span>@endif</span>
                </{{ $tag }}>
            @endforeach
        </div>
    @else
        <div class="cards c{{ $colonnes }} {{ $style }}">
            @foreach ($data['cartes'] ?? [] as $c)
                @php($tag = filled($c['lien'] ?? null) && $style !== 'profils' ? 'a' : 'div')
                <{{ $tag }} class="card" @if ($tag === 'a') href="{{ $c['lien'] }}" @endif>
                    @if ($style === 'profils')
                        @if (filled($c['surtitre'] ?? null))<span class="who">{{ $c['surtitre'] }}</span>@endif
                        @if (filled($c['citation'] ?? null))<p class="q">{{ $c['citation'] }}</p>@endif
                    @else
                        @if (filled($c['numero'] ?? null))<span class="num">{{ $c['numero'] }}</span>@endif
                        @if (filled($c['titre'] ?? null))<h3>{{ $c['titre'] }}@if (filled($c['etiquette'] ?? null)) <span class="etiq">{{ $c['etiquette'] }}</span>@endif</h3>@endif
                    @endif
                    @if (filled($c['texte'] ?? null))<p>{{ $c['texte'] }}</p>@endif
                    @if (filled($c['mention'] ?? null))<p class="mention">{{ $c['mention'] }}</p>@endif
                </{{ $tag }}>
            @endforeach
        </div>
    @endif
    @if (\Appolo\Cms\Models\Media::cached($data['media'] ?? null))
        <figure class="sous-visuel"><x-media class="shot" :id="$data['media']" sizes="(max-width: 1200px) 100vw, 1170px" />@if (filled($data['legende'] ?? null))<figcaption>{{ $data['legende'] }}</figcaption>@endif</figure>
    @endif
    <x-boutons :boutons="$data['boutons'] ?? []" />
    @if (count($liens))
        <div class="liens-bas">
            @if (filled($data['liens_titre'] ?? null))<h3>{{ $data['liens_titre'] }}</h3>@endif
            <div class="pastilles">@foreach ($liens as $l)<a href="{{ $l['url'] }}">{{ $l['label'] }}</a>@endforeach</div>
        </div>
    @endif
</div>
