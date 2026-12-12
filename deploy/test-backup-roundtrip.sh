#!/usr/bin/env bash
# Local PostgreSQL ONLY. Creates a random isolated cluster, no production connection or credentials.
set -euo pipefail
umask 077
here=$(cd "$(dirname "$0")" && pwd)
bin=${PG_BIN:-$(pg_config --bindir)}
[ "$(id -u)" -ne 0 ] || { echo 'Run as a non-root user.' >&2; exit 1; }
work=$(mktemp -d)
export GNUPGHOME="$work/gpg"
mkdir "$GNUPGHOME" "$work/socket"
cleanup() { "$bin/pg_ctl" -D "$work/db" -m immediate stop >/dev/null 2>&1 || true; rm -rf "$work"; }
trap cleanup EXIT
init_opts=()
[ -z "${PG_SHARE:-}" ] || init_opts=(-L "$PG_SHARE")
"$bin/initdb" "${init_opts[@]}" -D "$work/db" -A trust -E UTF8 --no-locale >"$work/init.log"
"$bin/pg_ctl" -D "$work/db" -l "$work/pg.log" -o "-h '' -k '$work/socket'" -w start
psql=(psql -X -v ON_ERROR_STOP=1 -h "$work/socket")
"${psql[@]}" -d postgres -c 'CREATE DATABASE fixture'
"${psql[@]}" -d fixture -c "CREATE TABLE orders(id BIGINT PRIMARY KEY, note TEXT NOT NULL); INSERT INTO orders VALUES (1,'backup-test');"
mkdir -p "$work/app/shared/storage/app/private/receipts"
printf 'sample-receipt' >"$work/app/shared/storage/app/private/receipts/test.txt"
printf 'DB_HOST=%s\nDB_DATABASE=fixture\nDB_USERNAME=%s\n' "$work/socket" "$(id -un)" >"$work/app/shared/.env"
export PASS_FILE="$work/pass" BACKUP_DIR="$work/backups" APP_ROOT="$work/app" OFFSITE_TARGET='' RCLONE_REMOTE=''
openssl rand -base64 48 >"$PASS_FILE"
bash "$here/backup.sh"
shopt -s nullglob
files=("$BACKUP_DIR"/*.tar.gpg)
[ "${#files[@]}" -eq 1 ]
archive=${files[0]}
( cd "$BACKUP_DIR"; sha256sum -c "$(basename "$archive").sha256" )
mkdir "$work/restore"
gpg --batch --pinentry-mode loopback --passphrase-file "$PASS_FILE" -d "$archive" | tar -C "$work/restore" -xf -
"${psql[@]}" -d postgres -c 'CREATE DATABASE recovered'
pg_restore --exit-on-error --no-owner -h "$work/socket" -d recovered "$work/restore/database.dump"
[ "$("${psql[@]}" -d recovered -Atc 'SELECT note FROM orders WHERE id=1')" = backup-test ]
[ "$(tar -xOzf "$work/restore/storage.tar.gz" storage/app/private/receipts/test.txt)" = sample-receipt ]
cmp "$work/app/shared/.env" "$work/restore/env.backup"
echo 'PASS: encrypted backup restored; database row, private receipt and configuration matched.'
