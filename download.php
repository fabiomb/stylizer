<?php
declare(strict_types=1);

define('STYLIZER_APP', true);

ini_set('display_errors', '0');
error_reporting(E_ALL);

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Storage.php';

$storage = new Storage($config);

$type = strtolower(trim((string) ($_GET['type'] ?? 'output')));
$id   = trim((string) ($_GET['id'] ?? ''));
$dl   = !empty($_GET['dl']);

if (!Storage::isValidId($id)) {
    http_response_code(400);
    exit('ID inválido');
}

$filePath = null;
$mime = 'application/octet-stream';
$downloadName = 'stylizer-' . $id . '.png';

if ($type === 'upload') {
    $filePath = $storage->findUploadPath($id);
    if ($filePath) {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mime = $storage->formatToMime($ext);
        $downloadName = 'original-' . $id . '.' . $ext;
    }
} elseif ($type === 'thumb') {
    $filePath = $storage->getThumbPath($id);
    $mime = 'image/jpeg';
    $downloadName = 'thumb-' . $id . '.jpg';
} else {
    $item = $storage->getHistoryItem($id);
    if ($item) {
        $fmt = (string) ($item['format'] ?? 'png');
        $filePath = $storage->getOutputPath($id, $fmt);
        $mime = $storage->formatToMime($fmt);
        $base = Storage::sanitizeFilename((string) ($item['original_name'] ?? 'imagen'));
        $slug = 'stylized';
        if (!empty($item['pipeline']) && is_array($item['pipeline'])) {
            $types = array_map(static fn ($s) => (string) ($s['type'] ?? ''), array_slice($item['pipeline'], 0, 3));
            $types = array_filter($types);
            if ($types !== []) {
                $slug = implode('-', $types);
            }
        }
        $downloadName = 'stylizer-' . $base . '-' . $slug . '.' . $fmt;
    } else {
        // Fallback si el archivo existe aunque haya salido del índice
        foreach (['png', 'jpg', 'webp'] as $ext) {
            $cand = $storage->getOutputPath($id, $ext);
            if ($cand && is_file($cand)) {
                $filePath = $cand;
                $mime = $storage->formatToMime($ext);
                $downloadName = 'stylizer-' . $id . '.' . $ext;
                break;
            }
        }
    }
}

if (!$filePath || !is_file($filePath)) {
    http_response_code(404);
    exit('Archivo no encontrado');
}

$mtime = filemtime($filePath) ?: time();
$size  = filesize($filePath) ?: 0;
$etag  = '"' . md5($filePath . '|' . $mtime . '|' . $size) . '"';

header('Content-Type: ' . $mime);
header('Content-Length: ' . $size);
header('X-Content-Type-Options: nosniff');
header('ETag: ' . $etag);
header('Cache-Control: private, max-age=86400');

if ($dl) {
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
} else {
    header('Content-Disposition: inline; filename="' . $downloadName . '"');
    if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
        http_response_code(304);
        exit;
    }
}

readfile($filePath);
exit;
