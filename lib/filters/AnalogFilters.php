<?php
declare(strict_types=1);

if (!defined('STYLIZER_APP')) {
    http_response_code(404);
    exit;
}

/**
 * Filtros Analógicos, Glitch y Cinta Magnética:
 * - VHS (jitter de tracking, chroma bleed, ruido de cinta, bandas de estática, OSD PLAY ►)
 * - Glitch / Databend (desplazamiento de franjas, split RGB, corrupción de bloques, tearing)
 * - Pixel Sort (ordenamiento glitch por luminancia en filas o columnas)
 * - Anaglifo 3D (Red/Cyan, Dubois, Magenta/Green, Mono)
 * - Fotografía Analógica / Film (emulación de rollos: Kodachrome, Portra, Velvia, CineStill, Ilford B&W, Cross-Process, Polaroid Fade + grano + fuga de luz)
 */
final class AnalogFilters
{
    /**
     * VHS / Cinta magnética analógica.
     * @param array<string, mixed> $params
     */
    public static function vhs(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $tracking   = max(0, min(25, (int) ($params['tracking'] ?? 6)));
        $chromaBleed= max(0, min(14, (int) ($params['chroma_bleed'] ?? 4)));
        $noise      = max(0.0, min(1.0, (float) ($params['noise'] ?? 0.28)));
        $scanlines  = max(0.0, min(0.8, (float) ($params['scanlines'] ?? 0.25)));
        $osd        = !empty($params['osd']);
        $seed       = (int) ($params['seed'] ?? 1989);

        mt_srand($seed);

        // Suavizar ligeramente para simular menor ancho de banda cromático VHS
        $chroma = imagecreatetruecolor($w, $h);
        $cw = max(1, (int) round($w / 3));
        $ch = max(1, (int) round($h / 2));
        $tmp = imagecreatetruecolor($cw, $ch);
        imagecopyresampled($tmp, $src, 0, 0, 0, 0, $cw, $ch, $w, $h);
        imagecopyresampled($chroma, $tmp, 0, 0, 0, 0, $w, $h, $cw, $ch);
        unset($tmp);

        $out = imagecreatetruecolor($w, $h);

        // Banda de error de tracking cerca del borde inferior (clásico VHS)
        $glitchBandY = (int) round($h * (0.78 + (mt_rand(0, 12) / 100.0)));
        $glitchBandH = max(6, (int) round($h * 0.06));
        $noiseAmp = (int) round($noise * 58);

        for ($y = 0; $y < $h; $y++) {
            // Desplazamiento horizontal por línea (wobble + banda de tracking)
            $lineShift = (int) round(sin($y * 0.08 + $seed) * ($tracking * 0.35));
            if ($tracking > 0 && mt_rand(0, 100) < 6) {
                $lineShift += mt_rand(-$tracking, $tracking);
            }
            $inBand = ($y >= $glitchBandY && $y < $glitchBandY + $glitchBandH);
            if ($inBand && $tracking > 0) {
                $lineShift += mt_rand(-$tracking * 3, $tracking * 3);
            }

            $scanMul = (($y & 1) === 1) ? (1.0 - $scanlines) : 1.0;

            for ($x = 0; $x < $w; $x++) {
                $sx = ($x + $lineShift) % $w;
                if ($sx < 0) $sx += $w;

                // Luminancia nítida de $src, crominancia desplazada/blanda de $chroma
                $lRgb = imagecolorat($src, $sx, $y);
                $lr = ($lRgb >> 16) & 0xFF;
                $lg = ($lRgb >> 8) & 0xFF;
                $lb = $lRgb & 0xFF;
                $Y = 0.299 * $lr + 0.587 * $lg + 0.114 * $lb;

                $cxR = min($w - 1, max(0, $sx + $chromaBleed));
                $cxB = min($w - 1, max(0, $sx - $chromaBleed));
                $cRgbR = imagecolorat($chroma, $cxR, $y);
                $cRgbB = imagecolorat($chroma, $cxB, $y);

                $cr = ($cRgbR >> 16) & 0xFF;
                $cg = ($cRgbR >> 8) & 0xFF;
                $cb = $cRgbB & 0xFF;
                $cY = 0.299 * $cr + 0.587 * $cg + 0.114 * $cb;

                // Recomponer con desaturación leve VHS y tinte cálido/magenta
                $sat = 0.85;
                $r = $Y + ($cr - $cY) * $sat + 6;
                $g = $Y + ($cg - $cY) * $sat;
                $b = $Y + ($cb - $cY) * $sat + 4;

                // Ruido de cinta + líneas blancas de estática en banda de tracking
                if ($noiseAmp > 0) {
                    $n = mt_rand(-$noiseAmp, $noiseAmp);
                    $r += $n; $g += $n; $b += $n;
                    if ($inBand && mt_rand(0, 100) < 18) {
                        $snow = mt_rand(180, 255);
                        $r = $snow; $g = $snow; $b = $snow;
                    }
                }

                $ri = max(0, min(255, (int) ($r * $scanMul)));
                $gi = max(0, min(255, (int) ($g * $scanMul)));
                $bi = max(0, min(255, (int) ($b * $scanMul)));

                imagesetpixel($out, $x, $y, ($ri << 16) | ($gi << 8) | $bi);
            }
        }
        unset($chroma);

        // OSD clásico "PLAY >" y fecha retro
        if ($osd && $w >= 160 && $h >= 120) {
            $font = ($w >= 640) ? 5 : 3;
            $shadow = imagecolorallocate($out, 10, 10, 14);
            $white  = imagecolorallocate($out, 238, 245, 240);
            $pad = max(12, (int) round($w * 0.03));

            $playTxt = 'PLAY >   SP';
            imagestring($out, $font, $pad + 2, $pad + 2, $playTxt, $shadow);
            imagestring($out, $font, $pad, $pad, $playTxt, $white);

            $dateTxt = 'OCT 21 1989  08:24 PM';
            $fh = imagefontheight($font);
            imagestring($out, $font, $pad + 2, $h - $pad - $fh + 2, $dateTxt, $shadow);
            imagestring($out, $font, $pad, $h - $pad - $fh, $dateTxt, $white);
        }

        return $out;
    }

    /**
     * Glitch / Databend digital.
     * @param array<string, mixed> $params
     */
    public static function glitch(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $intensity = max(0.05, min(1.0, (float) ($params['intensity'] ?? 0.45)));
        $rgbSplit  = max(0, min(40, (int) ($params['rgb_split'] ?? 8)));
        $slices    = max(2, min(60, (int) ($params['slices'] ?? 16)));
        $blocks    = max(0, min(40, (int) ($params['blocks'] ?? 8)));
        $seed      = (int) ($params['seed'] ?? 404);

        mt_srand($seed);

        $out = imagecreatetruecolor($w, $h);

        // 1. Separación RGB base
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $xr = min($w - 1, $x + $rgbSplit);
                $xb = max(0, $x - $rgbSplit);
                $r = (imagecolorat($src, $xr, $y) >> 16) & 0xFF;
                $g = (imagecolorat($src, $x, $y) >> 8) & 0xFF;
                $b = imagecolorat($src, $xb, $y) & 0xFF;
                imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
            }
        }

        // 2. Desplazamiento horizontal de franjas (slices)
        $maxShift = max(4, (int) round($w * 0.22 * $intensity));
        for ($i = 0; $i < $slices; $i++) {
            $sy = mt_rand(0, max(0, $h - 2));
            $sh = mt_rand(2, max(3, (int) round($h * 0.06 * $intensity + 2)));
            if ($sy + $sh > $h) $sh = $h - $sy;
            $shift = mt_rand(-$maxShift, $maxShift);
            if ($shift === 0) continue;

            $strip = imagecreatetruecolor($w, $sh);
            imagecopy($strip, $out, 0, 0, 0, $sy, $w, $sh);

            if ($shift > 0) {
                imagecopy($out, $strip, $shift, $sy, 0, 0, $w - $shift, $sh);
                imagecopy($out, $strip, 0, $sy, $w - $shift, 0, $shift, $sh);
            } else {
                $abs = -$shift;
                imagecopy($out, $strip, 0, $sy, $abs, 0, $w - $abs, $sh);
                imagecopy($out, $strip, $w - $abs, $sy, 0, 0, $abs, $sh);
            }
            unset($strip);
        }

        // 3. Bloques corruptos (intercambio de canal / inversión / eco)
        for ($b = 0; $b < $blocks; $b++) {
            $bw = mt_rand(max(8, (int) ($w * 0.04)), max(16, (int) ($w * 0.22 * $intensity + 8)));
            $bh = mt_rand(max(4, (int) ($h * 0.02)), max(8, (int) ($h * 0.09 * $intensity + 4)));
            $bx = mt_rand(0, max(0, $w - $bw));
            $by = mt_rand(0, max(0, $h - $bh));
            $mode = mt_rand(0, 2);

            for ($y = $by; $y < $by + $bh; $y++) {
                for ($x = $bx; $x < $bx + $bw; $x++) {
                    $rgb = imagecolorat($out, $x, $y);
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $bCh = $rgb & 0xFF;
                    if ($mode === 0) {
                        // Canal rotado
                        imagesetpixel($out, $x, $y, ($bCh << 16) | ($r << 8) | $g);
                    } elseif ($mode === 1) {
                        // Saturación cian/magenta
                        imagesetpixel($out, $x, $y, ((255 - $r) << 16) | ($g << 8) | 255);
                    } else {
                        // Pixel tearing horizontal
                        $px = imagecolorat($out, $bx, $y);
                        imagesetpixel($out, $x, $y, $px);
                    }
                }
            }
        }

        return $out;
    }

    /**
     * Pixel Sort: ordena segmentos de píxeles dentro de un rango de brillo (arte glitch clásico).
     * @param array<string, mixed> $params
     */
    public static function pixelSort(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $direction = strtolower((string) ($params['direction'] ?? 'horizontal'));
        $lowTh     = max(0, min(250, (int) ($params['low_threshold'] ?? 55)));
        $highTh    = max($lowTh + 5, min(255, (int) ($params['high_threshold'] ?? 205)));
        $reverse   = !empty($params['reverse']);

        $out = imagecreatetruecolor($w, $h);
        imagecopy($out, $src, 0, 0, 0, 0, $w, $h);

        $isVert = ($direction === 'vertical');
        $outerMax = $isVert ? $w : $h;
        $innerMax = $isVert ? $h : $w;

        for ($o = 0; $o < $outerMax; $o++) {
            $spanStart = -1;
            $keys = [];
            $pixels = [];

            for ($i = 0; $i <= $innerMax; $i++) {
                $inRange = false;
                $rgb = 0;
                $luma = 0;
                if ($i < $innerMax) {
                    $rgb = $isVert ? imagecolorat($out, $o, $i) : imagecolorat($out, $i, $o);
                    $luma = (int) (0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF));
                    $inRange = ($luma >= $lowTh && $luma <= $highTh);
                }

                if ($inRange) {
                    if ($spanStart === -1) {
                        $spanStart = $i;
                        $keys = [];
                        $pixels = [];
                    }
                    // Empaquetamos luma en bits altos y color en bits bajos para usar sort() nativo en C
                    $keys[] = ($luma << 24) | ($rgb & 0xFFFFFF);
                } elseif ($spanStart !== -1) {
                    $len = count($keys);
                    if ($len > 1) {
                        if ($reverse) {
                            rsort($keys, SORT_NUMERIC);
                        } else {
                            sort($keys, SORT_NUMERIC);
                        }
                        for ($k = 0; $k < $len; $k++) {
                            $px = $keys[$k] & 0xFFFFFF;
                            $pos = $spanStart + $k;
                            if ($isVert) {
                                imagesetpixel($out, $o, $pos, $px);
                            } else {
                                imagesetpixel($out, $pos, $o, $px);
                            }
                        }
                    }
                    $spanStart = -1;
                }
            }
        }

        return $out;
    }

    /**
     * Anaglifo 3D estereoscópico.
     * @param array<string, mixed> $params
     */
    public static function anaglyph(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $offset = max(1, min(30, (int) ($params['offset'] ?? 7)));
        $mode   = strtolower((string) ($params['mode'] ?? 'red_cyan'));

        $out = imagecreatetruecolor($w, $h);
        $half = (int) floor($offset / 2);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $xl = max(0, $x - $half);
                $xr = min($w - 1, $x + ($offset - $half));

                $left = imagecolorat($src, $xl, $y);
                $right = imagecolorat($src, $xr, $y);

                $lr = ($left >> 16) & 0xFF; $lg = ($left >> 8) & 0xFF; $lb = $left & 0xFF;
                $rr = ($right >> 16) & 0xFF; $rg = ($right >> 8) & 0xFF; $rb = $right & 0xFF;

                if ($mode === 'mono') {
                    $r = (int) (0.299 * $lr + 0.587 * $lg + 0.114 * $lb);
                    $rc = (int) (0.299 * $rr + 0.587 * $rg + 0.114 * $rb);
                    $g = $rc;
                    $b = $rc;
                } elseif ($mode === 'magenta_green') {
                    $r = $lr;
                    $g = $rg;
                    $b = $lb;
                } elseif ($mode === 'dubois') {
                    $r = max(0, min(255, (int) (0.456 * $lr + 0.500 * $lg + 0.176 * $lb - 0.043 * $rr - 0.088 * $rg - 0.002 * $rb)));
                    $g = max(0, min(255, (int) (-0.040 * $lr - 0.038 * $lg - 0.016 * $lb + 0.378 * $rr + 0.734 * $rg - 0.018 * $rb)));
                    $b = max(0, min(255, (int) (-0.015 * $lr - 0.021 * $lg - 0.005 * $lb - 0.072 * $rr - 0.113 * $rg + 1.226 * $rb)));
                } else { // red_cyan clásico
                    $r = $lr;
                    $g = $rg;
                    $b = $rb;
                }

                imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
            }
        }

        return $out;
    }

    /**
     * Emulación de película fotográfica analógica (rollo, grano, viñeta y fuga de luz).
     * @param array<string, mixed> $params
     */
    public static function analogFilm(\GdImage $src, array $params): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);

        $stock     = strtolower((string) ($params['stock'] ?? 'kodachrome'));
        $grain     = max(0.0, min(1.0, (float) ($params['grain'] ?? 0.25)));
        $vignette  = max(0.0, min(1.0, (float) ($params['vignette'] ?? 0.35)));
        $lightLeak = max(0.0, min(1.0, (float) ($params['light_leak'] ?? 0.0)));

        $out = imagecreatetruecolor($w, $h);
        mt_srand(35);

        $cx = $w / 2.0;
        $cy = $h / 2.0;
        $rmax2 = $cx * $cx + $cy * $cy;
        $grainAmp = (int) round($grain * 36);

        for ($y = 0; $y < $h; $y++) {
            $dy = $y - $cy;
            $dy2 = $dy * $dy;
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($src, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                // Perfil tonal del rollo
                switch ($stock) {
                    case 'ilford_bw':
                        $l = 0.25 * $r + 0.62 * $g + 0.13 * $b;
                        $l = ($l - 128) * 1.22 + 128;
                        $r = $g = $b = $l;
                        break;
                    case 'portra':
                        // Tonos piel cálidos, sombras suaves levantadas
                        $r = $r * 1.05 + 10;
                        $g = $g * 1.01 + 7;
                        $b = $b * 0.94 + 12;
                        break;
                    case 'fuji_velvia':
                        // Saturación vibrante y contraste alto
                        $l = 0.299 * $r + 0.587 * $g + 0.114 * $b;
                        $r = ($l + ($r - $l) * 1.38 - 128) * 1.12 + 128;
                        $g = ($l + ($g - $l) * 1.38 - 128) * 1.12 + 128;
                        $b = ($l + ($b - $l) * 1.35 - 128) * 1.12 + 128;
                        break;
                    case 'cinestill':
                        // Sombras cian/teal, luces cálidas ámbar
                        $l = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255.0;
                        $r = $r * (0.94 + 0.20 * $l) + 4;
                        $g = $g * 1.02 + 2;
                        $b = $b * (1.16 - 0.22 * $l) + 12;
                        break;
                    case 'cross_process':
                        // Curva S intensa con sombras verde-azuladas y luces amarillas
                        $r = ($r - 120) * 1.28 + 128;
                        $g = ($g - 128) * 1.18 + 135;
                        $b = ($b - 135) * 0.85 + 132;
                        break;
                    case 'polaroid_fade':
                        // Negros lavados, tinte verdoso-amarillento nostálgico
                        $r = $r * 0.88 + 24;
                        $g = $g * 0.90 + 22;
                        $b = $b * 0.80 + 28;
                        break;
                    case 'kodachrome':
                    default:
                        // Rojos y dorados ricos, contraste clásico
                        $r = ($r - 128) * 1.14 + 134;
                        $g = ($g - 128) * 1.08 + 128;
                        $b = ($b - 128) * 1.04 + 118;
                        break;
                }

                // Fuga de luz cálida en el borde izquierdo/superior
                if ($lightLeak > 0.0) {
                    $lx = max(0.0, 1.0 - ($x / max(1.0, $w * 0.42)));
                    $ly = 0.55 + 0.45 * sin(($y / max(1.0, (float) $h)) * M_PI);
                    $leak = $lx * $lx * $ly * $lightLeak;
                    $r += 235.0 * $leak;
                    $g += 105.0 * $leak;
                    $b += 25.0 * $leak;
                }

                // Viñeta óptica
                if ($vignette > 0.0) {
                    $dx = $x - $cx;
                    $vf = 1.0 - $vignette * (($dx * $dx + $dy2) / $rmax2);
                    if ($vf < 0.0) $vf = 0.0;
                    $r *= $vf; $g *= $vf; $b *= $vf;
                }

                // Grano de haluro de plata
                if ($grainAmp > 0) {
                    $n = mt_rand(-$grainAmp, $grainAmp);
                    $r += $n; $g += $n; $b += $n;
                }

                $ri = max(0, min(255, (int) $r));
                $gi = max(0, min(255, (int) $g));
                $bi = max(0, min(255, (int) $b));

                imagesetpixel($out, $x, $y, ($ri << 16) | ($gi << 8) | $bi);
            }
        }

        return $out;
    }
}
