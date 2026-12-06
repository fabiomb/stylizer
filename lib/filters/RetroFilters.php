<?php
declare(strict_types=1);

if (!defined('STYLIZER_APP')) {
    http_response_code(404);
    exit;
}

/**
 * Filtros Retro:
 * - CRT Monitor (hereda 100% los parámetros de mini-postrev + tipos de máscara, curvatura barrel y tinte fósforo)
 * - ASCII Art PNG (hereda columnas y modo color/bn de mini-postrev + charsets, fullcolor, terminales y fondos)
 * - Pixel Art / Mosaico (con grilla opcional y ajuste a cualquiera de las 30+ paletas)
 */
final class RetroFilters
{
    /**
     * Monitor CRT / Arcade / TV de tubo.
     * @param array<string, mixed> $params
     */
    public static function crt(\GdImage $src, array $params): \GdImage
    {
        $width  = imagesx($src);
        $height = imagesy($src);

        $pixel      = max(1, min(12, (int) ($params['pixel'] ?? 3)));
        $scanline   = max(0.0, min(1.0, (float) ($params['scanline'] ?? 0.35)));
        $mascara    = max(0.0, min(1.0, (float) ($params['mascara'] ?? 0.45)));
        $maskType   = strtolower((string) ($params['mask_type'] ?? 'aperture'));
        $aberracion = max(0, min(12, (int) ($params['aberracion'] ?? 1)));
        $curvatura  = max(0.0, min(1.0, (float) ($params['curvatura'] ?? 0.20)));
        $barrel     = max(0.0, min(0.45, (float) ($params['barrel'] ?? 0.0)));
        $glow       = max(0.0, min(1.0, (float) ($params['glow'] ?? 0.30)));
        $tint       = strtolower((string) ($params['tint'] ?? 'none'));

        // 1. Baja resolución + boost fósforo
        $lw = max(1, (int) round($width / $pixel));
        $lh = max(1, (int) round($height / $pixel));
        $low = imagecreatetruecolor($lw, $lh);
        imagecopyresampled($low, $src, 0, 0, 0, 0, $lw, $lh, $width, $height);
        imagefilter($low, IMG_FILTER_CONTRAST, -12);
        imagefilter($low, IMG_FILTER_BRIGHTNESS, 6);

        // 2. Reescalado pixelado (nearest)
        $up = imagecreatetruecolor($width, $height);
        imagecopyresized($up, $low, 0, 0, 0, 0, $width, $height, $lw, $lh);
        unset($low);

        // 3. Precálculo de máscara y scanlines
        $off = 1.0 - $mascara;
        $gain = ($mascara > 0.0 && $maskType !== 'none') ? 1.0 / (1.0 - (2.0 / 3.0) * $mascara) : 1.0;
        $maskmul = [
            [1.0, $off, $off],
            [$off, 1.0, $off],
            [$off, $off, 1.0],
        ];

        $periodo = max(2, $pixel);
        $scan = [];
        for ($p = 0; $p < $periodo; $p++) {
            $fase = $p / $periodo;
            $brillo = sin(M_PI * $fase);
            $scan[$p] = 1.0 - $scanline * (1.0 - $brillo);
        }

        // Tinte opcional del tubo
        $tintMul = match ($tint) {
            'green' => [0.22, 1.0, 0.22],
            'amber' => [1.0, 0.68, 0.08],
            'cool'  => [0.85, 0.96, 1.12],
            default => null,
        };

        $cx = ($width - 1) / 2.0;
        $cy = ($height - 1) / 2.0;
        $invCx = $cx > 0 ? 1.0 / $cx : 1.0;
        $invCy = $cy > 0 ? 1.0 / $cy : 1.0;
        $rmax2 = $cx * $cx + $cy * $cy;

        $out = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y++) {
            $sf = $scan[$y % $periodo];
            $ny = ($y - $cy) * $invCy;
            $ny2 = $ny * $ny;
            $dy = $y - $cy;
            $dy2 = $dy * $dy;

            for ($x = 0; $x < $width; $x++) {
                $sx = $x;
                $sy = $y;

                // Distorsión geométrica tipo tubo curvo (barrel distortion)
                if ($barrel > 0.0) {
                    $nx = ($x - $cx) * $invCx;
                    $r2 = $nx * $nx + $ny2;
                    $warp = 1.0 + $barrel * $r2;
                    $wx = $nx * $warp;
                    $wy = $ny * $warp;
                    if ($wx < -1.0 || $wx > 1.0 || $wy < -1.0 || $wy > 1.0) {
                        imagesetpixel($out, $x, $y, 0x050507);
                        continue;
                    }
                    $sx = (int) round(($wx + 1.0) * $cx);
                    $sy = (int) round(($wy + 1.0) * $cy);
                    if ($sx < 0) $sx = 0; elseif ($sx >= $width) $sx = $width - 1;
                    if ($sy < 0) $sy = 0; elseif ($sy >= $height) $sy = $height - 1;
                }

                // Aberración cromática
                if ($aberracion > 0) {
                    $xr = min($width - 1, $sx + $aberracion);
                    $xb = max(0, $sx - $aberracion);
                    $r = (imagecolorat($up, $xr, $sy) >> 16) & 0xFF;
                    $g = (imagecolorat($up, $sx, $sy) >> 8) & 0xFF;
                    $b = imagecolorat($up, $xb, $sy) & 0xFF;
                } else {
                    $rgb = imagecolorat($up, $sx, $sy);
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;
                }

                // Tinte monocromo / fósforo
                if ($tintMul !== null) {
                    if ($tint === 'green' || $tint === 'amber') {
                        $l = 0.299 * $r + 0.587 * $g + 0.114 * $b;
                        $r = $l * $tintMul[0];
                        $g = $l * $tintMul[1];
                        $b = $l * $tintMul[2];
                    } else {
                        $r *= $tintMul[0];
                        $g *= $tintMul[1];
                        $b *= $tintMul[2];
                    }
                }

                // Viñeteado curvo
                if ($curvatura > 0.0) {
                    $dx = $x - $cx;
                    $vf = 1.0 - $curvatura * (($dx * $dx + $dy2) / $rmax2);
                    if ($vf < 0.0) $vf = 0.0;
                } else {
                    $vf = 1.0;
                }

                // Máscara de fósforo
                if ($maskType === 'none' || $mascara <= 0.0) {
                    $mr = 1.0; $mg = 1.0; $mb = 1.0;
                } elseif ($maskType === 'slot') {
                    $shift = (($y >> 1) & 1) === 1 ? 1 : 0;
                    $m = $maskmul[($x + $shift) % 3];
                    $slotDark = (($y % 4) === 0) ? (1.0 - $mascara * 0.35) : 1.0;
                    $mr = $m[0] * $slotDark; $mg = $m[1] * $slotDark; $mb = $m[2] * $slotDark;
                } elseif ($maskType === 'shadow') {
                    $m = $maskmul[($x + ($y % 3)) % 3];
                    $mr = $m[0]; $mg = $m[1]; $mb = $m[2];
                } else {
                    $m = $maskmul[$x % 3];
                    $mr = $m[0]; $mg = $m[1]; $mb = $m[2];
                }

                $f = $sf * $vf * $gain;
                $ri = (int) ($r * $mr * $f);
                $gi = (int) ($g * $mg * $f);
                $bi = (int) ($b * $mb * $f);

                if ($ri > 255) $ri = 255; elseif ($ri < 0) $ri = 0;
                if ($gi > 255) $gi = 255; elseif ($gi < 0) $gi = 0;
                if ($bi > 255) $bi = 255; elseif ($bi < 0) $bi = 0;

                imagesetpixel($out, $x, $y, ($ri << 16) | ($gi << 8) | $bi);
            }
        }
        unset($up);

        // 5. Glow / bloom
        if ($glow > 0.0) {
            $bloom = imagecreatetruecolor($width, $height);
            imagecopy($bloom, $out, 0, 0, 0, 0, $width, $height);
            for ($i = 0; $i < 3; $i++) {
                imagefilter($bloom, IMG_FILTER_GAUSSIAN_BLUR);
            }
            imagecopymerge($out, $bloom, 0, 0, 0, 0, $width, $height, (int) round($glow * 100));
            unset($bloom);
        }

        return $out;
    }

    /**
     * ASCII Art renderizado como imagen.
     * @param array<string, mixed> $params
     */
    public static function ascii(\GdImage $src, array $params): \GdImage
    {
        $width  = imagesx($src);
        $height = imagesy($src);

        $columnas   = max(24, min(320, (int) ($params['columnas'] ?? 140)));
        $colorMode  = strtolower((string) ($params['color_mode'] ?? 'color'));
        $charsetKey = strtolower((string) ($params['charset'] ?? 'classic'));
        $bgMode     = strtolower((string) ($params['bg'] ?? 'black'));
        $bgHex      = (string) ($params['bg_color'] ?? '#0c0e14');
        $fontSize   = max(1, min(5, (int) ($params['font_size'] ?? 2)));
        $invert     = !empty($params['invert']);

        $charsets = [
            'classic' => ['@', '#', 'W', 'M', '8', '&', '%', 'X', 'o', ';', ':', ',', '.', ' '],
            'dense'   => ['$', '@', 'B', '%', '8', '&', 'W', 'M', '#', '*', 'o', 'a', 'h', 'k', 'b', 'd', 'p', 'q', 'w', 'm', 'Z', 'O', '0', 'Q', 'L', 'C', 'J', 'U', 'Y', 'X', 'z', 'c', 'v', 'u', 'n', 'x', 'r', 'j', 'f', 't', '/', '|', '(', ')', '1', '{', '}', '[', ']', '?', '-', '_', '+', '~', '<', '>', 'i', '!', 'l', 'I', ';', ':', ',', '"', '^', '`', "'", '.', ' '],
            'minimal' => ['@', '%', '#', '*', '+', '=', '-', ':', '.', ' '],
            'binary'  => ['1', '0', '1', '0', '.', ' '],
            'matrix'  => ['0', '1', '7', '9', 'A', 'F', '$', '#', '@', '+', ':', '.', ' '],
            'slashes' => ['#', 'X', '/', '\\', '|', '-', ':', '.', ' '],
        ];
        $chars = $charsets[$charsetKey] ?? $charsets['classic'];
        if (!$invert && $bgMode !== 'white' && $bgMode !== 'transparent') {
            // En fondo oscuro, caracteres más densos representan zonas más claras
            $chars = array_reverse($chars);
        } elseif ($invert) {
            $chars = array_reverse($chars);
        }
        $numChars = count($chars);

        $charW = imagefontwidth($fontSize);
        $charH = imagefontheight($fontSize);

        $cellW = max(1, (int) floor($width / $columnas));
        $cellH = max(1, (int) round($cellW * ($charH / max(1, $charW))));

        $cols = max(1, (int) floor($width / $cellW));
        $rows = max(1, (int) floor($height / $cellH));

        $outW = $cols * $charW;
        $outH = $rows * $charH;

        $out = imagecreatetruecolor($outW, $outH);
        if ($bgMode === 'transparent') {
            imagesavealpha($out, true);
            imagealphablending($out, false);
            $trans = imagecolorallocatealpha($out, 0, 0, 0, 127);
            imagefill($out, 0, 0, $trans);
            imagealphablending($out, true);
        } else {
            [$br, $bg, $bb] = match ($bgMode) {
                'white'  => [255, 255, 255],
                'dark'   => [16, 18, 24],
                'c64'    => [53, 40, 121],
                'custom' => Palettes::hexToRgb($bgHex, [12, 14, 20]),
                default  => [0, 0, 0],
            };
            $bgCol = imagecolorallocate($out, $br, $bg, $bb);
            imagefilledrectangle($out, 0, 0, $outW, $outH, $bgCol);
        }

        // Paleta 64 colores (cubo 4x4x4 original de mini-postrev)
        $palette64 = Palettes::get('web64');
        $palette64Gd = [];
        if ($colorMode === 'color') {
            foreach ($palette64 as $c) {
                $palette64Gd[] = imagecolorallocate($out, $c[0], $c[1], $c[2]);
            }
        }

        $fixedCol = match ($colorMode) {
            'bn'         => ($bgMode === 'white') ? imagecolorallocate($out, 15, 15, 15) : imagecolorallocate($out, 245, 245, 245),
            'green_term' => imagecolorallocate($out, 51, 255, 51),
            'amber_term' => imagecolorallocate($out, 255, 176, 0),
            'c64_term'   => imagecolorallocate($out, 124, 112, 218),
            default      => null,
        };

        for ($row = 0; $row < $rows; $row++) {
            $yStart = $row * $cellH;
            $yEnd = min($yStart + $cellH, $height);
            for ($col = 0; $col < $cols; $col++) {
                $xStart = $col * $cellW;
                $xEnd = min($xStart + $cellW, $width);

                $rSum = 0; $gSum = 0; $bSum = 0; $count = 0;
                for ($y = $yStart; $y < $yEnd; $y++) {
                    for ($x = $xStart; $x < $xEnd; $x++) {
                        $rgb = imagecolorat($src, $x, $y);
                        $rSum += ($rgb >> 16) & 0xFF;
                        $gSum += ($rgb >> 8) & 0xFF;
                        $bSum += $rgb & 0xFF;
                        $count++;
                    }
                }
                if ($count === 0) {
                    continue;
                }

                $rAvg = $rSum / $count;
                $gAvg = $gSum / $count;
                $bAvg = $bSum / $count;
                $luma = ($rAvg * 0.299 + $gAvg * 0.587 + $bAvg * 0.114) / 255.0;

                if ($bgMode === 'transparent' && $luma >= 0.88) {
                    continue;
                }

                $charIdx = min($numChars - 1, max(0, (int) floor($luma * $numChars)));
                $char = $chars[$charIdx];
                if ($char === ' ') {
                    continue;
                }

                if ($fixedCol !== null) {
                    if ($colorMode === 'green_term' || $colorMode === 'amber_term') {
                        // Modular intensidad según brillo para más profundidad
                        $f = 0.35 + 0.65 * $luma;
                        if ($colorMode === 'green_term') {
                            $color = ((int) (40 * $f) << 16) | ((int) (255 * $f) << 8) | (int) (40 * $f);
                        } else {
                            $color = ((int) (255 * $f) << 16) | ((int) (176 * $f) << 8) | (int) (10 * $f);
                        }
                    } else {
                        $color = $fixedCol;
                    }
                } elseif ($colorMode === 'fullcolor') {
                    $color = ((int) round($rAvg) << 16) | ((int) round($gAvg) << 8) | (int) round($bAvg);
                } else {
                    $best = Palettes::nearestIndex($rAvg, $gAvg, $bAvg, $palette64);
                    $color = $palette64Gd[$best];
                }

                imagechar($out, $fontSize, $col * $charW, $row * $charH, $char, $color);
            }
        }

        // Redimensionar suavemente al ancho original si el tamaño ASCII divergió mucho, preservando nitidez
        return $out;
    }

    /**
     * Pixel Art / Mosaico con paleta opcional y líneas de grilla.
     * @param array<string, mixed> $params
     */
    public static function pixelArt(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $pixelSize = max(2, min(48, (int) ($params['pixel_size'] ?? 8)));
        $paletteKey = strtolower((string) ($params['palette'] ?? 'none'));
        $grid = max(0.0, min(0.7, (float) ($params['grid'] ?? 0.0)));
        $custom1 = (string) ($params['custom_color'] ?? '#33ff33');

        $lw = max(1, (int) round($w / $pixelSize));
        $lh = max(1, (int) round($h / $pixelSize));

        $low = imagecreatetruecolor($lw, $lh);
        imagecopyresampled($low, $src, 0, 0, 0, 0, $lw, $lh, $w, $h);

        if ($paletteKey !== 'none' && $paletteKey !== '') {
            $palette = Palettes::get($paletteKey, $custom1, '#ffe699', $low);
            for ($y = 0; $y < $lh; $y++) {
                for ($x = 0; $x < $lw; $x++) {
                    $rgb = imagecolorat($low, $x, $y);
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;
                    $c = $palette[Palettes::nearestIndex((float) $r, (float) $g, (float) $b, $palette)];
                    imagesetpixel($low, $x, $y, ($c[0] << 16) | ($c[1] << 8) | $c[2]);
                }
            }
        }

        $out = imagecreatetruecolor($w, $h);
        imagecopyresized($out, $low, 0, 0, 0, 0, $w, $h, $lw, $lh);
        unset($low);

        // Grilla LCD / bloque pixelado opcional
        if ($grid > 0.0 && $pixelSize >= 4) {
            $mul = 1.0 - $grid;
            for ($y = 0; $y < $h; $y++) {
                $yLine = ($y % $pixelSize) === 0;
                for ($x = 0; $x < $w; $x++) {
                    if ($yLine || ($x % $pixelSize) === 0) {
                        $rgb = imagecolorat($out, $x, $y);
                        $r = (int) ((($rgb >> 16) & 0xFF) * $mul);
                        $g = (int) ((($rgb >> 8) & 0xFF) * $mul);
                        $b = (int) (($rgb & 0xFF) * $mul);
                        imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
                    }
                }
            }
        }

        return $out;
    }
}
