{{-- Illustration avec une version facultative pour téléphone (moins de détails), choisie par le navigateur. --}}
@props(['id' => null, 'mobile' => null, 'sizes' => '(max-width: 900px) 100vw, 600px', 'eager' => false])
@php($tel = \Appolo\Cms\Models\Media::cached($mobile))
@if ($tel && $tel->type !== 'video')
    <picture {{ $attributes->class(['illus']) }}><source media="(max-width: 700px)" srcset="{{ $tel->srcset() ?: $tel->url() }}" sizes="100vw"><x-media :id="$id" :sizes="$sizes" :eager="$eager" /></picture>
@else
    <span {{ $attributes->class(['illus']) }}><x-media :id="$id" :sizes="$sizes" :eager="$eager" /></span>
@endif
