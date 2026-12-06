<?php
declare(strict_types=1);

define('STYLIZER_APP', true);

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Palettes.php';
require_once __DIR__ . '/lib/Catalog.php';
require_once __DIR__ . '/lib/Storage.php';

$storage = new Storage($config);
$initialPage = max(1, (int) ($_GET['page'] ?? 1));
$initialHistory = $storage->getHistoryPage($initialPage);

$bootstrap = [
    'app_name'        => $config['app_name'],
    'max_upload_mb'   => round($config['max_upload_bytes'] / (1024 * 1024), 1),
    'max_width'       => (int) $config['max_output_width'],
    'default_width'   => (int) $config['default_width'],
    'max_pipeline'    => (int) $config['max_pipeline_len'],
    'webp_supported'  => function_exists('imagewebp'),
    'categories'      => Catalog::categories(),
    'filters'         => Catalog::filters(),
    'palettes'        => Palettes::listMeta(),
    'presets'         => Catalog::presets(),
    'initial_history' => $initialHistory,
];

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo h($config['app_name']); ?> — <?php echo h($config['app_tagline']); ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body data-theme="dark">
<header class="topbar">
    <div class="topbar-inner">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">▓▒░</span>
            <div>
                <h1><?php echo h($config['app_name']); ?></h1>
                <p class="tagline"><?php echo h($config['app_tagline']); ?></p>
            </div>
        </div>
        <nav class="theme-switcher" aria-label="Tema visual">
            <button type="button" class="theme-btn active" data-theme-set="dark">Dark Lab</button>
            <button type="button" class="theme-btn" data-theme-set="verde">Terminal Verde</button>
            <button type="button" class="theme-btn" data-theme-set="ambar">Ámbar</button>
            <button type="button" class="theme-btn" data-theme-set="c64">C64</button>
            <button type="button" class="theme-btn" data-theme-set="light">Papel</button>
        </nav>
    </div>
</header>

<main class="container">
    <div class="workspace">
        <!-- COLUMNA IZQUIERDA: FORMULARIO Y PIPELINE -->
        <section class="panel controls-panel" aria-label="Configuración y estilos">
            <!-- 1. SUBIR IMAGEN -->
            <div class="card">
                <div class="card-head">
                    <h2>1. Imagen de entrada</h2>
                    <span class="hint">JPG, PNG, GIF, WebP, BMP (hasta <?php echo h((string) $bootstrap['max_upload_mb']); ?> MB)</span>
                </div>
                <div id="dropzone" class="dropzone" tabindex="0" role="button" aria-label="Seleccionar o arrastrar una imagen">
                    <input type="file" id="fileInput" accept="image/jpeg,image/png,image/gif,image/webp,image/bmp" hidden>
                    <div id="dropEmpty" class="drop-empty">
                        <div class="drop-icon">⬆</div>
                        <div class="drop-title">Arrastrá una imagen acá o hacé clic para elegir</div>
                        <div class="drop-sub">También podés pegar desde el portapapeles con <kbd>Ctrl+V</kbd></div>
                    </div>
                    <div id="dropLoaded" class="drop-loaded hidden">
                        <img id="sourceThumb" src="" alt="Vista previa de entrada">
                        <div class="source-meta">
                            <div id="sourceName" class="source-name"></div>
                            <div id="sourceInfo" class="source-info"></div>
                            <div class="source-actions">
                                <button type="button" id="btnChangeImg" class="btn btn-sm btn-ghost">Cambiar imagen</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. PRESETS COMBINADOS -->
            <div class="card">
                <div class="card-head">
                    <h2>2. Presets rápidos</h2>
                    <div class="head-actions">
                        <button type="button" id="btnRandom" class="btn btn-sm btn-accent-outline" title="Generar una combinación aleatoria">🎲 Sorpréndeme</button>
                    </div>
                </div>
                <div id="presetList" class="preset-grid"></div>
            </div>

            <!-- 3. PIPELINE COMBINABLE -->
            <div class="card">
                <div class="card-head">
                    <h2>3. Pipeline de estilos <span id="pipelineCount" class="badge">0</span></h2>
                    <div class="head-actions">
                        <button type="button" id="btnClearPipeline" class="btn btn-sm btn-ghost">Vaciar</button>
                        <button type="button" id="btnToggleCatalog" class="btn btn-sm btn-primary">+ Agregar filtro</button>
                    </div>
                </div>
                <p class="card-desc">Combiná los estilos que quieras en cualquier orden (ej. <em>Dithering CGA → Monitor CRT → Marco Polaroid</em>).</p>

                <!-- Catálogo desplegable para agregar filtros -->
                <div id="filterCatalog" class="catalog-drawer hidden">
                    <div class="catalog-toolbar">
                        <input type="search" id="catalogSearch" class="input" placeholder="Buscar filtro (crt, dither, halftone, vhs, glitch, thermal...)">
                        <div id="catalogTabs" class="catalog-tabs"></div>
                    </div>
                    <div id="catalogGrid" class="catalog-grid"></div>
                </div>

                <!-- Lista de filtros activos en el pipeline -->
                <div id="pipelineList" class="pipeline-list"></div>
            </div>

            <!-- 4. SALIDA Y BOTÓN GENERAR -->
            <div class="card">
                <div class="card-head">
                    <h2>4. Salida</h2>
                </div>
                <div class="output-grid">
                    <label class="field">
                        <span>Ancho máximo</span>
                        <select id="optMaxWidth" class="input">
                            <option value="320">320 px (Mini / retro)</option>
                            <option value="480">480 px</option>
                            <option value="640">640 px (VGA)</option>
                            <option value="800" selected>800 px (Estándar)</option>
                            <option value="1024">1024 px</option>
                            <option value="1280">1280 px (HD)</option>
                            <option value="1600">1600 px</option>
                            <option value="2000">2000 px</option>
                            <option value="0">Original (hasta <?php echo (int) $config['max_output_width']; ?> px)</option>
                        </select>
                    </label>
                    <label class="field">
                        <span>Formato</span>
                        <select id="optFormat" class="input">
                            <option value="png" selected>PNG (sin pérdida)</option>
                            <option value="jpg">JPG (más liviano)</option>
                            <?php if (function_exists('imagewebp')): ?>
                            <option value="webp">WebP (moderno)</option>
                            <?php endif; ?>
                        </select>
                    </label>
                    <label class="field" id="qualityField">
                        <span>Calidad <strong id="qualityVal">88%</strong></span>
                        <input type="range" id="optQuality" min="40" max="100" step="2" value="88">
                    </label>
                </div>

                <div class="generate-bar">
                    <button type="button" id="btnGenerate" class="btn btn-generate">
                        <span class="btn-label">⚡ Generar imagen</span>
                        <span class="spinner hidden" aria-hidden="true"></span>
                    </button>
                    <div class="shortcut-hint">Atajo: <kbd>Ctrl+Enter</kbd></div>
                </div>
                <div id="statusMsg" class="status-msg hidden" role="alert"></div>
            </div>
        </section>

        <!-- COLUMNA DERECHA: PREVIEW Y DESCARGA -->
        <section class="panel preview-panel" aria-label="Vista previa del resultado">
            <div class="card preview-card">
                <div class="card-head preview-head">
                    <h2>Vista previa</h2>
                    <div class="preview-modes">
                        <button type="button" class="mode-btn active" data-view="result">Resultado</button>
                        <button type="button" class="mode-btn" data-view="compare">Comparar</button>
                        <button type="button" class="mode-btn" data-view="original">Original</button>
                        <label class="pixel-toggle" title="Renderizado nítido sin suavizado para pixel art y dither">
                            <input type="checkbox" id="chkPixelated">
                            <span>Nítido 1:1</span>
                        </label>
                    </div>
                </div>

                <div id="previewStage" class="preview-stage">
                    <div id="previewPlaceholder" class="preview-placeholder">
                        <div class="placeholder-art">░▒▓█</div>
                        <p>Subí una imagen, elegí o combiná estilos y presioná <strong>Generar imagen</strong>.</p>
                    </div>

                    <div id="previewSingle" class="preview-single hidden">
                        <img id="previewImg" src="" alt="Imagen estilizada">
                    </div>

                    <div id="previewCompare" class="compare-wrap hidden">
                        <img id="cmpAfter" class="compare-img" src="" alt="Resultado">
                        <div id="cmpBeforeClip" class="compare-before">
                            <img id="cmpBefore" class="compare-img" src="" alt="Original">
                        </div>
                        <div id="cmpHandle" class="compare-handle" aria-hidden="true"><span>⇄</span></div>
                        <input type="range" id="cmpRange" class="compare-range" min="0" max="100" value="50" aria-label="Comparar antes y después">
                        <span class="cmp-label cmp-left">ORIGINAL</span>
                        <span class="cmp-label cmp-right">ESTILIZADA</span>
                    </div>

                    <div id="previewOverlay" class="preview-overlay hidden">
                        <div class="loader-box">
                            <div class="spinner lg"></div>
                            <div>Procesando filtros…</div>
                        </div>
                    </div>
                </div>

                <div id="resultBar" class="result-bar hidden">
                    <div class="result-info">
                        <div id="resultStats" class="result-stats"></div>
                        <div id="resultTags" class="result-tags"></div>
                    </div>
                    <div class="result-actions">
                        <button type="button" id="btnUseAsInput" class="btn btn-ghost" title="Usar esta salida como nueva imagen de entrada">↺ Usar como entrada</button>
                        <a id="btnDownload" href="#" class="btn btn-download" download>⬇ Descargar</a>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- HISTORIAL PAGINADO -->
    <section class="card history-section" aria-label="Historial de generaciones">
        <div class="card-head">
            <h2>Historial de generaciones <span id="historyTotal" class="badge">0</span></h2>
            <div class="head-actions">
                <span id="historyPageInfo" class="hint"></span>
                <button type="button" id="btnRefreshHistory" class="btn btn-sm btn-ghost">↻ Actualizar</button>
                <button type="button" id="btnClearHistory" class="btn btn-sm btn-danger-ghost">Limpiar todo</button>
            </div>
        </div>

        <div id="historyGrid" class="history-grid"></div>
        <div id="historyEmpty" class="history-empty hidden">
            Todavía no hay imágenes generadas en el temporal. ¡Probá subir una imagen y combinar estilos!
        </div>
        <nav id="historyPagination" class="pagination" aria-label="Paginación del historial"></nav>
    </section>
</main>

<footer class="footer">
    <span>STYLIZER — Procesador de estilos retro y artísticos en PHP + GD. Los archivos temporales se conservan automáticamente por <?php echo (int) $config['temp_ttl_hours']; ?> hs.</span>
</footer>

<script>
window.STYLIZER_BOOT = <?php echo json_encode($bootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
<script src="assets/app.js"></script>
</body>
</html>
