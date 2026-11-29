@php
    use Appolo\Cms\Paquet\Prerequis;
    use Appolo\Cms\Paquet\Simulation;
    $couleursPrerequis = ['ok' => 'success', 'a_activer' => 'info', 'a_installer' => 'danger', 'a_verifier' => 'warning'];
    $actions = ['creer' => ['Créé', 'success'], 'remplacer' => ['Remplacé', 'warning'], 'brouillon' => ['Passe en brouillon', 'warning'], 'supprimer' => ['Supprimé (démonstration)', 'danger']];
    $couleurs = ['nouveau' => 'success', 'modifie' => 'warning', 'identique' => 'gray', 'absent' => 'danger'];
    $etatsBloc = ['ajoute' => 'ajouté', 'retire' => 'retiré', 'modifie' => 'modifié'];
    $types = ['page' => 'Pages', 'guide' => 'Guides', 'realisation' => 'Réalisations', 'media' => 'Médias', 'menu' => 'Menus', 'redirection' => 'Redirections', 'reglage' => 'Réglages', 'theme' => 'Thème'];
    $faits = ['cree' => 'créé(s)', 'modifie' => 'modifié(s)', 'supprime' => 'supprimé(s)', 'brouillon' => 'passé(s) en brouillon'];
@endphp
<x-filament-panels::page>
    <div class="cms-paquet" style="display:grid;grid-template-columns:minmax(0,1fr);gap:1.5rem">
        @if ($journal->statut === 'echec')
            <x-filament::section icon="heroicon-o-x-circle" icon-color="danger" heading="L'import a échoué : rien n'a été modifié">
                <p>{{ $journal->erreur }}</p>
            </x-filament::section>
        @endif

        @if (in_array($journal->statut, ['applique', 'annule'], true))
            <x-filament::section :icon="$journal->statut === 'applique' ? 'heroicon-o-check-circle' : 'heroicon-o-arrow-uturn-left'" :icon-color="$journal->statut === 'applique' ? 'success' : 'warning'"
                :heading="$journal->statut === 'applique' ? 'Importé le '.$journal->applique_le?->format('d/m/Y à H:i') : 'Importé le '.$journal->applique_le?->format('d/m/Y à H:i').', annulé le '.$journal->annule_le?->format('d/m/Y à H:i')"
                :description="$journal->statut === 'applique' ? ($journal->annulable() ? 'Cet import peut être annulé en entier (bouton en haut de page).' : 'Un import plus récent a suivi : seul le dernier peut être annulé.') : 'Le site a retrouvé son état d\'avant l\'import.'">
                <ul style="display:flex;flex-wrap:wrap;gap:.5rem 1.5rem">
                    @forelse ((array) ($journal->resultat['compte'] ?? []) as $quoi => $n)
                        @php [$type, $fait] = explode('.', $quoi, 2) + [1 => '']; @endphp
                        <li><strong>{{ $types[$type] ?? $type }}</strong> : {{ $n }} {{ $faits[$fait] ?? $fait }}</li>
                    @empty
                        <li>Le site était déjà identique au paquet : rien à changer.</li>
                    @endforelse
                </ul>
            </x-filament::section>
        @endif

        @if (filled($sim['prerequis'] ?? []))
            @php $manque = array_filter($sim['prerequis'], fn ($p) => $p['etat'] !== 'ok'); @endphp
            <x-filament::section heading="Prérequis du paquet" :icon="$manque ? 'heroicon-o-wrench-screwdriver' : 'heroicon-o-check-badge'" :icon-color="$manque ? 'warning' : 'success'"
                :description="$manque ? 'Ce que ce CMS doit avoir pour recevoir le paquet. Les modules s\'activent à l\'import ; le code manquant s\'installe d\'abord sur le serveur.' : 'Ce CMS a tout ce que le paquet demande.'"
                collapsible :collapsed="! $manque">
                <div style="overflow-x:auto">
                    <table style="width:100%;border-collapse:collapse;font-size:.875rem">
                        <thead>
                            <tr style="text-align:left;border-bottom:1px solid rgb(128 128 128 / .25)">
                                <th style="padding:.5rem">Élément</th><th style="padding:.5rem">Demandé</th><th style="padding:.5rem">Sur ce CMS</th><th style="padding:.5rem">État</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sim['prerequis'] as $p)
                                <tr style="border-bottom:1px solid rgb(128 128 128 / .15);vertical-align:top">
                                    <td style="padding:.5rem;font-weight:500">{{ $p['quoi'] }}</td>
                                    <td style="padding:.5rem">{{ $p['requis'] }}</td>
                                    <td style="padding:.5rem">{{ $p['ici'] }}</td>
                                    <td style="padding:.5rem">
                                        <x-filament::badge :color="$couleursPrerequis[$p['etat']] ?? 'gray'">{{ Prerequis::ETATS[$p['etat']] ?? $p['etat'] }}</x-filament::badge>
                                        @if ($p['action'])<div style="margin-top:.25rem;opacity:.8">{{ $p['action'] }}</div>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if (filled($sim['commandes'] ?? []))
                    <div style="margin-top:1rem">
                        <div style="font-weight:600">À lancer sur le serveur du site, puis importer de nouveau le paquet :</div>
                        @foreach ($sim['commandes'] as $c)
                            <pre style="margin-top:.5rem;padding:.5rem .75rem;border-radius:.5rem;background:rgb(128 128 128 / .12);overflow-x:auto"><code>{{ $c }}</code></pre>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        @endif

        @if (filled($sim['bloquants'] ?? []))
            <x-filament::section icon="heroicon-o-no-symbol" icon-color="danger" heading="Import impossible pour l'instant" description="Installez d'abord ce qui manque (voir les prérequis), puis importez de nouveau le paquet.">
                <ul style="list-style:disc;padding-left:1.25rem">
                    @foreach ($sim['bloquants'] as $b)<li>{{ $b }}</li>@endforeach
                </ul>
            </x-filament::section>
        @endif

        @if (filled($sim['avertissements'] ?? []))
            <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning" heading="À savoir" collapsible>
                <ul style="list-style:disc;padding-left:1.25rem">
                    @foreach ($sim['avertissements'] as $a)<li>{{ $a }}</li>@endforeach
                </ul>
            </x-filament::section>
        @endif

        <x-filament::section heading="En résumé" :description="$journal->statut === 'simule' ? 'Simulation sur le site tel qu\'il était à la réception du paquet ; elle est recalculée au moment d\'importer.' : null">
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(11rem,1fr));gap:.75rem">
                @foreach ($groupes as $groupe => $titre)
                    <div>
                        <div style="font-weight:600">{{ $titre }}</div>
                        <div style="display:flex;flex-wrap:wrap;gap:.25rem;margin-top:.25rem">
                            @forelse ($resume[$groupe] ?? [] as $etat => $n)
                                <x-filament::badge :color="$couleurs[$etat] ?? 'gray'">{{ $n }} {{ mb_strtolower(Simulation::ETATS[$etat] ?? $etat) }}</x-filament::badge>
                            @empty
                                <span style="opacity:.6">aucun</span>
                            @endforelse
                        </div>
                    </div>
                @endforeach
                <div>
                    <div style="font-weight:600">Réglages et thème</div>
                    <div style="display:flex;flex-wrap:wrap;gap:.25rem;margin-top:.25rem">
                        <x-filament::badge :color="$couleurs[$sim['reglages']['etat'] ?? 'identique']">Réglages : {{ mb_strtolower(Simulation::ETATS[$sim['reglages']['etat'] ?? 'identique']) }}</x-filament::badge>
                        <x-filament::badge :color="$couleurs[$sim['theme']['etat'] ?? 'identique']">Thème : {{ mb_strtolower(Simulation::ETATS[$sim['theme']['etat'] ?? 'identique']) }}</x-filament::badge>
                    </div>
                </div>
            </div>
        </x-filament::section>

        @foreach ($groupes as $groupe => $titre)
            @php
                $lignes = (array) ($sim[$groupe] ?? []);
                $changes = array_values(array_filter($lignes, fn ($l) => $l['etat'] !== 'identique'));
                $identiques = array_values(array_filter($lignes, fn ($l) => $l['etat'] === 'identique'));
                $parContenu = in_array($groupe, Simulation::PAR_CONTENU, true);
            @endphp
            @continue(! $lignes)
            <x-filament::section :heading="$titre" :description="count($changes) ? null : 'Tout est identique au site.'" collapsible :collapsed="! count($changes)">
                @if ($modifiable && ! $parContenu && count($changes))
                    <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:1rem">
                        <span>Pour tous les {{ mb_strtolower($titre) }} :</span>
                        <div style="max-width:14rem">
                            <x-filament::input.wrapper>
                                <x-filament::input.select wire:model.live="choix.{{ $this->cleChoix($groupe) }}">
                                    @foreach (Simulation::CHOIX as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </div>
                    </div>
                @endif
                @if ($modifiable && $parContenu && count($changes) > 1)
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;margin-bottom:1rem">
                        <span>Tout choisir :</span>
                        @foreach (Simulation::CHOIX as $v => $l)
                            <x-filament::button size="xs" color="gray" wire:click="choisirTout('{{ $groupe }}', '{{ $v }}')">{{ $l }}</x-filament::button>
                        @endforeach
                    </div>
                @endif

                @if (count($changes))
                    <div style="overflow-x:auto">
                        <table style="width:100%;border-collapse:collapse;font-size:.875rem">
                            <thead>
                                <tr style="text-align:left;border-bottom:1px solid rgb(128 128 128 / .25)">
                                    <th style="padding:.5rem">{{ $groupe === 'pages' ? 'Adresse' : 'Contenu' }}</th>
                                    <th style="padding:.5rem">État</th>
                                    <th style="padding:.5rem">Ce qui change</th>
                                    @if ($modifiable && $parContenu)<th style="padding:.5rem">Choix</th>@endif
                                    <th style="padding:.5rem">À l'import</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($changes as $l)
                                    @php
                                        $cleChoix = $parContenu ? "$groupe:{$l['cle']}" : $groupe;
                                        $action = Simulation::action($l['etat'], $this->choixDe($cleChoix), $sim['mode'], (bool) ($l['demo'] ?? false));
                                    @endphp
                                    <tr style="border-bottom:1px solid rgb(128 128 128 / .15);vertical-align:top" wire:key="l-{{ md5($groupe.$l['cle']) }}">
                                        <td style="padding:.5rem">
                                            <div style="font-weight:500">{{ $l['titre'] }}</div>
                                            @if ($l['titre'] !== $l['cle'])<div style="opacity:.65;font-family:ui-monospace,monospace;font-size:.75rem">{{ $l['cle'] }}</div>@endif
                                        </td>
                                        <td style="padding:.5rem"><x-filament::badge :color="$couleurs[$l['etat']] ?? 'gray'">{{ Simulation::ETATS[$l['etat']] ?? $l['etat'] }}</x-filament::badge></td>
                                        <td style="padding:.5rem">
                                            @if (filled($l['champs'] ?? []))<div>Champs : {{ implode(', ', $l['champs']) }}</div>@endif
                                            @foreach ((array) ($l['blocs'] ?? []) as $b)
                                                <div>Bloc {{ $b['rang'] }} ({{ $b['type'] }}) : {{ $etatsBloc[$b['etat']] ?? $b['etat'] }}@if ($b['champs']) · {{ implode(', ', $b['champs']) }}@endif</div>
                                            @endforeach
                                            @if ($l['etat'] === 'nouveau')<span style="opacity:.65">absent du site</span>@endif
                                            @if ($l['etat'] === 'absent')<span style="opacity:.65">sur le site, pas dans le paquet</span>@endif
                                        </td>
                                        @if ($modifiable && $parContenu)
                                            <td style="padding:.5rem;min-width:11rem">
                                                @if ($l['etat'] !== 'absent')
                                                    <x-filament::input.wrapper>
                                                        <x-filament::input.select wire:model.live="choix.{{ $this->cleChoix($cleChoix) }}" aria-label="Choix pour {{ $l['titre'] }}">
                                                            @foreach (Simulation::CHOIX as $v => $lib)<option value="{{ $v }}">{{ $lib }}</option>@endforeach
                                                        </x-filament::input.select>
                                                    </x-filament::input.wrapper>
                                                @endif
                                            </td>
                                        @endif
                                        <td style="padding:.5rem">
                                            @if ($action)
                                                <x-filament::badge :color="$actions[$action][1]">{{ $actions[$action][0] }}</x-filament::badge>
                                            @else
                                                <span style="opacity:.65">{{ $l['etat'] === 'absent' ? 'Gardé tel quel' : 'Inchangé' }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @if (count($identiques))
                    <details style="margin-top:.75rem">
                        <summary style="cursor:pointer;opacity:.8">{{ count($identiques) }} identique(s) au site</summary>
                        <p style="margin-top:.5rem;opacity:.8">{{ implode(' · ', array_column($identiques, 'cle')) }}</p>
                    </details>
                @endif
            </x-filament::section>
        @endforeach

        @foreach (['reglages' => 'Réglages', 'theme' => 'Thème'] as $groupe => $titre)
            @php $etat = $sim[$groupe]['etat'] ?? 'identique'; @endphp
            @continue($etat === 'identique')
            @php $action = Simulation::action($etat, $this->choixDe($groupe), $sim['mode']); @endphp
            <x-filament::section :heading="$titre">
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:1rem">
                    <x-filament::badge :color="$couleurs[$etat]">{{ Simulation::ETATS[$etat] }}</x-filament::badge>
                    @if ($groupe === 'reglages')<span>{{ implode(', ', $sim['reglages']['cles']) }}</span>@else<span>Couleurs, polices et jetons du thème</span>@endif
                    @if ($modifiable)
                        <div style="max-width:14rem">
                            <x-filament::input.wrapper>
                                <x-filament::input.select wire:model.live="choix.{{ $this->cleChoix($groupe) }}" aria-label="Choix pour {{ $titre }}">
                                    @foreach (Simulation::CHOIX as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </div>
                    @endif
                    @if ($action)<x-filament::badge :color="$actions[$action][1]">{{ $actions[$action][0] }}</x-filament::badge>@else<span style="opacity:.65">Inchangé</span>@endif
                </div>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
