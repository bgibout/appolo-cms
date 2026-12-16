{{-- Offre d'un produit de la boutique : photo et formules de la fiche, prix et boutons de la gestion. --}}
@php($vue = \Appolo\Cms\Blocks\OffreProduit::vue($data))
@if ($vue)
    <div class="in" id="offre">
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
        <div @class(['offre-produit', 'large' => count($vue['formules']) > 1])>
            @if ($vue['produit']->vignette())
                <a class="offre-produit-photo" href="{{ $vue['produit']->path() }}" aria-label="Voir la fiche {{ $vue['produit']->title }}"><x-media :id="$vue['produit']->vignette()" sizes="(max-width: 900px) 100vw, 380px" alt="" /></a>
            @endif
            <div class="offre-produit-infos">
                @include('cms::boutique._formules', $vue)
                @include('cms::boutique._atouts', ['classe' => 'compact'])
                <p><a href="{{ $vue['produit']->path() }}">Voir la fiche complète →</a></p>
            </div>
        </div>
    </div>
@endif
