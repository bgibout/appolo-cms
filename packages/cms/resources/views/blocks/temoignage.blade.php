@if (! empty($data['accord']))
    <div class="in">
        <blockquote class="quote">
            <x-media :id="$data['logo_media'] ?? null" sizes="200px" />
            <p>« {{ $data['citation'] ?? '' }} »</p>
            <footer><b>{{ $data['nom'] ?? '' }}</b>{{ collect([$data['fonction'] ?? null, $data['societe'] ?? null])->filter()->map(fn ($v) => ' · '.$v)->join('') }}</footer>
        </blockquote>
    </div>
@endif
