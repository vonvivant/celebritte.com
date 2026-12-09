# 49 — Paleta RGB y colores recientes

Regla de producto: todos los controles de color del editor deben reutilizar el mismo selector RGB/HEX/nativo y sugerir los últimos 30 colores elegidos. En el Studio actual cubre fondo, texto, acento y tarjetas, para los 12 pilotos y tres niveles. Los valores se normalizan a #RRGGBB, los duplicados pasan al primer lugar y el 31.º desplaza el más antiguo. Sólo elecciones explícitas; no registrar defaults, render, undo/redo ni cambios de plantilla. Borrar historial no cambia el diseño.

Persistencia: localStorage por origen/perfil de navegador, clave versionada `celebritte.studio.colors.v1`; lista de valores exclusivamente, sin datos de evento. Ante acceso bloqueado, cuota o JSON inválido se usa memoria de sesión. No se garantiza persistencia en file://, navegación privada ni entre dispositivos. Futuro editor autenticado: aislar por cuenta y definir sincronización y borrado; el historial no se exporta con el evento. El picker no acepta CSS arbitrario.

QA: `python3 tests/studio_colors.py` requiere Playwright/Chromium. Preparada, no ejecutada; probar entradas inválidas, RGB, 30 MRU, persistencia, foco, aislamiento, teclado y contraste. La demo artística independiente no es el editor. NO-GO.

## Actualización 0.42.0
Sin cambios en este módulo; Studio incorpora encuadre de fotografía por separado. Ver 50.
