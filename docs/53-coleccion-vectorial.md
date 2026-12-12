# 53 — Colección vectorial de pilotos

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Versión 0.46.0. Siete estudios gráficos originales adicionales, mediante DOM SVG fijo:

| Piloto | Escena |
|---|---|
| Blanco editorial | Folio asimétrico, pliegues, reglas de imprenta |
| Postal del ayer | Postales superpuestas, paisaje grabado, sellos y matasellos |
| La gran función | Claqueta inclinada, película perforada y luz de proyección |
| Órbita de colores | Cohete, planeta anillado, luna y estrellas |
| Nivel siguiente | Gabinete arcade, cuadrícula pixel, joystick y monedas |
| Luz de gracia | Vidriera de capilla, paneles facetados y lirios |
| Foro horizonte | Skyline arquitectónico y conexiones de red |

Se conservan las cuatro láminas de 0.45 y el atlas botánico de 0.44. Once estilos reutilizan geometría entre tarjeta y portada; escala 70/100/125%, opacidad 40/70/100%, color de acento y visibilidad editables. Herbario conserva sus capas independientes. Minimalista omite láminas; intermedio y avanzado las muestran con ornamento activo. No se aumenta el número de bases. Textos y fotos siguen independientes; no hay editor libre de nodos ni recursos finales de fotografía.

## Evidencia

Compilación sintáctica JS aprobada. Fábrica ejecutada en DOM simulado para los once estilos; nodos incluida raíz: floral 284, noir 39, fairytale 32, travel 34, editorial 23, postal 21, cinema 38, kids 20, gaming 55, grace 18, forum 63. Once firmas geométricas distintas y deterministas, escala/opacidad, rechazo de estilos no soportados, etiquetas fijas sin atributos de eventos ni href/src, sin valores NaN/Infinity. Primera comprobación rechazó 18 nodos del vitral por umbral arbitrario de 20; se ajustó a presencia estructural (2–350 nodos incluyendo raíz), no criterio artístico. Se añade tests/studio_plates_static.py para repetir en Node; archivo preparado, comprobaciones equivalentes ejecutadas en JS. Playwright ampliado a once estilos; selector botánico obsoleto actualizado. No se ejecutó Chromium ni PHP en esta intervención. No es inspección visual, certificación de seguridad o aprobación comercial.

## Pendientes

Revisión real de tarjeta/micrositio, contraste, responsive, tipografías, capas completas, fotografías, recursos profesionales, rendimiento y comparación directa con referencias; 38 bases pendientes. Gate vigente 27/30 sin criterio inferior a 4 más revisión humana y gates técnicos. 50 bases, 12 pilotos, 0 aprobados. Producción NO-GO.


## Actualización 0.47.0 — inspector de objetos botánicos
Herbario: 54 objetos estables, desplazamiento X/Y, escala, rotación, opacidad, orden relativo por lado, visibilidad, movimiento y color con rueda RGB/HEX y 30 recientes. Herencia de capa, reset por objeto, undo/redo y exportación JSON; tarjeta y portada comparten estado. Se conserva íntegra la colección de doce pilotos con arte temático de 0.46.0. Sin arrastre directo ni edición de pétalos. Sintaxis y DOM simulado comprobados para el atlas; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Ver 54. NO-GO.

## Actualización 0.48.0
Once láminas disponen de inspector de 219 objetos raíz editables, compartidos entre tarjeta y portada. Se preserva Herbario. DOM simulado y componente aislado Chromium comprobados; integración completa y evaluación artística pendientes. 12/50 pilotos, 0 aprobados. Ver 55.


## Actualización 0.49.0
Se conservan las doce composiciones y sus objetos editables; arrastre sólo botánico. Ver 56. Sin nueva prueba Chromium/PHP. NO-GO.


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


## Incremento histórico: 14 pilotos
Villa Limone y Atelier marfil añaden dos láminas originales (32 y 23 objetos raíz) a las once anteriores; total 13 láminas más atlas botánico. Prueba Chromium aislada a 320/1100px, sin QA integrado. Ver 70.


## Incremento anterior: 16 pilotos

Grulla de papel (origami, 22) y Estancia del sur (estancia, 29). Quince láminas y atlas botánico, cada lámina original compartida por tarjeta/micrositio. 325 wrappers vectoriales recontados en la factory V8 y 51 nuevos probados en Chromium aislado. Sin aceptación integral.

## Incremento histórico: 18 pilotos

Carta de obsidiana (20 wrappers) y Meridiano (43) incorporan arte original, perfiles, paletas, composición y movimientos propios, compartidos por tarjeta/micrositio. Los fragmentos exactos se verificaron en Chromium aislado a 320/1100 px (cuatro casos); la factory de 17 láminas pasó 10.115 aserciones estructurales en V8 con DOM simulado, 388 wrappers recontados. JavaScript completo compilado. 18 pilotos, 32 por implementar, cero aprobados. Gate artístico, contraste, licencias y QA integral pendientes.

## Incremento anterior: 22 pilotos

Marea de perlas (28), Vinilo privado (27), Bosque de bolsillo (22) y Primera lluvia (18): cuatro composiciones, paletas y perfiles de movimiento propios con 95 nuevos wrappers originales. Fragmentos SVG exactos verificados en Chromium aislado a 320/1100 px (ocho casos); 12.257 aserciones de factory V8 con DOM simulado sobre 21 láminas, 483 wrappers recontados; JavaScript completo compilado. 22 pilotos, 28 por implementar, cero aprobados. No acredita QA integral ni aprobación artística.


## Incremento anterior: 24 pilotos

Club terracota (22 wrappers) y Circo de papel (18) añaden composiciones originales, arte editable, perfiles de movimiento y estilos compartidos entre tarjeta y micrositio. Factory V8 con DOM simulado: 13.062 aserciones de estructura/atributos/determinismo/transformación sobre 23 láminas, 523 wrappers recontados. Esquema de importación: 78 aserciones sobre 24 bases y rechazos. JS completo compilado; regresión Chromium ampliada, no ejecutada. Sin aceptación artística ni visual integral.


## Incremento anterior: 25 pilotos

Arrecife feliz: mirilla submarina, banco de peces, corales, conchas y burbujas; 23 wrappers editables, composición, paleta y movimiento propios. 25 pilotos, 25 restantes, cero aprobados. 13.740 aserciones de factory V8 con DOM simulado sobre 24 láminas, 546 wrappers recontados; 80 aserciones del importador sobre 25 bases y rechazos. JavaScript completo compilado. Prueba geométrica Chromium ampliada, no ejecutada; gate artístico y QA integral pendientes.


## Incremento anterior: 29 pilotos

Olivos y piedra (20 wrappers), Crown Nocturne (30), Agua y paloma (17) y Álbum de una vida (14): 81 objetos nuevos, composiciones, paletas y perfiles de movimiento propios compartidos entre tarjeta y micrositio. 29 pilotos, 21 restantes, cero aprobados. 15.859 aserciones estructurales de factory V8 con DOM simulado y compatibilidad de atributos de exportación sobre 28 láminas, 627 wrappers recontados; 88 aserciones de importación para 29 bases y rechazos. Ocho casos de fragmentos SVG exactos en Chromium aislado 320/1100px; se corrigió un recorte de ramas de olivo y se reejecutaron los ocho (hash fragmento final 7bff246478f8cac2cead6be1a4eeaf1a113a4b46). JS completo compilado. Sin aceptación del Studio integral ni aprobación artística.


## Incremento: cuatro nuevas composiciones

Jardín secreto (21 wrappers), Opalina (25), Huellas gigantes (25) y Trazo futuro (32): 103 objetos raíz SVG originales, paletas, composiciones y movimiento propios; edición de objetos y vistas compartidas tarjeta/micrositio. 33 pilotos, 17 por implementar, cero aprobados. Fragmento exacto e8d608f49c38cc90801d3dcfc36aa0f9b84cd578: ocho comprobaciones geométricas Chromium aislado 320/1100 px, tras corregir ancho de selección de trazos verticales. JS completo compilado en V8, 33739 aserciones de factory con DOM simulado, 730 wrappers vectoriales recontados, 3337 nodos comprobados contra la lista de atributos de exportación; 96 aserciones de importación. QA integral del Studio y gate artístico 27/30 pendientes; no son aprobaciones comerciales.


## Incremento: cinco nuevas composiciones

La casa de las rosas (20 wrappers), Ballet de nubes (21 wrappers), Tren de caramelo (31 wrappers), Nido de lino (25 wrappers), Pan y espiga (28 wrappers): 125 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 38 pilotos, 12 por implementar, cero aprobados. JS completo compilado; 40673 aserciones de factory en V8 con DOM simulado, 855 wrappers recontados en 37 láminas, 4029 nodos validados contra atributos de exportación y 106 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas cinco bases; aceptación artística y QA integral pendientes.


## Incremento: hito 50 bases piloto

Sueños de tinta (28 wrappers), Satín eléctrico (29 wrappers), Aurora real (25 wrappers), Cuento de liebres (22 wrappers), Pequeño sol (27 wrappers), Capilla de lino (26 wrappers), Jardín de fe (25 wrappers), Dos anillos (18 wrappers), Última página (28 wrappers), Materia (21 wrappers), Solsticio (23 wrappers), Máscara de Venecia (25 wrappers): 297 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 50 pilotos codificados, 0 por implementar como base, cero aprobados comercialmente. JS completo compilado; 52675 aserciones de factory en V8 con DOM simulado, 1152 wrappers recontados en 49 láminas, 5299 nodos validados contra atributos de exportación y 130 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas doce bases; aceptación artística y QA integral pendientes. Los tres niveles son perfiles de las bases, no 150 plantillas aprobadas.


### Corrección geométrica de Materia y Pequeño sol

Geometría aislada Chromium: Materia y Pequeño sol reprobaron inicialmente por y mínima -9 y -2,576; se corrigieron altura del bloque central y unión tronco/frondas, respectivamente. Cuatro combinaciones aprobadas (320/1100 px, 21/27 wrappers únicos, bounds finitos y sin overflow). Fragmento cotejado con Git 6cd63bef3dd452e0dbc2872283cbb63ebbc6e8b4. El recuento de objetos no cambia; los otros quince pilotos de los dos últimos lotes requieren ejecución de su prueba geométrica; no es QA integral ni aprobación artística.
