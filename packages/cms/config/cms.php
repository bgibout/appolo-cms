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

    // Couleur de l'admin (le site public suit son thème).
    'admin_color' => env('CMS_ADMIN_COLOR', '#1f5fbf'),
];
