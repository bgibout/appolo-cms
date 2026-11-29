<?php

namespace Appolo\Cms\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Filtres anti-robots des formulaires publics, sans service extérieur ni captcha.
 * Un envoi suspect est écarté en silence : le robot voit la page de remerciement, rien n'est enregistré ni transmis.
 */
class AntiSpam
{
    /** Délai minimal entre l'affichage du formulaire et l'envoi : un humain ne remplit pas le formulaire en moins de temps. */
    public const DELAI_MINIMAL = 3;

    /** Champs texte contrôlés. */
    private const CHAMPS = ['prenom', 'nom', 'societe', 'email', 'telephone', 'message'];

    /** Jeton chiffré qui porte l'heure d'affichage du formulaire (champ caché « jeton »). */
    public static function jeton(?int $affichage = null): string
    {
        return Crypt::encryptString((string) ($affichage ?? time()));
    }

    /** Renvoie le motif du rejet, ou null si l'envoi paraît humain. */
    public static function motif(Request $request): ?string
    {
        if (filled($request->input('site_web'))) {
            return 'champ-piege';
        }

        try {
            $affichage = (int) Crypt::decryptString((string) $request->input('jeton'));
        } catch (DecryptException) {
            return 'jeton-absent';
        }
        if (time() - $affichage < self::DELAI_MINIMAL) {
            return 'trop-rapide';
        }

        $textes = collect(self::CHAMPS)->map(fn ($c) => (string) $request->input($c))->implode("\n");

        // Le site s'adresse à des entreprises françaises : cyrillique, grec, arabe, hébreu, écritures asiatiques… viennent des robots.
        if (preg_match('/[\x{0370}-\x{03FF}\x{0400}-\x{052F}\x{0590}-\x{06FF}\x{0E00}-\x{0E7F}\x{3040}-\x{30FF}\x{3400}-\x{9FFF}\x{AC00}-\x{D7AF}]/u', $textes)) {
            return 'alphabet';
        }

        // Un lien dans le nom ou la société, ou plus de deux liens dans le message.
        $lien = '~https?://|www\.|\[url~i';
        if (preg_match($lien, $request->input('prenom').' '.$request->input('nom').' '.$request->input('societe'))
            || preg_match_all($lien, (string) $request->input('message')) > 2) {
            return 'liens';
        }

        return null;
    }
}
