<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Genera l'immagine e trasmette l'avanzamento in NDJSON.
 *
 * Ogni riga della risposta e' un oggetto JSON:
 *   {"type":"progress", ...}  durante il lavoro
 *   {"type":"done", "result":{...}}  alla fine
 *   {"type":"error", "message":"..."} in caso di problema
 */

use OsmExporter\Exporter;
use OsmExporter\ExportRequest;
use OsmExporter\JobProgress;

$config = require __DIR__ . '/../bootstrap.php';

\set_time_limit(0);
\ignore_user_abort(true);

\header('Content-Type: application/x-ndjson; charset=utf-8');
\header('Cache-Control: no-store');
\header('X-Accel-Buffering: no');

while (\ob_get_level() > 0) {
    \ob_end_flush();
}
\ob_implicit_flush(true);

$emit = static function (array $payload): void {
    echo \json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
    \flush();
};

$raw   = \file_get_contents('php://input');
$input = \json_decode($raw ?: '[]', true);
if (!\is_array($input)) {
    $emit(['type' => 'error', 'message' => 'Richiesta non valida.']);
    exit;
}

try {
    $req = ExportRequest::fromArray($input, $config);

    if ($error = $req->validate()) {
        $emit(['type' => 'error', 'message' => $error]);
        exit;
    }

    $jobId = \preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($input['jobId'] ?? '')) ?: \bin2hex(\random_bytes(8));

    $progress = new JobProgress($config['paths']['jobs'], $jobId);
    $progress->setEmitter(static function (array $state) use ($emit): void {
        $emit(['type' => 'progress'] + $state);
    });

    $exporter = new Exporter($config);
    $exporter->cleanOutput();

    $result = $exporter->render($req, $progress);
    $progress->finish($result);

    $emit(['type' => 'done', 'result' => $result]);
} catch (\Throwable $e) {
    $emit([
        'type'    => 'error',
        'message' => $e->getMessage(),
        'where'   => \basename($e->getFile()) . ':' . $e->getLine(),
    ]);
}
