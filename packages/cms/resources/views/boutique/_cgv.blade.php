@php($cgv = \Appolo\Cms\Models\Setting::get('boutique_cgv'))
<label @class(['consent', 'err' => $errors->has('cgv')])><input type="checkbox" name="cgv" value="1" required @checked(old('cgv'))> <span>J'accepte les {!! filled($cgv) ? '<a href="'.e($cgv).'" target="_blank" rel="noopener">conditions générales de vente</a>' : 'conditions générales de vente' !!}.{{ $note ?? '' }}@if ($errors->has('cgv'))<small class="e">{{ $errors->first('cgv') }}</small>@endif</span></label>

<p class="w muted ep-rgpd">Vos coordonnées servent à traiter la commande : paiement par Stripe, livraison, facture et suivi. Voir la page <a href="{{ \Appolo\Cms\Models\Page::lienConfidentialite() }}">Confidentialité</a>.</p>
