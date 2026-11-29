{{-- Logo du site (Configuration › Identité) : version négative sur fond sombre (pied de page, thème sombre), sinon le nom du site. --}}
@php($s = \Appolo\Cms\Models\Setting::class)
@php($clair = \Appolo\Cms\Models\Media::cached($s::get('logo_media')))
@php($sombre = \Appolo\Cms\Models\Media::cached($s::get('logo_negatif_media')))
@php($negatif = $negatif ?? false)
@php($logo = $negatif ? ($sombre ?? $clair) : $clair)
@if ($logo)
    <picture>
        @if (! $negatif && $sombre)<source srcset="{{ $sombre->url() }}" media="(prefers-color-scheme: dark)">@endif
        <img src="{{ $logo->url() }}" alt="{{ $s::siteName() }}" @if ($logo->width) width="{{ $logo->width }}" height="{{ $logo->height }}" @endif>
    </picture>
@else
    <span class="logo-texte">{{ $s::siteName() }}</span>
@endif
