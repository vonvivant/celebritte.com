# 55 — Inspector individual de objetos vectoriales

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Versión 0.48.0. Once láminas comparten un inspector de objetos raíz, con identificadores deterministas estilo:índice. Inventario: floral 10, noir 25, fairytale 25, travel 25, editorial 22, postal 2, cinema 18, kids 14, gaming 5, grace 11, forum 62; total 219. Se preservan 54 objetos botánicos de 0.47. Total 273 unidades seleccionables, no 273 nodos internos. Un objeto puede ser una agrupación completa, p. ej. una rosa o una postal. El orden de las llamadas de dibujo define el ID; cambios futuros de geometría requieren preservar o migrar IDs. No hay importación de borradores ni persistencia productiva.

## Edición

Posición X/Y (-100 a 100), escala 25–200%, rotación ±180°, opacidad 0–100%, orden relativo ±100, visibilidad, color HEX, herencia de acento y restablecimiento. El color modifica currentColor, no rellenos fijos de papel/fondo. Transformación de contenedor con transform-box fill-box y origen central, preservando el transform original del dibujo. Los overrides se comparten entre tarjeta y portada, se guardan en plateObjects dentro del JSON local y participan en undo/redo. Estado aislado por estilo; los niveles y el interruptor global de ornamentos prevalecen. Se conserva el inspector botánico con sus propios controles y animaciones. No hay arrastre, editor de nodos internos ni animación por objeto para las once láminas.

## Evidencia y limitaciones

Sintaxis JavaScript compilada. Se ejecutaron las once fábricas con DOM simulado, se comprobaron 219 IDs únicos dentro de cada estilo, clamping, color normalizado, ocultación, opacidad, transformación, orden y rechazo de IDs desconocidos. Componente applyPlateObjects copiado sin cambios funcionales a fixture local de tres rectángulos y ejecutado en Chromium: orden correcto, display none, relleno rgb(18,58,188), opacidad 0.4, transform matrix(1.08253,0.625,-0.625,1.08253,15,12), transform-box fill-box. No es una prueba del Studio completo: Git directo no pudo resolver github.com en el entorno local. tests/studio_plates_static.py actualizado y tests/studio_plate_objects.py preparado para integración; no se ejecutaron esos archivos ni PHP. Pendiente suite real, screenshots, rendimiento, contraste, tipografía, recursos finales, revisión humana y comparación directa con referencias. 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Gate 27/30 sin criterio inferior a 4, más gates técnicos y revisión humana. NO-GO.


## Actualización 0.49.0 — edición directa en lienzo
Herbario incorpora modo explícito Mover ornamentos, selección en el SVG y arrastre de ramas/flores/destellos visibles, indicador de selección y sincronización del inspector. Coordenadas locales por matriz inversa (incluido lado derecho reflejado), límites existentes, borrador visual y un commit de undo por gesto completado; Escape/cancelación revierte, edición no exporta selección. El modo suspende animación del atlas y no afecta apertura ni foto; se desactiva en minimalista o sin ornamento. Se conserva el inspector de 219 objetos de once láminas y 54 botánicos (273 total). Arrastre sólo botánico; tiradores de escala/rotación, teclado directo y otros estilos pendientes. Sintaxis y matemática comprobadas; nueva prueba Playwright preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, cero aprobadas. Ver 56. NO-GO.


## Actualización 0.50.0
Se conservan los 219 objetos de las otras once láminas; sus tiradores siguen pendientes. Ver 57. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.51.0 — edición directa en doce pilotos
El modo Mover ornamentos se extiende a las once láminas vectoriales: selección, arrastre, escala uniforme y rotación con Shift a 15°, usando los mismos overrides del inspector. Contorno y tiradores son hermanos del objeto para no modificar su pivote CSS. Coordenadas SVG, límites de lámina ±100, historial por gesto y cancelación; tarjeta/micrositio comparten estado. Se conserva Herbario y 273 objetos editables. Sintaxis JS y seis comprobaciones matemáticas ejecutadas; prueba Playwright de once estilos preparada, no ejecutada. Pendiente hit testing, recorte de tiradores, táctil, foco, contraste, guías, agrupación y QA integral. 50 bases objetivo, 12 pilotos, cero aprobadas. Ver 58. NO-GO.


## Actualización 0.52.0
Las once láminas incorporan guías por bordes y centros del mismo SVG. Ver 59. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.53.0
Las once láminas admiten desplazamiento por flechas, con límites propios. Ver 60. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.54.0
Las once láminas admiten selección múltiple por casillas y movimiento conjunto. Ver 61. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.55.0 — grupos y bloqueo de transformación
Panel de capas de los doce pilotos: grupos guardados por composición con IDs/nombres automáticos, selección de miembros visibles no bloqueados, desagrupación, bloqueo individual o conjunto y desbloqueo del estilo. El bloqueo impide posición, escala, rotación, orden y reset; conserva color, opacidad, visibilidad y animación. Arrastre/tiradores, inspector y flechas respetan bloqueo; grupos/locks forman parte del estado local y exportación JSON, con undo/redo. Grupos disjuntos, máximo 27 por estilo, sin jerarquía ni transformación grupal por mouse. Los grupos son selecciones reutilizables, no nodos SVG. Sintaxis y seis casos de lógica comprobados; Playwright integral preparado no ejecutado (checkout remoto no accesible desde runtime local). 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 62. NO-GO.


## Actualización 0.56.0
Las once láminas conservan la selección marcada al arrastrar un miembro desbloqueado. Ver 63. Sin nueva prueba Chromium/PHP. NO-GO.


## Estado transversal 0.58.0
Duplicación y eliminación experimental de copias de ornamentos; ver [64](64-duplicacion-objetos.md) y [65](65-eliminacion-copias.md). Sin cambios en este contrato ni nueva validación de producción. NO-GO.


## Estado transversal 0.62.0
Studio experimental: transformaciones, distribución de pivotes, imán grupal y runner; ver 66–69. Sin cambios en el contrato de este documento; QA integral, 38 bases, aprobación artística y gates de lanzamiento pendientes. NO-GO.


## Estado del organizador — v0.62.0 (QA)
RSVP, cronograma y wishlist: núcleos PHP aislados, 49 comprobaciones aprobadas con PHP 8.4.24 y blobs cotejados. Ver [31-panel-organizador.md](31-panel-organizador.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No se modifica el contrato de este documento ni se habilita publicación, persistencia, autorización o correo. Gates pendientes; NO-GO.


## Estado vigente del organizador — v0.62.0
Autorización de propietario y composición interna del dashboard; 120 comprobaciones PHP aisladas aprobadas. Consultar el estado vigente y sus límites en [31-panel-organizador.md](31-panel-organizador.md), [10-qa-operaciones.md](10-qa-operaciones.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). Los contratos de este documento se conservan. No se habilitan rutas, DB ni SMTP. NO-GO.


## Requisito transversal vigente — PHP 8.5
PHP 8.5.x de 64 bits es obligatorio en desarrollo, QA y producción. Runner y preflight lo exigen; 10 pruebas de política aprobadas en PHP 8.4.24, evidencia histórica, no certificación 8.5. Ver [10-qa-operaciones.md](10-qa-operaciones.md), [14-hostinger.md](14-hostinger.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No cambia el contrato funcional ni acredita despliegue. NO-GO.


## Inventario vigente
627 wrappers vectoriales de 28 láminas recontados en V8: 546 previos + 20 olivecourt + 30 crown + 17 dovewater + 14 memoryalbum. Atlas botánico 54 según evidencia histórica; total estimado 681. No se cuentan copias ni nodos internos. Identificadores deterministas y editor por wrapper; QA integral pendiente.
