<?php

namespace Appolo\Cms\Paquet;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Realisation;

/**
 * Traduction des références entre contenus. Dans le site, un bloc désigne un média, une page ou une réalisation par
 * son identifiant, qui change d'une installation à l'autre. Dans le paquet, la référence devient portable :
 * « media:{uuid} », « page:{adresse} », « realisation:{slug} ». À l'import, elle redevient l'identifiant local.
 * Une référence introuvable est retirée et signalée.
 */
class References
{
    /** Clés reconnues comme désignant des médias, à toute profondeur (même règle que Support\MediaUsage). */
    public const CLE_MEDIA = '/(^|_)medias?$/';

    /** @var array<string, array<string|int, string|int>> table de correspondance par type */
    private array $tables = [];

    /** @var list<string> références introuvables */
    public array $manquantes = [];

    /** @param  'export'|'import'  $sens */
    private function __construct(private string $sens) {}

    /** Identifiant local → référence portable, d'après le contenu actuel du site. */
    public static function pourExport(): self
    {
        $r = new self('export');
        $r->tables = [
            'media' => Media::query()->pluck('uuid', 'id')->all(),
            'page' => Page::query()->pluck('path', 'id')->all(),
            'realisation' => Realisation::query()->pluck('slug', 'id')->all(),
        ];

        return $r;
    }

    /** Référence portable → identifiant local ; la table se complète au fil de l'import (noter()). */
    public static function pourImport(): self
    {
        $r = new self('import');
        $r->tables = [
            'media' => Media::query()->pluck('id', 'uuid')->all(),
            'page' => Page::query()->pluck('id', 'path')->all(),
            'realisation' => Realisation::query()->pluck('id', 'slug')->all(),
        ];

        return $r;
    }

    /** Ajoute un contenu créé pendant l'import. */
    public function noter(string $type, string $cle, int $id): void
    {
        $this->tables[$type][$cle] = $id;
    }

    public function connait(string $type, string $cle): bool
    {
        return isset($this->tables[$type][$cle]);
    }

    /** Traduit une valeur isolée (identifiant ou liste d'identifiants). */
    public function valeur(string $type, mixed $valeur): mixed
    {
        if (is_array($valeur)) {
            return array_values(array_filter(array_map(fn ($v) => $this->une($type, $v), $valeur), fn ($v) => $v !== null));
        }

        return $this->une($type, $valeur);
    }

    /** Traduit les médias d'une structure quelconque (réglages, SEO, éléments de menu…) et les clés nommées. */
    public function structure(mixed $data, array $cles = []): mixed
    {
        if (! is_array($data)) {
            return $data;
        }
        foreach ($data as $cle => $valeur) {
            $nommee = is_string($cle);
            // Identifiant ou liste d'identifiants (une clé « medias » peut aussi porter une liste d'éléments : on y descend).
            $simple = ! is_array($valeur) || (array_is_list($valeur) && ! array_filter($valeur, 'is_array'));
            if ($nommee && isset($cles[$cle])) {
                $data[$cle] = $this->valeur($cles[$cle], $valeur);
            } elseif ($nommee && $simple && preg_match(self::CLE_MEDIA, $cle)) {
                $data[$cle] = $this->valeur('media', $valeur);
            } else {
                $data[$cle] = $this->structure($valeur, $cles);
            }
        }

        return $data;
    }

    /** Traduit une liste de blocs : références déclarées par chaque bloc (references()) et médias à toute profondeur. */
    public function blocs(?array $blocs): array
    {
        return array_map(function ($bloc) {
            if (! is_array($bloc) || ! is_array($bloc['data'] ?? null)) {
                return $bloc;
            }
            $classe = Catalogue::find((string) ($bloc['type'] ?? ''));
            $bloc['data'] = $this->structure($bloc['data'], $classe ? $classe::references() : []);

            return $bloc;
        }, array_values($blocs ?? []));
    }

    /** Éléments de menu : page_id désigne une page, à toute profondeur (sous-menus). */
    public function menu(?array $elements): array
    {
        return $this->structure($elements ?? [], ['page_id' => 'page']);
    }

    private function une(string $type, mixed $valeur): mixed
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }
        if ($this->sens === 'export') {
            $cle = $this->tables[$type][(int) $valeur] ?? null;
            if ($cle === null) {
                $this->manquantes[] = "$type #$valeur";

                return null;
            }

            return "$type:$cle";
        }

        // Import : « page:/tarifs » → identifiant local.
        if (! is_string($valeur) || ! str_starts_with($valeur, "$type:")) {
            $this->manquantes[] = "$type ".json_encode($valeur);

            return null;
        }
        $cle = substr($valeur, strlen($type) + 1);
        $id = $this->tables[$type][$cle] ?? null;
        if ($id === null) {
            $this->manquantes[] = "$type $cle";

            return null;
        }

        // Une référence unique (Select simple) est gardée en entier, comme dans le formulaire.
        return (int) $id;
    }
}
