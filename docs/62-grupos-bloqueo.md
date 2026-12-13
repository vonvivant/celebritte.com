# 62 — Grupos y bloqueo de transformación

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Grupos guardados por composición (máximo 27, mínimo dos miembros sin grupo, IDs automáticos y miembros disjuntos). Seleccionar grupo marca miembros actualmente visibles y desbloqueados; desagrupar no cambia geometría. No hay grupos anidados ni transformaciones de grupo por mouse. Bloqueo por objeto o selección, desbloqueo de todos los objetos del estilo, incluso ocultos. Impide X/Y, escala, rotación, orden y reset por objeto, no color, opacidad, visibilidad ni animación. Los grupos y bloqueos se guardan en estado del evento y JSON local, con undo/redo; no hay persistencia por cuenta, importación ni renderer de producción. La selección actual no se exporta. Los estilos y capas mantienen su geometría original.

QA: sintaxis JS y seis casos de lógica de grupo ejecutados. tests/studio_layer_groups.py preparado para 12 pilotos, no ejecutado. El runtime local tiene Chromium/Playwright pero no puede descargar el repositorio por DNS. Pendiente prueba integral de navegador, PHP, accesibilidad, import/export, revisión visual y despliegue. NO-GO.


## Actualización 0.56.0 — arrastre de selección múltiple
Los doce pilotos permiten arrastrar un miembro marcado para mover conjuntamente objetos visibles desbloqueados, incluidos grupos recuperados. Se congelan offsets iniciales; límites comunes, espejo derecho y borrador DOM; contornos actualizados durante gesto. Escape/pointercancel restauran todos, clic sin movimiento no cambia historial; una confirmación = una entrada. Se conserva selección, color, locks y estado compartido. Arrastre múltiple sin imán, giro/escala grupal ni jerarquía. Sintaxis y simulación de traslado, límites, espejo y restauración comprobados; prueba de eventos de navegador preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 63. NO-GO.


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


## Incremento: etiquetas de grupos y exportación limpia

Renombrado de grupos guardados desde el panel, por ID estable y sin alterar miembros ni transformaciones; botón/Enter, undo/redo mediante change, nombres de 1–48 unidades UTF-16, sin controles, bidi overrides o surrogates aislados. Importación v1 acepta nombres antiguos y personalizados, texto literal, sin HTML activo; se conservan grupos grandes importados previamente. Exportación HTML elimina tiradores grupales sin modificar DOM original. 143 comprobaciones de importación (50 bases), 34 de exportación estática simulada y compilación JS completa aprobadas en V8. Regresiones Chromium ampliadas, no ejecutadas; no cambiar estado de producción.
