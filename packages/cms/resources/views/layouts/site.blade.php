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
</body>
</html>
