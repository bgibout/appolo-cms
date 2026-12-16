@extends('cms::layouts.site')

@section('content')
    <x-espace-pro-cadre :titre="$titre" centre>
        <form class="f ep-form" method="post" action="{{ route('espace-pro.enregistrer') }}">
            @csrf
            <input type="hidden" name="jeton" value="{{ $jeton }}">
            @if ($invitation ?? false)<input type="hidden" name="invitation" value="1">@endif
            @if ($errors->any())<p class="f-err w" role="alert">{{ $errors->first() }}</p>@endif
            <div class="fld w"><label for="ep-email">Adresse e-mail</label><input id="ep-email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="username" required></div>
            <div class="fld w"><label for="ep-mdp">Nouveau mot de passe (10 caractères au moins)</label><input id="ep-mdp" type="password" name="password" autocomplete="new-password" required></div>
            <div class="fld w"><label for="ep-mdp2">Nouveau mot de passe, encore</label><input id="ep-mdp2" type="password" name="password_confirmation" autocomplete="new-password" required></div>
            <button class="btn p" type="submit">Enregistrer</button>
        </form>
    </x-espace-pro-cadre>
@endsection
