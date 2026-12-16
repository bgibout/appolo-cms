@extends('cms::layouts.site')

@section('content')
    <x-espace-pro-cadre :titre="$titre">
        {{-- Accès privilégié : avantages du compte pro (une ligne « Titre : explication » par avantage) au-dessus de la connexion. --}}
        @php($avantages = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) \Appolo\Cms\Models\Setting::get('espace_pro_avantages'))))))
        @if (count($avantages))
            <ul class="ep-avantages">
                @foreach ($avantages as $avantage)
                    @php([$tAv, $xAv] = array_pad(array_map('trim', explode(':', $avantage, 2)), 2, null))
                    <li><b>{{ $tAv }}</b>@if (filled($xAv))<span>{{ $xAv }}</span>@endif</li>
                @endforeach
            </ul>
        @endif
        <div class="ep-deux">
            <form class="f ep-form" method="post" action="{{ route('espace-pro.connecter') }}">
                @csrf
                <h2 class="w">Se connecter</h2>
                @if ($errors->any())<p class="f-err w" role="alert">{{ $errors->first() }}</p>@endif
                <div class="fld w"><label for="ep-email">Adresse e-mail</label><input id="ep-email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></div>
                <div class="fld w"><label for="ep-mdp">Mot de passe</label><input id="ep-mdp" type="password" name="password" autocomplete="current-password" required></div>
                <label class="consent"><input type="checkbox" name="souvenir" value="1"> <span>Rester connecté sur cet appareil</span></label>
                <button class="btn p" type="submit">Me connecter</button>
                <p class="w"><a href="{{ route('espace-pro.mot-de-passe') }}">Mot de passe oublié ?</a></p>
            </form>
            <div class="ep-aside">
                <h2>Pas encore de compte pro ?</h2>
                <p>Entreprises, collectivités, établissements : ouvrez un compte pro pour voir nos prix professionnels HT et commander en ligne.</p>
                <p>Nous vérifions votre SIRET puis validons votre compte, en général sous un jour ouvré.</p>
                <p><a class="btn s" href="{{ route('espace-pro.demande') }}">Demander un compte pro</a></p>
            </div>
        </div>
        @include('cms::espace-pro._catalogue', ['titreCatalogue' => 'Réservé aux professionnels'])
    </x-espace-pro-cadre>
@endsection
