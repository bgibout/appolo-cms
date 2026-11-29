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
- **Référencement** : titre pour Google (60 caractères), description (155), image de partage, adresse canonique, noindex.
- Une seule page d'accueil (adresse `/`) : en cocher une autre fait passer l'ancienne à `/accueil-precedent`.

## Catalogue des blocs

| Bloc | Usage |
|---|---|
| Hero | Haut de page, titre principal (H1), 2 boutons, visuel image, slide en cadre d'écran ou vidéo |
| Réassurance | 2 à 4 arguments courts avec icône |
| Texte | Texte riche : intertitres, listes, liens, tableaux |
| Texte + visuel | Titre, texte, puces, bouton, image ou slide en cadre d'écran |
| Étapes | 2 à 5 étapes numérotées |
| Grille de fonctions | 3 à 12 cartes avec icône |
| Capture annotée | Capture de l'appli avec repères numérotés (positions en %) |
| Mur d'écrans | 2 à 6 slides dans des cadres d'écran, paysage ou portrait |
| Cartes secteurs | Cartes vers des pages ; image de partage et description SEO reprises |
| Chiffres clés | 2 à 4 chiffres avec source |
| Grille tarifaire | Offres, prix HT, liste, bouton, mise en avant |
| Options et modules | Lignes avec prix ou « Sur devis » |
| Tableau comparatif | Colonnes et lignes libres ; « oui » s'affiche en coche |
| FAQ | Questions/réponses avec balisage FAQPage |
| Témoignage | Citation ; affichée seulement si l'accord du client est coché |
| Logos clients | Logo (ou nom), lien ; seuls les clients avec accord s'affichent |
| Appel à l'action | Bandeau titre, texte, 1 ou 2 boutons |
| Formulaire | Démo ou devis, envoyé vers APPOLO Gestion ; structure réglable (voir plus bas) |
| Derniers guides | Derniers guides publiés, d'une catégorie ou de toutes ; rien n'est affiché sans guide en ligne |
| Équipe | Photo ou initiale, prénom, rôles |
| Coordonnées | Reprises des réglages |
| Vidéo | MP4 muet en boucle, image d'attente |
| Galerie | Images en grille ou en carrousel |

### Ajouter un bloc

1. Une classe dans `app/Blocks` qui étend `Block` : `name()`, `label()`, `icon()`, `fields()`, `sample()`.
2. Son gabarit `resources/views/blocks/{name-avec-tirets}.blade.php` (variables `$data` et `$page`). Un gabarit qui ne produit rien n'ouvre pas de section.
3. Une ligne dans `Catalogue::BLOCKS`. Le test « chaque bloc du catalogue s'affiche » vérifie l'exemple.

## Médiathèque

- Envoi multiple : JPEG, PNG, WebP, GIF, SVG, MP4 ; poids maximal dans les réglages (20 Mo par défaut).
- Les images sont converties en WebP (2400 px de large au plus) avec des variantes 480, 960 et 1600 px servies en `srcset`.
- Les SVG sont nettoyés (scripts, attributs d'événement, liens javascript, DOCTYPE refusés).
- Texte alternatif obligatoire pour une image, légende, crédit, dossier, point focal (position du sujet au recadrage).
- « Utilisé dans » liste les pages, menus et réglages qui l'emploient ; un média utilisé ne peut pas être supprimé.
- « Remplacer le fichier » garde la même adresse (utile pour une capture de l'appli mise à jour). Le nouveau fichier doit être du même type.
- Dans un bloc, le sélecteur de média permet aussi d'envoyer un fichier sans quitter la page.

## Menus

Six emplacements fixes : menu principal, bouton d'action de l'en-tête, trois colonnes de pied de page, barre légale. Éléments : page du site (l'adresse suit ; une page hors ligne n'apparaît pas), ancre, lien externe (nouvel onglet), bouton. Sous-menus sur un niveau, avec description courte et icône.

## Redirections et réglages

- Redirections 301 ou 302 éditables, avec compteur de visites. Celles créées par un changement d'adresse portent la note « Changement d'adresse de la page ».
- Réglages : coordonnées, réseaux sociaux, liens vers l'appli, image de partage par défaut, poids maximal des médias, balise de mesure d'audience (ajoutée en production seulement).

## Recopier l'interface dans un autre site

Fichiers à reprendre : `app/Blocks`, `app/Models/{Page,PageRevision,Menu,Media,MediaFolder,Redirect,Setting}.php`, `app/Support`, `app/Filament`, `app/Http/Controllers/PageController.php`, la migration `create_contenus_tables`, le champ `role` des comptes, `resources/views/{blocks,components,partials,layouts,page.blade.php}`, et les tests. Adapter ensuite les couleurs (`public/css/site.css`, panneau Filament), le logo, les réglages par défaut (`Setting::DEFAULTS`) et la liste des blocs utiles au site.

## Guides

Admin › Guides. Un guide se rédige comme une page (blocs), avec en plus :

- une **catégorie** (elle range le guide dans /guides et alimente le bloc « Derniers guides » des pages secteurs) ;
- un **chapô** : la réponse directe à la question du titre, en deux ou trois phrases ;
- une **FAQ** affichée en fin de guide et balisée pour Google ; un appel à la démo suit automatiquement, sauf si le guide contient déjà un bloc « Appel à l'action ».

Statuts : brouillon, publié, ou programmé à une date. Le bouton « Aperçu » montre un brouillon sans le publier. Avant une mise en ligne, `php artisan cms:audit-seo` doit finir sans erreur.


## Formulaires

Le bloc « Formulaire » envoie une demande de démo ou de devis vers APPOLO Gestion, avec un e-mail de secours si Gestion ne la prend pas. Les champs fixes sont le prénom, le nom, l'e-mail, le téléphone, la structure, la fonction, le message et le consentement. Tout le reste se règle dans le bloc :

- titre, texte, étapes affichées à côté du formulaire et message après l'envoi ;
- dans « Structure du formulaire » : l'intitulé du champ « Structure » et son exemple, le téléphone obligatoire ou non, l'intitulé du message ;
- jusqu'à 8 **champs complémentaires** : texte court, texte long, liste de choix, nombre, mois, date ou case à cocher, obligatoires ou non, avec une aide.

Les réponses aux champs complémentaires sont gardées avec la demande sous leur libellé (« Secteur : Commerce »), affichées dans Admin › Demandes et transmises à Gestion. La structure est relue dans la page publiée, jamais dans ce que le navigateur envoie : changer un libellé ne touche pas aux demandes déjà reçues.

## Identité du site

Admin › Réglages › Identité du site : nom du site (titre des pages, partage, e-mails, admin), accroche du pied de page, logo clair, logo négatif et icône d'onglet, choisis dans la médiathèque. Sans logo, le nom du site s'affiche à sa place. Les sections « Appli présentée » et « Guides » règlent le lien vers l'appli, les données structurées du logiciel, les catégories des guides, leur auteur par défaut et l'appel à l'action placé sous chaque guide.
