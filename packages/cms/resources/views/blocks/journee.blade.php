{{-- Journée heure par heure : une frise verticale, un écran en face de chaque moment (sous le texte sur téléphone). --}}
<div class="in">
    <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
    <ol class="journee">
        @foreach ($data['moments'] ?? [] as $m)
            @php($cadre = $m['cadre'] ?? 'navigateur')
            @php($vu = \Appolo\Cms\Models\Media::cached($m['media'] ?? null))
            <li @class(['sans-visuel' => ! $vu])>
                <div class="j-texte">
                    <p class="j-heure"><b>{{ $m['heure'] ?? '' }}</b>@if (filled($m['lieu'] ?? null)) · {{ $m['lieu'] }}@endif</p>
                    <h3>{{ $m['titre'] ?? '' }}</h3>
                    @if (filled($m['texte'] ?? null))<p>{{ $m['texte'] }}</p>@endif
                    @if (filled($m['lien'] ?? null) && filled($m['lien_libelle'] ?? null))<a class="lien-fort" href="{{ $m['lien'] }}">{{ $m['lien_libelle'] }}</a>@endif
                </div>
                @if ($vu)
                    <div class="j-visuel">
                        @if ($cadre === 'image')<x-media :id="$vu->id" sizes="(max-width: 900px) 100vw, 620px" />
                        @elseif ($cadre === 'navigateur')<x-navigateur :id="$vu->id" />
                        @else<x-ecran :id="$vu->id" :format="$cadre" sizes="(max-width: 900px) 100vw, 620px" />@endif
                    </div>
                @endif
            </li>
        @endforeach
    </ol>
</div>
