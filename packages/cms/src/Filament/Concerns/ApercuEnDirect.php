<?php

namespace Appolo\Cms\Filament\Concerns;

use Appolo\Cms\Blocks\Schema as BlockSchema;
use Appolo\Cms\Support\Apercu;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Renderless;
use Throwable;

/**
 * Aperçu en direct des écrans de création et de modification (pages, guides). Les appels viennent du navigateur
 * pendant la saisie ; Livewire envoie avec eux les valeurs en cours, et rien n'est enregistré ni redessiné.
 *
 * La ressource fournit apercuDocument(array $etat, ?Model $record): string, le document HTML de la page entière.
 */
trait ApercuEnDirect
{
    /** Bouton d'en-tête qui ouvre ou ferme la page entière à droite du formulaire (sans aller-retour serveur). */
    protected function coteACoteAction(): Action
    {
        return Action::make('coteACote')->label('Côte à côte')->icon(Heroicon::OutlinedViewColumns)->color('gray')
            ->tooltip('Voir la page entière à droite pendant la saisie')
            ->alpineClickHandler("window.dispatchEvent(new CustomEvent('cms-cote'))");
    }

    /** Aperçu du bloc en cours de saisie dans la fenêtre modale de niveau $niveau. */
    #[Renderless]
    public function cmsApercuModale(string $type, int $niveau = 0): string
    {
        try {
            $schema = $this->getMountedActionSchema($niveau);

            return $schema ? Apercu::bloc($type, Apercu::snapshot($schema), $this->getRecord()) : Apercu::message('Aperçu indisponible.');
        } catch (Throwable $e) {
            report($e);

            return Apercu::message('Aperçu indisponible : '.$e->getMessage());
        }
    }

    /**
     * Aperçu de la page entière, avec le bloc ouvert dans une fenêtre de saisie s'il y en a un.
     *
     * @return array{html: string, bloc: ?int}
     */
    #[Renderless]
    public function cmsApercuPage(): array
    {
        try {
            $etat = Apercu::snapshot($this->form);
            $blocs = array_values($etat['blocks'] ?? []);
            $focus = null;

            // Bloc en cours de saisie : son rang dans la liste, et ses valeurs non encore validées.
            $builder = Apercu::builder($this);
            $cles = $builder ? array_keys((array) $builder->getRawState()) : [];
            foreach (array_reverse($this->mountedActions, true) as $niveau => $action) {
                $cle = $action['arguments']['item'] ?? null;
                if (($action['name'] ?? null) === 'edit' && $cle !== null && ($rang = array_search($cle, $cles, true)) !== false) {
                    $focus = $rang;
                    if ($schema = $this->getMountedActionSchema($niveau)) {
                        $blocs[$rang]['data'] = Apercu::snapshot($schema);
                    }
                    break;
                }
            }

            foreach ($blocs as $i => &$bloc) {
                $bloc['_i'] = $i;
            }
            unset($bloc);
            $etat['blocks'] = BlockSchema::upgrade($blocs);

            return ['html' => static::getResource()::apercuDocument($etat, $this->getRecord()), 'bloc' => $focus];
        } catch (Throwable $e) {
            report($e);

            return ['html' => Apercu::message('Aperçu indisponible : '.$e->getMessage()), 'bloc' => null];
        }
    }
}
