#!/bin/sh
set -eu

echo "[plantillaerp] Waiting for database..."
attempt=0
until php -r '
$url = getenv("DATABASE_URL");
$parts = parse_url($url ?: "");
$database = isset($parts["path"]) ? ltrim($parts["path"], "/") : "";
$host = $parts["host"] ?? "database";
$port = $parts["port"] ?? 5432;
$user = $parts["user"] ?? "";
$pass = $parts["pass"] ?? "";
$dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", $host, $port, $database);
try {
    new PDO($dsn, $user, $pass, [PDO::ATTR_TIMEOUT => 2]);
    exit(0);
} catch (Throwable) {
    exit(1);
}
' >/dev/null 2>&1; do
  attempt=$((attempt + 1))
  if [ "$attempt" -ge 30 ]; then
    echo "[plantillaerp] Database did not become ready in time." >&2
    exit 1
  fi
  sleep 2
done

echo "[plantillaerp] Running migrations..."
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

echo "[plantillaerp] Bootstrapping admin..."
php bin/console app:bootstrap-admin --no-interaction

chown -R www-data:www-data /var/www/html/var

exec "$@"
