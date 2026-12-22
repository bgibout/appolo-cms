@php($style = $data['style'] ?? 'bandeau')
<div class="in">
    @if ($style === 'boutons')
        <div class="cta-seul"><x-boutons :boutons="$data['boutons'] ?? []" /></div>
    @elseif ($style === 'ligne')
        <div class="cta-ligne">
            <div>
                <h2>{{ \Appolo\Cms\Support\Texte::emphase($data['titre'] ?? '') }}</h2>
                @if (filled($data['texte'] ?? null))<p>{{ $data['texte'] }}</p>@endif
            </div>
            <x-boutons :boutons="$data['boutons'] ?? []" />
        </div>
    @else
        <div @class(['cta-band' => $style === 'bandeau', 'cta-sobre' => $style === 'sobre'])>
            <h2>{{ \Appolo\Cms\Support\Texte::emphase($data['titre'] ?? '') }}</h2>
            @if (filled($data['texte'] ?? null))<p class="lede">{{ $data['texte'] }}</p>@endif
            <x-boutons :boutons="$data['boutons'] ?? []" />
        </div>
    @endif
</div>
