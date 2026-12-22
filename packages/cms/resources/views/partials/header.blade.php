@php($principal = \Appolo\Cms\Models\Menu::resolved('principal'))
@php($actions = \Appolo\Cms\Models\Menu::resolved('entete-action'))
@php($current = request()->getPathInfo())
@php($enteteSombre = (bool) \Appolo\Cms\Models\Setting::get('entete_sombre'))
<header @class(['site-h', 'sombre' => $enteteSombre]) id="site-h">
    <div class="in">
        <a class="logo" href="{{ url('/') }}" aria-label="{{ \Appolo\Cms\Models\Setting::siteName() }}, accueil">@include('cms::partials.logo', ['negatif' => $enteteSombre])</a>
        <div class="h-act">
            @if (\Appolo\Cms\Models\Produit::active())
                {{-- Panier toujours là quand la boutique est ouverte (aussi sur mobile) ; le tiroir le met à jour après un ajout. --}}
                @php($nombrePanier = \Appolo\Cms\Boutique\Panier::nombre())
                <a class="h-panier" href="{{ route('boutique.panier') }}" data-panier-lien aria-label="Panier, {{ $nombrePanier }} article{{ $nombrePanier > 1 ? 's' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8h14l-1.4 11.2a2 2 0 0 1-2 1.8H8.4a2 2 0 0 1-2-1.8z"/><path d="M9 8V7a3 3 0 0 1 6 0v1"/></svg>
                    <span class="h-panier-txt">Panier</span>
                    <span class="pastille" data-panier-nombre{{ $nombrePanier ? "" : " hidden" }}>{{ $nombrePanier }}</span>
                </a>
            @endif
            @foreach ($actions as $item)
                <a @class(['btn p sm' => $item['bouton'], 'ghost' => ! $item['bouton']]) href="{{ $item['url'] }}" @if ($item['nouvel_onglet']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
            @endforeach
            <button class="burger" type="button" aria-controls="site-nav" aria-expanded="false" aria-label="Ouvrir le menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path class="b-ouvrir" d="M4 7h16M4 12h16M4 17h16"/><path class="b-fermer" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <nav aria-label="Menu principal" style="display:contents">
            <ul @class(['nav', 'avec-grand' => collect($principal)->contains('grand', true)]) id="site-nav">
                @foreach ($principal as $item)
                    {{-- Une page présente aussi au premier niveau n'allume que sa propre entrée. --}}
                    @php($on = $item['url'] === $current || (collect($item['enfants'])->contains('url', $current) && ! collect($principal)->contains('url', $current)))
                    <li @class(['has-sub' => count($item['enfants']) && ! $item['grand'], 'grand' => $item['grand'], 'on' => $on])>
                        <a href="{{ $item['url'] }}" @if ($item['url'] === $current) aria-current="page" @endif @if ($item['nouvel_onglet']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
                        @if ($item['grand'])
                            @include('cms::partials.grand-menu', ['item' => $item, 'cle' => $loop->index, 'current' => $current])
                        @elseif (count($item['enfants']))
                            <ul class="sub">
                                @foreach ($item['enfants'] as $sub)
                                    <li><a href="{{ $sub['url'] }}" @if ($sub['url'] === $current) aria-current="page" @endif @if ($sub['nouvel_onglet']) target="_blank" rel="noopener" @endif>
                                        @if ($sub['icone'])<span class="ic"><x-icone :nom="$sub['icone']" /></span>@endif
                                        <span>{{ $sub['label'] }}</span>
                                        @if (filled($sub['description']))<small>{{ $sub['description'] }}</small>@endif
                                    </a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
                @foreach ($actions as $item)
                    @unless ($item['bouton'])<li class="mobile-only"><a href="{{ $item['url'] }}" @if ($item['nouvel_onglet']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a></li>@endunless
                @endforeach
            </ul>
        </nav>
    </div>
</header>
<script>
    (() => {
        const h = document.getElementById('site-h'), b = h.querySelector('.burger');
        b.addEventListener('click', () => {
            const open = h.classList.toggle('open');
            b.setAttribute('aria-expanded', String(open));
            b.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && h.classList.contains('open') && ! h.querySelector('.grand.ouvert')) b.click(); });

        // Grand menu : souris (survol avec un court délai), clavier et doigt (bouton), un seul ouvert à la fois.
        const grands = [...h.querySelectorAll('.nav > .grand')], large = matchMedia('(min-width: 961px)');
        if (! grands.length) return;
        let delai, survole = 0;
        const regler = (li, ouvert) => {
            if (ouvert) grands.forEach((g) => g !== li && regler(g, false));
            li.classList.toggle('ouvert', ouvert);
            li.querySelector('.gm-plus').setAttribute('aria-expanded', String(ouvert));
            // Les images ne se chargent qu'à la première ouverture, et jamais au téléphone.
            if (ouvert && large.matches) li.querySelectorAll('img[loading=lazy]').forEach((i) => { i.loading = 'eager'; });
        };
        const plusTard = (f, ms) => { clearTimeout(delai); delai = setTimeout(f, ms); };
        grands.forEach((li) => {
            const lien = li.querySelector(':scope > a'), plus = li.querySelector('.gm-plus'), lignes = [...li.querySelectorAll('.gm-liste > li')];
            const activer = (l) => lignes.forEach((x) => x.classList.toggle('act', x === l));
            li.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse' && large.matches) plusTard(() => { if (! li.classList.contains('ouvert')) survole = Date.now(); regler(li, true); }, h.querySelector('.grand.ouvert') ? 60 : 120); });
            li.addEventListener('pointerleave', (e) => { if (e.pointerType === 'mouse' && large.matches) plusTard(() => regler(li, false), 220); });
            // Un clic juste après l'ouverture au survol ne doit pas refermer.
            plus.addEventListener('click', () => { clearTimeout(delai); if (Date.now() - survole < 600) return; regler(li, ! li.classList.contains('ouvert')); });
            // Au téléphone, toute la ligne déplie la rubrique ; sa page complète est le dernier lien.
            lien.addEventListener('click', (e) => { if (! large.matches) { e.preventDefault(); plus.click(); } });
            li.addEventListener('focusout', (e) => { if (large.matches && e.relatedTarget && ! li.contains(e.relatedTarget)) regler(li, false); });
            li.addEventListener('keydown', (e) => { if (e.key === 'Escape' && li.classList.contains('ouvert')) { e.stopPropagation(); regler(li, false); plus.focus(); } });
            let vise;
            lignes.forEach((l) => {
                l.addEventListener('pointerenter', () => { clearTimeout(vise); vise = setTimeout(() => activer(l), 70); });
                l.addEventListener('pointerleave', () => clearTimeout(vise));
                l.addEventListener('focusin', () => activer(l));
            });
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') grands.forEach((g) => regler(g, false)); });
        document.addEventListener('pointerdown', (e) => { if (large.matches && ! h.contains(e.target)) grands.forEach((g) => regler(g, false)); });
        large.addEventListener('change', () => grands.forEach((g) => regler(g, false)));
    })();
</script>
