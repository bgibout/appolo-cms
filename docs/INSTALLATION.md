# Installation et mises à jour d'un site APPOLO CMS

Un site de production ne passe ni par git ni par Composer : il reçoit une **archive signée** (code, dépendances, feuille de style), construite par la CI à chaque version publiée.

## Publier une version

1. Tests au vert sur `main`.
2. `git tag v1.2.3 && git push origin v1.2.3`.
3. Le workflow `publication.yml` (environnement GitHub « release ») relance les tests, construit l'archive (`installer/construire.sh`), la signe avec le secret `CMS_CLE_SIGNATURE` (Ed25519), vérifie la signature avec la clé publique du paquet, puis crée la version GitHub avec `appolo-cms-1.2.3.tar.gz`, sa fiche `appolo-cms-1.2.3.json` (version, empreinte SHA-256, signature, PHP requis) et `installer.php`.

La clé privée n'est jamais dans le dépôt. La clé publique est dans `packages/cms/resources/distribution/cle-publique.txt` et recopiée dans `installer/installer.php` (un test vérifie qu'elles sont identiques). Changer de clé : nouvelle paire, nouveau secret, les deux fichiers, puis une version.

Archive locale d'essai, sans CI : `CMS_CLE_SIGNATURE_FICHIER=… installer/construire.sh 1.2.3 dist` (avec `CMS_COPIE_DE_TRAVAIL=1` pour prendre aussi les fichiers non commités).

## Disposition sur le serveur

```
/home/{utilisateur}/htdocs/{domaine}/
├── current -> releases/1.2.3        lien relatif, basculé d'un coup à chaque mise à jour
├── releases/1.2.2, 1.2.3 …          les 3 dernières versions (CMS_VERSIONS_GARDEES)
└── shared/
    ├── .env
    ├── storage/                     médias, journaux, caches
    ├── database/database.sqlite
    ├── sauvegardes/                 copie de la base avant chaque mise à jour
    ├── mises-a-jour.json            journal des mises à jour
    └── .installe                    marque d'installation réussie
```

## Installer un nouveau site (CloudPanel)

1. CloudPanel › Ajouter un site › PHP (gabarit Generic, PHP 8.4), domaine du site.
2. En SSH, avec l'utilisateur du site, dans le dossier du site :

```bash
curl -fsSL https://raw.githubusercontent.com/bgibout/appolo-cms/main/installer/installer.sh | bash -s -- --url=https://www.exemple.fr --email=admin@exemple.fr --nom-site="Exemple" --ip=51.210.129.130
```

   Options : `--version=1.2.3` (sinon la dernière), `--paquet=site.cmspack.zip` (contenu importé à l'installation), `--source=URL|dossier` (autre dépôt de versions), `--ip=` (refuse si le domaine ne pointe pas sur la machine), `--prerequis` (contrôle seul).
3. L'installateur vérifie PHP et les extensions, télécharge l'archive, contrôle empreinte et signature, écrit `shared/.env`, migre, crée l'administrateur et affiche le lien pour choisir son mot de passe, puis les étapes restantes :
   - Site › Paramètres : **Root Directory** sur `current/public` ;
   - Site › Vhost : `$document_root` → `$realpath_root` dans `SCRIPT_FILENAME` (sans quoi PHP-FPM peut servir l'ancienne version jusqu'à deux minutes après une bascule) ;
   - Site › Tâches cron : `* * * * * php8.4 …/current/artisan schedule:run` ;
   - si ces deux réglages sont faits à la main dans le fichier nginx plutôt que dans l'interface, les reporter aussi dans la base de CloudPanel (`site.root_directory` et `site.vhost_template`), sinon la prochaine modification du vhost dans l'interface les efface ;
   - certificat Let's Encrypt une fois le DNS en place, puis réglages `MAIL_*` et Gestion dans `shared/.env`.

Sans SSH : déposer `installer.php` dans `current/public/` et l'ouvrir dans le navigateur. Il demande le code écrit dans `INSTALLATION-CODE.txt` à la racine du site (preuve d'accès au serveur), suit les mêmes étapes en quatre écrans et s'efface à la fin.

Un site déjà installé (`shared/.installe`) n'est jamais réinstallé.

## Mettre à jour

```bash
php8.4 current/artisan cms:mettre-a-jour --verifier     # version en place, dernière publiée, nature (correctif, mineure, majeure)
php8.4 current/artisan cms:mettre-a-jour                # dernière version (demande confirmation ; --oui sans question)
php8.4 current/artisan cms:mettre-a-jour 1.2.3          # version précise
php8.4 current/artisan cms:mettre-a-jour --journal      # dernières mises à jour et retours
php8.4 current/artisan cms:mettre-a-jour --retour       # revenir à la version précédente
```

Déroulé : téléchargement et contrôle de la signature → extraction dans `releases/` et préparation (caches) → copie de la base dans `shared/sauvegardes` → maintenance → migrations → bascule de `current` → fin de maintenance → contrôle (`/_cms/sante` doit annoncer la nouvelle version, puis l'accueil, `/admin/login` et une page par type de bloc doivent répondre sans erreur 500).

**Retour arrière automatique** : si une étape échoue après la bascule, `current` revient sur l'ancienne version, la base est restaurée depuis la copie, le site sort de maintenance et le contrôle est refait. Le journal garde la cause. `--simuler-echec` provoque ce retour pour l'essayer.

`--retour` manuel ne restaure la base que si la copie a moins de 7 jours et qu'aucun contenu n'a changé depuis ; sinon seul le code revient (les migrations du CMS restent compatibles d'une version à la précédente).

Réglages (`shared/.env`) : `CMS_VERSIONS_SOURCE` (dépôt des versions, GitHub Releases par défaut ; la console backup.appolo.fr le prendra au lot L7), `CMS_VERSIONS_GARDEES` (3), `CMS_ATTENTE_BASCULE` (150 s d'attente maximale de la nouvelle version), `CMS_SANTE_URL` (adresse du contrôle, sinon `APP_URL` résolue vers 127.0.0.1).

## Contenu des sites

Les paquets de site (`*.cmspack.zip`) ne passent jamais par git : par backup.appolo.fr ou par l'admin du site (Administration › Paquet de site). Voir `EDITION.md`.
