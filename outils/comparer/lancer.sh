#!/usr/bin/env bash
# Compare deux sites page par page (voir README.md) :
#   outils/comparer/lancer.sh --ancien https://www.irisplay.fr --nouveau http://localhost:8021 --sortie ~/comparaisons/irisplay
# Un site local (localhost) est joint depuis le conteneur : Chromium envoie localhost vers le poste. Le rapport s'écrit dans --sortie,
# hors du dépôt : il contient les captures des sites.
set -euo pipefail
ici="$(cd "$(dirname "$0")" && pwd)"
docker build -q -t appolo-comparer "$ici" >/dev/null

args=() sortie=""
while [ $# -gt 0 ]; do
    case "$1" in
        --sortie) sortie="$2"; shift 2 ;;
        --chemins) cp "$2" "${TMPDIR:-/tmp}/comparer-chemins.txt"; args+=(--chemins /chemins.txt); chemins="${TMPDIR:-/tmp}/comparer-chemins.txt"; shift 2 ;;
        *) args+=("$1"); shift ;;
    esac
done
[ -n "$sortie" ] || { echo "--sortie manquant" >&2; exit 2; }
mkdir -p "$sortie"
volumes=(-v "$ici/comparer.py:/outil/comparer.py:ro" -v "$(cd "$sortie" && pwd):/sortie")
[ -n "${chemins:-}" ] && volumes+=(-v "$chemins:/chemins.txt:ro")
docker run --rm --init -e TZ=Europe/Paris --ipc=host --add-host=host.docker.internal:host-gateway "${volumes[@]}" appolo-comparer \
    python3 /outil/comparer.py --sortie /sortie "${args[@]}"
