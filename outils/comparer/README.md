# Comparaison de deux sites (migration vers APPOLO CMS)

Captures pleine page de chaque adresse, en ordinateur (1440 px) et en mobile (390 px), sur l'ancien site et sur le
nouveau, puis un rapport HTML trié du plus grand écart au plus petit (`rapport.html`, captures et images des écarts
dans `captures/`, données dans `resultats.json`). Rien n'est écrit sur les sites.

```bash
outils/comparer/lancer.sh --ancien https://www.irisplay.fr --nouveau http://localhost:8021 \
    --sortie /Users/bgibout/Claude/irisplay/migration-cms/comparaison
```

- Adresses : sitemap de l'ancien site ; celui du nouveau sert à signaler les pages présentes d'un seul côté.
  `--chemins fichier.txt` (une adresse par ligne, `#` pour un commentaire) à la place ; `--limite 3` pour un essai. Après une bascule (même nom des deux côtés) : `--ancien-ip 51.68.92.126 --nouveau-ip 51.210.129.130` avec `--chemins` (un navigateur par côté, chacun envoyé sur son serveur).
- `--formats ordinateur,mobile`, `--tolerance 2` (écart aligné admis, en % des pixels), `--seuil 32` (différence de
  couleur ignorée sur un canal).
- Deux mesures : l'**écart brut** (pixel contre pixel) et l'**écart aligné** (bandes de 64 px recalées sur l'ancien site
  à quelques centaines de pixels près, image légèrement adoucie) : un bloc un peu plus haut décale toute la suite de la
  page sans faire exploser l'écart aligné. C'est lui qui décide. Un code HTTP différent compte aussi comme un écart.
- Un site sur `localhost` tourne sur le poste : dans le conteneur, Chromium y envoie `localhost` (le site doit donc
  servir ses images à l'adresse donnée, pas à une autre).
- Code de sortie 1 s'il reste des pages au-dessus de la tolérance.

Le rapport contient les captures des sites : `--sortie` hors du dépôt, à côté des données du site migré.
L'image Docker (`appolo-comparer` : Chromium de Playwright 1.55, Pillow) se construit au premier lancement.
