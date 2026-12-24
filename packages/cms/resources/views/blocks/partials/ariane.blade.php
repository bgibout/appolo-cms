{{-- Fil d'Ariane d'une page, en tête d'un bloc qui ouvre la page. --}}
@if ($page && ! $page->is_home)
    <nav class="ariane" aria-label="Fil d'Ariane">
        @foreach (\Appolo\Cms\Support\Seo::pageTrail($page) as [$label, $url])
            @if (! $loop->last)<a href="{{ $url }}">{{ $label }}</a><span aria-hidden="true">›</span>@else<span aria-current="page">{{ $label }}</span>@endif
        @endforeach
    </nav>
@endif
