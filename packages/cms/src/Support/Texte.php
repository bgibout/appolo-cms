<?php

namespace Appolo\Cms\Support;

/**
 * Petites règles de français pour les phrases que le CMS compose avec un nom (raison sociale, nom du site).
 */
class Texte
{
    /** « que » suivi du nom, élidé devant une voyelle ou un h muet : « qu'APPOLO », « que Mon-GE ». */
    public static function que(string $nom): string
    {
        $nom = trim($nom);

        return preg_match('/^[aeiouyhàâäéèêëîïôöùûüœæ]/iu', $nom) ? 'qu\''.$nom : 'que '.$nom;
    }
}
