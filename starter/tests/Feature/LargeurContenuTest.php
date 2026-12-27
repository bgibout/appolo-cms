<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Un texte calé à gauche occupe toute la largeur du contenu : seul ce qui est centré peut être limité dans la feuille de style. */
class LargeurContenuTest extends TestCase
{
    /** Éléments de texte qui ont, un jour, été limités à une partie de la page. */
    private const TEXTES = '/(\.lede|\.sec-head|\.prose|\.faq|\.mods|\.chapo|\.guide-titre|\.real-titre|\.guide-cover|\.boutique-cat-tete p|\.tu-avant p|\.form-wrap\.pleine > :first-child|\.hero\.sans-visuel \.grid > div:first-child)$/';

    /** Largeurs voulues : éléments centrés, texte posé à côté d'une photo, couverture en hauteur. */
    private const PERMIS = '/(\.c\b|centre\b|cta-|photo-moitie|\.portrait)/';

    public function test_aucun_texte_cale_a_gauche_n_est_limite_en_largeur(): void
    {
        $css = preg_replace('#/\*.*?\*/#s', '', file_get_contents(base_path('../packages/cms/resources/dist/css/site.css')));
        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $regles, PREG_SET_ORDER);
        $this->assertGreaterThan(500, count($regles));

        $fautes = [];
        foreach ($regles as [, $selecteurs, $corps]) {
            if (! preg_match('/max-width:(?!\s*(?:none|100%))/', $corps)) {
                continue;
            }
            foreach (array_map('trim', explode(',', $selecteurs)) as $s) {
                if (preg_match(self::TEXTES, $s) && ! preg_match(self::PERMIS, $s)) {
                    $fautes[] = $s;
                }
            }
        }

        $this->assertSame([], $fautes, 'Ces textes s\'arrêteraient avant le bord du contenu.');
    }
}
