#!/usr/bin/env bash
# Runs ON THE SERVER (piped over SSH by push-local-to-production.sh's --keep-users path, not
# executed locally). Drops the named table from BASE_PATH's database as it currently stands --
# i.e. whatever the main restore-db.sh import (local's full dump) just put there -- and
# reimports it from a plain-SQL dump file already on the server (produced by backup-table.sh
# just before that import ran), then deletes that file. Mirrors restore-db.sh's own
# drop-then-import shape, just for one table instead of the whole database.
set -euo pipefail

BASE_PATH="$1"   # project root -- contains .env.local
PHP_BIN="${2:-php}"
TABLE="$3"
DUMP_FILE="$4"

# Checked before anything destructive happens below: an empty or missing DUMP_FILE here would
# otherwise still DROP TABLE successfully and only then fail to import it back (or "succeed" by
# importing nothing), leaving the table gone with no second chance -- caught exactly this way
# once already while testing this script by hand (2026-12-12).
if [[ ! -s "$DUMP_FILE" ]]; then
    echo "ERROR: dump file '$DUMP_FILE' is missing or empty -- refusing to touch \`$TABLE\`." >&2
    exit 1
fi

# Same DATABASE_URL parsing as backup-db.sh/restore-db.sh -- see backup-db.sh for why this is
# eval'd directly rather than written to a temp file and sourced.
eval "$("$PHP_BIN" -r '
$env = file_get_contents($argv[1]);
if (!preg_match("/^DATABASE_URL=\"?([^\"\n]+)\"?/m", $env, $m)) {
    fwrite(STDERR, "DATABASE_URL not found in " . $argv[1] . "\n");
    exit(1);
}
$url = parse_url($m[1]);
$vars = [
    "DB_HOST" => $url["host"] ?? "127.0.0.1",
    "DB_PORT" => (string) ($url["port"] ?? 3306),
    "DB_USER" => rawurldecode($url["user"] ?? ""),
    "DB_PASS" => rawurldecode($url["pass"] ?? ""),
    "DB_NAME" => rawurldecode(ltrim($url["path"] ?? "", "/")),
];
foreach ($vars as $k => $v) {
    printf("%s=%s\n", $k, escapeshellarg($v));
}
' "$BASE_PATH/.env.local")"

MYSQL_PWD="$DB_PASS" mysql -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" -e \
    "SET FOREIGN_KEY_CHECKS = 0; DROP TABLE IF EXISTS \`$TABLE\`; SET FOREIGN_KEY_CHECKS = 1;"
MYSQL_PWD="$DB_PASS" mysql -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" < "$DUMP_FILE"
rm -f "$DUMP_FILE"
