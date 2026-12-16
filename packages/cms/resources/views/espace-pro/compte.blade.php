@extends('cms::layouts.site')

@section('content')
    <x-espace-pro-cadre :titre="$titre">
        <div class="ep-tete">
            <div>
                <p class="eyebrow">{{ $client->societe }}</p>
                <p class="muted">{{ $client->nomComplet() }} · {{ $client->email }} · SIRET {{ trim(chunk_split(substr($client->siret, 0, 9), 3, ' ')).' '.substr($client->siret, 9) }}</p>
            </div>
            <form method="post" action="{{ route('espace-pro.deconnexion') }}">@csrf<button class="btn s" type="submit">Me déconnecter</button></form>
        </div>

        @if ($client->statut === \Appolo\Cms\Models\ClientBoutique::PENDING)
            <div class="ep-etat attente"><b>Demande en cours de validation.</b> Nous vérifions votre entreprise et vous écrivons dès que votre compte pro est ouvert. En attendant, la boutique reste ouverte aux prix publics.</div>
        @elseif ($client->statut === \Appolo\Cms\Models\ClientBoutique::REFUSED)
            <div class="ep-etat refuse"><b>Nous ne pouvons pas ouvrir de compte pro pour cette entreprise.</b>@if (filled($client->note)) {{ $client->note }}@endif Vous pouvez toujours commander aux prix publics.</div>
        @else
            <div class="ep-etat ok"><b>Compte pro ouvert.</b> Vous voyez nos prix professionnels HT dans la <a href="/boutique">boutique</a>.</div>
            @if ($errors->has('commande'))<p class="f-err" role="alert">{{ $errors->first('commande') }}</p>@endif
            @if (count($commandes ?? []) && count($commandes[0]['lines'] ?? []))
                <form class="ep-recommande" method="post" action="{{ route('espace-pro.recommander', $commandes[0]['reference']) }}">@csrf<button class="btn p" type="submit">Recommander ma dernière commande</button></form>
            @endif
            @include('cms::espace-pro._catalogue', ['titreCatalogue' => 'Catalogue pro'])

            <h2>Mes commandes</h2>
            @if ($commandes === null)
                <p class="muted">Vos commandes sont momentanément indisponibles : réessayez dans quelques minutes.</p>
            @elseif (count($commandes) === 0)
                <p class="muted">Aucune commande en ligne pour le moment.</p>
            @else
                <div class="ep-table" role="region" aria-label="Mes commandes" tabindex="0">
                    <table>
                        <thead><tr><th>Commande</th><th>Date</th><th>État</th><th class="n">Total TTC</th><th>Suivi</th><th>Facture</th><th><span class="sr">Recommander</span></th></tr></thead>
                        <tbody>
                            @foreach ($commandes as $c)
                                <tr>
                                    <td>{{ $c['reference'] }}</td>
                                    <td>{{ filled($c['order_date'] ?? null) ? \Illuminate\Support\Carbon::parse($c['order_date'])->format('d/m/Y') : '—' }}</td>
                                    <td>{{ \Appolo\Cms\Http\Controllers\EspaceProController::STATUTS_COMMANDE[$c['status'] ?? ''] ?? '—' }}</td>
                                    <td class="n">{{ \Appolo\Cms\Boutique\Offre::euros((string) ($c['total_ttc'] ?? '0')) }}</td>
                                    <td>{{ trim(($c['carrier'] ?? '').' '.($c['tracking_number'] ?? '')) ?: '—' }}</td>
                                    <td>@if (! empty($c['invoice']))<a href="{{ route('espace-pro.facture', $c['reference']) }}">{{ $c['invoice']['number'] ?? 'PDF' }}</a>@else — @endif</td>
                                    <td>@if (count($c['lines'] ?? []))<form method="post" action="{{ route('espace-pro.recommander', $c['reference']) }}">@csrf<button class="lien" type="submit" aria-label="Recommander la commande {{ $c['reference'] }}">Recommander</button></form>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif

        <details class="plus ep-mdp">
            <summary>Changer mon mot de passe</summary>
            <form class="f ep-form" method="post" action="{{ route('espace-pro.changer') }}">
                @csrf
                @if ($errors->any())<p class="f-err w" role="alert">{{ $errors->first() }}</p>@endif
                <div class="fld w"><label for="ep-actuel">Mot de passe actuel</label><input id="ep-actuel" type="password" name="actuel" autocomplete="current-password" required></div>
                <div class="fld"><label for="ep-mdp">Nouveau mot de passe</label><input id="ep-mdp" type="password" name="password" autocomplete="new-password" required></div>
                <div class="fld"><label for="ep-mdp2">Nouveau, encore</label><input id="ep-mdp2" type="password" name="password_confirmation" autocomplete="new-password" required></div>
                <button class="btn s" type="submit">Changer</button>
            </form>
        </details>
    </x-espace-pro-cadre>
@endsection
