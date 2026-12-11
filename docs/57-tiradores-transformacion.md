# 57 — Tiradores de transformación

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Herbario, modo explícito Mover ornamentos: selección SVG con contorno, tirador cuadrado para escala uniforme (25–200%) y circular para rotación (±180° normalizada). Shift aproxima la rotación a pasos de 15°. El pivote es el origen de transformación del objeto, no necesariamente el centro geométrico. Se reutiliza conversión inversa de pantalla a SVG, límites del inspector y borrador visual; un gesto confirmado genera una entrada de historial. Cancelación/Escape restaura estado previo. Los tiradores son efímeros y no forman parte de la exportación. El inspector numérico es la alternativa de teclado. No hay escala no uniforme, selección múltiple ni arrastre de otras láminas.

QA ejecutado: sintaxis JS y nueve casos de matemática de escala, límites, rotación positiva/negativa, vuelta angular, Shift, radio nulo y desplazamiento. `tests/studio_botanical_handles.py` preparado, no ejecutado. Verificar recorte de tiradores, gestos reales, espejo derecho, tamaño de objetivo táctil, cancelación, foco y paridad tarjeta/micrositio. No se ejecutó PHP ni QA integrado; no hay aprobación comercial. NO-GO.


## Actualización 0.51.0 — edición directa en doce pilotos
El modo Mover ornamentos se extiende a las once láminas vectoriales: selección, arrastre, escala uniforme y rotación con Shift a 15°, usando los mismos overrides del inspector. Contorno y tiradores son hermanos del objeto para no modificar su pivote CSS. Coordenadas SVG, límites de lámina ±100, historial por gesto y cancelación; tarjeta/micrositio comparten estado. Se conserva Herbario y 273 objetos editables. Sintaxis JS y seis comprobaciones matemáticas ejecutadas; prueba Playwright de once estilos preparada, no ejecutada. Pendiente hit testing, recorte de tiradores, táctil, foco, contraste, guías, agrupación y QA integral. 50 bases objetivo, 12 pilotos, cero aprobadas. Ver 58. NO-GO.


## Actualización 0.52.0 — guías magnéticas
Modo de edición de los doce pilotos con guías de alineación a bordes/centros de objetos visibles del mismo SVG y de su viewBox, tolerancia de seis píxeles CSS, proyección local y límites existentes. Guías independientes por eje, botón de activación y Alt para desplazamiento libre; Shift conserva giro de 15°. Sólo durante arrastre; candidatos congelados por gesto, un cambio de historial, limpieza al cancelar o confirmar. No cruza atlas botánicos ni alinea con texto/foto; no hay distribución o agrupación. Sintaxis y ocho casos matemáticos ejecutados; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 59. NO-GO.


## Actualización 0.53.0
El umbral de tres píxeles también evita transformaciones involuntarias con tiradores. Ver 60. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.54.0
Los tiradores permanecen individuales; se ocultan durante la selección múltiple. Ver 61. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.55.0
El bloqueo impide arrastre y tiradores de objetos bloqueados; grupos guardados se seleccionan desde el panel y se mueven mediante flechas. Ver 62. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.56.0
Tiradores siguen siendo individuales; sin escala o giro múltiple. Ver 63. Sin nueva prueba Chromium/PHP. NO-GO.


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
