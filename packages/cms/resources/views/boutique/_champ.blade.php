{{-- Champ de formulaire de la boutique : libellé, valeur gardée, erreur. --}}
<div @class(['fld', $classe ?? '', 'err' => $errors->has($nom)])>
    <label for="c-{{ $nom }}">{{ $libelle }}</label>
    <input id="c-{{ $nom }}" type="{{ $type ?? 'text' }}" name="{{ $nom }}" value="{{ old($nom, $valeur ?? '') }}" @if ($auto ?? null) autocomplete="{{ $auto }}" @endif @if ($requis ?? false) required @endif @if ($attrs ?? null) {!! $attrs !!} @endif>
    @if ($errors->has($nom))<small class="e">{{ $errors->first($nom) }}</small>@endif
</div>
