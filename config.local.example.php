<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Impostazioni locali, escluse da git.
 *
 * Copia questo file in config.local.php e tieni solo le voci che vuoi
 * cambiare: vengono unite a config.php, che resta la fonte dei valori
 * predefiniti.
 */

return [
    // Se pubblichi l'app su internet, la Tile Usage Policy di OpenStreetMap
    // chiede uno User-Agent con un contatto raggiungibile.
    // 'user_agent' => 'OsmMapExporter/1.0 (+https://tuosito.example; tu@example.com)',

    // Chiave gratuita da https://carto.com/ per abilitare gli stili CARTO
    // (Positron, Dark Matter, Voyager) e le loro tile HiDPI native.
    'provider_keys' => [
        'carto' => '',
    ],

    // Bundle CA per cURL, se php.ini non ha curl.cainfo impostato.
    // 'ca_bundle' => '/percorso/cacert.pem',

    // Un font diverso per il testo sulle immagini, ad esempio con licenza OFL.
    // 'font_path' => __DIR__ . '/fonts/NotoSans-Regular.ttf',

    // Limite ai megapixel renderizzati (il 2x conta quattro volte).
    // 'max_megapixels' => 40.0,
];
