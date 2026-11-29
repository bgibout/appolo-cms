<?php

namespace Appolo\Cms\Support;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Models\Page;
use Filament\Forms\Components\Builder;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Livewire\Livewire;
use Throwable;

/**
 * Aperçu en direct dans l'éditeur : le rendu réel d'un bloc ou d'une page entière, avec la feuille et le thème
 * du site, à partir de l'état non enregistré du formulaire. Le HTML part dans une iframe isolée (srcdoc).
 */
class Apercu
{
    /** Largeur du rendu « ordinateur », réduite ensuite à la place disponible. */
    public const LARGEUR = 1280;

    /** Document HTML complet d'un bloc seul. */
    public static function bloc(string $type, array $data, ?Model $page = null): string
    {
        if (! Catalogue::find($type)) {
            return self::message('Bloc inconnu de cette version du CMS : '.$type);
        }

        try {
            return view('cms::apercu.bloc', [
                'blocks' => [['type' => $type, 'data' => $data]],
                'page' => $page instanceof Page ? $page : null,
            ])->render();
        } catch (Throwable $e) {
            report($e);

            return self::message('Aperçu indisponible : '.$e->getMessage());
        }
    }

    /** Petit document pour un message à la place de l'aperçu. */
    public static function message(string $text): string
    {
        return '<!doctype html><html lang="fr"><meta charset="utf-8"><body style="margin:0;padding:24px;font:15px system-ui;color:#6b7280">'.e($text).'</body></html>';
    }

    /**
     * Aperçu d'un bloc replié de l'éditeur. Filament ne transmet au gabarit d'aperçu que l'état brut du bloc
     * (listes indexées par identifiant, texte riche non converti) : on retrouve le bloc dans le formulaire
     * Livewire en cours et on prend son état mis en forme, comme à l'enregistrement.
     */
    public static function fromBuilderItem(array $raw): string
    {
        $livewire = Livewire::current();
        $builder = $livewire instanceof Component ? self::builder($livewire) : null;
        if (! $builder) {
            return self::message('Aperçu indisponible.');
        }

        $items = $builder->getItems();
        foreach ((array) $builder->getRawState() as $key => $item) {
            if (is_array($item) && ($item['data'] ?? null) == $raw && isset($items[$key])) {
                return self::bloc((string) ($item['type'] ?? ''), self::snapshot($items[$key]), self::record($livewire));
            }
        }

        return self::message('Aperçu indisponible.');
    }

    /** Constructeur de blocs « blocks » du formulaire principal d'un écran Filament. */
    public static function builder(Component $livewire): ?Builder
    {
        if (! method_exists($livewire, 'getSchema') || ! ($form = $livewire->getSchema('form'))) {
            return null;
        }
        foreach ($form->getFlatComponents(withActions: false, withHidden: true) as $component) {
            if ($component instanceof Builder && $component->getName() === 'blocks') {
                return $component;
            }
        }

        return null;
    }

    /** État mis en forme d'un schéma (texte riche en HTML, listes remises dans l'ordre), sans validation. */
    public static function snapshot(Schema $schema): array
    {
        return $schema->getStateSnapshot();
    }

    public static function record(Component $livewire): ?Model
    {
        return method_exists($livewire, 'getRecord') ? $livewire->getRecord() : null;
    }
}
