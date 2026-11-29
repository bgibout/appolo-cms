@php($d = $diagnostic)
@php($statuts = ['ok' => 'Bon', 'soon' => 'À améliorer', 'late' => 'À corriger'])
<x-mail::message>
# Diagnostic de {{ $d->site() }}

Bonjour {{ $d->prenom }},

voici le diagnostic de votre site : **{{ $d->score }}/100**, {{ mb_strtolower($d->verdict()) }}.

@if (count($d->priorites()))
## Les trois points à traiter en premier

@foreach ($d->priorites() as $i => $p)
{{ $i + 1 }}. **{{ $p['libelle'] }}** ({{ $p['valeur'] }}) : {{ $p['conseil'] }}
@endforeach
@endif

## Le détail

@foreach (\Appolo\Cms\Diagnostic\Analyse::GROUPES as $groupe => $nom)
@php($lignes = collect($d->controles())->where('groupe', $groupe))
@if ($lignes->isNotEmpty())
**{{ $nom }}**

@foreach ($lignes as $c)
- {{ $c['libelle'] }} : {{ $c['valeur'] }} ({{ $statuts[$c['statut']] ?? '' }})
@endforeach

@endif
@endforeach
@unless ($d->resultats['mesure_google'] ?? false)
La mesure de vitesse de Google n'a pas pu être faite au moment de l'analyse ; nous la referons avant de vous rappeler.

@endunless
<x-mail::button :url="$d->lien()">Voir le rapport en ligne</x-mail::button>

Nous vous rappelons {{ \Appolo\Cms\Support\Integrations::rappel() }} pour en parler. Vous pouvez aussi répondre directement à cet e-mail.

{{ \Appolo\Cms\Models\Setting::siteName() }}
</x-mail::message>
