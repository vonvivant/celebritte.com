# 54 — Inspector de objetos botánicos

54 objetos de Herbario identificados por lado/tipo/índice: 14 ramas, ocho flores, 32 destellos. Minimalista no renderiza atlas; intermedia seis ramas/dos flores, avanzada todos los objetos si se habilitan capas. Inspector selecciona objeto sin mutar diseño, admite offsets locales X [-120,120], Y [-240,240], escala 25–200%, rotación ±180°, opacidad 0–100%, orden relativo ±30 dentro del mismo SVG, visibilidad, animación (auto/off/grow/glimmer) y color validado mediante selector universal. El lado derecho se refleja, por lo que X se interpreta localmente. Los overrides son comunes a tarjeta y micrositio y están en estado local exportable; undo/redo conserva cambios, reset elimina override individual. Color nulo hereda capa, historial no se exporta. No admite SVG arbitrario. No hay arrastre directo, cambio de lado ni edición de pétalos. Movimiento sólo avanzado, global off y reduced-motion prevalecen. Se conservan las once láminas y el atlas de 0.46.

QA: compilación sintáctica JS y DOM simulado del atlas comprobados con 54 IDs, 27 objetos por lado, límites, opacidad, color y apagado individual. tests/studio_botanical_objects.py preparado; no se ejecutó Chromium/Playwright/PHP ni inspección visual humana. Mantener DT-010/014 y NO-GO.

## Actualización 0.48.0
Se conserva el inspector de 54 objetos botánicos; el inspector vectorial adicional no modifica Herbario. Ver 55.
