<div class="in">
    <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
    @if (($data['presentation'] ?? 'cartes') === 'tableau')
        @include('cms::blocks.grille-tarifaire.tableau')
    @elseif (filled($data['onglet_1'] ?? null) && filled($data['onglet_2'] ?? null) && count($data['offres_2'] ?? []))
        {{-- Bascule entre deux séries d'offres, sans JavaScript : deux boutons radio, la série non choisie est masquée. --}}
        @php($id = 'tarifs-'.substr(md5(json_encode($data)), 0, 8))
        <div class="bascule">
            <fieldset class="bascule-choix">
                <legend class="sr">Choisir un tarif</legend>
                <input type="radio" name="{{ $id }}" id="{{ $id }}-1" class="b1" checked><label for="{{ $id }}-1">{{ $data['onglet_1'] }}</label>
                <input type="radio" name="{{ $id }}" id="{{ $id }}-2" class="b2"><label for="{{ $id }}-2">{{ $data['onglet_2'] }}</label>
            </fieldset>
            <div class="serie s1">@include('cms::blocks.grille-tarifaire.offres', ['offres' => $data['offres'] ?? []])</div>
            <div class="serie s2">@include('cms::blocks.grille-tarifaire.offres', ['offres' => $data['offres_2']])</div>
        </div>
    @else
        @include('cms::blocks.grille-tarifaire.offres', ['offres' => $data['offres'] ?? []])
    @endif
    @if (filled($data['note'] ?? null))<div class="note c">{!! str($data['note'])->sanitizeHtml() !!}</div>@endif
</div>
