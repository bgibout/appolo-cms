{{-- Capture ou vidéo présentée dans un cadre : écran paysage, écran portrait, téléphone ou tablette (la tablette garde les
     proportions de la capture, plus étroite quand elle est en hauteur), avec une légende facultative. --}}
@props(['id' => null, 'format' => 'paysage', 'eager' => false, 'tag' => null, 'sizes' => '(max-width: 900px) 100vw, 640px'])
@php($media = \Appolo\Cms\Models\Media::cached($id))
<div {{ $attributes->class(['screen', 'portrait' => $format === 'portrait', 'phone' => $format === 'telephone', 'tablette' => $format === 'tablette',
    'haute' => $format === 'tablette' && $media && $media->height > $media->width, 'with-tag' => filled($tag)]) }}>
    @if (\Appolo\Cms\Models\Media::cached($id))
        <x-media :id="$id" :eager="$eager" :sizes="$sizes" />
    @else
        <div class="vide" role="presentation"></div>
    @endif
    @if (filled($tag))<span class="tag">{{ $tag }}</span>@endif
</div>
