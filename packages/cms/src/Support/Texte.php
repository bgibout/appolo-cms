<?php

namespace Appolo\Cms\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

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

    /**
     * Résumé d'un chapô pour une carte : les phrases entières qui tiennent dans $max caractères ; si la première est
     * déjà trop longue, coupée entre deux mots avec « … ».
     */
    public static function resume(?string $texte, int $max): string
    {
        $texte = trim(preg_replace('/\s+/u', ' ', (string) $texte));
        if (mb_strlen($texte) <= $max) {
            return $texte;
        }
        $garde = '';
        foreach (preg_split('/(?<=[.!?…])\s+/u', $texte) as $phrase) {
            $suite = $garde === '' ? $phrase : $garde.' '.$phrase;
            if (mb_strlen($suite) > $max) {
                break;
            }
            $garde = $suite;
        }

        return $garde !== '' ? $garde : rtrim(Str::limit($texte, $max - 1, '', true), ' ,;:').'…';
    }

    /**
     * Titre avec un ou plusieurs mots mis en valeur, entourés d'astérisques dans la saisie (« pour les *bars* ») :
     * affichés dans la couleur principale, et soulignés d'un trait à la main dans l'allure « dessinée ».
     */
    public static function emphase(?string $titre): HtmlString
    {
        $html = e(self::insecables((string) $titre));

        return new HtmlString(preg_replace('/\*([^*\n]+?)\*/u', '<em class="emphase">$1</em>', $html));
    }

    /** Le même titre sans les astérisques de mise en valeur (attributs, résumés, titre de la page). */
    public static function sansEmphase(?string $titre): string
    {
        return preg_replace('/\*([^*\n]+?)\*/u', '$1', (string) $titre);
    }

    /** Typographie française : une espace insécable avant « : ; ! ? € % », entre les milliers et à l'intérieur des guillemets, pour qu'aucun signe ne commence une ligne. */
    public static function insecables(?string $texte): string
    {
        $texte = preg_replace('/ +([:;!?»€%])/u', "\u{00A0}$1", (string) $texte);
        $texte = preg_replace('/(?<=\d) (?=\d{3}(?!\d))/u', "\u{00A0}", $texte);

        return preg_replace('/« +/u', "«\u{00A0}", $texte);
    }
}
