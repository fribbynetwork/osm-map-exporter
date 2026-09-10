<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix

namespace OsmExporter;

use DantSu\OpenStreetMapStaticAPI\TileLayer;
use DantSu\PHPImageEditor\Image;

/**
 * TileLayer con cache su disco, User-Agent identificativo e supporto retina.
 *
 * Motivo: un export 4K richiede circa 150 tile, un 8K oltre 600. Scaricarle a
 * ogni generazione violerebbe la Tile Usage Policy di OpenStreetMap
 * (https://operations.osmfoundation.org/policies/tiles/) e sarebbe lentissimo.
 * Con la cache la seconda generazione della stessa area non tocca la rete.
 *
 * getTileUrl() e' adattato da DantSu\OpenStreetMapStaticAPI\TileLayer (MIT,
 * Copyright (c) 2021 Franck Alary): vedi THIRD-PARTY-NOTICES.md.
 */
class CachedTileLayer extends TileLayer
{
    private array $provider;
    private array $config;
    private ?JobProgress $progress;
    private bool $retina;
    private string $cacheDir;
    private float $opacityValue = 1.0;

    private int $countTotal = 0;
    private int $countCached = 0;
    private int $countFailed = 0;

    public function __construct(array $provider, array $config, bool $retina = false, ?JobProgress $progress = null)
    {
        parent::__construct(
            $provider['url'],
            $provider['attribution'],
            $provider['subdomains'] !== '' ? $provider['subdomains'] : 'a'
        );
        $this->setMinZoom($provider['minZoom']);
        $this->setMaxZoom($provider['maxZoom']);

        $this->provider = $provider;
        $this->config   = $config;
        $this->progress = $progress;
        $this->retina   = $retina && !empty($provider['retina']);

        $this->cacheDir = $config['paths']['tiles'] . '/' . $provider['id'] . ($this->retina ? '@2x' : '');
    }

    /** Le tile HiDPI native costano una richiesta sola e danno il doppio dei pixel. */
    public function isRetina(): bool
    {
        return $this->retina;
    }

    /**
     * TileLayer::getTileUrl sostituisce {r} con stringa vuota. Qui invece
     * diventa "@2x" quando il provider serve tile HiDPI native.
     */
    public function getTileUrl(int $x, int $y, int $z): string
    {
        $subdomains = $this->provider['subdomains'] !== '' ? \str_split($this->provider['subdomains']) : [''];
        $s = $subdomains[\abs($x + $y) % \count($subdomains)];

        return \str_replace(
            ['{r}', '{s}', '{x}', '{y}', '{z}'],
            [$this->retina ? '@2x' : '', $s, $x, $y, $z],
            $this->provider['url']
        );
    }

    public function getTile(float $x, float $y, int $z, int $tileSize): Image
    {
        $opacity = $this->getOpacityValue();
        if ($opacity <= 0) {
            return Image::newCanvas($tileSize, $tileSize);
        }

        $this->countTotal++;
        $tile = $this->loadTile((int) $x, (int) $y, $z, $tileSize);

        if ($opacity > 0 && $opacity < 1) {
            $tile->setOpacity($opacity);
        }

        return $tile;
    }

    private function loadTile(int $x, int $y, int $z, int $tileSize): Image
    {
        $path = $this->cacheDir . '/' . $z . '/' . $x . '/' . $y . '.tile';

        if (\is_file($path) && (\time() - \filemtime($path)) < $this->config['tile_cache_ttl']) {
            $data = @\file_get_contents($path);
            if ($data !== false && $data !== '') {
                $img = Image::fromData($data);
                if ($img->isImageDefined()) {
                    $this->countCached++;
                    $this->progress?->tileDone(true);
                    return $img;
                }
            }
        }

        $data = $this->download($this->getTileUrl($x, $y, $z));

        if ($data === null) {
            $this->countFailed++;
            $this->progress?->tileDone(false, true);
            // Una tile mancante non deve far fallire l'intera immagine:
            // resta un buco trasparente, il resto della mappa e' valido.
            return Image::newCanvas($tileSize, $tileSize);
        }

        $img = Image::fromData($data);
        if (!$img->isImageDefined()) {
            $this->countFailed++;
            $this->progress?->tileDone(false, true);
            return Image::newCanvas($tileSize, $tileSize);
        }

        $dir = \dirname($path);
        if (!\is_dir($dir)) {
            @\mkdir($dir, 0775, true);
        }
        @\file_put_contents($path, $data);

        $this->progress?->tileDone(false);
        \usleep($this->config['tile_throttle_us']);

        return $img;
    }

    private function download(string $url): ?string
    {
        $attempts = \max(1, (int) $this->config['tile_retries'] + 1);

        for ($i = 0; $i < $attempts; $i++) {
            $ch = \curl_init($url);
            \curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT        => $this->config['tile_timeout'],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_USERAGENT      => $this->config['user_agent'],
                CURLOPT_HTTPHEADER     => ['Accept: image/*'],
                CURLOPT_ENCODING       => '',
            ]);
            if (!empty($this->config['ca_bundle'])) {
                \curl_setopt($ch, CURLOPT_CAINFO, $this->config['ca_bundle']);
            }
            $data = \curl_exec($ch);
            $code = \curl_getinfo($ch, CURLINFO_HTTP_CODE);
            \curl_close($ch);

            if ($data !== false && $data !== '' && $code >= 200 && $code < 300) {
                return $data;
            }

            if ($i < $attempts - 1) {
                \usleep(300000 * ($i + 1));
            }
        }

        return null;
    }

    /** TileLayer tiene $opacity protetta e senza getter: la tracciamo qui. */
    public function setOpacity(float $opacity)
    {
        $this->opacityValue = $opacity;
        return parent::setOpacity($opacity);
    }

    private function getOpacityValue(): float
    {
        return $this->opacityValue;
    }

    public function stats(): array
    {
        return [
            'tiles'     => $this->countTotal,
            'fromCache' => $this->countCached,
            'failed'    => $this->countFailed,
            'retina'    => $this->retina,
        ];
    }
}
