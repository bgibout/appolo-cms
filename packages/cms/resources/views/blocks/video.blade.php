@php($video = \Appolo\Cms\Models\Media::cached($data['media'] ?? null))
@if ($video)
    <div class="in">
        <x-tete :titre="$data['titre'] ?? null" :options="$options" />
        <figure>
            <div @class(['media-video', 'screen' => ! empty($data['en_ecran'])])>
                <video src="{{ $video->url() }}" muted loop autoplay playsinline preload="none" @if ($poster = \Appolo\Cms\Models\Media::cached($data['poster_media'] ?? null)) poster="{{ $poster->url(960) }}" @endif></video>
            </div>
            @if (filled($data['legende'] ?? null))<figcaption>{{ $data['legende'] }}</figcaption>@endif
        </figure>
    </div>
@endif
