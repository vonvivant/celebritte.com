# 58 — Edición directa de láminas

Los once estilos con lámina comparten el modo Mover ornamentos con Herbario. Selección de objetos visibles, arrastre X/Y ±100, escala 25–200%, rotación ±180° y Shift de 15°. La matriz inversa del SVG conserva coordenadas locales; pivote centro de fill-box. Contorno y tiradores en overlay hermano para no alterar el bbox. Borrador DOM, un commit por gesto, Escape/pointercancel/lostpointercapture restauran estado. El inspector numérico permanece como alternativa de teclado. Selección no exportable; los overrides sí, compartidos en tarjeta y portada. Minimalista y ornamento apagado deshabilitan modo. No hay selección múltiple ni agrupación. 219 objetos de láminas y 54 de Herbario; no todos visibles en cada densidad.

QA: sintaxis JS y seis casos de matemática ejecutados. `tests/studio_plate_canvas.py` preparado para los once estilos; no ejecutado. Pendientes hit testing, geometría real, recorte, táctil, foco, contraste, QA general de Studio/PHP y evaluación artística. NO-GO.


## Actualización 0.52.0 — guías magnéticas
Modo de edición de los doce pilotos con guías de alineación a bordes/centros de objetos visibles del mismo SVG y de su viewBox, tolerancia de seis píxeles CSS, proyección local y límites existentes. Guías independientes por eje, botón de activación y Alt para desplazamiento libre; Shift conserva giro de 15°. Sólo durante arrastre; candidatos congelados por gesto, un cambio de historial, limpieza al cancelar o confirmar. No cruza atlas botánicos ni alinea con texto/foto; no hay distribución o agrupación. Sintaxis y ocho casos matemáticos ejecutados; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 59. NO-GO.
