# APPOLO CMS

Le CMS commun des sites marketing d'APPOLO : pages en blocs, guides, médiathèque, menus, redirections, formulaires vers APPOLO Gestion, admin Filament. Il remplace les copies de l'éditeur faites dans les sites d'IrisPlay, de Concours en ligne et d'OSCAR. Note de cadrage : `docs/cadrage-appolo-cms.html`.

## Contenu du dépôt

| Dossier | Rôle |
|---|---|
| `packages/cms` | Paquet `appolo/cms` : tout le code du site (moteur, blocs, admin, vues, feuille de style, migrations, commandes). |
| `starter` | Appli de départ : Laravel 13 et le paquet, **sans code propre au site**. C'est elle qui est installée sur chaque vhost. |
| `docs` | Cadrage, guide d'édition. |
| `docker`, `compose.yaml` | Environnement local. |

Un site ne diffère d'un autre que par son contenu, ses réglages (Admin › Configuration : Identité et coordonnées, Apparence, Rubriques, Modules, Référencement, Formulaires et liaisons) et son thème (préréglage et couleurs, Configuration › Apparence).

## En local

```bash
docker compose up -d app
docker compose exec app composer setup          # première fois : .env, clé, base SQLite, menus, lien storage
docker compose exec app php artisan db:seed --class='Appolo\Cms\Database\Seeders\DemoSeeder'   # page « Démonstration des blocs »
docker compose exec app php artisan make:filament-user
```

Site : http://localhost:8020 · admin : http://localhost:8020/admin · e-mails : http://localhost:8040 (Mailpit).

Le paquet est relié à l'appli de départ par un dépôt Composer de type `path` (lien symbolique) : une modification dans `packages/cms` se voit tout de suite. Après un changement de `packages/cms/resources/dist`, relancer `php artisan cms:assets` (copie dans `public/vendor/cms`).

## Tests et style

```bash
docker compose exec app php artisan test
docker compose exec app vendor/bin/pint ../packages/cms tests
```

Les tests sont dans `starter/tests` : ils exercent le paquet dans une vraie appli.

## Commandes du paquet

| Commande | Rôle |
|---|---|
| `cms:assets` | Copie la feuille de style, les polices et les scripts du site dans `public/vendor/cms` (lancée après `composer install`). |
| `cms:audit-seo` | Contrôle des pages publiées (titres, descriptions, H1, images). |
| `cms:renvoyer-demandes` | Renvoie vers Gestion les demandes en attente (planifiée tous les quarts d'heure). |
| `cms:exporter {fichier?}` | Écrit le paquet de site (`.cmspack.zip`, format `appolo-cms/1`) ; par défaut dans `storage/app/private/paquets`. |
| `cms:importer {fichier} --mode= --simuler` | Simule puis importe un paquet (`installation`, `mise-a-jour`, `remplacement` ; `--choix=remplacer` pour tout remplacer, `--oui` sans question). |
| `cms:convertir {base} {sortie} --stockage= --complements=` | Convertit un ancien site irisv2-site (IrisPlay, Concours, OSCAR) en paquet `appolo-cms/1` sans toucher ni à l'ancien site ni au site courant : tables recopiées dans une base temporaire (comptes, demandes et révisions jamais repris), fichiers des médias pris dans `--stockage` (son `storage/app/public`), puis compléments JSON propres au site, gardés hors de git : `reglages` (clés de `Setting::DEFAULTS` seulement), `theme`, `fichiers` (réglage `*_media` → fichier ajouté à la médiathèque, chemin relatif au fichier de compléments), `noms`, `blocs` (`{"ancien": "nouveau"}`, ou `null` pour retirer ; un bloc inconnu du CMS bloque l'import), `donnees` (liste de `{"bloc": "formulaire", "si": {"type": "demo"}, "valeurs": {…}}` : ce que l'ancien gabarit codait en dur devient des données du bloc, clés absentes ou vides seulement). Rapport : tables, colonnes et réglages laissés de côté, blocs inconnus, médias sans fichier. |
| `cms:annuler-import {id?}` | Annule le dernier import appliqué. |
| `cms:mettre-a-jour {version?}` | Met à jour un site installé par archive, avec retour arrière automatique (`--verifier`, `--retour`, `--journal`, `--simuler-echec`, `--oui`). |
| `cms:administrateur {email}` | Crée ou promeut un administrateur et donne le lien pour choisir son mot de passe. |
| `cms:visuels {dossier}` | Remplace les médias par les fichiers fournis de même nom, à la même adresse (`--tout`, `--simulation`). |

## Configuration (`.env`)

`CANONICAL_HOST` (production : hôte unique, 301 du reste), `CMS_ADMIN_COLOR`. APPOLO Gestion (adresse, secret, source), destinataires des demandes, clé PageSpeed et réglages du diagnostic se règlent dans l'admin (Configuration › Formulaires et liaisons, Configuration › Modules), secrets chiffrés en base ; les anciennes variables `GESTION_LEADS_*`, `DEMANDES_DESTINATAIRES` et `CMS_PAGESPEED_KEY` ne servent plus que de repli quand le réglage est vide.

## Installation en production

Archive signée publiée par la CI à chaque tag `vX.Y.Z`, installateur `installer/installer.sh` (ou `installer.php` dans le navigateur), disposition `releases/` `shared/` `current`, mises à jour par `cms:mettre-a-jour`. Voir `docs/INSTALLATION.md`.

## Paquets de site

Les paquets (`*.cmspack.zip`) et toute donnée propre à un site ne vont jamais dans git : ils passent par backup.appolo.fr ou par l'admin du site concerné (Administration › Paquet de site). Voir `docs/EDITION.md`.

## Lots

L1 socle, L2 blocs fusionnés et thème à jetons, L3 aperçu en direct, L4 fonctions communes, L5 paquet de site, L6 distribution et installateur (faits), L7 module Sites de backup.appolo.fr, L8-L10 migrations des sites. Détail dans la note de cadrage.

Module Boutique (projet boutique ethylia, lots B2-B6) : B2 catalogue fait (catégories, fiches produits reliées aux articles d'APPOLO Gestion, bloc « Produits »), B3 espace pro fait (comptes validés par la gestion, prix pros, commandes et factures), B4 panier et paiement fait (panier, commande payée par carte via la gestion et Stripe, borne avec abonnement), B5 fait (fiches dans le paquet de site, reprise PrestaShop `cms:reprise-prestashop`, invitation des comptes repris) ; B6 bascule.
