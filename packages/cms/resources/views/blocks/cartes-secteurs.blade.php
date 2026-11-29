{{-- Liens vers des pages : cartes avec visuel (style d'origine), cartes avec résumé ou pastilles. --}}
@php($items = \Appolo\Cms\Blocks\CartesSecteurs::items($data))
@php($style = $data['style'] ?? 'visuels')
@if (count($items))
    <div class="in">
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
        @switch($style)
            @case('pastilles')
                <div class="pastilles">@foreach ($items as $l)<a href="{{ $l['url'] }}">{{ $l['label'] }}</a>@endforeach</div>
                @break
            @case('resumes')
                <div class="hub">@foreach ($items as $l)<a href="{{ $l['url'] }}"><b>{{ $l['label'] }}</b>@if (filled($l['resume']))<span>{{ $l['resume'] }}</span>@endif</a>@endforeach</div>
                @break
            @default
                <div class="sectors">
                    @foreach ($items as $l)
                        @php($img = $l['page'] ? \Appolo\Cms\Models\Media::cached($l['page']->seo('image_media')) : null)
                        <a class="sector" href="{{ $l['url'] }}">
                            <x-ecran :id="$img?->id" :format="! $img || $img->height <= $img->width ? 'paysage' : ($img->height > 1.6 * $img->width ? 'telephone' : 'portrait')" sizes="(max-width: 560px) 100vw, (max-width: 1000px) 50vw, 280px" />
                            <h3>{{ $l['label'] }}</h3>
                            @if (filled($l['resume']))<p>{{ $l['resume'] }}</p>@endif
                            <span class="go">{{ $data['lien_libelle'] ?? 'Voir la page' }} →</span>
                        </a>
                    @endforeach
                </div>
        @endswitch
        @if (\Appolo\Cms\Models\Media::cached($data['media'] ?? null))
            <figure class="sous-visuel"><x-media class="shot" :id="$data['media']" sizes="(max-width: 1200px) 100vw, 1170px" />@if (filled($data['legende'] ?? null))<figcaption>{{ $data['legende'] }}</figcaption>@endif</figure>
        @endif
    </div>
@endif
