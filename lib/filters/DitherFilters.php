<?php
declare(strict_types=1);

if (!defined('STYLIZER_APP')) {
    http_response_code(404);
    exit;
}

/**
 * Filtros de Dithering:
 * - Todos los métodos de mini-postrev: atkinson, floyd, jarvis, stucki, burkes, sierra,
 *   bayer2, bayer4 (ordered), bayer8.
 * - Nuevos métodos: sierra_lite, two_row_sierra, bayer16, halftone_cluster, random, threshold.
 * - Extras combinables: escaneo serpentino (boustrophedon), fuerza del dither, escala de píxel,
 *   y todas las 30+ paletas (incluyendo mono custom, duotono custom y adaptativa).
 */
final class DitherFilters
{
    /**
     * @param array<string, mixed> $params
     */
    public static function apply(\GdImage $src, array $params): \GdImage
    {
        $method      = strtolower((string) ($params['method'] ?? 'atkinson'));
        $paletteName = strtolower((string) ($params['palette'] ?? 'bn'));
        $custom1     = (string) ($params['custom_color'] ?? '#33ff33');
        $custom2     = (string) ($params['custom_color2'] ?? '#ffe699');
        $strength    = max(0.1, min(2.0, (float) ($params['strength'] ?? 1.0)));
        $serpentine  = !empty($params['serpentine']);
        $pixelScale  = max(1, min(12, (int) ($params['pixel_scale'] ?? 1)));

        $origW = imagesx($src);
        $origH = imagesy($src);

        // Pre-escalado opcional para dither de píxeles gruesos (pixel art retro)
        if ($pixelScale > 1) {
            $w = max(1, (int) round($origW / $pixelScale));
            $h = max(1, (int) round($origH / $pixelScale));
            $work = imagecreatetruecolor($w, $h);
            imagecopyresampled($work, $src, 0, 0, 0, 0, $w, $h, $origW, $origH);
        } else {
            $w = $origW;
            $h = $origH;
            $work = imagecreatetruecolor($w, $h);
            imagecopy($work, $src, 0, 0, 0, 0, $w, $h);
        }

        if ($paletteName === 'bn') {
            $result = self::ditherGrayscale($work, $method, $strength, $serpentine);
        } else {
            $palette = Palettes::get($paletteName, $custom1, $custom2, $work);
            $result = self::ditherColor($work, $method, $palette, $strength, $serpentine);
        }
        unset($work);

        if ($pixelScale > 1) {
            $up = imagecreatetruecolor($origW, $origH);
            imagecopyresized($up, $result, 0, 0, 0, 0, $origW, $origH, $w, $h);
            unset($result);
            return $up;
        }

        return $result;
    }

    private static function ditherGrayscale(\GdImage $img, string $method, float $strength, bool $serpentine): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $total = $w * $h;

        // Buffer plano con array PHP nativo (mucho más rápido que SplFixedArray en PHP 8 sin JIT)
        $luma = [];
        for ($y = 0; $y < $h; $y++) {
            $rowOff = $y * $w;
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($img, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $luma[$rowOff + $x] = 0.299 * $r + 0.587 * $g + 0.114 * $b;
            }
        }

        $out = imagecreatetruecolor($w, $h);
        $black = 0x000000;
        $white = 0xFFFFFF;

        if ($method === 'threshold') {
            $cut = (int) round(128 / max(0.25, $strength));
            for ($y = 0; $y < $h; $y++) {
                $rowOff = $y * $w;
                for ($x = 0; $x < $w; $x++) {
                    imagesetpixel($out, $x, $y, $luma[$rowOff + $x] >= $cut ? $white : $black);
                }
            }
            return $out;
        }

        if ($method === 'random') {
            mt_srand(1337);
            for ($y = 0; $y < $h; $y++) {
                $rowOff = $y * $w;
                for ($x = 0; $x < $w; $x++) {
                    $noise = (mt_rand(0, 255) - 127.5) * $strength;
                    imagesetpixel($out, $x, $y, ($luma[$rowOff + $x] + $noise) >= 128 ? $white : $black);
                }
            }
            return $out;
        }

        if (self::isOrdered($method)) {
            $mat = self::orderedMatrix($method);
            $mn = count($mat);
            $mn2 = $mn * $mn;
            for ($y = 0; $y < $h; $y++) {
                $rowOff = $y * $w;
                $mRow = $mat[$y % $mn];
                for ($x = 0; $x < $w; $x++) {
                    $t = (($mRow[$x % $mn] + 0.5) / $mn2 - 0.5) * 255.0 * $strength;
                    imagesetpixel($out, $x, $y, ($luma[$rowOff + $x] + $t) >= 128.0 ? $white : $black);
                }
            }
            return $out;
        }

        // Difusión de error
        $k = self::diffusionKernel($method);
        $div = $k['div'];
        $weights = $k['weights'];
        $scaleErr = $strength / $div;

        for ($y = 0; $y < $h; $y++) {
            $rowOff = $y * $w;
            $rev = $serpentine && (($y & 1) === 1);
            $xStart = $rev ? $w - 1 : 0;
            $xEnd   = $rev ? -1 : $w;
            $xStep  = $rev ? -1 : 1;

            for ($x = $xStart; $x !== $xEnd; $x += $xStep) {
                $old = $luma[$rowOff + $x];
                if ($old >= 128.0) {
                    $new = 255.0;
                    imagesetpixel($out, $x, $y, $white);
                } else {
                    $new = 0.0;
                    imagesetpixel($out, $x, $y, $black);
                }
                $err = ($old - $new) * $scaleErr;
                foreach ($weights as $p) {
                    $nx = $x + ($rev ? -$p[0] : $p[0]);
                    $ny = $y + $p[1];
                    if ($nx >= 0 && $nx < $w && $ny >= 0 && $ny < $h) {
                        $idx = $ny * $w + $nx;
                        $luma[$idx] = $luma[$idx] + $err * $p[2];
                    }
                }
            }
        }

        return $out;
    }

    /**
     * @param array<int, array{0:int,1:int,2:int}> $palette
     */
    private static function ditherColor(\GdImage $img, string $method, array $palette, float $strength, bool $serpentine): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $total = $w * $h;

        $rBuf = [];
        $gBuf = [];
        $bBuf = [];

        for ($y = 0; $y < $h; $y++) {
            $rowOff = $y * $w;
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($img, $x, $y);
                $idx = $rowOff + $x;
                $rBuf[$idx] = (float) (($rgb >> 16) & 0xFF);
                $gBuf[$idx] = (float) (($rgb >> 8) & 0xFF);
                $bBuf[$idx] = (float) ($rgb & 0xFF);
            }
        }

        $out = imagecreatetruecolor($w, $h);
        $packed = [];
        $pCount = count($palette);
        $pR = []; $pG = []; $pB = [];
        foreach ($palette as $i => $c) {
            $packed[$i] = ($c[0] << 16) | ($c[1] << 8) | $c[2];
            $pR[$i] = $c[0];
            $pG[$i] = $c[1];
            $pB[$i] = $c[2];
        }

        // Caché rápida cuantizada a 5 bits/canal (32x32x32) sin overhead de closure
        $cache = [];

        if ($method === 'threshold') {
            for ($y = 0; $y < $h; $y++) {
                $rowOff = $y * $w;
                for ($x = 0; $x < $w; $x++) {
                    $i = $rowOff + $x;
                    $ri = (int) $rBuf[$i]; $gi = (int) $gBuf[$i]; $bi = (int) $bBuf[$i];
                    $key = (($ri >> 3) << 10) | (($gi >> 3) << 5) | ($bi >> 3);
                    if (!isset($cache[$key])) {
                        $best = 0; $bestD = PHP_FLOAT_MAX;
                        for ($p = 0; $p < $pCount; $p++) {
                            $dr = $ri - $pR[$p]; $dg = $gi - $pG[$p]; $db = $bi - $pB[$p];
                            $d = 0.299 * $dr * $dr + 0.587 * $dg * $dg + 0.114 * $db * $db;
                            if ($d < $bestD) { $bestD = $d; $best = $p; }
                        }
                        $cache[$key] = $best;
                    }
                    imagesetpixel($out, $x, $y, $packed[$cache[$key]]);
                }
            }
            return $out;
        }

        if ($method === 'random') {
            mt_srand(1337);
            $amp = 96.0 * $strength;
            for ($y = 0; $y < $h; $y++) {
                $rowOff = $y * $w;
                for ($x = 0; $x < $w; $x++) {
                    $i = $rowOff + $x;
                    $t = (mt_rand(0, 1000) / 1000.0 - 0.5) * $amp;
                    $ri = (int) ($rBuf[$i] + $t); if ($ri < 0) $ri = 0; elseif ($ri > 255) $ri = 255;
                    $gi = (int) ($gBuf[$i] + $t); if ($gi < 0) $gi = 0; elseif ($gi > 255) $gi = 255;
                    $bi = (int) ($bBuf[$i] + $t); if ($bi < 0) $bi = 0; elseif ($bi > 255) $bi = 255;
                    $key = (($ri >> 3) << 10) | (($gi >> 3) << 5) | ($bi >> 3);
                    if (!isset($cache[$key])) {
                        $best = 0; $bestD = PHP_FLOAT_MAX;
                        for ($p = 0; $p < $pCount; $p++) {
                            $dr = $ri - $pR[$p]; $dg = $gi - $pG[$p]; $db = $bi - $pB[$p];
                            $d = 0.299 * $dr * $dr + 0.587 * $dg * $dg + 0.114 * $db * $db;
                            if ($d < $bestD) { $bestD = $d; $best = $p; }
                        }
                        $cache[$key] = $best;
                    }
                    imagesetpixel($out, $x, $y, $packed[$cache[$key]]);
                }
            }
            return $out;
        }

        if (self::isOrdered($method)) {
            $mat = self::orderedMatrix($method);
            $mn = count($mat);
            $mn2 = $mn * $mn;
            $amp = 96.0 * $strength;
            for ($y = 0; $y < $h; $y++) {
                $rowOff = $y * $w;
                $mRow = $mat[$y % $mn];
                for ($x = 0; $x < $w; $x++) {
                    $i = $rowOff + $x;
                    $t = (($mRow[$x % $mn] + 0.5) / $mn2 - 0.5) * $amp;
                    $ri = (int) ($rBuf[$i] + $t); if ($ri < 0) $ri = 0; elseif ($ri > 255) $ri = 255;
                    $gi = (int) ($gBuf[$i] + $t); if ($gi < 0) $gi = 0; elseif ($gi > 255) $gi = 255;
                    $bi = (int) ($bBuf[$i] + $t); if ($bi < 0) $bi = 0; elseif ($bi > 255) $bi = 255;
                    $key = (($ri >> 3) << 10) | (($gi >> 3) << 5) | ($bi >> 3);
                    if (!isset($cache[$key])) {
                        $best = 0; $bestD = PHP_FLOAT_MAX;
                        for ($p = 0; $p < $pCount; $p++) {
                            $dr = $ri - $pR[$p]; $dg = $gi - $pG[$p]; $db = $bi - $pB[$p];
                            $d = 0.299 * $dr * $dr + 0.587 * $dg * $dg + 0.114 * $db * $db;
                            if ($d < $bestD) { $bestD = $d; $best = $p; }
                        }
                        $cache[$key] = $best;
                    }
                    imagesetpixel($out, $x, $y, $packed[$cache[$key]]);
                }
            }
            return $out;
        }

        // Difusión de error por canal RGB
        $k = self::diffusionKernel($method);
        $div = $k['div'];
        $weights = $k['weights'];
        $scaleErr = $strength / $div;

        for ($y = 0; $y < $h; $y++) {
            $rowOff = $y * $w;
            $rev = $serpentine && (($y & 1) === 1);
            $xStart = $rev ? $w - 1 : 0;
            $xEnd   = $rev ? -1 : $w;
            $xStep  = $rev ? -1 : 1;

            for ($x = $xStart; $x !== $xEnd; $x += $xStep) {
                $i = $rowOff + $x;
                $or = $rBuf[$i]; if ($or < 0.0) $or = 0.0; elseif ($or > 255.0) $or = 255.0;
                $og = $gBuf[$i]; if ($og < 0.0) $og = 0.0; elseif ($og > 255.0) $og = 255.0;
                $ob = $bBuf[$i]; if ($ob < 0.0) $ob = 0.0; elseif ($ob > 255.0) $ob = 255.0;

                $ri = (int) $or; $gi = (int) $og; $bi = (int) $ob;
                $key = (($ri >> 3) << 10) | (($gi >> 3) << 5) | ($bi >> 3);
                if (!isset($cache[$key])) {
                    $best = 0; $bestD = PHP_FLOAT_MAX;
                    for ($p = 0; $p < $pCount; $p++) {
                        $dr = $ri - $pR[$p]; $dg = $gi - $pG[$p]; $db = $bi - $pB[$p];
                        $d = 0.299 * $dr * $dr + 0.587 * $dg * $dg + 0.114 * $db * $db;
                        if ($d < $bestD) { $bestD = $d; $best = $p; }
                    }
                    $cache[$key] = $best;
                }
                $pi = $cache[$key];
                imagesetpixel($out, $x, $y, $packed[$pi]);

                $er = ($or - $pR[$pi]) * $scaleErr;
                $eg = ($og - $pG[$pi]) * $scaleErr;
                $eb = ($ob - $pB[$pi]) * $scaleErr;

                foreach ($weights as $p) {
                    $vx = $x + ($rev ? -$p[0] : $p[0]);
                    $vy = $y + $p[1];
                    if ($vx >= 0 && $vx < $w && $vy >= 0 && $vy < $h) {
                        $ni = $vy * $w + $vx;
                        $pw = $p[2];
                        $rBuf[$ni] += $er * $pw;
                        $gBuf[$ni] += $eg * $pw;
                        $bBuf[$ni] += $eb * $pw;
                    }
                }
            }
        }

        return $out;
    }

    private static function isOrdered(string $method): bool
    {
        return in_array($method, ['ordered', 'bayer2', 'bayer4', 'bayer8', 'bayer16', 'halftone_cluster'], true);
    }

    /**
     * @return array<int, array<int, int>>
     */
    private static function orderedMatrix(string $method): array
    {
        if ($method === 'bayer2') {
            return [
                [0, 2],
                [3, 1],
            ];
        }
        if ($method === 'halftone_cluster') {
            return [
                [12, 5, 6, 13],
                [4,  0, 1,  7],
                [11, 3, 2,  8],
                [15, 10, 9, 14],
            ];
        }
        if ($method === 'bayer8') {
            return self::generateBayer(8);
        }
        if ($method === 'bayer16') {
            return self::generateBayer(16);
        }
        return self::generateBayer(4);
    }

    /**
     * Genera matriz de Bayer recursiva para potencias de 2 (2, 4, 8, 16).
     * @return array<int, array<int, int>>
     */
    private static function generateBayer(int $n): array
    {
        if ($n <= 2) {
            return [[0, 2], [3, 1]];
        }
        $half = intdiv($n, 2);
        $sub = self::generateBayer($half);
        $mat = array_fill(0, $n, array_fill(0, $n, 0));
        for ($y = 0; $y < $half; $y++) {
            for ($x = 0; $x < $half; $x++) {
                $v = $sub[$y][$x] * 4;
                $mat[$y][$x]                 = $v;
                $mat[$y][$x + $half]         = $v + 2;
                $mat[$y + $half][$x]         = $v + 3;
                $mat[$y + $half][$x + $half] = $v + 1;
            }
        }
        return $mat;
    }

    /**
     * @return array{div:float, weights:array<int, array{0:int,1:int,2:int}>}
     */
    private static function diffusionKernel(string $method): array
    {
        return match ($method) {
            'floyd', 'floyd-steinberg', 'fs' => [
                'div' => 16.0,
                'weights' => [
                    [1, 0, 7],
                    [-1, 1, 3], [0, 1, 5], [1, 1, 1],
                ],
            ],
            'jarvis' => [
                'div' => 48.0,
                'weights' => [
                    [1, 0, 7], [2, 0, 5],
                    [-2, 1, 3], [-1, 1, 5], [0, 1, 7], [1, 1, 5], [2, 1, 3],
                    [-2, 2, 1], [-1, 2, 3], [0, 2, 5], [1, 2, 3], [2, 2, 1],
                ],
            ],
            'stucki' => [
                'div' => 42.0,
                'weights' => [
                    [1, 0, 8], [2, 0, 4],
                    [-2, 1, 2], [-1, 1, 4], [0, 1, 8], [1, 1, 4], [2, 1, 2],
                    [-2, 2, 1], [-1, 2, 2], [0, 2, 4], [1, 2, 2], [2, 2, 1],
                ],
            ],
            'burkes' => [
                'div' => 32.0,
                'weights' => [
                    [1, 0, 8], [2, 0, 4],
                    [-2, 1, 2], [-1, 1, 4], [0, 1, 8], [1, 1, 4], [2, 1, 2],
                ],
            ],
            'sierra' => [
                'div' => 32.0,
                'weights' => [
                    [1, 0, 5], [2, 0, 3],
                    [-2, 1, 2], [-1, 1, 4], [0, 1, 5], [1, 1, 4], [2, 1, 2],
                    [-1, 2, 2], [0, 2, 3], [1, 2, 2],
                ],
            ],
            'two_row_sierra' => [
                'div' => 16.0,
                'weights' => [
                    [1, 0, 4], [2, 0, 3],
                    [-2, 1, 1], [-1, 1, 2], [0, 1, 3], [1, 1, 2], [2, 1, 1],
                ],
            ],
            'sierra_lite' => [
                'div' => 4.0,
                'weights' => [
                    [1, 0, 2],
                    [-1, 1, 1], [0, 1, 1],
                ],
            ],
            default => [ // atkinson
                'div' => 8.0,
                'weights' => [
                    [1, 0, 1], [2, 0, 1],
                    [-1, 1, 1], [0, 1, 1], [1, 1, 1],
                    [0, 2, 1],
                ],
            ],
        };
    }
}
