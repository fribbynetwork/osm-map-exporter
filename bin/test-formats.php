<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Confronto rapido fra le due strategie di "qualita 2x" e i tre formati.
 * Uso: php bin/test-formats.php
 */

use OsmExporter\Exporter;
use OsmExporter\ExportRequest;

$config = require __DIR__ . '/../bootstrap.php';

$cases = [
    ['carto-light', true,  'webp', 'retina 2x + webp'],
    ['osm',         true,  'jpg',  'supersampling 2x + jpeg'],
    ['osm',         false, 'webp', 'normale + webp'],
    ['osm',         false, 'png',  'normale + png'],
];

foreach ($cases as [$provider, $hq, $format, $note]) {
    $req = ExportRequest::fromArray([
        'lat' => 45.4642, 'lng' => 9.1900, 'zoom' => 15,
        'width' => 800, 'height' => 500,
        'format' => $format, 'quality' => 85,
        'provider' => $provider, 'hiQuality' => $hq,
        'place' => 'milano', 'scaleBar' => true,
    ], $config);

    if ($error = $req->validate()) {
        echo "SKIP $note: $error\n";
        continue;
    }

    $r = (new Exporter($config))->render($req);

    \printf(
        "%-24s | render %dx%d z%d tile %dpx | retina %-2s super %-2s | %-46s %5d KB | %4ss | %3d tile (%d cache)\n",
        $note,
        $req->renderWidth, $req->renderHeight, $req->renderZoom, $req->tileSize,
        $req->useRetinaTiles ? 'si' : 'no',
        $req->supersample ? 'si' : 'no',
        $r['file'],
        \round($r['bytes'] / 1024),
        $r['seconds'],
        $r['tiles']['tiles'],
        $r['tiles']['fromCache']
    );
}
