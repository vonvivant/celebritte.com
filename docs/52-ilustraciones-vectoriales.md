# 52 — Ilustraciones vectoriales originales

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Versión 0.45.0. Cuatro estudios gráficos originales creados mediante geometría fija SVG DOM en studio/pilot.html. Pétalos de seda: cuatro rosas, pétalos de cuatro capas y trazos finos. Noir doré: abanico, rayos escalonados y rombo. Luna de cristal: creciente, constelación y prismas facetados. Pasaporte al sí: atlas ficticio, curvas, ruta y rosa de los vientos. Se conserva el atlas botánico 0.44 con sus capas y colores, sin superponerle una segunda lámina; otros siete pilotos mantienen sus motivos anteriores.

## Edición

Una misma geometría se reutiliza en tarjeta y portada; el texto y la foto se mantienen independientes. Los controles Escala de ilustración (70/100/125%) y Opacidad de ilustración (40/70/100%) aparecen para las cuatro láminas, con estado local, undo/redo y JSON existente. Intermedio y avanzado las muestran cuando el ornamento está habilitado; minimalista las omite. El tamaño se acota al contenedor; la opacidad y el color de tema no requieren importar SVG. No se implementa edición de nodos, capas libres, recolor independiente, ni nuevos assets fotográficos. Herbario y su demo independiente se conservan.

## Evidencia

Compilación sintáctica del JavaScript posterior a reconciliar el avance concurrente 0.44 aprobada. Se ejecutó la fábrica de SVG con DOM simulado: cuatro árboles con 284, 39, 32 y 34 nodos incluida raíz; se comprobaron opacidad 0.7, escala 1.25 y rechazo de estilos no soportados. Se comprobó estructuralmente que se conservan la función y ambos puntos de uso del atlas botánico. No es render de navegador ni certificación artística. tests/studio_plates.py prepara pruebas Playwright de paridad geométrica, dos tamaños de vista, tres niveles, controles, undo y aislamiento; no ejecutadas. No se reejecutó PHP. Atributos SVG fijos, sin importación de markup ni red. Pendiente revisar contraste, tipografía real, solapamientos, rendimiento y capturas completas de referencia. Gate vigente 27/30, ningún criterio inferior a 4, revisión humana y gates técnicos adicionales. 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Producción NO-GO.

## Actualización 0.46.0
Siete nuevas escenas SVG: folio editorial, postales, cine, cohete, arcade, vitral y skyline. Once estilos con láminas compartidas entre tarjeta y portada, más atlas botánico independiente. DOM simulado comprobado, navegador y evaluación artística pendientes. 12/50 pilotos, 0 aprobados. Ver 53.


## Actualización 0.47.0 — inspector de objetos botánicos
Herbario: 54 objetos estables, desplazamiento X/Y, escala, rotación, opacidad, orden relativo por lado, visibilidad, movimiento y color con rueda RGB/HEX y 30 recientes. Herencia de capa, reset por objeto, undo/redo y exportación JSON; tarjeta y portada comparten estado. Se conserva íntegra la colección de doce pilotos con arte temático de 0.46.0. Sin arrastre directo ni edición de pétalos. Sintaxis y DOM simulado comprobados para el atlas; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Ver 54. NO-GO.

## Actualización 0.48.0
Once láminas disponen de inspector de 219 objetos raíz editables, compartidos entre tarjeta y portada. Se preserva Herbario. DOM simulado y componente aislado Chromium comprobados; integración completa y evaluación artística pendientes. 12/50 pilotos, 0 aprobados. Ver 55.


## Actualización 0.49.0
Sin cambio funcional en este subsistema; edición directa limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 56. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.50.0
Se conserva el comportamiento previo de este subsistema; los tiradores se limitan al modo de edición de Herbario. Ver 57. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.51.0
Las once láminas reciben selección, arrastre y tiradores; se conserva la geometría original. Ver 58. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.52.0
Las once láminas incorporan guías por bordes y centros del mismo SVG. Ver 59. Sin nueva prueba Chromium/PHP. NO-GO.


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


## Nuevas láminas
Grabado costero de Villa Limone y encaje/pliegues de Atelier marfil: originales, 55 wrappers nuevos, reutilizados por el renderer. Prueba aislada de SVG, no certificación de diseño premium.
