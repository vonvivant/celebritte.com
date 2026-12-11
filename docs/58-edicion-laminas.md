# 58 — Edición directa de láminas

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Los once estilos con lámina comparten el modo Mover ornamentos con Herbario. Selección de objetos visibles, arrastre X/Y ±100, escala 25–200%, rotación ±180° y Shift de 15°. La matriz inversa del SVG conserva coordenadas locales; pivote centro de fill-box. Contorno y tiradores en overlay hermano para no alterar el bbox. Borrador DOM, un commit por gesto, Escape/pointercancel/lostpointercapture restauran estado. El inspector numérico permanece como alternativa de teclado. Selección no exportable; los overrides sí, compartidos en tarjeta y portada. Minimalista y ornamento apagado deshabilitan modo. No hay selección múltiple ni agrupación. 219 objetos de láminas y 54 de Herbario; no todos visibles en cada densidad.

QA: sintaxis JS y seis casos de matemática ejecutados. `tests/studio_plate_canvas.py` preparado para los once estilos; no ejecutado. Pendientes hit testing, geometría real, recorte, táctil, foco, contraste, QA general de Studio/PHP y evaluación artística. NO-GO.


## Actualización 0.52.0 — guías magnéticas
Modo de edición de los doce pilotos con guías de alineación a bordes/centros de objetos visibles del mismo SVG y de su viewBox, tolerancia de seis píxeles CSS, proyección local y límites existentes. Guías independientes por eje, botón de activación y Alt para desplazamiento libre; Shift conserva giro de 15°. Sólo durante arrastre; candidatos congelados por gesto, un cambio de historial, limpieza al cancelar o confirmar. No cruza atlas botánicos ni alinea con texto/foto; no hay distribución o agrupación. Sintaxis y ocho casos matemáticos ejecutados; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 59. NO-GO.


## Actualización 0.53.0 — precisión de selección y movimiento accesible
Umbral de tres píxeles CSS antes de aplicar arrastre/ajuste magnético: clic sin movimiento sólo selecciona. Controles de desplazamiento por botones y teclado, pasos de 1/10 unidades, límites del inspector y sentido visual correcto en atlas derecho reflejado. Movimiento libre sin imán, historial por acción y estado común tarjeta/portada; controles no exportables. Conserva doce pilotos y 273 objetos. Sintaxis y ocho casos lógicos ejecutados; prueba Playwright preparada, no ejecutada. La demostración en línea anterior falló en el cliente de chat, no demuestra un fallo del Studio; sustitución de la vista ilustrativa independiente. Pendiente QA real de gestos, foco, táctil, selección múltiple y panel de capas. 50 bases objetivo, cero aprobadas. Ver 60. NO-GO.


## Actualización 0.54.0 — panel de capas y selección múltiple
Panel de objetos visibles en los doce pilotos, selección por casillas, seleccionar todos/limpiar, contornos de edición y movimiento conjunto por botones/flechas de 1/10 unidades. Límite común preserva desplazamiento relativo en coordenadas locales, incluso atlas derecho reflejado; un cambio de historial por acción, selección fuera del JSON. Clic directo o inspector vuelven a edición individual. No hay arrastre múltiple, agrupación persistente, orden jerárquico ni duplicación libre. Sintaxis y seis casos de movimiento conjunto comprobados; prueba Playwright preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 61. NO-GO.


## Actualización 0.55.0
El bloqueo impide arrastre y tiradores de objetos bloqueados; grupos guardados se seleccionan desde el panel y se mueven mediante flechas. Ver 62. Sin nueva prueba Chromium/PHP. NO-GO.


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
