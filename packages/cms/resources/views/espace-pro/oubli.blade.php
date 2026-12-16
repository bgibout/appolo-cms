@extends('cms::layouts.site')

@section('content')
    <x-espace-pro-cadre :titre="$titre" centre>
        <form class="f ep-form" method="post" action="{{ route('espace-pro.envoyer-lien') }}">
            @csrf
            <p class="w">Indiquez l'adresse de votre compte pro : nous vous envoyons un lien pour choisir un mot de passe.</p>
            @if ($errors->any())<p class="f-err w" role="alert">{{ $errors->first() }}</p>@endif
            <div class="fld w"><label for="ep-email">Adresse e-mail</label><input id="ep-email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></div>
            <button class="btn p" type="submit">Recevoir le lien</button>
            <p class="w"><a href="{{ route('espace-pro.connexion') }}">Retour à la connexion</a></p>
        </form>
    </x-espace-pro-cadre>
@endsection
