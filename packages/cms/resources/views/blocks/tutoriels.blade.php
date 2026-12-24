{{-- Sommaire de tutoriels : une ligne par tuto, à filets ; aperçu à droite sur ordinateur, choix par métier si des parcours sont réglés. --}}
@php($groupes = \Appolo\Cms\Blocks\Tutoriels::groupes($data))
@php($parcours = \Appolo\Cms\Blocks\Tutoriels::parcours($data, $groupes))
@php($premier = $groupes[0]['tutos'][0] ?? null)
@php($toutes = filled($data['lien'] ?? null) ? ['lien' => $data['lien'], 'libelle' => ($data['lien_libelle'] ?? null) ?: 'Tout regarder sur YouTube'] : null)
<div class="in">
    @include('cms::blocks.partials.ariane')
    <x-tete :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
    @if ($premier)
        @if ($parcours)
            <div class="tu-choix" hidden>
                <ul class="cats" aria-label="Choisir selon votre métier">@foreach ($parcours as $p)<li><button type="button" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" data-info="{{ \Appolo\Cms\Support\Texte::insecables($p['info']) }}" data-pages="{{ implode(' ', $p['pages']) }}">{{ $p['titre'] }}</button></li>@endforeach</ul>
                <p aria-live="polite">{{ \Appolo\Cms\Support\Texte::insecables($parcours[0]['info']) }}</p>
            </div>
        @endif
        <div class="tu-liste">
            <div>
                @foreach ($groupes as $g)
                    <section class="tu-groupe">
                        @if ($g['titre'] !== '')<h2>{{ $g['titre'] }}</h2>@endif
                        <ol>
                            @foreach ($g['tutos'] as $t)
                                <li data-page="{{ $t['page']->id }}">
                                    <a href="{{ $t['page']->path }}">
                                        <span class="n">{{ $t['n'] }}</span>
                                        <x-media :id="$t['data']['media'] ?? null" sizes="(max-width: 860px) 120px, 480px" alt="" />
                                        <span class="x"><b>{{ $t['page']->title }}</b><span>{{ \Appolo\Cms\Support\Texte::insecables($t['page']->seo('resume') ?: ($t['data']['intro'] ?? '')) }}</span></span>
                                        <span class="m">{{ \Appolo\Cms\Blocks\Tutoriel::duree($t['data']['duree'] ?? null) }}@if (filled($t['data']['formule'] ?? null))<small>{{ $t['data']['formule'] }}</small>@endif</span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endforeach
            </div>
            <aside>
                <div class="tu-colle">
                    <div class="tu-apercu" aria-hidden="true"><x-media :id="$premier['data']['media'] ?? null" sizes="480px" :eager="true" alt="" /><p>{{ $premier['page']->title }}</p></div>
                    @if ($toutes)<a href="{{ $toutes['lien'] }}" target="_blank" rel="noopener">{{ $toutes['libelle'] }}</a>@endif
                </div>
            </aside>
        </div>
        @once
            <script>
                // Aperçu du tuto survolé, ou de celui qui défile à sa hauteur ; choix par métier.
                document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('.bloc-tutoriels').forEach((bloc) => {
                    const image = bloc.querySelector('.tu-apercu img');
                    const titre = bloc.querySelector('.tu-apercu p');
                    const lignes = [...bloc.querySelectorAll('.tu-groupe a')];
                    const montrer = (a) => {
                        const vignette = a?.querySelector('img');
                        if (!vignette || !image || a.classList.contains('vu')) return;
                        lignes.forEach((x) => x.classList.toggle('vu', x === a));
                        image.srcset = vignette.srcset;
                        image.src = vignette.src;
                        titre.textContent = a.querySelector('b').textContent;
                    };
                    lignes.forEach((a) => ['pointerenter', 'focus'].forEach((e) => a.addEventListener(e, () => montrer(a))));
                    montrer(lignes[0]);
                    let attente = 0;
                    addEventListener('scroll', () => {
                        attente ||= requestAnimationFrame(() => {
                            attente = 0;
                            const c = image?.getBoundingClientRect();
                            if (!c?.width) return;
                            const loin = (a) => Math.abs(a.getBoundingClientRect().top + 40 - c.top - c.height / 2);
                            montrer(lignes.filter((a) => a.offsetParent).sort((a, b) => loin(a) - loin(b))[0]);
                        });
                    }, { passive: true });
                    const choix = bloc.querySelector('.tu-choix');
                    if (!choix) return;
                    choix.hidden = false;
                    const boutons = [...choix.querySelectorAll('button')];
                    boutons.forEach((b) => b.addEventListener('click', () => {
                        const pages = b.dataset.pages.split(' ');
                        boutons.forEach((x) => x.setAttribute('aria-pressed', x === b));
                        bloc.querySelectorAll('.tu-groupe li').forEach((l) => { l.hidden = !pages.includes(l.dataset.page); });
                        bloc.querySelectorAll('.tu-groupe').forEach((g) => { g.hidden = !g.querySelector('li:not([hidden])'); });
                        choix.querySelector('p').textContent = b.dataset.info;
                        montrer(bloc.querySelector('.tu-groupe:not([hidden]) li:not([hidden]) a'));
                    }));
                }));
            </script>
        @endonce
    @endif
</div>
