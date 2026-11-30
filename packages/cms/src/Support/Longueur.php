<?php

namespace Appolo\Cms\Support;

/**
 * Longueur conseillée d'un texte pour Google (titre, description) : un compteur, et un avertissement au-delà.
 * Ce n'est jamais une règle : un texte plus long s'enregistre, Google en coupe seulement la fin à l'affichage.
 */
class Longueur
{
    public static function conseil(?string $texte, int $conseille, string $quoi): string
    {
        $n = mb_strlen((string) $texte);

        return $n > $conseille
            ? "⚠ $n caractères : Google coupera sans doute la fin $quoi (environ $conseille conseillés)."
            : "$n / $conseille caractères conseillés.";
    }
}
