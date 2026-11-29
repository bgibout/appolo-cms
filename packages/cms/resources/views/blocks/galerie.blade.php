@php($images = array_filter($data['images'] ?? [], fn ($i) => \Appolo\Cms\Models\Media::cached($i['media'] ?? null)))
@if (count($images))
    <div class="in">
        <x-tete :titre="$data['titre'] ?? null" :options="$options" />
        <div @class(['gal', 'carrousel' => ($data['disposition'] ?? 'grille') === 'carrousel', 'n1' => count($images) === 1])>
            @foreach ($images as $img)
                <figure>
                    <x-media class="shot" :id="$img['media']" :sizes="count($images) === 1 ? '(max-width: 1200px) 100vw, 1170px' : '(max-width: 900px) 100vw, 50vw'" />
                    @if (filled($img['legende'] ?? null))<figcaption>{{ $img['legende'] }}</figcaption>@endif
                </figure>
            @endforeach
        </div>
    </div>
@endif
