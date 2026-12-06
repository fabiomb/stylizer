<?php
declare(strict_types=1);

// Stylizer — Configuración general.
// Se pueden sobrescribir valores creando un archivo config.local.php (opcional).

if (!defined('STYLIZER_APP')) {
    http_response_code(404);
    exit;
}

date_default_timezone_set('America/Argentina/Buenos_Aires');

$config = [
    'app_name'        => 'STYLIZER',
    'app_tagline'     => 'Laboratorio retro y artístico de estilizado de imágenes',

    // Límites de subida y procesamiento
    'max_upload_bytes' => 20 * 1024 * 1024, // 20 MB
    'max_pixels'       => 50_000_000,       // 50 MP (protege contra decompression bombs)
    'max_output_width' => 2400,             // ancho máximo permitido de salida
    'min_output_width' => 64,               // ancho mínimo permitido
    'default_width'    => 800,              // ancho por defecto
    'max_pipeline_len' => 10,               // cantidad máxima de filtros encadenados
    'memory_limit'     => '384M',
    'time_limit'       => 90,

    // Almacenamiento temporal e historial
    'storage_dir'      => __DIR__ . '/storage',
    'history_per_page' => 12,
    'max_history_items'=> 200,              // tope de generaciones guardadas
    'temp_ttl_hours'   => 72,               // borrado automático de archivos viejos (horas)
    'thumb_width'      => 320,

    // Formatos permitidos de entrada y salida
    'allowed_mime'     => [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/bmp',
        'image/x-ms-bmp',
    ],
    'allowed_formats'  => ['png', 'jpg', 'webp'],
];

if (is_file(__DIR__ . '/config.local.php')) {
    $local = include __DIR__ . '/config.local.php';
    if (is_array($local)) {
        $config = array_merge($config, $local);
    }
}

return $config;
