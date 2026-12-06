<?php
declare(strict_types=1);

if (!defined('STYLIZER_APP')) {
    http_response_code(404);
    exit;
}

/**
 * Catálogo maestro de filtros, categorías, parámetros y presets combinables.
 * Sirve tanto para generar dinámicamente los controles en el frontend como para validar
 * y sanitizar los parámetros en el backend.
 */
final class Catalog
{
    /**
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'retro'   => 'Retro, Dither & CRT',
            'print'   => 'Imprenta, Cómic & Dibujo',
            'analog'  => 'Analógico, VHS & Glitch',
            'art'     => 'Artístico, Óptico & Color',
            'utility' => 'Ajustes & Marcos',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function filters(): array
    {
        $paletteOptions = [];
        foreach (Palettes::listMeta() as $key => $meta) {
            $paletteOptions[$key] = $meta['label'];
        }
        $pixelPalettes = ['none' => 'Colores originales (sin paleta)'] + $paletteOptions;

        return [
            // ================= RETRO, DITHER & CRT =================
            'dither' => [
                'id'          => 'dither',
                'name'        => 'Dithering',
                'category'    => 'retro',
                'icon'        => '▓',
                'description' => 'Difusión de error (Atkinson, Floyd, Jarvis, Stucki, Burkes, Sierra) o Bayer ordenado con 30+ paletas.',
                'params'      => [
                    'method' => [
                        'type' => 'select', 'label' => 'Algoritmo', 'default' => 'atkinson',
                        'options' => [
                            'atkinson'         => 'Atkinson (Mac clásico)',
                            'floyd'            => 'Floyd-Steinberg',
                            'jarvis'           => 'Jarvis-Judice-Ninke',
                            'stucki'           => 'Stucki',
                            'burkes'           => 'Burkes',
                            'sierra'           => 'Sierra-3',
                            'two_row_sierra'   => 'Two-Row Sierra',
                            'sierra_lite'      => 'Sierra Lite',
                            'bayer2'           => 'Bayer 2×2 (grueso)',
                            'bayer4'           => 'Bayer 4×4 (ordenado)',
                            'bayer8'           => 'Bayer 8×8 (fino)',
                            'bayer16'          => 'Bayer 16×16 (ultra fino)',
                            'halftone_cluster' => 'Clustered-Dot 4×4',
                            'random'           => 'Ruido Aleatorio',
                            'threshold'        => 'Umbral Directo (sin dither)',
                        ],
                    ],
                    'palette' => [
                        'type' => 'select', 'label' => 'Paleta', 'default' => 'cga',
                        'options' => $paletteOptions,
                    ],
                    'custom_color' => [
                        'type' => 'color', 'label' => 'Color Custom 1 (mono / sombras)', 'default' => '#33ff33',
                        'show_if' => ['palette' => ['mono_custom', 'duotone_custom']],
                    ],
                    'custom_color2' => [
                        'type' => 'color', 'label' => 'Color Custom 2 (luces)', 'default' => '#ffe699',
                        'show_if' => ['palette' => ['duotone_custom']],
                    ],
                    'pixel_scale' => [
                        'type' => 'range', 'label' => 'Escala de píxel', 'min' => 1, 'max' => 10, 'step' => 1, 'default' => 1, 'unit' => '×',
                    ],
                    'strength' => [
                        'type' => 'range', 'label' => 'Intensidad del patrón', 'min' => 0.2, 'max' => 2.0, 'step' => 0.05, 'default' => 1.0,
                    ],
                    'serpentine' => [
                        'type' => 'bool', 'label' => 'Escaneo serpentino (suaviza artefactos)', 'default' => false,
                    ],
                ],
            ],

            'crt' => [
                'id'          => 'crt',
                'name'        => 'Monitor CRT',
                'category'    => 'retro',
                'icon'        => '📺',
                'description' => 'Tubo catódico: scanlines, máscara RGB, aberración cromática, curvatura barrel y glow.',
                'params'      => [
                    'pixel'      => ['type' => 'range', 'label' => 'Píxel virtual', 'min' => 1, 'max' => 10, 'step' => 1, 'default' => 3, 'unit' => 'px'],
                    'scanline'   => ['type' => 'range', 'label' => 'Scanlines', 'min' => 0, 'max' => 1, 'step' => 0.05, 'default' => 0.35],
                    'mascara'    => ['type' => 'range', 'label' => 'Máscara fósforo RGB', 'min' => 0, 'max' => 1, 'step' => 0.05, 'default' => 0.45],
                    'mask_type'  => [
                        'type' => 'select', 'label' => 'Tipo de máscara', 'default' => 'aperture',
                        'options' => [
                            'aperture' => 'Aperture Grille (Trinitron)',
                            'slot'     => 'Slot Mask (TV / Arcade)',
                            'shadow'   => 'Shadow Mask (tríada)',
                            'none'     => 'Sin máscara',
                        ],
                    ],
                    'aberracion' => ['type' => 'range', 'label' => 'Aberración cromática', 'min' => 0, 'max' => 10, 'step' => 1, 'default' => 1, 'unit' => 'px'],
                    'curvatura'  => ['type' => 'range', 'label' => 'Viñeta del tubo', 'min' => 0, 'max' => 1, 'step' => 0.05, 'default' => 0.20],
                    'barrel'     => ['type' => 'range', 'label' => 'Curvatura geométrica (vidrio)', 'min' => 0, 'max' => 0.40, 'step' => 0.02, 'default' => 0.0],
                    'glow'       => ['type' => 'range', 'label' => 'Bloom / Glow fósforo', 'min' => 0, 'max' => 1, 'step' => 0.05, 'default' => 0.30],
                    'tint'       => [
                        'type' => 'select', 'label' => 'Tinte del fósforo', 'default' => 'none',
                        'options' => [
                            'none'  => 'Color RGB normal',
                            'green' => 'Terminal Fósforo Verde',
                            'amber' => 'Terminal Fósforo Ámbar',
                            'cool'  => 'Tubo Frío Azulado',
                        ],
                    ],
                ],
            ],

            'ascii' => [
                'id'          => 'ascii',
                'name'        => 'ASCII Art',
                'category'    => 'retro',
                'icon'        => '#@',
                'description' => 'Convierte la imagen en arte tipográfico ASCII renderizado con estilos de terminal o color.',
                'params'      => [
                    'columnas' => ['type' => 'range', 'label' => 'Columnas', 'min' => 40, 'max' => 280, 'step' => 10, 'default' => 140],
                    'color_mode' => [
                        'type' => 'select', 'label' => 'Modo de color', 'default' => 'color',
                        'options' => [
                            'color'      => 'Color 64 (mini-postrev)',
                            'fullcolor'  => 'True Color RGB',
                            'bn'         => 'Blanco y Negro',
                            'green_term' => 'Terminal Verde Matrix',
                            'amber_term' => 'Terminal Ámbar',
                            'c64_term'   => 'Commodore 64',
                        ],
                    ],
                    'charset' => [
                        'type' => 'select', 'label' => 'Set de caracteres', 'default' => 'classic',
                        'options' => [
                            'classic' => 'Clásico (@#WM8&%Xo;:,. )',
                            'dense'   => 'Ultra detallado (70 chars)',
                            'minimal' => 'Minimal (@%#*+=-:. )',
                            'binary'  => 'Binario (0 / 1)',
                            'matrix'  => 'Hex / Matrix',
                            'slashes' => 'Trazos (#X/\\|-:. )',
                        ],
                    ],
                    'bg' => [
                        'type' => 'select', 'label' => 'Fondo', 'default' => 'black',
                        'options' => [
                            'black'       => 'Negro',
                            'dark'        => 'Grafito oscuro',
                            'white'       => 'Blanco',
                            'c64'         => 'Azul C64',
                            'transparent' => 'Transparente (PNG)',
                            'custom'      => 'Color custom',
                        ],
                    ],
                    'bg_color'  => [
                        'type' => 'color', 'label' => 'Color de fondo custom', 'default' => '#0c0e14',
                        'show_if' => ['bg' => ['custom']],
                    ],
                    'font_size' => ['type' => 'range', 'label' => 'Tamaño de fuente', 'min' => 1, 'max' => 5, 'step' => 1, 'default' => 2],
                    'invert'    => ['type' => 'bool', 'label' => 'Invertir luminancia', 'default' => false],
                ],
            ],

            'pixel_art' => [
                'id'          => 'pixel_art',
                'name'        => 'Pixel Art / Mosaico',
                'category'    => 'retro',
                'icon'        => '▪',
                'description' => 'Pixelado nítido con ajuste opcional a cualquier paleta retro y grilla LCD.',
                'params'      => [
                    'pixel_size'   => ['type' => 'range', 'label' => 'Tamaño de bloque', 'min' => 2, 'max' => 36, 'step' => 1, 'default' => 8, 'unit' => 'px'],
                    'palette'      => ['type' => 'select', 'label' => 'Paleta', 'default' => 'pico8', 'options' => $pixelPalettes],
                    'custom_color' => [
                        'type' => 'color', 'label' => 'Color Custom', 'default' => '#33ff33',
                        'show_if' => ['palette' => ['mono_custom', 'duotone_custom']],
                    ],
                    'grid'         => ['type' => 'range', 'label' => 'Grilla LCD / separación', 'min' => 0, 'max' => 0.65, 'step' => 0.05, 'default' => 0.0],
                ],
            ],

            // ================= IMPRENTA, CÓMIC & DIBUJO =================
            'halftone' => [
                'id'          => 'halftone',
                'name'        => 'Halftone / Imprenta',
                'category'    => 'print',
                'icon'        => '⠿',
                'description' => 'Trama de puntos CMYK (Lichtenstein), periódico B/N, duotono, RGB o Risograph con desfase.',
                'params'      => [
                    'mode' => [
                        'type' => 'select', 'label' => 'Modo de trama', 'default' => 'cmyk',
                        'options' => [
                            'cmyk'      => 'CMYK Clásico (4 tintas)',
                            'bw'        => 'Periódico B/N',
                            'duotone'   => 'Duotono (1 tinta + papel)',
                            'risograph' => 'Risograph (2 tintas desfasadas)',
                            'rgb'       => 'RGB Aditivo sobre negro',
                        ],
                    ],
                    'celda'       => ['type' => 'range', 'label' => 'Separación de puntos', 'min' => 2, 'max' => 24, 'step' => 1, 'default' => 5, 'unit' => 'px'],
                    'shape'       => [
                        'type' => 'select', 'label' => 'Forma del punto', 'default' => 'circle',
                        'options' => [
                            'circle'  => 'Círculo clásico',
                            'square'  => 'Cuadrado',
                            'diamond' => 'Rombo',
                            'line'    => 'Línea grabada',
                        ],
                    ],
                    'paper_color' => [
                        'type' => 'color', 'label' => 'Color del papel', 'default' => '#ffffff',
                        'show_if' => ['mode' => ['cmyk', 'bw', 'duotone', 'risograph']],
                    ],
                    'ink_color'   => [
                        'type' => 'color', 'label' => 'Tinta principal', 'default' => '#007f8c',
                        'show_if' => ['mode' => ['duotone', 'risograph']],
                    ],
                    'ink2_color'  => [
                        'type' => 'color', 'label' => 'Tinta secundaria (Riso)', 'default' => '#ff3b8d',
                        'show_if' => ['mode' => ['risograph']],
                    ],
                    'riso_shift'  => [
                        'type' => 'range', 'label' => 'Desfase de registro', 'min' => 0, 'max' => 10, 'step' => 1, 'default' => 3, 'unit' => 'px',
                        'show_if' => ['mode' => ['risograph']],
                    ],
                ],
            ],

            'comic' => [
                'id'          => 'comic',
                'name'        => 'Cómic / Cel Shading',
                'category'    => 'print',
                'icon'        => '💥',
                'description' => 'Colores planos vibrantes con entintado negro automático en los contornos.',
                'params'      => [
                    'levels'         => ['type' => 'range', 'label' => 'Niveles de color', 'min' => 2, 'max' => 10, 'step' => 1, 'default' => 5],
                    'edge_threshold' => ['type' => 'range', 'label' => 'Umbral de tinta', 'min' => 20, 'max' => 140, 'step' => 5, 'default' => 55],
                    'ink_strength'   => ['type' => 'range', 'label' => 'Fuerza de tinta', 'min' => 0, 'max' => 1, 'step' => 0.05, 'default' => 0.90],
                    'saturation'     => ['type' => 'range', 'label' => 'Saturación cómic', 'min' => 0.6, 'max' => 2.0, 'step' => 0.05, 'default' => 1.35],
                    'smooth'         => ['type' => 'range', 'label' => 'Suavizado previo', 'min' => 0, 'max' => 4, 'step' => 1, 'default' => 2],
                ],
            ],

            'warhol' => [
                'id'          => 'warhol',
                'name'        => 'Pop Art Warhol 2×2',
                'category'    => 'print',
                'icon'        => '⊞',
                'description' => 'Cuadrícula icónica de 4 paneles estilo serigrafía pop-art.',
                'params'      => [
                    'theme' => [
                        'type' => 'select', 'label' => 'Paleta Pop Art', 'default' => 'classic',
                        'options' => [
                            'classic' => 'Clásico 60s',
                            'neon'    => 'Neón 80s',
                            'retro'   => 'Serigrafía Vintage',
                            'pastel'  => 'Pastel Pop',
                        ],
                    ],
                    'gap' => ['type' => 'range', 'label' => 'Separación de paneles', 'min' => 0, 'max' => 16, 'step' => 1, 'default' => 4, 'unit' => 'px'],
                ],
            ],

            'woodcut' => [
                'id'          => 'woodcut',
                'name'        => 'Grabado / Woodcut',
                'category'    => 'print',
                'icon'        => '▤',
                'description' => 'Xilografía y tramas cruzadas (cross-hatching) sobre papel antiguo.',
                'params'      => [
                    'spacing'     => ['type' => 'range', 'label' => 'Espaciado de líneas', 'min' => 3, 'max' => 12, 'step' => 1, 'default' => 5, 'unit' => 'px'],
                    'contrast'    => ['type' => 'range', 'label' => 'Contraste', 'min' => 0.6, 'max' => 2.0, 'step' => 0.05, 'default' => 1.2],
                    'ink_color'   => ['type' => 'color', 'label' => 'Color de tinta', 'default' => '#161311'],
                    'paper_color' => ['type' => 'color', 'label' => 'Color del papel', 'default' => '#f3ead8'],
                ],
            ],

            'sketch' => [
                'id'          => 'sketch',
                'name'        => 'Dibujo a Lápiz',
                'category'    => 'print',
                'icon'        => '✎',
                'description' => 'Trazo de grafito o lápiz color sobre textura de papel.',
                'params'      => [
                    'stroke'     => ['type' => 'range', 'label' => 'Grosor del trazo', 'min' => 1, 'max' => 12, 'step' => 1, 'default' => 6],
                    'darkness'   => ['type' => 'range', 'label' => 'Presión del lápiz', 'min' => 0.6, 'max' => 2.0, 'step' => 0.05, 'default' => 1.15],
                    'colored'    => ['type' => 'bool', 'label' => 'Lápiz de color', 'default' => false],
                    'warm_paper' => ['type' => 'bool', 'label' => 'Papel cálido crema', 'default' => true],
                ],
            ],

            'blueprint' => [
                'id'          => 'blueprint',
                'name'        => 'Cianotipo / Blueprint',
                'category'    => 'print',
                'icon'        => '⌘',
                'description' => 'Plano técnico en azul de Prusia con realce de bordes blancos y grilla milimetrada.',
                'params'      => [
                    'edge_boost' => ['type' => 'range', 'label' => 'Realce de líneas técnicas', 'min' => 0, 'max' => 2.5, 'step' => 0.1, 'default' => 1.2],
                    'grid_size'  => ['type' => 'range', 'label' => 'Grilla técnica (0 = sin)', 'min' => 0, 'max' => 80, 'step' => 4, 'default' => 32, 'unit' => 'px'],
                    'invert'     => ['type' => 'bool', 'label' => 'Invertir tonos', 'default' => false],
                ],
            ],

            'stipple' => [
                'id'          => 'stipple',
                'name'        => 'Puntillismo / Stipple',
                'category'    => 'print',
                'icon'        => '⁘',
                'description' => 'Ilustración orgánica compuesta por miles de pequeños puntos.',
                'params'      => [
                    'step'     => ['type' => 'range', 'label' => 'Separación', 'min' => 2, 'max' => 12, 'step' => 1, 'default' => 4, 'unit' => 'px'],
                    'dot_size' => ['type' => 'range', 'label' => 'Tamaño de punto', 'min' => 1, 'max' => 9, 'step' => 1, 'default' => 3, 'unit' => 'px'],
                    'colored'  => ['type' => 'bool', 'label' => 'Puntos en color', 'default' => false],
                    'bg_color' => ['type' => 'color', 'label' => 'Color de lienzo', 'default' => '#f6f2e8'],
                ],
            ],

            // ================= ANALÓGICO, VHS & GLITCH =================
            'vhs' => [
                'id'          => 'vhs',
                'name'        => 'VHS / Cinta Magnética',
                'category'    => 'analog',
                'icon'        => '📼',
                'description' => 'Desfase de crominancia, wobble de tracking, ruido analógico y marca OSD PLAY ►.',
                'params'      => [
                    'tracking'     => ['type' => 'range', 'label' => 'Error de tracking', 'min' => 0, 'max' => 22, 'step' => 1, 'default' => 6],
                    'chroma_bleed' => ['type' => 'range', 'label' => 'Sangrado de color (chroma)', 'min' => 0, 'max' => 14, 'step' => 1, 'default' => 4, 'unit' => 'px'],
                    'noise'        => ['type' => 'range', 'label' => 'Ruido / estática', 'min' => 0, 'max' => 1, 'step' => 0.05, 'default' => 0.28],
                    'scanlines'    => ['type' => 'range', 'label' => 'Líneas entrelazadas', 'min' => 0, 'max' => 0.75, 'step' => 0.05, 'default' => 0.25],
                    'osd'          => ['type' => 'bool', 'label' => 'Mostrar OSD (PLAY > / fecha)', 'default' => true],
                    'seed'         => ['type' => 'range', 'label' => 'Semilla de ruido', 'min' => 1, 'max' => 9999, 'step' => 1, 'default' => 1989],
                ],
            ],

            'glitch' => [
                'id'          => 'glitch',
                'name'        => 'Glitch / Databend',
                'category'    => 'analog',
                'icon'        => '⚡',
                'description' => 'Franjas desplazadas, separación RGB, bloques corruptos y desgarro de píxeles.',
                'params'      => [
                    'intensity' => ['type' => 'range', 'label' => 'Intensidad', 'min' => 0.1, 'max' => 1.0, 'step' => 0.05, 'default' => 0.45],
                    'rgb_split' => ['type' => 'range', 'label' => 'Separación RGB', 'min' => 0, 'max' => 30, 'step' => 1, 'default' => 8, 'unit' => 'px'],
                    'slices'    => ['type' => 'range', 'label' => 'Cantidad de franjas', 'min' => 2, 'max' => 50, 'step' => 1, 'default' => 16],
                    'blocks'    => ['type' => 'range', 'label' => 'Bloques corruptos', 'min' => 0, 'max' => 30, 'step' => 1, 'default' => 8],
                    'seed'      => ['type' => 'range', 'label' => 'Semilla', 'min' => 1, 'max' => 9999, 'step' => 1, 'default' => 404],
                ],
            ],

            'pixel_sort' => [
                'id'          => 'pixel_sort',
                'name'        => 'Pixel Sort',
                'category'    => 'analog',
                'icon'        => '≋',
                'description' => 'Ordena tramos de píxeles por brillo creando estelas líquidas de arte glitch.',
                'params'      => [
                    'direction' => [
                        'type' => 'select', 'label' => 'Dirección', 'default' => 'horizontal',
                        'options' => [
                            'horizontal' => 'Horizontal (filas)',
                            'vertical'   => 'Vertical (columnas)',
                        ],
                    ],
                    'low_threshold'  => ['type' => 'range', 'label' => 'Umbral oscuro', 'min' => 0, 'max' => 200, 'step' => 5, 'default' => 55],
                    'high_threshold' => ['type' => 'range', 'label' => 'Umbral claro', 'min' => 50, 'max' => 255, 'step' => 5, 'default' => 205],
                    'reverse'        => ['type' => 'bool', 'label' => 'Orden descendente', 'default' => false],
                ],
            ],

            'anaglyph' => [
                'id'          => 'anaglyph',
                'name'        => 'Anaglifo 3D',
                'category'    => 'analog',
                'icon'        => '🕶',
                'description' => 'Efecto estereoscópico clásico rojo/cian o Dubois.',
                'params'      => [
                    'mode' => [
                        'type' => 'select', 'label' => 'Modo 3D', 'default' => 'red_cyan',
                        'options' => [
                            'red_cyan'      => 'Rojo / Cian clásico',
                            'dubois'        => 'Dubois (color optimizado)',
                            'mono'          => 'Rojo / Cian Monocromo',
                            'magenta_green' => 'Magenta / Verde',
                        ],
                    ],
                    'offset' => ['type' => 'range', 'label' => 'Separación estereoscópica', 'min' => 2, 'max' => 28, 'step' => 1, 'default' => 8, 'unit' => 'px'],
                ],
            ],

            'analog_film' => [
                'id'          => 'analog_film',
                'name'        => 'Película Analógica 35mm',
                'category'    => 'analog',
                'icon'        => '🎞',
                'description' => 'Emulación de rollos clásicos con grano de haluro, viñeta y fuga de luz.',
                'params'      => [
                    'stock' => [
                        'type' => 'select', 'label' => 'Rollo / Stock', 'default' => 'kodachrome',
                        'options' => [
                            'kodachrome'    => 'Kodachrome 64',
                            'portra'        => 'Portra 400 (cálido suave)',
                            'fuji_velvia'   => 'Fuji Velvia (vibrante)',
                            'cinestill'     => 'CineStill 800T (teal/ámbar)',
                            'ilford_bw'     => 'Ilford HP5 (B/N clásico)',
                            'cross_process' => 'Proceso Cruzado (Lomo)',
                            'polaroid_fade' => 'Polaroid 70s Deslavada',
                        ],
                    ],
                    'grain'      => ['type' => 'range', 'label' => 'Grano de película', 'min' => 0, 'max' => 1, 'step' => 0.05, 'default' => 0.25],
                    'vignette'   => ['type' => 'range', 'label' => 'Viñeteado óptico', 'min' => 0, 'max' => 1, 'step' => 0.05, 'default' => 0.35],
                    'light_leak' => ['type' => 'range', 'label' => 'Fuga de luz cálida', 'min' => 0, 'max' => 1, 'step' => 0.05, 'default' => 0.15],
                ],
            ],

            // ================= ARTÍSTICO, ÓPTICO & COLOR =================
            'duotone' => [
                'id'          => 'duotone',
                'name'        => 'Duotono / Gradiente',
                'category'    => 'art',
                'icon'        => '◐',
                'description' => 'Mapeo tonal suave sobre 2 o 3 colores (Cyberpunk, Matrix, Infrarrojo, Custom...).',
                'params'      => [
                    'preset' => [
                        'type' => 'select', 'label' => 'Esquema tonal', 'default' => 'cyberpunk',
                        'options' => [
                            'cyberpunk' => 'Cyberpunk (Violeta → Rosa → Cian)',
                            'spotify'   => 'Spotify Pop (Azul → Rosa → Amarillo)',
                            'matrix'    => 'Matrix Verde',
                            'infrared'  => 'Infrarrojo Aerochrome',
                            'sunset'    => 'Atardecer Cálido',
                            'ocean'     => 'Océano Profundo',
                            'sepia'     => 'Sepia Clásico',
                            'noir'      => 'Noir Alto Contraste',
                            'acid'      => 'Ácido Neón',
                            'gold'      => 'Oro y Carbón',
                            'custom'    => 'Custom (2 colores)',
                        ],
                    ],
                    'dark_color'  => ['type' => 'color', 'label' => 'Color sombras', 'default' => '#160b3b', 'show_if' => ['preset' => ['custom']]],
                    'light_color' => ['type' => 'color', 'label' => 'Color luces', 'default' => '#ff48b0', 'show_if' => ['preset' => ['custom']]],
                    'contrast'    => ['type' => 'range', 'label' => 'Contraste tonal', 'min' => 0.6, 'max' => 1.8, 'step' => 0.05, 'default' => 1.1],
                ],
            ],

            'thermal' => [
                'id'          => 'thermal',
                'name'        => 'Cámara Térmica (FLIR)',
                'category'    => 'art',
                'icon'        => '🌡',
                'description' => 'Termografía infrarroja con paletas FLIR y retícula HUD opcional.',
                'params'      => [
                    'palette' => [
                        'type' => 'select', 'label' => 'Paleta térmica', 'default' => 'ironbow',
                        'options' => [
                            'ironbow'   => 'Ironbow (FLIR clásico)',
                            'rainbow'   => 'Arcoíris térmico',
                            'arctic'    => 'Ártico (azul → fuego)',
                            'lava'      => 'Lava',
                            'white_hot' => 'White-Hot',
                        ],
                    ],
                    'hud'    => ['type' => 'bool', 'label' => 'Mostrar HUD y escala de temperatura', 'default' => true],
                    'invert' => ['type' => 'bool', 'label' => 'Invertir calor (Black-Hot)', 'default' => false],
                ],
            ],

            'night_vision' => [
                'id'          => 'night_vision',
                'name'        => 'Visión Nocturna (NVG)',
                'category'    => 'art',
                'icon'        => '◎',
                'description' => 'Intensificador de luz verde fósforo con grano, scanlines y óptica binocular.',
                'params'      => [
                    'gain'      => ['type' => 'range', 'label' => 'Amplificación', 'min' => 0.8, 'max' => 2.4, 'step' => 0.05, 'default' => 1.45],
                    'noise'     => ['type' => 'range', 'label' => 'Ruido de sensor', 'min' => 0, 'max' => 1, 'step' => 0.05, 'default' => 0.35],
                    'scanlines' => ['type' => 'range', 'label' => 'Líneas de tubo', 'min' => 0, 'max' => 0.7, 'step' => 0.05, 'default' => 0.25],
                    'binocular' => ['type' => 'bool', 'label' => 'Máscara binocular doble', 'default' => true],
                ],
            ],

            'posterize' => [
                'id'          => 'posterize',
                'name'        => 'Posterize & Solarize',
                'category'    => 'art',
                'icon'        => '◈',
                'description' => 'Reduce tonos a bandas planas de afiche con curva de solarización opcional.',
                'params'      => [
                    'levels'             => ['type' => 'range', 'label' => 'Niveles por canal', 'min' => 2, 'max' => 14, 'step' => 1, 'default' => 4],
                    'solarize'           => ['type' => 'bool', 'label' => 'Activar Solarización (Sabattier)', 'default' => false],
                    'solarize_threshold' => ['type' => 'range', 'label' => 'Umbral solarización', 'min' => 40, 'max' => 220, 'step' => 4, 'default' => 128, 'show_if' => ['solarize' => [true]]],
                    'invert'             => ['type' => 'bool', 'label' => 'Invertir negativo', 'default' => false],
                ],
            ],

            'oil_paint' => [
                'id'          => 'oil_paint',
                'name'        => 'Pintura al Óleo',
                'category'    => 'art',
                'icon'        => '🎨',
                'description' => 'Pinceladas pictóricas estilizadas que simplifican texturas en manchas de color.',
                'params'      => [
                    'radius' => ['type' => 'range', 'label' => 'Tamaño del pincel', 'min' => 1, 'max' => 5, 'step' => 1, 'default' => 3],
                    'levels' => ['type' => 'range', 'label' => 'Suavidad tonal', 'min' => 4, 'max' => 24, 'step' => 2, 'default' => 12],
                ],
            ],

            'stained_glass' => [
                'id'          => 'stained_glass',
                'name'        => 'Vitral / Voronoi',
                'category'    => 'art',
                'icon'        => '❖',
                'description' => 'Mosaico poligonal Voronoi tipo vitral con juntas de plomo opcionales.',
                'params'      => [
                    'cell_size'    => ['type' => 'range', 'label' => 'Tamaño de celda', 'min' => 8, 'max' => 56, 'step' => 2, 'default' => 20, 'unit' => 'px'],
                    'border'       => ['type' => 'range', 'label' => 'Grosor del plomo', 'min' => 0, 'max' => 3.5, 'step' => 0.2, 'default' => 1.4],
                    'jitter'       => ['type' => 'range', 'label' => 'Irregularidad orgánica', 'min' => 0, 'max' => 0.95, 'step' => 0.05, 'default' => 0.78],
                    'border_color' => ['type' => 'color', 'label' => 'Color de junta', 'default' => '#141418'],
                ],
            ],

            'kaleidoscope' => [
                'id'          => 'kaleidoscope',
                'name'        => 'Caleidoscopio / Espejo',
                'category'    => 'art',
                'icon'        => '✳',
                'description' => 'Simetrías espejadas (2×, 4×) o caleidoscopio radial de 6, 8 o 12 facetas.',
                'params'      => [
                    'mode' => [
                        'type' => 'select', 'label' => 'Simetría', 'default' => 'radial_6',
                        'options' => [
                            'radial_6'  => 'Caleidoscopio 6 facetas',
                            'radial_8'  => 'Caleidoscopio 8 facetas',
                            'radial_12' => 'Caleidoscopio 12 facetas',
                            'quad'      => 'Espejo Cuádruple (4×)',
                            'mirror_h'  => 'Espejo Horizontal',
                            'mirror_v'  => 'Espejo Vertical',
                        ],
                    ],
                    'rotation' => ['type' => 'range', 'label' => 'Rotación', 'min' => 0, 'max' => 360, 'step' => 5, 'default' => 0, 'unit' => '°'],
                ],
            ],

            'neon_edges' => [
                'id'          => 'neon_edges',
                'name'        => 'Bordes Neón / Tinta',
                'category'    => 'art',
                'icon'        => '✦',
                'description' => 'Contornos Sobel luminosos en neón sobre negro o tinta sobre blanco.',
                'params'      => [
                    'style' => [
                        'type' => 'select', 'label' => 'Estilo de contorno', 'default' => 'neon_color',
                        'options' => [
                            'neon_color'   => 'Neón Color Original',
                            'cyan_magenta' => 'Neón Cian → Magenta',
                            'matrix_green' => 'Láser Verde Matrix',
                            'ink_white'    => 'Tinta Negra sobre Blanco',
                        ],
                    ],
                    'gain' => ['type' => 'range', 'label' => 'Sensibilidad de bordes', 'min' => 0.4, 'max' => 3.0, 'step' => 0.1, 'default' => 1.4],
                    'glow' => ['type' => 'range', 'label' => 'Resplandor neón', 'min' => 0, 'max' => 1, 'step' => 0.05, 'default' => 0.35],
                ],
            ],

            'color_splash' => [
                'id'          => 'color_splash',
                'name'        => 'Color Splash (Sin City)',
                'category'    => 'art',
                'icon'        => '🔴',
                'description' => 'Blanco y negro dramático conservando únicamente un rango de color elegido.',
                'params'      => [
                    'target_color' => ['type' => 'color', 'label' => 'Color a conservar', 'default' => '#e6192e'],
                    'tolerance'    => ['type' => 'range', 'label' => 'Tolerancia de tono', 'min' => 10, 'max' => 85, 'step' => 2, 'default' => 32, 'unit' => '°'],
                    'min_sat'      => ['type' => 'range', 'label' => 'Saturación mínima', 'min' => 0.05, 'max' => 0.65, 'step' => 0.05, 'default' => 0.22],
                    'bw_contrast'  => ['type' => 'range', 'label' => 'Contraste del B/N', 'min' => 0.8, 'max' => 2.0, 'step' => 0.05, 'default' => 1.25],
                ],
            ],

            // ================= AJUSTES & MARCOS =================
            'color_grade' => [
                'id'          => 'color_grade',
                'name'        => 'Ajustes de Color',
                'category'    => 'utility',
                'icon'        => '🎚',
                'description' => 'Brillo, contraste, saturación, gamma, temperatura, nitidez, viñeta e inversión (útil antes o después de otros filtros).',
                'params'      => [
                    'brightness'  => ['type' => 'range', 'label' => 'Brillo', 'min' => -80, 'max' => 80, 'step' => 2, 'default' => 0],
                    'contrast'    => ['type' => 'range', 'label' => 'Contraste', 'min' => -60, 'max' => 70, 'step' => 2, 'default' => 10],
                    'saturation'  => ['type' => 'range', 'label' => 'Saturación', 'min' => 0, 'max' => 2.2, 'step' => 0.05, 'default' => 1.0],
                    'gamma'       => ['type' => 'range', 'label' => 'Gamma', 'min' => 0.4, 'max' => 2.4, 'step' => 0.05, 'default' => 1.0],
                    'temperature' => ['type' => 'range', 'label' => 'Temperatura (frío / cálido)', 'min' => -50, 'max' => 50, 'step' => 2, 'default' => 0],
                    'vignette'    => ['type' => 'range', 'label' => 'Viñeta', 'min' => 0, 'max' => 1, 'step' => 0.05, 'default' => 0.0],
                    'sharpen'     => ['type' => 'bool', 'label' => 'Enfocar (Sharpen)', 'default' => false],
                    'invert'      => ['type' => 'bool', 'label' => 'Invertir colores (Negativo)', 'default' => false],
                ],
            ],

            'frame' => [
                'id'          => 'frame',
                'name'        => 'Marco / Polaroid',
                'category'    => 'utility',
                'icon'        => '🖼',
                'description' => 'Enmarca la salida como foto Polaroid, tira de 35mm, bisel CRT o borde pixel.',
                'params'      => [
                    'style' => [
                        'type' => 'select', 'label' => 'Tipo de marco', 'default' => 'polaroid',
                        'options' => [
                            'polaroid'     => 'Foto Polaroid',
                            'filmstrip'    => 'Tira de película 35mm',
                            'crt_bezel'    => 'Bisel de Monitor CRT',
                            'pixel_border' => 'Borde Retro Doble',
                        ],
                    ],
                    'caption'      => ['type' => 'text', 'label' => 'Texto / Epígrafe (opcional)', 'default' => 'STYLIZER // 1989', 'maxlength' => 42],
                    'border_color' => [
                        'type' => 'color', 'label' => 'Color del marco', 'default' => '#f6f3eb',
                        'show_if' => ['style' => ['polaroid', 'pixel_border']],
                    ],
                ],
            ],
        ];
    }

    /**
     * Presets listos para 1 click (combinan 1, 2 o 3 filtros).
     * @return array<int, array<string, mixed>>
     */
    public static function presets(): array
    {
        return [
            [
                'id' => 'cga_crt',
                'name' => 'IBM CGA en CRT',
                'tag' => 'Combo Retro',
                'pipeline' => [
                    ['type' => 'dither', 'params' => ['method' => 'bayer4', 'palette' => 'cga', 'pixel_scale' => 2]],
                    ['type' => 'crt', 'params' => ['pixel' => 2, 'scanline' => 0.35, 'mascara' => 0.45, 'aberracion' => 1, 'curvatura' => 0.25, 'glow' => 0.35]],
                ],
            ],
            [
                'id' => 'mac_1984',
                'name' => 'Mac 1984 (Atkinson)',
                'tag' => 'mini-postrev',
                'pipeline' => [
                    ['type' => 'color_grade', 'params' => ['contrast' => 16, 'sharpen' => true]],
                    ['type' => 'dither', 'params' => ['method' => 'atkinson', 'palette' => 'bn', 'pixel_scale' => 1]],
                ],
            ],
            [
                'id' => 'gameboy_dmg',
                'name' => 'Game Boy DMG-01',
                'tag' => 'Consola',
                'pipeline' => [
                    ['type' => 'dither', 'params' => ['method' => 'bayer4', 'palette' => 'gameboy', 'pixel_scale' => 3]],
                    ['type' => 'pixel_art', 'params' => ['pixel_size' => 3, 'palette' => 'none', 'grid' => 0.25]],
                ],
            ],
            [
                'id' => 'c64_monitor',
                'name' => 'Commodore 64 CRT',
                'tag' => 'Combo Retro',
                'pipeline' => [
                    ['type' => 'dither', 'params' => ['method' => 'bayer4', 'palette' => 'c64', 'pixel_scale' => 2]],
                    ['type' => 'crt', 'params' => ['pixel' => 2, 'scanline' => 0.40, 'mascara' => 0.35, 'mask_type' => 'slot', 'barrel' => 0.12, 'glow' => 0.30]],
                ],
            ],
            [
                'id' => 'trinitron_crt',
                'name' => 'Trinitron Arcade',
                'tag' => 'mini-postrev',
                'pipeline' => [
                    ['type' => 'crt', 'params' => ['pixel' => 3, 'scanline' => 0.40, 'mascara' => 0.50, 'mask_type' => 'aperture', 'aberracion' => 2, 'curvatura' => 0.25, 'barrel' => 0.14, 'glow' => 0.35]],
                    ['type' => 'frame', 'params' => ['style' => 'crt_bezel', 'caption' => 'SONY PVM // RGB']],
                ],
            ],
            [
                'id' => 'matrix_ascii',
                'name' => 'Terminal Matrix ASCII',
                'tag' => 'ASCII',
                'pipeline' => [
                    ['type' => 'ascii', 'params' => ['columnas' => 140, 'color_mode' => 'green_term', 'charset' => 'matrix', 'bg' => 'black', 'font_size' => 2]],
                    ['type' => 'crt', 'params' => ['pixel' => 1, 'scanline' => 0.25, 'mascara' => 0.15, 'glow' => 0.45, 'curvatura' => 0.20]],
                ],
            ],
            [
                'id' => 'lichtenstein',
                'name' => 'Cómic Lichtenstein',
                'tag' => 'Imprenta',
                'pipeline' => [
                    ['type' => 'comic', 'params' => ['levels' => 4, 'edge_threshold' => 50, 'ink_strength' => 0.85, 'saturation' => 1.45]],
                    ['type' => 'halftone', 'params' => ['mode' => 'cmyk', 'celda' => 5, 'shape' => 'circle']],
                ],
            ],
            [
                'id' => 'risograph_zine',
                'name' => 'Zine Risograph',
                'tag' => 'Imprenta',
                'pipeline' => [
                    ['type' => 'halftone', 'params' => ['mode' => 'risograph', 'celda' => 5, 'paper_color' => '#f7f2e7', 'ink_color' => '#007f8c', 'ink2_color' => '#ff3b8d', 'riso_shift' => 4]],
                ],
            ],
            [
                'id' => 'warhol_pop',
                'name' => 'Pop Art Warhol 2×2',
                'tag' => 'Pop Art',
                'pipeline' => [
                    ['type' => 'warhol', 'params' => ['theme' => 'classic', 'gap' => 5]],
                ],
            ],
            [
                'id' => 'vhs_1989',
                'name' => 'VHS 1989',
                'tag' => 'Analógico',
                'pipeline' => [
                    ['type' => 'vhs', 'params' => ['tracking' => 7, 'chroma_bleed' => 5, 'noise' => 0.30, 'scanlines' => 0.25, 'osd' => true]],
                ],
            ],
            [
                'id' => 'cyber_glitch',
                'name' => 'Cyberpunk Glitch',
                'tag' => 'Glitch',
                'pipeline' => [
                    ['type' => 'duotone', 'params' => ['preset' => 'cyberpunk', 'contrast' => 1.2]],
                    ['type' => 'glitch', 'params' => ['intensity' => 0.55, 'rgb_split' => 10, 'slices' => 18, 'blocks' => 10]],
                ],
            ],
            [
                'id' => 'pixel_sort_vapor',
                'name' => 'Pixel Sort Vaporwave',
                'tag' => 'Glitch',
                'pipeline' => [
                    ['type' => 'pixel_sort', 'params' => ['direction' => 'vertical', 'low_threshold' => 65, 'high_threshold' => 210]],
                    ['type' => 'dither', 'params' => ['method' => 'bayer8', 'palette' => 'vaporwave']],
                ],
            ],
            [
                'id' => 'polaroid_70s',
                'name' => 'Polaroid 70s',
                'tag' => 'Film',
                'pipeline' => [
                    ['type' => 'analog_film', 'params' => ['stock' => 'polaroid_fade', 'grain' => 0.22, 'vignette' => 0.32, 'light_leak' => 0.25]],
                    ['type' => 'frame', 'params' => ['style' => 'polaroid', 'caption' => 'SUMMER 1978']],
                ],
            ],
            [
                'id' => 'sin_city',
                'name' => 'Sin City Rojo',
                'tag' => 'Noir',
                'pipeline' => [
                    ['type' => 'color_splash', 'params' => ['target_color' => '#e6192e', 'tolerance' => 32, 'bw_contrast' => 1.45]],
                ],
            ],
            [
                'id' => 'flir_thermal',
                'name' => 'Cámara Térmica FLIR',
                'tag' => 'Óptico',
                'pipeline' => [
                    ['type' => 'thermal', 'params' => ['palette' => 'ironbow', 'hud' => true]],
                ],
            ],
            [
                'id' => 'blueprint_cad',
                'name' => 'Plano Blueprint',
                'tag' => 'Técnico',
                'pipeline' => [
                    ['type' => 'blueprint', 'params' => ['edge_boost' => 1.4, 'grid_size' => 32]],
                ],
            ],
            [
                'id' => 'woodcut_book',
                'name' => 'Grabado Antiguo',
                'tag' => 'Ilustración',
                'pipeline' => [
                    ['type' => 'woodcut', 'params' => ['spacing' => 5, 'contrast' => 1.25, 'ink_color' => '#181412', 'paper_color' => '#f2e6cf']],
                ],
            ],
            [
                'id' => 'stained_mosaic',
                'name' => 'Vitral Voronoi',
                'tag' => 'Artístico',
                'pipeline' => [
                    ['type' => 'stained_glass', 'params' => ['cell_size' => 20, 'border' => 1.6, 'jitter' => 0.80]],
                ],
            ],
        ];
    }

    /**
     * Valida y normaliza los parámetros de un paso del pipeline según su definición en el catálogo.
     * @param array<string, mixed> $rawParams
     * @return array<string, mixed>
     */
    public static function sanitizeParams(string $filterType, array $rawParams): array
    {
        $defs = self::filters();
        if (!isset($defs[$filterType])) {
            return [];
        }
        $clean = [];
        foreach ($defs[$filterType]['params'] as $key => $spec) {
            $val = array_key_exists($key, $rawParams) ? $rawParams[$key] : $spec['default'];
            switch ($spec['type']) {
                case 'range':
                    $num = is_numeric($val) ? (float) $val : (float) $spec['default'];
                    $num = max((float) $spec['min'], min((float) $spec['max'], $num));
                    $isIntStep = (fmod((float) $spec['step'], 1.0) === 0.0 && fmod((float) $spec['min'], 1.0) === 0.0);
                    $clean[$key] = $isIntStep ? (int) round($num) : round($num, 3);
                    break;
                case 'bool':
                    $clean[$key] = filter_var($val, FILTER_VALIDATE_BOOLEAN);
                    break;
                case 'select':
                    $str = (string) $val;
                    $clean[$key] = array_key_exists($str, $spec['options']) ? $str : $spec['default'];
                    break;
                case 'color':
                    $str = trim((string) $val);
                    $clean[$key] = preg_match('/^#[0-9a-fA-F]{6}$/', $str) ? strtolower($str) : $spec['default'];
                    break;
                case 'text':
                    $str = trim((string) $val);
                    $str = preg_replace('/[^\x20-\x7E]/', '', $str) ?? '';
                    $maxLen = (int) ($spec['maxlength'] ?? 40);
                    $clean[$key] = substr($str, 0, $maxLen);
                    break;
                default:
                    $clean[$key] = $spec['default'];
            }
        }
        return $clean;
    }
}
