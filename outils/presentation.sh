#!/bin/bash
# Prépare le site en local pour une présentation : rapide, sans barre de développement, avec les exemples.
# Pour revenir au développement : outils/presentation.sh --dev
set -euo pipefail
cd "$(dirname "$0")/.."
touch .env.local
grep -vE '^APP_(ENV|DEBUG)=' .env.local > .env.local.tmp || true
mv .env.local.tmp .env.local
if [ "${1:-}" = "--dev" ]; then
    rm -rf public/assets
    echo "Site en mode développement."
    exit 0
fi
printf 'APP_ENV=presentation\nAPP_DEBUG=0\n' >> .env.local
grep -q '^APP_SECRET=' .env.local || echo "APP_SECRET=$(php -r 'echo bin2hex(random_bytes(32));')" >> .env.local
rm -rf public/assets
export APP_ENV=presentation APP_DEBUG=0
c="php -d memory_limit=512M bin/console --no-interaction --quiet"
composer dump-autoload --optimize --quiet
$c cache:clear
$c doctrine:migrations:migrate --allow-no-migration
$c importmap:install
$c typescript:build
$c asset-map:compile
$c app:contenu:initialiser
$c app:demo charger
echo "Prêt : http://thp.test"
