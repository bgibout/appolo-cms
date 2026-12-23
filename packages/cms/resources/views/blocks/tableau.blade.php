@php($points = ($data['marques'] ?? 'coches') === 'points')
@php($cell = fn ($v) => match (mb_strtolower(trim((string) $v))) { 'oui', '✓' => $points ? '<span class="pt-oui"><span class="sr">oui</span></span>' : '<span class="oui">✓<span class="sr"> oui</span></span>', 'non', '–', '-' => $points ? '<span class="pt-non"><span class="sr">non</span></span>' : '<span class="non">–<span class="sr"> non</span></span>', default => e($v) })
<div @class(['in', 'tab-cote' => ($data['disposition'] ?? 'dessous') === 'cote'])>
    <x-tete :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
    <div @class(['compare', 'points' => $points, 'a-filets' => ($data['presentation'] ?? 'cadre') === 'filets'])><table>
        <thead><tr>@foreach ($data['colonnes'] ?? [] as $c)<th scope="col">{{ $c }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($data['lignes'] ?? [] as $ligne)
                <tr>@foreach (array_values($ligne['cellules'] ?? []) as $i => $v)@if ($i === 0)<th scope="row">@if (filled($ligne['lien'] ?? null))<a href="{{ $ligne['lien'] }}">{{ $v }}</a>@else{{ $v }}@endif</th>@else<td>{!! $cell($v) !!}</td>@endif @endforeach</tr>
            @endforeach
        </tbody>
    </table></div>
</div>
