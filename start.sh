#!/usr/bin/env sh
# SPDX-License-Identifier: GPL-3.0-or-later
# Avvia OSM Map Exporter con il server integrato di PHP.
# Per usare un PHP diverso da quello nel PATH: PHP_BIN=/percorso/php ./start.sh

set -e
cd "$(dirname "$0")"

PHP_BIN="${PHP_BIN:-php}"
PORT="${PORT:-8080}"

if [ ! -f vendor/autoload.php ]; then
  echo 'Dipendenze mancanti: esegui prima "composer install".' >&2
  exit 1
fi

echo "Avvio di OSM Map Exporter su http://localhost:$PORT (CTRL+C per fermare)"
exec "$PHP_BIN" -S "localhost:$PORT" -t public
