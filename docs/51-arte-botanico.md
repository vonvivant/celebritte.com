# 51 — Arte botánico editable

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estudio de Herbario integrado al Studio, no renderer productivo. Dos SVG proporcionales laterales en tarjeta y portada. Estado local: leafLayer/flowerLayer/sparkLayer, leafColor/flowerColor/sparkColor; selector universal de rueda cromática, RGB/HEX y 30 recientes. El interruptor de ornamento y nivel minimalista prevalecen. Intermedio: seis ramas y dos flores; avanzado: catorce ramas, ocho flores y 32 destellos. Los colores de destellos también acentúan los centros florales. Todos son recursos fijos construidos por DOM; no se acepta SVG arbitrario. Movimiento finito, apagado global y reduced-motion. Conserva foto y campos de evento.

QA: sintaxis JS comprobada antes de commit; tests/studio_botanical.py preparado para móvil/escritorio, densidad, tarjeta, color, undo, visibilidad y movimiento, no ejecutado. No afirmar calidad visual ni aprobación. Pendientes: inspección visual, contrastes, geometría editable, integración de capítulos, fuentes reales, exportación, rendimiento y módulos de producción. NO-GO.

## Actualización 0.45.0
Se preserva el atlas botánico 0.44 y sus controles independientes; las nuevas láminas se aplican a otras cuatro composiciones, sin duplicar arte en Herbario. Ver 52.

## Actualización 0.46.0
Se conserva el atlas botánico y sus capas independientes. Se corrige una prueba antigua que buscaba .art-ornament en vez de .botanical-atlas. Ver 53.


## Actualización 0.47.0 — inspector de objetos botánicos
Herbario: 54 objetos estables, desplazamiento X/Y, escala, rotación, opacidad, orden relativo por lado, visibilidad, movimiento y color con rueda RGB/HEX y 30 recientes. Herencia de capa, reset por objeto, undo/redo y exportación JSON; tarjeta y portada comparten estado. Se conserva íntegra la colección de doce pilotos con arte temático de 0.46.0. Sin arrastre directo ni edición de pétalos. Sintaxis y DOM simulado comprobados para el atlas; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Ver 54. NO-GO.

## Actualización 0.48.0
Se conserva el inspector de 54 objetos botánicos; el inspector vectorial adicional no modifica Herbario. Ver 55.


## Actualización 0.49.0
El atlas admite arrastre local acotado en modo explícito; se conservan capas y colores. Ver 56. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.50.0
Herbario incorpora escala uniforme y rotación por tiradores en modo explícito; capas y geometría se conservan. Ver 57. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.51.0
Se conserva el comportamiento previo; se amplía el modo de edición directa a las otras once láminas. Ver 58. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.52.0
Herbario ajusta objetos dentro de cada SVG lateral, no entre lados. Ver 59. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.53.0
Se conserva el comportamiento anterior; los controles de desplazamiento sólo operan en el modo de edición directa. Ver 60. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.54.0
Se conserva comportamiento anterior; el nuevo panel sólo lista objetos vectoriales visibles y no modifica los demás controles. Ver 61. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.55.0
Se conserva el comportamiento previo; grupos y bloqueo geométrico sólo afectan el editor de objetos vectoriales. Ver 62. Sin nueva prueba Chromium/PHP. NO-GO.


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
