#!/usr/bin/env bash
# Runs ON THE SERVER (piped over SSH by push-local-to-production.sh's --keep-users path, not
# executed locally). Dumps one named table (structure + data) from BASE_PATH's database to a
# remote temp file and prints that file's path -- same "write to a remote temp file, print its
# path" shape restore-db.sh's own caller already uses for the restore script itself, used here
# for table data instead so push-local-to-production.sh can hand the path straight to
# restore-table.sh afterwards without round-tripping production's user data (password hashes
# included) through the local machine twice.
set -euo pipefail

BASE_PATH="$1"   # project root -- contains .env.local
PHP_BIN="${2:-php}"
TABLE="$3"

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

OUT="$(mktemp)"
MYSQL_PWD="$DB_PASS" mysqldump --no-tablespaces --single-transaction \
    -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" "$TABLE" > "$OUT"
echo "$OUT"
