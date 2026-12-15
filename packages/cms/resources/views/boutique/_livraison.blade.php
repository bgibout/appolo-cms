{{-- Adresse de livraison (France métropolitaine). $toujours : saisie exigée (compte pro, abonnement). --}}
@if (empty($toujours))
    <details class="plus w" @if (old('autre_adresse')) open @endif>
        <summary>Livrer à une autre adresse</summary>
        <input type="hidden" name="autre_adresse" value="0">
        <label class="consent"><input type="checkbox" name="autre_adresse" value="1" @checked(old('autre_adresse'))> <span>Oui, livrer à l'adresse ci-dessous</span></label>
        <div class="plus-in">
@else
    <h2 class="w">Livraison</h2>
@endif
    @include('cms::boutique._champ', ['nom' => 'livraison_nom', 'libelle' => 'Destinataire (nom ou entreprise)', 'classe' => 'w', 'valeur' => $nomLivraison ?? '', 'auto' => 'shipping name'])
    @include('cms::boutique._champ', ['nom' => 'livraison_adresse', 'libelle' => 'Adresse', 'classe' => 'w', 'auto' => 'shipping address-line1'])
    @include('cms::boutique._champ', ['nom' => 'livraison_adresse2', 'libelle' => 'Complément (facultatif)', 'classe' => 'w', 'auto' => 'shipping address-line2'])
    @include('cms::boutique._champ', ['nom' => 'livraison_code_postal', 'libelle' => 'Code postal', 'auto' => 'shipping postal-code', 'attrs' => 'inputmode="numeric" maxlength="5"'])
    @include('cms::boutique._champ', ['nom' => 'livraison_ville', 'libelle' => 'Ville', 'auto' => 'shipping address-level2'])
    @include('cms::boutique._champ', ['nom' => 'livraison_telephone', 'libelle' => 'Téléphone pour le transporteur (facultatif)', 'type' => 'tel', 'classe' => 'w', 'valeur' => $telephone ?? ''])
@if (empty($toujours))
        </div>
    </details>
@endif
<div @class(['fld', 'w', 'err' => $errors->has('commentaire')])><label for="c-commentaire">Instructions de livraison (facultatif)</label><textarea id="c-commentaire" name="commentaire" maxlength="1000">{{ old('commentaire') }}</textarea></div>
