# 48 — Catálogo tipográfico

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Objetivo ampliado por pedido del usuario: todas las familias abiertas publicadas en el inventario Fontsource, no fuentes comerciales sin autorización. Snapshot 2.192 IDs, blob `cf0aec32ece39c5120f0755f08a16669aaa7058f`, 2.183 estáticas y nueve sólo variables. No equivale a 2.192 fuentes instaladas o revisadas. Incluye escrituras no latinas; cobertura y disponibilidad por idioma se deben comprobar. Las 16 pilas locales no garantizan una cara instalada. No distribuir fuentes propietarias.

## Provisionamiento de laboratorio

Requiere Python 3.10+, npm y red saliente. Desde raíz:

```sh
python3 scripts/install_studio_fonts.py lora playfair-display great-vibes
# Catálogo completo (coste de disco/red alto):
python3 scripts/install_studio_fonts.py --all
python3 -m http.server 8080 --bind 127.0.0.1
```

Abrir `http://127.0.0.1:8080/studio/fonts-preview.html`. No servir en producción. Los paquetes se fijan por versión, no se ejecutan scripts, se conservan licencias y recibos; las licencias desconocidas, metadatos faltantes o CSS no soportado fallan explícitamente. Repetir por IDs fallidos tras revisar. El instalador no es una auditoría de cadena de suministro: faltan integridades preaprobadas, límites globales de recursos, validación de todos los paquetes y revisión legal. Sólo se carga la hoja local de la fuente seleccionada; el navegador descarga las caras necesarias. No usar Google Fonts remoto en invitados. El preview base permanece offline y no pide recursos; las opciones no instaladas están deshabilitadas. No desplegar.

## QA

No se ejecutó npm por bloqueo de DNS/red. Se añadió prueba estática de inventario/controles y prueba de navegador pendiente. Verificar selección, edición, undo/redo, tarjeta/micrositio, móvil, fuentes reales mediante document.fonts, cobertura ES/EN/PT, estilos/variantes y exportación. No se acredita aprobación artística. NO-GO.


## Actualización 0.41.0 — colores RGB y recientes
Selector reutilizable para todo campo de color del Studio (fondo, texto, acento y tarjetas): paleta nativa, HEX y RGB entero 0–255, validación y aplicación explícita. Historial compartido de hasta 30 colores distintos, más recientes primero, normalización HEX, sin registrar valores iniciales ni cambios de plantilla/undo. Persistencia local por navegador/origen mediante localStorage, alternativa en memoria si falla; borrar historial manualmente. No sincroniza cuentas ni incluye historial en JSON del evento. Pruebas preparadas, comprobación estática únicamente; no se acredita QA Chromium/PHP. Pendiente integración por elemento, capas artísticas y producción. NO-GO. Ver docs/49-colores-rgb.md.

## Actualización 0.42.0
Sin cambios en este módulo; Studio incorpora encuadre de fotografía por separado. Ver 50.


## Actualización 0.43.0
Sin cambios en familias tipográficas; el selector de color común se utilizará en futuros controles por elemento. Ver 49. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.44.0
Se preservan controles tipográficos y catálogo de fuentes; el atlas no añade dependencias tipográficas ni altera títulos. Ver 51. Sin nueva prueba Chromium/PHP. NO-GO.

## Actualización 0.45.0
Sin cambios funcionales en este módulo; nuevo arte vectorial en el Studio principal. Ver 52.

## Actualización 0.46.0
Sin cambios funcionales en este módulo; ampliación de arte del Studio principal. Ver 53.


## Actualización 0.47.0
Se conservan controles tipográficos y catálogo; no se modifica instalación de fuentes. Ver 54. Sin nueva prueba Chromium/PHP. NO-GO.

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
