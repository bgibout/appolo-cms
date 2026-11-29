#!/usr/bin/env bash
# Installation d'APPOLO CMS en une ligne, avec l'utilisateur du site CloudPanel, dans le dossier du site :
#
#   curl -fsSL https://raw.githubusercontent.com/bgibout/appolo-cms/main/installer/installer.sh \
#     | bash -s -- --url=https://www.exemple.fr --email=admin@exemple.fr --nom-site="Exemple"
#
# Télécharge installer.php de la dernière version publiée (GitHub Releases), puis le lance avec PHP 8.4.
# Toutes les options passent à installer.php (--version, --paquet, --dossier, --source, --prerequis).
set -euo pipefail
PHP="${PHP:-$(command -v php8.4 || command -v php)}"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
curl -fsSL "${CMS_INSTALLATEUR_URL:-https://github.com/bgibout/appolo-cms/releases/latest/download/installer.php}" -o "$TMP/installer.php"
"$PHP" "$TMP/installer.php" --dossier="$(pwd)" "$@"
