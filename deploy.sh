#!/usr/bin/env bash
# Deploy to Cloudways: rebuild Vite assets, ship changed files + public/build.
# Tracks last deployed commit in .deploy-ref (gitignored local state).
set -euo pipefail
cd "$(dirname "$0")"

SSH=cloudways-aqarismart-current
APP=applications/kpwjbszqqx/public_html
REF=.deploy-ref
BASE=$(cat "$REF" 2>/dev/null || git rev-parse HEAD~1)

export PATH="/c/laragon/bin/php/php-8.4.16-nts-Win32-vs17-x64:$PATH"

echo "==> Building assets (npm run build)"
npm run build

FILES=$(git diff --name-only "$BASE"..HEAD)
if [ -z "$FILES" ]; then
  echo "==> No file changes since $BASE — shipping build only"
fi

echo "==> Packing changed files + public/build"
# shellcheck disable=SC2086
tar -czf /tmp/deploy.tgz $FILES public/build

echo "==> Uploading to $SSH"
scp /tmp/deploy.tgz "$SSH:tmp_deploy/deploy.tgz"

echo "==> Extracting + migrating + clearing caches"
ssh "$SSH" "cd $APP && tar -xzf ~/tmp_deploy/deploy.tgz && php artisan migrate --force && php artisan view:clear && php artisan config:clear && php artisan route:clear && php artisan cache:clear"

git rev-parse HEAD > "$REF"
echo "==> Deployed $(git rev-parse --short HEAD) (base was $BASE)"
