{{-- Une ou deux colonnes : texte, liste cochée, petit tableau, questions, note ; à plat ou en carte. --}}
<div class="in cols">
    @foreach ($data['colonnes'] ?? [] as $col)
        @php($questions = collect($col['questions'] ?? [])->filter(fn ($q) => filled($q['question'] ?? null))->values()->all())
        <div @class(['col', 'card' => ! empty($col['carte'])])>
            @if (filled($col['surtitre'] ?? null))<p class="eyebrow">{{ $col['surtitre'] }}</p>@endif
            @if (filled($col['titre'] ?? null))<h2 class="t-{{ $col['taille'] ?? 'moyen' }}">{{ \Appolo\Cms\Support\Texte::emphase($col['titre']) }}</h2>@endif
            @if (filled($col['intro'] ?? null))<p class="lede">{{ $col['intro'] }}</p>@endif
            @if (filled($col['texte'] ?? null))<div class="prose">{!! str($col['texte'])->sanitizeHtml() !!}</div>@endif
            @if (count($col['puces'] ?? []))<ul class="checks">@foreach ($col['puces'] as $p)<li>{{ is_array($p) ? ($p['texte'] ?? '') : $p }}</li>@endforeach</ul>@endif
            @if (count($col['lignes'] ?? []))
                <div class="tbl-prix"><table>
                    <thead><tr><th scope="col">{{ $col['tableau_colonne'] ?? '' }}</th><th scope="col">{{ $col['tableau_prix'] ?? '' }}</th></tr></thead>
                    <tbody>@foreach ($col['lignes'] as $l)<tr><td>{{ $l['nom'] ?? '' }} @if (filled($l['etiquette'] ?? null))<span class="etiq">{{ $l['etiquette'] }}</span>@endif</td><td>{{ $l['prix'] ?? '' }}</td></tr>@endforeach</tbody>
                </table></div>
            @endif
            @if ($questions)
                <div class="faq">@foreach ($questions as $q)<details @if ($loop->first) open @endif><summary>{{ $q['question'] }}</summary><p>{!! nl2br(e($q['reponse'] ?? '')) !!}</p></details>@endforeach</div>
            @endif
            @if (filled($col['note'] ?? null))<div class="note">{!! str($col['note'])->sanitizeHtml() !!}</div>@endif
            <x-boutons :boutons="$col['boutons'] ?? []" />
        </div>
    @endforeach
</div>
