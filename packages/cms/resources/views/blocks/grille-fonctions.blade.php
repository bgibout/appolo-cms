{{-- Grille de cartes : icônes en mosaïque (style d'origine), cartes, étapes numérotées, profils, liens texte, lignes,
     cartes photo, autour du visuel, cartes décalées ou bulles de témoignage. --}}
@php($style = $data['style'] ?? 'icones')
@php($colonnes = in_array((int) ($data['colonnes'] ?? 3), [2, 3, 4], true) ? (int) ($data['colonnes'] ?? 3) : 3)
@php($liens = \Appolo\Cms\Blocks\CartesSecteurs::items(['source' => 'choix', 'pages' => $data['liens'] ?? []]))
<div class="in">
    <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
    @if ($style === 'portes')
        {{-- Deux portes : grandes cartes entièrement cliquables, la seconde en couleur de la marque, photo en bas à droite. --}}
        <div class="portes">
            @foreach ($data['cartes'] ?? [] as $c)
                <div @class(['porte', 'forte' => $loop->even])>
                    @if (filled($c['surtitre'] ?? null))<p class="eyebrow">{{ $c['surtitre'] }}</p>@endif
                    <h3>@if (filled($c['lien'] ?? null))<a href="{{ $c['lien'] }}">{!! \Appolo\Cms\Support\Texte::emphase($c['titre'] ?? '') !!}</a>@else{!! \Appolo\Cms\Support\Texte::emphase($c['titre'] ?? '') !!}@endif</h3>
                    @if (filled($c['texte'] ?? null))<p class="porte-texte">{{ $c['texte'] }}</p>@endif
                    @if (filled($c['lien'] ?? null))<p class="porte-lien" aria-hidden="true">{{ $c['mention'] ?? 'En savoir plus' }} →</p>@endif
                    @if (\Appolo\Cms\Models\Media::cached($c['media'] ?? null))<x-media class="porte-photo" :id="$c['media']" sizes="(max-width: 900px) 70vw, 320px" alt="" />@endif
                </div>
            @endforeach
        </div>
    @elseif ($style === 'filets')
        <div class="filets c{{ $colonnes }}">
            @foreach ($data['cartes'] ?? [] as $c)
                <div>
                    <h3>{{ $c['titre'] ?? '' }}@if (filled($c['etiquette'] ?? null)) <span class="etiq">{{ $c['etiquette'] }}</span>@endif</h3>
                    @if (filled($c['texte'] ?? null))<p>{{ $c['texte'] }}</p>@endif
                    @if (filled($c['lien'] ?? null))<a class="lien-fort" href="{{ $c['lien'] }}">{{ $c['mention'] ?? 'En savoir plus' }}</a>@elseif (filled($c['mention'] ?? null))<p class="mention">{{ $c['mention'] }}</p>@endif
                </div>
            @endforeach
        </div>
    @elseif ($style === 'ecrans')
        <div class="g-ecrans c{{ $colonnes }}">
            @foreach ($data['cartes'] ?? [] as $c)
                <div class="g-ecran">
                    {{-- Image très large (affiche de vidéo, photo) : montrée en entier, sans fond pâle. --}}
                    @if ($vue = \Appolo\Cms\Models\Media::cached($c['media'] ?? null))<div @class(['g-vue', 'pleine' => $vue->height && $vue->width / $vue->height > 1.6])><x-media :id="$c['media']" sizes="(max-width: 700px) 90vw, 360px" alt="" /></div>@endif
                    @if (filled($c['surtitre'] ?? null))<p class="eyebrow">{{ $c['surtitre'] }}</p>@endif
                    <h3>@if (filled($c['lien'] ?? null))<a href="{{ $c['lien'] }}">{{ $c['titre'] ?? '' }}</a>@else{{ $c['titre'] ?? '' }}@endif@if (filled($c['etiquette'] ?? null)) <span class="etiq">{{ $c['etiquette'] }}</span>@endif</h3>
                    @if (filled($c['texte'] ?? null))<p>{{ $c['texte'] }}</p>@endif
                    @if (filled($c['mention'] ?? null))<p class="mention">{{ $c['mention'] }}</p>@endif
                </div>
            @endforeach
        </div>
    @elseif ($style === 'etapes_sobres')
        <ol class="etapes-sobres c{{ $colonnes }}">
            @foreach ($data['cartes'] ?? [] as $c)
                <li>
                    <span class="n" aria-hidden="true">{{ filled($c['numero'] ?? null) ? $c['numero'] : $loop->iteration }}</span>
                    <h3>@if (filled($c['lien'] ?? null))<a href="{{ $c['lien'] }}">{{ $c['titre'] ?? '' }}</a>@else{{ $c['titre'] ?? '' }}@endif</h3>
                    @if (filled($c['texte'] ?? null))<p>{{ $c['texte'] }}</p>@endif
                </li>
            @endforeach
        </ol>
    @elseif ($style === 'fil')
        <ol class="fil" style="--n: {{ max(1, min(5, count($data['cartes'] ?? []))) }}">
            @foreach ($data['cartes'] ?? [] as $c)
                <li>
                    @if (filled($c['surtitre'] ?? null))<small>{{ $c['surtitre'] }}</small>@endif
                    <h3>@if (filled($c['lien'] ?? null))<a href="{{ $c['lien'] }}">{{ $c['titre'] ?? '' }}</a>@else{{ $c['titre'] ?? '' }}@endif</h3>
                    @if (filled($c['texte'] ?? null))<p>{{ $c['texte'] }}</p>@endif
                    @if (filled($c['etiquette'] ?? null))<span class="etat {{ $c['statut'] ?? 'soon' }}">{{ $c['etiquette'] }}</span>@endif
                </li>
            @endforeach
        </ol>
    @elseif ($style === 'portraits')
        <div class="portraits c{{ $colonnes }}">
            @foreach ($data['cartes'] ?? [] as $c)
                @php($tag = filled($c['lien'] ?? null) ? 'a' : 'div')
                <{{ $tag }} class="carte-photo" @if ($tag === 'a') href="{{ $c['lien'] }}" @endif>
                    <x-media class="plain" :id="$c['media'] ?? null" sizes="(max-width: 560px) 100vw, (max-width: 1000px) 50vw, 300px" />
                    <span class="bas">
                        @if (filled($c['icone'] ?? null))<x-icone :nom="$c['icone']" />@endif
                        <h3>{{ $c['titre'] ?? '' }}</h3>
                        @if (filled($c['texte'] ?? null))<p>{{ $c['texte'] }}</p>@endif
                    </span>
                </{{ $tag }}>
            @endforeach
        </div>
    @elseif ($style === 'autour')
        @php($cartes = array_values($data['cartes'] ?? []))
        @php($moitie = (int) ceil(count($cartes) / 2))
        <div class="autour">
            @foreach ([array_slice($cartes, 0, $moitie), array_slice($cartes, $moitie)] as $cote => $groupe)
                @if ($cote === 1 && \Appolo\Cms\Models\Media::cached($data['media'] ?? null))
                    <figure class="centre"><x-media class="plain" :id="$data['media']" sizes="260px" />@if (filled($data['legende'] ?? null))<figcaption>{{ $data['legende'] }}</figcaption>@endif</figure>
                @endif
                <div class="cote">
                    @foreach ($groupe as $c)
                        <div class="aut">
                            @if (filled($c['icone'] ?? null))<x-icone :nom="$c['icone']" />@endif
                            <h3>@if (filled($c['lien'] ?? null))<a href="{{ $c['lien'] }}">{{ $c['titre'] ?? '' }}</a>@else{{ $c['titre'] ?? '' }}@endif</h3>
                            @if (filled($c['texte'] ?? null))<p>{{ $c['texte'] }}</p>@endif
                            @if (filled($c['mention'] ?? null))<p class="mention">{{ $c['mention'] }}</p>@endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @elseif ($style === 'decalees')
        @php($cartes = array_values($data['cartes'] ?? []))
        <div class="decalees c{{ $colonnes }}">
            @for ($col = 0; $col < $colonnes; $col++)
                <div class="col">
                    @foreach ($cartes as $i => $c)
                        @continue($i % $colonnes !== $col)
                        @php($tag = filled($c['lien'] ?? null) ? 'a' : 'div')
                        <{{ $tag }} class="dec" @if ($tag === 'a') href="{{ $c['lien'] }}" @endif>
                            @if (filled($c['icone'] ?? null))<x-icone :nom="$c['icone']" />@endif
                            <h3>{{ $c['titre'] ?? '' }}@if (filled($c['etiquette'] ?? null)) <span class="etiq">{{ $c['etiquette'] }}</span>@endif</h3>
                            @if (filled($c['texte'] ?? null))<p>{{ $c['texte'] }}</p>@endif
                            @if (filled($c['mention'] ?? null))<p class="mention">{{ $c['mention'] }}</p>@endif
                        </{{ $tag }}>
                    @endforeach
                </div>
            @endfor
        </div>
    @elseif ($style === 'bulles')
        @php($cartes = array_values($data['cartes'] ?? []))
        {{-- La première carte est en avant, au milieu ; la deuxième à sa gauche, les suivantes à sa droite. --}}
        <div class="bulles">
            @foreach ($cartes as $i => $c)
                <figure @class(['bulle', 'avant' => $i === 0, 'g' => $i === 1])>
                    <blockquote><p>{{ $c['texte'] ?? '' }}</p></blockquote>
                    <figcaption>
                        <b>@if (filled($c['lien'] ?? null))<a href="{{ $c['lien'] }}">{{ $c['titre'] ?? '' }}</a>@else{{ $c['titre'] ?? '' }}@endif</b>
                        @if (filled($c['mention'] ?? null))<span>{{ $c['mention'] }}</span>@endif
                    </figcaption>
                </figure>
            @endforeach
        </div>
    @elseif ($style === 'icones')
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
    @if ($style !== 'autour' && \Appolo\Cms\Models\Media::cached($data['media'] ?? null))
        <figure class="sous-visuel">@if (\Appolo\Cms\Models\Media::cached($data['mobile_media'] ?? null))<x-illustration :id="$data['media']" :mobile="$data['mobile_media']" sizes="(max-width: 1200px) 100vw, 1170px" />@else<x-media class="shot" :id="$data['media']" sizes="(max-width: 1200px) 100vw, 1170px" />@endif@if (filled($data['legende'] ?? null))<figcaption>{{ $data['legende'] }}</figcaption>@endif</figure>
    @endif
    <x-boutons :boutons="$data['boutons'] ?? []" />
    @if (count($liens))
        <div class="liens-bas">
            @if (filled($data['liens_titre'] ?? null))<h3>{{ $data['liens_titre'] }}</h3>@endif
            <div class="pastilles">@foreach ($liens as $l)<a href="{{ $l['url'] }}">{{ $l['label'] }}</a>@endforeach</div>
        </div>
    @endif
</div>
