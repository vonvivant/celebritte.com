# 54 — Inspector de objetos botánicos

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


54 objetos de Herbario identificados por lado/tipo/índice: 14 ramas, ocho flores, 32 destellos. Minimalista no renderiza atlas; intermedia seis ramas/dos flores, avanzada todos los objetos si se habilitan capas. Inspector selecciona objeto sin mutar diseño, admite offsets locales X [-120,120], Y [-240,240], escala 25–200%, rotación ±180°, opacidad 0–100%, orden relativo ±30 dentro del mismo SVG, visibilidad, animación (auto/off/grow/glimmer) y color validado mediante selector universal. El lado derecho se refleja, por lo que X se interpreta localmente. Los overrides son comunes a tarjeta y micrositio y están en estado local exportable; undo/redo conserva cambios, reset elimina override individual. Color nulo hereda capa, historial no se exporta. No admite SVG arbitrario. No hay arrastre directo, cambio de lado ni edición de pétalos. Movimiento sólo avanzado, global off y reduced-motion prevalecen. Se conservan las once láminas y el atlas de 0.46.

QA: compilación sintáctica JS y DOM simulado del atlas comprobados con 54 IDs, 27 objetos por lado, límites, opacidad, color y apagado individual. tests/studio_botanical_objects.py preparado; no se ejecutó Chromium/Playwright/PHP ni inspección visual humana. Mantener DT-010/014 y NO-GO.

## Actualización 0.48.0
Se conserva el inspector de 54 objetos botánicos; el inspector vectorial adicional no modifica Herbario. Ver 55.


## Actualización 0.49.0 — edición directa en lienzo
Herbario incorpora modo explícito Mover ornamentos, selección en el SVG y arrastre de ramas/flores/destellos visibles, indicador de selección y sincronización del inspector. Coordenadas locales por matriz inversa (incluido lado derecho reflejado), límites existentes, borrador visual y un commit de undo por gesto completado; Escape/cancelación revierte, edición no exporta selección. El modo suspende animación del atlas y no afecta apertura ni foto; se desactiva en minimalista o sin ornamento. Se conserva el inspector de 219 objetos de once láminas y 54 botánicos (273 total). Arrastre sólo botánico; tiradores de escala/rotación, teclado directo y otros estilos pendientes. Sintaxis y matemática comprobadas; nueva prueba Playwright preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, cero aprobadas. Ver 56. NO-GO.


## Actualización 0.50.0 — tiradores de transformación
Modo Mover ornamentos de Herbario: contorno de selección, tirador cuadrado de escala uniforme y circular de rotación, tamaño ajustado a pantalla, origen local SVG compartido con inspector, rotación opcional en pasos de 15° con Shift. Un gesto confirmado = un cambio en historial; Escape/cancelación conserva el estado previo. Las marcas de edición son efímeras, no se exportan ni aparecen fuera del modo. Se conservan 273 objetos por inspector y arrastre sólo de Herbario. Sintaxis JS y nueve comprobaciones matemáticas ejecutadas; prueba de navegador preparada, no ejecutada. Falta validar hit testing, tiradores recortados, escala táctil, rotación reflejada, otras láminas y QA integral. 50 bases objetivo, 12 pilotos, cero aprobadas. Ver 57. NO-GO.


## Actualización 0.51.0
Se conserva el comportamiento previo; se amplía el modo de edición directa a las otras once láminas. Ver 58. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.52.0
Herbario ajusta objetos dentro de cada SVG lateral, no entre lados. Ver 59. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.53.0
El desplazamiento horizontal por teclado invierte el atlas derecho reflejado. Ver 60. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.54.0
Selección de múltiples objetos botánicos visibles, con sentido horizontal reflejado y límites comunes. Ver 61. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.55.0 — grupos y bloqueo de transformación
Panel de capas de los doce pilotos: grupos guardados por composición con IDs/nombres automáticos, selección de miembros visibles no bloqueados, desagrupación, bloqueo individual o conjunto y desbloqueo del estilo. El bloqueo impide posición, escala, rotación, orden y reset; conserva color, opacidad, visibilidad y animación. Arrastre/tiradores, inspector y flechas respetan bloqueo; grupos/locks forman parte del estado local y exportación JSON, con undo/redo. Grupos disjuntos, máximo 27 por estilo, sin jerarquía ni transformación grupal por mouse. Los grupos son selecciones reutilizables, no nodos SVG. Sintaxis y seis casos de lógica comprobados; Playwright integral preparado no ejecutado (checkout remoto no accesible desde runtime local). 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 62. NO-GO.


## Actualización 0.56.0
Arrastre conjunto con límites comunes y reflejo derecho. Ver 63. Sin nueva prueba Chromium/PHP. NO-GO.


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
