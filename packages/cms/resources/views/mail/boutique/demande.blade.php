<x-mail::message>
Bonjour {{ $client->prenom ?: $client->societe }},

nous avons bien reçu votre demande de compte pro pour **{{ $client->societe }}** (SIRET {{ $client->siret }}). Nous la vérifions et vous écrivons dès que votre compte est ouvert.

En attendant, la boutique reste ouverte aux prix publics.

{{ \Appolo\Cms\Models\Setting::siteName() }}
</x-mail::message>
