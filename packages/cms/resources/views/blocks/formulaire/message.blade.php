{{-- Champ message du formulaire, en clair ou replié dans « Ajouter une précision » (voir blocks/formulaire). --}}
<div @class(['fld', 'w', 'err' => $err('message')])>
    <label for="{{ $id }}-message">{{ ($data['libelle_message'] ?? null) ?: $textes[2] }}</label>
    <textarea id="{{ $id }}-message" name="message" maxlength="5000" @if (filled($data['exemple_message'] ?? null)) placeholder="{{ $data['exemple_message'] }}" @endif @if ($contact) required aria-required="true" @endif @if ($err('message')) aria-invalid="true" @endif>{{ $old('message') }}</textarea>
    @if ($err('message'))<small class="e">{{ $err('message') }}</small>@endif
</div>
