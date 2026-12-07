<div align="center">

```text
 ███████╗████████╗██╗   ██╗██╗     ██╗███████╗███████╗██████╗
 ██╔════╝╚══██╔══╝╚██╗ ██╔╝██║     ██║╚══███╔╝██╔════╝██╔══██╗
 ███████╗   ██║    ╚████╔╝ ██║     ██║  ███╔╝ █████╗  ██████╔╝
 ╚════██║   ██║     ╚██╔╝  ██║     ██║ ███╔╝  ██╔══╝  ██╔══██╗
 ███████║   ██║      ██║   ███████╗██║███████╗███████╗██║  ██║
 ╚══════╝   ╚═╝      ╚═╝   ╚══════╝╚═╝╚══════╝╚══════╝╚═╝  ╚═╝
```

### Laboratorio web retro y artístico de estilizado de imágenes

**Subí cualquier imagen, combiná libremente 27 filtros en pipeline y descargá el resultado.**  
100% PHP 8 + GD · Sin frameworks · Sin build · Copiás la carpeta al servidor y funciona.

[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![GD](https://img.shields.io/badge/Extension-GD-38e29b?style=flat-square)](https://www.php.net/manual/en/book.image.php)
[![Filtros](https://img.shields.io/badge/Filtros-27%20combinables-5ea0ff?style=flat-square)](#catálogo-de-filtros-27)
[![Presets](https://img.shields.io/badge/Presets-18%20listos-ffb000?style=flat-square)](#presets-incluidos)
[![Licencia: GPL v2](https://img.shields.io/badge/Licencia-GPL%20v2-blue.svg?style=flat-square)](LICENSE)

<br>

<img src="assets/captura.jpg" alt="Captura de pantalla de Stylizer mostrando el combinador de filtros en pipeline y la vista previa" width="100%">

</div>

---

**Stylizer** nace a partir del módulo de procesamiento de imágenes de `mini-postrev` (dithering, ASCII, halftone y CRT) y lo expande en una aplicación web independiente donde podés **encadenar múltiples estilos en el orden que quieras** (por ejemplo: *Ajustes de Color → Dithering CGA → Monitor CRT → Marco Polaroid*), comparar el antes y después con deslizador, reutilizar la salida como nueva entrada y recorrer un historial paginado de generaciones temporales.

## Inicio rápido

### Requisitos

| Componente | Requisito | Notas |
|------------|-----------|-------|
| **PHP** | `8.1+` | Probado en PHP 8.2 / 8.3 / 8.4 |
| **Extensión GD** | Obligatoria | Habilitar `extension=gd` en `php.ini` (WebP opcional) |
| **Extensión EXIF** | Opcional | Corrige automáticamente la rotación de fotos JPEG de celular |
| **Servidor web** | Apache, Nginx o PHP CLI | `.htaccess` incluido para Apache (WAMP / XAMPP / LAMP) |

### Opción A — Apache / WAMP / LAMP (producción o local)

1. Cloná el repositorio dentro de tu directorio web (`www/`, `htdocs/` o `/var/www/html/`):

   ```bash
   git clone https://github.com/fabiomb/stylizer.git
   ```

2. Asegurate de que el servidor web tenga permisos de escritura para crear y escribir en `storage/` (se crea automáticamente al primer acceso):

   ```bash
   # En Linux / macOS
   mkdir -p storage && chmod 775 storage
   ```

3. Abrí `http://localhost/stylizer/` en tu navegador, arrastrá o pegá (`Ctrl+V`) una imagen y presioná **⚡ Generar imagen** (`Ctrl+Enter`).

### Opción B — Servidor embebido de PHP (sin Apache)

```bash
git clone https://github.com/fabiomb/stylizer.git
cd stylizer
php -S localhost:8080
```

Abrí `http://localhost:8080` en tu navegador.

> [!NOTE]
> El servidor embebido de PHP no procesa `.htaccess`. Si desplegás Stylizer en producción con Nginx o Caddy, bloqueá el acceso web directo a `/storage/`, `/lib/` y `/config*.php` (las imágenes siempre se sirven de forma validada a través de `download.php`).

---

## Qué podés hacer

| Función | Descripción |
|---------|-------------|
| **Subida flexible** | Clic, arrastrar y soltar (*drag & drop*) o pegar desde el portapapeles (`Ctrl+V`). Acepta JPG, PNG, GIF, WebP y BMP. |
| **Pipeline combinable** | Encadená hasta 10 filtros en cualquier orden. Activá/desactivá pasos, reordená (`↑`/`↓`), duplicá o probá **🎲 Sorpréndeme**. |
| **Vista previa interactiva** | Modos **Resultado**, **Comparar** (deslizador antes/después), **Original** y toggle **Nítido 1:1** (`image-rendering: pixelated`). |
| **Iteración infinita** | Con **↺ Usar como entrada**, el resultado actual pasa a ser la imagen base para seguir apilando efectos. |
| **Historial paginado** | Cada generación se guarda en `storage/` con miniatura, metadatos, botón **⚙ Receta** (recarga parámetros exactos), descarga y borrado. |
| **5 temas visuales** | *Dark Lab*, *Terminal Verde*, *Ámbar*, *Commodore 64* y *Papel Claro* (guardados en `localStorage`). |

---

## Catálogo de filtros (27)

Todos los filtros son combinables entre sí y validados contra un catálogo único en `lib/Catalog.php`.

### 1. Retro, Dither & CRT

| Filtro | Qué hace | Opciones destacadas |
|--------|----------|---------------------|
| **Dithering** | Difusión de error y tramado ordenado con 30+ paletas | 15 algoritmos (`atkinson`, `floyd`, `jarvis`, `stucki`, `burkes`, `sierra`, `two_row_sierra`, `sierra_lite`, `bayer2/4/8/16`, `halftone_cluster`, `random`, `threshold`), escaneo serpentino, escala de píxel, intensidad |
| **Monitor CRT** | Emulación de tubo catódico y monitores arcade | Píxel virtual, scanlines, máscara (`aperture`, `slot`, `shadow`), aberración cromática, viñeta, curvatura geométrica (*barrel*), bloom/glow, tintes fósforo |
| **ASCII Art** | Arte tipográfico renderizado a imagen | Columnas, 6 charsets (`classic`, `dense`, `minimal`, `binary`, `matrix`, `slashes`), 6 modos de color (64 col, True Color, B/N, Verde, Ámbar, C64), fondo sólido o PNG transparente |
| **Pixel Art / Mosaico** | Pixelado nítido con cuantización de paleta | Tamaño de bloque (`2–36 px`), cualquier paleta retro o colores originales, grilla LCD |

### 2. Imprenta, Cómic & Dibujo

| Filtro | Qué hace | Opciones destacadas |
|--------|----------|---------------------|
| **Halftone / Imprenta** | Tramas de puntos con ángulos clásicos de imprenta | CMYK (15°/75°/0°/45°), Periódico B/N, Duotono, **Risograph** (2 tintas con desfase de registro), RGB aditivo; formas círculo, cuadrado, rombo y línea |
| **Cómic / Cel Shading** | Colores planos vibrantes con contornos de tinta | Niveles de color, umbral y fuerza de tinta Sobel, saturación, suavizado previo |
| **Pop Art Warhol 2×2** | Cuadrícula de 4 paneles estilo serigrafía | 4 esquemas (*Clásico 60s*, *Neón 80s*, *Vintage*, *Pastel*) y separación de paneles |
| **Grabado / Woodcut** | Xilografía y *cross-hatching* por bandas tonales | Espaciado de líneas, contraste, color de tinta y papel |
| **Dibujo a Lápiz** | Trazo de grafito o lápiz de color sobre papel | Grosor de trazo, presión, modo color y papel crema |
| **Cianotipo / Blueprint** | Planos técnicos en azul de Prusia | Realce de bordes blancos, grilla técnica configurable e inversión |
| **Puntillismo / Stipple** | Ilustración orgánica a base de puntos | Separación, tamaño de punto, B/N o color, color de lienzo |

### 3. Analógico, VHS & Glitch

| Filtro | Qué hace | Opciones destacadas |
|--------|----------|---------------------|
| **VHS / Cinta Magnética** | Look de videocasete analógico | Error de *tracking* con banda inferior, sangrado de crominancia, estática, scanlines, OSD `PLAY >` con fecha |
| **Glitch / Databend** | Corrupción digital reproducible por semilla | Intensidad, separación RGB, franjas desplazadas, bloques corruptos y *pixel tearing* |
| **Pixel Sort** | Ordenamiento glitch de píxeles por luminancia | Horizontal o vertical, umbrales oscuro/claro, orden ascendente o descendente |
| **Anaglifo 3D** | Estereoscopía clásica para anteojos 3D | Rojo/Cian, Dubois (color optimizado), Monocromo, Magenta/Verde y separación |
| **Película Analógica 35mm** | Emulación de rollos fotográficos | *Kodachrome 64*, *Portra 400*, *Fuji Velvia*, *CineStill 800T*, *Ilford HP5 B/N*, *Cross-Process*, *Polaroid Fade* + grano, viñeta y fuga de luz |

### 4. Artístico, Óptico & Color

| Filtro | Qué hace | Opciones destacadas |
|--------|----------|---------------------|
| **Duotono / Gradiente** | Mapeo tonal suave de 2 o 3 colores | 10 esquemas (*Cyberpunk*, *Spotify*, *Matrix*, *Infrarrojo*, *Sunset*, *Ocean*, *Sepia*, *Noir*, *Acid*, *Gold*) + 2 colores custom |
| **Cámara Térmica (FLIR)** | Termografía infrarroja | Paletas *Ironbow*, *Arcoíris*, *Ártico*, *Lava*, *White-Hot*, modo *Black-Hot* y retícula HUD con escala |
| **Visión Nocturna (NVG)** | Intensificador verde fósforo | Amplificación, ruido de sensor, líneas de tubo y máscara binocular doble |
| **Posterize & Solarize** | Bandas planas de afiche + curva Sabattier | Niveles por canal, solarización con umbral y negativo |
| **Pintura al Óleo** | Pinceladas pictóricas (Kuwahara con tablas integrales) | Tamaño de pincel y suavidad tonal |
| **Vitral / Voronoi** | Mosaico poligonal con juntas de plomo | Tamaño de celda, irregularidad orgánica, grosor y color de junta |
| **Caleidoscopio / Espejo** | Simetrías geométricas y radiales | Espejo H/V, Cuádruple 4×, Caleidoscopio de 6, 8 o 12 facetas y rotación |
| **Bordes Neón / Tinta** | Contornos Sobel luminosos o tinta | Neón color original, Cian→Magenta, Láser Matrix, Tinta sobre blanco + glow |
| **Color Splash (Sin City)** | B/N dramático conservando un único tono | Color objetivo, tolerancia en grados, saturación mínima y contraste B/N |

### 5. Ajustes & Marcos

| Filtro | Qué hace | Opciones destacadas |
|--------|----------|---------------------|
| **Ajustes de Color** | Pre o post-procesado fotográfico | Brillo, contraste, saturación, gamma, temperatura, viñeta, enfoque (*sharpen*) e inversión |
| **Marco / Polaroid** | Enmarcado retro de la imagen final | *Foto Polaroid*, *Tira 35mm con perforaciones*, *Bisel Monitor CRT* (con LED), *Borde Doble* + texto/epígrafe |

<details>
<summary><strong>Ver las 30+ paletas incluidas en <code>lib/Palettes.php</code></strong></summary>

- **Clásicas:** Blanco y Negro (1-bit), 4 Grises, 16 Grises
- **Retro PC:** IBM EGA (16), IBM CGA Alta (CMW), IBM CGA Paleta 0, RGB Aditivo (4), Apple II Hi-Res (6), Macintosh System (16), Cubo RGB 4×4×4 (64)
- **Fósforo:** Verde, Ámbar, Azul y **Monocromo Custom** (4 tonos desde cualquier `#RRGGBB`)
- **Consolas & Home Computers:** Game Boy DMG-01, Game Boy Pocket, Commodore 64 (16), ZX Spectrum (15), PICO-8 (16), NES Clásica (16), Amstrad CPC (27)
- **Artísticas & Adaptativas:** CMYK+W, Sepia Vintage (8), Vaporwave, Cyberpunk Neon, Nordic, Gruvbox, Atardecer, Blueprint, Riso Pink & Teal, **Duotono Custom (6)**, **Adaptativa 16** y **Adaptativa 32** (extraída de la propia imagen)

</details>

---

## Presets incluidos

Stylizer trae **18 presets combinados** listos en 1 clic:

`IBM CGA en CRT` · `Mac 1984 (Atkinson)` · `Game Boy DMG-01` · `Commodore 64 CRT` · `Trinitron Arcade` · `Terminal Matrix ASCII` · `Cómic Lichtenstein` · `Zine Risograph` · `Pop Art Warhol 2×2` · `VHS 1989` · `Cyberpunk Glitch` · `Pixel Sort Vaporwave` · `Polaroid 70s` · `Sin City Rojo` · `Cámara Térmica FLIR` · `Plano Blueprint` · `Grabado Antiguo` · `Vitral Voronoi`

---

## Configuración

Los valores por defecto viven en `config.php`. Para personalizar tu instalación sin modificar archivos versionados, creá un archivo `config.local.php` (ignorado por Git) que devuelva un array con las claves a sobrescribir:

```php
<?php
return [
    'max_upload_bytes'  => 25 * 1024 * 1024, // 25 MB
    'max_output_width'  => 2400,
    'history_per_page'  => 16,
    'max_history_items' => 300,
    'temp_ttl_hours'    => 168, // 7 días
];
```

| Clave | Default | Descripción |
|-------|---------|-------------|
| `max_upload_bytes` | `20 MB` | Tamaño máximo por archivo subido (recordá ajustar también `upload_max_filesize` y `post_max_size` en `php.ini`) |
| `max_pixels` | `50 000 000` | Tope de megapíxeles de entrada (protección contra *decompression bombs*) |
| `max_output_width` | `2400` | Ancho máximo de salida en px |
| `default_width` | `800` | Ancho por defecto en el formulario |
| `max_pipeline_len` | `10` | Cantidad máxima de filtros encadenados por generación |
| `memory_limit` / `time_limit` | `384M` / `90s` | Límites de PHP durante el renderizado |
| `history_per_page` | `12` | Cantidad de tarjetas por página en el historial |
| `max_history_items` | `200` | Máximo de generaciones conservadas antes de rotar las más antiguas |
| `temp_ttl_hours` | `72` | Horas de retención automática de archivos temporales |

---

## Arquitectura del proyecto

```text
stylizer/
├── index.php                  # Interfaz principal + bootstrap del catálogo JSON
├── api.php                    # Endpoints JSON (upload, generate, promote, history, delete, clear)
├── download.php               # Entrega validada, ETag/304 y descarga con nombre descriptivo
├── config.php                 # Configuración por defecto (sobrescribible con config.local.php)
├── .htaccess                  # Reglas de seguridad para Apache
├── LICENSE                    # Licencia GNU GPL v2.0
├── assets/
│   ├── style.css              # Estilos responsivos + 5 temas visuales
│   ├── app.js                 # UI interactiva en vanilla JS (dropzone, pipeline, comparador, paginación)
│   └── captura.jpg            # Captura de pantalla para el README
├── lib/
│   ├── Catalog.php            # Fuente única de verdad: 27 filtros, parámetros, validación y 18 presets
│   ├── Engine.php             # Carga segura, EXIF, resize y ejecución secuencial del pipeline
│   ├── Palettes.php           # 30+ paletas retro, artísticas, custom y adaptativas
│   ├── Storage.php            # Temporal, miniaturas, historial en JSON con flock y limpieza por TTL
│   └── filters/
│       ├── DitherFilters.php  # 15 algoritmos de dithering
│       ├── RetroFilters.php   # CRT, ASCII Art y Pixel Art
│       ├── PrintFilters.php   # Halftone, Cómic, Warhol, Woodcut, Sketch, Blueprint, Stipple
│       ├── AnalogFilters.php  # VHS, Glitch, Pixel Sort, Anaglifo 3D, Film 35mm
│       └── ArtFilters.php     # Duotono, Térmica, NVG, Posterize, Óleo, Vitral, Caleidoscopio, Neón, Color Splash, Grading, Marcos
└── storage/                   # Generado en tiempo de ejecución (ignorado por Git y protegido por .htaccess)
    ├── uploads/               # Originales temporales reutilizables
    ├── outputs/               # Imágenes estilizadas
    ├── thumbs/                # Miniaturas livianas para el historial
    └── history.json           # Índice atómico del historial
```

### Endpoints de `api.php`

| Método | Ruta | Función |
|--------|------|---------|
| `POST` | `api.php?action=upload` | Sube una imagen (`multipart/form-data`, campo `image`) y devuelve `source_id` y metadatos |
| `POST` | `api.php?action=generate` | Procesa `source_id` (o `image`) con `pipeline` (JSON), `maxwidth`, `format` y `quality` |
| `POST` | `api.php?action=promote` | Copia un resultado (`id`) como nueva entrada reutilizable |
| `GET` | `api.php?action=history&page=1` | Devuelve el historial paginado |
| `POST` | `api.php?action=delete` | Elimina una generación específica (`id`) y sus archivos asociados |
| `POST` | `api.php?action=clear` | Vacía todo el historial temporal |

---

## Seguridad

- Validación real de imágenes con `getimagesize()`, lista blanca de MIME types, límite de bytes y tope de megapíxeles (`max_pixels`).
- Todos los parámetros de filtros se validan y acotan contra `Catalog::sanitizeParams()` antes de tocar GD.
- Los IDs de archivos se validan con expresión regular estricta (`^[A-Za-z0-9_-]{8,48}$`) evitando *path traversal*.
- `storage/` tiene su propio `.htaccess` que bloquea el acceso directo; toda entrega pasa por `download.php` con cabecera `X-Content-Type-Options: nosniff`.
- Escrituras concurrentes en `storage/history.json` protegidas con `flock(LOCK_EX)`.

---

## Cómo agregar un nuevo filtro

1. Agregá el método estático `public static function miFiltro(\GdImage $src, array $params): \GdImage` en el módulo correspondiente dentro de `lib/filters/`.
2. Registralo en el `match` de `Engine::runFilter()` en `lib/Engine.php`.
3. Declará su definición y parámetros en `Catalog::filters()` en `lib/Catalog.php`.

La interfaz web generará automáticamente la tarjeta del filtro en el catálogo y todos sus controles (sliders, selects, pickers de color, checkboxes y reglas `show_if`) sin tocar JavaScript.

---

## Licencia

Este proyecto se distribuye bajo la **Licencia Pública General de GNU versión 2.0 (GPL-2.0)**.  
Consultá el archivo [LICENSE](LICENSE) para ver el texto completo.
