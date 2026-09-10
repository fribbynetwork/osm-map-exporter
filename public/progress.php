<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Stato di un render in corso.
 *
 * Il canale principale e' lo streaming NDJSON di render.php; questo endpoint
 * serve quando l'app gira dietro un server multi-processo (Apache, nginx+fpm)
 * e si preferisce il polling.
 */

use OsmExporter\JobProgress;

$config = require __DIR__ . '/../bootstrap.php';
$i18n   = \OsmExporter\I18n::fromRequest();

\header('Content-Type: application/json; charset=utf-8');
\header('Cache-Control: no-store');

$id = (string) ($_GET['job'] ?? '');
if ($id === '') {
    \http_response_code(400);
    echo \json_encode(['error' => $i18n->t('error.job_missing')]);
    exit;
}

$state = JobProgress::read($config['paths']['jobs'], $id);

if ($state === null) {
    \http_response_code(404);
    echo \json_encode(['error' => $i18n->t('error.job_unknown')]);
    exit;
}

echo \json_encode($state, JSON_UNESCAPED_UNICODE);
