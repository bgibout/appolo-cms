{{-- Rendu d'une suite de blocs (pages et guides). Un seul H1 par page : celui du Hero ; sans Hero, le premier titre
     en tient lieu, sauf si la page a déjà son H1 ($avecH1, cas des guides). --}}
    @php($sansH1 = empty($avecH1) && ! collect($blocks)->contains('type', 'hero'))
    @foreach ($blocks as $block)
        @php($class = \Appolo\Cms\Blocks\Catalogue::find($block['type'] ?? ''))
        @continue(! $class)
        @php($data = $block['data'] ?? [])
        @php($options = $data['options'] ?? [])
        @php($html = trim(view($class::view(), ['data' => $data, 'options' => $options, 'page' => $page ?? null])->render()))
        {{-- Un bloc vide (logos sans accord, guides pas encore en ligne…) n'ouvre pas de section. --}}
        @continue($html === '')
        @if ($sansH1 && str_contains($html, '<h2'))
            @php($html = preg_replace('~<h2([^>]*)>(.*?)</h2>~s', '<h1$1>$2</h1>', $html, 1))
            @php($sansH1 = false)
        @endif
        {{-- Photo de fond (option commune) : décorative, sous un voile à la couleur du fond du bloc. --}}
        @php($fondPhoto = (bool) \Appolo\Cms\Models\Media::cached($options['fond_media'] ?? null))
        <section @class([
            'sec',
            'bloc-'.str_replace('_', '-', $block['type']),
            ['clair' => '', 'teinte' => 't', 'sombre' => 'd', 'bleu' => 'b', 'accent' => 'ac'][$options['fond'] ?? 'clair'] ?? '',
            'esp-'.($options['espacement'] ?? 'normal'),
            $class::sectionClass($data),
            'fond-photo' => $fondPhoto,
            'sans-anim' => ! empty($options['sans_animation']),
        ]) @if (filled($options['ancre'] ?? null)) id="{{ $options['ancre'] }}" @endif @isset($block['_i']) data-cms-bloc="{{ $block['_i'] }}" @endisset>
            @if ($fondPhoto)
                <div class="fp" aria-hidden="true" style="--voile: {{ max(0, min(100, (int) ($options['voile'] ?? 80))) }}%"><x-media :id="$options['fond_media']" sizes="100vw" alt="" /></div>
            @endif
            {!! $html !!}
        </section>
    @endforeach
