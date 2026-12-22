<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix

namespace OsmExporter;

use DantSu\OpenStreetMapStaticAPI\LatLng;
use DantSu\PHPImageEditor\Image;

/**
 * Costruisce la mappa, la codifica nel formato richiesto e produce
 * l'anteprima e i file accessori.
 */
class Exporter
{
    /** Raggio equatoriale usato da EPSG:3857. */
    private const MERCATOR_R = 6378137.0;

    private array $config;
    private string $fontPath;

    public function __construct(array $config)
    {
        $this->config   = $config;
        $this->fontPath = $config['font_path'];
    }

    public function render(ExportRequest $req, ?JobProgress $progress = null): array
    {
        $started = \microtime(true);
        $i18n    = new I18n($req->lang);

        $baseLayer = new CachedTileLayer($req->provider, $this->config, $req->useRetinaTiles, $progress);

        $map = new ExportMap(
            new LatLng($req->lat, $req->lng),
            $req->renderZoom,
            $req->renderWidth,
            $req->renderHeight,
            $baseLayer,
            $req->tileSize
        );
        $map->setFontPath($this->fontPath);
        $map->setEffects($req->blur, $req->dark);

        $overlayLayer = null;
        if ($req->overlay !== null) {
            $overlayLayer = new CachedTileLayer($req->overlay, $this->config, $req->useRetinaTiles, $progress);
            $overlayLayer->setOpacity($req->overlayOpacity);
            $map->addLayer($overlayLayer);
        }

        $map->setAnnotations([
            'scaleBar'         => $req->scaleBar,
            'northArrow'       => $req->northArrow,
            'title'            => $req->title,
            'subtitle'         => $req->subtitle,
            'markers'          => $req->markers,
            'attributionScale' => $req->attributionScale,
            'decimalSeparator' => $i18n->t('number.decimal'),
        ]);

        // Il conteggio esatto delle tile si ricava dalla griglia calcolata da
        // MapData, non da una stima: la barra di avanzamento e' quindi precisa.
        $mapData = $map->getMapData();
        $cols = $mapData->getTileBottomRight()->getX() - $mapData->getTileTopLeft()->getX() + 1;
        $rows = $mapData->getTileBottomRight()->getY() - $mapData->getTileTopLeft()->getY() + 1;
        $tileCount = (int) ($cols * $rows * ($overlayLayer !== null ? 2 : 1));

        $progress?->setTotal($tileCount);
        $progress?->setStep($i18n->t('step.tiles'));

        $image = $map->getImage();

        if ($req->renderWidth !== $req->width || $req->renderHeight !== $req->height) {
            $progress?->setStep($i18n->t('step.resize'));
            $image->resize($req->width, $req->height);
        }

        $progress?->setStep($i18n->t('step.encode', ['format' => \strtoupper($req->format)]));

        $name = \sprintf(
            'osm_%s_z%d_%dx%d_%s',
            $req->slug(),
            $req->zoom,
            $req->width,
            $req->height,
            \date('Ymd-His')
        );
        $file = $name . '.' . $req->extension();
        $path = $this->config['paths']['output'] . '/' . $file;

        $this->encode($image, $req, $path);

        $progress?->setStep($i18n->t('step.preview'));
        $previewFile = $name . '_preview.jpg';
        $preview = (clone $image)->downscaleProportion(
            $this->config['preview_max_side'],
            $this->config['preview_max_side']
        );
        $this->flatten($preview)->saveJPG($this->config['paths']['output'] . '/' . $previewFile, 82);

        $meta = $this->buildMetadata($req, $map);

        if ($req->worldFile) {
            $this->writeWorldFile($req, $name);
            \file_put_contents(
                $this->config['paths']['output'] . '/' . $name . '.json',
                \json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            );
        }

        $stats = $baseLayer->stats();
        if ($overlayLayer !== null) {
            $o = $overlayLayer->stats();
            $stats['tiles']     += $o['tiles'];
            $stats['fromCache'] += $o['fromCache'];
            $stats['failed']    += $o['failed'];
        }

        $image->destroy();
        $preview->destroy();

        return [
            'file'        => $file,
            'preview'     => $previewFile,
            'basename'    => $name,
            'width'       => $req->width,
            'height'      => $req->height,
            'bytes'       => \is_file($path) ? \filesize($path) : 0,
            'format'      => $req->format,
            'seconds'     => \round(\microtime(true) - $started, 1),
            'tiles'       => $stats,
            'meta'        => $meta,
            'sidecars'    => $req->worldFile,
        ];
    }

    // ------------------------------------------------------------- encoding

    private function encode(Image $image, ExportRequest $req, string $path): void
    {
        switch ($req->format) {
            case 'jpg':
                // Il JPEG non ha canale alpha: senza questo passaggio le zone
                // trasparenti (tile non scaricate) diventerebbero nere.
                $this->flatten($image)->saveJPG($path, $req->quality);
                break;

            case 'webp':
                // php-image-editor non espone il WebP: si passa direttamente
                // dalla risorsa GD, che invece lo supporta.
                $gd = $image->getImage();
                \imagealphablending($gd, false);
                \imagesavealpha($gd, true);
                \imagewebp($gd, $path, $req->quality);
                break;

            default:
                $image->savePNG($path);
        }
    }

    /** Compone l'immagine su fondo bianco, eliminando la trasparenza. */
    private function flatten(Image $image): Image
    {
        $flat = Image::newCanvas($image->getWidth(), $image->getHeight());
        $flat->drawRectangle(0, 0, $image->getWidth(), $image->getHeight(), 'FFFFFF');
        $flat->pasteOn($image, 0, 0);
        return $flat;
    }

    // ------------------------------------------------------------- metadati

    private function buildMetadata(ExportRequest $req, ExportMap $map): array
    {
        $d = $map->getMapData();

        return [
            'center'      => ['lat' => $req->lat, 'lng' => $req->lng],
            'zoom'        => $req->zoom,
            'size'        => ['width' => $req->width, 'height' => $req->height],
            'bbox'        => [
                'north' => $d->getLatLngTopLeft()->getLat(),
                'south' => $d->getLatLngBottomRight()->getLat(),
                'west'  => $d->getLatLngTopLeft()->getLng(),
                'east'  => $d->getLatLngBottomRight()->getLng(),
            ],
            'metersPerPixel' => \round($map->metersPerPixel() * ($req->renderWidth / $req->width), 4),
            'provider'    => ['id' => $req->providerId, 'label' => $req->provider['label']],
            'overlay'     => $req->overlayId,
            'attribution' => $req->provider['attribution'] . ($req->overlay ? ' - ' . $req->overlay['attribution'] : ''),
            'crs'         => 'EPSG:3857 (Web Mercator)',
            'generatedAt' => \date('c'),
            'hiQuality'   => $req->hiQuality,
            'blur'        => $req->blur,
            'dark'        => $req->dark,
        ];
    }

    /**
     * World file per QGIS/ArcGIS: georeferenzia il PNG/JPG in EPSG:3857.
     * L'estensione segue la convenzione prima+ultima lettera + w.
     */
    private function writeWorldFile(ExportRequest $req, string $name): void
    {
        $ext = match ($req->format) {
            'jpg'  => 'jgw',
            'webp' => 'wpw',
            default => 'pgw',
        };

        // In EPSG:3857 la dimensione del pixel non dipende dalla latitudine.
        $pixelSize = (2 * M_PI * self::MERCATOR_R) / (256 * \pow(2, $req->zoom));

        $centerX = self::MERCATOR_R * \deg2rad($req->lng);
        $centerY = self::MERCATOR_R * \log(\tan(M_PI / 4 + \deg2rad($req->lat) / 2));

        // Coordinate del centro del pixel in alto a sinistra.
        $originX = $centerX - ($req->width / 2 - 0.5) * $pixelSize;
        $originY = $centerY + ($req->height / 2 - 0.5) * $pixelSize;

        $lines = [
            \sprintf('%.10f', $pixelSize),   // A: dimensione pixel X
            '0.0000000000',                  // D: rotazione
            '0.0000000000',                  // B: rotazione
            \sprintf('%.10f', -$pixelSize),  // E: dimensione pixel Y (negativa)
            \sprintf('%.6f', $originX),      // C
            \sprintf('%.6f', $originY),      // F
        ];

        \file_put_contents(
            $this->config['paths']['output'] . '/' . $name . '.' . $ext,
            \implode("\n", $lines) . "\n"
        );
    }

    // ------------------------------------------------------------- manutenzione

    /** Rimuove i file generati piu' vecchi della retention configurata. */
    public function cleanOutput(): void
    {
        $dir = $this->config['paths']['output'];
        $limit = \time() - (int) $this->config['output_retention'];

        foreach (\glob($dir . '/*') ?: [] as $file) {
            if (\is_file($file) && \basename($file) !== '.gitkeep' && \filemtime($file) < $limit) {
                @\unlink($file);
            }
        }
    }
}
