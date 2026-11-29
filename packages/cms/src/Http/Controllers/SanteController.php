<?php

namespace Appolo\Cms\Http\Controllers;

use Appolo\Cms\Distribution\Version;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Route de santé, lue par l'agent de mise à jour après une bascule (et plus tard par la console) : version servie,
 * base joignable, et si le serveur web suit le lien current à chaque requête ($realpath_root) ou par son cache.
 */
class SanteController
{
    public function __invoke(): JsonResponse
    {
        $base = rescue(fn () => DB::select('select 1 as ok')[0]->ok === 1, false, false);

        return response()->json([
            'ok' => $base,
            'version' => Version::actuelle(),
            'php' => PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION,
            // SCRIPT_FILENAME suit $realpath_root ; DOCUMENT_ROOT reste le chemin du lien current même dans ce cas.
            'chemin_reel' => str_contains((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''), '/releases/'),
        ], $base ? 200 : 503)->header('Cache-Control', 'no-store');
    }
}
