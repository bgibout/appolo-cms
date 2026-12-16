{{-- Offre d'une fiche ($produit, $offre, $formules) : formules côte à côte, sinon l'offre seule ; fiche produit et bloc « Offre d'un produit ». --}}
{{-- Options de la fiche à cocher dans chaque formule : seulement celles que la gestion peut livrer, avec leur prix. --}}
@php($optionsOffre = \Appolo\Cms\Boutique\Offre::options($produit))
@if (count($formules))
    <div class="formules-et-options" @if (count($optionsOffre)) data-formules-options @endif>
    {{-- Formules côte à côte (achat, abonnement…) : chacune son article de la gestion, son prix et son bouton. --}}
    <div @class(['fiche-formules', 'n'.min(count($formules), 3)])>
        @foreach ($formules as $formule)
            {{-- Carte : prix et bouton à gauche, ce que comprend la formule à droite dès que la carte est assez large. --}}
            <div @class(['fiche-offre formule', 'avec-points' => count($formule['points'])])><div class="formule-corps">
                <div class="formule-g">
                    @if ($formule['titre'] !== '')<h2 class="t-petit">{{ $formule['titre'] }}</h2>@endif
                    @include('cms::boutique._offre', ['offre' => \Appolo\Cms\Boutique\Offre::pour($produit, sku: $formule['sku']), 'cle' => $loop->index, 'points' => [], 'titreFormule' => $formule['titre'], 'optionsOffre' => $optionsOffre, 'court' => true])
                </div>
                @if (count($formule['points']))<ul class="formule-points">@foreach ($formule['points'] as $point)<li>{{ $point }}</li>@endforeach</ul>@endif
            </div></div>
        @endforeach
    </div>
    @if (count($optionsOffre))
        {{-- Options présentées une fois sous les formules ; cochées ici, elles suivent la formule choisie (cases des formules
             tenues à jour par le script). Sans JavaScript : bande cachée, une case courte dans chaque formule. --}}
        <div class="options-bande" data-options-bande hidden>
            @foreach ($optionsOffre as $o)
                <label class="option-carte">
                    <input type="checkbox" value="{{ $o['sku'] }}" data-option-globale>
                    <span class="option-texte"><span class="option-surtitre">Option</span><b>{{ $o['titre'] }}</b>@if ($o['description'] !== '')<small>{{ $o['description'] }}</small>@endif</span>
                    <span class="option-prix">+ {{ $o['prix'] }}</span>
                    <span class="option-bouton" aria-hidden="true"><span class="sans">Ajouter</span><span class="avec">Ajoutée ✓</span></span>
                </label>
            @endforeach
            <p class="option-note muted">S'ajoute à la formule que vous choisissez ci-dessus.</p>
        </div>
        <script>
            (() => {
                for (const zone of document.querySelectorAll('[data-formules-options]')) {
                    const bande = zone.querySelector('[data-options-bande]');
                    if (!bande || bande.dataset.pret) continue;
                    bande.dataset.pret = '1';
                    bande.hidden = false;
                    zone.querySelectorAll('.fiche-options').forEach(f => f.hidden = true);
                    bande.querySelectorAll('[data-option-globale]').forEach(g => g.addEventListener('change', () => {
                        zone.querySelectorAll('.fiche-options input[value="' + CSS.escape(g.value) + '"]').forEach(i => i.checked = g.checked);
                    }));
                }
            })();
        </script>
    @endif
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
