{{-- Document d'aperçu d'un bloc seul (iframe de l'éditeur) : feuille et thème du site, sans en-tête ni pied de page. --}}
<!doctype html>
<html lang="fr"@if ($allure = \Appolo\Cms\Support\Theme::classe()) class="{{ $allure }}"@endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="{{ \Appolo\Cms\Support\Assets::url('css/site.css') }}">
    <style>{!! \Appolo\Cms\Support\Theme::css() !!} body { margin: 0; } a { pointer-events: none; }</style>
</head>
<body class="cms-apercu">
    @php($html = trim(view('cms::partials.blocs', ['blocks' => $blocks, 'page' => $page])->render()))
    @if ($html === '')
        <p style="margin:0;padding:28px;font:15px system-ui;color:#6b7280">Ce bloc n'affiche rien pour l'instant (média, page ou accord à choisir).</p>
    @else
        {!! $html !!}
    @endif
</body>
</html>
