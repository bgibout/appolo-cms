@php($encadre = ($data['style'] ?? 'normal') === 'encadre')
<div class="in">
    <div @class(['prose', 'c' => ! empty($options['titre_centre']) || $encadre, 'encadre' => $encadre, 'ton-'.($data['ton'] ?? 'info') => $encadre])>
        @if (filled($data['titre'] ?? null))<h2 class="titre-bloc" style="margin-top:0">{{ \Appolo\Cms\Support\Texte::emphase($data['titre']) }}</h2>@endif
        {!! str($data['contenu'] ?? '')->sanitizeHtml() !!}
    </div>
</div>
