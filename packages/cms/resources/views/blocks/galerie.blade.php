@php($images = array_filter($data['images'] ?? [], fn ($i) => \Appolo\Cms\Models\Media::cached($i['media'] ?? null)))
@php($cadre = $data['cadre'] ?? 'aucun')
@if (count($images))
    <div class="in">
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
        <div @class(['gal', 'cadre-'.$cadre, 'carrousel' => ($data['disposition'] ?? 'grille') === 'carrousel', 'n1' => count($images) === 1])>
            @foreach ($images as $img)
                @php($sizes = count($images) === 1 ? '(max-width: 1200px) 100vw, 1170px' : '(max-width: 900px) 100vw, 50vw')
                <figure>
                    @switch($cadre)
                        @case('navigateur')
                            <x-navigateur :id="$img['media']" />
                            @break
                        @case('ecran')
                            <x-ecran :id="$img['media']" format="paysage" :sizes="$sizes" />
                            @break
                        @case('telephone')
                            <x-ecran :id="$img['media']" format="telephone" sizes="260px" />
                            @break
                        @default
                            <x-media :class="$cadre === 'capture' ? 'shot' : 'plain'" :id="$img['media']" :sizes="$sizes" />
                    @endswitch
                    @if (filled($img['legende'] ?? null))<figcaption>{{ $img['legende'] }}</figcaption>@endif
                </figure>
            @endforeach
        </div>
    </div>
@endif
