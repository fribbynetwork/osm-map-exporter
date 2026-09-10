<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix
/**
 * Configurazione globale di OSM Map Exporter.
 * Modifica qui limiti, percorsi e identificativo di rete.
 *
 * Per le impostazioni personali (chiavi API, User-Agent con il tuo contatto)
 * crea config.local.php partendo da config.local.example.php: viene unito a
 * questo file ed e' escluso da git, cosi' le chiavi non finiscono nel repository.
 */

return [
    // ---------------------------------------------------------------- limiti
    // Tetto ai megapixel realmente renderizzati (il 2x conta 4x i pixel).
    // 40 MP copre l'8K (33 MP). Alzalo solo se sai cosa stai facendo:
    // ogni MP in piu' significa piu' tile scaricate dai server OSM.
    'max_megapixels'      => 40.0,
    'max_dimension'       => 12000,  // px, per lato
    'min_dimension'       => 64,

    // ------------------------------------------------------------------ rete
    // La Tile Usage Policy di OSM richiede uno User-Agent identificativo.
    // Mettici un contatto reale se pubblichi l'app su internet.
    'user_agent'          => 'OsmMapExporter/1.0 (+https://github.com/fribbynetwork/osm-map-exporter)',
    'tile_timeout'        => 20,     // secondi per tile
    'tile_throttle_us'    => 60000,  // pausa fra due download effettivi (microsecondi)
    'tile_retries'        => 2,
    // Bundle di certificati CA per cURL. Lasciare null se php.ini ha gia'
    // curl.cainfo impostato; utile per rendere l'app portabile su un altro server.
    'ca_bundle'           => null,

    // ------------------------------------------------------- chiavi provider
    // Alcuni stili non sono piu' liberi. I basemap CARTO (Positron, Dark
    // Matter, Voyager) servono tile con la scritta "API KEY REQUIRED" finche'
    // non si registra una chiave gratuita su https://carto.com/ : lasciando
    // il campo vuoto quegli stili non compaiono nemmeno nell'interfaccia.
    // Sono gli unici con tile HiDPI native, quindi con una chiave la
    // "qualita 2x" costa un quarto delle richieste.
    'provider_keys' => [
        'carto' => '',
    ],

    // ----------------------------------------------------------------- cache
    'tile_cache_ttl'      => 2592000, // 30 giorni
    'output_retention'    => 604800,  // 7 giorni, poi i file generati vengono ripuliti
    'geocode_cache_ttl'   => 604800,

    // ------------------------------------------------------------- percorsi
    'paths' => [
        'cache'   => __DIR__ . '/cache',
        'tiles'   => __DIR__ . '/cache/tiles',
        'jobs'    => __DIR__ . '/cache/jobs',
        'geocode' => __DIR__ . '/cache/geocode',
        'output'  => __DIR__ . '/output',
        'assets'  => __DIR__ . '/public/assets',
    ],

    // ------------------------------------------------------------- geocoding
    'nominatim_url'       => 'https://nominatim.openstreetmap.org/search',
    'nominatim_min_delay' => 1.0, // secondi fra due richieste (policy Nominatim)

    // ------------------------------------------------------------- anteprima
    'preview_max_side'    => 1600, // lato massimo dell'anteprima restituita dopo il render

    // ----------------------------------------------------------------- font
    // Font usato per scrivere su immagine (attribution, titolo, scala) e per
    // la loro anteprima nel browser. Di default Noto Sans (SIL Open Font
    // License, vedi resources/fonts/OFL.txt); vale qualunque file .ttf.
    'font_path'           => __DIR__ . '/resources/fonts/NotoSans-Regular.ttf',
];
