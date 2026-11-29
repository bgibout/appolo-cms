{{-- Fiche du projet : client, année, services, lien. Dans la ligne sous le chapô ou dans l'encadré « En bref ». --}}
@if (filled($realisation->client))<div><dt>Client</dt><dd>{{ $realisation->client }}</dd></div>@endif
@if ($realisation->annee)<div><dt>Année</dt><dd>{{ $realisation->annee }}</dd></div>@endif
@if (count($labels))<div><dt>{{ count($labels) > 1 ? 'Services' : 'Service' }}</dt><dd>{{ implode(', ', $labels) }}</dd></div>@endif
@if (filled($realisation->lien))<div><dt>En ligne</dt><dd><a href="{{ $realisation->lien }}" rel="noopener" target="_blank">{{ preg_replace('~^https?://(www\.)?~', '', rtrim($realisation->lien, '/')) }} ↗</a></dd></div>@endif
