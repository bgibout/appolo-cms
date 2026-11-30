{{-- Formulaire de démo, de devis ou de contact : envoi vers DemandeController (enregistrement, puis APPOLO Gestion).
     Sa structure (étapes, intitulés, téléphone, champs complémentaires) se règle dans le bloc. --}}
@php($F = \Appolo\Cms\Blocks\Formulaire::class)
@php($type = array_key_exists($data['type'] ?? '', \Appolo\Cms\Models\Demande::FORMULAIRES) ? $data['type'] : 'demo')
@php($contact = $type === 'contact')
@php($id = 'f-'.$type)
@php($telRequis = (bool) ($data['telephone_obligatoire'] ?? $type === 'demo'))
@php($socRequise = (bool) ($data['societe_obligatoire'] ?? ! $contact))
@php($textes = [
    'demo' => ['Demander une démo', 'Demander ma démo', 'Votre projet (facultatif)'],
    'devis' => ['Demander un devis', 'Demander mon devis', 'Votre projet (facultatif)'],
    'contact' => ['Nous écrire', 'Envoyer mon message', 'Votre message'],
][$type])
@php($extras = $F::extraFields($data))
{{-- Rang du bloc parmi les formulaires de la page : le contrôleur y relit la structure, jamais dans ce qui est envoyé. --}}
@php($rang = $page ? collect($page->blocks ?? [])->where('type', 'formulaire')->values()->search(fn ($b) => ($b['data'] ?? []) == $data) : false)
{{-- Le formulaire envoyé ou en erreur revient sur cette page : seuls ses propres champs reprennent leur valeur. --}}
@php($cible = session('_old_input._formulaire') === $type)
@php($old = fn (string $k, $defaut = null) => $cible ? old($k, $defaut) : $defaut)
@php($err = fn (string $k) => $cible ? $errors->first($k) : null)
@php($origine = request()->headers->get('referer'))
<div class="in form-wrap">
    <div>
        <h2>{{ ($data['titre'] ?? null) ?: $textes[0] }}</h2>
        @if (filled($data['texte'] ?? null))<p class="lede">{{ $data['texte'] }}</p>@endif
        @if (count($etapes = array_values(array_filter((array) ($data['etapes'] ?? []), 'filled'))))
            @if (filled($data['etapes_titre'] ?? null))<h3 class="next-t">{{ $data['etapes_titre'] }}</h3>@endif
            <div class="next">
                @foreach ($etapes as $i => $etape)<div><b>{{ $i + 1 }}</b><p>{{ $etape }}</p></div>@endforeach
            </div>
        @endif
    </div>
    @if (session('demande_envoyee') === $type)
        <div class="f-ok" id="formulaire" role="status">
            <h3>Merci{{ session('demande_prenom') ? ', '.session('demande_prenom') : '' }}, votre demande est bien reçue.</h3>
            <p>{{ ($data['texte_merci'] ?? null) ?: 'Nous revenons vers vous sous un jour ouvré.' }}</p>
        </div>
    @else
        <form class="f" id="formulaire" method="post" action="{{ route('demandes.store', $type) }}" novalidate>
            @csrf
            <input type="hidden" name="_formulaire" value="{{ $type }}">
            <input type="hidden" name="jeton" value="{{ \Appolo\Cms\Support\AntiSpam::jeton() }}">
            <input type="hidden" name="merci" value="{{ $data['page_merci'] ?? '' }}">
            @if ($page && $rang !== false)
                <input type="hidden" name="page" value="{{ $page->id }}">
                <input type="hidden" name="bloc" value="{{ $rang }}">
            @endif
            <input type="hidden" name="origine" value="{{ $old('origine', $origine) }}">
            <input type="hidden" name="bouton" value="{{ $old('bouton') }}" data-bouton>
            <div class="piege" aria-hidden="true"><label for="{{ $id }}-web">Ne pas remplir</label><input id="{{ $id }}-web" name="site_web" tabindex="-1" autocomplete="off"></div>

            @if ($cible && $errors->any())
                <p class="f-err w" role="alert">Vérifiez les champs signalés ci-dessous.</p>
            @endif

            @foreach ([
                ['prenom', 'Prénom', 'text', true, 'given-name'],
                ['nom', 'Nom', 'text', true, 'family-name'],
                ['email', 'E-mail', 'email', true, 'email'],
                ['telephone', $telRequis ? 'Téléphone' : 'Téléphone (facultatif)', 'tel', $telRequis, 'tel'],
                ['societe', (($data['libelle_societe'] ?? null) ?: 'Structure').($socRequise ? '' : ' (facultatif)'), 'text', $socRequise, 'organization'],
            ] as [$name, $label, $input, $requis, $auto])
                <div @class(['fld', 'demi' => in_array($name, ['prenom', 'nom'], true), 'w' => $name === 'societe', 'err' => $err($name)])>
                    <label for="{{ $id }}-{{ $name }}">{{ $label }}</label>
                    <input id="{{ $id }}-{{ $name }}" name="{{ $name }}" type="{{ $input }}" value="{{ $old($name) }}" autocomplete="{{ $auto }}" @if ($name === 'societe' && filled($data['exemple_societe'] ?? null)) placeholder="{{ $data['exemple_societe'] }}" @endif @if ($requis) required aria-required="true" @endif @if ($err($name)) aria-invalid="true" aria-describedby="{{ $id }}-{{ $name }}-e" @endif>
                    @if ($err($name))<small class="e" id="{{ $id }}-{{ $name }}-e">{{ $err($name) }}</small>@endif
                </div>
            @endforeach

            @foreach ($extras as $f)
                @php($n = $f['nom'])
                @if ($f['type'] === 'case')
                    <label @class(['consent', 'w', 'err' => $err($n)])><input type="checkbox" name="{{ $n }}" value="1" @checked($old($n)) @if ($f['obligatoire']) required @endif> <span>{{ $f['libelle'] }}@if (filled($f['aide']))<small>{{ $f['aide'] }}</small>@endif @if ($err($n))<small class="e">{{ $err($n) }}</small>@endif</span></label>
                    @continue
                @endif
                @if ($f['type'] === 'cases')
                    <fieldset @class(['fld', 'w', 'choix', 'err' => $err($n)])>
                        <legend>{{ $f['libelle'] }}@unless ($f['obligatoire']) (facultatif)@endunless</legend>
                        @foreach ($f['choix'] as $choix)<label><input type="checkbox" name="{{ $n }}[]" value="{{ $choix }}" @checked(in_array($choix, (array) $old($n, []), true))> {{ $choix }}</label>@endforeach
                        @if (filled($f['aide']))<small>{{ $f['aide'] }}</small>@endif
                        @if ($err($n))<small class="e">{{ $err($n) }}</small>@endif
                    </fieldset>
                    @continue
                @endif
                <div @class(['fld', 'w' => $f['pleine_largeur'], 'err' => $err($n)])>
                    <label for="{{ $id }}-{{ $n }}">{{ $f['libelle'] }}@unless ($f['obligatoire']) (facultatif)@endunless</label>
                    @if ($f['type'] === 'liste')
                        <select id="{{ $id }}-{{ $n }}" name="{{ $n }}" @if ($f['obligatoire']) required aria-required="true" @endif>
                            <option value="">Choisir…</option>
                            @foreach ($f['choix'] as $choix)<option value="{{ $choix }}" @selected($old($n) === $choix)>{{ $choix }}</option>@endforeach
                        </select>
                    @elseif ($f['type'] === 'zone')
                        <textarea id="{{ $id }}-{{ $n }}" name="{{ $n }}" maxlength="5000" @if ($f['obligatoire']) required aria-required="true" @endif>{{ $old($n) }}</textarea>
                    @else
                        <input id="{{ $id }}-{{ $n }}" name="{{ $n }}" type="{{ ['nombre' => 'number', 'mois' => 'month', 'date' => 'date'][$f['type']] ?? 'text' }}" @if ($f['type'] === 'nombre') min="0" inputmode="numeric" @endif value="{{ $old($n) }}" @if ($f['obligatoire']) required aria-required="true" @endif @if ($err($n)) aria-invalid="true" @endif>
                    @endif
                    @if (filled($f['aide']))<small>{{ $f['aide'] }}</small>@endif
                    @if ($err($n))<small class="e">{{ $err($n) }}</small>@endif
                </div>
            @endforeach

            <div @class(['fld', 'w', 'err' => $err('message')])>
                <label for="{{ $id }}-message">{{ ($data['libelle_message'] ?? null) ?: $textes[2] }}</label>
                <textarea id="{{ $id }}-message" name="message" maxlength="5000" @if ($contact) required aria-required="true" @endif @if ($err('message')) aria-invalid="true" @endif>{{ $old('message') }}</textarea>
                @if ($err('message'))<small class="e">{{ $err('message') }}</small>@endif
            </div>

            {{-- Champ facultatif replié : le formulaire paraît plus court, rien n'est retiré. --}}
            <details class="fld w plus" @if (filled($old('fonction'))) open @endif>
                <summary>Ajouter une précision <span>(fonction)</span></summary>
                <div class="plus-in">
                    <div class="fld">
                        <label for="{{ $id }}-fonction">Fonction (facultatif)</label>
                        <input id="{{ $id }}-fonction" name="fonction" type="text" value="{{ $old('fonction') }}" autocomplete="organization-title">
                    </div>
                </div>
            </details>
            <label @class(['consent', 'err' => $err('consentement')])><input type="checkbox" name="consentement" value="1" required @checked($old('consentement'))> <span>J'accepte que {{ \Appolo\Cms\Models\Setting::get('raison_sociale') }} utilise ces informations pour me recontacter (voir la page <a href="{{ \Appolo\Cms\Models\Page::lienConfidentialite() }}">Confidentialité</a>).@if ($err('consentement'))<small class="e">{{ $err('consentement') }}</small>@endif</span></label>
            <button class="btn p" type="submit">{{ $textes[1] }}</button>
        </form>
    @endif
</div>
