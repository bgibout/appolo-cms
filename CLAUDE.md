# APPOLO CMS

Lire `README.md` et la note de cadrage `docs/cadrage-appolo-cms.html` avant de reprendre.

- Tout le code du site va dans `packages/cms` (espace `Appolo\Cms`, vues `cms::`). `starter/` reste sans code propre : un besoin d'un site devient un réglage, un bloc ou une option du paquet, jamais du code dans un site.
- Local par Docker à la racine : `docker compose exec app …` (dossier de travail `starter/`). Tests `php artisan test` (dans `starter/tests`), style `vendor/bin/pint ../packages/cms tests`.
- Nom, logo, coordonnées, guides, appli présentée : `Setting` (`Setting::siteName()`, `DEFAULTS`). Jamais une marque écrite en dur.
- Formulaire : champs fixes + champs complémentaires réglés dans le bloc (`Formulaire::extraFields()`), relus côté serveur dans la page publiée (`page` + rang `bloc`), réponses dans `demandes.details`.
- Données des blocs : garder les clés existantes (les sites actuels seront migrés avec leurs données) ; un changement de champs passera par une version de schéma et un convertisseur (lot L2).
- Hébergement cible : CloudPanel (Nginx, Root Directory sur `current/public`), mêmes réglages et procédures pour tous les sites.
- Interface, textes et commentaires en français.
