<?php
declare(strict_types=1);

if (!defined('STYLIZER_APP')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/Palettes.php';
require_once __DIR__ . '/Catalog.php';
require_once __DIR__ . '/Storage.php';
require_once __DIR__ . '/filters/DitherFilters.php';
require_once __DIR__ . '/filters/RetroFilters.php';
require_once __DIR__ . '/filters/PrintFilters.php';
require_once __DIR__ . '/filters/AnalogFilters.php';
require_once __DIR__ . '/filters/ArtFilters.php';

/**
 * Motor de procesamiento de Stylizer: carga la imagen fuente, normaliza orientación/tamaño,
 * encadena todos los filtros habilitados del pipeline y guarda el resultado + miniatura + historial.
 */
final class Engine
{
    private array $config;
    private Storage $storage;

    public function __construct(array $config, Storage $storage)
    {
        $this->config  = $config;
        $this->storage = $storage;
    }

    /**
     * Ejecuta el pipeline sobre una imagen subida y devuelve el registro generado.
     *
     * @param string $sourceId
     * @param string $originalName
     * @param array<int, array<string, mixed>> $pipeline
     * @param array<string, mixed> $outputOpts
     * @return array<string, mixed>
     */
    public function process(string $sourceId, string $originalName, array $pipeline, array $outputOpts): array
    {
        @ini_set('memory_limit', (string) $this->config['memory_limit']);
        @set_time_limit((int) $this->config['time_limit']);

        $t0 = microtime(true);

        $srcPath = $this->storage->findUploadPath($sourceId);
        if (!$srcPath || !is_file($srcPath)) {
            throw new RuntimeException('La imagen original ya no existe en el temporal. Subila nuevamente.');
        }

        $img = $this->loadGdImage($srcPath);
        $origW = imagesx($img);
        $origH = imagesy($img);

        // Ancho máximo de salida (0 = mantener original dentro del tope seguro)
        $reqWidth = isset($outputOpts['maxwidth']) ? (int) $outputOpts['maxwidth'] : (int) $this->config['default_width'];
        $maxCap = (int) $this->config['max_output_width'];
        $minCap = (int) $this->config['min_output_width'];

        if ($reqWidth <= 0) {
            $targetW = min($origW, $maxCap);
        } else {
            $targetW = max($minCap, min($maxCap, $reqWidth));
        }

        if ($origW > $targetW) {
            $targetH = max(1, (int) round($origH * ($targetW / $origW)));
            $resized = imagecreatetruecolor($targetW, $targetH);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
            unset($img);
            $img = $resized;
        }

        // Asegurar imagen truecolor con fondo neutro sólido (excepto si se conserva transparencia al final)
        $img = $this->ensureTrueColor($img);

        // Sanitizar y ejecutar el pipeline en orden
        $defs = Catalog::filters();
        $maxSteps = (int) $this->config['max_pipeline_len'];
        $appliedSteps = [];
        $stepSummary = [];

        $count = 0;
        foreach ($pipeline as $step) {
            if (!is_array($step)) {
                continue;
            }
            if (array_key_exists('enabled', $step) && !$step['enabled']) {
                continue;
            }
            $type = strtolower((string) ($step['type'] ?? ''));
            if (!isset($defs[$type])) {
                continue;
            }
            if ($count >= $maxSteps) {
                break;
            }
            $params = Catalog::sanitizeParams($type, is_array($step['params'] ?? null) ? $step['params'] : []);
            $next = $this->runFilter($img, $type, $params);
            if ($next !== $img) {
                unset($img);
                $img = $next;
            }
            $appliedSteps[] = ['type' => $type, 'enabled' => true, 'params' => $params];
            $stepSummary[] = $this->formatStepTag($defs[$type]['name'], $type, $params);
            $count++;
        }

        // Formato y calidad de salida
        $format = strtolower((string) ($outputOpts['format'] ?? 'png'));
        if (!in_array($format, $this->config['allowed_formats'], true)) {
            $format = 'png';
        }
        if ($format === 'webp' && !function_exists('imagewebp')) {
            $format = 'png';
        }
        $quality = max(30, min(100, (int) ($outputOpts['quality'] ?? 88)));

        $id = $this->storage->generateId();
        $outPath = $this->storage->getOutputPath($id, $format);
        if (!$outPath) {
            throw new RuntimeException('No se pudo determinar la ruta de salida.');
        }

        $ok = $this->saveOutput($img, $outPath, $format, $quality);
        if (!$ok || !is_file($outPath)) {
            throw new RuntimeException('Error al guardar la imagen generada.');
        }

        $this->storage->createThumbnail($img, $id);

        $outW = imagesx($img);
        $outH = imagesy($img);
        unset($img);

        $elapsedMs = (int) round((microtime(true) - $t0) * 1000);
        $bytes = (int) filesize($outPath);
        $safeBase = Storage::sanitizeFilename($originalName);

        $entry = [
            'id'            => $id,
            'source_id'     => $sourceId,
            'original_name' => $safeBase,
            'format'        => $format,
            'quality'       => $quality,
            'maxwidth'      => $reqWidth,
            'width'         => $outW,
            'height'        => $outH,
            'bytes'         => $bytes,
            'elapsed_ms'    => $elapsedMs,
            'created_at'    => time(),
            'summary'       => $stepSummary !== [] ? $stepSummary : ['Sin filtros (Redimensionado)'],
            'pipeline'      => $appliedSteps,
        ];

        $this->storage->addHistory($entry);

        $entry['url']          = 'download.php?type=output&id=' . rawurlencode($id);
        $entry['download_url'] = 'download.php?type=output&dl=1&id=' . rawurlencode($id);
        $entry['thumb_url']    = 'download.php?type=thumb&id=' . rawurlencode($id);
        $entry['source_url']   = 'download.php?type=upload&id=' . rawurlencode($sourceId);

        return $entry;
    }

    /**
     * @param array<string, mixed> $params
     */
    private function runFilter(\GdImage $img, string $type, array $params): \GdImage
    {
        return match ($type) {
            'dither'        => DitherFilters::apply($img, $params),
            'crt'           => RetroFilters::crt($img, $params),
            'ascii'         => RetroFilters::ascii($img, $params),
            'pixel_art'     => RetroFilters::pixelArt($img, $params),
            'halftone'      => PrintFilters::halftone($img, $params),
            'comic'         => PrintFilters::comic($img, $params),
            'warhol'        => PrintFilters::warhol($img, $params),
            'woodcut'       => PrintFilters::woodcut($img, $params),
            'sketch'        => PrintFilters::sketch($img, $params),
            'blueprint'     => PrintFilters::blueprint($img, $params),
            'stipple'       => PrintFilters::stipple($img, $params),
            'vhs'           => AnalogFilters::vhs($img, $params),
            'glitch'        => AnalogFilters::glitch($img, $params),
            'pixel_sort'    => AnalogFilters::pixelSort($img, $params),
            'anaglyph'      => AnalogFilters::anaglyph($img, $params),
            'analog_film'   => AnalogFilters::analogFilm($img, $params),
            'duotone'       => ArtFilters::duotone($img, $params),
            'thermal'       => ArtFilters::thermal($img, $params),
            'night_vision'  => ArtFilters::nightVision($img, $params),
            'posterize'     => ArtFilters::posterize($img, $params),
            'oil_paint'     => ArtFilters::oilPaint($img, $params),
            'stained_glass' => ArtFilters::stainedGlass($img, $params),
            'kaleidoscope'  => ArtFilters::kaleidoscope($img, $params),
            'neon_edges'    => ArtFilters::neonEdges($img, $params),
            'color_splash'  => ArtFilters::colorSplash($img, $params),
            'color_grade'   => ArtFilters::colorGrade($img, $params),
            'frame'         => ArtFilters::frame($img, $params),
            default         => $img,
        };
    }

    /**
     * @param array<string, mixed> $params
     */
    private function formatStepTag(string $name, string $type, array $params): string
    {
        return match ($type) {
            'dither'      => 'Dither ' . strtoupper((string) $params['method']) . ' / ' . strtoupper((string) $params['palette']),
            'crt'         => 'CRT ' . $params['pixel'] . 'px',
            'ascii'       => 'ASCII ' . $params['columnas'] . 'c',
            'halftone'    => 'Halftone ' . strtoupper((string) $params['mode']) . ' ' . $params['celda'] . 'px',
            'pixel_art'   => 'Pixel ' . $params['pixel_size'] . 'px',
            'analog_film' => 'Film ' . strtoupper((string) $params['stock']),
            'duotone'     => 'Duotono ' . ucfirst((string) $params['preset']),
            'thermal'     => 'Térmica ' . ucfirst((string) $params['palette']),
            default       => $name,
        };
    }

    private function loadGdImage(string $path): \GdImage
    {
        $info = @getimagesize($path);
        if (!$info) {
            throw new RuntimeException('No se pudo leer la imagen subida.');
        }

        $img = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => @imagecreatefrompng($path),
            IMAGETYPE_GIF  => @imagecreatefromgif($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            IMAGETYPE_BMP  => function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($path) : false,
            default        => @imagecreatefromstring((string) @file_get_contents($path)),
        };

        if (!$img instanceof \GdImage) {
            throw new RuntimeException('No se pudo decodificar la imagen con GD.');
        }

        // Corregir orientación EXIF de fotos de celular JPEG
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($path);
            $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
            $rotated = match ($orientation) {
                3 => imagerotate($img, 180, 0),
                6 => imagerotate($img, -90, 0),
                8 => imagerotate($img, 90, 0),
                default => false,
            };
            if ($rotated instanceof \GdImage) {
                unset($img);
                $img = $rotated;
            }
        }

        return $img;
    }

    private function ensureTrueColor(\GdImage $img): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $tc = imagecreatetruecolor($w, $h);
        // Componer transparencias de entrada sobre blanco neutro para filtros de píxel consistentes
        $white = imagecolorallocate($tc, 255, 255, 255);
        imagefilledrectangle($tc, 0, 0, $w, $h, $white);
        imagealphablending($tc, true);
        imagecopy($tc, $img, 0, 0, 0, 0, $w, $h);
        unset($img);
        return $tc;
    }

    private function saveOutput(\GdImage $img, string $path, string $format, int $quality): bool
    {
        if ($format === 'jpg') {
            return imagejpeg($img, $path, $quality);
        }
        if ($format === 'webp' && function_exists('imagewebp')) {
            return imagewebp($img, $path, $quality);
        }
        imagesavealpha($img, true);
        return imagepng($img, $path, 6);
    }
}
