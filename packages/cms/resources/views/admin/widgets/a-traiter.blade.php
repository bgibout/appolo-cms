@php
    use Appolo\Cms\Filament\Resources\Demandes\DemandeResource;
    use Appolo\Cms\Filament\Resources\Commandes\CommandeResource;
    use Appolo\Cms\Models\Commande;
    use Appolo\Cms\Models\Demande;
    $listeDemandes = DemandeResource::getUrl('index');
    $voirDemande = fn (int $id) => $listeDemandes.'?'.http_build_query(['tableAction' => 'view', 'tableActionRecord' => $id]);
    $euros = fn ($montant) => number_format((float) $montant, 2, ',', ' ').' €';
@endphp
<x-filament-widgets::widget>
    @include('cms::admin.widgets._style')
    <x-filament::section heading="À traiter" icon="heroicon-o-inbox-arrow-down">
        <div class="tdb-grille">
            <div class="tdb-carte">
                <div class="tdb-chiffres">
                    <div class="tdb-chiffre">{{ $demandes['nouvelles'] }}<small>{{ $demandes['nouvelles'] > 1 ? 'nouvelles demandes' : 'nouvelle demande' }}</small></div>
                    @if ($demandes['echecs'])
                        <div class="tdb-chiffre alerte">{{ $demandes['echecs'] }}<small>pas encore dans Gestion</small></div>
                    @endif
                </div>
                <ul class="tdb-liste">
                    @forelse ($demandes['dernieres'] as $demande)
                        <li><a href="{{ $voirDemande($demande->id) }}">
                            <span class="tdb-nom">{{ $demande->societe ?: $demande->nomComplet() ?: $demande->email }} <em>· {{ Demande::TYPES[$demande->type] ?? $demande->type }}</em></span>
                            <span class="tdb-meta">{{ $demande->created_at->diffForHumans() }}</span>
                        </a></li>
                    @empty
                        <li class="tdb-vide">Aucune demande en attente 👍</li>
                    @endforelse
                </ul>
                <div class="tdb-pied">
                    @if ($demandes['echecs'])
                        <a href="{{ $listeDemandes.'?'.http_build_query(['filters' => ['gestion_status' => ['value' => 'echec']]]) }}">Voir les demandes à renvoyer</a> ·
                    @endif
                    <a href="{{ $listeDemandes.'?'.http_build_query(['filters' => ['statut' => ['value' => 'nouvelle']]]) }}">Toutes les nouvelles demandes</a>
                </div>
            </div>

            @if ($commandes)
                <div class="tdb-carte">
                    <div class="tdb-chiffres">
                        <div class="tdb-chiffre">{{ $commandes['payees'] }}<small>{{ $commandes['payees'] > 1 ? 'commandes payées' : 'commande payée' }} en 7 jours · {{ $euros($commandes['montant']) }} TTC</small></div>
                        <div class="tdb-chiffre">{{ $commandes['a_payer'] }}<small>en attente de paiement</small></div>
                    </div>
                    <ul class="tdb-liste">
                        @forelse ($commandes['dernieres'] as $commande)
                            <li><div class="tdb-ligne">
                                <span class="tdb-nom">{{ $commande->nom ?: $commande->email }} <em>· {{ $euros($commande->montant_ttc) }}</em></span>
                                <span class="tdb-meta">{{ Commande::STATUTS[$commande->statut] ?? $commande->statut }} · {{ $commande->created_at->diffForHumans() }}</span>
                            </div></li>
                        @empty
                            <li class="tdb-vide">Aucune commande pour l'instant.</li>
                        @endforelse
                    </ul>
                    <div class="tdb-pied"><a href="{{ CommandeResource::getUrl('index') }}">Toutes les commandes</a></div>
                </div>
            @endif

            @if ($diagnostics)
                <div class="tdb-carte">
                    <div class="tdb-chiffres">
                        <div class="tdb-chiffre">{{ $diagnostics['semaine'] }}<small>{{ $diagnostics['semaine'] > 1 ? 'diagnostics' : 'diagnostic' }} en 7 jours</small></div>
                        @if ($diagnostics['moyenne'] !== null)
                            <div class="tdb-chiffre">{{ $diagnostics['moyenne'] }}<small>score moyen sur 100</small></div>
                        @endif
                    </div>
                    <ul class="tdb-liste">
                        @forelse ($diagnostics['derniers'] as $diagnostic)
                            @php($classe = $diagnostic->score === null ? '' : ($diagnostic->score >= 85 ? 'bon' : ($diagnostic->score >= 60 ? 'moyen' : 'faible')))
                            <li><a href="{{ $diagnostic->demande_id ? $voirDemande($diagnostic->demande_id) : $diagnostic->lien() }}" @unless ($diagnostic->demande_id) target="_blank" rel="noopener" @endunless>
                                <span class="tdb-nom">{{ $diagnostic->site() }} <em>· {{ $diagnostic->societe ?: trim($diagnostic->prenom.' '.$diagnostic->nom) }}</em></span>
                                <span class="tdb-meta">
                                    @if ($diagnostic->score !== null)<span class="tdb-score {{ $classe }}">{{ $diagnostic->score }}</span> ·@elseif ($diagnostic->statut === 'echec') injoignable ·@endif
                                    {{ $diagnostic->created_at->diffForHumans() }}
                                </span>
                            </a></li>
                        @empty
                            <li class="tdb-vide">Aucun diagnostic pour l'instant.</li>
                        @endforelse
                    </ul>
                    <div class="tdb-pied"><a href="{{ $listeDemandes.'?'.http_build_query(['filters' => ['type' => ['value' => 'diagnostic']]]) }}">Toutes les demandes de diagnostic</a></div>
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
