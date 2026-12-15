<x-mail::message>
Bonjour,

pour choisir un nouveau mot de passe de votre espace pro, suivez ce lien (valable une heure) :

<x-mail::button :url="$lien">
Choisir mon mot de passe
</x-mail::button>

Vous n'avez rien demandé ? Ignorez ce message : votre mot de passe ne change pas.

{{ \Appolo\Cms\Models\Setting::siteName() }}
</x-mail::message>
