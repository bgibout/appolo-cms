<?php

namespace Appolo\Cms\Blocks;

/**
 * Mise à jour des données de blocs vers la version de schéma courante de chaque bloc.
 *
 * Appelée à la lecture des pages, des guides et des révisions (cast BlocksCast) et à l'import d'un paquet de site.
 * Un bloc inconnu est laissé tel quel : il ne s'affiche pas, mais ses données ne sont jamais perdues.
 */
class Schema
{
    /**
     * @param  array<int, array{type?: string, data?: array}>  $blocks
     * @return array<int, array{type?: string, data?: array}>
     */
    public static function upgrade(array $blocks): array
    {
        return array_map(fn ($block) => is_array($block) ? self::upgradeBlock($block) : $block, $blocks);
    }

    /** @param  array{type?: string, data?: array}  $block */
    public static function upgradeBlock(array $block): array
    {
        $class = Catalogue::find((string) ($block['type'] ?? ''));
        if (! $class) {
            return $block;
        }
        $data = is_array($block['data'] ?? null) ? $block['data'] : [];
        $from = (int) ($data['_v'] ?? 1);
        while ($from < $class::version()) {
            $data = $class::upgrade($data, $from);
            $from++;
        }
        $data['_v'] = $class::version();
        $block['data'] = $data;

        return $block;
    }

    /** Blocs employés et version de leur schéma, pour le manifeste d'un paquet de site. */
    public static function manifest(array $blocks): array
    {
        return collect($blocks)->pluck('type')->filter()->unique()->sort()->values()
            ->mapWithKeys(fn (string $type) => [$type => ($class = Catalogue::find($type)) ? $class::version() : null])->all();
    }
}
