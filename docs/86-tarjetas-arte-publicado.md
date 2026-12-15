# 86 — Tarjetas artísticas de publicación y postal QR

Estado: laboratorio NO-GO, no se monta en public/index.php. Las cinco tarjetas SSR de [23](23-tarjetas-compartir-calendario.md) se mantienen. No se incorpora una plantilla base ni se aprueba calidad comercial por esta intervención.

## Rutas y autorización

GET /public-event-lab/{perfil}/{evento}/card/artwork y /card/artwork-print. Mismo PublicEventRouter, cuota anterior al lector por slug, sesión/cookies ignoradas, snapshot público vigente, ShareMetadata publicEvent true, indexable false, canonical exacta. 404 para publicación ausente/denegada, 503 para incoherencia de backend. No utilizar para PRIVATE, INVITE_ONLY ni borradores. PublicEventHtml enlaza ambas vistas. PublicationLabEntry reconoce los paths sin activar por defecto; la URL canónica de destino sigue sin estar activa.

PublishedArtworkCard utiliza la proyección ya validada por PdoPublishedRevision. Allowlist explícita de campos requeridos por el renderer; bloques vacíos, sin fotos de sección ni locks/grupos/IDs de ámbito. Se conserva foto principal sólo cuando cardPhoto on, revalidada con StudioPng. JSON_HEX_TAG/AMP/APOS/QUOT, límite 3 MiB de JSON, shell fijo de máximo 512 KiB y una sola marca de sustitución, respuesta máxima 4 MiB. No permite CSS/HTML/SVG arbitrarios ni carga remota. No-store/noindex/no-referrer, frame-ancestors none, connect-src none, script-src unsafe-inline sólo para el renderer de release e img-src data:. No leer el shell como archivo público directo. No elimina carreras posteriores a snapshot ni copia local realizada por destinatario.

## Renderizado

scripts/build-guest-view.js extrae datos/arte/validación del Studio y genera dos shells: guest-view.html y artwork-card.html. La generación actual de guest-view es idéntica byte a byte a la anterior. artwork-client.js usa la reconstrucción guestState y cardPreview, activa motion/scrollEffects off y sustituye botón transitorio por ancla canónica. No incluye edición, almacenamiento local, sesión, RSVP, inbox, fetch ni recursos externos. Tipografía de sistema o fallback para fuentes de biblioteca, no embebidas. Aviso y CTA ES/EN/PT, textos editados en el idioma elegido por anfitrión.

La vista artística digital es responsive, ancho máximo 640 px. No tiene tamaño raster certificado ni se presenta como preset 9:16 o 1:1. Las variantes siguen las tres densidades del Studio. No introduce arte nuevo, conserva geometría, copias y overrides de la composición existente.

## Postal QR

artwork-print solicita QR mediante LocalQrEncoder del mismo canonical, lo incluye como PNG data URI y valida dimensiones cuadradas 444–684 px en cliente. Layout nominal CSS de 100 × 150 mm, QR de 30 mm sobre fondo blanco con quiet zone incorporada, área separada de texto/arte. Tipografía y espacios adaptados a postal. Antes de ofrecer impresión, verifica imágenes cargadas, rectángulos de página/tarjeta/QR, solapamientos y desbordamiento de texto/figuras/enlace; recalcula en resize, carga, fuentes y beforeprint/afterprint. Si no cabe, deshabilita botón y stylesheet oculta postal al imprimir, conserva advertencia. No promete impedir todos los mecanismos de captura/impresión ni detectar todo clipping tipográfico; navegador, fuentes, escalado, drivers y CSS pueden alterar resultados. Mantiene leyenda de laboratorio en postal. Se ofrece impresión del navegador, no archivo PDF preproducido ni aprobación de imprenta. Falta medir PDF/papel, contrastes, bleed, tamaños de QR y escaneo real.

## Evidencia

926 comprobaciones JS sobre el renderer generado exacto y suite versionada con DOM simulado en V8 (incluyen 150 variantes, fotos, traducciones, URL y geometría simulada; base64 mediante dobles). 26 comprobaciones PHP 8.4.24 E_ALL del renderer y proyección con fuentes cotejadas por SHA de blob (PublishedArtworkCard antes del ajuste exclusivo de comentario, StudioPng, PublicEventUrl, ProfileSlug); documento contenedor, metadatos y QR simulados. Nueve aserciones de Chromium real sobre maqueta reducida de CSS y función de geometría, no sobre las 150 composiciones completas. Total 961 checks focalizados. Compilación JS y verificación de generación sin drift; suites PHP de ruta/mount y navegador completo incorporadas al runner, no ejecutadas íntegramente. Git directo y descarga raw bloqueados; PHP 8.5/PDO MySQL/MariaDB ausentes; no CI ni aceptación de hosting. No se verificó impresión física ni escaneo de esta postal.

Pruebas versionadas: artwork_card.js (generación, variantes y geometría), artwork_card_routes.php (autorización, CSP, escape, minimización y QR exacto), artwork_card_browser.py (Chromium, 150 variantes desktop, 50 móvil, dimensiones y desbordamiento de postal) y fixture QR local. Integradas al runner. Debe ejecutarse con checkout completo, PHP 8.5 y dependencias del runner, sin datos reales.

Pendientes: validación integral del renderer en navegador, revisión artística individual de las 50 bases, aprobación comercial, fuentes licenciadas y embebidas cuando proceda, exportación PDF/raster, formatos artísticos adicionales, impresión/escaneo real, flujo de tarjeta privada y envío autorizado. No se cierra DT ni se despliega.

## Continuación 2026-12-14

Las dos rutas originales se conservan; se añaden artwork-portrait y artwork-square. La vista de invitados se regenera ahora intencionalmente para enlazar la nueva tarjeta privada cuando el servidor concede acceso. La descripción previa de dos rutas y generación de invitados idéntica corresponde al incremento anterior. El CLI de operador acepta exclusivamente el contrato público; no convierte la vista privada. Formatos artísticos 9:16 y 1:1 con control de desbordamiento; exportación de operador PDF/PNG/JPG desde HTML público obtenido con autorización; tarjeta privada web con sesión y concesión vigentes. No hay descarga raster/PDF integrada para el usuario, exportación privada ni entrega. NO-GO. [87](87-exportacion-arte-y-tarjeta-privada.md).

## Continuación vigente

Los apartados anteriores describen el incremento original. [87](87-exportacion-arte-y-tarjeta-privada.md) amplía a cinco hojas públicas, incluyendo QR nominal 20 mm en compactas, descargas PDF/PNG/JPG opcionales y representación privada digital separada. La vista de invitados se regeneró para los enlaces privados. Las hojas físicas no se consideran aprobadas por impresión o escaneo.

## Paridad de texto y tipografía

CI 49459471308 detectó un fallo al comparar innerText (que aplica text-transform) contra texto de proyecto. Pruebas de las 150 variantes y tarjeta/micrositio comparan textContent del encabezado, mantienen comprobaciones de visibilidad, desbordamiento, foco y aislamiento; en arte se verifica además uppercase en noir/vinyl/crown. No se modifica la tipografía ni el renderer generado. Pendiente reejecución Chromium; no es aprobación artística.

## Evidencia y corrección — 2026-12-15

Corrección de geometría wheatfrieze: desplazamiento de espigas externas hacia el interior del lienzo, sin cambiar el inventario de 28 objetos. Las vistas invitado y arte se regeneran exactamente con el generador oficial a partir de pilot.html. El test de límites acumula todos los fallos; no se amplía la tolerancia. Revalidación Chromium confirmada en 49546556781.

## Resultado de regresión Studio — 2026-12-15

Run 49546556781 confirma wheatfrieze: 28 wrappers SVG, 320/1100 px. La suite de geometría continúa por todas las composiciones y termina PASS. No constituye aprobación estética.
