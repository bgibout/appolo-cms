@extends('cms::layouts.site')

@section('content')
    @php($pro = $client?->estPro())
    @php($a = $offre['abonnement'])
    <section class="sec esp-normal panier">
        <div class="in">
            @include('cms::boutique._ariane')
            <h1>{{ $titre }}</h1>
            @include('cms::boutique._etapes', ['etape' => 2, 'premiere' => 'Formule'])
            <div class="commande">
                <form class="f ep-form ep-large" method="post" action="{{ route('boutique.souscrire', [$produit->slug, ...($offre['sku'] !== $produit->sku ? ['formule' => $offre['sku']] : [])]) }}" data-siret="{{ url('/espace-pro/siret') }}" novalidate>
                    @csrf
                    @if ($errors->any())<p class="f-err w" role="alert">{{ $errors->first('gestion') ?: 'Vérifiez les champs signalés ci-dessous.' }}</p>@endif
                    @if ($pro)
                        <p class="w ep-etat ok">Abonnement au nom de <b>{{ $client->societe }}</b>.</p>
                    @else
                        <p class="w muted">Réservé aux entreprises et organismes : votre SIRET est vérifié dans SIRENE, raison sociale et adresse de facturation en sont reprises.</p>
                        @include('cms::boutique._champ', ['nom' => 'siret', 'libelle' => 'SIRET', 'classe' => 'w', 'requis' => true, 'attrs' => 'inputmode="numeric" maxlength="17"', 'valeur' => $client?->siret])
                        @include('cms::boutique._champ', ['nom' => 'societe', 'libelle' => 'Raison sociale', 'classe' => 'w', 'auto' => 'organization', 'requis' => true, 'valeur' => $client?->societe])
                        @include('cms::boutique._champ', ['nom' => 'prenom', 'libelle' => 'Prénom', 'auto' => 'given-name', 'requis' => true, 'valeur' => $client?->prenom])
                        @include('cms::boutique._champ', ['nom' => 'nom', 'libelle' => 'Nom', 'auto' => 'family-name', 'requis' => true, 'valeur' => $client?->nom])
                        @include('cms::boutique._champ', ['nom' => 'email', 'libelle' => 'Adresse e-mail', 'type' => 'email', 'auto' => 'email', 'requis' => true, 'valeur' => $client?->email])
                        @include('cms::boutique._champ', ['nom' => 'telephone', 'libelle' => 'Téléphone', 'type' => 'tel', 'auto' => 'tel', 'requis' => true, 'valeur' => $client?->telephone])
                    @endif
                    @if (count($optionsOffre))
                        <div class="w"><p class="t-petit">Options</p>@include('cms::boutique._options', ['optionsOffre' => $optionsOffre, 'coches' => $coches])</div>
                    @endif
                    @include('cms::boutique._livraison', ['toujours' => true, 'nomLivraison' => $client?->societe, 'telephone' => $client?->telephone])
                    <label @class(['consent', 'err' => $errors->has('engagement')])><input type="checkbox" name="engagement" value="1" required @checked(old('engagement'))> <span>Je souscris un abonnement de {{ $a['mensualite'] }} par mois, {{ $a['engagement'] ? 'engagé '.$a['engagement'].' mois puis sans engagement' : 'sans engagement' }} (préavis d'un mois), prélevé chaque mois par carte ou prélèvement SEPA.@if ($errors->has('engagement'))<small class="e">{{ $errors->first('engagement') }}</small>@endif</span></label>
                    @include('cms::boutique._cgv')
                    <button class="btn p" type="submit">Souscrire et payer</button>
                    <p class="w muted">Paiement sécurisé par Stripe. Vous revenez ensuite sur ce site.</p>
                </form>
                <aside class="commande-recap">
                    @if ($produit->vignette())<figure class="commande-recap-img"><x-media :id="$produit->vignette()" sizes="120px" alt="" /></figure>@endif
                    <h2>{{ $produit->title }}</h2>
                    <p>{{ $a['libelle'] }}</p>
                    <dl class="panier-totaux">
                        <div><dt>À la commande</dt><dd>{{ $a['entree'] }}</dd></div>
                        <div><dt>Puis chaque mois</dt><dd>{{ $a['mensualite'] }}</dd></div>
                        @foreach ($optionsOffre as $o)@if (in_array($o['sku'], $coches, true))<div><dt>{{ $o['titre'] }}</dt><dd>{{ $o['prix'] }}</dd></div>@endif @endforeach
                        <div><dt>Engagement</dt><dd>{{ $a['engagement'] ? $a['engagement'].' mois' : 'Sans engagement' }}</dd></div>
                    </dl>
                    <p class="muted">La livraison, les options et la première mensualité sont payées avec les frais d'entrée. Montants TTC sur la page de paiement.</p>
                    <p><a href="{{ $produit->path() }}">Revoir les formules</a></p>
                </aside>
            </div>
            @unless ($pro)
                <script>
                    (() => {
                        const form = document.querySelector('form[data-siret]'), champ = form?.querySelector('[name=siret]'), societe = form?.querySelector('[name=societe]');
                        if (!champ) return;
                        champ.addEventListener('blur', async () => {
                            const siret = champ.value.replace(/\D/g, '');
                            if (siret.length !== 14 || societe.value) return;
                            try {
                                const r = await fetch(form.dataset.siret + '/' + siret, {headers: {Accept: 'application/json'}});
                                if (r.ok) { const e = (await r.json()).etablissement; if (e.name) societe.value = e.name; }
                            } catch {}
                        });
                    })();
                </script>
            @endunless
        </div>
    </section>
@endsection
