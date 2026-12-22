{{-- Grand menu d'un élément du menu principal : liste des noms, image et phrase de la ligne active. Déplié sur place au téléphone. --}}
@php($actif = collect($item['enfants'])->search(fn ($e) => $e['url'] === $current) ?: 0)
<button class="gm-plus" type="button" aria-expanded="false" aria-controls="gm-{{ $cle }}" aria-label="Sous-menu {{ $item['label'] }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path class="gm-chevron" d="m7 10 5 5 5-5"/><path class="gm-h" d="M5 12h14"/><path class="gm-v" d="M12 5v14"/></svg></button>
<div @class(['gm', 'sans-visuel' => ! collect($item['enfants'])->contains(fn ($e) => $e['media'])]) id="gm-{{ $cle }}">
    <div class="in">
        <div class="gm-corps">
            <ul class="gm-liste">
                @foreach ($item['enfants'] as $sub)
                    <li @class(['act' => $loop->index === $actif])>
                        <a href="{{ $sub['url'] }}" @if ($sub['url'] === $current) aria-current="page" @endif @if ($sub['nouvel_onglet']) target="_blank" rel="noopener" @endif>
                            <span class="gm-nom">{{ $sub['label'] }}</span>
                            <span class="gm-detail">
                                @if ($sub['media'])<span class="gm-image" aria-hidden="true"><x-media :id="$sub['media']" sizes="620px" /></span>@endif
                                @if (filled($sub['description']))<span class="gm-phrase">{{ $sub['description'] }}</span>@endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            @if ($item['url'] !== '#')<a class="lien-fort gm-tout" href="{{ $item['url'] }}">{{ $item['tout_libelle'] ?: 'Voir toute la rubrique' }}</a>@endif
        </div>
    </div>
</div>
