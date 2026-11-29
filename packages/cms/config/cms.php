<?php

return [
    // Hôte unique du site en production (par exemple www.exemple.fr) : l'hôte sans www et le http y sont redirigés en 301.
    'canonical_host' => env('CANONICAL_HOST'),

    // Destinataires de l'e-mail de secours des demandes (séparés par des virgules) : utilisé seulement
    // si APPOLO Gestion n'est pas configuré ou n'a pas pris la demande.
    'demandes_destinataires' => array_values(array_filter(array_map('trim', explode(',', (string) env('DEMANDES_DESTINATAIRES', 'bernard@appolo.fr'))))),

    // APPOLO Gestion : les demandes y deviennent des opportunités « Piste » (Réglages › Prospects côté Gestion),
    // par exemple GESTION_LEADS_URL=https://gestion.portail.pro/prospects/appolo. Sans adresse ni secret,
    // elles partent seulement par e-mail aux destinataires ci-dessus.
    'gestion' => [
        'url' => env('GESTION_LEADS_URL'),
        'secret' => env('GESTION_LEADS_SECRET'),
        'source' => env('GESTION_LEADS_SOURCE'),
    ],

    // Diagnostic offert (bloc « Diagnostic ») : clé de l'API PageSpeed Insights de Google (facultative, mais sans clé
    // le quota est très bas), délai de rappel promis au visiteur, et nombre d'analyses par jour pour une même adresse e-mail.
    'diagnostic' => [
        'pagespeed_key' => env('CMS_PAGESPEED_KEY'),
        'rappel' => env('CMS_DIAGNOSTIC_RAPPEL', 'sous 48 h ouvrées'),
        'par_email' => (int) env('CMS_DIAGNOSTIC_PAR_EMAIL', 3),
    ],

    // Distribution (archives signées) : d'où viennent les versions, et contrôle après une mise à jour.
    'distribution' => [
        // API des GitHub Releases du dépôt, ou dossier local de fiches (essais). Le module Sites de backup.appolo.fr prendra le relais.
        'source' => env('CMS_VERSIONS_SOURCE', 'https://api.github.com/repos/bgibout/appolo-cms/releases'),
        // Nombre de versions gardées dans releases/ (retour arrière).
        'versions_gardees' => (int) env('CMS_VERSIONS_GARDEES', 3),
        // Délai d'attente pour que PHP serve la nouvelle version après la bascule (cache des chemins de PHP-FPM).
        'attente_bascule' => (int) env('CMS_ATTENTE_BASCULE', 150),
        // Adresse où l'agent contrôle le site après une bascule. Par défaut : APP_URL, résolue sur cette machine (127.0.0.1).
        'sante_url' => env('CMS_SANTE_URL'),
    ],

    // Couleur de l'admin (le site public suit son thème).
    'admin_color' => env('CMS_ADMIN_COLOR', '#1f5fbf'),
];
