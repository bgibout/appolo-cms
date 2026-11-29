<?php

namespace Appolo\Cms\Support;

/**
 * Mise en page des réalisations et des guides : les premiers blocs de texte (deux au plus, sur fond clair) se lisent
 * à gauche d'un encadré « En bref » ; les blocs suivants reprennent toute la largeur.
 */
class Lecture
{
    public const MAX_TEXTES = 2;

    /** @return array{0: list<array>, 1: list<array>} Les blocs à côté de l'encadré, puis les autres. */
    public static function scinder(array $blocks): array
    {
        $blocks = array_values($blocks);
        $n = 0;
        foreach ($blocks as $block) {
            $fond = $block['data']['options']['fond'] ?? 'clair';
            if ($n >= self::MAX_TEXTES || ($block['type'] ?? '') !== 'texte' || ! in_array($fond, ['clair', '', null], true)) {
                break;
            }
            $n++;
        }

        return [array_slice($blocks, 0, $n), array_slice($blocks, $n)];
    }
}
