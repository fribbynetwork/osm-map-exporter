<?php
// SPDX-License-Identifier: GPL-3.0-or-later
// Copyright (C) 2026 MiloMix

namespace OsmExporter;

/**
 * Catalogo delle forme dei marker.
 *
 * Ogni forma e' un elenco di cerchi e poligoni, in pixel di un'immagine larga
 * 1000 px, con l'origine sul punto della mappa. Lo stesso elenco viene
 * disegnato qui con GD e nel browser come SVG: anteprima e immagine non
 * possono divergere.
 *
 * Primitive (l'ordine e' quello di disegno, "f" e' il riempimento: "c" per il
 * colore scelto, altrimenti un esadecimale; "s" allarga la forma di s pixel):
 *   ['t' => 'c', 'x', 'y', 'r', 'f']
 *   ['t' => 'p', 'p' => [x, y, x, y, ...], 'f', 's']
 */
class MarkerShapes
{
    public const DEFAULT_COLOR = 'E5322D';
    public const SIZE_MIN = 0.5;
    public const SIZE_MAX = 3.0;

    /** Forma usata quando non e' indicata, come nei link salvati in passato. */
    public const LEGACY = 'classic';

    private const WHITE = 'FFFFFF';
    private const BORDER = 2.0;

    // Testa della goccia.
    private const HEAD_R = 13.0;
    private const HEAD_Y = -31.0;

    /** @return array<string, array> */
    public static function all(): array
    {
        static $shapes = null;
        if ($shapes !== null) {
            return $shapes;
        }

        $y = self::HEAD_Y;

        return $shapes = [
            'drop'    => self::pin([self::circle(0, $y, 5)]),
            'star-pin'  => self::pin([self::poly(self::star(0, $y, 9))]),
            'heart-pin' => self::pin([self::poly(self::heart(0, $y, 7.5))]),
            'home'    => self::pin([
                self::poly([-9, $y, 0, $y - 8.5, 9, $y, 6, $y, 6, $y + 7, -6, $y + 7, -6, $y]),
                self::poly([-2, $y + 7, -2, $y + 1.5, 2, $y + 1.5, 2, $y + 7], 'c'),
            ]),
            'food'    => self::pin([
                // Forchetta: tre rebbi, attacco e manico.
                self::rect(-7, $y - 8, 1.3, 6.5),
                self::rect(-4.65, $y - 8, 1.3, 6.5),
                self::rect(-2.3, $y - 8, 1.3, 6.5),
                self::poly([-7, $y - 2.5, -1, $y - 2.5, -1, $y - 1, -2.9, $y + 1, -5.1, $y + 1, -7, $y - 1]),
                self::rect(-5.1, $y, 2.2, 8.5),
                // Coltello.
                self::poly([3, $y - 8, 5, $y - 6.5, 6.2, $y - 3, 6.2, $y + 1.5, 3, $y + 1.5]),
                self::rect(3, $y, 2.2, 8.5),
            ]),
            'parking' => self::pin([
                self::poly(self::letterD(-4.5, $y - 8, 10.5, 10)),
                self::poly(self::letterD(-1.5, $y - 5.2, 4.7, 4.4), 'c'),
                self::rect(-4.5, $y - 8, 3, 16),
            ]),
            'classic' => [
                self::poly([-7.9, -12.2, 7.9, -12.2, 0, 0], 'c'),
                self::circle(0, -19, 13),
                self::circle(0, -19, 11, 'c'),
                self::circle(0, -19, 3.85),
            ],
            'flag'    => [
                self::poly([-1.2, 0, -1.2, -36, 1.2, -36, 1.2, 0], self::WHITE, self::BORDER),
                self::poly([1.2, -36, 24, -28.5, 1.2, -21], self::WHITE, self::BORDER),
                self::poly([-1.2, 0, -1.2, -36, 1.2, -36, 1.2, 0], '333333'),
                self::poly([1.2, -36, 24, -28.5, 1.2, -21], 'c'),
            ],
            'dot'     => [self::circle(0, 0, 10), self::circle(0, 0, 7.5, 'c')],
            'target'  => [
                self::circle(0, 0, 15),
                self::circle(0, 0, 13, 'c'),
                self::circle(0, 0, 8.5),
                self::circle(0, 0, 4.5, 'c'),
            ],
            'star'    => self::outlined(self::star(0, 0, 15)),
            'heart'   => self::outlined(self::heart(0, 0, 13)),
        ];
    }

    public static function exists(string $id): bool
    {
        return isset(self::all()[$id]);
    }

    /** Ingombro della forma: [sinistra, alto, destra, basso]. */
    public static function bounds(string $id): array
    {
        $xs = $ys = [0.0];
        foreach (self::all()[$id] as $p) {
            if ($p['t'] === 'c') {
                \array_push($xs, $p['x'] - $p['r'], $p['x'] + $p['r']);
                \array_push($ys, $p['y'] - $p['r'], $p['y'] + $p['r']);
                continue;
            }
            foreach ($p['p'] as $i => $v) {
                if ($i % 2 === 0) {
                    \array_push($xs, $v - $p['s'], $v + $p['s']);
                } else {
                    \array_push($ys, $v - $p['s'], $v + $p['s']);
                }
            }
        }
        return [\floor(\min($xs)) - 1, \floor(\min($ys)) - 1, \ceil(\max($xs)) + 1, \ceil(\max($ys)) + 1];
    }

    // --------------------------------------------------------------- disegno

    /**
     * Disegna il marker con la punta (o il centro) in $x, $y.
     *
     * GD non ha un buon antialiasing sui poligoni: si disegna ingrandito su una
     * tela trasparente e si riduce.
     */
    public static function draw(\GdImage $image, string $id, float $x, float $y, string $color, float $scale): void
    {
        [$l, $t, $r, $b] = self::bounds($id);
        $over = $scale > 6 ? 2 : 4;
        $k    = $scale * $over;

        $w  = (int) \ceil(($r - $l) * $scale);
        $h  = (int) \ceil(($b - $t) * $scale);
        $big = \imagecreatetruecolor($w * $over, $h * $over);
        \imagealphablending($big, false);
        \imagefill($big, 0, 0, 0x7FFFFFFF);

        foreach (self::all()[$id] as $p) {
            $fill = (int) \hexdec($p['f'] === 'c' ? $color : $p['f']);
            if ($p['t'] === 'c') {
                $d = (int) \round($p['r'] * 2 * $k);
                \imagefilledellipse($big, (int) \round(($p['x'] - $l) * $k), (int) \round(($p['y'] - $t) * $k), $d, $d, $fill);
                continue;
            }

            $pts = [];
            foreach ($p['p'] as $i => $v) {
                $pts[] = (int) \round(($v - ($i % 2 === 0 ? $l : $t)) * $k);
            }
            \imagefilledpolygon($big, $pts, $fill);
            if ($p['s'] > 0) {
                self::strokePolygon($big, $pts, $p['s'] * $k, $fill);
            }
        }

        $small = \imagecreatetruecolor($w, $h);
        \imagealphablending($small, false);
        \imagecopyresampled($small, $big, 0, 0, 0, 0, $w, $h, $w * $over, $h * $over);

        \imagealphablending($image, true);
        \imagecopy($image, $small, (int) \round($x + $l * $scale), (int) \round($y + $t * $scale), 0, 0, $w, $h);
    }

    /** Contorno con angoli tondi: un rettangolo per lato, un cerchio per vertice. */
    private static function strokePolygon(\GdImage $image, array $pts, float $half, int $fill): void
    {
        $n = \intdiv(\count($pts), 2);
        for ($i = 0; $i < $n; $i++) {
            $j = ($i + 1) % $n;
            [$x1, $y1, $x2, $y2] = [$pts[$i * 2], $pts[$i * 2 + 1], $pts[$j * 2], $pts[$j * 2 + 1]];
            \imagefilledellipse($image, $x1, $y1, (int) \round($half * 2), (int) \round($half * 2), $fill);

            $len = \hypot($x2 - $x1, $y2 - $y1);
            if ($len < 1) {
                continue;
            }
            $dx = -($y2 - $y1) / $len * $half;
            $dy = ($x2 - $x1) / $len * $half;
            \imagefilledpolygon($image, \array_map(static fn($v) => (int) \round($v), [
                $x1 + $dx, $y1 + $dy, $x2 + $dx, $y2 + $dy, $x2 - $dx, $y2 - $dy, $x1 - $dx, $y1 - $dy,
            ]), $fill);
        }
    }

    // ---------------------------------------------------------------- figure

    private static function circle(float $x, float $y, float $r, string $fill = self::WHITE): array
    {
        return ['t' => 'c', 'x' => $x, 'y' => $y, 'r' => $r, 'f' => $fill];
    }

    private static function poly(array $points, string $fill = self::WHITE, float $stroke = 0): array
    {
        return ['t' => 'p', 'p' => \array_map(static fn($v) => \round($v, 2), $points), 'f' => $fill, 's' => $stroke];
    }

    private static function rect(float $x, float $y, float $w, float $h, string $fill = self::WHITE): array
    {
        return self::poly([$x, $y, $x + $w, $y, $x + $w, $y + $h, $x, $y + $h], $fill);
    }

    private static function outlined(array $points): array
    {
        return [self::poly($points, self::WHITE, self::BORDER), self::poly($points, 'c')];
    }

    /** Goccia con la punta sull'origine e un simbolo nella testa. */
    private static function pin(array $symbol): array
    {
        // La punta e' formata dalle due tangenti alla testa.
        $open   = \acos(self::HEAD_R / -self::HEAD_Y);
        $points = [0, 0];
        $steps  = 40;
        for ($i = 0; $i <= $steps; $i++) {
            $a = M_PI / 2 + $open + (2 * M_PI - 2 * $open) * $i / $steps;
            $points[] = self::HEAD_R * \cos($a);
            $points[] = self::HEAD_Y + self::HEAD_R * \sin($a);
        }
        return \array_merge(self::outlined($points), $symbol);
    }

    private static function star(float $x, float $y, float $r): array
    {
        $points = [];
        for ($i = 0; $i < 10; $i++) {
            $a = -M_PI / 2 + $i * M_PI / 5;
            $q = $i % 2 === 0 ? $r : $r * 0.45;
            $points[] = $x + $q * \cos($a);
            $points[] = $y + $q * \sin($a);
        }
        return $points;
    }

    private static function heart(float $x, float $y, float $r): array
    {
        $points = [];
        for ($i = 0; $i < 48; $i++) {
            $a = 2 * M_PI * $i / 48;
            $points[] = $x + $r * \sin($a) ** 3;
            $points[] = $y - $r / 16 * (13 * \cos($a) - 5 * \cos(2 * $a) - 2 * \cos(3 * $a) - \cos(4 * $a) + 2.5);
        }
        return $points;
    }

    /** Occhiello della P: lato sinistro dritto, destro semicircolare. */
    private static function letterD(float $x, float $y, float $w, float $h): array
    {
        $r = $h / 2;
        $points = [$x, $y];
        for ($i = 0; $i <= 16; $i++) {
            $a = -M_PI / 2 + M_PI * $i / 16;
            $points[] = $x + $w - $r + $r * \cos($a);
            $points[] = $y + $r + $r * \sin($a);
        }
        \array_push($points, $x, $y + $h);
        return $points;
    }
}
