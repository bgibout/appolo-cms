@php($s = \Appolo\Cms\Models\Setting::class)
<div class="in contact-split">
    <div>
        <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['texte'] ?? null" :options="$options" />
        <x-boutons :boutons="$data['boutons'] ?? []" />
    </div>
    <div class="contact-card">
        <p class="cc-nom"><b>{{ $s::get('raison_sociale') }}</b></p>
        @if ($s::get('adresse'))<p class="cc-l"><span class="cc-ic"><x-icone nom="localisation" /></span><span>{{ $s::get('adresse') }}@if ($s::get('carte_url'))<br><a href="{{ $s::get('carte_url') }}" target="_blank" rel="noopener">Voir sur la carte</a>@endif</span></p>@endif
        @if ($s::get('telephone'))<p class="cc-l"><span class="cc-ic"><x-icone nom="telephone" /></span><span><span class="cc-k">Téléphone</span><a href="tel:{{ preg_replace('/\s+/', '', $s::get('telephone')) }}">{{ $s::get('telephone') }}</a></span></p>@endif
        @if ($s::get('email'))<p class="cc-l"><span class="cc-ic"><x-icone nom="mail" /></span><span><span class="cc-k">E-mail</span><a href="mailto:{{ $s::get('email') }}">{{ $s::get('email') }}</a></span></p>@endif
    </div>
</div>
