{{-- Bandeau de l'espace pro au-dessus du catalogue : connexion, ou compte connecté, et panier. Jamais dans l'aperçu de l'admin. --}}
@if (empty($preview))
    @php($client = \Appolo\Cms\Boutique\Offre::clientConnecte())
    <div class="boutique-barre">
        @if ($client)
            <p><span class="boutique-barre-pastille" aria-hidden="true"></span><b>{{ $client->societe }}</b> <span class="muted">{{ $client->estPro() ? '· prix pros affichés' : '· compte en cours de validation' }}</span></p>
            <p><a href="{{ route('espace-pro') }}">Mon compte</a>@if ($nombre = \Appolo\Cms\Boutique\Panier::nombre())<a class="btn s sm" href="{{ route('boutique.panier') }}">Panier ({{ $nombre }})</a>@endif</p>
        @else
            <p><b>Vous êtes un professionnel ?</b> <span class="muted">Vos prix négociés, vos présentoirs et vos factures.</span></p>
            <p><a href="{{ route('espace-pro.connexion') }}">Se connecter</a><a href="{{ route('espace-pro.demande') }}">Demander un compte pro</a>@if ($nombre = \Appolo\Cms\Boutique\Panier::nombre())<a class="btn s sm" href="{{ route('boutique.panier') }}">Panier ({{ $nombre }})</a>@endif</p>
        @endif
    </div>
@endif
