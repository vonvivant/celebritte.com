# 47 — Demostración Herbario de amor

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estudio visual independiente, no plantilla comercial. Abrir `studio/demos/herbario-de-amor.html` en navegador local. Seleccionar minimalista, intermedia o avanzada; abrir la tarjeta, recorrer tres capítulos y probar RSVP ficticio. SVG fijo generado por DOM, sin dependencias externas; interruptor de animaciones y CSS prefers-reduced-motion. Textos ficticios fijos, sin editor propio ni enlace público real. Geometría adaptable por escalado; evaluar distorsión en móvil.

QA local ejecutado mediante Playwright/Chromium con `page.set_content`: 12 combinaciones (390/1100 px, tres niveles, dos preferencias de movimiento); apertura, foco, aria-expanded, simulación RSVP, reset, control global, overflow global, errores JS y ausencia de peticiones HTTP(S). Ver `tests/studio_herbario.py`. No se ejecutó QA del editor integrado ni PHP ni navegación file:// (entorno bloqueó esa navegación). No acredita accesibilidad integral, calidad comercial ni rendimiento de todos los dispositivos.

Pendientes: migración al renderer editable, capas y paleta editables, medios originales/licenciados, tipografía, mayor riqueza avanzada, exportación y módulos reales, ES/EN/PT, revisión humana 27/30 y gates técnicos. NO-GO.


## Actualización 0.40.0 — catálogo tipográfico ampliado
Inventario Fontsource fijado por blob: 2.192 familias/IDs publicados, 2.183 paquetes estáticos y nueve sólo variables; 16 pilas locales como fallback. Selector buscable, dos fuentes independientes y controles globales de peso, cursiva, escala, tracking, interlineado y alineación; tarjeta y micrositio comparten estado. Las familias no instaladas aparecen deshabilitadas. Instalador npm opt-in por IDs o --all, versiones fijadas, sin scripts, licencias permitidas y textos conservados, CSS local bajo demanda; preview generado separado con CSP de mismo origen. No se descargaron paquetes en esta sesión por falta de red del entorno; no se acredita cobertura real ni QA Chromium/PHP. Pendientes licencia individual, instalación completa, cobertura ES/EN/PT, editor por elemento, exportación, rendimiento y revisión humana. NO-GO. Ver docs/48-tipografias.md.


## Actualización 0.41.0 — colores RGB y recientes
Selector reutilizable para todo campo de color del Studio (fondo, texto, acento y tarjetas): paleta nativa, HEX y RGB entero 0–255, validación y aplicación explícita. Historial compartido de hasta 30 colores distintos, más recientes primero, normalización HEX, sin registrar valores iniciales ni cambios de plantilla/undo. Persistencia local por navegador/origen mediante localStorage, alternativa en memoria si falla; borrar historial manualmente. No sincroniza cuentas ni incluye historial en JSON del evento. Pruebas preparadas, comprobación estática únicamente; no se acredita QA Chromium/PHP. Pendiente integración por elemento, capas artísticas y producción. NO-GO. Ver docs/49-colores-rgb.md.

## Actualización 0.42.0
Sin cambios en este módulo; Studio incorpora encuadre de fotografía por separado. Ver 50.


## Actualización 0.43.0
La demo artística aislada no cambia; la rueda cromática se incorpora al Studio editable. Ver 49. Sin nueva prueba Chromium/PHP. NO-GO.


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
Sin cambio funcional en este subsistema; edición directa limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 56. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.50.0
Se conserva el comportamiento previo de este subsistema; los tiradores se limitan al modo de edición de Herbario. Ver 57. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.51.0
Se conserva el comportamiento previo; se amplía el modo de edición directa a las otras once láminas. Ver 58. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.52.0
Se conserva el comportamiento previo; guías limitadas a objetos vectoriales, sin ajuste a texto o fotografía. Ver 59. Sin nueva prueba Chromium/PHP. NO-GO.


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
