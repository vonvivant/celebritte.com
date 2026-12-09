# 47 — Demostración Herbario de amor

Estudio visual independiente, no plantilla comercial. Abrir `studio/demos/herbario-de-amor.html` en navegador local. Seleccionar minimalista, intermedia o avanzada; abrir la tarjeta, recorrer tres capítulos y probar RSVP ficticio. SVG fijo generado por DOM, sin dependencias externas; interruptor de animaciones y CSS prefers-reduced-motion. Textos ficticios fijos, sin editor propio ni enlace público real. Geometría adaptable por escalado; evaluar distorsión en móvil.

QA local ejecutado mediante Playwright/Chromium con `page.set_content`: 12 combinaciones (390/1100 px, tres niveles, dos preferencias de movimiento); apertura, foco, aria-expanded, simulación RSVP, reset, control global, overflow global, errores JS y ausencia de peticiones HTTP(S). Ver `tests/studio_herbario.py`. No se ejecutó QA del editor integrado ni PHP ni navegación file:// (entorno bloqueó esa navegación). No acredita accesibilidad integral, calidad comercial ni rendimiento de todos los dispositivos.

Pendientes: migración al renderer editable, capas y paleta editables, medios originales/licenciados, tipografía, mayor riqueza avanzada, exportación y módulos reales, ES/EN/PT, revisión humana 27/30 y gates técnicos. NO-GO.
