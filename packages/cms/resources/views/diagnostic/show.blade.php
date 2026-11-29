@extends('cms::layouts.site')

{{-- Résultat du diagnostic offert : en cours (la page se recharge seule), interrompu, ou rapport complet. --}}
@section('content')
    @php($d = $diagnostic)
    @php($statuts = ['ok' => 'Bon', 'soon' => 'À améliorer', 'late' => 'À corriger'])
    <section class="sec esp-normal diag-page">
        <div class="in">
            <p class="eyebrow">Diagnostic offert</p>
            <h1>{{ $d->site() }}</h1>

            @if ($enCours)
                <div class="diag-attente" role="status">
                    <span class="roue" aria-hidden="true"></span>
                    <div>
                        <p class="lede">Analyse en cours : vitesse sur mobile et sur ordinateur, référencement, sécurité.</p>
                        <p>Comptez environ une minute. Cette page se met à jour toute seule ; le rapport vous sera aussi envoyé à {{ $d->email }}.</p>
                    </div>
                </div>
            @elseif ($d->statut !== 'termine')
                <div class="diag-attente">
                    <div>
                        <p class="lede">{{ $d->erreur ?: 'L\'analyse n\'a pas pu aller au bout.' }}</p>
                        <p>Votre demande nous est bien parvenue : nous regardons votre site nous-mêmes et vous recontactons {{ \Appolo\Cms\Support\Integrations::rappel() }}.</p>
                        <p><a class="btn s" href="{{ $d->page_source ?: '/' }}">Revenir au formulaire</a></p>
                    </div>
                </div>
            @else
                <div class="diag-res">
                    <div class="diag">
                        <div class="diag-tete">
                            <svg aria-hidden="true" viewBox="0 0 132 132"><circle class="piste" cx="66" cy="66" r="56" /><circle class="jauge" cx="66" cy="66" r="56" stroke-dasharray="{{ round(351.86 * $d->score / 100, 1) }} 352" transform="rotate(-90 66 66)" /><text x="66" y="79" text-anchor="middle">{{ $d->score }}</text></svg>
                            <div><b>{{ $d->verdict() }}</b><span>{{ $d->aCorriger() ? $d->aCorriger().' point'.($d->aCorriger() > 1 ? 's' : '').' à améliorer' : 'Rien à corriger' }}</span></div>
                        </div>
                        <p class="diag-note">Score sur 100, analysé le {{ $d->termine_le?->locale('fr')->translatedFormat('j F Y') }}.</p>
                    </div>
                    <div>
                        @if (count($d->priorites()))
                            <h2>Les trois points à traiter en premier</h2>
                            <ol class="diag-prio">
                                @foreach ($d->priorites() as $p)
                                    <li><b>{{ $p['libelle'] }} <span class="v {{ $p['statut'] }}">{{ $p['valeur'] }}</span></b><p>{{ $p['conseil'] }}</p></li>
                                @endforeach
                            </ol>
                        @else
                            <h2>Votre site est en bon état</h2>
                            <p class="lede">Aucun point important à corriger sur la page d'accueil.</p>
                        @endif
                    </div>
                </div>

                <div class="diag-detail">
                    @foreach (\Appolo\Cms\Diagnostic\Analyse::GROUPES as $groupe => $nom)
                        @php($lignes = collect($d->controles())->where('groupe', $groupe))
                        @if ($lignes->isNotEmpty())
                            <div>
                                <h3>{{ $nom }}</h3>
                                <ul>
                                    @foreach ($lignes as $c)
                                        <li><span>{{ $c['libelle'] }}</span><span class="v {{ $c['statut'] }}" title="{{ $statuts[$c['statut']] ?? '' }}">{{ $c['valeur'] }}</span></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </div>
                @unless ($d->resultats['mesure_google'] ?? false)
                    <p class="diag-note">La mesure de vitesse de Google n'a pas répondu à temps : nous la referons avant de vous rappeler.</p>
                @endunless

                <div class="diag-suite">
                    <p class="lede">Le rapport détaillé est parti à {{ $d->email }}. Nous vous rappelons {{ \Appolo\Cms\Support\Integrations::rappel() }} pour en parler, sans engagement.</p>
                </div>
            @endif
        </div>
    </section>
@endsection
