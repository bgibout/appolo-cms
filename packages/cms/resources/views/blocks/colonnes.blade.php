{{-- Une ou deux colonnes : texte, liste cochée, petit tableau, questions, note ; à plat ou en carte. --}}
@if (filled($data['titre'] ?? null) || filled($data['intro'] ?? null))<div class="in"><x-tete :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" /></div>@endif
<div @class(['in', 'cols', 'milieu' => ! empty($data['centrees']), 'l-'.($data['largeurs'] ?? '') => in_array($data['largeurs'] ?? '', ['tiers-gauche', 'tiers-droite'], true)])>
    @foreach ($data['colonnes'] ?? [] as $col)
        @php($questions = collect($col['questions'] ?? [])->filter(fn ($q) => filled($q['question'] ?? null))->values()->all())
        <div @class(['col', 'card' => ! empty($col['carte'])])>
            @if (filled($col['surtitre'] ?? null))<p class="eyebrow">{{ $col['surtitre'] }}</p>@endif
            @if (filled($col['titre'] ?? null))<h2 class="t-{{ $col['taille'] ?? 'moyen' }}">{{ \Appolo\Cms\Support\Texte::emphase($col['titre']) }}</h2>@endif
            @if (filled($col['intro'] ?? null))<p class="lede">{{ $col['intro'] }}</p>@endif
            @if (filled($col['texte'] ?? null))<div class="prose">{!! str($col['texte'])->sanitizeHtml() !!}</div>@endif
            @if (count($col['puces'] ?? []))<ul class="checks">@foreach ($col['puces'] as $p)<li>{{ is_array($p) ? ($p['texte'] ?? '') : $p }}</li>@endforeach</ul>@endif
            @if (count($col['numeros'] ?? []))
                <ol class="numeros">@foreach ($col['numeros'] as $n)<li><span class="n" aria-hidden="true">@if (filled($n['icone'] ?? null))<x-icone :nom="$n['icone']" />@else{{ $loop->iteration }}@endif</span><div><h3>{{ $n['titre'] ?? '' }}</h3>{!! str($n['texte'] ?? '')->sanitizeHtml() !!}</div></li>@endforeach</ol>
            @endif
            @if (\Appolo\Cms\Models\Media::cached($col['media'] ?? null))
                <div class="avec-point">
                    <x-media class="plain" :id="$col['media']" sizes="(max-width: 860px) 100vw, 640px" />
                    @if (filled($col['point_texte'] ?? null))<details class="point" style="left: {{ (float) ($col['point_x'] ?? 50) }}%; top: {{ (float) ($col['point_y'] ?? 50) }}%"><summary aria-label="Plus d'information"></summary><p>{{ $col['point_texte'] }}</p></details>@endif
                </div>
            @endif
            @if (count($col['pictos'] ?? []))
                <ul class="pictos">@foreach ($col['pictos'] as $p)<li><span class="rond"><x-media :id="$p['media'] ?? null" sizes="50px" alt="" /></span><span>{{ \Appolo\Cms\Support\Texte::insecables($p['texte'] ?? '') }}</span></li>@endforeach</ul>
            @endif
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
