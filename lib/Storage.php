<?php
declare(strict_types=1);

if (!defined('STYLIZER_APP')) {
    http_response_code(404);
    exit;
}

/**
 * Gestión de almacenamiento temporal (uploads, outputs, thumbs) e historial paginado en JSON con flock.
 */
final class Storage
{
    private string $baseDir;
    private string $uploadsDir;
    private string $outputsDir;
    private string $thumbsDir;
    private string $historyFile;
    private array $config;

    public function __construct(array $config)
    {
        $this->config      = $config;
        $this->baseDir     = rtrim((string) $config['storage_dir'], '/\\');
        $this->uploadsDir  = $this->baseDir . '/uploads';
        $this->outputsDir  = $this->baseDir . '/outputs';
        $this->thumbsDir   = $this->baseDir . '/thumbs';
        $this->historyFile = $this->baseDir . '/history.json';

        $this->ensureDirs();
    }

    private function ensureDirs(): void
    {
        foreach ([$this->baseDir, $this->uploadsDir, $this->outputsDir, $this->thumbsDir] as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
        }

        // Bloquear acceso web directo a storage/ (todo se sirve vía download.php con validación)
        $htaccess = $this->baseDir . '/.htaccess';
        if (!is_file($htaccess)) {
            $rules = "Options -Indexes\n"
                . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n";
            @file_put_contents($htaccess, $rules);
        }
    }

    public function generateId(): string
    {
        return date('Ymd_His') . '_' . bin2hex(random_bytes(5));
    }

    public static function isValidId(string $id): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9_-]{8,48}$/', $id);
    }

    public static function sanitizeFilename(string $name): string
    {
        $base = pathinfo($name, PATHINFO_FILENAME);
        $base = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $base);
        $base = trim((string) $base, '-_');
        if ($base === '') {
            $base = 'imagen';
        }
        return substr($base, 0, 48);
    }

    /**
     * Guarda una imagen subida validada en storage/uploads/ y devuelve sus metadatos.
     * @return array<string, mixed>
     */
    public function saveUpload(string $tmpPath, string $originalName): array
    {
        if (!is_file($tmpPath)) {
            throw new RuntimeException('No se encontró el archivo temporal subido.');
        }

        $bytes = filesize($tmpPath);
        if ($bytes === false || $bytes <= 0 || $bytes > (int) $this->config['max_upload_bytes']) {
            throw new RuntimeException('El archivo excede el tamaño permitido o está vacío.');
        }

        $info = @getimagesize($tmpPath);
        if (!$info || empty($info[0]) || empty($info[1])) {
            throw new RuntimeException('El archivo no es una imagen válida.');
        }

        $w = (int) $info[0];
        $h = (int) $info[1];
        if ($w * $h > (int) $this->config['max_pixels']) {
            throw new RuntimeException('La imagen supera el límite máximo de megapíxeles.');
        }

        $mime = strtolower((string) ($info['mime'] ?? ''));
        if (!in_array($mime, $this->config['allowed_mime'], true)) {
            throw new RuntimeException('Formato de imagen no soportado: ' . $mime);
        }

        $extMap = [
            'image/jpeg'     => 'jpg',
            'image/png'      => 'png',
            'image/gif'      => 'gif',
            'image/webp'     => 'webp',
            'image/bmp'      => 'bmp',
            'image/x-ms-bmp' => 'bmp',
        ];
        $ext = $extMap[$mime] ?? 'png';

        $id = $this->generateId();
        $dest = $this->uploadsDir . '/' . $id . '.' . $ext;

        if (!@move_uploaded_file($tmpPath, $dest)) {
            if (!@copy($tmpPath, $dest)) {
                throw new RuntimeException('No se pudo guardar la imagen subida.');
            }
        }

        // Generar miniatura liviana para preview rápido si es muy grande
        $this->cleanupOldUploads();

        return [
            'source_id'     => $id,
            'ext'           => $ext,
            'original_name' => self::sanitizeFilename($originalName),
            'width'         => $w,
            'height'        => $h,
            'bytes'         => (int) filesize($dest),
            'mime'          => $mime,
            'url'           => 'download.php?type=upload&id=' . rawurlencode($id),
        ];
    }

    /**
     * Crea un upload reutilizable a partir de un output ya generado ("Usar como entrada").
     * @return array<string, mixed>
     */
    public function promoteOutputToUpload(string $outputId): array
    {
        $item = $this->getHistoryItem($outputId);
        if (!$item) {
            throw new RuntimeException('La generación indicada no existe.');
        }
        $srcPath = $this->getOutputPath($outputId, (string) $item['format']);
        if (!$srcPath || !is_file($srcPath)) {
            throw new RuntimeException('El archivo de salida ya no está disponible.');
        }

        $id = $this->generateId();
        $ext = (string) $item['format'];
        $dest = $this->uploadsDir . '/' . $id . '.' . $ext;
        if (!@copy($srcPath, $dest)) {
            throw new RuntimeException('No se pudo copiar la imagen como nueva entrada.');
        }

        return [
            'source_id'     => $id,
            'ext'           => $ext,
            'original_name' => self::sanitizeFilename((string) ($item['original_name'] ?? 'stylized')) . '-v2',
            'width'         => (int) $item['width'],
            'height'        => (int) $item['height'],
            'bytes'         => (int) filesize($dest),
            'mime'          => $this->formatToMime($ext),
            'url'           => 'download.php?type=upload&id=' . rawurlencode($id),
        ];
    }

    public function findUploadPath(string $sourceId): ?string
    {
        if (!self::isValidId($sourceId)) {
            return null;
        }
        foreach (['jpg', 'png', 'webp', 'gif', 'bmp'] as $ext) {
            $path = $this->uploadsDir . '/' . $sourceId . '.' . $ext;
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    public function getOutputPath(string $id, string $format): ?string
    {
        if (!self::isValidId($id)) {
            return null;
        }
        $ext = in_array($format, ['png', 'jpg', 'webp'], true) ? $format : 'png';
        return $this->outputsDir . '/' . $id . '.' . $ext;
    }

    public function getThumbPath(string $id): ?string
    {
        if (!self::isValidId($id)) {
            return null;
        }
        return $this->thumbsDir . '/' . $id . '.jpg';
    }

    public function createThumbnail(\GdImage $img, string $id): void
    {
        $path = $this->getThumbPath($id);
        if (!$path) {
            return;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $tw = min($w, (int) $this->config['thumb_width']);
        $th = max(1, (int) round($h * ($tw / max(1, $w))));

        $thumb = imagecreatetruecolor($tw, $th);
        // Fondo oscuro neutro para PNGs con transparencia (como ASCII)
        $bg = imagecolorallocate($thumb, 18, 20, 26);
        imagefilledrectangle($thumb, 0, 0, $tw, $th, $bg);
        imagealphablending($thumb, true);
        imagecopyresampled($thumb, $img, 0, 0, 0, 0, $tw, $th, $w, $h);
        @imagejpeg($thumb, $path, 82);
        unset($thumb);
    }

    /**
     * Registra una nueva generación en history.json (con bloqueo exclusivo) y ejecuta limpieza.
     * @param array<string, mixed> $entry
     */
    public function addHistory(array $entry): void
    {
        $this->withHistoryLock(function (array &$items) use ($entry): void {
            array_unshift($items, $entry);
            $this->pruneHistoryList($items);
        });
    }

    /**
     * Devuelve historial paginado.
     * @return array{items:array<int,array<string,mixed>>, page:int, per_page:int, total:int, total_pages:int}
     */
    public function getHistoryPage(int $page = 1, ?int $perPage = null): array
    {
        $perPage = max(1, min(48, $perPage ?? (int) $this->config['history_per_page']));
        $items = $this->readHistory();

        // Filtrar entradas cuyo archivo ya no exista
        $valid = [];
        foreach ($items as $it) {
            $id = (string) ($it['id'] ?? '');
            $fmt = (string) ($it['format'] ?? 'png');
            $p = $this->getOutputPath($id, $fmt);
            if ($p && is_file($p)) {
                $it['url'] = 'download.php?type=output&id=' . rawurlencode($id);
                $it['download_url'] = 'download.php?type=output&dl=1&id=' . rawurlencode($id);
                $it['thumb_url'] = is_file((string) $this->getThumbPath($id))
                    ? 'download.php?type=thumb&id=' . rawurlencode($id)
                    : $it['url'];
                $srcId = (string) ($it['source_id'] ?? '');
                $it['source_url'] = ($srcId !== '' && $this->findUploadPath($srcId) !== null)
                    ? 'download.php?type=upload&id=' . rawurlencode($srcId)
                    : null;
                $valid[] = $it;
            }
        }

        $total = count($valid);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($totalPages, $page));
        $offset = ($page - 1) * $perPage;
        $slice = array_slice($valid, $offset, $perPage);

        return [
            'items'       => $slice,
            'page'        => $page,
            'per_page'    => $perPage,
            'total'       => $total,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getHistoryItem(string $id): ?array
    {
        if (!self::isValidId($id)) {
            return null;
        }
        foreach ($this->readHistory() as $it) {
            if (($it['id'] ?? '') === $id) {
                return $it;
            }
        }
        return null;
    }

    public function deleteHistoryItem(string $id): bool
    {
        if (!self::isValidId($id)) {
            return false;
        }
        $deleted = false;
        $this->withHistoryLock(function (array &$items) use ($id, &$deleted): void {
            $next = [];
            foreach ($items as $it) {
                if (($it['id'] ?? '') === $id) {
                    $this->removeFilesForEntry($it);
                    $deleted = true;
                } else {
                    $next[] = $it;
                }
            }
            $items = $next;
        });
        return $deleted;
    }

    public function clearHistory(): int
    {
        $count = 0;
        $this->withHistoryLock(function (array &$items) use (&$count): void {
            $count = count($items);
            foreach ($items as $it) {
                $this->removeFilesForEntry($it);
            }
            $items = [];
        });
        return $count;
    }

    public function formatToMime(string $format): string
    {
        return match (strtolower($format)) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp'        => 'image/webp',
            'gif'         => 'image/gif',
            'bmp'         => 'image/bmp',
            default       => 'image/png',
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readHistory(): array
    {
        if (!is_file($this->historyFile)) {
            return [];
        }
        $raw = @file_get_contents($this->historyFile);
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    private function withHistoryLock(callable $fn): void
    {
        $fp = @fopen($this->historyFile, 'c+b');
        if (!$fp) {
            return;
        }
        if (flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $items = (is_string($raw) && $raw !== '') ? json_decode($raw, true) : [];
            if (!is_array($items)) {
                $items = [];
            }

            $fn($items);

            rewind($fp);
            ftruncate($fp, 0);
            fwrite($fp, json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private function pruneHistoryList(array &$items): void
    {
        $maxItems = max(10, (int) $this->config['max_history_items']);
        $cutoff = time() - max(1, (int) $this->config['temp_ttl_hours']) * 3600;

        $kept = [];
        foreach ($items as $it) {
            $created = (int) ($it['created_at'] ?? 0);
            if (count($kept) >= $maxItems || ($created > 0 && $created < $cutoff)) {
                $this->removeFilesForEntry($it);
            } else {
                $kept[] = $it;
            }
        }
        $items = $kept;
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function removeFilesForEntry(array $entry): void
    {
        $id = (string) ($entry['id'] ?? '');
        $fmt = (string) ($entry['format'] ?? 'png');
        $out = $this->getOutputPath($id, $fmt);
        if ($out && is_file($out)) {
            @unlink($out);
        }
        $thumb = $this->getThumbPath($id);
        if ($thumb && is_file($thumb)) {
            @unlink($thumb);
        }
    }

    private function cleanupOldUploads(): void
    {
        $cutoff = time() - max(1, (int) $this->config['temp_ttl_hours']) * 3600;
        $files = @glob($this->uploadsDir . '/*');
        if (!is_array($files)) {
            return;
        }
        foreach ($files as $f) {
            if (is_file($f) && (@filemtime($f) ?: time()) < $cutoff) {
                @unlink($f);
            }
        }
    }
}
