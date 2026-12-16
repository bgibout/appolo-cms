@extends('cms::layouts.site')

@section('content')
    @php($pro = $client?->estPro())
    <section class="sec esp-normal panier">
        <div class="in">
            @include('cms::boutique._ariane')
            <h1>{{ $titre }}</h1>
            @include('cms::boutique._etapes', ['etape' => 2])
            <div class="commande">
                <form class="f ep-form ep-large" method="post" action="{{ route('boutique.commander') }}" novalidate>
                    @csrf
                    @if ($errors->any())<p class="f-err w" role="alert">{{ $errors->first('gestion') ?: 'Vérifiez les champs signalés ci-dessous.' }}</p>@endif
                    @if ($pro)
                        <p class="w ep-etat ok">Commande au nom de <b>{{ $client->societe }}</b>, aux prix pros. Facture dans votre espace pro.</p>
                        @include('cms::boutique._livraison', ['toujours' => true, 'nomLivraison' => $client->societe, 'telephone' => $client->telephone])
                    @else
                        <h2 class="w">Vos coordonnées</h2>
                        @if ($entreprises ?? false)
                            {{-- Article vendu aux entreprises seulement : SIRET d'un établissement en activité, contrôlé par la gestion. --}}
                            <input type="hidden" name="type" value="entreprise">
                            <p class="w ep-etat">Votre panier compte un article réservé aux entreprises : indiquez votre raison sociale et votre SIRET.</p>
                            @include('cms::boutique._champ', ['nom' => 'societe', 'libelle' => 'Raison sociale', 'auto' => 'organization', 'requis' => true, 'valeur' => $client?->societe])
                            @include('cms::boutique._champ', ['nom' => 'siret', 'libelle' => 'SIRET', 'requis' => true, 'attrs' => 'inputmode="numeric" maxlength="17"', 'valeur' => $client?->siret])
                        @else
                        <fieldset class="w choix-type">
                            <legend>Vous commandez</legend>
                            <label><input type="radio" name="type" value="particulier" @checked(old('type', 'particulier') === 'particulier')> en tant que particulier</label>
                            <label><input type="radio" name="type" value="entreprise" @checked(old('type') === 'entreprise')> pour une entreprise ou un organisme</label>
                        </fieldset>
                        @include('cms::boutique._champ', ['nom' => 'societe', 'libelle' => 'Raison sociale (entreprise)', 'auto' => 'organization', 'valeur' => $client?->societe])
                        @include('cms::boutique._champ', ['nom' => 'siret', 'libelle' => 'SIRET (entreprise, facultatif)', 'attrs' => 'inputmode="numeric" maxlength="14"', 'valeur' => $client?->siret])
                        @endif
                        @include('cms::boutique._champ', ['nom' => 'prenom', 'libelle' => 'Prénom', 'auto' => 'given-name', 'requis' => true, 'valeur' => $client?->prenom])
                        @include('cms::boutique._champ', ['nom' => 'nom', 'libelle' => 'Nom', 'auto' => 'family-name', 'requis' => true, 'valeur' => $client?->nom])
                        @include('cms::boutique._champ', ['nom' => 'email', 'libelle' => 'Adresse e-mail', 'type' => 'email', 'auto' => 'email', 'requis' => true, 'valeur' => $client?->email])
                        @include('cms::boutique._champ', ['nom' => 'telephone', 'libelle' => 'Téléphone', 'type' => 'tel', 'auto' => 'tel', 'requis' => true, 'valeur' => $client?->telephone])
                        <h2 class="w">Adresse de facturation</h2>
                        @include('cms::boutique._champ', ['nom' => 'adresse', 'libelle' => 'Adresse', 'classe' => 'w', 'auto' => 'billing address-line1', 'requis' => true])
                        @include('cms::boutique._champ', ['nom' => 'adresse2', 'libelle' => 'Complément (facultatif)', 'classe' => 'w', 'auto' => 'billing address-line2'])
                        @include('cms::boutique._champ', ['nom' => 'code_postal', 'libelle' => 'Code postal', 'auto' => 'billing postal-code', 'requis' => true, 'attrs' => 'inputmode="numeric" maxlength="5"'])
                        @include('cms::boutique._champ', ['nom' => 'ville', 'libelle' => 'Ville', 'auto' => 'billing address-level2', 'requis' => true])
                        @include('cms::boutique._livraison')
                    @endif
                    @include('cms::boutique._cgv', ['note' => $pro || ($entreprises ?? false) ? '' : ' Particuliers : droit de rétractation de 14 jours après la réception.'])
                    <button class="btn p" type="submit">Payer par carte</button>
                    <p class="w muted">Paiement sécurisé par Stripe. Vous revenez ensuite sur ce site.</p>
                </form>
                <aside class="commande-recap">
                    <h2>Récapitulatif</h2>
                    <ul>
                        @foreach ($devis['lines'] ?? [] as $ligne)
                            <li><span>{{ $ligne['quantity'] }} × {{ $ligne['label'] }}</span><b>{{ \Appolo\Cms\Boutique\Offre::euros((string) $ligne['line_total_ht']) }} HT</b></li>
                        @endforeach
                    </ul>
                    @include('cms::boutique._totaux')
                    <p><a href="{{ route('boutique.panier') }}">Modifier le panier</a></p>
                </aside>
            </div>
        </div>
    </section>
@endsection
