@php($questions = array_values(array_filter($data['questions'] ?? [], fn ($q) => filled($q['question'] ?? null))))
<div class="in">
    <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="['titre_centre' => $options['titre_centre'] ?? true]" />
    <div class="faq">
        @foreach ($questions as $q)
            <details @if ($loop->first) open @endif><summary>{{ $q['question'] }}</summary><p>{!! nl2br(e($q['reponse'] ?? '')) !!}</p></details>
        @endforeach
    </div>
</div>
@if (count($questions))
    <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($q) => ['@type' => 'Question', 'name' => $q['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q['reponse'] ?? '']], $questions)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endif
