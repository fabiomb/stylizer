# Stylizer

Procesador web de estilizado de imágenes en PHP 8 + GD (sin dependencias ni build), inspirado en el módulo de imágenes de `mini-postrev` y ampliado con un **pipeline combinable de 27 filtros** y **18 presets**.

## Características

- **Subida flexible:** clic, arrastrar y soltar (drag & drop) o pegar desde el portapapeles (`Ctrl+V`). Soporta JPG, PNG, GIF, WebP y BMP con corrección automática de orientación EXIF.
- **Combinador libre (Pipeline):** encadená múltiples filtros en el orden que prefieras (por ejemplo: *Ajustes de Color → Dithering CGA → Monitor CRT → Marco Polaroid*), activá/desactivá pasos, reordená, duplicá o probá combinaciones aleatorias con **Sorpréndeme**.
- **27 filtros en 5 categorías:**
  - **Retro, Dither & CRT:** Dithering (15 algoritmos × 30+ paletas retro/artísticas/custom/adaptativas + escaneo serpentino + escala de píxel), Monitor CRT (scanlines, Aperture/Slot/Shadow mask, aberración cromática, curvatura barrel, glow, tintes), ASCII Art (6 charsets, 6 modos de color y fondos), Pixel Art / Mosaico.
  - **Imprenta, Cómic & Dibujo:** Halftone (CMYK, B/N, Duotono, Risograph con desfase, RGB y 4 formas de punto), Cómic / Cel Shading, Pop Art Warhol 2×2, Grabado / Woodcut, Dibujo a Lápiz (B/N y color), Cianotipo / Blueprint, Puntillismo / Stipple.
  - **Analógico, VHS & Glitch:** VHS (tracking, chroma bleed, estática, OSD), Glitch / Databend, Pixel Sort, Anaglifo 3D, Película Analógica 35mm (7 rollos + grano + viñeta + fuga de luz).
  - **Artístico, Óptico & Color:** Duotono / Mapa de Gradiente, Cámara Térmica FLIR (con HUD), Visión Nocturna (NVG), Posterize & Solarize, Pintura al Óleo, Vitral / Voronoi, Caleidoscopio / Espejo, Bordes Neón / Tinta, Color Splash (Sin City).
  - **Ajustes & Marcos:** Ajustes de Color (Color Grading) y Marcos (Polaroid, Tira 35mm, Bisel CRT, Borde Pixel).
- **Vista previa interactiva:** modos Resultado, Comparador Antes/Después con deslizador, Original y zoom nítido `1:1` (`image-rendering: pixelated`).
- **Reutilización iterativa:** botón *Usar como entrada* para volver a procesar una imagen ya generada.
- **Temporal e historial paginado:** las imágenes generadas se guardan en `storage/` (protegido por `.htaccess`, servido con validación vía `download.php`), con historial paginado, carga de recetas anteriores, descarga directa, borrado individual/total y limpieza automática por TTL.
- **5 temas visuales:** Dark Lab, Terminal Verde, Ámbar, Commodore 64 y Papel Claro.

## Requisitos

- PHP 8.1+ con extensión `gd` (opcional `exif` para rotación automática de fotos).
- Apache / WAMP (o servidor embebido de PHP para desarrollo).

## Configuración

Todo se configura en `config.php` (límites de tamaño, ancho máximo, cantidad de ítems por página del historial, horas de conservación en temporal). Podés crear un `config.local.php` que devuelva un array con los valores a sobrescribir.
