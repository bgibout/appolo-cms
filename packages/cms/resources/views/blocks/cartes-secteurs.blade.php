{{-- Liens vers des pages : cartes avec visuel (style d'origine), cartes avec résumé, liste sobre, pastilles ou grandes cartes illustrées. --}}
@php($style = $data['style'] ?? 'visuels')
@php($items = $style === 'illustrees' ? \Appolo\Cms\Blocks\CartesSecteurs::illustrees($data) : \Appolo\Cms\Blocks\CartesSecteurs::items($data))
@if (count($items))
    <div class="in">
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
        @switch($style)
            @case('pastilles')
                <div class="pastilles">@foreach ($items as $l)<a href="{{ $l['url'] }}">{{ $l['label'] }}</a>@endforeach</div>
                @break
            @case('illustrees')
                <div @class(['illustrees', 'c3' => (int) ($data['colonnes'] ?? 2) === 3, 'vedette' => ! empty($data['vedette'])])>
                    @foreach ($items as $c)
                        <article class="illu">
                            @if (\Appolo\Cms\Models\Media::cached($c['media']))<x-illustration :id="$c['media']" :mobile="$c['mobile']" />@endif
                            <div class="illu-t">
                                <h2 class="h">{{ $c['titre'] }}</h2>
                                @if (filled($c['accroche']))<p class="q">{{ $c['accroche'] }}</p>@endif
                                @if (filled($c['texte']))<p>{{ $c['texte'] }}</p>@endif
                                <a class="lien-fort" href="{{ $c['url'] }}">{{ $c['lien'] }}</a>
                            </div>
                        </article>
                    @endforeach
                </div>
                @break
            @case('resumes')
                <div class="hub">@foreach ($items as $l)<a href="{{ $l['url'] }}"><b>{{ $l['label'] }}</b>@if (filled($l['resume']))<span>{{ $l['resume'] }}</span>@endif</a>@endforeach</div>
                @break
            @case('liste')
                <ul class="liste-pages">@foreach ($items as $l)<li><a href="{{ $l['url'] }}"><b>{{ $l['label'] }}</b><span>{{ $l['resume'] }}</span></a></li>@endforeach</ul>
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
