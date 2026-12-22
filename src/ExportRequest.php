<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix

namespace OsmExporter;

/**
 * Normalizza e valida i parametri di un export.
 *
 * E' l'unico punto in cui si decidono zoom effettivo, dimensioni di render e
 * limiti: sia la UI sia il render leggono da qui, cosi' non possono divergere.
 */
class ExportRequest
{
    public float $lat;
    public float $lng;
    public int $zoom;
    public int $width;
    public int $height;
    public string $format;      // png | jpg | webp
    public int $quality;
    public string $providerId;
    public array $provider;
    public ?string $overlayId = null;
    public ?array $overlay = null;
    public float $overlayOpacity = 0.85;
    public bool $hiQuality = false;
    public float $blur = 0.0;
    public bool $dark = false;
    public bool $scaleBar = false;
    public bool $northArrow = false;
    public bool $centerMarker = false;
    public string $title = '';
    public string $subtitle = '';
    public array $markers = [];
    public bool $worldFile = false;
    public float $attributionScale = 1.0;
    public string $place = '';
    public string $lang = I18n::DEFAULT;

    // Derivati
    public int $renderWidth;
    public int $renderHeight;
    public int $renderZoom;
    public int $tileSize;
    public bool $useRetinaTiles = false;
    public bool $supersample = false;

    private array $config;

    public static function fromArray(array $in, array $config): self
    {
        $r = new self();
        $r->config = $config;

        $r->lat = self::clampFloat($in['lat'] ?? 0, -85.05112878, 85.05112878);
        $r->lng = self::wrapLng((float) ($in['lng'] ?? 0));

        $providerId = (string) ($in['provider'] ?? Providers::defaultId());
        if (!Providers::exists($providerId)) {
            $providerId = Providers::defaultId();
        }
        $r->providerId = $providerId;
        $r->provider   = Providers::get($providerId);

        $overlayId = (string) ($in['overlay'] ?? '');
        if ($overlayId !== '' && Providers::exists($overlayId)) {
            $r->overlayId      = $overlayId;
            $r->overlay        = Providers::get($overlayId);
            $r->overlayOpacity = self::clampFloat($in['overlayOpacity'] ?? 0.85, 0.05, 1.0);
        }

        $r->width  = (int) self::clampFloat($in['width'] ?? 1920, $config['min_dimension'], $config['max_dimension']);
        $r->height = (int) self::clampFloat($in['height'] ?? 1080, $config['min_dimension'], $config['max_dimension']);

        $maxZoom = (int) $r->provider['maxZoom'];
        if ($r->overlay !== null) {
            $maxZoom = \min($maxZoom, (int) $r->overlay['maxZoom']);
        }
        $r->zoom = (int) self::clampFloat($in['zoom'] ?? 14, (int) $r->provider['minZoom'], $maxZoom);

        $format = \strtolower((string) ($in['format'] ?? 'png'));
        if ($format === 'jpeg') {
            $format = 'jpg';
        }
        if (!\in_array($format, ['png', 'jpg', 'webp'], true)) {
            $format = 'png';
        }
        if ($format === 'webp' && !\function_exists('imagewebp')) {
            $format = 'png';
        }
        $r->format  = $format;
        $r->quality = (int) self::clampFloat($in['quality'] ?? 88, 1, 100);

        $r->hiQuality        = self::boolVal($in['hiQuality'] ?? false);
        $r->blur             = self::clampFloat($in['blur'] ?? 0, 0.0, MapEffects::BLUR_MAX);
        $r->dark             = self::boolVal($in['dark'] ?? false);
        $r->scaleBar         = self::boolVal($in['scaleBar'] ?? false);
        $r->northArrow       = self::boolVal($in['northArrow'] ?? false);
        $r->centerMarker     = self::boolVal($in['centerMarker'] ?? false);
        $r->worldFile        = self::boolVal($in['worldFile'] ?? false);
        $r->title            = self::cleanText($in['title'] ?? '');
        $r->subtitle         = self::cleanText($in['subtitle'] ?? '');
        $r->place            = self::cleanText($in['place'] ?? '');
        $r->lang             = I18n::isAvailable((string) ($in['lang'] ?? '')) ? (string) $in['lang'] : I18n::DEFAULT;
        $r->attributionScale = self::clampFloat($in['attributionScale'] ?? 1.0, 0.6, 3.0);

        foreach ((array) ($in['markers'] ?? []) as $m) {
            if (!isset($m['lat'], $m['lng'])) {
                continue;
            }
            $r->markers[] = [
                'lat'   => self::clampFloat($m['lat'], -85.05112878, 85.05112878),
                'lng'   => self::wrapLng((float) $m['lng']),
            ] + self::markerLook($m['shape'] ?? null, $m['color'] ?? null, $m['size'] ?? null);
            if (\count($r->markers) >= 50) {
                break;
            }
        }
        if ($r->centerMarker) {
            $r->markers[] = ['lat' => $r->lat, 'lng' => $r->lng]
                + self::markerLook($in['markerShape'] ?? null, $in['markerColor'] ?? null, $in['markerSize'] ?? null);
        }

        $r->resolveRenderPlan();

        return $r;
    }

    /** Aspetto di un marker, con i valori di sempre al posto di quelli mancanti o non validi. */
    private static function markerLook(mixed $shape, mixed $color, mixed $size): array
    {
        $color = \is_string($color) ? \ltrim($color, '#') : '';

        return [
            'shape' => \is_string($shape) && MarkerShapes::exists($shape) ? $shape : MarkerShapes::LEGACY,
            'color' => \preg_match('/^[0-9a-fA-F]{6}$/', $color) ? $color : MarkerShapes::DEFAULT_COLOR,
            'size'  => self::clampFloat($size ?? 1, MarkerShapes::SIZE_MIN, MarkerShapes::SIZE_MAX),
        ];
    }

    /**
     * Decide come ottenere il "2x".
     *
     * Due strade equivalenti per area coperta, ma con costi molto diversi:
     *  - tile HiDPI native (@2x, griglia 512): stesso numero di richieste di un
     *    render normale, contenuto dello stesso zoom a densita' doppia;
     *  - supersampling: render a zoom+1 su tela doppia, poi riduzione. Funziona
     *    con qualunque provider ma scarica 4 volte le tile.
     * In entrambi i casi l'immagine intermedia e' 2W x 2H e copre esattamente
     * la stessa area dell'immagine finale.
     */
    private function resolveRenderPlan(): void
    {
        $this->renderWidth  = $this->width;
        $this->renderHeight = $this->height;
        $this->renderZoom   = $this->zoom;
        $this->tileSize     = 256;

        if (!$this->hiQuality) {
            return;
        }

        $retinaOk = !empty($this->provider['retina'])
            && ($this->overlay === null || !empty($this->overlay['retina']));

        if ($retinaOk) {
            $this->useRetinaTiles = true;
            $this->tileSize       = 512;
            $this->renderWidth    = $this->width * 2;
            $this->renderHeight   = $this->height * 2;
            return;
        }

        $maxZoom = (int) $this->provider['maxZoom'];
        if ($this->overlay !== null) {
            $maxZoom = \min($maxZoom, (int) $this->overlay['maxZoom']);
        }
        if ($this->zoom + 1 <= $maxZoom) {
            $this->supersample  = true;
            $this->renderZoom   = $this->zoom + 1;
            $this->renderWidth  = $this->width * 2;
            $this->renderHeight = $this->height * 2;
            return;
        }

        // Zoom gia' al massimo del provider: nessun 2x possibile.
        $this->hiQuality = false;
    }

    /** @return string|null messaggio d'errore, null se la richiesta e' accettabile */
    public function validate(): ?string
    {
        $mp = ($this->renderWidth * $this->renderHeight) / 1000000;
        if ($mp > $this->config['max_megapixels']) {
            $i18n = new I18n($this->lang);
            $dec  = $i18n->t('number.decimal');
            return $i18n->t('error.too_large', [
                'mp'  => \number_format($mp, 1, $dec, ''),
                'max' => \number_format((float) $this->config['max_megapixels'], 0, $dec, ''),
                'hq'  => $this->hiQuality ? $i18n->t('error.too_large_hq') : '',
            ]);
        }
        return null;
    }

    /** Numero di tile che il render dovra' recuperare (cache inclusa). */
    public function estimateTiles(): int
    {
        $cols = (int) \ceil($this->renderWidth / $this->tileSize) + 1;
        $rows = (int) \ceil($this->renderHeight / $this->tileSize) + 1;
        return $cols * $rows * ($this->overlay !== null ? 2 : 1);
    }

    public function slug(): string
    {
        $fallback = (new I18n($this->lang))->t('file.default_slug');
        $base = $this->place !== '' ? $this->place : ($this->title !== '' ? $this->title : $fallback);
        $base = \iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $base) ?: $base;
        $base = \strtolower(\preg_replace('/[^a-zA-Z0-9]+/', '-', $base));
        $base = \trim($base, '-');
        return $base !== '' ? \substr($base, 0, 48) : $fallback;
    }

    public function extension(): string
    {
        return $this->format === 'jpg' ? 'jpg' : $this->format;
    }

    public function mimeType(): string
    {
        return match ($this->format) {
            'jpg'  => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };
    }

    // ------------------------------------------------------------- utilities

    private static function boolVal($v): bool
    {
        return \in_array($v, [true, 1, '1', 'true', 'on', 'yes'], true);
    }

    private static function clampFloat($v, float $min, float $max): float
    {
        $v = (float) $v;
        if (\is_nan($v)) {
            $v = $min;
        }
        return \max($min, \min($max, $v));
    }

    private static function wrapLng(float $lng): float
    {
        while ($lng > 180) {
            $lng -= 360;
        }
        while ($lng < -180) {
            $lng += 360;
        }
        return $lng;
    }

    private static function cleanText($v): string
    {
        $v = \trim((string) $v);
        $v = \preg_replace('/[\x00-\x1F\x7F]/u', '', $v);
        return \mb_substr($v, 0, 120);
    }
}
