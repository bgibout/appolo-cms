@php($cell = fn ($v) => match (mb_strtolower(trim((string) $v))) { 'oui', '✓' => '<span class="oui">✓<span class="sr"> oui</span></span>', 'non', '–', '-' => '<span class="non">–<span class="sr"> non</span></span>', default => e($v) })
<div class="in">
    <x-tete :titre="$data['titre'] ?? null" :options="$options" />
    <div class="compare"><table>
        <thead><tr>@foreach ($data['colonnes'] ?? [] as $c)<th scope="col">{{ $c }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($data['lignes'] ?? [] as $ligne)
                <tr>@foreach (array_values($ligne['cellules'] ?? []) as $i => $v)@if ($i === 0)<th scope="row">{{ $v }}</th>@else<td>{!! $cell($v) !!}</td>@endif @endforeach</tr>
            @endforeach
        </tbody>
    </table></div>
</div>
