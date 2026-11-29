{{-- Capture ou vidéo présentée dans un cadre : écran paysage, écran portrait ou téléphone, avec une légende facultative. --}}
@props(['id' => null, 'format' => 'paysage', 'eager' => false, 'tag' => null, 'sizes' => '(max-width: 900px) 100vw, 640px'])
<div {{ $attributes->class(['screen', 'portrait' => $format === 'portrait', 'phone' => $format === 'telephone', 'with-tag' => filled($tag)]) }}>
    @if (\Appolo\Cms\Models\Media::cached($id))
        <x-media :id="$id" :eager="$eager" :sizes="$sizes" />
    @else
        <div class="vide" role="presentation"></div>
    @endif
    @if (filled($tag))<span class="tag">{{ $tag }}</span>@endif
</div>
