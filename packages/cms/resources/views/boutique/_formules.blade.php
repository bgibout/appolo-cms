{{-- Offre d'une fiche ($produit, $offre, $formules) : formules côte à côte, sinon l'offre seule ; fiche produit et bloc « Offre d'un produit ». --}}
{{-- Options de la fiche à cocher dans chaque formule : seulement celles que la gestion peut livrer, avec leur prix. --}}
@php($optionsOffre = \Appolo\Cms\Boutique\Offre::options($produit))
@if (count($formules))
    {{-- Formules côte à côte (achat, abonnement…) : chacune son article de la gestion, son prix et son bouton. --}}
    <div @class(['fiche-formules', 'n'.min(count($formules), 3)])>
        @foreach ($formules as $formule)
            {{-- Carte : prix et bouton à gauche, ce que comprend la formule à droite dès que la carte est assez large. --}}
            <div @class(['fiche-offre formule', 'avec-points' => count($formule['points'])])><div class="formule-corps">
                <div class="formule-g">
                    @if ($formule['titre'] !== '')<h2 class="t-petit">{{ $formule['titre'] }}</h2>@endif
                    @include('cms::boutique._offre', ['offre' => \Appolo\Cms\Boutique\Offre::pour($produit, sku: $formule['sku']), 'cle' => $loop->index, 'points' => [], 'titreFormule' => $formule['titre'], 'optionsOffre' => $optionsOffre])
                </div>
                @if (count($formule['points']))<ul class="formule-points">@foreach ($formule['points'] as $point)<li>{{ $point }}</li>@endforeach</ul>@endif
            </div></div>
        @endforeach
    </div>
    @if (filled($lien = \Appolo\Cms\Models\Setting::get('boutique_lien_commande')))
        <p class="fiche-question"><a href="{{ $lien }}">Une question ? Nous contacter</a></p>
    @endif
@else
<div class="fiche-offre">
    @include('cms::boutique._offre', ['offre' => $offre, 'cle' => 'x', 'optionsOffre' => $optionsOffre])
    @if (filled($lien = \Appolo\Cms\Models\Setting::get('boutique_lien_commande')))
        <p class="fiche-question"><a href="{{ $lien }}">Une question ? Nous contacter</a></p>
    @endif
</div>
@endif
