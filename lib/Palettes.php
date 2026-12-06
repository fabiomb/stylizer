<?php
declare(strict_types=1);

if (!defined('STYLIZER_APP')) {
    http_response_code(404);
    exit;
}

/**
 * Paletas retro, clásicas, artísticas y dinámicas para Dithering, Pixel Art y Cuantización.
 * Incluye el 100% de las paletas de mini-postrev + colección extendida.
 */
final class Palettes
{
    /**
     * Lista de paletas disponibles con metadatos para la UI.
     * @return array<string, array{label:string, group:string, colors:int, preview:array<int,string>}>
     */
    public static function listMeta(): array
    {
        return [
            // --- Clásicas mini-postrev ---
            'bn'            => ['label' => 'Blanco y Negro (1-bit)', 'group' => 'Clásicas', 'colors' => 2,  'preview' => ['#000000', '#ffffff']],
            'gris4'         => ['label' => '4 Grises',               'group' => 'Clásicas', 'colors' => 4,  'preview' => ['#000000', '#555555', '#aaaaaa', '#ffffff']],
            'gris16'        => ['label' => '16 Grises',              'group' => 'Clásicas', 'colors' => 16, 'preview' => ['#000000', '#444444', '#999999', '#ffffff']],
            'ega'           => ['label' => 'IBM EGA (16 col)',       'group' => 'Retro PC', 'colors' => 16, 'preview' => ['#0000aa', '#00aa00', '#aa0000', '#ffff55']],
            'cga'           => ['label' => 'IBM CGA Alta (CMW)',     'group' => 'Retro PC', 'colors' => 4,  'preview' => ['#000000', '#55ffff', '#ff55ff', '#ffffff']],
            'cga0'          => ['label' => 'IBM CGA Paleta 0',       'group' => 'Retro PC', 'colors' => 4,  'preview' => ['#000000', '#00aa00', '#aa0000', '#aa5500']],
            'rgb'           => ['label' => 'RGB Aditivo (4 col)',    'group' => 'Retro PC', 'colors' => 4,  'preview' => ['#000000', '#ff0000', '#00ff00', '#0000ff']],
            'mono_verde'    => ['label' => 'Fósforo Verde (4)',      'group' => 'Fósforo',  'colors' => 4,  'preview' => ['#000000', '#115511', '#22aa22', '#33ff33']],
            'mono_ambar'    => ['label' => 'Fósforo Ámbar (4)',      'group' => 'Fósforo',  'colors' => 4,  'preview' => ['#000000', '#553b00', '#aa7500', '#ffb000']],
            'mono_azul'     => ['label' => 'Fósforo Azul (4)',       'group' => 'Fósforo',  'colors' => 4,  'preview' => ['#000000', '#113355', '#2266aa', '#3399ff']],
            'mono_custom'   => ['label' => 'Monocromo Custom (4)',   'group' => 'Fósforo',  'colors' => 4,  'preview' => ['#000000', '#552244', '#aa4488', '#ff66cc']],

            // --- Consolas y Home Computers ---
            'gameboy'       => ['label' => 'Game Boy DMG-01 (4)',    'group' => 'Consolas', 'colors' => 4,  'preview' => ['#0f380f', '#306230', '#8bac0f', '#9bbc0f']],
            'gameboy_pocket'=> ['label' => 'Game Boy Pocket (4)',    'group' => 'Consolas', 'colors' => 4,  'preview' => ['#181818', '#4a5138', '#8c926b', '#c5caa4']],
            'c64'           => ['label' => 'Commodore 64 (16)',      'group' => 'Consolas', 'colors' => 16, 'preview' => ['#352879', '#6c5eb5', '#70a4b2', '#b8c76f']],
            'zx_spectrum'   => ['label' => 'ZX Spectrum (15)',       'group' => 'Consolas', 'colors' => 15, 'preview' => ['#0000d7', '#d70000', '#00d700', '#ffff00']],
            'pico8'         => ['label' => 'PICO-8 (16)',            'group' => 'Consolas', 'colors' => 16, 'preview' => ['#1d2b53', '#ff004d', '#00e436', '#ffec27']],
            'nes'           => ['label' => 'NES Clásica (16)',       'group' => 'Consolas', 'colors' => 16, 'preview' => ['#0058f8', '#f83800', '#00a800', '#f8b800']],
            'amstrad'       => ['label' => 'Amstrad CPC (27)',       'group' => 'Consolas', 'colors' => 27, 'preview' => ['#000080', '#ff0080', '#00ff80', '#ffff00']],
            'apple2'        => ['label' => 'Apple II Hi-Res (6)',    'group' => 'Retro PC', 'colors' => 6,  'preview' => ['#000000', '#d043e5', '#43c300', '#ff6a3c']],
            'mac16'         => ['label' => 'Macintosh System (16)',  'group' => 'Retro PC', 'colors' => 16, 'preview' => ['#0000d4', '#dd0806', '#008011', '#fcf305']],
            'web64'         => ['label' => 'Cubo RGB 4×4×4 (64)',    'group' => 'Retro PC', 'colors' => 64, 'preview' => ['#000000', '#aa5500', '#55aa55', '#55aaff']],

            // --- Artísticas y Temáticas ---
            'cmyk'          => ['label' => 'Imprenta CMYK+W (5)',    'group' => 'Artísticas', 'colors' => 5,  'preview' => ['#000000', '#00ffff', '#ff00ff', '#ffff00']],
            'sepia8'        => ['label' => 'Sepia Vintage (8)',      'group' => 'Artísticas', 'colors' => 8,  'preview' => ['#1a0f07', '#5c3a21', '#a67b5b', '#f2dfc4']],
            'vaporwave'     => ['label' => 'Vaporwave (8)',          'group' => 'Artísticas', 'colors' => 8,  'preview' => ['#1a0933', '#ff2a6d', '#05d9e8', '#ffd319']],
            'cyberpunk'     => ['label' => 'Cyberpunk Neon (8)',     'group' => 'Artísticas', 'colors' => 8,  'preview' => ['#0d0221', '#ff007f', '#00f0ff', '#fcee09']],
            'nord'          => ['label' => 'Nordic (8)',             'group' => 'Artísticas', 'colors' => 8,  'preview' => ['#2e3440', '#5e81ac', '#88c0d0', '#eceff4']],
            'gruvbox'       => ['label' => 'Gruvbox Retro (12)',     'group' => 'Artísticas', 'colors' => 12, 'preview' => ['#282828', '#cc241d', '#98971a', '#fabd2f']],
            'sunset'        => ['label' => 'Atardecer (8)',          'group' => 'Artísticas', 'colors' => 8,  'preview' => ['#1b0c2e', '#9b1d4e', '#f26430', '#ffe07d']],
            'blueprint'     => ['label' => 'Cianotipo / Blueprint (6)','group' => 'Artísticas', 'colors' => 6, 'preview' => ['#071e3d', '#0d47a1', '#42a5f5', '#eef6ff']],
            'riso_pink_teal'=> ['label' => 'Riso Pink & Teal (4)',   'group' => 'Artísticas', 'colors' => 4,  'preview' => ['#1d2a44', '#00838a', '#ff48b0', '#f7f3e8']],
            'duotone_custom'=> ['label' => 'Duotono Custom (6)',     'group' => 'Custom',     'colors' => 6,  'preview' => ['#1a103d', '#6d307a', '#d0626f', '#ffe699']],
            'adaptive16'    => ['label' => 'Adaptativa (16 colores)','group' => 'Adaptativa', 'colors' => 16, 'preview' => ['#222222', '#666666', '#aaaaaa', '#eeeeee']],
            'adaptive32'    => ['label' => 'Adaptativa (32 colores)','group' => 'Adaptativa', 'colors' => 32, 'preview' => ['#222222', '#666666', '#aaaaaa', '#eeeeee']],
        ];
    }

    /**
     * Convierte un hex '#RRGGBB' o 'RRGGBB' en [r, g, b].
     * @return array{0:int,1:int,2:int}
     */
    public static function hexToRgb(string $hex, array $fallback = [51, 255, 51]): array
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3 && ctype_xdigit($hex)) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) === 6 && ctype_xdigit($hex)) {
            return [
                (int) hexdec(substr($hex, 0, 2)),
                (int) hexdec(substr($hex, 2, 2)),
                (int) hexdec(substr($hex, 4, 2)),
            ];
        }
        return [$fallback[0], $fallback[1], $fallback[2]];
    }

    /**
     * Construye rampa monocroma de negro al color especificado.
     * @return array<int, array{0:int,1:int,2:int}>
     */
    public static function monoRamp(int $r, int $g, int $b, int $steps = 4): array
    {
        $p = [];
        $den = max(1, $steps - 1);
        for ($i = 0; $i < $steps; $i++) {
            $f = $i / $den;
            $p[] = [(int) round($r * $f), (int) round($g * $f), (int) round($b * $f)];
        }
        return $p;
    }

    /**
     * Construye rampa entre dos colores (sombras -> luces).
     * @param array{0:int,1:int,2:int} $dark
     * @param array{0:int,1:int,2:int} $light
     * @return array<int, array{0:int,1:int,2:int}>
     */
    public static function gradientRamp(array $dark, array $light, int $steps = 6): array
    {
        $p = [];
        $den = max(1, $steps - 1);
        for ($i = 0; $i < $steps; $i++) {
            $f = $i / $den;
            $p[] = [
                (int) round($dark[0] + ($light[0] - $dark[0]) * $f),
                (int) round($dark[1] + ($light[1] - $dark[1]) * $f),
                (int) round($dark[2] + ($light[2] - $dark[2]) * $f),
            ];
        }
        return $p;
    }

    /**
     * Extrae una paleta adaptativa de N colores desde la propia imagen usando GD.
     * @return array<int, array{0:int,1:int,2:int}>
     */
    public static function extractAdaptive(\GdImage $img, int $maxColors = 16): array
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $sampleW = min($w, 256);
        $sampleH = max(1, (int) round($h * ($sampleW / max(1, $w))));
        $tmp = imagecreatetruecolor($sampleW, $sampleH);
        imagecopyresampled($tmp, $img, 0, 0, 0, 0, $sampleW, $sampleH, $w, $h);
        imagetruecolortopalette($tmp, false, max(2, min(255, $maxColors)));
        $total = imagecolorstotal($tmp);
        $palette = [];
        for ($i = 0; $i < $total; $i++) {
            $c = imagecolorsforindex($tmp, $i);
            $palette[] = [(int) $c['red'], (int) $c['green'], (int) $c['blue']];
        }
        unset($tmp);
        return $palette !== [] ? $palette : [[0, 0, 0], [255, 255, 255]];
    }

    /**
     * Devuelve la lista de colores RGB [[r,g,b], ...] para la paleta indicada.
     * @return array<int, array{0:int,1:int,2:int}>
     */
    public static function get(
        string $name,
        string $customColor1 = '#33ff33',
        string $customColor2 = '#ffe699',
        ?\GdImage $sourceImg = null
    ): array {
        $name = strtolower(trim($name));

        // Compatibilidad directa con formato mini-postrev: 'mono:#RRGGBB'
        if (str_starts_with($name, 'mono:')) {
            [$r, $g, $b] = self::hexToRgb(substr($name, 5));
            return self::monoRamp($r, $g, $b, 4);
        }

        switch ($name) {
            case 'bn':
                return [[0, 0, 0], [255, 255, 255]];

            case 'cga':
                return [[0, 0, 0], [85, 255, 255], [255, 85, 255], [255, 255, 255]];

            case 'cga0':
                return [[0, 0, 0], [0, 170, 0], [170, 0, 0], [170, 85, 0]];

            case 'rgb':
                return [[0, 0, 0], [255, 0, 0], [0, 255, 0], [0, 0, 255]];

            case 'gris4':
                return [[0, 0, 0], [85, 85, 85], [170, 170, 170], [255, 255, 255]];

            case 'gris16':
                $p = [];
                for ($i = 0; $i < 16; $i++) {
                    $v = (int) round($i * 255 / 15);
                    $p[] = [$v, $v, $v];
                }
                return $p;

            case 'mono_verde':
                return self::monoRamp(51, 255, 51, 4);

            case 'mono_ambar':
                return self::monoRamp(255, 176, 0, 4);

            case 'mono_azul':
                return self::monoRamp(51, 153, 255, 4);

            case 'mono_custom':
                [$r, $g, $b] = self::hexToRgb($customColor1);
                return self::monoRamp($r, $g, $b, 4);

            case 'duotone_custom':
                $dark = self::hexToRgb($customColor1, [26, 16, 61]);
                $light = self::hexToRgb($customColor2, [255, 230, 153]);
                return self::gradientRamp($dark, $light, 6);

            case 'gameboy':
                return [[15, 56, 15], [48, 98, 48], [139, 172, 15], [155, 188, 15]];

            case 'gameboy_pocket':
                return [[24, 24, 24], [74, 81, 56], [140, 146, 107], [197, 202, 164]];

            case 'c64':
                return [
                    [0, 0, 0], [255, 255, 255], [136, 0, 0], [170, 255, 238],
                    [204, 68, 204], [0, 204, 85], [0, 0, 170], [238, 238, 119],
                    [221, 136, 85], [102, 68, 0], [255, 119, 119], [51, 51, 51],
                    [119, 119, 119], [170, 255, 102], [0, 136, 255], [187, 187, 187],
                ];

            case 'zx_spectrum':
                return [
                    [0, 0, 0], [0, 0, 215], [215, 0, 0], [215, 0, 215],
                    [0, 215, 0], [0, 215, 215], [215, 215, 0], [215, 215, 215],
                    [0, 0, 255], [255, 0, 0], [255, 0, 255], [0, 255, 0],
                    [0, 255, 255], [255, 255, 0], [255, 255, 255],
                ];

            case 'pico8':
                return [
                    [0, 0, 0], [29, 43, 83], [126, 37, 83], [0, 135, 81],
                    [171, 82, 54], [95, 87, 79], [194, 195, 199], [255, 241, 232],
                    [255, 0, 77], [255, 163, 0], [255, 236, 39], [0, 228, 54],
                    [41, 173, 255], [131, 118, 156], [255, 119, 168], [255, 204, 170],
                ];

            case 'nes':
                return [
                    [0, 0, 0], [252, 252, 252], [188, 188, 188], [124, 124, 124],
                    [0, 88, 248], [60, 188, 252], [104, 68, 252], [216, 0, 204],
                    [228, 0, 88], [248, 56, 0], [228, 92, 16], [172, 124, 0],
                    [248, 184, 0], [0, 168, 0], [0, 168, 68], [0, 136, 136],
                ];

            case 'amstrad':
                $p = [];
                foreach ([0, 128, 255] as $r) {
                    foreach ([0, 128, 255] as $g) {
                        foreach ([0, 128, 255] as $b) {
                            $p[] = [$r, $g, $b];
                        }
                    }
                }
                return $p;

            case 'apple2':
                return [
                    [0, 0, 0], [255, 255, 255], [208, 67, 229],
                    [67, 195, 0], [255, 106, 60], [16, 164, 227],
                ];

            case 'mac16':
                return [
                    [255, 255, 255], [252, 243, 5], [255, 100, 2], [221, 8, 6],
                    [242, 8, 132], [70, 0, 165], [0, 0, 212], [2, 171, 234],
                    [31, 183, 20], [0, 100, 17], [86, 44, 5], [144, 113, 58],
                    [192, 192, 192], [128, 128, 128], [64, 64, 64], [0, 0, 0],
                ];

            case 'web64':
                $p = [];
                foreach ([0, 85, 170, 255] as $r) {
                    foreach ([0, 85, 170, 255] as $g) {
                        foreach ([0, 85, 170, 255] as $b) {
                            $p[] = [$r, $g, $b];
                        }
                    }
                }
                return $p;

            case 'cmyk':
                return [[0, 0, 0], [0, 255, 255], [255, 0, 255], [255, 255, 0], [255, 255, 255]];

            case 'sepia8':
                return [
                    [20, 11, 5], [48, 28, 14], [82, 50, 27], [118, 76, 44],
                    [154, 106, 68], [189, 142, 102], [220, 184, 148], [246, 229, 204],
                ];

            case 'vaporwave':
                return [
                    [17, 6, 36], [46, 17, 89], [116, 26, 138], [255, 42, 109],
                    [255, 113, 206], [5, 217, 232], [1, 205, 254], [255, 241, 232],
                ];

            case 'cyberpunk':
                return [
                    [10, 4, 24], [34, 12, 66], [255, 0, 127], [255, 78, 0],
                    [252, 238, 9], [0, 240, 255], [122, 4, 235], [238, 245, 255],
                ];

            case 'nord':
                return [
                    [46, 52, 64], [59, 66, 82], [76, 86, 106], [94, 129, 172],
                    [136, 192, 208], [163, 190, 140], [191, 97, 106], [236, 239, 244],
                ];

            case 'gruvbox':
                return [
                    [40, 40, 40], [60, 56, 54], [146, 131, 116], [235, 219, 178],
                    [204, 36, 29], [251, 73, 52], [152, 151, 26], [184, 187, 38],
                    [215, 153, 33], [250, 189, 47], [69, 133, 136], [177, 98, 134],
                ];

            case 'sunset':
                return [
                    [22, 10, 40], [72, 16, 68], [138, 26, 78], [202, 54, 62],
                    [240, 104, 48], [252, 162, 66], [255, 218, 120], [255, 248, 224],
                ];

            case 'blueprint':
                return [
                    [6, 24, 56], [12, 48, 108], [22, 82, 168],
                    [58, 134, 214], [146, 198, 244], [242, 248, 255],
                ];

            case 'riso_pink_teal':
                return [[26, 36, 62], [0, 131, 138], [255, 72, 176], [247, 243, 232]];

            case 'adaptive16':
                return $sourceImg ? self::extractAdaptive($sourceImg, 16) : self::get('ega');

            case 'adaptive32':
                return $sourceImg ? self::extractAdaptive($sourceImg, 32) : self::get('ega');

            case 'ega':
            default:
                return [
                    [0, 0, 0], [0, 0, 170], [0, 170, 0], [0, 170, 170],
                    [170, 0, 0], [170, 0, 170], [170, 85, 0], [170, 170, 170],
                    [85, 85, 85], [85, 85, 255], [85, 255, 85], [85, 255, 255],
                    [255, 85, 85], [255, 85, 255], [255, 255, 85], [255, 255, 255],
                ];
        }
    }

    /**
     * Encuentra el índice del color más cercano en la paleta (distancia perceptual ponderada RGB).
     * @param array<int, array{0:int,1:int,2:int}> $palette
     */
    public static function nearestIndex(float $r, float $g, float $b, array $palette): int
    {
        $best = 0;
        $bestD = PHP_FLOAT_MAX;
        foreach ($palette as $i => $c) {
            $dr = $r - $c[0];
            $dg = $g - $c[1];
            $db = $b - $c[2];
            // Ponderación perceptual rápida (redmean simplificado)
            $d = 0.299 * $dr * $dr + 0.587 * $dg * $dg + 0.114 * $db * $db;
            if ($d < $bestD) {
                $bestD = $d;
                $best = $i;
            }
        }
        return $best;
    }
}
