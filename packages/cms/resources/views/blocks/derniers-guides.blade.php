{{-- Derniers guides publiés, d'une catégorie ou de toutes. Rien n'est affiché tant qu'aucun guide n'est en ligne. --}}
@php($guides = \Appolo\Cms\Models\Guide::published()->when(filled($data['categorie'] ?? null), fn ($q) => $q->where('categorie', $data['categorie']))->latest('published_at')->limit((int) ($data['nombre'] ?? 3) ?: 3)->get())
@if ($guides->isNotEmpty())
    <div class="in">
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? 'Nos guides'" :options="$options" />
        <div class="guides">
            @foreach ($guides as $guide)
                @include('cms::guides.carte', ['guide' => $guide, 'extraits' => ! empty($data['extraits']), 'date' => ! empty($data['dates'])])
            @endforeach
        </div>
        @if (empty($data['sans_lien']))<p class="guides-all"><a href="{{ \Appolo\Cms\Models\Guide::racine() }}{{ filled($data['categorie'] ?? null) ? '?categorie='.$data['categorie'] : '' }}">{{ filled($data['lien_libelle'] ?? null) ? $data['lien_libelle'] : \Appolo\Cms\Models\Guide::toutVoir() }} →</a></p>@endif
    </div>
@endif
