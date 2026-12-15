<x-mail::message>
Bonjour {{ $client->prenom ?: $client->societe }},

@if ($client->estPro())
votre compte pro pour **{{ $client->societe }}** est ouvert : vous voyez désormais nos prix professionnels et pouvez commander en ligne.

<x-mail::button :url="route('espace-pro.connexion')">
Me connecter
</x-mail::button>
@else
nous ne pouvons pas ouvrir de compte pro pour **{{ $client->societe }}**.
@if (filled($client->note))

{{ $client->note }}
@endif

Vous pouvez toujours commander dans la boutique aux prix publics, ou répondre à ce message pour en parler.
@endif

{{ \Appolo\Cms\Models\Setting::siteName() }}
</x-mail::message>
