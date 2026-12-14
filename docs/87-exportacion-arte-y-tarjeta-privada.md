# 87 — Exportación artística de operador y tarjeta privada de invitado

Estado: 2026-12-14, v0.62.0, laboratorio NO-GO. Complementa [86](86-tarjetas-arte-publicado.md) y [23](23-tarjetas-compartir-calendario.md). No sustituye los cinco formatos SSR ni el HTML autónomo de Studio.

## Formatos y rutas públicas

GET /public-event-lab/{perfil}/{evento}/card/artwork-portrait y /card/artwork-square: proporciones 9:16 y 1:1, respectivamente. Reutilizan PublishedArtworkCard y el arte generado desde Studio, la proyección PUBLIC minimizada, canonical exacta y noindex. Mantienen cuota, no-store, CSP y validación por snapshot. El botón de guardar PDF abre la impresión del navegador, no genera una descarga del servidor. Se comprueba el ajuste y se oculta el arte que desborda para no imprimirlo recortado. Etiquetas ES/EN/PT. Las rutas artwork y artwork-print siguen vigentes.

| Preset CLI | Hoja nominal | Raster |
|---|---|---|
| portrait | 540 × 960 CSS px | 1080 × 1920 px |
| square | 540 × 540 CSS px | 1080 × 1080 px |
| postcard | 100 × 150 mm | alrededor de 300 dpi |

## CLI de laboratorio

Con un checkout exacto, Python 3, Chromium, Playwright, Pillow y pypdf, obtener como operador una respuesta HTML pública recién autorizada de artwork, artwork-portrait, artwork-square o artwork-print. Guardarla en un directorio privado. No usar HTML de Studio, HTML de invitados, respuestas privadas ni archivos de origen desconocido.

```sh
python3 scripts/artwork-export.py respuesta.html tarjeta.pdf --preset portrait
python3 scripts/artwork-export.py respuesta.html tarjeta.png --preset portrait
python3 scripts/artwork-export.py respuesta.html tarjeta.jpg --preset portrait
```

Usar preset square para 1:1 y postcard con respuesta de artwork-print. Una hoja digital guardada debe coincidir con el preset solicitado. El archivo de destino debe ser nuevo. Consultar --help para ruta de Chromium. El sandbox del navegador es el valor por defecto; CELEBRITTE_ISOLATED_QA_NO_SANDBOX=1 en los fixtures corresponde sólo a un contenedor de QA aislado, no a producción.

Se verifica el shell exacto del checkout y se extrae JSON delimitado con rechazo de claves duplicadas; se reconstruye con código confiable, no se ejecuta HTML arbitrario del archivo. No hay autenticación criptográfica del contenido guardado ni verificación online de publicación: nunca usar como autoridad de acceso. Chromium offline, sin recursos remotos ni descargas externas. Presupuestos de entrada/salida, fit, imágenes, dimensiones y archivo validado antes de crear el destino sin sobrescribir y con modo 0600. PDF de una página con enlace URI canónico verificado, raster JPG/PNG con formato y dimensiones comprobados. Los raster no tienen enlaces clicables. La postal reutiliza el QR local de la respuesta. No hay certificado de imprenta, prueba de escaneo físico, garantía de tipografía embebida ni publicación activa de la URL canónica.

## Invitado privado

GET /guest-event-lab/{workspace32}/{event32}/card/artwork requiere cookie de sesión y grant vigente de invitado en PRIVATE o INVITE_ONLY. PdoPublishedEventReader usa el snapshot y stillReadable; ruta específica mediante GuestArtworkBackend, sin fallback a lectura pública. Los IDs del ámbito aparecen en la ruta de retorno a /guest-view-lab, no contienen bearer ni conceden acceso por sí solos. Respuestas no-store/noindex/no-referrer y CSP sin red, sin QR, sin fotos/secciones del micrositio y sin locks/grupos. La vista de invitados expone el enlace sólo tras una lectura autorizada con privateArtwork=true y lo retira al limpiar la vista. Título genérico de historial; pagehide limpia contenido y BFCache obliga a recargar. No elimina carreras posteriores al snapshot, ni copias, capturas o páginas ya abiertas. La ruta usa por ahora ES; traducciones del renderer disponibles, selección de idioma pendiente. No incluye descarga privada ni envío de invitación.

## Pruebas y límites

Evidencia final: 942 checks de artwork y 1069 de invitados en V8 con DOM simulado y base64 mediante dobles (incluyen regresiones); dos generaciones HTML cotejadas. Fixture reducido Chromium: nueve archivos reales (tres PDF de una página con dimensiones y enlace URI verificados, tres PNG y tres JPG), formatos y casos negativos. Otros 27 checks de Chromium reducido sobre geometría y PDF, no catálogo completo. Suites PHP y navegador del checkout completo preparadas, no ejecutadas. No PHP 8.5, MariaDB ni hosting.

Versionadas: tests/artwork_export_fixture.py, tests/artwork_export_browser.py, tests/guest_artwork_routes.php y regresiones ampliadas de renderer, entrada y snapshot. No se aplican migraciones ni se modifica public/index.php. No declarar completadas DT-005/006/010/014/017/040/041. Catálogo: 50 bases codificadas, 150 variantes, cero aprobadas comercialmente. Faltan además exportación directa al usuario, formatos artísticos físicos 90×50 y 50×90, entrega privada autorizada, fuentes finales, montaje real y QA integral. Los restantes DT y gates siguen en [70](70-estado-vigente.md).
