#!/usr/bin/env bash
# Restore an encrypted backup made by backup.sh.   Usage: restore.sh /var/backups/rich/rich-YYYYMMDD-HHMMSS.tar.gpg
# WARNING: replaces the current database contents and uploads. Test on a spare server first.
set -euo pipefail
umask 077
FILE="${1:?Usage: restore.sh <backup.tar.gpg>}"
APP_ROOT="${APP_ROOT:-/var/www/rich-cafe}"
PASS_FILE="${PASS_FILE:-/etc/rich-backup.pass}"
ENV_FILE="$APP_ROOT/shared/.env"
# "|| true": a variable that is not in .env (e.g. DB_HOST) must give an empty value, not stop the script (set -e + pipefail).
getenv() { grep -E "^$1=" "$ENV_FILE" | tail -n1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//' || true; }

[ -f "$FILE.sha256" ] && ( cd "$(dirname "$FILE")" && sha256sum -c "$(basename "$FILE").sha256" )
read -r -p "This overwrites the live database and uploads. Type RESTORE to continue: " ok
[ "$ok" = "RESTORE" ] || { echo "Cancelled."; exit 1; }

WORK="$(mktemp -d)"; trap 'rm -rf "$WORK"' EXIT
gpg --batch --pinentry-mode loopback --passphrase-file "$PASS_FILE" -d "$FILE" | tar -C "$WORK" -xf -
DB_HOST="$(getenv DB_HOST)"; DB_PORT="$(getenv DB_PORT)"
[ -s "$WORK/database.dump" ] || { echo "Backup has no database.dump - aborting before anything is changed." >&2; exit 1; }
tar -tzf "$WORK/storage.tar.gz" >/dev/null || { echo "storage.tar.gz in the backup is corrupt - aborting before anything is changed." >&2; exit 1; }
PGPASSWORD="$(getenv DB_PASSWORD)" pg_restore --single-transaction --exit-on-error --clean --if-exists --no-owner \
  -h "${DB_HOST:-127.0.0.1}" -p "${DB_PORT:-5432}" -U "$(getenv DB_USERNAME)" -d "$(getenv DB_DATABASE)" "$WORK/database.dump"
tar -C "$APP_ROOT/shared" -xzf "$WORK/storage.tar.gz"
ENV_RESTORE="$(mktemp "$APP_ROOT/shared/.env.restore.XXXXXXXX")"
install -m 600 "$WORK/env.backup" "$ENV_RESTORE"
echo "Restored. Review $ENV_RESTORE privately before restoring configuration. Remove the copy after use."
