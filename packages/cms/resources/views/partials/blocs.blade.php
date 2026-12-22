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
        <section @class([
            'sec',
            'bloc-'.str_replace('_', '-', $block['type']),
            ['clair' => '', 'teinte' => 't', 'sombre' => 'd', 'bleu' => 'b', 'accent' => 'ac'][$options['fond'] ?? 'clair'] ?? '',
            'esp-'.($options['espacement'] ?? 'normal'),
            $class::sectionClass($data),
        ]) @if (filled($options['ancre'] ?? null)) id="{{ $options['ancre'] }}" @endif @isset($block['_i']) data-cms-bloc="{{ $block['_i'] }}" @endisset>
            {!! $html !!}
        </section>
    @endforeach
