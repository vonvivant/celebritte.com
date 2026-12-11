# 63 — Arrastre múltiple

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


En modo de edición, marcar dos o más objetos visibles desbloqueados (o recuperar un grupo) y arrastrar uno de ellos. Se mantiene la selección, se congelan los offsets y se aplica un desplazamiento común dentro de la intersección de límites. El sentido X del atlas derecho se invierte. Los cambios provisionales afectan sólo al DOM; los contornos se actualizan y la cancelación restaura todos los objetos. Una operación efectiva genera una sola entrada en historial. La selección no se exporta; los offsets sí. El arrastre múltiple no utiliza guías magnéticas, ni escala/giro conjunto; no hay grupos anidados. Conserva bloqueos geométricos y controles individuales.

QA: sintaxis y simulación con los helpers reales (traslado de lámina, espejo, límite común y restauración) ejecutadas. Prueba tests/studio_batch_drag.py preparada para doce pilotos, con dispatch de eventos y captura simulada; no ejecutada. Falta Chromium integral, hit-testing nativo, tacto, PHP y evaluación artística. NO-GO.


## Estado transversal 0.58.0
Duplicación y eliminación experimental de copias de ornamentos; ver [65](65-eliminacion-copias.md). Sin nueva validación de producción. NO-GO.


## Estado transversal 0.62.0
Studio experimental: transformaciones, distribución de pivotes, imán grupal y runner; ver 66–69. Sin cambios en el contrato de este documento; QA integral, 38 bases, aprobación artística y gates de lanzamiento pendientes. NO-GO.


## Estado del organizador — v0.62.0 (QA)
RSVP, cronograma y wishlist: núcleos PHP aislados, 49 comprobaciones aprobadas con PHP 8.4.24 y blobs cotejados. Ver [31-panel-organizador.md](31-panel-organizador.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No se modifica el contrato de este documento ni se habilita publicación, persistencia, autorización o correo. Gates pendientes; NO-GO.


## Estado vigente del organizador — v0.62.0
Autorización de propietario y composición interna del dashboard; 120 comprobaciones PHP aisladas aprobadas. Consultar el estado vigente y sus límites en [31-panel-organizador.md](31-panel-organizador.md), [10-qa-operaciones.md](10-qa-operaciones.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). Los contratos de este documento se conservan. No se habilitan rutas, DB ni SMTP. NO-GO.


## Requisito transversal vigente — PHP 8.5
PHP 8.5.x de 64 bits es obligatorio en desarrollo, QA y producción. Runner y preflight lo exigen; 10 pruebas de política aprobadas en PHP 8.4.24, evidencia histórica, no certificación 8.5. Ver [10-qa-operaciones.md](10-qa-operaciones.md), [14-hostinger.md](14-hostinger.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No cambia el contrato funcional ni acredita despliegue. NO-GO.
