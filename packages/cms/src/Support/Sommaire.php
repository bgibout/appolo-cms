<?php

namespace Appolo\Cms\Support;

use Illuminate\Support\Str;

/**
 * Sommaire d'un article : donne une ancre à chaque titre H2 du HTML rendu (sauf s'il en a déjà une) et renvoie la
 * liste des entrées, dans l'ordre de lecture.
 */
class Sommaire
{
    /** @return array{0: string, 1: list<array{id: string, titre: string}>} Le HTML ancré, puis les entrées. */
    public static function ancrer(string $html, string $prefixe = 's-'): array
    {
        $entrees = [];
        $pris = [];
        $html = preg_replace_callback('~<h2((?:\s[^>]*)?)>(.*?)</h2>~s', function (array $m) use (&$entrees, &$pris, $prefixe) {
            $titre = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($titre === '') {
                return $m[0];
            }
            if (preg_match('~\sid="([^"]+)"~', $m[1], $id)) {
                $ancre = $id[1];
                $attributs = $m[1];
            } else {
                $base = $prefixe.(Str::slug(str_replace(["'", '’'], ' ', $titre)) ?: 'titre');
                $ancre = $base;
                for ($n = 2; isset($pris[$ancre]); $n++) {
                    $ancre = $base.'-'.$n;
                }
                $attributs = ' id="'.$ancre.'"'.$m[1];
            }
            $pris[$ancre] = true;
            $entrees[] = ['id' => $ancre, 'titre' => $titre];

            return '<h2'.$attributs.'>'.$m[2].'</h2>';
        }, $html);

        return [$html, $entrees];
    }
}
