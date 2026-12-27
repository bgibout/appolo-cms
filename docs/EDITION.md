# Interface d'édition des contenus

L'admin Filament (`/admin`) gère tout le contenu du site : pages en blocs, guides, menus, médiathèque, demandes, redirections, réglages et comptes. Elle est fournie par le paquet `appolo/cms`, identique sur chaque site APPOLO : seuls le contenu, les réglages et le thème changent d'un site à l'autre.

## Rôles

| | Rédacteur | Administrateur |
|---|---|---|
| Pages, médiathèque, menus | oui | oui |
| Redirections, réglages, comptes | non | oui |

Un compte créé avec `php artisan make:filament-user` est administrateur. Les autres se créent dans *Administration > Comptes*.

## Pages

- Une page : un titre, une adresse (avec page parente éventuelle), un statut (brouillon, publiée, publication programmée) et une suite de blocs.
- Les blocs s'ajoutent, se réordonnent par glisser-déposer, se dupliquent et se replient. Chaque bloc a des options d'affichage : fond (clair, teinté, sombre, couleur principale), espacement, ancre, masquage, dates d'affichage.
- **Aperçu** : lien signé valable une heure, qui montre la page même en brouillon. Il peut être envoyé pour validation.
- **Dupliquer** : copie en brouillon, pour partir d'une page existante (une page secteur, par exemple).
- **Changer l'adresse** crée une redirection 301 de l'ancienne adresse, et des adresses des sous-pages, sans chaîne de redirections.
- **Révisions** : les 20 dernières versions, sous le formulaire ; « Restaurer » reprend une version (la version actuelle reste dans l'historique).
- **Référencement** : titre pour Google (60 caractères), description (155), résumé court (cartes du bloc « Liens vers des pages »), image de partage, adresse canonique, noindex.
- Une seule page d'accueil (adresse `/`) : en cocher une autre fait passer l'ancienne à `/accueil-precedent`.

### Aperçu en direct

- **Blocs repliés** : chaque bloc de la liste montre son rendu réel, réduit, avec la feuille et le thème du site. Un clic sur le crayon ouvre sa fenêtre de saisie.
- **Fenêtre de saisie** : les champs à gauche, l'aperçu du bloc à droite, redessiné moins d'une seconde après chaque frappe. Rien n'est enregistré : « Valider » reporte la saisie dans la page, « Enregistrer » l'enregistre.
- **Côte à côte** (bouton d'en-tête, pages et guides) : la page entière à droite du formulaire, en largeur ordinateur, tablette ou téléphone. Elle suit le formulaire non enregistré. Pendant la saisie d'un bloc, la fenêtre se range à gauche, le bloc est signalé d'un liseré orange et la page défile jusqu'à lui. Le panneau reste ouvert d'une page à l'autre dans l'onglet.
- Sous 1100 px de large, le panneau prend tout l'écran ; la fenêtre de saisie garde son propre aperçu.

## Catalogue des blocs

Chaque bloc a un exemple et ses variantes sur la page « Démonstration des blocs » (`php artisan db:seed --class='Appolo\Cms\Database\Seeders\DemoSeeder'`).

| Bloc | Usage et variantes |
|---|---|
| Hero | Haut de page, titre principal (H1) avec fin mise en valeur, étiquette, 2 boutons, arguments ; visuel : aucun (avec fil d'Ariane possible), image légendée (avec version pour téléphone), cadre d’écran, téléphones, éditeur diffusé, vidéo, tableau d'exemple (échéances), questions (deux à six, un clic sur chacune affiche son écran) ; accès rapides (ligne de liens vers les parties de la page) ; texte à gauche, à droite ou centré |
| Réassurance | 1 à 6 arguments courts avec icône |
| Texte | Texte riche ; présentation « encadré » avec un ton (information, réussite, attention, neutre) |
| Texte + visuel | Étiquette, titre grand ou moyen, texte, puces, étiquettes, note, boutons ; image, capture, cadre d'écran, navigateur ou encadré de prix ; disposition « rangées alternées » (plusieurs textes et visuels, surtitres numérotés) |
| Colonnes | Une ou deux colonnes : texte, liste cochée, petit tableau de prix, questions, note, boutons, à plat ou en carte |
| Étapes | 2 à 5 étapes numérotées avec visuel |
| Journée heure par heure | Frise de 2 à 8 moments : heure, lieu, titre, texte, lien et écran (navigateur, téléphone, tablette ou image, avec version pour téléphone) |
| Grille de cartes | Styles icônes en mosaïque, cartes, étapes numérotées, profils (qui, question, texte), cartes avec un écran sur fond pâle ou suite d'événements avec un état coloré ; 2, 3 ou 4 colonnes ; étiquette, mention, lien ; visuel, boutons et liens en pastilles sous la grille |
| Capture annotée | Capture de l'appli avec repères numérotés (positions en %) |
| Mur d'écrans | 2 à 6 slides dans des cadres d'écran, paysage ou portrait |
| Liens vers des pages | Pages choisies ou sous-pages d'une page, plus des liens libres ; cartes avec visuel (image de partage), cartes avec résumé (résumé court de la page, sinon description SEO) ou pastilles, grandes cartes illustrées (image, accroche et texte de lien propres à chaque page) |
| Chiffres clés | 2 à 4 chiffres avec source |
| Grille tarifaire | En cartes, ou en tableau (une colonne par offre, une ligne par palier). Offres avec accroche, prix HT ou « Sur devis », liste, bouton, mise en avant, note sous la grille |
| Options et modules | Lignes avec prix ou « Sur devis » |
| Tableau comparatif | Colonnes et lignes libres ; « oui » s'affiche en coche ou en point plein ; introduction, titre à côté du tableau, lien par ligne |
| FAQ | Questions/réponses avec balisage FAQPage |
| Témoignage | Citation ; affichée seulement si l'accord du client est coché |
| Logos clients | Logo (ou nom), lien ; en cartes ou en logos seuls (partenaires) ; seuls les clients avec accord s'affichent |
| Appel à l'action | Bandeau coloré, présentation sobre centrée, ou boutons seuls |
| Formulaire | Démo ou devis, envoyé vers APPOLO Gestion ; structure réglable (voir plus bas) |
| Derniers guides | Derniers guides publiés, d'une catégorie ou de toutes ; rien n'est affiché sans guide en ligne |
| Équipe | Photo ou initiale, prénom, rôles |
| Coordonnées | Reprises des réglages, avec boutons |
| Vidéo | MP4 muet en boucle, image d'attente ; pour une vidéo avec voix ou musique, bouton « Activer le son » (la vidéo repart alors du début) |
| Tutoriel | Vidéo YouTube avec ses chapitres (rien n'est demandé à YouTube avant le clic), « avant de commencer », étapes numérotées avec captures et passage de la vidéo, cas particuliers, liens. Dans les textes : `**libellé**` en gras, `[texte](/adresse)` pour un lien. Balisé pour Google (VideoObject) si l'image et la date de publication sont remplies |
| Sommaire de tutoriels | Groupes de pages qui portent un bloc Tutoriel, dans l'ordre de découverte, et choix par métier facultatif. Titre, résumé, image, durée et condition d'accès sont lus dans chaque page ; le numéro du tuto et ses voisins viennent du sommaire de la page parente. Une page à l'adresse « guides/tutos » est rangée sous la rubrique Guides et proposée avec ses catégories |
| Galerie | Images en grille ou en carrousel, sans cadre (avec version pour téléphone) ou en capture, navigateur, écran ou téléphone |

Surtitre, titre et introduction sont disponibles sur la plupart des blocs ; les options d'affichage (fond, espacement, ancre, masquage, dates) sur tous.

**Blocs proposés.** Admin › Configuration › Apparence › Blocs proposés : les blocs que les rédacteurs peuvent ajouter. Un bloc décoché reste modifiable dans les pages qui l'emploient déjà. Un bloc ajouté par une version suivante du CMS arrive décoché.

### Ajouter un bloc

Un bloc entre toujours dans le paquet (`packages/cms`), jamais dans un site.

1. Une classe dans `packages/cms/src/Blocks` qui étend `Block` : `name()`, `label()`, `icon()`, `fields()`, `sample()`, et `variants()` pour ses autres présentations.
2. Son gabarit `packages/cms/resources/views/blocks/{name-avec-tirets}.blade.php` (variables `$data`, `$options` et `$page`). Un gabarit qui ne produit rien n'ouvre pas de section. Son CSS n'emploie que les jetons du thème (`var(--brand)`, `var(--r)`…), jamais une couleur en dur.
3. Une ligne dans `Catalogue::BLOCKS`. Le test « chaque bloc du catalogue s'affiche » vérifie l'exemple et chaque variante.

L'aperçu de l'éditeur (`Support\Apercu`) affiche le bloc sans rien à ajouter. Il passe par une iframe où les scripts ne tournent pas : le gabarit doit s'afficher correctement sans JavaScript.

### Changer les champs d'un bloc

Les données d'un bloc gardent la version de son schéma (`_v`). Ajouter un champ facultatif ne demande rien. Renommer, supprimer ou restructurer un champ demande de monter `version()` et de traduire les anciennes données dans `upgrade($data, $from)` (exemple : `TexteVisuel` v2, où le bouton unique devient la liste « boutons »). La traduction se fait à la lecture, pour les pages, les guides, les révisions et les paquets de site. Un bloc inconnu est gardé tel quel, sans s'afficher.

## Médiathèque

- Envoi multiple : JPEG, PNG, WebP, GIF, SVG, MP4 ; poids maximal dans les réglages (20 Mo par défaut).
- Les images sont converties en WebP (2400 px de large au plus) avec des variantes 480, 960 et 1600 px servies en `srcset`.
- Les SVG sont nettoyés (scripts, attributs d'événement, liens javascript, DOCTYPE refusés).
- Texte alternatif obligatoire pour une image, légende, crédit, dossier, point focal (position du sujet au recadrage).
- « Utilisé dans » liste les pages, menus et réglages qui l'emploient ; un média utilisé ne peut pas être supprimé.
- « Remplacer le fichier » garde la même adresse (utile pour une capture de l'appli mise à jour). Le nouveau fichier doit être du même type.
- Pour une série de visuels fournis (captures refaites, maquette) : `php artisan cms:visuels {dossier}`. Chaque fichier remplace le média de même nom d'origine, à la même adresse, s'il a changé depuis le dernier passage (`--tout` reprend tout, `--simulation` montre ce qui serait fait). Un `textes.json` dans le dossier donne les textes alternatifs. Un fichier sans média correspondant est signalé, jamais créé.
- Dans un bloc, le sélecteur de média permet aussi d'envoyer un fichier sans quitter la page.

## Menus

Six emplacements fixes : menu principal, bouton d'action de l'en-tête, trois colonnes de pied de page, barre légale. Éléments : page du site (l'adresse suit ; une page hors ligne n'apparaît pas), ancre, lien externe (nouvel onglet), bouton. Sous-menus sur un niveau, avec description courte et icône.

**Grand menu** (menu principal) : cocher « Grand menu » sur un élément qui a un sous-menu. Le panneau s'ouvre sur toute la largeur, noms et phrase courte à gauche, image de la ligne survolée à droite, sur un fond pâle de la couleur du site ; l'image se choisit sur chaque sous-élément, de préférence à fond transparent. « Lien vers la page complète » mène à la page de l'élément. Au téléphone, la rubrique se déplie sur place, sans image.

## Redirections et réglages

- Redirections 301 ou 302 éditables, avec compteur de visites. Celles créées par un changement d'adresse portent la note « Changement d'adresse de la page ».
- Réglages : coordonnées, réseaux sociaux, liens vers l'appli, image de partage par défaut, poids maximal des médias, balise de mesure d'audience (ajoutée en production seulement).

## Paquet de site

Admin › Administration › **Paquet de site** (administrateurs). Un paquet (`.cmspack.zip`, format `appolo-cms/1`) emporte les pages, guides, réalisations, menus, redirections, réglages, le thème et les médias (fichiers compris, même adresse). Jamais les comptes, les demandes reçues, les révisions ni les secrets. Les paquets passent par backup.appolo.fr ou en direct par l'admin du site concerné, **jamais par git**.

- **Exporter le site** télécharge le paquet du site.
- **Importer un paquet** : choisir le fichier et le mode, puis lire la simulation. Rien n'est appliqué avant « Importer ».
  - *Installation* : CMS vierge ; les pages de démonstration sont retirées.
  - *Mise à jour* : pour chaque page, guide, réalisation, et pour les médias, menus, redirections, réglages, thème : remplacer, ajouter si nouveau (par défaut), ou ignorer.
  - *Remplacement* : le site prend le contenu du paquet ; les pages absentes du paquet passent en brouillon, jamais effacées.
- **Prérequis** : le paquet dit ce qu'il exige (version du CMS, extensions qui fournissent ses blocs, blocs et version de leur schéma, modules, préréglage de thème, PHP). La simulation les vérifie : un module éteint (Réalisations) est activé par l'import ; du code manquant (CMS trop ancien, extension absente, bloc inconnu) bloque l'import et la page donne la commande à lancer sur le serveur.
- **Simulation** : contenus nouveaux, modifiés (champs et blocs qui changent, bloc par bloc), identiques, absents du paquet ; références introuvables. Elle est recalculée au moment d'importer.
- **Annuler cet import** : le dernier import appliqué s'annule en entier (contenus créés supprimés, modifiés remis, fichiers de médias remplacés remis, réglages rétablis). Une page remplacée garde aussi sa version précédente dans ses révisions.

Ligne de commande : `cms:exporter`, `cms:importer paquet.cmspack.zip --simuler`, `cms:annuler-import`.

Pour un développeur : un champ de bloc qui renvoie à une page ou une réalisation se déclare dans `references()` du bloc (voir `CartesSecteurs`, `Formulaire`), sinon l'import le laisserait pointer vers l'identifiant du site d'origine.

## Recopier l'interface dans un autre site

Fichiers à reprendre : `app/Blocks`, `app/Models/{Page,PageRevision,Menu,Media,MediaFolder,Redirect,Setting}.php`, `app/Support`, `app/Filament`, `app/Http/Controllers/PageController.php`, la migration `create_contenus_tables`, le champ `role` des comptes, `resources/views/{blocks,components,partials,layouts,page.blade.php}`, et les tests. Adapter ensuite les couleurs (`public/css/site.css`, panneau Filament), le logo, les réglages par défaut (`Setting::DEFAULTS`) et la liste des blocs utiles au site.

## Guides

Admin › Guides. Un guide se rédige comme une page (blocs), avec en plus :

- une **catégorie** (elle range le guide dans /guides et alimente le bloc « Derniers guides » des pages secteurs) ;
- un **chapô** : la réponse directe à la question du titre, en deux ou trois phrases ;
- une **FAQ** affichée en fin de guide et balisée pour Google ; un appel à la démo suit automatiquement, sauf si le guide contient déjà un bloc « Appel à l'action ».

Statuts : brouillon, publié, ou programmé à une date. Le bouton « Aperçu » montre un brouillon sans le publier. Avant une mise en ligne, `php artisan cms:audit-seo` doit finir sans erreur.


## Réalisations

Rubrique de portfolio, à activer dans Admin › Configuration › Modules. Désactivée, elle n'apparaît ni sur le site (/realisations répond 404) ni dans l'admin. Configuration › Rubriques donne le titre de la rubrique, sa présentation, la liste des **services**, qui servent de filtres (/realisations?service=…), et l'appel à l'action placé sous chaque fiche.

Une réalisation se rédige comme une page (blocs : contexte, points forts, accompagnement…), avec en plus le client, l'année, les services, l'image principale, le lien vers le projet en ligne, le chapô, l'équipe du projet (nom et rôle) et les outils. « Mettre en avant » la place en tête de la liste et du bloc. La fiche est balisée pour Google (CreativeWork) et propose « Autres réalisations », celles qui partagent un service d'abord.

Le bloc **« Dernières réalisations »** montre les dernières réalisations (mises en avant d'abord), celles d'un service, ou un choix fait à la main dans l'ordre voulu.

## Formulaires

Le bloc « Formulaire » envoie une demande de démo, de devis ou une prise de contact vers APPOLO Gestion, avec un e-mail de secours si Gestion ne la prend pas. Les champs fixes sont le prénom, le nom, l'e-mail, le téléphone, la structure, la fonction, le message et le consentement. Tout le reste se règle dans le bloc :

- titre, texte, étapes affichées à côté du formulaire et message après l'envoi ;
- dans « Structure du formulaire » : l'intitulé du champ « Structure » et son exemple, le téléphone obligatoire ou non, l'intitulé du message ;
- jusqu'à 8 **champs complémentaires** : texte court, texte long, liste de choix, nombre, mois, date ou case à cocher, obligatoires ou non, avec une aide.

**Prise de contact** : la structure et le téléphone deviennent facultatifs, le message obligatoire. Le sujet envoyé à Gestion est « Contact {nom du site} ». Chaque réglage reste modifiable dans « Structure du formulaire » (« Structure obligatoire », « Téléphone obligatoire »).

Les réponses aux champs complémentaires sont gardées avec la demande sous leur libellé (« Secteur : Commerce »), affichées dans Admin › Demandes et transmises à Gestion. Une demande indésirable (spam, message sans objet) se supprime dans Admin › Demandes, par son bouton « Supprimer » ou en cochant plusieurs lignes ; la suppression est définitive et ne touche pas à l’opportunité déjà créée dans Gestion. La structure est relue dans la page publiée, jamais dans ce que le navigateur envoie : changer un libellé ne touche pas aux demandes déjà reçues.

## Identité du site

Admin › Configuration › Identité et coordonnées : nom du site (titre des pages, partage, e-mails, admin), accroche du pied de page, logo clair, logo négatif et icône d'onglet, choisis dans la médiathèque. Sans logo, le nom du site s'affiche à sa place. Configuration › Rubriques (« Appli présentée », « Guides ») règle le lien vers l'appli, les données structurées du logiciel, les catégories des guides, leur auteur par défaut et l'appel à l'action placé sous chaque guide.

## Thème

Admin › Configuration › Apparence › Thème. Un préréglage donne toutes les couleurs, les polices et les arrondis :

- **APPOLO** : vert et ambre, d'après Concours en ligne ;
- **IrisPlay** : bleu ;
- **OSCAR** : encre et menthe.

Les réglages peuvent ensuite remplacer huit couleurs, en clair et en sombre : principale, actions, bandes sombres, fond, bandes teintées, texte, texte secondaire, filets. Les déclinaisons d'une couleur remplacée (fond léger, texte coloré) sont recalculées seules. On règle aussi :

- les trois polices (titres, texte, surtitres), choisies parmi Figtree, Inter, Public Sans, Schibsted Grotesk, JetBrains Mono ou la police du système, toutes servies par le site ;
- l'arrondi des cartes et la forme des boutons ;
- l'affichage : selon l'appareil, toujours clair ou toujours sombre.

Pour essayer un préréglage sans l'enregistrer, une personne connectée à l'admin ajoute `?theme=oscar` (ou `appolo`, `irisplay`) et `&mode=sombre` à l'adresse d'une page.

## Modules et liaisons

Admin › Configuration › **Modules** : fonctions à activer selon le site. **Réalisations** (portfolio) et **Diagnostic offert** (bloc « Diagnostic offert » : score, trois priorités, rapport par e-mail, demande dans Gestion). Un module désactivé disparaît du site (adresses en 404, bloc vide) et de l'éditeur ; ses contenus et réglages sont gardés. Le diagnostic se règle sur la même page une fois activé : clé PageSpeed Insights (bouton « Tester la clé PageSpeed »), délai de rappel annoncé, diagnostics par e-mail et par jour. Un paquet de site qui emploie un module l'active à l'import.

Admin › Configuration › **Formulaires et liaisons** : adresse et secret d'APPOLO Gestion (Gestion › Réglages › Prospects), source affichée dans Gestion, destinataires des demandes par e-mail. Les secrets ne sont jamais réaffichés : laisser le champ vide garde la valeur enregistrée, une case l'efface. Ces liaisons sont propres à chaque installation et ne partent jamais dans un paquet de site.

## Captures agrandies au clic

Configuration › Apparence › « Agrandir les captures au clic » : chaque capture d'écran s'ouvre en grand (clic, ou Entrée au clavier). Désactivé par défaut.
