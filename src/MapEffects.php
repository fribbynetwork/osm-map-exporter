<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix

namespace OsmExporter;

/**
 * Effetti per usare la mappa come sfondo: sfocatura e versione scura.
 *
 * Si applicano alla sola cartografia: marker, annotazioni e attribution vengono
 * disegnati dopo e restano nitidi. L'anteprima nel browser usa gli stessi
 * valori (vedi darkMatrix() e updateEffects() in app.js).
 */
class MapEffects
{
    /** Valore massimo del cursore della sfocatura. */
    public const BLUR_MAX = 10.0;

    // Versione scura: colori spenti a meta', luminosita' ridotta a un terzo e
    // una leggera virata sul verde-blu. Non e' un negativo: invertire una mappa
    // raster darebbe un risultato slavato.
    private const DARK_SATURATION = 50;             // percentuale di colore conservata
    private const DARK_ALPHA      = 43;             // su 127: quanto resta della luminosita'
    private const DARK_OFFSET     = [-15, -1, 1];   // R, G, B

    /**
     * @param float $sigma ampiezza della sfocatura, in pixel di questa immagine
     */
    public static function apply(\GdImage $image, float $sigma, bool $dark): void
    {
        if ($sigma <= 0 && !$dark) {
            return;
        }

        $w = \imagesx($image);
        $h = \imagesy($image);

        // Fondo bianco sotto le eventuali tile mancanti: i filtri di GD
        // trasformerebbero in nero le zone trasparenti.
        $work = \imagecreatetruecolor($w, $h);
        \imagefilledrectangle($work, 0, 0, $w, $h, 0xFFFFFF);
        \imagecopy($work, $image, 0, 0, 0, 0, $w, $h);

        if ($sigma > 0) {
            $work = self::blur($work, $sigma);
        }
        if ($dark) {
            self::darken($work);
        }

        \imagealphablending($image, false);
        \imagecopy($image, $work, 0, 0, 0, 0, $w, $h);
        \imagealphablending($image, true);
    }

    /**
     * Sfocatura gaussiana.
     *
     * Il filtro di GD e' un 3x3 fisso: per sfocature ampie servirebbero decine
     * di passaggi a piena risoluzione. Si lavora invece su una copia ridotta,
     * che viene poi ringrandita: il risultato e' lo stesso, in molto meno tempo.
     */
    private static function blur(\GdImage $image, float $sigma): \GdImage
    {
        $w = \imagesx($image);
        $h = \imagesy($image);

        $factor = \max(1.0, $sigma / 2);
        $small  = $image;
        if ($factor > 1.0) {
            $sw    = \max(1, (int) \round($w / $factor));
            $sh    = \max(1, (int) \round($h / $factor));
            $small = \imagecreatetruecolor($sw, $sh);
            \imagecopyresampled($small, $image, 0, 0, 0, 0, $sw, $sh, $w, $h);
        }

        // Ogni passaggio aggiunge una varianza di mezzo pixel; riduzione e
        // ingrandimento ne aggiungono gia' circa un quarto.
        $variance = ($sigma / $factor) ** 2 - ($factor > 1.0 ? 0.25 : 0.0);
        $passes   = \max(1, (int) \round($variance * 2));
        for ($i = 0; $i < $passes; $i++) {
            \imagefilter($small, IMG_FILTER_GAUSSIAN_BLUR);
        }

        return $factor > 1.0 ? \imagescale($small, $w, $h, IMG_BILINEAR_FIXED) : $small;
    }

    private static function darken(\GdImage $image): void
    {
        $w = \imagesx($image);
        $h = \imagesy($image);

        \imagecopymergegray($image, $image, 0, 0, 0, 0, $w, $h, self::DARK_SATURATION);

        \imagealphablending($image, true);
        \imagefilledrectangle($image, 0, 0, $w, $h, \imagecolorallocatealpha($image, 0, 0, 0, self::DARK_ALPHA));

        \imagefilter($image, IMG_FILTER_COLORIZE, ...self::DARK_OFFSET);
    }

    /** La stessa trasformazione di darken(), come matrice per feColorMatrix. */
    public static function darkMatrix(): string
    {
        $s    = self::DARK_SATURATION / 100;
        $k    = self::DARK_ALPHA / 127;
        $luma = [0.299, 0.587, 0.114];

        $rows = [];
        for ($r = 0; $r < 3; $r++) {
            $row = [];
            for ($c = 0; $c < 3; $c++) {
                $row[] = \sprintf('%.4F', $k * ((1 - $s) * $luma[$c] + ($r === $c ? $s : 0)));
            }
            $row[]  = '0';
            $row[]  = \sprintf('%.4F', self::DARK_OFFSET[$r] / 255);
            $rows[] = \implode(' ', $row);
        }
        $rows[] = '0 0 0 1 0';

        return \implode(' ', $rows);
    }
}
