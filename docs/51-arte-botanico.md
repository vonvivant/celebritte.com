# 51 — Arte botánico editable

Estudio de Herbario integrado al Studio, no renderer productivo. Dos SVG proporcionales laterales en tarjeta y portada. Estado local: leafLayer/flowerLayer/sparkLayer, leafColor/flowerColor/sparkColor; selector universal de rueda cromática, RGB/HEX y 30 recientes. El interruptor de ornamento y nivel minimalista prevalecen. Intermedio: seis ramas y dos flores; avanzado: catorce ramas, ocho flores y 32 destellos. Los colores de destellos también acentúan los centros florales. Todos son recursos fijos construidos por DOM; no se acepta SVG arbitrario. Movimiento finito, apagado global y reduced-motion. Conserva foto y campos de evento.

QA: sintaxis JS comprobada antes de commit; tests/studio_botanical.py preparado para móvil/escritorio, densidad, tarjeta, color, undo, visibilidad y movimiento, no ejecutado. No afirmar calidad visual ni aprobación. Pendientes: inspección visual, contrastes, geometría editable, integración de capítulos, fuentes reales, exportación, rendimiento y módulos de producción. NO-GO.

## Actualización 0.45.0
Se preserva el atlas botánico 0.44 y sus controles independientes; las nuevas láminas se aplican a otras cuatro composiciones, sin duplicar arte en Herbario. Ver 52.

## Actualización 0.46.0
Se conserva el atlas botánico y sus capas independientes. Se corrige una prueba antigua que buscaba .art-ornament en vez de .botanical-atlas. Ver 53.
