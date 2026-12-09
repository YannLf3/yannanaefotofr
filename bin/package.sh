#!/usr/bin/env bash
# Fabrique un zip prêt à envoyer sur Hostinger (hébergement sans Node ni SSH).
#
#   npm run package   →   deploy/photo-AAAAMMJJ-HHMM.zip
#
# Contenu : le code tel qu'il est COMMITÉ (git archive, donc jamais de .env ni de
# fichier local oublié), les assets compilés par Vite, et vendor/ sans les outils
# de développement. Les sources front (resources/js, css…), docs et tests sont exclus.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

if [[ -n "$(git status --porcelain)" ]]; then
  echo "⚠️  Des modifications ne sont pas commitées : elles ne seront PAS dans le paquet."
fi

[[ -f resources/fonts/satoshi/Satoshi-Regular.woff2 ]] || bash bin/fetch-fonts.sh
npm run build --silent

STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

git archive HEAD | tar -x -C "$STAGE"

# Ce qui ne sert qu'au développement
rm -rf "$STAGE"/{docs,tests,.claude,resources/js,resources/css,resources/fonts,resources/3d} \
       "$STAGE"/{package.json,package-lock.json,vite.config.js,phpunit.xml,.editorconfig,.gitignore}
rm -f "$STAGE"/bin/package.sh "$STAGE"/bin/fetch-fonts.sh

cp -R public/build "$STAGE/public/"
(cd "$STAGE" && composer install --no-dev --optimize-autoloader --no-interaction --quiet)

mkdir -p "$STAGE"/storage/{logs,sessions,tmp,masters}

mkdir -p deploy
OUT="$ROOT/deploy/photo-$(date +%Y%m%d-%H%M).zip"
(cd "$STAGE" && zip -rqX "$OUT" .)
echo "Paquet prêt : $OUT"
