{{-- Diagnostic offert : l'envoi lance l'analyse (DiagnosticController) et mène à la page de résultat. Module désactivé : bloc vide. --}}
@if (\Appolo\Cms\Support\Modules::actif('diagnostic'))
@php($cible = session('_old_input._formulaire') === 'diagnostic')
@php($old = fn (string $k, $defaut = null) => $cible ? old($k, $defaut) : $defaut)
@php($err = fn (string $k) => $cible ? $errors->first($k) : null)
@php($id = 'diag')
<div class="in form-wrap">
    <div>
        <h2>{{ \Appolo\Cms\Support\Texte::emphase(($data['titre'] ?? null) ?: 'Le diagnostic offert de votre site') }}</h2>
        @if (filled($data['texte'] ?? null))<p class="lede">{{ $data['texte'] }}</p>@endif
        @if (count($etapes = array_values(array_filter((array) ($data['etapes'] ?? []), 'filled'))))
            @if (filled($data['etapes_titre'] ?? null))<h3 class="next-t">{{ $data['etapes_titre'] }}</h3>@endif
            <div class="next">
                @foreach ($etapes as $i => $etape)<div><b>{{ $i + 1 }}</b><p>{{ $etape }}</p></div>@endforeach
            </div>
        @endif
    </div>
    <form class="f" id="diagnostic" method="post" action="{{ route('diagnostics.store') }}" novalidate>
        @csrf
        <input type="hidden" name="_formulaire" value="diagnostic">
        <input type="hidden" name="jeton" value="{{ \Appolo\Cms\Support\AntiSpam::jeton() }}">
        <div class="piege" aria-hidden="true"><label for="{{ $id }}-web">Ne pas remplir</label><input id="{{ $id }}-web" name="site_web" tabindex="-1" autocomplete="off"></div>

        @if ($cible && $errors->any())
            <p class="f-err w" role="alert">Vérifiez les champs signalés ci-dessous.</p>
        @endif

        @foreach (array_filter([
            ['site', 'Adresse de votre site', 'text', true, 'url', 'w', 'www.votre-site.fr'],
            ['prenom', 'Prénom', 'text', true, 'given-name', 'demi', null],
            ['nom', 'Nom', 'text', true, 'family-name', 'demi', null],
            ['email', 'E-mail (pour recevoir le rapport)', 'email', true, 'email', 'w', null],
            ($data['telephone'] ?? true) ? ['telephone', 'Téléphone (facultatif)', 'tel', false, 'tel', '', null] : null,
            ($data['societe'] ?? true) ? ['societe', 'Structure (facultatif)', 'text', false, 'organization', '', null] : null,
        ]) as [$name, $label, $input, $requis, $auto, $classe, $exemple])
            <div @class(['fld', $classe => $classe !== '', 'err' => $err($name)])>
                <label for="{{ $id }}-{{ $name }}">{{ $label }}</label>
                <input id="{{ $id }}-{{ $name }}" name="{{ $name }}" type="{{ $input }}" value="{{ $old($name) }}" autocomplete="{{ $auto }}" @if ($name === 'site') inputmode="url" autocapitalize="off" spellcheck="false" @endif @if ($exemple) placeholder="{{ $exemple }}" @endif @if ($requis) required aria-required="true" @endif @if ($err($name)) aria-invalid="true" aria-describedby="{{ $id }}-{{ $name }}-e" @endif>
                @if ($err($name))<small class="e" id="{{ $id }}-{{ $name }}-e">{{ $err($name) }}</small>@endif
            </div>
        @endforeach

        <label @class(['consent', 'err' => $err('consentement')])><input type="checkbox" name="consentement" value="1" required @checked($old('consentement'))> <span>J'accepte que {{ \Appolo\Cms\Models\Setting::get('raison_sociale') }} analyse ce site, m'envoie le rapport et me recontacte (voir la page <a href="{{ \Appolo\Cms\Models\Page::lienConfidentialite() }}">Confidentialité</a>).@if ($err('consentement'))<small class="e">{{ $err('consentement') }}</small>@endif</span></label>
        <button class="btn p" type="submit">{{ ($data['bouton'] ?? null) ?: 'Lancer le diagnostic' }}</button>
    </form>
</div>
@endif
