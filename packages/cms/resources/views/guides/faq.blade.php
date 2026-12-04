{{-- Questions fréquentes d'un guide. Le balisage FAQPage est déjà dans l'en-tête de la page. --}}
<section class="guide-faq">
    <x-tete titre="Questions fréquentes" :options="['titre_centre' => ! empty($centre)]" />
    <div class="faq">
        @foreach ($questions as $q)
            <details @if ($loop->first) open @endif><summary>{{ $q['question'] }}</summary><p>{!! nl2br(e($q['reponse'])) !!}</p></details>
        @endforeach
    </div>
</section>
