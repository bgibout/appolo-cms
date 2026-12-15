{{-- Bandeau de l'espace pro au-dessus du catalogue : connexion, ou compte connecté. Jamais dans l'aperçu de l'admin. --}}
@if (empty($preview))
    @php($client = \Appolo\Cms\Boutique\Offre::clientConnecte())
    <p class="boutique-barre">
        @if ($nombre = \Appolo\Cms\Boutique\Panier::nombre())<a href="{{ route('boutique.panier') }}">Panier ({{ $nombre }})</a>@endif
        @if ($client)
            <span>{{ $client->societe }}{{ $client->estPro() ? ' · prix pros' : ' · compte en cours de validation' }}</span><a href="{{ route('espace-pro') }}">Mon compte</a>
        @else
            <span>Professionnels :</span><a href="{{ route('espace-pro.connexion') }}">se connecter</a><a href="{{ route('espace-pro.demande') }}">demander un compte pro</a>
        @endif
    </p>
@endif
