<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Inizializzazione comune a tutti gli endpoint.
 * Restituisce l'array di configurazione.
 */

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
