<?php
declare(strict_types=1);

define('STYLIZER_APP', true);

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Engine.php';

$storage = new Storage($config);
$engine  = new Engine($config, $storage);

$action = strtolower(trim((string) ($_GET['action'] ?? $_POST['action'] ?? '')));

function jsonResponse(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    if (!extension_loaded('gd')) {
        jsonResponse(['ok' => false, 'error' => 'La extensión PHP GD no está habilitada en el servidor.'], 500);
    }

    switch ($action) {
        case 'upload':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                jsonResponse(['ok' => false, 'error' => 'Método no permitido.'], 405);
            }
            if (empty($_FILES['image']) || !is_array($_FILES['image'])) {
                jsonResponse(['ok' => false, 'error' => 'No se recibió ninguna imagen.'], 400);
            }
            $file = $_FILES['image'];
            if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                jsonResponse(['ok' => false, 'error' => uploadErrorMessage((int) ($file['error'] ?? -1))], 400);
            }
            $uploaded = $storage->saveUpload((string) $file['tmp_name'], (string) ($file['name'] ?? 'imagen.png'));
            jsonResponse(['ok' => true, 'upload' => $uploaded]);

        case 'generate':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                jsonResponse(['ok' => false, 'error' => 'Método no permitido.'], 405);
            }

            $sourceId = trim((string) ($_POST['source_id'] ?? ''));
            $originalName = trim((string) ($_POST['original_name'] ?? 'imagen'));

            // Permitir subir la imagen y generar en una sola petición
            if (!empty($_FILES['image']) && is_array($_FILES['image']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $uploaded = $storage->saveUpload((string) $_FILES['image']['tmp_name'], (string) ($_FILES['image']['name'] ?? 'imagen.png'));
                $sourceId = (string) $uploaded['source_id'];
                $originalName = (string) $uploaded['original_name'];
            } else {
                $uploaded = null;
            }

            if ($sourceId === '' || !Storage::isValidId($sourceId)) {
                jsonResponse(['ok' => false, 'error' => 'Subí o seleccioná una imagen primero.'], 400);
            }

            $pipelineJson = (string) ($_POST['pipeline'] ?? '[]');
            $pipeline = json_decode($pipelineJson, true);
            if (!is_array($pipeline)) {
                jsonResponse(['ok' => false, 'error' => 'Configuración de filtros inválida.'], 400);
            }

            $outputOpts = [
                'maxwidth' => isset($_POST['maxwidth']) ? (int) $_POST['maxwidth'] : (int) $config['default_width'],
                'format'   => (string) ($_POST['format'] ?? 'png'),
                'quality'  => isset($_POST['quality']) ? (int) $_POST['quality'] : 88,
            ];

            $result = $engine->process($sourceId, $originalName, $pipeline, $outputOpts);
            jsonResponse([
                'ok'     => true,
                'result' => $result,
                'upload' => $uploaded,
            ]);

        case 'promote':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                jsonResponse(['ok' => false, 'error' => 'Método no permitido.'], 405);
            }
            $id = trim((string) ($_POST['id'] ?? ''));
            if (!Storage::isValidId($id)) {
                jsonResponse(['ok' => false, 'error' => 'ID inválido.'], 400);
            }
            $upload = $storage->promoteOutputToUpload($id);
            jsonResponse(['ok' => true, 'upload' => $upload]);

        case 'history':
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : null;
            $data = $storage->getHistoryPage($page, $perPage);
            jsonResponse(['ok' => true, 'history' => $data]);

        case 'delete':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                jsonResponse(['ok' => false, 'error' => 'Método no permitido.'], 405);
            }
            $id = trim((string) ($_POST['id'] ?? ''));
            if (!Storage::isValidId($id)) {
                jsonResponse(['ok' => false, 'error' => 'ID inválido.'], 400);
            }
            $deleted = $storage->deleteHistoryItem($id);
            jsonResponse(['ok' => $deleted, 'deleted' => $deleted]);

        case 'clear':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                jsonResponse(['ok' => false, 'error' => 'Método no permitido.'], 405);
            }
            $removed = $storage->clearHistory();
            jsonResponse(['ok' => true, 'removed' => $removed]);

        default:
            jsonResponse(['ok' => false, 'error' => 'Acción desconocida.'], 400);
    }
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 400);
}

function uploadErrorMessage(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La imagen supera el límite máximo permitido por el servidor.',
        UPLOAD_ERR_PARTIAL                        => 'La subida quedó incompleta. Intentá nuevamente.',
        UPLOAD_ERR_NO_FILE                        => 'No se seleccionó ningún archivo.',
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Error de escritura temporal en el servidor.',
        default                                   => 'Error al subir el archivo (código ' . $code . ').',
    };
}
