# APPOLO CMS

Lire `README.md` et la note de cadrage `docs/cadrage-appolo-cms.html` avant de reprendre.

- Tout le code du site va dans `packages/cms` (espace `Appolo\Cms`, vues `cms::`). `starter/` reste sans code propre : un besoin d'un site devient un réglage, un bloc ou une option du paquet, jamais du code dans un site.
- Local par Docker à la racine : `docker compose exec app …` (dossier de travail `starter/`). Tests `php artisan test` (dans `starter/tests`), style `vendor/bin/pint ../packages/cms tests`.
- Nom, logo, coordonnées, guides, appli présentée : `Setting` (`Setting::siteName()`, `DEFAULTS`). Jamais une marque écrite en dur.
- Diagnostic offert (bloc `diagnostic`, `DiagnosticController`, `Diagnostic\Analyse`) : analyse lancée après la réponse, page de résultat qui se recharge seule (`/diagnostic/resultat/{uuid}`, non indexée), rapport par e-mail, demande de type `diagnostic` vers Gestion. Toute requête vers le site analysé passe par `AdressePublique` (adresses publiques seulement, IP épinglée, redirections recontrôlées). Tests dans `DiagnosticTest`.
- Formulaire : champs fixes + champs complémentaires réglés dans le bloc (`Formulaire::extraFields()`), relus côté serveur dans la page publiée (`page` + rang `bloc`), réponses dans `demandes.details`.
- Données des blocs : garder les clés existantes (les sites actuels seront migrés avec leurs données). Renommer ou restructurer un champ : monter `version()` du bloc et traduire dans `upgrade()` (voir `TexteVisuel` v2, `Blocks\Schema`, cast `BlocksCast`). Nouvelle présentation d'un bloc : l'ajouter à `variants()`, elle passe dans la démonstration et le test de rendu.
- CSS : uniquement les jetons du thème (`Support\Theme`, préréglages APPOLO, IrisPlay, OSCAR, Agence), jamais une couleur en dur. Polices : celles du CMS (`resources/dist/fonts`, à ajouter avec `git add -f`, dist/ est ignoré) ou déposées par le site (Réglages › Thème › Polices du site, fichiers sur le disque public sous `polices/`, transportés par le paquet de site). Vérifier chaque variante avec `?theme=…&mode=sombre` connecté à l'admin.
- Hébergement cible : CloudPanel (Nginx, Root Directory sur `current/public`), mêmes réglages et procédures pour tous les sites.
- Aperçu en direct de l'éditeur (`Support\Apercu`, trait `ApercuEnDirect`, vues `admin/apercu-*`) : un gabarit de bloc doit s'afficher sans JavaScript (iframe sans scripts). Tests dans `ApercuTest`.
- Paquet de site (`Paquet\*`, `cms:exporter`, `cms:importer`) : tout champ de bloc qui renvoie à une page ou une réalisation se déclare dans `references()` du bloc, sinon l'import pointe vers le mauvais contenu. Tests dans `PaquetTest`.
- Git ne reçoit que le code du CMS : jamais un paquet (`*.cmspack.zip`), une base, des médias, des textes ou réglages propres à un site. Les paquets passent par backup.appolo.fr ou en direct par l'admin du site concerné (Outils › Paquet de site).
- Interface, textes et commentaires en français.
