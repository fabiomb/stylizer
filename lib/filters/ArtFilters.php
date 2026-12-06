<?php
declare(strict_types=1);

if (!defined('STYLIZER_APP')) {
    http_response_code(404);
    exit;
}

/**
 * Filtros Artísticos, Ópticos, de Color y Marcos:
 * - Duotono / Mapa de Gradiente (2 o 3 colores, presets + custom)
 * - Cámara Térmica / Thermal FLIR (Ironbow, Rainbow, White-Hot, Arctic, Lava + HUD opcional)
 * - Visión Nocturna / Night Vision (fósforo NVG, ruido, scanlines, máscara binocular)
 * - Posterize & Solarize (bandas planas + curva Sabattier)
 * - Pintura al Óleo / Kuwahara (pinceladas suavizadas por cuadrantes)
 * - Vitral / Stained Glass Voronoi (celdas Voronoi + plomo oscuro opcional)
 * - Caleidoscopio / Espejo (espejos H/V, 4-way quad, radial 6x y 8x)
 * - Bordes Neón / Neon Edges (Sobel brillante sobre negro o tinta sobre blanco)
 * - Color Splash / Sin City (color selectivo por tono sobre B/N dramático)
 * - Ajustes / Color Grading (brillo, contraste, saturación, gamma, temperatura, hue, nitidez, viñeta, invertir)
 * - Marcos Retro (Polaroid con texto, Tira 35mm con perforaciones, Bisel CRT, Borde Pixel)
 */
final class ArtFilters
{
    /**
     * Duotono / Mapa de gradiente suave.
     * @param array<string, mixed> $params
     */
    public static function duotone(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $preset   = strtolower((string) ($params['preset'] ?? 'cyberpunk'));
        $darkHex  = (string) ($params['dark_color'] ?? '#160b3b');
        $lightHex = (string) ($params['light_color'] ?? '#ff48b0');
        $contrast = max(0.5, min(2.0, (float) ($params['contrast'] ?? 1.1)));

        $presets = [
            'cyberpunk' => [[14, 6, 40],   [255, 0, 128], [0, 245, 255]],
            'spotify'   => [[18, 22, 68],  [245, 58, 120],[255, 215, 70]],
            'matrix'    => [[0, 8, 2],     [12, 110, 32], [115, 255, 115]],
            'infrared'  => [[18, 8, 42],   [195, 22, 74], [255, 232, 198]],
            'sunset'    => [[26, 12, 54],  [216, 62, 68], [255, 218, 112]],
            'ocean'     => [[6, 20, 46],   [16, 122, 152],[196, 246, 245]],
            'sepia'     => [[24, 14, 8],   [128, 86, 52], [244, 224, 192]],
            'noir'      => [[8, 10, 14],   [108, 114, 124],[248, 248, 250]],
            'acid'      => [[16, 8, 38],   [152, 24, 215],[196, 255, 42]],
            'gold'      => [[18, 12, 8],   [176, 118, 24],[255, 236, 158]],
        ];

        $lut = [];
        if ($preset === 'custom' || !isset($presets[$preset])) {
            $c0 = Palettes::hexToRgb($darkHex, [22, 11, 59]);
            $c2 = Palettes::hexToRgb($lightHex, [255, 72, 176]);
            for ($v = 0; $v < 256; $v++) {
                $t = max(0.0, min(1.0, (($v / 255.0) - 0.5) * $contrast + 0.5));
                $r = (int) round($c0[0] + ($c2[0] - $c0[0]) * $t);
                $g = (int) round($c0[1] + ($c2[1] - $c0[1]) * $t);
                $b = (int) round($c0[2] + ($c2[2] - $c0[2]) * $t);
                $lut[$v] = ($r << 16) | ($g << 8) | $b;
            }
        } else {
            [$c0, $c1, $c2] = $presets[$preset];
            for ($v = 0; $v < 256; $v++) {
                $t = max(0.0, min(1.0, (($v / 255.0) - 0.5) * $contrast + 0.5));
                if ($t < 0.5) {
                    $k = $t * 2.0;
                    $r = (int) round($c0[0] + ($c1[0] - $c0[0]) * $k);
                    $g = (int) round($c0[1] + ($c1[1] - $c0[1]) * $k);
                    $b = (int) round($c0[2] + ($c1[2] - $c0[2]) * $k);
                } else {
                    $k = ($t - 0.5) * 2.0;
                    $r = (int) round($c1[0] + ($c2[0] - $c1[0]) * $k);
                    $g = (int) round($c1[1] + ($c2[1] - $c1[1]) * $k);
                    $b = (int) round($c1[2] + ($c2[2] - $c1[2]) * $k);
                }
                $lut[$v] = ($r << 16) | ($g << 8) | $b;
            }
        }

        $out = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($src, $x, $y);
                $l = (int) (0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF));
                imagesetpixel($out, $x, $y, $lut[$l]);
            }
        }
        return $out;
    }

    /**
     * Cámara Térmica FLIR / Termografía.
     * @param array<string, mixed> $params
     */
    public static function thermal(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $palette = strtolower((string) ($params['palette'] ?? 'ironbow'));
        $hud     = !empty($params['hud']);
        $invert  = !empty($params['invert']);

        $stopsMap = [
            'ironbow'   => [[0, 0, 20], [50, 0, 120], [160, 12, 130], [235, 95, 10], [255, 225, 30], [255, 255, 245]],
            'rainbow'   => [[0, 0, 80], [0, 120, 255], [0, 235, 140], [245, 235, 20], [255, 65, 10], [255, 245, 245]],
            'arctic'    => [[8, 12, 34], [20, 72, 148], [46, 178, 224], [190, 242, 248], [255, 190, 95], [255, 80, 20]],
            'lava'      => [[10, 0, 0], [95, 0, 12], [195, 25, 5], [250, 135, 10], [255, 245, 140]],
            'white_hot' => [[8, 10, 14], [70, 74, 82], [160, 165, 172], [250, 252, 255]],
        ];
        $stops = $stopsMap[$palette] ?? $stopsMap['ironbow'];
        $nStops = count($stops) - 1;

        $lut = [];
        for ($v = 0; $v < 256; $v++) {
            $t = ($invert ? (255 - $v) : $v) / 255.0;
            $pos = $t * $nStops;
            $idx = min($nStops - 1, (int) floor($pos));
            $frac = $pos - $idx;
            $c0 = $stops[$idx];
            $c1 = $stops[$idx + 1];
            $r = (int) round($c0[0] + ($c1[0] - $c0[0]) * $frac);
            $g = (int) round($c0[1] + ($c1[1] - $c0[1]) * $frac);
            $b = (int) round($c0[2] + ($c1[2] - $c0[2]) * $frac);
            $lut[$v] = ($r << 16) | ($g << 8) | $b;
        }

        $out = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($src, $x, $y);
                $l = (int) (0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF));
                imagesetpixel($out, $x, $y, $lut[$l]);
            }
        }

        // HUD FLIR opcional: retícula central + barra de temperatura lateral
        if ($hud && $w >= 180 && $h >= 120) {
            $white = imagecolorallocate($out, 245, 250, 255);
            $dark  = imagecolorallocate($out, 15, 15, 20);
            $cx = intdiv($w, 2);
            $cy = intdiv($h, 2);
            $sz = max(10, (int) round(min($w, $h) * 0.04));

            imageline($out, $cx - $sz, $cy, $cx - 4, $cy, $white);
            imageline($out, $cx + 4, $cy, $cx + $sz, $cy, $white);
            imageline($out, $cx, $cy - $sz, $cx, $cy - 4, $white);
            imageline($out, $cx, $cy + 4, $cx, $cy + $sz, $white);
            imageellipse($out, $cx, $cy, $sz, $sz, $white);

            // Barra de escala a la derecha
            $barW = max(10, (int) round($w * 0.025));
            $barH = (int) round($h * 0.55);
            $bx = $w - $barW - 14;
            $by = intdiv($h - $barH, 2);
            imagerectangle($out, $bx - 1, $by - 1, $bx + $barW + 1, $by + $barH + 1, $white);
            for ($i = 0; $i < $barH; $i++) {
                $lv = 255 - (int) round(($i / max(1, $barH - 1)) * 255);
                imageline($out, $bx, $by + $i, $bx + $barW, $by + $i, $lut[$lv]);
            }
            imagestring($out, 2, $bx - 12, $by - 16, '38.4C', $white);
            imagestring($out, 2, $bx - 12, $by + $barH + 4, '14.2C', $white);
            imagestring($out, 2, 12, 12, 'THERM-CAM // ' . strtoupper($palette), $dark);
            imagestring($out, 2, 11, 11, 'THERM-CAM // ' . strtoupper($palette), $white);
        }

        return $out;
    }

    /**
     * Visión Nocturna (NVG).
     * @param array<string, mixed> $params
     */
    public static function nightVision(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $gain      = max(0.8, min(2.5, (float) ($params['gain'] ?? 1.45)));
        $noise     = max(0.0, min(1.0, (float) ($params['noise'] ?? 0.35)));
        $scanlines = max(0.0, min(0.8, (float) ($params['scanlines'] ?? 0.25)));
        $binocular = !empty($params['binocular']);

        $out = imagecreatetruecolor($w, $h);
        mt_srand(777);

        $cx = $w / 2.0;
        $cy = $h / 2.0;
        $rMax = min($w, $h) * 0.48;
        $noiseAmp = (int) round($noise * 70);

        for ($y = 0; $y < $h; $y++) {
            $scanMul = (($y % 3) === 0) ? (1.0 - $scanlines) : 1.0;
            $dy = $y - $cy;
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($src, $x, $y);
                $l = (0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF));

                // Amplificación no lineal (levanta sombras)
                $v = pow(min(1.0, ($l / 255.0) * $gain), 0.78) * 255.0;
                if ($noiseAmp > 0) {
                    $v += mt_rand(-$noiseAmp, $noiseAmp);
                }

                // Viñeta circular / binocular
                $vf = 1.0;
                if ($binocular) {
                    $c1x = $w * 0.34;
                    $c2x = $w * 0.66;
                    $d1 = sqrt(($x - $c1x) * ($x - $c1x) + $dy * $dy) / ($rMax * 0.85);
                    $d2 = sqrt(($x - $c2x) * ($x - $c2x) + $dy * $dy) / ($rMax * 0.85);
                    $d = min($d1, $d2);
                    if ($d > 1.0) {
                        $vf = 0.0;
                    } elseif ($d > 0.82) {
                        $vf = (1.0 - $d) / 0.18;
                    }
                } else {
                    $dx = $x - $cx;
                    $d = sqrt($dx * $dx + $dy * $dy) / ($rMax * 1.35);
                    $vf = max(0.05, 1.0 - $d * $d * 0.65);
                }

                $v = max(0.0, min(255.0, $v * $scanMul * $vf));
                $r = (int) ($v * 0.16);
                $g = (int) $v;
                $b = (int) ($v * 0.22);
                // Luces muy intensas saturan hacia blanco verdoso
                if ($v > 215) {
                    $over = ($v - 215) * 3.5;
                    $r = min(255, (int) ($r + $over));
                    $b = min(255, (int) ($b + $over));
                }

                imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
            }
        }

        return $out;
    }

    /**
     * Posterize y Solarize (efecto Sabattier).
     * @param array<string, mixed> $params
     */
    public static function posterize(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $levels   = max(2, min(16, (int) ($params['levels'] ?? 5)));
        $solarize = !empty($params['solarize']);
        $solTh    = max(32, min(224, (int) ($params['solarize_threshold'] ?? 128)));
        $invert   = !empty($params['invert']);

        $step = 255.0 / ($levels - 1);
        $lut = [];
        for ($v = 0; $v < 256; $v++) {
            $val = $v;
            if ($solarize && $val >= $solTh) {
                $val = 255 - $val;
            }
            $val = (int) round(round($val / $step) * $step);
            if ($invert) {
                $val = 255 - $val;
            }
            $lut[$v] = max(0, min(255, $val));
        }

        $out = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($src, $x, $y);
                $r = $lut[($rgb >> 16) & 0xFF];
                $g = $lut[($rgb >> 8) & 0xFF];
                $b = $lut[$rgb & 0xFF];
                imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
            }
        }
        return $out;
    }

    /**
     * Pintura al Óleo (Kuwahara O(1) por píxel usando tablas integrales / summed-area tables).
     * @param array<string, mixed> $params
     */
    public static function oilPaint(\GdImage $src, array $params): \GdImage
    {
        $origW = imagesx($src);
        $origH = imagesy($src);

        $radius = max(1, min(6, (int) ($params['radius'] ?? 3)));
        $levels = max(4, min(32, (int) ($params['levels'] ?? 12)));

        // Trabajamos hasta 640px y reescalamos suavemente si la imagen es mayor
        $maxWork = 640;
        $scale = ($origW > $maxWork) ? ($maxWork / $origW) : 1.0;
        $w = max(16, (int) round($origW * $scale));
        $h = max(16, (int) round($origH * $scale));

        if ($scale < 1.0) {
            $work = imagecreatetruecolor($w, $h);
            imagecopyresampled($work, $src, 0, 0, 0, 0, $w, $h, $origW, $origH);
        } else {
            $work = $src;
        }

        // Construir tablas integrales (1-indexed con fila/col 0 en cero) para R, G, B, L y L^2
        $stride = $w + 1;
        $total = ($h + 1) * $stride;
        $satR  = array_fill(0, $total, 0);
        $satG  = array_fill(0, $total, 0);
        $satB  = array_fill(0, $total, 0);
        $satL  = array_fill(0, $total, 0);
        $satL2 = array_fill(0, $total, 0);

        for ($y = 0; $y < $h; $y++) {
            $rowCur = ($y + 1) * $stride;
            $rowPrev = $y * $stride;
            $accR = 0; $accG = 0; $accB = 0; $accL = 0; $accL2 = 0;
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($work, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $l = (int) (0.299 * $r + 0.587 * $g + 0.114 * $b);

                $accR += $r; $accG += $g; $accB += $b;
                $accL += $l; $accL2 += $l * $l;

                $i = $rowCur + $x + 1;
                $up = $rowPrev + $x + 1;
                $satR[$i]  = $satR[$up]  + $accR;
                $satG[$i]  = $satG[$up]  + $accG;
                $satB[$i]  = $satB[$up]  + $accB;
                $satL[$i]  = $satL[$up]  + $accL;
                $satL2[$i] = $satL2[$up] + $accL2;
            }
        }

        // Factor opcional de cuantización suave controlada por $levels
        $qStep = ($levels < 20) ? (255.0 / max(3, $levels)) : 0.0;
        $paint = imagecreatetruecolor($w, $h);
        $rad = $radius + 1; // radio efectivo visual equivalente

        for ($y = 0; $y < $h; $y++) {
            $yMin = max(0, $y - $rad);
            $yMax = min($h - 1, $y + $rad);
            for ($x = 0; $x < $w; $x++) {
                $xMin = max(0, $x - $rad);
                $xMax = min($w - 1, $x + $rad);

                // 4 cuadrantes Kuwahara: TL, TR, BL, BR en O(1) cada uno
                $bestVar = PHP_FLOAT_MAX;
                $bestR = 0; $bestG = 0; $bestB = 0;

                $quads = [
                    [$xMin, $yMin, $x,    $y],
                    [$x,    $yMin, $xMax, $y],
                    [$xMin, $y,    $x,    $yMax],
                    [$x,    $y,    $xMax, $yMax],
                ];

                for ($q = 0; $q < 4; $q++) {
                    $qx0 = $quads[$q][0]; $qy0 = $quads[$q][1];
                    $qx1 = $quads[$q][2] + 1; $qy1 = $quads[$q][3] + 1;
                    $cnt = ($qx1 - $qx0) * ($qy1 - $qy0);
                    $a = $qy0 * $stride + $qx0;
                    $bIdx = $qy0 * $stride + $qx1;
                    $cIdx = $qy1 * $stride + $qx0;
                    $dIdx = $qy1 * $stride + $qx1;

                    $sumL  = $satL[$dIdx]  - $satL[$bIdx]  - $satL[$cIdx]  + $satL[$a];
                    $sumL2 = $satL2[$dIdx] - $satL2[$bIdx] - $satL2[$cIdx] + $satL2[$a];
                    $meanL = $sumL / $cnt;
                    $var = ($sumL2 / $cnt) - ($meanL * $meanL);

                    if ($var < $bestVar) {
                        $bestVar = $var;
                        $bestR = (int) (($satR[$dIdx] - $satR[$bIdx] - $satR[$cIdx] + $satR[$a]) / $cnt);
                        $bestG = (int) (($satG[$dIdx] - $satG[$bIdx] - $satG[$cIdx] + $satG[$a]) / $cnt);
                        $bestB = (int) (($satB[$dIdx] - $satB[$bIdx] - $satB[$cIdx] + $satB[$a]) / $cnt);
                    }
                }

                if ($qStep > 0.0) {
                    $bestR = (int) round(round($bestR / $qStep) * $qStep);
                    $bestG = (int) round(round($bestG / $qStep) * $qStep);
                    $bestB = (int) round(round($bestB / $qStep) * $qStep);
                    if ($bestR > 255) $bestR = 255;
                    if ($bestG > 255) $bestG = 255;
                    if ($bestB > 255) $bestB = 255;
                }

                imagesetpixel($paint, $x, $y, ($bestR << 16) | ($bestG << 8) | $bestB);
            }
        }

        if ($scale < 1.0) {
            $out = imagecreatetruecolor($origW, $origH);
            imagecopyresampled($out, $paint, 0, 0, 0, 0, $origW, $origH, $w, $h);
            unset($work, $paint);
            return $out;
        }

        return $paint;
    }

    /**
     * Vitral / Mosaico Voronoi con bordes de plomo opcionales.
     * @param array<string, mixed> $params
     */
    public static function stainedGlass(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $cellSize = max(8, min(64, (int) ($params['cell_size'] ?? 22)));
        $border   = max(0.0, min(4.0, (float) ($params['border'] ?? 1.4)));
        $jitter   = max(0.0, min(0.95, (float) ($params['jitter'] ?? 0.78)));
        $borderRgb= Palettes::hexToRgb((string) ($params['border_color'] ?? '#141418'), [20, 20, 24]);
        $borderCol= ($borderRgb[0] << 16) | ($borderRgb[1] << 8) | $borderRgb[2];

        mt_srand(9001);

        $cols = (int) ceil($w / $cellSize);
        $rows = (int) ceil($h / $cellSize);

        $sxArr = [];
        $syArr = [];
        $colArr = [];

        for ($gy = 0; $gy < $rows; $gy++) {
            for ($gx = 0; $gx < $cols; $gx++) {
                $ci = $gy * $cols + $gx;
                $ox = (mt_rand(0, 1000) / 1000.0 - 0.5) * $cellSize * $jitter;
                $oy = (mt_rand(0, 1000) / 1000.0 - 0.5) * $cellSize * $jitter;
                $px = min($w - 1, max(0, (int) round(($gx + 0.5) * $cellSize + $ox)));
                $py = min($h - 1, max(0, (int) round(($gy + 0.5) * $cellSize + $oy)));
                $sxArr[$ci] = $px;
                $syArr[$ci] = $py;
                $colArr[$ci] = imagecolorat($src, $px, $py) & 0xFFFFFF;
            }
        }

        $out = imagecreatetruecolor($w, $h);
        $borderTh = $border * $cellSize * 0.14;
        $hasBorder = ($border > 0.0);

        for ($y = 0; $y < $h; $y++) {
            $gy = intdiv($y, $cellSize);
            $gy0 = $gy > 0 ? $gy - 1 : 0;
            $gy1 = $gy < $rows - 1 ? $gy + 1 : $rows - 1;

            for ($x = 0; $x < $w; $x++) {
                $gx = intdiv($x, $cellSize);
                $gx0 = $gx > 0 ? $gx - 1 : 0;
                $gx1 = $gx < $cols - 1 ? $gx + 1 : $cols - 1;

                $d1 = 1e12;
                $d2 = 1e12;
                $best = 0;

                for ($ny = $gy0; $ny <= $gy1; $ny++) {
                    $rowOff = $ny * $cols;
                    for ($nx = $gx0; $nx <= $gx1; $nx++) {
                        $ci = $rowOff + $nx;
                        $dx = $x - $sxArr[$ci];
                        $dy = $y - $syArr[$ci];
                        $d = $dx * $dx + $dy * $dy;
                        if ($d < $d1) {
                            $d2 = $d1;
                            $d1 = $d;
                            $best = $ci;
                        } elseif ($d < $d2) {
                            $d2 = $d;
                        }
                    }
                }

                if ($hasBorder && (sqrt($d2) - sqrt($d1)) < $borderTh) {
                    imagesetpixel($out, $x, $y, $borderCol);
                } else {
                    imagesetpixel($out, $x, $y, $colArr[$best]);
                }
            }
        }

        return $out;
    }

    /**
     * Caleidoscopio y espejos geométricos.
     * @param array<string, mixed> $params
     */
    public static function kaleidoscope(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $mode = strtolower((string) ($params['mode'] ?? 'radial_6'));
        $angleOff = deg2rad((float) ($params['rotation'] ?? 0));

        $out = imagecreatetruecolor($w, $h);

        if ($mode === 'mirror_h') {
            $half = intdiv($w, 2);
            for ($y = 0; $y < $h; $y++) {
                for ($x = 0; $x < $w; $x++) {
                    $sx = ($x < $half) ? $x : ($w - 1 - $x);
                    imagesetpixel($out, $x, $y, imagecolorat($src, max(0, min($w - 1, $sx)), $y));
                }
            }
            return $out;
        }

        if ($mode === 'mirror_v') {
            $half = intdiv($h, 2);
            for ($y = 0; $y < $h; $y++) {
                $sy = ($y < $half) ? $y : ($h - 1 - $y);
                for ($x = 0; $x < $w; $x++) {
                    imagesetpixel($out, $x, $y, imagecolorat($src, $x, max(0, min($h - 1, $sy))));
                }
            }
            return $out;
        }

        if ($mode === 'quad') {
            $hw = intdiv($w, 2);
            $hh = intdiv($h, 2);
            for ($y = 0; $y < $h; $y++) {
                $sy = ($y < $hh) ? $y : ($h - 1 - $y);
                for ($x = 0; $x < $w; $x++) {
                    $sx = ($x < $hw) ? $x : ($w - 1 - $x);
                    imagesetpixel($out, $x, $y, imagecolorat($src, max(0, min($w - 1, $sx)), max(0, min($h - 1, $sy))));
                }
            }
            return $out;
        }

        $segments = ($mode === 'radial_8') ? 8 : (($mode === 'radial_12') ? 12 : 6);
        $segAngle = (2.0 * M_PI) / $segments;
        $cx = $w / 2.0;
        $cy = $h / 2.0;

        for ($y = 0; $y < $h; $y++) {
            $dy = $y - $cy;
            for ($x = 0; $x < $w; $x++) {
                $dx = $x - $cx;
                $r = sqrt($dx * $dx + $dy * $dy);
                $theta = atan2($dy, $dx) + M_PI + $angleOff;
                $a = fmod($theta, $segAngle);
                if ($a < 0) $a += $segAngle;
                if ($a > $segAngle * 0.5) {
                    $a = $segAngle - $a;
                }
                $sx = (int) round($cx + $r * cos($a));
                $sy = (int) round($cy + $r * sin($a));
                $sx = max(0, min($w - 1, $sx));
                $sy = max(0, min($h - 1, $sy));
                imagesetpixel($out, $x, $y, imagecolorat($src, $sx, $sy));
            }
        }

        return $out;
    }

    /**
     * Detección de Bordes Neón / Tinta Sobel.
     * @param array<string, mixed> $params
     */
    public static function neonEdges(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $style = strtolower((string) ($params['style'] ?? 'neon_color'));
        $gain  = max(0.4, min(3.0, (float) ($params['gain'] ?? 1.4)));
        $glow  = max(0.0, min(1.0, (float) ($params['glow'] ?? 0.35)));

        $gray = new \SplFixedArray($w * $h);
        for ($y = 0; $y < $h; $y++) {
            $off = $y * $w;
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($src, $x, $y);
                $gray[$off + $x] = (int) (0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF));
            }
        }

        $out = imagecreatetruecolor($w, $h);
        $bgFill = ($style === 'ink_white') ? 0xFFFFFF : 0x05060A;
        imagefilledrectangle($out, 0, 0, $w, $h, $bgFill);

        for ($y = 1; $y < $h - 1; $y++) {
            $off = $y * $w;
            for ($x = 1; $x < $w - 1; $x++) {
                $gx = -$gray[$off - $w + $x - 1] + $gray[$off - $w + $x + 1]
                    - 2 * $gray[$off + $x - 1] + 2 * $gray[$off + $x + 1]
                    - $gray[$off + $w + $x - 1] + $gray[$off + $w + $x + 1];
                $gy = -$gray[$off - $w + $x - 1] - 2 * $gray[$off - $w + $x] - $gray[$off - $w + $x + 1]
                    + $gray[$off + $w + $x - 1] + 2 * $gray[$off + $w + $x] + $gray[$off + $w + $x + 1];
                $mag = min(255.0, (abs($gx) + abs($gy)) * 0.45 * $gain);

                if ($style === 'ink_white') {
                    $v = max(0, min(255, (int) (255.0 - $mag)));
                    imagesetpixel($out, $x, $y, ($v << 16) | ($v << 8) | $v);
                } elseif ($style === 'cyan_magenta') {
                    $t = $x / max(1.0, (float) $w);
                    $f = $mag / 255.0;
                    $r = (int) ((255 * $t) * $f);
                    $g = (int) ((240 * (1.0 - $t)) * $f);
                    $b = (int) (255 * $f);
                    imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
                } elseif ($style === 'matrix_green') {
                    $g = (int) $mag;
                    $r = (int) ($mag * 0.2);
                    $b = (int) ($mag * 0.25);
                    imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
                } else { // neon_color (usa color saturado del píxel)
                    $rgb = imagecolorat($src, $x, $y);
                    $sr = ($rgb >> 16) & 0xFF;
                    $sg = ($rgb >> 8) & 0xFF;
                    $sb = $rgb & 0xFF;
                    $maxC = max(1, $sr, $sg, $sb);
                    $f = $mag / $maxC;
                    $r = min(255, (int) ($sr * $f));
                    $g = min(255, (int) ($sg * $f));
                    $b = min(255, (int) ($sb * $f));
                    imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
                }
            }
        }

        if ($glow > 0.0 && $style !== 'ink_white') {
            $bloom = imagecreatetruecolor($w, $h);
            imagecopy($bloom, $out, 0, 0, 0, 0, $w, $h);
            for ($i = 0; $i < 3; $i++) {
                imagefilter($bloom, IMG_FILTER_GAUSSIAN_BLUR);
            }
            imagecopymerge($out, $bloom, 0, 0, 0, 0, $w, $h, (int) round($glow * 90));
            unset($bloom);
        }

        return $out;
    }

    /**
     * Color Splash / Sin City: blanco y negro dramático excepto un tono elegido.
     * @param array<string, mixed> $params
     */
    public static function colorSplash(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $targetHex = (string) ($params['target_color'] ?? '#e6192e');
        $tolerance = max(8.0, min(90.0, (float) ($params['tolerance'] ?? 32.0)));
        $minSat    = max(0.05, min(0.7, (float) ($params['min_sat'] ?? 0.22)));
        $bwContrast= max(0.8, min(2.0, (float) ($params['bw_contrast'] ?? 1.25)));

        [$tr, $tg, $tb] = Palettes::hexToRgb($targetHex, [230, 25, 46]);
        [$targetHue] = self::rgbToHsv($tr, $tg, $tb);

        $out = imagecreatetruecolor($w, $h);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($src, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                [$hue, $sat] = self::rgbToHsv($r, $g, $b);
                $diff = abs($hue - $targetHue);
                if ($diff > 180.0) {
                    $diff = 360.0 - $diff;
                }

                $l = 0.299 * $r + 0.587 * $g + 0.114 * $b;
                $bw = max(0, min(255, (int) (($l - 128.0) * $bwContrast + 128.0)));

                if ($sat >= $minSat && $diff <= $tolerance) {
                    // Transición suave cerca del borde de tolerancia
                    $keep = 1.0 - max(0.0, ($diff - $tolerance * 0.65) / max(1.0, $tolerance * 0.35));
                    $keep = max(0.0, min(1.0, $keep));
                    // Realzar ligeramente el color conservado
                    $fr = max(0, min(255, (int) ($bw * (1.0 - $keep) + min(255, $r * 1.08) * $keep)));
                    $fg = max(0, min(255, (int) ($bw * (1.0 - $keep) + min(255, $g * 1.08) * $keep)));
                    $fb = max(0, min(255, (int) ($bw * (1.0 - $keep) + min(255, $b * 1.08) * $keep)));
                    imagesetpixel($out, $x, $y, ($fr << 16) | ($fg << 8) | $fb);
                } else {
                    imagesetpixel($out, $x, $y, ($bw << 16) | ($bw << 8) | $bw);
                }
            }
        }

        return $out;
    }

    /**
     * Ajustes / Color Grading combinable (pre o post filtro).
     * @param array<string, mixed> $params
     */
    public static function colorGrade(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $brightness = max(-100, min(100, (int) ($params['brightness'] ?? 0)));
        $contrast   = max(-80, min(80, (int) ($params['contrast'] ?? 0)));
        $saturation = max(0.0, min(2.5, (float) ($params['saturation'] ?? 1.0)));
        $gamma      = max(0.3, min(3.0, (float) ($params['gamma'] ?? 1.0)));
        $temp       = max(-60, min(60, (int) ($params['temperature'] ?? 0)));
        $vignette   = max(0.0, min(1.0, (float) ($params['vignette'] ?? 0.0)));
        $sharpen    = !empty($params['sharpen']);
        $invert     = !empty($params['invert']);

        $out = imagecreatetruecolor($w, $h);
        imagecopy($out, $src, 0, 0, 0, 0, $w, $h);

        if ($sharpen) {
            $matrix = [[-1, -1, -1], [-1, 16, -1], [-1, -1, -1]];
            @imageconvolution($out, $matrix, 8, 0);
        }

        $contrastFactor = pow((100.0 + $contrast) / 100.0, 2);
        $invGamma = 1.0 / $gamma;
        $cx = $w / 2.0;
        $cy = $h / 2.0;
        $rmax2 = $cx * $cx + $cy * $cy;

        // Precalcular gamma LUT
        $gLut = [];
        for ($i = 0; $i < 256; $i++) {
            $gLut[$i] = (int) round(pow($i / 255.0, $invGamma) * 255.0);
        }

        for ($y = 0; $y < $h; $y++) {
            $dy = $y - $cy;
            $dy2 = $dy * $dy;
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($out, $x, $y);
                $r = (float) (($rgb >> 16) & 0xFF);
                $g = (float) (($rgb >> 8) & 0xFF);
                $b = (float) ($rgb & 0xFF);

                // Brillo y temperatura
                $r += $brightness + $temp * 0.85;
                $g += $brightness + $temp * 0.15;
                $b += $brightness - $temp * 0.85;

                // Contraste
                $r = ($r - 128.0) * $contrastFactor + 128.0;
                $g = ($g - 128.0) * $contrastFactor + 128.0;
                $b = ($b - 128.0) * $contrastFactor + 128.0;

                // Saturación
                if (abs($saturation - 1.0) > 0.001) {
                    $l = 0.299 * $r + 0.587 * $g + 0.114 * $b;
                    $r = $l + ($r - $l) * $saturation;
                    $g = $l + ($g - $l) * $saturation;
                    $b = $l + ($b - $l) * $saturation;
                }

                // Viñeta
                if ($vignette > 0.0) {
                    $dx = $x - $cx;
                    $vf = max(0.0, 1.0 - $vignette * (($dx * $dx + $dy2) / $rmax2));
                    $r *= $vf; $g *= $vf; $b *= $vf;
                }

                $ri = $gLut[max(0, min(255, (int) round($r)))];
                $gi = $gLut[max(0, min(255, (int) round($g)))];
                $bi = $gLut[max(0, min(255, (int) round($b)))];

                if ($invert) {
                    $ri = 255 - $ri;
                    $gi = 255 - $gi;
                    $bi = 255 - $bi;
                }

                imagesetpixel($out, $x, $y, ($ri << 16) | ($gi << 8) | $bi);
            }
        }

        return $out;
    }

    /**
     * Marcos retro: Polaroid, Tira 35mm, Bisel CRT, Borde Pixel.
     * @param array<string, mixed> $params
     */
    public static function frame(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $style   = strtolower((string) ($params['style'] ?? 'polaroid'));
        $caption = trim((string) ($params['caption'] ?? ''));
        $colorHex= (string) ($params['border_color'] ?? '#f6f3eb');

        if ($style === 'filmstrip') {
            $band = max(24, (int) round($h * 0.09));
            $out = imagecreatetruecolor($w, $h + $band * 2);
            imagefilledrectangle($out, 0, 0, $w, $h + $band * 2, imagecolorallocate($out, 16, 16, 18));
            imagecopy($out, $src, 0, $band, 0, 0, $w, $h);

            // Perforaciones 35mm arriba y abajo
            $holeW = max(10, (int) round($band * 0.45));
            $holeH = max(12, (int) round($band * 0.56));
            $step  = max($holeW + 10, (int) round($holeW * 2.1));
            $holeCol = imagecolorallocate($out, 232, 234, 238);
            $amber   = imagecolorallocate($out, 230, 168, 45);

            for ($x = 10; $x + $holeW < $w; $x += $step) {
                imagefilledrectangle($out, $x, (int) round(($band - $holeH) / 2), $x + $holeW, (int) round(($band + $holeH) / 2), $holeCol);
                imagefilledrectangle($out, $x, $h + $band + (int) round(($band - $holeH) / 2), $x + $holeW, $h + $band + (int) round(($band + $holeH) / 2), $holeCol);
            }
            $label = $caption !== '' ? strtoupper($caption) : 'STYLIZER 400TX   36A';
            imagestring($out, 2, 12, 3, $label, $amber);
            return $out;
        }

        if ($style === 'crt_bezel') {
            $pad = max(18, (int) round(min($w, $h) * 0.055));
            $outW = $w + $pad * 2;
            $outH = $h + $pad * 2 + 12;
            $out = imagecreatetruecolor($outW, $outH);
            imagefilledrectangle($out, 0, 0, $outW, $outH, imagecolorallocate($out, 32, 34, 38));
            imagerectangle($out, 3, 3, $outW - 4, $outH - 4, imagecolorallocate($out, 64, 68, 76));
            imagefilledrectangle($out, $pad - 6, $pad - 6, $pad + $w + 6, $pad + $h + 6, imagecolorallocate($out, 10, 11, 14));
            imagecopy($out, $src, $pad, $pad, 0, 0, $w, $h);
            // LED encendido verde
            imagefilledellipse($out, $outW - $pad - 6, $outH - (int) round($pad * 0.55), 8, 8, imagecolorallocate($out, 45, 255, 95));
            $label = $caption !== '' ? $caption : 'TRINITRON // STYLIZER';
            imagestring($out, 2, $pad, $outH - (int) round($pad * 0.72), $label, imagecolorallocate($out, 175, 180, 190));
            return $out;
        }

        if ($style === 'pixel_border') {
            [$br, $bg, $bb] = Palettes::hexToRgb($colorHex, [246, 243, 235]);
            $pad = max(12, (int) round(min($w, $h) * 0.04));
            $out = imagecreatetruecolor($w + $pad * 2, $h + $pad * 2);
            imagefilledrectangle($out, 0, 0, $w + $pad * 2, $h + $pad * 2, imagecolorallocate($out, $br, $bg, $bb));
            $dark = imagecolorallocate($out, 18, 18, 22);
            imagerectangle($out, 4, 4, $w + $pad * 2 - 5, $h + $pad * 2 - 5, $dark);
            imagerectangle($out, $pad - 2, $pad - 2, $pad + $w + 1, $pad + $h + 1, $dark);
            imagecopy($out, $src, $pad, $pad, 0, 0, $w, $h);
            return $out;
        }

        // Polaroid clásico
        [$pr, $pg, $pb] = Palettes::hexToRgb($colorHex, [246, 243, 235]);
        $side = max(16, (int) round($w * 0.055));
        $bottom = max(52, (int) round($h * 0.18));
        $outW = $w + $side * 2;
        $outH = $h + $side + $bottom;

        $out = imagecreatetruecolor($outW, $outH);
        imagefilledrectangle($out, 0, 0, $outW, $outH, imagecolorallocate($out, $pr, $pg, $pb));
        // Sombra interior fina
        imagerectangle($out, $side - 1, $side - 1, $side + $w, $side + $h, imagecolorallocate($out, 200, 196, 186));
        imagecopy($out, $src, $side, $side, 0, 0, $w, $h);

        if ($caption !== '') {
            $font = ($w >= 500) ? 5 : 4;
            $tw = strlen($caption) * imagefontwidth($font);
            $tx = max($side, (int) round(($outW - $tw) / 2));
            $ty = $side + $h + (int) round(($bottom - imagefontheight($font)) / 2);
            imagestring($out, $font, $tx, $ty, $caption, imagecolorallocate($out, 42, 42, 48));
        }

        return $out;
    }

    /**
     * Convierte RGB (0..255) a [Hue (0..360), Saturation (0..1), Value (0..1)].
     * @return array{0:float,1:float,2:float}
     */
    private static function rgbToHsv(int $r, int $g, int $b): array
    {
        $rf = $r / 255.0;
        $gf = $g / 255.0;
        $bf = $b / 255.0;
        $max = max($rf, $gf, $bf);
        $min = min($rf, $gf, $bf);
        $d = $max - $min;

        $h = 0.0;
        if ($d > 0.00001) {
            if ($max === $rf) {
                $h = 60.0 * fmod(($gf - $bf) / $d, 6.0);
            } elseif ($max === $gf) {
                $h = 60.0 * ((($bf - $rf) / $d) + 2.0);
            } else {
                $h = 60.0 * ((($rf - $gf) / $d) + 4.0);
            }
            if ($h < 0.0) {
                $h += 360.0;
            }
        }
        $s = ($max <= 0.00001) ? 0.0 : ($d / $max);
        return [$h, $s, $max];
    }
}
