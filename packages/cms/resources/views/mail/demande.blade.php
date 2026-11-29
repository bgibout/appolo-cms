<x-mail::message>
# {{ $demande->intitule() }} · {{ \Appolo\Cms\Models\Setting::siteName() }}

APPOLO Gestion n'a pas pris cette demande ({{ \Appolo\Cms\Models\Demande::GESTION[$demande->gestion_status] ?? 'non envoyée' }}). Elle repartira vers Gestion automatiquement ; en attendant, répondez directement à cet e-mail.

**{{ $demande->nomComplet() }}**@if ($demande->societe), {{ $demande->societe }}@endif<br>
{{ $demande->email }}@if ($demande->telephone) · {{ $demande->telephone }}@endif

@foreach ($demande->details() as $libelle => $valeur)
- {{ $libelle }} : {{ $valeur }}
@endforeach

@if (filled($demande->message))
<x-mail::panel>
{{ $demande->message }}
</x-mail::panel>
@endif

<x-mail::button :url="url('/admin/demandes')">Voir les demandes</x-mail::button>
</x-mail::message>
