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
@php($sansFacultatif = ! empty($data['sans_mention_facultatif']))
{{-- Rang du bloc parmi les formulaires de la page : le contrôleur y relit la structure, jamais dans ce qui est envoyé. --}}
@php($rang = $page ? collect($page->blocks ?? [])->where('type', 'formulaire')->values()->search(fn ($b) => ($b['data'] ?? []) == $data) : false)
{{-- Le formulaire envoyé ou en erreur revient sur cette page : seuls ses propres champs reprennent leur valeur. --}}
@php($cible = session('_old_input._formulaire') === $type)
@php($old = fn (string $k, $defaut = null) => $cible ? old($k, $defaut) : $defaut)
@php($err = fn (string $k) => $cible ? $errors->first($k) : null)
@php($origine = request()->headers->get('referer'))
<div @class(['in', 'form-wrap', 'pleine' => ($data['disposition'] ?? 'cote') === 'pleine'])>
    <div>
        <h2>{{ \Appolo\Cms\Support\Texte::emphase(($data['titre'] ?? null) ?: $textes[0]) }}</h2>
        @if (filled($data['texte'] ?? null))<p class="lede">{{ $data['texte'] }}</p>@endif
        @if (filled(strip_tags((string) ($data['encart'] ?? ''))))<div class="prose encart">{!! str($data['encart'])->sanitizeHtml() !!}</div>@endif
        <x-boutons :boutons="$data['boutons'] ?? []" />
        @if (count($etapes = array_values(array_filter((array) ($data['etapes'] ?? []), 'filled'))))
            @if (filled($data['etapes_titre'] ?? null))<h3 class="next-t">{{ $data['etapes_titre'] }}</h3>@endif
            <div class="next">
                @foreach ($etapes as $i => $etape)<div><b>{{ $i + 1 }}</b><p>{{ $etape }}</p></div>@endforeach
            </div>
        @endif
        @if (filled($data['lien_libelle'] ?? null) && preg_match('~^(/|https?://|#)~', (string) ($data['lien_url'] ?? '')))<p class="next-l"><a href="{{ $data['lien_url'] }}">{{ $data['lien_libelle'] }}</a></p>@endif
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
                @continue(($name === 'telephone' && ! empty($data['sans_telephone'])) || ($name === 'societe' && ! empty($data['sans_societe'])))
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
                        <legend>{{ $f['libelle'] }}@unless ($f['obligatoire'] || $sansFacultatif) (facultatif)@endunless</legend>
                        @foreach ($f['choix'] as $choix)<label><input type="checkbox" name="{{ $n }}[]" value="{{ $choix }}" @checked(in_array($choix, (array) $old($n, []), true))> {{ $choix }}</label>@endforeach
                        @if (filled($f['aide']))<small>{{ $f['aide'] }}</small>@endif
                        @if ($err($n))<small class="e">{{ $err($n) }}</small>@endif
                    </fieldset>
                    @continue
                @endif
                <div @class(['fld', 'w' => $f['pleine_largeur'], 'err' => $err($n)])>
                    <label for="{{ $id }}-{{ $n }}">{{ $f['libelle'] }}@unless ($f['obligatoire'] || $sansFacultatif) (facultatif)@endunless</label>
                    @if ($f['type'] === 'liste')
                        <select id="{{ $id }}-{{ $n }}" name="{{ $n }}" @if ($f['obligatoire']) required aria-required="true" @endif>
                            @unless (filled($f['defaut']))<option value="">Choisir…</option>@endunless
                            @foreach ($f['choix'] as $choix)<option value="{{ $choix }}" @selected($old($n, $f['defaut']) === $choix)>{{ $choix }}</option>@endforeach
                        </select>
                    @elseif ($f['type'] === 'zone')
                        <textarea id="{{ $id }}-{{ $n }}" name="{{ $n }}" maxlength="5000" @if ($f['obligatoire']) required aria-required="true" @endif>{{ $old($n) }}</textarea>
                    @else
                        <input id="{{ $id }}-{{ $n }}" name="{{ $n }}" type="{{ ['nombre' => 'number', 'mois' => 'month', 'date' => 'date'][$f['type']] ?? 'text' }}" @if ($f['type'] === 'nombre') min="0" inputmode="numeric" @endif value="{{ $old($n, $f['defaut']) }}" @if ($f['obligatoire']) required aria-required="true" @endif @if ($err($n)) aria-invalid="true" @endif>
                    @endif
                    @if (filled($f['aide']))<small>{{ $f['aide'] }}</small>@endif
                    @if ($err($n))<small class="e">{{ $err($n) }}</small>@endif
                </div>
            @endforeach

            {{-- Message replié avec la fonction (réglage du bloc), sauf pour une prise de contact où il est obligatoire. --}}
            @php($replie = ! $contact && ! empty($data['message_replie']))
            @unless ($replie)
                @include('cms::blocks.formulaire.message', ['id' => $id, 'data' => $data, 'textes' => $textes, 'contact' => $contact, 'err' => $err, 'old' => $old])
            @endunless

            {{-- Champs facultatifs repliés : le formulaire paraît plus court, rien n'est retiré. --}}
            @unless (! empty($data['sans_fonction']) && ! $replie)
            <details class="fld w plus" @if (filled($old('fonction')) || ($replie && filled($old('message')))) open @endif>
                <summary>Ajouter une précision <span>({{ $replie ? 'fonction, message' : 'fonction' }})</span></summary>
                <div class="plus-in">
                    <div class="fld">
                        <label for="{{ $id }}-fonction">Fonction (facultatif)</label>
                        <input id="{{ $id }}-fonction" name="fonction" type="text" value="{{ $old('fonction') }}" autocomplete="organization-title">
                    </div>
                    @if ($replie)
                        @include('cms::blocks.formulaire.message', ['id' => $id, 'data' => $data, 'textes' => $textes, 'contact' => $contact, 'err' => $err, 'old' => $old])
                    @endif
                </div>
            </details>
            @endunless
            @php($lienConf = '<a href="'.e(\Appolo\Cms\Models\Page::lienConfidentialite()).'">Confidentialité</a>')
            @php($phrase = \Appolo\Cms\Models\Setting::get('formulaires_consentement'))
            <label @class(['consent', 'err' => $err('consentement')])><input type="checkbox" name="consentement" value="1" required @checked($old('consentement'))> <span>{!! filled($phrase) ? preg_replace('/Confidentialité/u', $lienConf, e($phrase), 1) : 'J\'accepte '.e(\Appolo\Cms\Support\Texte::que((string) \Appolo\Cms\Models\Setting::get('raison_sociale'))).' utilise ces informations pour me recontacter (voir la page '.$lienConf.').' !!}@if ($err('consentement'))<small class="e">{{ $err('consentement') }}</small>@endif</span></label>
            <button class="btn p" type="submit">{{ $textes[1] }}</button>
        </form>
    @endif
</div>
