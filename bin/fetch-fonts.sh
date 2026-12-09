#!/usr/bin/env bash
# Récupère Satoshi (400/500/700) depuis Fontshare dans resources/fonts/satoshi/.
#
# Pourquoi un script : la licence ITF Free Font License autorise l'auto-hébergement
# sur NOTRE site, mais interdit de redistribuer les fichiers via un dépôt public
# (§02). Les .woff2 Satoshi sont donc ignorés par git et téléchargés ici.
# Cormorant Garamond (licence SIL OFL) est, lui, versionné normalement.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DEST="$ROOT/resources/fonts/satoshi"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

curl -fsSL -o "$TMP/satoshi.zip" "https://api.fontshare.com/v2/fonts/download/satoshi"
unzip -q "$TMP/satoshi.zip" -d "$TMP/x"
mkdir -p "$DEST"
for weight in Regular Medium Bold; do
  cp "$(find "$TMP/x" -path '*WEB/fonts/*' -name "Satoshi-$weight.woff2" | head -n 1)" "$DEST/"
done
echo "Satoshi installé dans $DEST"
