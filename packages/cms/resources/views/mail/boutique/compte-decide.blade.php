<x-mail::message>
Bonjour {{ $client->prenom ?: $client->societe }},

@if ($client->estPro() && $invitation)
notre boutique en ligne fait peau neuve, et votre compte pro pour **{{ $client->societe }}** vous y attend : mêmes prix professionnels, commande et paiement en ligne, factures dans votre espace pro.

@if ($motDePasse)
Connectez-vous avec votre adresse ({{ $client->email }}) et votre mot de passe habituel, ou choisissez-en un nouveau :
@else
Pour vous connecter, choisissez votre mot de passe (lien valable deux semaines) :
@endif

<x-mail::button :url="$invitation">
Choisir mon mot de passe
</x-mail::button>

@if ($motDePasse)
[Me connecter avec mon mot de passe habituel]({{ route('espace-pro.connexion') }})
@else
Lien expiré ? Utilisez « Mot de passe oublié » sur la page de connexion de votre espace pro.
@endif
@elseif ($client->estPro())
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
