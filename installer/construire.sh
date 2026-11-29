#!/usr/bin/env bash
# Construit l'archive signée d'une version d'APPOLO CMS : appli de départ + paquet appolo/cms + vendor sans les outils
# de développement + ressources publiques. Seuls les fichiers suivis par git entrent (jamais une base, un .env, des
# médias ou un paquet de site).
#
#   installer/construire.sh 1.0.0 [dossier de sortie]
#
# La clé privée vient de la variable CMS_CLE_SIGNATURE (secret GitHub) ou du fichier CMS_CLE_SIGNATURE_FICHIER.
# Produit appolo-cms-1.0.0.tar.gz et sa fiche appolo-cms-1.0.0.json (version, empreinte, signature, PHP demandé).
set -euo pipefail

VERSION="${1:?Version attendue, par exemple 1.0.0}"
VERSION="${VERSION#v}"
[[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "Version invalide : $VERSION" >&2; exit 1; }
DEPOT="$(cd "$(dirname "$0")/.." && pwd)"
SORTIE="$(mkdir -p "${2:-$DEPOT/dist}" && cd "${2:-$DEPOT/dist}" && pwd)"
CLE="${CMS_CLE_SIGNATURE:-}"
if [[ -z "$CLE" && -n "${CMS_CLE_SIGNATURE_FICHIER:-}" ]]; then CLE="$(cat "$CMS_CLE_SIGNATURE_FICHIER")"; fi
[[ -n "$CLE" ]] || { echo "Clé de signature absente (CMS_CLE_SIGNATURE ou CMS_CLE_SIGNATURE_FICHIER)." >&2; exit 1; }

TRAVAIL="$(mktemp -d)"
trap 'rm -rf "$TRAVAIL"' EXIT

if [[ "${CMS_COPIE_DE_TRAVAIL:-}" == "1" ]]; then
    # Essais locaux : la copie de travail, mais toujours sans ce que git ignore (.env, bases, médias, paquets).
    echo "→ Copie de travail (fichiers suivis ou nouveaux, hors .gitignore)"
    (cd "$DEPOT" && git ls-files -co --exclude-standard starter packages | tar -cf - -T -) | tar -x -C "$TRAVAIL"
else
    echo "→ Fichiers suivis par git ($(git -C "$DEPOT" rev-parse --short HEAD))"
    git -C "$DEPOT" archive HEAD starter packages | tar -x -C "$TRAVAIL"
fi

echo "→ Dépendances de production"
cd "$TRAVAIL/starter"
mkdir -p storage/framework/{cache/data,sessions,views} storage/logs storage/app/public bootstrap/cache
# Le dépôt « path » du paquet est un lien en développement : dans l'archive, le paquet est copié.
php -r '$f = "composer.json"; $j = json_decode(file_get_contents($f), true); foreach ($j["repositories"] as &$r) { if (($r["type"] ?? "") === "path") { $r["options"]["symlink"] = false; } } file_put_contents($f, json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
    $f = "composer.lock"; $j = json_decode(file_get_contents($f), true); foreach ($j["packages"] as &$p) { if (isset($p["transport-options"]["symlink"])) { $p["transport-options"]["symlink"] = false; } } file_put_contents($f, json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");'
COMPOSER_MIRROR_PATH_REPOS=1 composer install --no-dev --optimize-autoloader --classmap-authoritative --no-interaction --no-progress --quiet
[[ -d vendor/appolo/cms && ! -L vendor/appolo/cms ]] || { echo "Le paquet appolo/cms doit être copié dans vendor, pas lié." >&2; exit 1; }

# Script de Livewire en fichier statique : sous Nginx (CloudPanel), les .js ne passent jamais par Laravel.
php artisan livewire:publish --assets --no-interaction >/dev/null
[[ -f public/vendor/livewire/livewire.min.js ]] || { echo "Script de Livewire absent de public/vendor/livewire." >&2; exit 1; }

# Dossiers attendus par Laravel même vides (git ne garde pas les dossiers vides).
mkdir -p resources/views database/migrations
echo "$VERSION" > VERSION
# Propre à chaque installation (shared/) ou inutile en production.
rm -rf storage tests phpunit.xml .env .env.backup database/database.sqlite public/storage public/hot node_modules
rm -f bootstrap/cache/config.php bootstrap/cache/routes-*.php bootstrap/cache/events.php

ARCHIVE="$SORTIE/appolo-cms-$VERSION.tar.gz"
echo "→ Archive"
tar --owner=0 --group=0 -czf "$ARCHIVE" .
SHA="$(sha256sum "$ARCHIVE" 2>/dev/null | cut -d' ' -f1 || shasum -a 256 "$ARCHIVE" | cut -d' ' -f1)"

echo "→ Signature"
CMS_CLE="$CLE" CMS_VERSION="$VERSION" CMS_SHA="$SHA" CMS_PHP="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')" \
CMS_COMMIT="$(git -C "$DEPOT" rev-parse HEAD)" php -r '
    $cle = base64_decode(trim(getenv("CMS_CLE")), true);
    if ($cle === false || strlen($cle) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) { fwrite(STDERR, "Clé de signature illisible.\n"); exit(1); }
    $message = "appolo-cms\n".getenv("CMS_VERSION")."\n".getenv("CMS_SHA");
    $fiche = ["version" => getenv("CMS_VERSION"), "sha256" => getenv("CMS_SHA"), "signature" => base64_encode(sodium_crypto_sign_detached($message, $cle)),
        "php" => getenv("CMS_PHP"), "cree_le" => gmdate("c"), "commit" => getenv("CMS_COMMIT")];
    file_put_contents($argv[1], json_encode($fiche, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
' "$SORTIE/appolo-cms-$VERSION.json"

echo "Version $VERSION : $ARCHIVE ($(du -h "$ARCHIVE" | cut -f1)), sha256 $SHA"
