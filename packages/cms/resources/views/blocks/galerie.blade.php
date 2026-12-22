@php($images = array_filter($data['images'] ?? [], fn ($i) => \Appolo\Cms\Models\Media::cached($i['media'] ?? null)))
@php($cadre = $data['cadre'] ?? 'aucun')
@php($disposition = $data['disposition'] ?? 'grille')
@if (count($images))
    <div class="in">
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
        <div @class(['gal', 'cadre-'.$cadre, 'carrousel' => $disposition === 'carrousel', 'polaroids' => $disposition === 'polaroids', 'n1' => count($images) === 1])>
            @foreach ($images as $img)
                @php($sizes = $disposition === 'polaroids' ? '280px' : (count($images) === 1 ? '(max-width: 1200px) 100vw, 1170px' : '(max-width: 900px) 100vw, 50vw'))
                @php($largeur = \Appolo\Cms\Models\Media::cached($img['media'])->width)
                {{-- Une photo n'est jamais agrandie au-delà de sa taille : elle reste nette. --}}
                <figure @if ($largeur > 0 && in_array($cadre, ['aucun', 'capture'], true)) style="--largeur: {{ $largeur }}px" @endif>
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
                            @if ($cadre === 'aucun' && \Appolo\Cms\Models\Media::cached($img['mobile_media'] ?? null))
                                <x-illustration :id="$img['media']" :mobile="$img['mobile_media']" :sizes="$sizes" />
                            @else
                                <x-media :class="$cadre === 'capture' ? 'shot' : 'plain'" :id="$img['media']" :sizes="$sizes" />
                            @endif
                    @endswitch
                    @if (filled($img['legende'] ?? null))<figcaption>{{ $img['legende'] }}</figcaption>@endif
                </figure>
            @endforeach
        </div>
    </div>
@endif
