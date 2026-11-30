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
</body>
</html>
