# 49 — Paleta RGB y colores recientes

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Regla de producto: todos los controles de color del editor deben reutilizar el mismo selector RGB/HEX/nativo y sugerir los últimos 30 colores elegidos. En el Studio actual cubre fondo, texto, acento y tarjetas, para los 12 pilotos y tres niveles. Los valores se normalizan a #RRGGBB, los duplicados pasan al primer lugar y el 31.º desplaza el más antiguo. Sólo elecciones explícitas; no registrar defaults, render, undo/redo ni cambios de plantilla. Borrar historial no cambia el diseño.

Persistencia: localStorage por origen/perfil de navegador, clave versionada `celebritte.studio.colors.v1`; lista de valores exclusivamente, sin datos de evento. Ante acceso bloqueado, cuota o JSON inválido se usa memoria de sesión. No se garantiza persistencia en file://, navegación privada ni entre dispositivos. Futuro editor autenticado: aislar por cuenta y definir sincronización y borrado; el historial no se exporta con el evento. El picker no acepta CSS arbitrario.

QA: `python3 tests/studio_colors.py` requiere Playwright/Chromium. Preparada, no ejecutada; probar entradas inválidas, RGB, 30 MRU, persistencia, foco, aislamiento, teclado y contraste. La demo artística independiente no es el editor. NO-GO.

## Actualización 0.42.0
Sin cambios en este módulo; Studio incorpora encuadre de fotografía por separado. Ver 50.


## Actualización 0.43.0 — rueda cromática RGB
Por pedido del usuario se reemplaza el selector nativo por rueda cromática completa (tono/saturación) y plano bidimensional de saturación/luminosidad, estilo selector gráfico de diseño, sin sliders. Clic/arrastre aplica al completar gesto; teclado, RGB y HEX siguen disponibles; cancelación restaura valor aplicado. Se conservan los 30 recientes únicos y persistencia local, sin registrar movimientos intermedios. Componente común para fondo, texto, acento y tarjetas; futuro arte por capas pendiente. Se preserva fotografía/encuadre de 0.42.0. Pruebas de navegador ampliadas, no ejecutadas; sin nuevas aprobaciones ni despliegue. Ver 49. NO-GO.


## Actualización 0.44.0 — arte botánico editable
Herbario de amor incorpora dos ilustraciones vectoriales proporcionales compartidas por portada y tarjeta, con capas independientes de follaje, flores y destellos, seis campos nuevos de estado, rueda cromática RGB/HEX y 30 recientes. Minimalista sin atlas, intermedia seis ramas/dos flores, avanzada catorce ramas/ocho flores/32 destellos si están habilitados. Animaciones finitas y movimiento reducido. Se conserva fotografía/encuadre y tipografía. El SVG sigue siendo fijo y no permite editar cada pétalo ni posición. Sintaxis JS comprobada; prueba Chromium preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 36 variantes y cero aprobaciones. No desplegar. Ver 51.

## Actualización 0.45.0
Sin cambios funcionales en este módulo; nuevo arte vectorial en el Studio principal. Ver 52.

## Actualización 0.46.0
Sin cambios funcionales en este módulo; ampliación de arte del Studio principal. Ver 53.


## Actualización 0.47.0 — inspector de objetos botánicos
Herbario: 54 objetos estables, desplazamiento X/Y, escala, rotación, opacidad, orden relativo por lado, visibilidad, movimiento y color con rueda RGB/HEX y 30 recientes. Herencia de capa, reset por objeto, undo/redo y exportación JSON; tarjeta y portada comparten estado. Se conserva íntegra la colección de doce pilotos con arte temático de 0.46.0. Sin arrastre directo ni edición de pétalos. Sintaxis y DOM simulado comprobados para el atlas; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Ver 54. NO-GO.

## Actualización 0.48.0
Sin cambios funcionales en este módulo; ampliación del inspector vectorial del Studio principal. Ver 55.


## Actualización 0.49.0
Se conserva rueda cromática y 30 colores recientes; arrastrar no altera historial cromático. Ver 56. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.50.0
Se conserva el comportamiento previo de este subsistema; los tiradores se limitan al modo de edición de Herbario. Ver 57. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.51.0
Se conserva rueda RGB y 30 recientes; los gestos geométricos no modifican colores. Ver 58. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.52.0
Se conserva rueda cromática y 30 recientes; la alineación no modifica el historial de color. Ver 59. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.53.0
Se conserva el comportamiento anterior; los controles de desplazamiento sólo operan en el modo de edición directa. Ver 60. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.54.0
Se conserva comportamiento anterior; el nuevo panel sólo lista objetos vectoriales visibles y no modifica los demás controles. Ver 61. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.55.0
Se conserva rueda cromática y 30 recientes; el bloqueo geométrico no impide cambios de color. Ver 62. Sin nueva prueba Chromium/PHP. NO-GO.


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
