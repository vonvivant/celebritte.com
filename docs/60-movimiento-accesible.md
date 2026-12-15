# 60 — Movimiento accesible y selección precisa

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Modo de edición: el arrastre sólo comienza tras tres píxeles CSS de movimiento. Antes de ese umbral, seleccionar no altera offsets ni historial; se mantienen cancelación y ajuste magnético previo. Panel de flechas con paso 1 o 10 unidades locales; teclado cuando el foco está en un botón de desplazamiento, Shift usa paso 10. No intercepta campos de texto. X se invierte para atlas derecho, por lo que derecha/izquierda corresponden al sentido visual. Usa límites existentes, sin ajuste magnético, sin modificar colores y sin exportar controles. Una acción efectiva crea una entrada de historial; posición compartida en tarjeta y micrositio. Disponible para objetos visibles de los doce pilotos en modo de edición.

QA ejecutado: sintaxis JS y ocho casos lógicos de umbral, persistencia del gesto, espejo y límites. Prueba `tests/studio_canvas_nudge.py` preparada para doce pilotos, no ejecutada. Pendiente validación de clic real, foco, tacto, accesibilidad integral, rendimiento, regresión PHP y evaluación humana. El error de una visualización ilustrativa del chat no se atribuye al renderer sin evidencia; no se dispone del runtime original de esa vista. NO-GO.


## Actualización 0.54.0 — panel de capas y selección múltiple
Panel de objetos visibles en los doce pilotos, selección por casillas, seleccionar todos/limpiar, contornos de edición y movimiento conjunto por botones/flechas de 1/10 unidades. Límite común preserva desplazamiento relativo en coordenadas locales, incluso atlas derecho reflejado; un cambio de historial por acción, selección fuera del JSON. Clic directo o inspector vuelven a edición individual. No hay arrastre múltiple, agrupación persistente, orden jerárquico ni duplicación libre. Sintaxis y seis casos de movimiento conjunto comprobados; prueba Playwright preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 61. NO-GO.


## Actualización 0.55.0
Las flechas excluyen objetos bloqueados y permiten seleccionar miembros de grupos guardados. Ver 62. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.56.0
Se conserva el comportamiento previo; arrastre conjunto limitado a objetos vectoriales visibles y desbloqueados. Ver 63. Sin nueva prueba Chromium/PHP. NO-GO.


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

## Evidencia y corrección — 2026-12-15

La espera de entrada de secciones usa locator CSS `.section:last-child.section-arrived` en vez de wait_for_function con evaluación textual. No se permite unsafe-eval ni se relaja CSP. Revalidación Chromium de scroll y preferencias de movimiento PASS en 49546556781.

## Resultado de regresión Studio — 2026-12-15

Run 49546556781 confirma scroll progresivo, foco y controles de movimiento con la espera locator y CSP intacta.
