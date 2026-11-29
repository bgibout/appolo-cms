{{-- Derniers guides publiés, d'une catégorie ou de toutes. Rien n'est affiché tant qu'aucun guide n'est en ligne. --}}
@php($guides = \Appolo\Cms\Models\Guide::published()->when(filled($data['categorie'] ?? null), fn ($q) => $q->where('categorie', $data['categorie']))->latest('published_at')->limit((int) ($data['nombre'] ?? 3) ?: 3)->get())
@if ($guides->isNotEmpty())
    <div class="in">
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? 'Nos guides'" :options="$options" />
        <div class="guides">
            @foreach ($guides as $guide)
                @include('cms::guides.carte', ['guide' => $guide])
            @endforeach
        </div>
        <p class="guides-all"><a href="/guides{{ filled($data['categorie'] ?? null) ? '?categorie='.$data['categorie'] : '' }}">Tous les guides →</a></p>
    </div>
@endif
