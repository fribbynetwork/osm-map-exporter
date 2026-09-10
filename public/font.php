<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Serve al browser lo stesso font che il render usa per scrivere
 * sull'immagine, cosi' l'anteprima delle annotazioni ha gli stessi ingombri.
 *
 * Il font non sta in public/: di default arriva dal pacchetto Composer della
 * libreria, e comunque il percorso e' configurabile (font_path).
 */

$config = require __DIR__ . '/../bootstrap.php';

$path = (string) ($config['font_path'] ?? '');

if ($path === '' || !\is_file($path)) {
    \http_response_code(404);
    exit;
}

\header('Content-Type: font/ttf');
\header('Content-Length: ' . \filesize($path));
\header('Cache-Control: public, max-age=86400');

\readfile($path);
