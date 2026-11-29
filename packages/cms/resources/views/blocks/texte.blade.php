<div class="in">
    <div @class(['prose', 'c' => ! empty($options['titre_centre'])])>
        @if (filled($data['titre'] ?? null))<h2 style="margin-top:0">{{ $data['titre'] }}</h2>@endif
        {!! str($data['contenu'] ?? '')->sanitizeHtml() !!}
    </div>
</div>
