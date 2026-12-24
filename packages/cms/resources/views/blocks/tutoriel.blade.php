{{-- Tutoriel : vidéo YouTube et chapitres, étapes écrites, cas particuliers, tutos voisins. Sans JavaScript, les passages sont des liens vers YouTube. --}}
@php($T = \Appolo\Cms\Blocks\Tutoriel::class)
@php($id = $T::youtube($data['youtube'] ?? null))
@php($chapitres = $T::chapitres($data))
@php($place = \Appolo\Cms\Blocks\Tutoriels::place($page))
@php($faits = array_filter([$place ? 'Tuto '.$place['n'].' sur '.$place['total'] : null, $T::duree($data['duree'] ?? null), $data['public'] ?? null, $data['formule'] ?? null]))
@php($etapes = array_filter($data['etapes'] ?? [], fn ($e) => filled($e['titre'] ?? null)))
@php($cas = array_filter($data['cas'] ?? [], fn ($c) => filled($c['titre'] ?? null)))
<div class="in">
    @include('cms::blocks.partials.ariane')
    <x-tete :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
    @if ($faits)<p class="tu-faits">@foreach ($faits as $fait)<span>{{ $fait }}</span>@endforeach</p>@endif
    @if ($id || $chapitres)
        <div @class(['tu-lecteur', 'seul' => ! $chapitres])>
            <div class="tu-ecran" data-video="{{ $id }}" data-titre="{{ \Appolo\Cms\Support\Texte::sansEmphase($data['titre'] ?? '') }}">
                @if ($id)
                    <a href="{{ $T::lien($id) }}" data-t="0" target="_blank" rel="noopener">
                        <x-media :id="$data['media'] ?? null" sizes="(max-width: 1000px) 100vw, 900px" :eager="true" alt="" />
                        <span class="tu-jouer"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4.5v15l13-7.5z"/></svg>Regarder la vidéo</span>
                    </a>
                @else
                    <x-media :id="$data['media'] ?? null" sizes="(max-width: 1000px) 100vw, 900px" :eager="true" />
                @endif
            </div>
            @if ($chapitres)
                <div class="tu-chap">
                    <h2>Chapitres</h2>
                    <ol tabindex="0" aria-label="Chapitres de la vidéo">
                        @foreach ($chapitres as $c)
                            <li>@if ($id)<a href="{{ $T::lien($id, $c['secondes']) }}" data-t="{{ $c['secondes'] }}" target="_blank" rel="noopener"><span>{{ $c['temps'] }}</span>{{ $c['nom'] }}</a>@else<p><span>{{ $c['temps'] }}</span>{{ $c['nom'] }}</p>@endif</li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </div>
        @if ($id)<p class="tu-note">La vidéo vient de YouTube : rien n'est chargé tant que vous ne la lancez pas.</p>@endif
    @endif
    @if (filled($data['avant'] ?? null))
        <div class="tu-avant"><h2>Avant de commencer</h2><p>{{ $T::enrichi($data['avant']) }}</p></div>
    @endif
    @if ($etapes)
        <h2 class="tu-gros">{{ ($data['etapes_titre'] ?? null) ?: 'Étape par étape' }}</h2>
        <ol class="tu-etapes">
            @foreach ($etapes as $e)
                @php($capture = \Appolo\Cms\Models\Media::cached($e['media'] ?? null))
                <li @class(['sans' => ! $capture])>
                    <div>
                        <h3>{{ $e['titre'] }}</h3>
                        <ul>@foreach ($T::points($e['texte'] ?? null) as $point)<li>{{ $T::enrichi($point) }}</li>@endforeach</ul>
                        @if ($id && ($s = $T::secondes($e['temps'] ?? null)) !== null)<a class="tu-voir" href="{{ $T::lien($id, $s) }}" data-t="{{ $s }}" target="_blank" rel="noopener">Voir ce passage, à {{ $e['temps'] }}</a>@endif
                    </div>
                    @if ($capture)<x-media :id="$capture->id" sizes="(max-width: 700px) 100vw, 640px" />@endif
                </li>
            @endforeach
        </ol>
    @endif
    @if ($cas)
        <h2 class="tu-gros">{{ ($data['cas_titre'] ?? null) ?: 'Et si…' }}</h2>
        <div class="tu-cas">
            @foreach ($cas as $c)
                <div>
                    <h3>{{ $c['titre'] }}</h3>
                    <p>{{ $T::enrichi($c['texte'] ?? null) }}</p>
                    @if ($id && ($s = $T::secondes($c['temps'] ?? null)) !== null)<a class="tu-voir" href="{{ $T::lien($id, $s) }}" data-t="{{ $s }}" target="_blank" rel="noopener">Voir ce passage, à {{ $c['temps'] }}</a>@endif
                </div>
            @endforeach
        </div>
    @endif
    @if ($place && ($place['precedent'] || $place['suivant']))
        <nav class="tu-voisins" aria-label="Autres tutos">
            @foreach (['precedent' => 'Tuto précédent', 'suivant' => 'Tuto suivant'] as $sens => $libelle)
                @if ($v = $place[$sens])
                    <a class="{{ $sens }}" href="{{ $v['page']->path }}"><x-media :id="$v['data']['media'] ?? null" sizes="220px" alt="" /><span><small>{{ $libelle }}</small><b>{{ $v['page']->title }}</b></span></a>
                @endif
            @endforeach
        </nav>
    @endif
    @if ($liens = array_values(array_filter($data['liens'] ?? [], fn ($l) => filled($l['libelle'] ?? null) && filled($l['lien'] ?? null))))
        <p class="tu-lier">À lire aussi : @foreach ($liens as $l)<a href="{{ $l['lien'] }}">{{ $l['libelle'] }}</a>{{ $loop->last ? '.' : ', ' }}@endforeach</p>
    @endif
</div>
@if ($video = $T::donnees($data, $page))
    <script type="application/ld+json">{!! json_encode($video, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endif
@if ($id)
    @once
        <script>
            // Lecteur : la vidéo YouTube remplace l'affiche au premier clic, puis chapitres et passages y sautent sans recharger.
            document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('.bloc-tutoriel').forEach((bloc) => {
                const ecran = bloc.querySelector('.tu-ecran[data-video]');
                if (!ecran?.dataset.video) return;
                const origine = 'https://www.youtube-nocookie.com';
                const chapitres = [...bloc.querySelectorAll('.tu-chap a')];
                let lecteur = null;
                let pret = false;
                let attente = null;
                const dire = (message) => lecteur.contentWindow.postMessage(JSON.stringify(message), origine);
                const ordre = (func, args = []) => dire({ event: 'command', func, args });
                const situer = (t) => {
                    const actif = chapitres.filter((a) => +a.dataset.t <= t + .3).pop();
                    if (!actif || actif.hasAttribute('aria-current')) return;
                    chapitres.forEach((a) => a.removeAttribute('aria-current'));
                    actif.setAttribute('aria-current', 'true');
                    const liste = actif.closest('ol');
                    liste.scrollTop = actif.parentNode.offsetTop - liste.offsetTop - liste.clientHeight / 2 + 22;
                };
                const lire = (t) => {
                    if (lecteur && pret) {
                        ordre('seekTo', [t, true]);
                        ordre('playVideo');
                    } else if (lecteur) {
                        attente = t;
                    } else {
                        lecteur = document.createElement('iframe');
                        lecteur.src = origine + '/embed/' + ecran.dataset.video + '?' + new URLSearchParams({ autoplay: 1, rel: 0, playsinline: 1, enablejsapi: 1, hl: 'fr', start: t, origin: location.origin });
                        lecteur.title = 'Vidéo : ' + ecran.dataset.titre;
                        lecteur.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
                        lecteur.allowFullscreen = true;
                        lecteur.referrerPolicy = 'strict-origin-when-cross-origin'; // YouTube refuse la lecture sans l'adresse du site
                        lecteur.addEventListener('load', () => dire({ event: 'listening' }));
                        ecran.replaceChildren(lecteur);
                    }
                    situer(t);
                };
                addEventListener('message', (e) => {
                    if (!lecteur || e.source !== lecteur.contentWindow || e.origin !== origine) return;
                    let message;
                    try { message = JSON.parse(e.data); } catch { return; }
                    if (!pret) {
                        pret = true;
                        if (attente !== null) lire(attente);
                    }
                    if (typeof message.info?.currentTime === 'number' && message.info.currentTime > 0) situer(message.info.currentTime);
                });
                bloc.addEventListener('click', (e) => {
                    const lien = e.target.closest('a[data-t]');
                    if (!lien || e.ctrlKey || e.metaKey || e.shiftKey) return;
                    e.preventDefault();
                    lire(+lien.dataset.t);
                    if (!lien.closest('.tu-lecteur')) ecran.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
                    if (!lien.closest('.tu-chap')) lecteur.focus({ preventScroll: true });
                });
            }));
        </script>
    @endonce
@endif
