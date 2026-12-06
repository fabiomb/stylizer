<?php
declare(strict_types=1);

if (!defined('STYLIZER_APP')) {
    http_response_code(404);
    exit;
}

/**
 * Filtros de Imprenta, Cómic e Ilustración:
 * - Halftone (CMYK clásico de mini-postrev + B/N periódico, Duotono, RGB aditivo, Risograph con desfase y formas de punto)
 * - Cómic / Cel Shading (cuantización suavizada + contornos de tinta Sobel)
 * - Pop Art Warhol 2x2 (cuadrícula icónica de 4 paneles con paletas contrastantes)
 * - Grabado / Woodcut & Linocut (tramas lineales direccionales según luminancia)
 * - Dibujo a Lápiz / Sketch (grafito B/N o lápiz color)
 * - Cianotipo / Blueprint (planos técnicos en azul de Prusia + líneas blancas + grilla opcional)
 * - Puntillismo / Stippling (puntos orgánicos por densidad)
 */
final class PrintFilters
{
    /**
     * Trama Halftone (CMYK, B/N, Duotono, RGB o Risograph).
     * @param array<string, mixed> $params
     */
    public static function halftone(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $celda     = max(2, min(28, (int) ($params['celda'] ?? 5)));
        $mode      = strtolower((string) ($params['mode'] ?? 'cmyk'));
        $shape     = strtolower((string) ($params['shape'] ?? 'circle'));
        $paperHex  = (string) ($params['paper_color'] ?? '#ffffff');
        $inkHex    = (string) ($params['ink_color'] ?? '#141414');
        $ink2Hex   = (string) ($params['ink2_color'] ?? '#ff3b8d');
        $risoShift = max(0, min(12, (int) ($params['riso_shift'] ?? 3)));

        $out = imagecreatetruecolor($w, $h);
        $isAdditive = ($mode === 'rgb');

        if ($isAdditive) {
            imagefilledrectangle($out, 0, 0, $w, $h, 0x000000);
            imagealphablending($out, true);
            imagelayereffect($out, IMG_EFFECT_NORMAL);
        } else {
            [$pr, $pg, $pb] = Palettes::hexToRgb($paperHex, [255, 255, 255]);
            $paperCol = imagecolorallocate($out, $pr, $pg, $pb);
            imagefilledrectangle($out, 0, 0, $w, $h, $paperCol);
            imagealphablending($out, true);
            if ($mode === 'cmyk' || $mode === 'risograph') {
                imagelayereffect($out, IMG_EFFECT_MULTIPLY);
            }
        }

        $cx = $w / 2.0;
        $cy = $h / 2.0;
        $diag = sqrt($w * $w + $h * $h);
        $n = (int) ceil($diag / $celda) + 2;
        $rmax = $celda * 0.62;

        if ($mode === 'cmyk') {
            $tintas = [
                'c' => [15.0, imagecolorallocate($out, 0, 255, 255), 0, 0],
                'm' => [75.0, imagecolorallocate($out, 255, 0, 255), 0, 0],
                'y' => [0.0,  imagecolorallocate($out, 255, 255, 0), 0, 0],
                'k' => [45.0, imagecolorallocate($out, 0, 0, 0), 0, 0],
            ];
        } elseif ($mode === 'bw' || $mode === 'duotone') {
            [$ir, $ig, $ib] = ($mode === 'bw') ? [0, 0, 0] : Palettes::hexToRgb($inkHex, [20, 20, 20]);
            $tintas = [
                'luma' => [45.0, imagecolorallocate($out, $ir, $ig, $ib), 0, 0],
            ];
        } elseif ($mode === 'risograph') {
            [$i1r, $i1g, $i1b] = Palettes::hexToRgb($inkHex, [0, 128, 140]);
            [$i2r, $i2g, $i2b] = Palettes::hexToRgb($ink2Hex, [255, 72, 165]);
            $tintas = [
                'riso1' => [15.0, imagecolorallocate($out, $i1r, $i1g, $i1b), -$risoShift, 0],
                'riso2' => [75.0, imagecolorallocate($out, $i2r, $i2g, $i2b),  $risoShift, (int) round($risoShift / 2)],
            ];
        } else { // rgb aditivo
            $tintas = [
                'r' => [15.0, imagecolorallocate($out, 255, 40, 40), 0, 0],
                'g' => [75.0, imagecolorallocate($out, 40, 255, 40), 0, 0],
                'b' => [45.0, imagecolorallocate($out, 50, 100, 255), 0, 0],
            ];
        }

        foreach ($tintas as $canal => $t) {
            $rad = deg2rad($t[0]);
            $cos = cos($rad);
            $sin = sin($rad);
            $color = $t[1];
            $ox = $t[2];
            $oy = $t[3];

            for ($i = -$n; $i <= $n; $i++) {
                for ($j = -$n; $j <= $n; $j++) {
                    $u = $i * $celda;
                    $v = $j * $celda;
                    $x = $cx + $u * $cos - $v * $sin;
                    $y = $cy + $u * $sin + $v * $cos;

                    if ($x < -$celda || $x > $w + $celda || $y < -$celda || $y > $h + $celda) {
                        continue;
                    }

                    $sx = min($w - 1, max(0, (int) $x));
                    $sy = min($h - 1, max(0, (int) $y));
                    $rgb = imagecolorat($src, $sx, $sy);
                    $r = (($rgb >> 16) & 0xFF) / 255.0;
                    $g = (($rgb >> 8) & 0xFF) / 255.0;
                    $b = ($rgb & 0xFF) / 255.0;

                    if ($canal === 'luma') {
                        $val = 1.0 - (0.299 * $r + 0.587 * $g + 0.114 * $b);
                    } elseif ($canal === 'r') {
                        $val = $r;
                    } elseif ($canal === 'g') {
                        $val = $g;
                    } elseif ($canal === 'b') {
                        $val = $b;
                    } elseif ($canal === 'riso1') {
                        $val = max(0.0, 1.0 - ($g * 0.55 + $b * 0.45));
                    } elseif ($canal === 'riso2') {
                        $val = max(0.0, 1.0 - ($r * 0.75 + $g * 0.25));
                    } else {
                        $k = 1.0 - max($r, $g, $b);
                        if ($canal === 'k') {
                            $val = $k;
                        } elseif ($k >= 1.0) {
                            $val = 0.0;
                        } elseif ($canal === 'c') {
                            $val = (1.0 - $r - $k) / (1.0 - $k);
                        } elseif ($canal === 'm') {
                            $val = (1.0 - $g - $k) / (1.0 - $k);
                        } else {
                            $val = (1.0 - $b - $k) / (1.0 - $k);
                        }
                    }

                    if ($val <= 0.02) {
                        continue;
                    }

                    $diam = (int) round($rmax * 2.0 * sqrt(min(1.0, $val)));
                    if ($diam < 1) {
                        continue;
                    }

                    $dx = (int) round($x + $ox);
                    $dy = (int) round($y + $oy);
                    self::drawDot($out, $dx, $dy, $diam, $shape, $color, $celda);
                }
            }
        }

        imagelayereffect($out, IMG_EFFECT_ALPHABLEND);
        return $out;
    }

    private static function drawDot(\GdImage $img, int $x, int $y, int $diam, string $shape, int $color, int $celda): void
    {
        $r = max(1, (int) round($diam / 2));
        if ($shape === 'square') {
            imagefilledrectangle($img, $x - $r, $y - $r, $x + $r, $y + $r, $color);
        } elseif ($shape === 'diamond') {
            $pts = [$x, $y - $r, $x + $r, $y, $x, $y + $r, $x - $r, $y];
            imagefilledpolygon($img, $pts, $color);
        } elseif ($shape === 'line') {
            $halfL = max(1, (int) round($celda * 0.65));
            $thick = max(1, (int) round($diam * 0.45));
            imagefilledrectangle($img, $x - $halfL, $y - (int) floor($thick / 2), $x + $halfL, $y + (int) ceil($thick / 2), $color);
        } else {
            imagefilledellipse($img, $x, $y, $diam, $diam, $color);
        }
    }

    /**
     * Cómic / Cel Shading: colores planos vibrantes + contornos de tinta negra Sobel.
     * @param array<string, mixed> $params
     */
    public static function comic(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $levels    = max(2, min(12, (int) ($params['levels'] ?? 5)));
        $edgeTh    = max(15, min(180, (int) ($params['edge_threshold'] ?? 55)));
        $inkStr    = max(0.0, min(1.0, (float) ($params['ink_strength'] ?? 0.92)));
        $satBoost  = max(0.5, min(2.0, (float) ($params['saturation'] ?? 1.35)));
        $smooth    = max(0, min(4, (int) ($params['smooth'] ?? 2)));

        // Suavizado previo para áreas de color plano
        $base = imagecreatetruecolor($w, $h);
        imagecopy($base, $src, 0, 0, 0, 0, $w, $h);
        for ($i = 0; $i < $smooth; $i++) {
            imagefilter($base, IMG_FILTER_SMOOTH, 6);
        }

        // Grises para detector de bordes Sobel
        $gray = new \SplFixedArray($w * $h);
        for ($y = 0; $y < $h; $y++) {
            $off = $y * $w;
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($base, $x, $y);
                $gray[$off + $x] = (int) (0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF));
            }
        }

        $out = imagecreatetruecolor($w, $h);
        $step = 255.0 / ($levels - 1);

        for ($y = 0; $y < $h; $y++) {
            $off = $y * $w;
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($base, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                // Boost de saturación
                $l = 0.299 * $r + 0.587 * $g + 0.114 * $b;
                $r = $l + ($r - $l) * $satBoost;
                $g = $l + ($g - $l) * $satBoost;
                $b = $l + ($b - $l) * $satBoost;

                // Cuantización cel-shading
                $r = (int) round(round(max(0.0, min(255.0, $r)) / $step) * $step);
                $g = (int) round(round(max(0.0, min(255.0, $g)) / $step) * $step);
                $b = (int) round(round(max(0.0, min(255.0, $b)) / $step) * $step);

                // Sobel para tinta
                if ($x > 0 && $x < $w - 1 && $y > 0 && $y < $h - 1) {
                    $tl = $gray[$off - $w + $x - 1]; $t = $gray[$off - $w + $x]; $tr = $gray[$off - $w + $x + 1];
                    $ml = $gray[$off + $x - 1];                                   $mr = $gray[$off + $x + 1];
                    $bl = $gray[$off + $w + $x - 1]; $bt = $gray[$off + $w + $x]; $br = $gray[$off + $w + $x + 1];
                    $gx = -$tl + $tr - 2 * $ml + 2 * $mr - $bl + $br;
                    $gy = -$tl - 2 * $t - $tr + $bl + 2 * $bt + $br;
                    $mag = abs($gx) + abs($gy);
                    if ($mag > $edgeTh * 2) {
                        $alpha = min(1.0, ($mag - $edgeTh * 2) / 140.0) * $inkStr;
                        $inv = 1.0 - $alpha;
                        $r = (int) ($r * $inv + 14 * $alpha);
                        $g = (int) ($g * $inv + 12 * $alpha);
                        $b = (int) ($b * $inv + 18 * $alpha);
                    }
                }

                imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
            }
        }

        unset($base);
        return $out;
    }

    /**
     * Pop Art estilo Andy Warhol: cuadrícula 2x2 con 4 combinaciones cromáticas de alto contraste.
     * @param array<string, mixed> $params
     */
    public static function warhol(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $theme = strtolower((string) ($params['theme'] ?? 'classic'));
        $gap = max(0, min(20, (int) ($params['gap'] ?? 4)));

        // Esquemas de 4 paneles: cada panel es [sombra, medio, luz]
        $schemes = [
            'classic' => [
                [[28, 12, 68],   [255, 36, 120], [255, 232, 48]],
                [[12, 46, 84],   [0, 210, 195],  [255, 94, 168]],
                [[60, 14, 24],   [255, 122, 0],  [175, 245, 55]],
                [[20, 20, 28],   [128, 60, 255], [90, 240, 255]],
            ],
            'neon' => [
                [[12, 6, 32],    [255, 0, 128],  [0, 255, 245]],
                [[18, 4, 40],    [140, 0, 255],  [255, 240, 30]],
                [[4, 28, 36],    [0, 255, 136],  [255, 65, 150]],
                [[34, 6, 20],    [255, 95, 0],   [120, 230, 255]],
            ],
            'retro' => [
                [[36, 22, 18],   [214, 64, 52],  [244, 220, 158]],
                [[20, 44, 58],   [56, 156, 152], [246, 194, 82]],
                [[44, 26, 56],   [218, 108, 142],[242, 234, 204]],
                [[24, 50, 32],   [182, 178, 52], [245, 134, 68]],
            ],
            'pastel' => [
                [[58, 44, 88],   [255, 142, 178],[255, 244, 184]],
                [[42, 74, 92],   [124, 222, 212],[255, 206, 224]],
                [[86, 48, 66],   [255, 176, 122],[214, 245, 186]],
                [[52, 58, 96],   [178, 152, 255],[188, 242, 255]],
            ],
        ];
        $panels = $schemes[$theme] ?? $schemes['classic'];

        $pw = max(1, intdiv($w - $gap, 2));
        $ph = max(1, intdiv($h - $gap, 2));

        $small = imagecreatetruecolor($pw, $ph);
        imagecopyresampled($small, $src, 0, 0, 0, 0, $pw, $ph, $w, $h);
        imagefilter($small, IMG_FILTER_CONTRAST, -25);

        $out = imagecreatetruecolor($pw * 2 + $gap, $ph * 2 + $gap);
        imagefilledrectangle($out, 0, 0, imagesx($out), imagesy($out), 0x101014);

        $coords = [
            [0, 0],
            [$pw + $gap, 0],
            [0, $ph + $gap],
            [$pw + $gap, $ph + $gap],
        ];

        for ($p = 0; $p < 4; $p++) {
            [$c0, $c1, $c2] = $panels[$p];
            [$ox, $oy] = $coords[$p];

            // LUT de 256 tonos de luminancia para este panel
            $lut = [];
            for ($v = 0; $v < 256; $v++) {
                $t = $v / 255.0;
                // Cuantización estilizada suave en 4 escalones pop-art
                $t = floor($t * 5.0) / 4.0;
                if ($t > 1.0) $t = 1.0;
                if ($t < 0.5) {
                    $k = $t * 2.0;
                    $r = (int) ($c0[0] + ($c1[0] - $c0[0]) * $k);
                    $g = (int) ($c0[1] + ($c1[1] - $c0[1]) * $k);
                    $b = (int) ($c0[2] + ($c1[2] - $c0[2]) * $k);
                } else {
                    $k = ($t - 0.5) * 2.0;
                    $r = (int) ($c1[0] + ($c2[0] - $c1[0]) * $k);
                    $g = (int) ($c1[1] + ($c2[1] - $c1[1]) * $k);
                    $b = (int) ($c1[2] + ($c2[2] - $c1[2]) * $k);
                }
                $lut[$v] = ($r << 16) | ($g << 8) | $b;
            }

            for ($y = 0; $y < $ph; $y++) {
                for ($x = 0; $x < $pw; $x++) {
                    $rgb = imagecolorat($small, $x, $y);
                    $l = (int) (0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF));
                    imagesetpixel($out, $ox + $x, $oy + $y, $lut[$l]);
                }
            }
        }

        unset($small);
        return $out;
    }

    /**
     * Grabado / Woodcut & Crosshatch: líneas grabadas según banda tonal.
     * @param array<string, mixed> $params
     */
    public static function woodcut(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $spacing  = max(3, min(14, (int) ($params['spacing'] ?? 5)));
        $contrast = max(0.6, min(2.0, (float) ($params['contrast'] ?? 1.2)));
        $inkRgb   = Palettes::hexToRgb((string) ($params['ink_color'] ?? '#161311'), [22, 19, 17]);
        $paperRgb = Palettes::hexToRgb((string) ($params['paper_color'] ?? '#f3ead8'), [243, 234, 216]);

        $ink   = ($inkRgb[0] << 16) | ($inkRgb[1] << 8) | $inkRgb[2];
        $paper = ($paperRgb[0] << 16) | ($paperRgb[1] << 8) | $paperRgb[2];

        $out = imagecreatetruecolor($w, $h);
        $sp2 = $spacing * 2;

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($src, $x, $y);
                $l = (0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF)) / 255.0;
                $l = ($l - 0.5) * $contrast + 0.5;

                // Pequeña ondulación orgánica en el grabado
                $wave = (int) round(sin($x * 0.04) * 1.3);
                $isInk = false;

                if ($l < 0.16) {
                    $isInk = true; // negro pleno
                } elseif ($l < 0.34) {
                    // Cross-hatch denso (4 direcciones)
                    $isInk = ((($x + $y) % $spacing) === 0)
                          || ((($x - $y + 10000) % $spacing) === 0)
                          || ((($y + $wave) % $spacing) === 0);
                } elseif ($l < 0.54) {
                    // Cross-hatch doble diagonal
                    $isInk = ((($x + $y) % $spacing) === 0)
                          || ((($x - $y + 10000) % $sp2) === 0);
                } elseif ($l < 0.74) {
                    // Líneas diagonales simples
                    $isInk = ((($x + $y + $wave) % $spacing) === 0);
                } elseif ($l < 0.86) {
                    // Líneas diagonales espaciadas
                    $isInk = ((($x + $y + $wave) % $sp2) === 0);
                }

                imagesetpixel($out, $x, $y, $isInk ? $ink : $paper);
            }
        }

        return $out;
    }

    /**
     * Dibujo a Lápiz / Sketch (Color Dodge invertido + textura de papel).
     * @param array<string, mixed> $params
     */
    public static function sketch(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $blurPasses = max(1, min(14, (int) ($params['stroke'] ?? 6)));
        $colored    = !empty($params['colored']);
        $darkness   = max(0.5, min(2.0, (float) ($params['darkness'] ?? 1.1)));
        $paperTint  = !empty($params['warm_paper']);

        $gray = imagecreatetruecolor($w, $h);
        imagecopy($gray, $src, 0, 0, 0, 0, $w, $h);
        imagefilter($gray, IMG_FILTER_GRAYSCALE);

        $inv = imagecreatetruecolor($w, $h);
        imagecopy($inv, $gray, 0, 0, 0, 0, $w, $h);
        imagefilter($inv, IMG_FILTER_NEGATE);
        for ($i = 0; $i < $blurPasses; $i++) {
            imagefilter($inv, IMG_FILTER_GAUSSIAN_BLUR);
        }

        $out = imagecreatetruecolor($w, $h);
        mt_srand(42);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $base = imagecolorat($gray, $x, $y) & 0xFF;
                $blend = imagecolorat($inv, $x, $y) & 0xFF;

                // Color Dodge: base / (1 - blend)
                if ($blend >= 254) {
                    $val = 255.0;
                } else {
                    $val = min(255.0, ($base * 255.0) / (255.0 - $blend));
                }

                // Oscurecimiento de trazos
                $val = 255.0 - (255.0 - $val) * $darkness;
                // Sutil grano de papel
                $grain = (mt_rand(-5, 5));
                $val = max(0.0, min(255.0, $val + $grain));

                if ($colored) {
                    $orig = imagecolorat($src, $x, $y);
                    $or = ($orig >> 16) & 0xFF;
                    $og = ($orig >> 8) & 0xFF;
                    $ob = $orig & 0xFF;
                    $t = $val / 255.0;
                    // Mezcla color original con papel según trazo
                    $r = (int) min(255, $or * (1.0 - $t) * 1.15 + $val * 0.92);
                    $g = (int) min(255, $og * (1.0 - $t) * 1.15 + $val * 0.90);
                    $b = (int) min(255, $ob * (1.0 - $t) * 1.15 + $val * 0.87);
                    imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
                } else {
                    $v = (int) $val;
                    if ($paperTint) {
                        $r = min(255, $v);
                        $g = min(255, (int) ($v * 0.96));
                        $b = min(255, (int) ($v * 0.89));
                        imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
                    } else {
                        imagesetpixel($out, $x, $y, ($v << 16) | ($v << 8) | $v);
                    }
                }
            }
        }

        unset($gray, $inv);
        return $out;
    }

    /**
     * Cianotipo / Blueprint arquitectónico.
     * @param array<string, mixed> $params
     */
    public static function blueprint(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $edgeBoost = max(0.0, min(2.5, (float) ($params['edge_boost'] ?? 1.2)));
        $gridSize  = max(0, min(100, (int) ($params['grid_size'] ?? 32)));
        $invert    = !empty($params['invert']);

        $gray = new \SplFixedArray($w * $h);
        for ($y = 0; $y < $h; $y++) {
            $off = $y * $w;
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($src, $x, $y);
                $gray[$off + $x] = (int) (0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF));
            }
        }

        $out = imagecreatetruecolor($w, $h);

        for ($y = 0; $y < $h; $y++) {
            $off = $y * $w;
            $yGrid = ($gridSize > 0) && (($y % $gridSize) === 0);
            $yMajor = ($gridSize > 0) && (($y % ($gridSize * 4)) === 0);
            for ($x = 0; $x < $w; $x++) {
                $l = $gray[$off + $x] / 255.0;
                if ($invert) {
                    $l = 1.0 - $l;
                }

                $edge = 0.0;
                if ($edgeBoost > 0.0 && $x > 0 && $x < $w - 1 && $y > 0 && $y < $h - 1) {
                    $gx = -$gray[$off - $w + $x - 1] + $gray[$off - $w + $x + 1]
                        - 2 * $gray[$off + $x - 1] + 2 * $gray[$off + $x + 1]
                        - $gray[$off + $w + $x - 1] + $gray[$off + $w + $x + 1];
                    $gy = -$gray[$off - $w + $x - 1] - 2 * $gray[$off - $w + $x] - $gray[$off - $w + $x + 1]
                        + $gray[$off + $w + $x - 1] + 2 * $gray[$off + $w + $x] + $gray[$off + $w + $x + 1];
                    $edge = min(1.0, (abs($gx) + abs($gy)) / 360.0) * $edgeBoost;
                }

                $t = min(1.0, $l * 0.65 + $edge * 0.85);

                // Grilla técnica
                if ($gridSize > 0 && ($yGrid || ($x % $gridSize) === 0)) {
                    $isMajor = $yMajor || (($x % ($gridSize * 4)) === 0);
                    $t = min(1.0, $t + ($isMajor ? 0.22 : 0.10));
                }

                // Rampa azul de Prusia -> blanco técnico
                $r = (int) (10 + 235 * pow($t, 1.8));
                $g = (int) (42 + 208 * pow($t, 1.35));
                $b = (int) (112 + 143 * pow($t, 0.85));

                imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
            }
        }

        return $out;
    }

    /**
     * Puntillismo / Stippling orgánico.
     * @param array<string, mixed> $params
     */
    public static function stipple(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $step    = max(2, min(14, (int) ($params['step'] ?? 4)));
        $dotSize = max(1, min(10, (int) ($params['dot_size'] ?? 3)));
        $colored = !empty($params['colored']);
        $bgHex   = (string) ($params['bg_color'] ?? '#f6f2e8');

        [$br, $bg, $bb] = Palettes::hexToRgb($bgHex, [246, 242, 232]);
        $out = imagecreatetruecolor($w, $h);
        imagefilledrectangle($out, 0, 0, $w, $h, imagecolorallocate($out, $br, $bg, $bb));

        $darkBg = (0.299 * $br + 0.587 * $bg + 0.114 * $bb) < 128;
        $inkBw  = $darkBg ? imagecolorallocate($out, 245, 245, 245) : imagecolorallocate($out, 20, 20, 24);

        mt_srand(2026);
        $jitter = max(1, (int) floor($step * 0.65));

        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                $px = min($w - 1, max(0, $x + mt_rand(-$jitter, $jitter)));
                $py = min($h - 1, max(0, $y + mt_rand(-$jitter, $jitter)));
                $rgb = imagecolorat($src, $px, $py);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $luma = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255.0;

                $prob = $darkBg ? $luma : (1.0 - $luma);
                if (!$colored && (mt_rand(0, 1000) / 1000.0) > ($prob * 1.15)) {
                    continue;
                }

                $d = max(1, (int) round($dotSize * (0.45 + 0.75 * $prob)));
                $col = $colored ? (($r << 16) | ($g << 8) | $b) : $inkBw;

                if ($d <= 1) {
                    imagesetpixel($out, $px, $py, $col);
                } else {
                    imagefilledellipse($out, $px, $py, $d, $d, $col);
                }
            }
        }

        return $out;
    }
}
