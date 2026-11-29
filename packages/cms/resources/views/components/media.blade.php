{{-- Image ou vidéo de la médiathèque, avec srcset WebP et point focal. Rien n'est affiché si le média n'existe plus. --}}
@props(['id' => null, 'sizes' => '(max-width: 860px) 100vw, 50vw', 'eager' => false, 'alt' => null])
@php($m = \Appolo\Cms\Models\Media::cached($id))
@if ($m && $m->type === 'video')
    <video {{ $attributes }} src="{{ $m->url() }}" muted loop autoplay playsinline preload="metadata"></video>
@elseif ($m)
    <img {{ $attributes }} src="{{ $m->url() }}" @if ($m->srcset()) srcset="{{ $m->srcset() }}" sizes="{{ $sizes }}" @endif
        alt="{{ $alt ?? $m->alt }}" @if ($m->width) width="{{ $m->width }}" height="{{ $m->height }}" @endif
        style="object-position: {{ $m->focalPosition() }}" @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async">
@endif
