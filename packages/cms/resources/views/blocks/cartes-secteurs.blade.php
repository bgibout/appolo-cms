@php($ids = array_map('intval', $data['pages'] ?? []))
@php($pages = \Appolo\Cms\Models\Page::published()->whereIn('id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids)))
@if ($pages->isNotEmpty())
    <div class="in">
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :options="$options" />
        <div class="sectors">
            @foreach ($pages as $p)
                @php($img = \Appolo\Cms\Models\Media::cached($p->seo('image_media')))
                <a class="sector" href="{{ $p->path }}">
                    <x-ecran :id="$img?->id" :format="! $img || $img->height <= $img->width ? 'paysage' : ($img->height > 1.6 * $img->width ? 'telephone' : 'portrait')" sizes="(max-width: 560px) 100vw, (max-width: 1000px) 50vw, 280px" />
                    <h3>{{ $p->title }}</h3>
                    @if ($p->seo('description'))<p>{{ $p->seo('description') }}</p>@endif
                    <span class="go">{{ $data['lien_libelle'] ?? 'Voir le secteur' }} →</span>
                </a>
            @endforeach
        </div>
    </div>
@endif
