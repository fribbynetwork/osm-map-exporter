<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix

namespace OsmExporter;

use DantSu\OpenStreetMapStaticAPI\LatLng;
use DantSu\OpenStreetMapStaticAPI\OpenStreetMap;
use DantSu\PHPImageEditor\Image;

/**
 * OpenStreetMap con annotazioni e attribution proporzionata.
 *
 * La libreria disegna l'attribution con un font fisso da 10px: su un'immagine
 * 4K risulta illeggibile. Qui la dimensione segue la larghezza dell'immagine,
 * e si aggiungono barra di scala, freccia del nord, titolo e marker.
 *
 * L'attribution non e' disattivabile: i dati OSM sono ODbL e vanno attribuiti.
 *
 * getImage() e drawAttribution() sono adattati da
 * DantSu\OpenStreetMapStaticAPI\OpenStreetMap (MIT, Copyright (c) 2021 Franck
 * Alary): vedi THIRD-PARTY-NOTICES.md.
 */
class ExportMap extends OpenStreetMap
{
    /** Risoluzione in metri/pixel all'equatore per una griglia da 256 px. */
    private const EQUATOR_MPP = 156543.03392804097;

    private array $annotations = [];
    private string $fontPath;
    private float $blur = 0.0;
    private bool $dark = false;

    public function setFontPath(string $path): self
    {
        $this->fontPath = $path;
        return $this;
    }

    /**
     * Effetti sulla sola cartografia, per usarla come sfondo.
     *
     * @param float $blur valore del cursore: pixel di sfocatura su un'immagine larga 1000 px
     */
    public function setEffects(float $blur, bool $dark): self
    {
        $this->blur = $blur;
        $this->dark = $dark;
        return $this;
    }

    /**
     * @param array $a scaleBar, northArrow, title, subtitle, markers[], attributionScale
     */
    public function setAnnotations(array $a): self
    {
        $this->annotations = $a;
        return $this;
    }

    public function getImage(): Image
    {
        $image = $this->getMapImage();

        // Prima di tutto il resto: marker, annotazioni e attribution restano nitidi.
        MapEffects::apply($image->getImage(), $this->blur * $image->getWidth() / 1000, $this->dark);

        foreach ($this->draws as $draw) {
            $draw->draw($image, $this->mapData);
        }
        foreach ($this->markers as $markers) {
            $markers->draw($image, $this->mapData);
        }

        $this->drawAnnotations($image);

        return $this->drawAttribution($image);
    }

    // ------------------------------------------------------------------ scala

    /** Metri per pixel al centro dell'immagine. */
    public function metersPerPixel(): float
    {
        $lat = $this->centerLat();
        $tileSize = $this->mapData->getTileSize();

        return self::EQUATOR_MPP * \cos(\deg2rad($lat))
            / \pow(2, $this->mapData->getZoom())
            * (256 / $tileSize);
    }

    private function centerLat(): float
    {
        return ($this->mapData->getLatLngTopLeft()->getLat()
            + $this->mapData->getLatLngBottomRight()->getLat()) / 2;
    }

    /** Fattore di scala degli elementi grafici rispetto a un'immagine da 1000 px. */
    private function uiScale(Image $image): float
    {
        return \max(1.0, $image->getWidth() / 1000);
    }

    // ----------------------------------------------------------- attribution

    protected function drawAttribution(Image $image): Image
    {
        $scale  = $this->uiScale($image) * (float) ($this->annotations['attributionScale'] ?? 1.0);
        $font   = \max(10.0, 11.0 * $scale);
        $margin = (int) \round(5 * $scale);

        $text = \implode(' - ', \array_map(
            static fn($layer) => $layer->getAttributionText(),
            $this->layers
        ));

        $write = function (Image $img) use ($text, $font, $margin): array {
            return $img->writeTextAndGetBoundingBox(
                $text,
                $this->fontPath,
                $font,
                '0078A8',
                $margin,
                $margin,
                Image::ALIGN_LEFT,
                Image::ALIGN_TOP
            );
        };

        $bbox  = $write(Image::newCanvas(1, 1));
        $panel = Image::newCanvas(
            (int) $bbox['bottom-right']['x'] + $margin,
            (int) $bbox['bottom-right']['y'] + $margin
        );
        $panel->drawRectangle(0, 0, $panel->getWidth(), $panel->getHeight(), 'FFFFFF33');
        $write($panel);

        return $image->pasteOn($panel, Image::ALIGN_RIGHT, Image::ALIGN_BOTTOM);
    }

    // ----------------------------------------------------------- annotazioni

    private function drawAnnotations(Image $image): void
    {
        foreach (($this->annotations['markers'] ?? []) as $m) {
            $this->drawPin($image, new LatLng((float) $m['lat'], (float) $m['lng']), (string) ($m['color'] ?? 'E5322D'));
        }

        if (!empty($this->annotations['scaleBar'])) {
            $this->drawScaleBar($image);
        }
        if (!empty($this->annotations['northArrow'])) {
            $this->drawNorthArrow($image);
        }
        if (!empty($this->annotations['title']) || !empty($this->annotations['subtitle'])) {
            $this->drawTitle($image);
        }
    }

    /** Pin a goccia disegnato vettorialmente: scala bene anche a 8K. */
    private function drawPin(Image $image, LatLng $pos, string $color): void
    {
        $xy = $this->mapData->convertLatLngToPxPosition($pos);
        $x  = $xy->getX();
        $y  = $xy->getY();

        $scale  = $this->uiScale($image);
        $radius = (int) \round(11 * $scale);
        $tip    = (int) \round(30 * $scale);
        $border = \max(1, (int) \round(2 * $scale));

        $color = \ltrim($color, '#');
        $cy    = $y - $tip + $radius;

        // Punta: triangolo dal cerchio alla coordinata esatta.
        $image->drawPolygon([
            $x - (int) \round($radius * 0.72), $cy + (int) \round($radius * 0.62),
            $x + (int) \round($radius * 0.72), $cy + (int) \round($radius * 0.62),
            $x, $y,
        ], $color, true);

        $image->drawCircle($x, $cy, $radius * 2 + $border * 2, 'FFFFFF');
        $image->drawCircle($x, $cy, $radius * 2, $color);
        $image->drawCircle($x, $cy, (int) \round($radius * 0.7), 'FFFFFF');
    }

    private function drawScaleBar(Image $image): void
    {
        $scale = $this->uiScale($image);
        $mpp   = $this->metersPerPixel();

        // Lunghezza "tonda" (1/2/5 x 10^n) che stia in un sesto della larghezza.
        $maxPx     = $image->getWidth() / 6;
        $maxMeters = $maxPx * $mpp;
        $pow       = \pow(10, \floor(\log10($maxMeters)));
        $meters    = $pow;
        foreach ([1, 2, 5] as $mult) {
            if ($mult * $pow <= $maxMeters) {
                $meters = $mult * $pow;
            }
        }

        $barPx  = (int) \round($meters / $mpp);
        $dec    = (string) ($this->annotations['decimalSeparator'] ?? '.');
        $label  = $meters >= 1000
            ? \rtrim(\rtrim(\number_format($meters / 1000, 1, $dec, ''), '0'), $dec) . ' km'
            : \round($meters) . ' m';

        $font    = \max(10.0, 12.0 * $scale);
        $barH    = \max(4, (int) \round(7 * $scale));
        $pad     = (int) \round(9 * $scale);
        $margin  = (int) \round(12 * $scale);
        $textH   = (int) \round($font * 1.5);

        $panelW = $barPx + $pad * 2;
        $panelH = $barH + $textH + $pad * 2;

        $panel = Image::newCanvas($panelW, $panelH);
        $panel->drawRectangle(0, 0, $panelW, $panelH, 'FFFFFF44');

        // Barra a due segmenti alternati, come sulle carte topografiche.
        $top  = $pad + $textH;
        $half = (int) \round($barPx / 2);
        $panel->drawRectangle($pad, $top, $pad + $barPx, $top + $barH, '000000');
        $panel->drawRectangle($pad + 1, $top + 1, $pad + $half, $top + $barH - 1, 'FFFFFF');
        $panel->drawRectangle($pad + $half + 1, $top + 1, $pad + $barPx - 1, $top + $barH - 1, '222222');

        $panel->writeText($label, $this->fontPath, $font, '111111', $pad, $pad, Image::ALIGN_LEFT, Image::ALIGN_TOP);

        $image->pasteOn($panel, $margin, $image->getHeight() - $panelH - $margin);
    }

    private function drawNorthArrow(Image $image): void
    {
        $scale  = $this->uiScale($image);
        $size   = (int) \round(58 * $scale);
        $margin = (int) \round(12 * $scale);
        $font   = \max(10.0, 13.0 * $scale);

        $panel = Image::newCanvas($size, $size);
        $panel->drawRectangle(0, 0, $size, $size, 'FFFFFF44');

        $cx   = (int) \round($size / 2);
        $topY = (int) \round($size * 0.14);
        $botY = (int) \round($size * 0.68);
        $w    = (int) \round($size * 0.20);

        // Freccia bicolore: meta' piena e meta' vuota, come nelle rose dei venti.
        $panel->drawPolygon([$cx, $topY, $cx - $w, $botY, $cx, (int) \round($size * 0.56)], '111111', true);
        $panel->drawPolygon([$cx, $topY, $cx + $w, $botY, $cx, (int) \round($size * 0.56)], '777777', true);

        $panel->writeText('N', $this->fontPath, $font, '111111', $cx, (int) \round($size * 0.80), Image::ALIGN_CENTER, Image::ALIGN_TOP);

        $image->pasteOn($panel, $image->getWidth() - $size - $margin, $margin);
    }

    private function drawTitle(Image $image): void
    {
        $scale    = $this->uiScale($image);
        $title    = (string) ($this->annotations['title'] ?? '');
        $subtitle = (string) ($this->annotations['subtitle'] ?? '');

        $fontT = \max(14.0, 26.0 * $scale);
        $fontS = \max(10.0, 14.0 * $scale);
        $pad   = (int) \round(14 * $scale);
        $margin = (int) \round(12 * $scale);

        $measure = function (string $text, float $size): array {
            return Image::newCanvas(1, 1)->writeTextAndGetBoundingBox(
                $text, $this->fontPath, $size, '000000', 0, 0, Image::ALIGN_LEFT, Image::ALIGN_TOP
            );
        };

        $w = 0;
        $h = $pad;
        if ($title !== '') {
            $b = $measure($title, $fontT);
            $w = \max($w, (int) $b['bottom-right']['x']);
            $h += (int) \round($fontT * 1.35);
        }
        if ($subtitle !== '') {
            $b = $measure($subtitle, $fontS);
            $w = \max($w, (int) $b['bottom-right']['x']);
            $h += (int) \round($fontS * 1.45);
        }
        $w += $pad * 2;
        $h += $pad;

        $panel = Image::newCanvas($w, $h);
        $panel->drawRectangle(0, 0, $w, $h, 'FFFFFF3A');

        $y = $pad;
        if ($title !== '') {
            $panel->writeText($title, $this->fontPath, $fontT, '111111', $pad, $y, Image::ALIGN_LEFT, Image::ALIGN_TOP);
            $y += (int) \round($fontT * 1.35);
        }
        if ($subtitle !== '') {
            $panel->writeText($subtitle, $this->fontPath, $fontS, '333333', $pad, $y, Image::ALIGN_LEFT, Image::ALIGN_TOP);
        }

        $image->pasteOn($panel, $margin, $margin);
    }
}
