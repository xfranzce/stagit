#!/usr/bin/env bash
# Copy the CONTENT of the local database and the new photos to the live site (use after re-importing or editing content locally).
# WARNING: this REPLACES the live database with the local one, so edits made in the live admin since the last push are lost.
# Usage: bash scripts/push-data.sh --yes
set -euo pipefail
cd "$(dirname "$0")/.."
[ "${1:-}" = "--yes" ] || { echo "This replaces the LIVE database with your local one. Run again with --yes to continue."; exit 1; }
source .deploy.env
KEY="${STG_SSH_KEY:-$HOME/.ssh/hostinger_ed25519}"
SSH=(ssh -p "$STG_SSH_PORT" -i "$KEY" -o IdentitiesOnly=yes -o BatchMode=yes "$STG_SSH_USER@$STG_SSH_HOST")
PHP=/opt/alt/php84/usr/bin/php
LOCAL_DB="$(grep '^DB_DATABASE=' .env | cut -d= -f2-)"
MYSQLDUMP="${MYSQLDUMP:-/c/xampp/mysql/bin/mysqldump}"

echo "== photos (only the files the server does not have)"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
"${SSH[@]}" "cd $STG_REMOTE_APP/storage/app/public && find media -type f | sort" > "$TMP/remote.txt" || true
(cd storage/app/public && find media -type f | sort) > "$TMP/local.txt"
comm -13 "$TMP/remote.txt" "$TMP/local.txt" > "$TMP/new.txt"
if [ -s "$TMP/new.txt" ]; then
  tar cf - -C storage/app/public -T "$TMP/new.txt" | "${SSH[@]}" "mkdir -p $STG_REMOTE_APP/storage/app/public && tar xf - -C $STG_REMOTE_APP/storage/app/public"
fi
echo "   $(wc -l < "$TMP/new.txt") new files"

echo "== database"
"$MYSQLDUMP" -uroot --single-transaction --no-tablespaces "$LOCAL_DB" | gzip -9 | "${SSH[@]}" "set -e; cd $STG_REMOTE_APP; export MYSQL_PWD=\$(grep '^DB_PASSWORD=' .env | cut -d= -f2-); gunzip | mysql -h127.0.0.1 -u$STG_DB_USERNAME $STG_DB_DATABASE; mysql -h127.0.0.1 -u$STG_DB_USERNAME $STG_DB_DATABASE -e 'truncate sessions; truncate cache;'; $PHP artisan optimize >/dev/null; (pkill -f '[l]sphp' || true)"
echo "== live check"; curl -s -o /dev/null -w "%{http_code}\n" "$STG_URL"
