<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix

namespace OsmExporter;

/**
 * Catalogo dei tile server utilizzabili.
 *
 * Ogni voce viene usata due volte: lato client da Leaflet per l'anteprima e
 * lato server dalla libreria per il render. Usare la stessa definizione e'
 * cio' che garantisce che l'anteprima corrisponda all'immagine esportata.
 */
class Providers
{
    /** @var array<string, string> Chiavi API per gli stili che le richiedono. */
    private static array $keys = [];

    public static function configure(array $keys): void
    {
        self::$keys = \array_filter($keys, static fn($v) => \is_string($v) && $v !== '');
    }

    /**
     * @return array<string, array>
     */
    public static function all(): array
    {
        $list = [
            'osm' => [
                'label'       => 'OpenStreetMap Standard',
                'url'         => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                'subdomains'  => '',
                'attribution' => '© OpenStreetMap contributors',
                'attribution_html' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                'minZoom'     => 0,
                'maxZoom'     => 19,
                'retina'      => false,
                'tileSize'    => 256,
                'group'       => 'Mappa',
            ],
            'osm-de' => [
                'label'       => 'OpenStreetMap Germania',
                'url'         => 'https://tile.openstreetmap.de/{z}/{x}/{y}.png',
                'subdomains'  => '',
                'attribution' => '© OpenStreetMap contributors',
                'attribution_html' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                'minZoom'     => 0,
                'maxZoom'     => 18,
                'retina'      => false,
                'tileSize'    => 256,
                'group'       => 'Mappa',
            ],
            'humanitarian' => [
                'label'       => 'Humanitarian OSM',
                'url'         => 'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
                'subdomains'  => 'ab',
                'attribution' => '© OpenStreetMap contributors — Humanitarian OSM Team',
                'attribution_html' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, tiles by <a href="https://www.hotosm.org/">HOT</a>',
                'minZoom'     => 0,
                'maxZoom'     => 20,
                'retina'      => false,
                'tileSize'    => 256,
                'group'       => 'Mappa',
            ],
            'cyclosm' => [
                'label'       => 'CyclOSM (ciclabile)',
                'url'         => 'https://{s}.tile-cyclosm.openstreetmap.fr/cyclosm/{z}/{x}/{y}.png',
                'subdomains'  => 'abc',
                'attribution' => '© OpenStreetMap contributors — CyclOSM',
                'attribution_html' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, <a href="https://www.cyclosm.org/">CyclOSM</a>',
                'minZoom'     => 0,
                'maxZoom'     => 20,
                'retina'      => false,
                'tileSize'    => 256,
                'group'       => 'Tematica',
            ],
            'opentopomap' => [
                'label'       => 'OpenTopoMap (rilievo)',
                'url'         => 'https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png',
                'subdomains'  => 'abc',
                'attribution' => 'Map data © OpenStreetMap contributors, SRTM — style OpenTopoMap (CC-BY-SA)',
                'attribution_html' => 'Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, SRTM | style <a href="https://opentopomap.org">OpenTopoMap</a> (CC-BY-SA)',
                'minZoom'     => 0,
                'maxZoom'     => 17,
                'retina'      => false,
                'tileSize'    => 256,
                'group'       => 'Tematica',
            ],
            'esri-imagery' => [
                'label'       => 'Esri World Imagery (satellite)',
                'url'         => 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
                'subdomains'  => '',
                'attribution' => 'Source: Esri, Maxar, Earthstar Geographics, GIS User Community',
                'attribution_html' => 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community',
                'minZoom'     => 0,
                'maxZoom'     => 19,
                'retina'      => false,
                'tileSize'    => 256,
                'group'       => 'Satellite',
            ],
            'esri-topo' => [
                'label'       => 'Esri World Topo',
                'url'         => 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
                'subdomains'  => '',
                'attribution' => 'Source: Esri, HERE, Garmin, Intermap, USGS, OpenStreetMap contributors',
                'attribution_html' => 'Tiles &copy; Esri &mdash; Esri, HERE, Garmin, Intermap, USGS, OpenStreetMap contributors',
                'minZoom'     => 0,
                'maxZoom'     => 19,
                'retina'      => false,
                'tileSize'    => 256,
                'group'       => 'Satellite',
            ],

            // --- Overlay: pensati per essere sovrapposti a una mappa di base ---
            'esri-labels' => [
                'label'       => 'Etichette e confini (Esri)',
                'url'         => 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}',
                'subdomains'  => '',
                'attribution' => 'Labels © Esri',
                'attribution_html' => 'Labels &copy; Esri',
                'minZoom'     => 0,
                'maxZoom'     => 19,
                'retina'      => false,
                'tileSize'    => 256,
                'group'       => 'Overlay',
                'overlay'     => true,
            ],
            'osm-transport' => [
                'label'       => 'Trasporto pubblico (OPNVKarte)',
                'url'         => 'https://tileserver.memomaps.de/tilegen/{z}/{x}/{y}.png',
                'subdomains'  => '',
                'attribution' => 'Map memomaps.de CC-BY-SA, map data © OpenStreetMap contributors',
                'attribution_html' => 'Map <a href="https://memomaps.de/">memomaps.de</a> CC-BY-SA, map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                'minZoom'     => 0,
                'maxZoom'     => 18,
                'retina'      => false,
                'tileSize'    => 256,
                'group'       => 'Overlay',
                'overlay'     => true,
            ],
        ];

        return $list + self::cartoStyles();
    }

    /**
     * Stili CARTO: senza una chiave il CDN risponde comunque, ma con tile
     * marchiate "API KEY REQUIRED". Meglio non mostrarli affatto finche' la
     * chiave non e' configurata in config.php.
     *
     * Sono anche gli unici stili con tile HiDPI native: con la chiave, la
     * qualita 2x costa un quarto delle richieste rispetto al supersampling.
     */
    private static function cartoStyles(): array
    {
        if (empty(self::$keys['carto'])) {
            return [];
        }

        $key   = '?api_key=' . \rawurlencode(self::$keys['carto']);
        $attr  = '© OpenStreetMap contributors © CARTO';
        $attrH = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>';

        $make = static fn(string $label, string $path): array => [
            'label'            => $label,
            'url'              => 'https://{s}.basemaps.cartocdn.com/' . $path . '/{z}/{x}/{y}{r}.png' . $key,
            'subdomains'       => 'abcd',
            'attribution'      => $attr,
            'attribution_html' => $attrH,
            'minZoom'          => 0,
            'maxZoom'          => 20,
            'retina'           => true,
            'tileSize'         => 256,
            'group'            => 'Minimale',
        ];

        return [
            'carto-light'   => $make('Carto Positron (chiaro)', 'light_all'),
            'carto-dark'    => $make('Carto Dark Matter (scuro)', 'dark_all'),
            'carto-voyager' => $make('Carto Voyager', 'rastertiles/voyager'),
        ];
    }

    public static function get(string $id): ?array
    {
        $all = self::all();
        if (!isset($all[$id])) {
            return null;
        }
        return $all[$id] + ['id' => $id];
    }

    public static function exists(string $id): bool
    {
        return isset(self::all()[$id]);
    }

    public static function defaultId(): string
    {
        return 'osm';
    }
}
