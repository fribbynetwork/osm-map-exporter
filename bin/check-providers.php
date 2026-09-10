<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Verifica che ogni tile server configurato risponda davvero.
 * Uso: php bin/check-providers.php
 */

use OsmExporter\CachedTileLayer;
use OsmExporter\Providers;

$config = require __DIR__ . '/../bootstrap.php';

// Una tile su Roma a zoom 12.
$z = 12;
$x = 2195;
$y = 1583;

foreach (Providers::all() as $id => $p) {
    $layer = new CachedTileLayer(Providers::get($id), $config, false, null);
    $url = $layer->getTileUrl($x, $y, $z);

    $ch = \curl_init($url);
    \curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_USERAGENT      => $config['user_agent'],
    ]);
    $data = \curl_exec($ch);
    $code = \curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $type = \curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    \curl_close($ch);

    \printf(
        "%-16s HTTP %-3d %-12s %7s byte  %s\n",
        $id,
        $code,
        \explode(';', (string) $type)[0],
        $data === false ? '-' : \number_format(\strlen($data)),
        $url
    );
}
