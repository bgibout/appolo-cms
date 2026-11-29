@if (\Appolo\Cms\Models\Media::cached($c['logo_media'] ?? null))
    <x-media :id="$c['logo_media']" :alt="$c['nom'] ?? ''" sizes="200px" />
@else
    <b>{{ $c['nom'] ?? '' }}</b>
@endif
@if (filled($c['precision'] ?? null))<span>{{ $c['precision'] }}</span>@endif
