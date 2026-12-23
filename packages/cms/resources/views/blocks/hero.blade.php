@php($visuel = $data['visuel'] ?? 'image')
<div class="in">
    <div class="grid">
        <div>
            @if (in_array($visuel, ['aucun', 'scene', 'image'], true) && ! empty($data['ariane']) && $page)
                <nav class="crumbs" aria-label="Fil d'Ariane">
                    @foreach (\Appolo\Cms\Support\Seo::pageTrail($page) as [$label, $url])
                        @if (! $loop->last)<a href="{{ url($url) }}">{{ $label }}</a> <span aria-hidden="true">›</span> @else<span aria-current="page">{{ $label }}</span>@endif
                    @endforeach
                </nav>
            @endif
            @if (filled($data['etiquette'] ?? null))<span class="etiq">{{ $data['etiquette'] }}</span>@endif
            @if (filled($data['surtitre'] ?? null))<p class="eyebrow">{{ $data['surtitre'] }}</p>@endif
            <h1>{{ \Appolo\Cms\Support\Texte::emphase($data['titre'] ?? '') }}@if (filled($data['emphase'] ?? null)) <em class="emphase">{{ $data['emphase'] }}</em>@endif</h1>
            @if (filled($data['texte'] ?? null))<p class="lede">{{ $data['texte'] }}</p>@endif
            @if ($visuel === 'questions')
                {{-- Des boutons radio : une seule question ouverte, au clavier comme à la souris, et sans JavaScript. --}}
                @php($questions = array_values(array_filter($data['questions'] ?? [], fn ($q) => filled($q['question'] ?? null))))
                @php($ouverte = max(0, (int) collect($questions)->search(fn ($q) => ! empty($q['ouverte']))))
                @php($groupe = 'questions-'.substr(md5(json_encode($questions)), 0, 8))
                @php($enBouton = ! empty($data['questions_bouton']))
                <fieldset @class(['qst', 'a-bouton' => $enBouton]) aria-label="Faites un choix pour voir l'écran correspondant">
                    @foreach ($questions as $i => $q)
                        <div class="qst-l">
                            <label><input type="radio" name="{{ $groupe }}" @checked($i === $ouverte)><b>{{ $q['question'] }}</b>@if (filled($q['sujet'] ?? null)) <small>{{ $q['sujet'] }}</small>@endif</label>
                            <figure class="qst-e">
                                <x-illustration :id="$q['media'] ?? null" :mobile="$q['mobile_media'] ?? null" :eager="$i === $ouverte" />
                                @if (! $enBouton && filled($q['lien'] ?? null))<figcaption><a class="lien-fort" href="{{ $q['lien'] }}">{{ $q['libelle'] ?? 'En savoir plus' }}</a></figcaption>@endif
                            </figure>
                            @if ($enBouton && filled($q['lien'] ?? null))<p class="qst-b"><a class="btn p" href="{{ $q['lien'] }}">{{ $q['libelle'] ?? 'Continuer' }}</a></p>@endif
                        </div>
                    @endforeach
                </fieldset>
            @endif
            <x-boutons :boutons="$data['boutons'] ?? []" />
            @if (count($data['preuves'] ?? []))
                <div class="proof">@foreach ($data['preuves'] as $preuve)<span>{{ $preuve }}</span>@endforeach</div>
            @endif
            @if (! empty($data['fleche']))<a class="vers-suite" href="#suite" aria-label="Aller à la suite de la page"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg></a>@endif
        </div>
        @if (! in_array($visuel, ['aucun', 'questions'], true))
            <div class="visuel">
                @switch($visuel)
                    @case('ecran')
                        <x-ecran :id="$data['media'] ?? null" :format="$data['format'] ?? 'paysage'" :tag="$data['legende_ecran'] ?? null" eager />
                        @break
                    @case('telephones')
                        @php($second = $data['second_media'] ?? null)
                        <div class="scene">
                            <div class="confetti" aria-hidden="true">@foreach ([[6, 12, 20], [18, 78, 140], [30, 4, 65], [44, 92, 10], [58, 16, 110], [70, 84, 35], [84, 8, 160], [92, 60, 80], [12, 46, 120], [76, 38, 15], [36, 96, 95], [64, 2, 150], [88, 88, 45], [24, 30, 170], [50, 70, 5], [96, 24, 130]] as $i => [$x, $y, $r])<i style="left: {{ $x }}%; top: {{ $y }}%; transform: rotate({{ $r }}deg); background: {{ ['var(--accent)', 'var(--brand)', 'var(--accent-soft)', 'var(--brand-soft)'][$i % 4] }}"></i>@endforeach</div>
                            @if (\Appolo\Cms\Models\Media::cached($second))
                                <x-ecran class="t1" format="telephone" :id="$second" sizes="250px" />
                                <x-ecran class="t2" format="telephone" :id="$data['media'] ?? null" sizes="250px" eager />
                            @else
                                <x-ecran class="seul" format="telephone" :id="$data['media'] ?? null" sizes="250px" eager />
                            @endif
                        </div>
                        @break
                    @case('diffusion')
                        <div class="diffuse">
                            <x-navigateur :id="$data['capture_media'] ?? null" :barre="$data['barre'] ?? null" eager />
                            <span class="pulse" aria-hidden="true"></span>
                            <x-ecran class="s1" :id="$data['media'] ?? null" :tag="$data['legende_ecran'] ?? null" sizes="(max-width: 900px) 46vw, 300px" />
                            <x-ecran class="s2" :id="$data['media'] ?? null" :tag="$data['legende_ecran_2'] ?? null" sizes="(max-width: 900px) 30vw, 200px" />
                        </div>
                        @break
                    @case('carnet')
                        @php($lignes = $data['echeances'] ?? [])
                        <div class="carnet" role="img" aria-label="{{ $data['carnet_titre'] ?? '' }} : {{ collect($lignes)->map(fn ($e) => ($e['titre'] ?? '').' ('.($e['libelle'] ?? '').')')->join(', ') }}">
                            <div class="carnet-head"><b>{{ $data['carnet_titre'] ?? '' }}</b>@if (filled($data['carnet_mention'] ?? null))<span>{{ $data['carnet_mention'] }}</span>@endif</div>
                            @foreach ($lignes as $e)
                                <div class="ech"><span class="d">{{ $e['jour'] ?? '' }}</span><span class="w"><b>{{ $e['titre'] ?? '' }}</b>@if (filled($e['detail'] ?? null))<span>{{ $e['detail'] }}</span>@endif</span><span class="st {{ $e['statut'] ?? 'soon' }}">{{ $e['libelle'] ?? '' }}</span></div>
                            @endforeach
                            @if (filled($data['carnet_note'] ?? null))<p class="carnet-foot">{{ $data['carnet_note'] }}</p>@endif
                        </div>
                        @break
                    @case('diagnostic')
                        @php($score = max(0, min(100, (int) ($data['diag_score'] ?? 0))))
                        @php($points = $data['diag_lignes'] ?? [])
                        <div class="diag" role="img" aria-label="{{ trim('Exemple de diagnostic, score '.$score.' sur 100. '.($data['diag_titre'] ?? '').'. '.collect($points)->map(fn ($p) => ($p['libelle'] ?? '').' : '.($p['valeur'] ?? ''))->join(', ')) }}">
                            <div class="diag-tete">
                                <svg aria-hidden="true" viewBox="0 0 132 132"><circle class="piste" cx="66" cy="66" r="56" /><circle class="jauge" cx="66" cy="66" r="56" stroke-dasharray="{{ round(351.86 * $score / 100, 1) }} 352" transform="rotate(-90 66 66)" /><text x="66" y="79" text-anchor="middle">{{ $score }}</text></svg>
                                <div>@if (filled($data['diag_titre'] ?? null))<b>{{ $data['diag_titre'] }}</b>@endif @if (filled($data['diag_detail'] ?? null))<span>{{ $data['diag_detail'] }}</span>@endif</div>
                            </div>
                            @if (count($points))
                                <div class="diag-points">@foreach ($points as $p)<div><span>{{ $p['libelle'] ?? '' }}</span><span class="v {{ $p['statut'] ?? 'ok' }}">{{ $p['valeur'] ?? '' }}</span></div>@endforeach</div>
                            @endif
                            @if (filled($data['diag_note'] ?? null))<p class="diag-note">{{ $data['diag_note'] }}</p>@endif
                        </div>
                        @break
                    @case('pastilles')
                        <div class="pph">
                            <x-media class="plain" :id="$data['media'] ?? null" sizes="(max-width: 900px) 100vw, 600px" eager />
                            @if (count($data['pastilles'] ?? []))
                                <ol class="pst">
                                    @foreach ($data['pastilles'] as $p)
                                        <li @class(['ok' => ($p['etat'] ?? 'normal') === 'ok'])>
                                            @if (filled($p['icone'] ?? null))<span class="ic"><x-icone :nom="$p['icone']" /></span>@endif
                                            <span><b>{{ $p['titre'] ?? '' }}</b>@if (filled($p['detail'] ?? null))<small>{{ $p['detail'] }}</small>@endif</span>
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>
                        @break
                    @case('moitie')
                        <x-media class="moitie" :id="$data['media'] ?? null" sizes="60vw" eager />
                        @break
                    @case('duo')
                        {{-- Deux photos : la première en haut à droite, la seconde devant en bas à gauche, une annotation manuscrite. --}}
                        <div class="duo">
                            <x-media class="plain duo-1" :id="$data['media'] ?? null" sizes="(max-width: 900px) 80vw, 460px" eager />
                            @if (\Appolo\Cms\Models\Media::cached($data['second_media'] ?? null))<x-media class="plain duo-2" :id="$data['second_media']" sizes="(max-width: 900px) 55vw, 300px" />@endif
                            @if (filled($data['annotation'] ?? null))<p class="duo-note">{{ $data['annotation'] }}</p>@endif
                        </div>
                        @break
                    @case('mosaique')
                        @php($tuiles = array_values(array_filter($data['tuiles'] ?? [], fn ($t) => filled($t['nom'] ?? null) || filled($t['media'] ?? null))))
                        <div class="mosaique" role="group" aria-label="{{ collect($tuiles)->map(fn ($t) => trim(($t['nature'] ?? '').' '.($t['nom'] ?? '')))->join(', ') }}">
                            @foreach ([0, 1] as $col)
                                <div @class(['mos-col', 'b' => $col === 1])>
                                    @foreach ($tuiles as $i => $t)
                                        @continue($i % 2 !== $col)
                                        <figure @class(['mos-tuile', 'sur-pied' => ($t['cadre'] ?? 'navigateur') === 'ecran'])>
                                            <div class="mos-cadre">
                                                @if (($t['cadre'] ?? 'navigateur') === 'ecran')
                                                    <x-ecran :id="$t['media'] ?? null" sizes="(max-width: 900px) 46vw, 300px" :eager="$i === 0" />
                                                @else
                                                    <x-navigateur :id="$t['media'] ?? null" :eager="$i === 0" />
                                                @endif
                                                @if (filled($t['nom'] ?? null))
                                                    <figcaption @class(['mos-tag', 'a' => ! empty($t['accent'])])><span class="pt" aria-hidden="true"></span>@if (filled($t['nature'] ?? null))<span class="k">{{ $t['nature'] }} · </span>@endif<b>{{ $t['nom'] }}</b></figcaption>
                                                @endif
                                            </div>
                                            @if (($t['cadre'] ?? 'navigateur') === 'ecran')<span class="pied" aria-hidden="true"></span>@endif
                                        </figure>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                        @break
                    @case('scene')
                        <x-illustration :id="$data['media'] ?? null" :mobile="$data['mobile_media'] ?? null" sizes="(max-width: 900px) 100vw, 700px" eager />
                        @break
                    @case('video')
                        <div class="screen media-video"><x-media :id="$data['video_media'] ?? null" /></div>
                        @break
                    @default
                        <figure>@if (\Appolo\Cms\Models\Media::cached($data['mobile_media'] ?? null))<x-illustration :id="$data['media'] ?? null" :mobile="$data['mobile_media']" eager />@else<x-media class="plain" :id="$data['media'] ?? null" eager />@endif@if (filled($data['legende'] ?? null))<figcaption>{{ $data['legende'] }}</figcaption>@endif</figure>
                @endswitch
            </div>
        @endif
    </div>
    @php($acces = array_filter($data['acces'] ?? [], fn ($a) => filled($a['libelle'] ?? null) && filled($a['lien'] ?? null)))
    @if (count($acces))
        <nav class="acces" aria-label="Dans cette page"><ul>@foreach ($acces as $a)<li><a href="{{ $a['lien'] }}">{{ $a['libelle'] }}</a></li>@endforeach</ul></nav>
    @endif
</div>
@if (! empty($data['fleche']))<span class="suite" id="suite"></span>@endif
