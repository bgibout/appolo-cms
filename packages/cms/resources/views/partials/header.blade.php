@php($principal = \Appolo\Cms\Models\Menu::resolved('principal'))
@php($actions = \Appolo\Cms\Models\Menu::resolved('entete-action'))
@php($current = request()->getPathInfo())
<header class="site-h" id="site-h">
    <div class="in">
        <a class="logo" href="{{ url('/') }}" aria-label="{{ \Appolo\Cms\Models\Setting::siteName() }}, accueil">@include('cms::partials.logo')</a>
        <div class="h-act">
            @if (\Appolo\Cms\Models\Produit::active() && ($nombrePanier = \Appolo\Cms\Boutique\Panier::nombre()))
                <a class="ghost h-panier" href="{{ route('boutique.panier') }}" aria-label="Panier, {{ $nombrePanier }} article{{ $nombrePanier > 1 ? 's' : '' }}">Panier <span class="pastille">{{ $nombrePanier }}</span></a>
            @endif
            @foreach ($actions as $item)
                <a @class(['btn p sm' => $item['bouton'], 'ghost' => ! $item['bouton']]) href="{{ $item['url'] }}" @if ($item['nouvel_onglet']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
            @endforeach
            <button class="burger" type="button" aria-controls="site-nav" aria-expanded="false" aria-label="Ouvrir le menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path class="b-ouvrir" d="M4 7h16M4 12h16M4 17h16"/><path class="b-fermer" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <nav aria-label="Menu principal" style="display:contents">
            <ul class="nav" id="site-nav">
                @foreach ($principal as $item)
                    @php($on = $item['url'] === $current || collect($item['enfants'])->contains('url', $current))
                    <li @class(['has-sub' => count($item['enfants']), 'on' => $on])>
                        <a href="{{ $item['url'] }}" @if ($item['url'] === $current) aria-current="page" @endif @if ($item['nouvel_onglet']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
                        @if (count($item['enfants']))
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
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && h.classList.contains('open')) b.click(); });
    })();
</script>
