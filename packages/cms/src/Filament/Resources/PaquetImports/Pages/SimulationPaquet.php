<?php

namespace Appolo\Cms\Filament\Resources\PaquetImports\Pages;

use Appolo\Cms\Filament\Resources\PaquetImports\PaquetImportResource;
use Appolo\Cms\Models\PaquetImport;
use Appolo\Cms\Paquet\PaquetDeSite;
use Appolo\Cms\Paquet\Simulation;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

/**
 * Simulation d'un import : ce qui serait créé, modifié (bloc par bloc), laissé tel quel ou passé en brouillon, ce qui
 * bloque, et en mise à jour le choix pour chaque contenu. Rien n'est appliqué avant « Importer ». Après l'import, la
 * même page montre le résultat et permet d'annuler.
 */
class SimulationPaquet extends Page
{
    use InteractsWithRecord;

    protected static string $resource = PaquetImportResource::class;

    protected string $view = 'cms::admin.paquet-simulation';

    /** @var array<string, string> choix par clé hachée (les clés « pages:/a/b » ne passent pas telles quelles dans wire:model) */
    public array $choix = [];

    /** @var array<string, string> clé hachée → clé du choix */
    public array $cles = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        foreach ((array) $this->record->choix as $cle => $valeur) {
            $this->cles[$h = 'c'.md5($cle)] = $cle;
            $this->choix[$h] = $valeur;
        }
    }

    public function getTitle(): string
    {
        return 'Import n° '.$this->record->id.' · '.(PaquetImport::STATUTS[$this->record->statut] ?? $this->record->statut);
    }

    public function getSubheading(): ?string
    {
        $m = (array) ($this->record->simulation['manifeste'] ?? []);

        return $this->record->fichier_nom.' · paquet du site « '.($m['site'] ?? '?').' » créé le '.substr((string) ($m['cree_le'] ?? ''), 0, 10)
            .' · CMS '.($m['cms'] ?? '?').' · '.(Simulation::MODES[$this->record->mode] ?? $this->record->mode);
    }

    public function choixDe(string $cle): string
    {
        return $this->choix['c'.md5($cle)] ?? 'remplacer';
    }

    public function cleChoix(string $cle): string
    {
        return 'c'.md5($cle);
    }

    /** Choix de toute une liste en un geste (mise à jour). */
    public function choisirTout(string $groupe, string $valeur): void
    {
        abort_unless(array_key_exists($valeur, Simulation::CHOIX), 422);
        foreach ($this->cles as $h => $cle) {
            if (str_starts_with($cle, $groupe.':')) {
                $this->choix[$h] = $valeur;
            }
        }
    }

    protected function getViewData(): array
    {
        $sim = (array) $this->record->simulation;

        return ['sim' => $sim, 'journal' => $this->record, 'resume' => Simulation::resume($sim), 'modifiable' => $this->record->statut === 'simule' && $this->record->mode === 'mise-a-jour',
            'groupes' => ['pages' => 'Pages', 'guides' => 'Guides', 'realisations' => 'Réalisations', 'categories' => 'Catégories de la boutique', 'produits' => 'Fiches produits', 'medias' => 'Médias', 'menus' => 'Menus', 'redirections' => 'Redirections']];
    }

    protected function getHeaderActions(): array
    {
        $journal = $this->record;

        return [
            Action::make('importer')->label('Importer')->icon(Heroicon::OutlinedCheck)
                ->visible($journal->statut === 'simule')
                ->disabled(filled($journal->simulation['bloquants'] ?? []))
                ->requiresConfirmation()
                ->modalHeading('Importer le paquet ?')
                ->modalDescription('La simulation est recalculée sur le site tel qu\'il est maintenant, puis appliquée avec vos choix. Les pages remplacées gardent leur révision et l\'import entier pourra être annulé.')
                ->modalSubmitActionLabel('Importer')
                ->action(function () {
                    $choix = [];
                    foreach ($this->cles as $h => $cle) {
                        if (array_key_exists($this->choix[$h] ?? '', Simulation::CHOIX)) {
                            $choix[$cle] = $this->choix[$h];
                        }
                    }
                    $this->record->update(['user_id' => $this->record->user_id ?? auth()->id()]);
                    try {
                        PaquetDeSite::importer($this->record, $choix);
                    } catch (\Throwable $e) {
                        Notification::make()->danger()->title('Import interrompu, rien n\'a été modifié')->body($e->getMessage())->persistent()->send();
                        $this->record->refresh();

                        return;
                    }
                    Notification::make()->success()->title('Import terminé')->body('Vous pouvez l\'annuler depuis cette page tant qu\'aucun autre import n\'a suivi.')->send();
                    $this->redirect(PaquetImportResource::getUrl('simulation', ['record' => $this->record]));
                }),
            Action::make('annuler')->label('Annuler cet import')->icon(Heroicon::OutlinedArrowUturnLeft)->color('danger')
                ->visible($journal->annulable())
                ->requiresConfirmation()
                ->modalHeading('Annuler l\'import ?')
                ->modalDescription('Les contenus créés par l\'import sont supprimés, ceux qu\'il a modifiés ou passés en brouillon retrouvent leur état d\'avant, les fichiers de médias remplacés sont remis.')
                ->modalSubmitActionLabel('Annuler l\'import')
                ->action(function () {
                    PaquetDeSite::annuler($this->record);
                    Notification::make()->success()->title('Import annulé')->send();
                    $this->redirect(PaquetImportResource::getUrl('simulation', ['record' => $this->record]));
                }),
            Action::make('telecharger')->label('Télécharger le paquet')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->visible(fn () => filled($journal->chemin) && Storage::disk('local')->exists($journal->chemin))
                ->action(fn () => Storage::disk('local')->download($journal->chemin, $journal->fichier_nom)),
        ];
    }
}
