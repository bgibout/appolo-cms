@php($visuel = $data['visuel'] ?? 'image')
<div class="in">
    <div class="grid">
        <div>
            @if (filled($data['surtitre'] ?? null))<p class="eyebrow">{{ $data['surtitre'] }}</p>@endif
            <h1>{{ $data['titre'] ?? '' }}</h1>
            @if (filled($data['texte'] ?? null))<p class="lede">{{ $data['texte'] }}</p>@endif
            <x-boutons :boutons="$data['boutons'] ?? []" />
            @if (count($data['preuves'] ?? []))
                <div class="proof">@foreach ($data['preuves'] as $preuve)<span>{{ $preuve }}</span>@endforeach</div>
            @endif
        </div>
        @if ($visuel !== 'aucun')
            <div class="visuel">
                @switch($visuel)
                    @case('ecran')
                        <x-ecran :id="$data['media'] ?? null" :format="$data['format'] ?? 'paysage'" :tag="$data['legende_ecran'] ?? null" eager />
                        @break
                    @case('telephones')
                        @php($second = $data['second_media'] ?? null)
                        <div class="scene">
                            <div class="confetti" aria-hidden="true">@foreach ([[6, 12, 20], [18, 78, 140], [30, 4, 65], [44, 92, 10], [58, 16, 110], [70, 84, 35], [84, 8, 160], [92, 60, 80], [12, 46, 120], [76, 38, 15], [36, 96, 95], [64, 2, 150], [88, 88, 45], [24, 30, 170], [50, 70, 5], [96, 24, 130]] as $i => [$x, $y, $r])<i style="left: {{ $x }}%; top: {{ $y }}%; transform: rotate({{ $r }}deg); background: {{ ['#f5a524', '#115c40', '#e8467c', '#3fb8a5'][$i % 4] }}"></i>@endforeach</div>
                            @if (\Appolo\Cms\Models\Media::cached($second))
                                <x-ecran class="t1" format="telephone" :id="$second" sizes="250px" />
                                <x-ecran class="t2" format="telephone" :id="$data['media'] ?? null" sizes="250px" eager />
                            @else
                                <x-ecran class="seul" format="telephone" :id="$data['media'] ?? null" sizes="250px" eager />
                            @endif
                        </div>
                        @break
                    @case('diffusion')
                        <div class="diffuse">
                            <x-navigateur :id="$data['capture_media'] ?? null" :barre="$data['barre'] ?? null" eager />
                            <span class="pulse" aria-hidden="true"></span>
                            <x-ecran class="s1" :id="$data['media'] ?? null" :tag="$data['legende_ecran'] ?? null" sizes="(max-width: 900px) 46vw, 300px" />
                            <x-ecran class="s2" :id="$data['media'] ?? null" :tag="$data['legende_ecran_2'] ?? null" sizes="(max-width: 900px) 30vw, 200px" />
                        </div>
                        @break
                    @case('video')
                        <div class="screen media-video"><x-media :id="$data['video_media'] ?? null" /></div>
                        @break
                    @default
                        <x-media class="plain" :id="$data['media'] ?? null" eager />
                @endswitch
            </div>
        @endif
    </div>
</div>
