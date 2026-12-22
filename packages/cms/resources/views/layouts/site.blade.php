<!doctype html>
@php($theme = \Appolo\Cms\Support\Theme::current())
<html lang="fr"@if ($allure = \Appolo\Cms\Support\Theme::classe($theme)) class="{{ $allure }}"@endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }}</title>
    @if (filled($description ?? null))<meta name="description" content="{{ $description }}">@endif
    @if (! empty($noindex))<meta name="robots" content="noindex">@endif
    @if (! empty($rafraichir))<meta http-equiv="refresh" content="{{ (int) $rafraichir }}">@endif
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:site_name" content="{{ \Appolo\Cms\Models\Setting::siteName() }}">
    <meta property="og:locale" content="fr_FR">
    <meta name="twitter:card" content="summary_large_image">
    <meta property="og:title" content="{{ $title }}">
    @if (filled($description ?? null))<meta property="og:description" content="{{ $description }}">@endif
    <meta property="og:url" content="{{ $canonical }}">
    @if ($ogImage = \Appolo\Cms\Models\Media::cached($shareImage ?? null))<meta property="og:image" content="{{ $ogImage->url(1600) }}">@endif
    @if ($icone = \Appolo\Cms\Models\Media::cached(\Appolo\Cms\Models\Setting::get('icone_media')))
    <link rel="icon" href="{{ $icone->url() }}" @if ($icone->type === 'svg') type="image/svg+xml" @endif>
    <link rel="apple-touch-icon" href="{{ $icone->url() }}">
    @endif
    @if ($police = \Appolo\Cms\Support\Theme::preloadFont($theme))
        <link rel="preload" href="{{ $police }}" as="font" type="font/woff2" crossorigin>
    @endif
    <link rel="stylesheet" href="{{ \Appolo\Cms\Support\Assets::url('css/site.css') }}">
    <style id="cms-theme">{!! \Appolo\Cms\Support\Theme::css($theme) !!}</style>
    @if (\Appolo\Cms\Models\Setting::get('animations'))
    <script>
        // Animations : classe posée avant l'affichage ; retirée si le script n'arrive pas, pour ne jamais laisser un titre masqué.
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('anime');
            setTimeout(() => { const c = document.documentElement.classList; if (!c.contains('pret')) c.remove('anime'); }, 2500);
        }
    </script>
    <script src="{{ \Appolo\Cms\Support\Assets::url('js/animations.js') }}" defer></script>
    @endif
    @foreach ($jsonLd ?? [] as $node)
    <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org'] + $node, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endforeach
    @if (app()->isProduction() && filled($audience = \Appolo\Cms\Models\Setting::get('mesure_audience'))){!! $audience !!}@endif
</head>
<body>
<a class="skip" href="#contenu">Aller au contenu</a>
@if (! empty($preview))<div class="apercu">Aperçu : cette version n'est pas forcément en ligne.</div>@endif
@include('cms::partials.header')
<main id="contenu">
    @yield('content')
</main>
@include('cms::partials.footer')
@if (empty($preview) && filled(strip_tags((string) ($avertissement = \Appolo\Cms\Models\Setting::get('avertissement_texte')))))
{{-- Avertissement à l'arrivée (Configuration › Identité) : une fois par visite, gardé dans la session du navigateur, sans cookie. --}}
<dialog class="avertissement" id="avertissement" aria-label="Avertissement">
    <div class="prose">{!! str($avertissement)->sanitizeHtml() !!}</div>
    <form method="dialog"><button class="btn p" autofocus>{{ \Appolo\Cms\Models\Setting::get('avertissement_bouton') ?: 'J\'ai compris' }}</button></form>
</dialog>
<script>
    (() => {
        const d = document.getElementById('avertissement'), cle = 'cms-avertissement';
        let vu = false;
        try { vu = sessionStorage.getItem(cle) === '1'; } catch (_) {}
        if (vu || typeof d.showModal !== 'function') return;
        d.addEventListener('close', () => { try { sessionStorage.setItem(cle, '1'); } catch (_) {} });
        setTimeout(() => d.showModal(), 500);
    })();
</script>
@endif
@if (empty($preview) && \Appolo\Cms\Models\Produit::active())
{{-- Tiroir du panier : un ajout fait depuis une fiche s'y affiche sans quitter la page. Sans JavaScript, le formulaire mène au panier comme avant. --}}
<dialog class="tiroir" id="tiroir-panier" aria-labelledby="tiroir-titre"><div class="tiroir-panneau" data-tiroir-contenu></div></dialog>
<script>
    (() => {
        const d = document.getElementById('tiroir-panier'), c = d.querySelector('[data-tiroir-contenu]');
        if (typeof d.showModal !== 'function' || !window.fetch) return;
        const majEntete = (n) => {
            const lien = document.querySelector('[data-panier-lien]'), p = document.querySelector('[data-panier-nombre]');
            if (!lien || !p) return;
            p.textContent = n; p.hidden = !n;
            lien.setAttribute('aria-label', 'Panier, ' + n + ' article' + (n > 1 ? 's' : ''));
            lien.removeAttribute('data-pop'); void lien.offsetWidth; lien.setAttribute('data-pop', '');
        };
        document.addEventListener('submit', async (e) => {
            const f = e.target;
            if (!f.matches('form.fiche-achat, form[data-tiroir-ajout]')) return;
            e.preventDefault();
            const b = f.querySelector('[type=submit]') || document.querySelector('[form="' + f.id + '"]');
            if (b) b.disabled = true;
            try {
                const r = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (!r.ok) { f.submit(); return; }
                const j = await r.json();
                c.innerHTML = j.html;
                majEntete(j.nombre);
                if (!d.open) d.showModal();
                const ok = c.querySelector('.btn.p'); if (ok) ok.focus();
            } catch (_) { f.submit(); } finally { if (b) b.disabled = false; }
        });
        d.addEventListener('click', (e) => { if (e.target === d || e.target.closest('[data-tiroir-fermer]')) d.close(); });
    })();
</script>
@endif
<script>
    // Bouton qui a mené au formulaire (« Demander une démo · /tarifs ») : transmis avec la demande, rien d'autre n'est suivi.
    (() => {
        const cle = 'cms-bouton';
        document.addEventListener('click', (e) => {
            const a = e.target.closest('a.btn');
            if (a) { try { sessionStorage.setItem(cle, a.textContent.trim().slice(0, 80) + ' · ' + location.pathname); } catch (_) {} }
        });
        document.querySelectorAll('[data-bouton]').forEach((input) => {
            if (!input.value) { try { input.value = sessionStorage.getItem(cle) || ''; } catch (_) {} }
        });
    })();
</script>
@if (\Appolo\Cms\Support\Theme::classe($theme ?? null) === 'allure-dessinee')
<script>
    // Allure dessinée : petits effets de parallaxe au défilement (pastilles du hero, visuels incrustés, borne, cartes photo,
    // colonnes décalées). Propriété « translate » seule, qui s'ajoute aux transformations du CSS. Rien sur petit écran
    // ni quand l'appareil demande moins d'animations.
    (() => {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const regles = [
            // Amplitude en pixels : positive = premier plan, qui monte plus vite que la page ; négative = arrière-plan, plus lent.
            ['.hero .pph > img', -20], ['.pst li:nth-child(1)', 30], ['.pst li:nth-child(2)', 50], ['.pst li:nth-child(3)', 70], ['.pst li:nth-child(4)', 90],
            ['.incruste > img.plain', -16], ['.incruste > img.mini', 60], ['.autour .centre img', 36], ['.carte-photo > img', -26],
            ['.decalees .col:nth-child(3n+1)', 36], ['.decalees .col:nth-child(3n)', -24],
        ];
        const cibles = regles.flatMap(([sel, amp]) => [...document.querySelectorAll(sel)].map((el) => [el, amp]));
        if (!cibles.length) return;
        let attente = false;
        const placer = () => {
            attente = false;
            const actif = innerWidth >= 700, h = innerHeight;
            for (const [el, amp] of cibles) {
                if (!actif) { el.style.translate = ''; continue; }
                // Position du parent (non déplacé) : de 1 (sous l'écran) à -1 (au-dessus), 0 au centre.
                const r = el.parentElement.getBoundingClientRect();
                if (r.bottom < -100 || r.top > h + 100) continue;
                const p = Math.max(-1, Math.min(1, (r.top + r.height / 2 - h / 2) / (h / 2 + r.height / 2)));
                el.style.translate = '0 ' + (p * amp).toFixed(1) + 'px';
            }
        };
        const demander = () => { if (!attente) { attente = true; requestAnimationFrame(placer); } };
        addEventListener('scroll', demander, { passive: true });
        addEventListener('resize', demander);
        placer();
    })();
</script>
@endif
@if (\Appolo\Cms\Models\Setting::get('captures_agrandir'))
<script>
    // Captures agrandies au clic ou au clavier (Configuration › Apparence) : taille réelle, défilables sur mobile.
    (() => {
        const captures = [...document.querySelectorAll('main img.shot')].filter((i) => !i.closest('a'));
        if (!captures.length || !window.HTMLDialogElement) return;
        const d = document.createElement('dialog');
        d.className = 'agrandi';
        d.setAttribute('aria-label', 'Capture agrandie');
        d.innerHTML = '<button type="button" class="btn s">Fermer</button><div><img alt=""></div>';
        document.body.append(d);
        const img = d.querySelector('img');
        d.addEventListener('click', (e) => { if (e.target !== img) d.close(); });
        for (const c of captures) {
            c.tabIndex = 0;
            c.setAttribute('role', 'button');
            c.setAttribute('aria-label', 'Agrandir : ' + c.alt);
            c.classList.add('agrandissable');
            const ouvrir = () => { img.src = c.src; img.alt = c.alt; d.showModal(); };
            c.addEventListener('click', ouvrir);
            c.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); ouvrir(); } });
        }
    })();
</script>
@endif
</body>
</html>
