@extends('cms::layouts.site')

@section('content')
    @php($err = fn (string $champ) => $errors->first($champ))
    <x-espace-pro-cadre :titre="$titre">
        <p class="lede">Votre SIRET est vérifié dans le répertoire SIRENE. Nous validons ensuite votre compte et vous écrivons dès qu'il est ouvert.</p>
        {{-- Formulaire à gauche ; à droite, ce que le compte apporte et les étapes, qui restent à l'écran pendant la saisie. --}}
        <div class="ep-demande">
        <form class="f ep-form ep-large" method="post" action="{{ route('espace-pro.demander') }}" data-siret="{{ url('/espace-pro/siret') }}" novalidate>
            @csrf
            <input type="hidden" name="jeton" value="{{ \Appolo\Cms\Support\AntiSpam::jeton() }}">
            <div class="piege" aria-hidden="true"><label for="ep-web">Ne pas remplir</label><input id="ep-web" name="site_web" tabindex="-1" autocomplete="off"></div>
            @if ($errors->any())<p class="f-err w" role="alert">Vérifiez les champs signalés ci-dessous.</p>@endif
            @foreach ([
                ['siret', 'SIRET', 'text', 'off', true, 'w'],
                ['societe', 'Raison sociale', 'text', 'organization', true, 'w'],
                ['prenom', 'Prénom', 'text', 'given-name', true, ''],
                ['nom', 'Nom', 'text', 'family-name', true, ''],
                ['email', 'Adresse e-mail', 'email', 'email', true, ''],
                ['telephone', 'Téléphone', 'tel', 'tel', true, ''],
                ['activite', 'Activité (facultatif)', 'text', 'off', false, 'w'],
            ] as [$champ, $libelle, $type, $auto, $requis, $classe])
                <div @class(['fld', $classe, 'err' => $err($champ)])>
                    <label for="ep-{{ $champ }}">{{ $libelle }}</label>
                    <input id="ep-{{ $champ }}" type="{{ $type }}" name="{{ $champ }}" value="{{ old($champ) }}" autocomplete="{{ $auto }}" @if ($requis) required @endif @if ($champ === 'siret') inputmode="numeric" maxlength="17" @endif>
                    @if ($champ === 'siret')<small class="ep-siret" aria-live="polite"></small>@endif
                    @if ($err($champ))<small class="e">{{ $err($champ) }}</small>@endif
                </div>
            @endforeach
            <div @class(['fld', 'w', 'err' => $err('message')])><label for="ep-message">Message (facultatif)</label><textarea id="ep-message" name="message" maxlength="2000">{{ old('message') }}</textarea>@if ($err('message'))<small class="e">{{ $err('message') }}</small>@endif</div>
            <div @class(['fld', 'err' => $err('password')])><label for="ep-mdp">Mot de passe (10 caractères au moins)</label><input id="ep-mdp" type="password" name="password" autocomplete="new-password" required>@if ($err('password'))<small class="e">{{ $err('password') }}</small>@endif</div>
            <div class="fld"><label for="ep-mdp2">Mot de passe, encore</label><input id="ep-mdp2" type="password" name="password_confirmation" autocomplete="new-password" required></div>
            <label @class(['consent', 'err' => $err('consentement')])><input type="checkbox" name="consentement" value="1" required @checked(old('consentement'))> <span>J'accepte que ces informations servent à ouvrir et gérer mon compte pro (voir la page <a href="/confidentialite">Confidentialité</a>).@if ($err('consentement'))<small class="e">{{ $err('consentement') }}</small>@endif</span></label>
            <button class="btn p" type="submit">Envoyer ma demande</button>
            <p class="w">Déjà un compte ? <a href="{{ route('espace-pro.connexion') }}">Se connecter</a></p>
        </form>
        <aside class="ep-aparte">
            @php($avantages = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) \Appolo\Cms\Models\Setting::get('espace_pro_avantages'))))))
            @if (count($avantages))
                <h2>Ce que vous obtenez</h2>
                <ul class="ep-aparte-liste">
                    @foreach ($avantages as $avantage)
                        @php([$tAv, $xAv] = array_pad(array_map('trim', explode(':', $avantage, 2)), 2, null))
                        <li><b>{{ $tAv }}</b>@if (filled($xAv))<span>{{ $xAv }}</span>@endif</li>
                    @endforeach
                </ul>
            @endif
            <h2>Comment ça se passe</h2>
            <ol class="ep-etapes">
                <li><b>Vous envoyez votre demande</b><span>Votre SIRET est contrôlé dans le répertoire SIRENE.</span></li>
                <li><b>Nous validons votre compte</b><span>En général sous un jour ouvré, puis nous vous écrivons.</span></li>
                <li><b>Vous commandez à vos prix</b><span>Connectez-vous : vos prix pros s'affichent sur tout le catalogue.</span></li>
            </ol>
        </aside>
        </div>
        <script>
            // Préremplit la raison sociale d'après SIRENE ; sans script, le serveur vérifie le SIRET à l'envoi.
            (() => {
                const form = document.querySelector('form[data-siret]'), champ = form?.querySelector('[name=siret]'), aide = form?.querySelector('.ep-siret'), societe = form?.querySelector('[name=societe]');
                if (!champ) return;
                let dernier = '';
                champ.addEventListener('blur', async () => {
                    const siret = champ.value.replace(/\D/g, '');
                    if (siret.length !== 14 || siret === dernier) return;
                    dernier = siret;
                    aide.textContent = 'Recherche dans SIRENE…';
                    try {
                        const r = await fetch(form.dataset.siret + '/' + siret, {headers: {Accept: 'application/json'}});
                        const d = await r.json();
                        if (!r.ok) { aide.textContent = d.message || 'SIRET introuvable.'; return; }
                        const e = d.etablissement;
                        aide.textContent = e.active === false ? 'Établissement fermé dans SIRENE.' : [e.name, [e.postal_code, e.city].filter(Boolean).join(' ')].filter(Boolean).join(' · ');
                        if (societe && !societe.value && e.name) societe.value = e.name;
                    } catch { aide.textContent = ''; }
                });
            })();
        </script>
    </x-espace-pro-cadre>
@endsection
