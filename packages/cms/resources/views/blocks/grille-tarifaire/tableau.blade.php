{{-- Une colonne par offre, une ligne par palier. Un seul prix sur une ligne vaut pour toutes les offres. --}}
@php($offres = array_values($data['offres'] ?? []))
@php($avant = array_map(fn ($o) => ! empty($o['mise_en_avant']), $offres))
<div class="grille-prix" role="region" aria-label="{{ $data['titre'] ?? 'Prix' }}" tabindex="0"><table>
    <thead><tr>
        <th scope="col">{{ $data['libelle_lignes'] ?? '' }}</th>
        @foreach ($offres as $i => $o)
            <th scope="col" @class(['hl' => $avant[$i]])>{{ $o['nom'] ?? '' }}@if (filled($o['accroche'] ?? null)) <small>{{ $o['accroche'] }}</small>@endif</th>
        @endforeach
    </tr></thead>
    <tbody>
        @foreach ($data['lignes'] ?? [] as $ligne)
            @php($prix = array_values($ligne['prix'] ?? []))
            @if (count($prix) === 1 && count($offres) > 1)
                <tr class="commun"><th scope="row">{{ $ligne['libelle'] ?? '' }}</th><td colspan="{{ count($offres) }}">{{ $prix[0] }}</td></tr>
            @else
                <tr><th scope="row">{{ $ligne['libelle'] ?? '' }}</th>@foreach ($offres as $i => $o)<td @class(['hl' => $avant[$i]])>{{ $prix[$i] ?? '–' }}</td>@endforeach</tr>
            @endif
        @endforeach
    </tbody>
</table></div>
