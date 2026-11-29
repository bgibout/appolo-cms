{{-- Réalisations du portfolio. Rien n'est affiché si la rubrique est désactivée ou vide. --}}
@php($realisations = \Appolo\Cms\Blocks\DernieresRealisations::items($data))
@if ($realisations->isNotEmpty())
    <div class="in">
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? 'Nos réalisations'" :options="$options" />
        <div class="reals">
            @foreach ($realisations as $realisation)
                @include('cms::realisations.carte', ['realisation' => $realisation])
            @endforeach
        </div>
        @if ($data['lien_liste'] ?? true)
            <p class="reals-all"><a href="/realisations{{ filled($data['service'] ?? null) ? '?service='.$data['service'] : '' }}">Toutes les réalisations →</a></p>
        @endif
    </div>
@endif
