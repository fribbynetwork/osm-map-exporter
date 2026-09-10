<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Prova di render da riga di comando, senza passare dal browser.
 *
 *   php bin/test-render.php                          preset di default
 *   php bin/test-render.php 44.351933 2.568113 17 600 400 png
 *
 * Le coordinate di default riproducono l'esempio della libreria
 * (src/samples/sample1.php), utile per confrontare il risultato.
 */

use OsmExporter\Exporter;
use OsmExporter\ExportRequest;

$config = require __DIR__ . '/../bootstrap.php';

$argv = $_SERVER['argv'];

$req = ExportRequest::fromArray([
    'lat'      => $argv[1] ?? 44.351933,
    'lng'      => $argv[2] ?? 2.568113,
    'zoom'     => $argv[3] ?? 17,
    'width'    => $argv[4] ?? 600,
    'height'   => $argv[5] ?? 400,
    'format'   => $argv[6] ?? 'png',
    'provider' => $argv[7] ?? 'osm',
    'place'    => 'test',
    'scaleBar' => true,
    'northArrow' => true,
    'centerMarker' => true,
], $config);

if ($error = $req->validate()) {
    \fwrite(STDERR, "Richiesta rifiutata: $error\n");
    exit(1);
}

\printf(
    "Render %dx%d @ zoom %d (interno %dx%d @ zoom %d, tile %d px)\n",
    $req->width, $req->height, $req->zoom,
    $req->renderWidth, $req->renderHeight, $req->renderZoom, $req->tileSize
);

$exporter = new Exporter($config);
$result = $exporter->render($req);

\printf(
    "OK  %s  %d byte  %s s  tile: %d (%d da cache, %d fallite)\n",
    $result['file'],
    $result['bytes'],
    $result['seconds'],
    $result['tiles']['tiles'],
    $result['tiles']['fromCache'],
    $result['tiles']['failed']
);
\printf("Percorso: %s\n", $config['paths']['output'] . '/' . $result['file']);
