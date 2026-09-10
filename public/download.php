<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Serve un file generato (immagine, anteprima o sidecar).
 * La cartella output/ sta fuori dalla docroot, quindi passa da qui.
 *
 *   download.php?f=nomefile          -> mostra inline (anteprima)
 *   download.php?f=nomefile&dl=1     -> forza il download
 */

$config = require __DIR__ . '/../bootstrap.php';
$i18n   = \OsmExporter\I18n::fromRequest();

$name = (string) ($_GET['f'] ?? '');

// Solo un nome di file semplice: niente separatori di percorso ne' "..".
if ($name === '' || \basename($name) !== $name || \str_contains($name, '..')) {
    \http_response_code(400);
    exit($i18n->t('error.bad_filename'));
}

$path = $config['paths']['output'] . '/' . $name;
if (!\is_file($path)) {
    \http_response_code(404);
    exit($i18n->t('error.file_not_found'));
}

$mime = match (\strtolower(\pathinfo($path, PATHINFO_EXTENSION))) {
    'png'  => 'image/png',
    'jpg', 'jpeg' => 'image/jpeg',
    'webp' => 'image/webp',
    'json' => 'application/json',
    default => 'text/plain',
};

\header('Content-Type: ' . $mime);
\header('Content-Length: ' . \filesize($path));
\header('Cache-Control: private, max-age=3600');

if (isset($_GET['dl'])) {
    \header('Content-Disposition: attachment; filename="' . $name . '"');
}

\readfile($path);
