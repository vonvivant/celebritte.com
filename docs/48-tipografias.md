# 48 — Catálogo tipográfico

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
