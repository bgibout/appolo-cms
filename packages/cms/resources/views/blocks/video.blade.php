@php($video = \Appolo\Cms\Models\Media::cached($data['media'] ?? null))
@if ($video)
    <div class="in">
        <x-tete :titre="$data['titre'] ?? null" :options="$options" />
        <figure>
            <div @class(['media-video', 'screen' => ! empty($data['en_ecran'])])>
                <video src="{{ $video->url() }}" muted loop autoplay playsinline preload="none" @if ($poster = \Appolo\Cms\Models\Media::cached($data['poster_media'] ?? null)) poster="{{ $poster->url(960) }}" @endif></video>
                @if (! empty($data['son']))
                    <button type="button" class="video-son" aria-pressed="false" hidden>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4z"/><path class="coupe" d="m16 9 5 6m0-6-5 6"/><path class="actif" d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/></svg>
                        <span>Activer le son</span>
                    </button>
                @endif
            </div>
            @if (filled($data['legende'] ?? null))<figcaption>{{ $data['legende'] }}</figcaption>@endif
        </figure>
    </div>
    @if (! empty($data['son']))
        @once
            <script>
                // Bouton du son : la vidéo repart du début avec le son, puis reprend sa boucle muette une fois finie.
                document.addEventListener('DOMContentLoaded', () => {
                    const regler = (bouton, son) => {
                        const video = bouton.parentElement.querySelector('video');
                        video.muted = !son;
                        video.loop = !son;
                        bouton.setAttribute('aria-pressed', son);
                        bouton.querySelector('span').textContent = son ? 'Couper le son' : 'Activer le son';
                        if (son) video.currentTime = 0;
                        video.play().catch(() => {});
                    };
                    const boutons = [...document.querySelectorAll('.video-son')];
                    boutons.forEach((bouton) => {
                        bouton.hidden = false;
                        bouton.addEventListener('click', () => {
                            const son = bouton.getAttribute('aria-pressed') !== 'true';
                            if (son) boutons.filter((b) => b !== bouton && b.getAttribute('aria-pressed') === 'true').forEach((b) => regler(b, false));
                            regler(bouton, son);
                        });
                        bouton.parentElement.querySelector('video').addEventListener('ended', () => regler(bouton, false));
                    });
                });
            </script>
        @endonce
    @endif
@endif
