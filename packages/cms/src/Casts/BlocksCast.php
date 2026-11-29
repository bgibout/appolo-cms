<?php

namespace Appolo\Cms\Casts;

use Appolo\Cms\Blocks\Schema;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/** Colonne JSON de blocs, remise à la version de schéma courante de chaque bloc à la lecture. */
class BlocksCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }
        $blocks = is_array($value) ? $value : json_decode((string) $value, true);

        return is_array($blocks) ? Schema::upgrade($blocks) : [];
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : json_encode(array_values((array) $value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
