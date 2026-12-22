<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Inizializzazione comune a tutti gli endpoint.
 * Restituisce l'array di configurazione.
 */

// Su un hosting gli errori di PHP di solito sono nascosti: meglio dire cosa manca.
$missing = \array_filter(['gd', 'curl', 'mbstring'], static fn($ext) => !\extension_loaded($ext));
if ($missing || !\is_file(__DIR__ . '/vendor/autoload.php')) {
    if (PHP_SAPI !== 'cli') {
        \http_response_code(500);
        \header('Content-Type: text/plain; charset=utf-8');
    }
    echo "OSM Map Exporter\n\n", $missing
        ? 'Missing PHP extensions / Estensioni PHP mancanti: ' . \implode(', ', $missing) . "\n"
        : "The vendor folder is missing: run \"composer install\" or use the ready-made ZIP.\n"
            . "Manca la cartella vendor: esegui \"composer install\" oppure usa lo ZIP pronto.\n"
            . "https://github.com/fribbynetwork/osm-map-exporter/releases\n";
    exit(1);
}

require_once __DIR__ . '/vendor/autoload.php';

$config = require __DIR__ . '/config.php';

// Override locali non versionati (chiavi API, contatti, limiti diversi).
if (\is_file(__DIR__ . '/config.local.php')) {
    $config = \array_replace_recursive($config, require __DIR__ . '/config.local.php');
}

foreach ($config['paths'] as $dir) {
    if (!\is_dir($dir)) {
        @\mkdir($dir, 0775, true);
    }
}

\OsmExporter\Providers::configure($config['provider_keys'] ?? []);

\mb_internal_encoding('UTF-8');

return $config;
