# 23 — Tarjetas, vistas previas al compartir y calendarios

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.11.0: núcleo HTML/ICS y puerto QR; sin endpoints, editor visual, exportación PDF final ni envío SMTP. No desplegar.

## Requisitos de producto
- En cada perfil y evento, título, descripción, imagen social y vista previa editables; compartir no equivale a indexar.
- Cada evento tendrá herramienta Crear tarjeta. Digital: tarjeta web clicable, PDF interactivo futuro, exportación raster acompañada de enlace (una imagen JPG/PNG no contiene hipervínculo clicable). Física: QR que lleva al evento, sin necesidad de imprimir URL. Diseño reutilizable del evento y controles de texto, fecha, tipografía, color, fondo, fotos y distribución.
- Presets iniciales propuestos: 9:16 y 1:1 (1080×1920 / 1080×1080 px para raster futuro), 90×50, 50×90 y 100×150 mm para impresión. Dimensiones físicas nominales del HTML actual (min-height), no garantía de corte o impresión final.
- Email de invitación con botón Agregar al calendario: Google Calendar, Outlook.com, Microsoft 365, Apple Calendar y demás clientes compatibles con ICS. No requerir OAuth ni acceso a calendario del invitado para estas acciones.
- Incluido como prestación base de eventos habilitados, no cobrar por compartir ni por tarjeta. No contar tarjetas como parte de las 50 plantillas de invitación web.

## Contratos implementados
ShareMetadata::profile sólo personaliza si cuenta activa/verificada y perfil público opt-in; indexación por opt-in y política aparte. ShareMetadata::event exige Policy::isLive y PUBLIC; Policy::mayIndex decide robots independientemente. Generic fallback sin nombres, rutas privadas, tokens ni imagen personalizada (imagen de marca aún pendiente). Origen fijo HTTPS celebritte.com; validar slugs, texto UTF-8 y longitud; escapar HTML; IDs de imagen de 32 hex, nunca URL externa suministrada. El ID debe ser previamente aprobado y vinculado al perfil o revisión del evento por persistencia confiable; el renderer no comprueba esa relación ni genera la imagen.
Head incluye title, description, canonical, robots, OG title/description/url/type/site_name/locale, image/alt/width/height si disponible y Twitter Card. Dimensiones declaradas 1200×630 deben verificarse en el gateway futuro. No tratar noindex como autorización. No confiar en Host, flags, rutas o snapshots HTTP.

InvitationCard::digital devuelve ancla HTML real que envuelve tarjeta, con ratio 9:16 o 1:1, CTA localizada, enlace no visible como texto pero inspeccionable por seguridad. InvitationCard::print usa formato landscape/portrait/postcard y puerto QrPngEncoder; QR PNG embebido, cuadrado, 256–2048 px y tamaño máximo 1 MiB, no HTML/SVG arbitrario. Verificar payload y legibilidad mediante decodificación real, no sólo dimensiones. LocalQrEncoder genera QR local con PHP/zlib (ver implementación vigente más abajo). No solicita QR a terceros. La propuesta inicial Endroid 6.x/GD quedó sustituida; las evidencias históricas se conservan. QR de enlace no es credencial Pass/check-in. El HTML inicial tiene estilo fijo; falta editor y exportador final.

CalendarInvitation: evento público activo únicamente, ID interno estable, inicio/fin y actualización DateTimeImmutable, sequence no negativo; recibe fechas de revisión publicada confiable, no de solicitud arbitraria. Genera ICS con UID, DTSTAMP, DTSTART/DTEND UTC, SEQUENCE, SUMMARY/DESCRIPTION/URL, escape de texto y folding de 75 octetos sin cortar UTF-8. Enlaces Google, Outlook.com/Microsoft 365 prellenados con título, descripción y fechas; no llamada externa desde servidor. Botones HTML en ES/EN/PT. ICS debe exponerse mediante endpoint futuro autorizado text/calendar, nombre seguro y headers adecuados; los clientes importan al elegir. No afirmar sincronización ni actualización automática de calendarios ya importados. Falta location, cancelación, revisión de compatibilidad real, entrega SMTP y persistencia de fecha/zona/sequence.

## Privacidad y autorización futura
En esta versión tarjetas y calendario rechazan privados, por invitación, borradores, suspendidos o derechos inactivos; perfiles no se usan como evento. Para privados implementar entrega por anfitrión autorizado y credencial opaca scoped, revocable, no previsualizada por bots, sin bearer en OG ni proveedores externos; ICS privado mediante ruta/entrega autorizada y consentimiento para datos enviados a terceros. No dar acceso por conocer slug o ID. Revalidar visibilidad, revisión, pertenencia y entitlement en render/exportación/media/ICS y al acceder al destino de QR. No reutilizar snapshot tras cambio. Quitar imagen pública al cambiar privacidad y purgar cache; no prometer borrar previews externos, PDFs, tarjetas impresas o calendarios importados. No incluir invitados, direcciones privadas ni credenciales en metadata o archivos públicos.

## Evidencia y gates
PHP 8.4.24 local: lint y 1.538 aserciones tests/sharing.php. Matriz 240 combinaciones de publicación y 16 de perfil, escape, slugs/asset IDs, no fuga, tarjetas, formatos, validación de PNG, ICS/UTC, folding, enlaces. QR fixture sintético generado con Python qrcode y decodificado por OpenCV con coincidencia exacta de https://celebritte.com/valentina/nuestra-boda; no acredita QR PHP ni dispositivo/impresión real. Blobs probados cotejados en árbol candidato. 2.564 aserciones anteriores históricas (4.102 acumuladas). Sin Composer/GD local, motor DB, navegador, SMTP ni proveedores reales probados. Antes del lanzamiento: editor, persistencia/revisiones, gateway de imágenes, integración SSR/HTTP y cache/privacidad, dependencia QR bloqueada y auditada, pruebas de escaneo/impresión/PDF interactivo, WhatsApp/redes, calendarios reales, outbox, entrega privada, accesibilidad y QA trilingüe. DT-040/041/042 abiertas; mantener gates anteriores y 50 plantillas.

## Actualización 0.12.0
Sin cambios al módulo Sharing. Los presupuestos de identidad no cubren exportación de tarjetas, QR, media, ICS, envío de invitaciones o vistas previas; diseñar cuotas específicas y autorización para cada ruta/job. Conserva prestaciones base sin extras y gates de privacidad. No se reejecutó suite sharing.

## Actualización 0.13.0
Sin cambios al núcleo Sharing. La futura edición/exportación que implique mutación o datos privados requerirá sesión autorizada y scopes CSRF explícitos, distintos de identidad. No incluir cookie/CSRF en QR, enlaces, OG, ICS o PDF. Las tarjetas públicas y los calendarios permanecen previstos sin extras.

## Actualización 0.14.0
Sin cambios a tarjetas, QR, calendarios o meta tags. Gateway no autoriza exportaciones ni eventos privados; cada ruta requiere identidad/permisos vigentes y controles propios. Prestaciones base y gates comerciales conservados.

## Actualización 0.15.0
Sin cambios a Sharing. Las rutas de tarjetas, media e ICS requieren controladores propios y autorización vigente; no utilizar el parser de login/logout para publicación o exportación. Requisitos de producto conservados.

## Actualización 0.16.0
Sin cambios al módulo Sharing. El descriptor de respuesta de identidad no debe aplicarse indiscriminadamente a media, OG, calendarios o tarjetas, que requieren semántica, cache y autorización propias. Se mantienen los requisitos comerciales y de privacidad.

## Actualización 0.17.0
Sin cambios a Sharing, QR, meta tags ni calendario. Los formularios de identidad no se incluyen en tarjetas, sitemap o previews; las rutas de exportación y eventos privados requieren autorización propia. Prestaciones base y gates de lanzamiento intactos.

## Actualización 0.18.0
Sin cambios al módulo Sharing. Las rutas de QR, tarjetas, OG y calendarios no pertenecen al router de identidad; necesitan autorización, cache y emisión específicas. No se reejecutó sharing.

## Actualización 0.19.0
El valor/costo de tarjeta de casamiento en goals es referencia manual de planificación, independiente de la tarjeta digital/física exportable y de su costo de impresión. No añade checkout, obligación de pago ni enlace de cobro. Cronograma podrá complementar calendario con actividades autorizadas; no publicar datos privados. Ver 31.

## Actualización 0.20.0
Sin cambios a Sharing ni goals. Bootstrap no concede acceso a tarjetas, QR, calendario o media privada; rutas y permisos propios siguen pendientes.

## Actualización 0.21.0
Sin cambios al módulo Sharing. Identidad ensamblada no concede acceso a tarjetas privadas, exportaciones, calendarios o media. Gate de permisos y prestaciones de lanzamiento intacto.

## Actualización 0.22.0
Sin cambios a Sharing, QR, ICS o meta tags. El smoke no incluye rutas de evento ni media y no concede acceso a ellos.

## Actualización 0.23.0
Sin cambios a tarjetas, QR, metadata o calendario. Secretos y cuotas privadas no deben aparecer en exportaciones o enlaces.

## Actualización 0.24.0
Sin cambios a Sharing, QR o calendarios; no hay rutas públicas de tarjetas o media. Verificar futura distribución de assets antes de habilitar.

## Actualización 0.25.0
Sin cambios a Sharing, QR, calendario o tarjetas. La entrada pública continúa bloqueada.

## Actualización 0.26.0
Sin cambios a tarjetas, QR, calendario o metadata. Auditoría de 001 no acredita autorización de media ni publicación de eventos privados.

## Actualización 0.27.0
Sin cambios al módulo Sharing ni tarjetas/calendario. La auditoría de 001 no verifica permisos de media, grants o exportaciones.

## Actualización 0.28.0
Sin cambios al módulo Sharing. Auditoría de 001 no acredita acceso a tarjetas, media, exportaciones o calendario.

## Actualización 0.29.0
Sin cambios a Sharing, QR, calendario o metadata. El auditor no acredita permisos de eventos, media o grants de invitados.

## Actualización 0.30.0
Sin cambios a Sharing. El laboratorio no publica tarjetas, calendarios, enlaces o media.

## Actualización 0.31.0
12 pilotos son páginas de invitación web, no tarjetas exportadas. JSON de estado no es tarjeta ni PDF/ICS/QR. Mantener prestaciones de tarjetas físicas/digitales editables y calendarios como requisito separado.

## Actualización 0.32.0
La dirección artística de invitaciones web no acredita tarjetas físicas/digitales, QR o calendario; mantenerlos como entregables editables separados.

## Actualización 0.33.0
Meta vigente de catálogo: 50 bases premium (12 pilotos, 0 aprobados); cifras anteriores son históricas. Sin cambios funcionales ni nuevas pruebas en este módulo. Se mantienen sus gates y restricciones. Ver 45.

## Actualización 0.37.0
Vista previa local de tarjeta y apertura explícita, compartiendo los datos y tema del micrositio. No exporta imagen, genera QR, comparte enlaces ni envía mensajes; contrato productivo pendiente. Ver 46.


## Actualización 0.38.0
Se conserva la tarjeta y su apertura explícita; las transiciones de recorrido pertenecen al micrositio. Exportación, foto y QR siguen pendientes. Sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
Demo botánica con apertura y navegación local. No acredita exportación, tarjeta física, QR, compartir o calendario reales. QA de demo aislada, no del subsistema. Ver 47. NO-GO.


## Actualización 0.40.0
Tarjeta y micrositio comparten elección tipográfica; exportación determinista, licencias de fuentes y cobertura siguen pendientes. No se instalaron paquetes ni se ejecutaron pruebas Chromium/PHP. Ver 48. NO-GO.


## Actualización 0.41.0
Tarjeta y micrositio comparten colores del diseño; recientes son preferencias locales, excluidas del evento y exportación. Ver 49. Sin nueva prueba Chromium/PHP. NO-GO.

## Actualización 0.42.0
Tarjeta local con foto de portada compartida, marco y encuadre editables, visibilidad independiente. Sin exportación gráfica, QR ni envío. Ver 50.


## Actualización 0.43.0
La rueda cromática modifica los colores compartidos por tarjeta y micrositio; no cambia exportación o publicación. Ver 49. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.44.0
El atlas botánico comparte capas y colores entre tarjeta y micrositio; exportación definitiva e impresión siguen pendientes. Ver 51. Sin nueva prueba Chromium/PHP. NO-GO.

## Actualización 0.45.0
Cuatro tarjetas comparten láminas SVG con sus portadas; escala y opacidad editables. No hay exportación gráfica o envío; ver 52.

## Actualización 0.46.0
Los doce pilotos comparten arte propio entre tarjeta y portada; once láminas y un atlas botánico. No hay exportación gráfica ni envío; ver 53.


## Actualización 0.47.0
Los objetos de Herbario comparten overrides en tarjeta y micrositio; impresión y exportación definitiva pendientes. Ver 54. Sin nueva prueba Chromium/PHP. NO-GO.

## Actualización 0.48.0
Tarjetas y portadas comparten overrides de 219 objetos de once ilustraciones; no se añade exportación gráfica, QR ni envío. Ver 55.


## Actualización 0.49.0
El arrastre actualiza offsets compartidos por tarjeta y micrositio; selección y modo de edición no se exportan. Ver 56. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.50.0
Escala y rotación directa modifican el mismo objeto en tarjeta y micrositio; los tiradores no se exportan. Ver 57. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.51.0
Las transformaciones de láminas se comparten entre tarjeta y micrositio; selección y tiradores no se exportan. Ver 58. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.52.0
Las guías ajustan offsets compartidos por tarjeta y micrositio; no se exportan las guías ni su modo. Ver 59. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.53.0
Los desplazamientos por teclado comparten estado entre tarjeta y portada; controles y selección no se exportan. Ver 60. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.54.0
El desplazamiento conjunto modifica los overrides compartidos por tarjeta y portada; la selección múltiple no se exporta. Ver 61. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.55.0
Los grupos y bloqueos geométricos pertenecen al estado local compartido por tarjeta y micrositio; no se renderizan como elementos de la invitación. Ver 62. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.56.0
Arrastre múltiple actualiza offsets compartidos por tarjeta y portada; borrador y selección no se exportan. Ver 63. Sin nueva prueba Chromium/PHP. NO-GO.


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

## Cronograma privado del propietario (exportación puntual)

Exportación puntual del cronograma privado del organizador: GET /organizer/{workspace}/{event}/calendar.ics sobre snapshot propietario autorizado, cuota GET y controles de sesión/origen existentes. ICS UTC, UID determinista por ámbito/actividad, CLASS:PRIVATE, escape y folding UTF-8, 500 actividades y 512 KiB máximo, descarga attachment/no-store. Incluye sólo títulos e intervalos de las actividades autorizadas; no enlace público, token, invitado, mensaje ni metadatos de cobro. No sincronización, iTIP, SEQUENCE/cancelaciones ni borrado de copias importadas. 51 comprobaciones PHP 8.4.24 E_ALL del generador privado, lint y blobs cotejados (incluida dependencia EventSchedule); JS del panel compilado. Regresión de router ampliada, no ejecutada. Sin aceptación de runtime 8.5, MariaDB, SAPI ni clientes de calendario reales. Este endpoint de laboratorio no habilita el calendario público de invitados ni comparte datos con Google/Microsoft automáticamente. [79](79-cronograma-ics.md).

## Descarga HTML local del Studio

Exportación local de la vista actual (tarjeta o micrositio) como HTML autónomo, desde el Studio. Conserva textos, colores, ilustraciones SVG, transformaciones y fotos locales; elimina botones, guías, IDs y metadatos de edición, fuerza movimiento desactivado, verifica el esquema y decodifica imágenes, rechaza cambios de revisión/modo durante la validación. CSP sin scripts ni red, lista positiva de elementos/atributos, CSS fijo, hasta 16 MiB; impresión desde navegador (sin formato físico certificado). No publica, no concede acceso, no ejecuta RSVP, no incluye QR ni enlaces activos; fuentes de biblioteca no embebidas, posible fallback, tamaños tipográficos explícitos se conservan desde el preview. JSON compacto ahora valida esquema y límite de 13 MiB antes de descargar. No equivale a tarjeta digital con vínculo público, PDF interactivo, QR ni impresión a medidas de producción. [80](80-exportacion-html-local.md).

El cronograma de propietario incorpora conversor local explícito: zona IANA, fecha 2000–2100, segundos, selección primera/última ocurrencia ante hora repetida y rechazo de horas inexistentes. Enumeración de offsets de minuto en ±14h y verificación de campos mediante Intl/ICU, sin usar la zona implícita del servidor. Carga UTC existente con roundtrip, aplica ambos campos sólo si el intervalo es válido; no guarda hasta pulsar Guardar/Crear. Persiste UTC como antes: la zona elegida no queda guardada ni se reinterpreta automáticamente. No cambia esquema, router, autorización, ni el ICS. Depende de datos IANA del navegador; no certifica reglas futuras ni offsets históricos subminuto. Ver [81](81-horario-local-cronograma.md).


## Incremento: calendario público con ubicación opcional

Calendario público: ubicación opcional aprobada de la misma revisión (texto UTF-8, máximo 300 puntos de código/1.200 bytes, sin controles); LOCATION escapado en ICS y parámetro location en enlaces Google/Outlook. Omitida por defecto. Rechaza años UTC fuera de 0001–9999, inicio/fin fraccionarios; DTSTAMP conserva precisión a segundos por RFC 5545. No concede permisos ni permite direcciones privadas. 41 comprobaciones PHP 8.4.24 E_ALL con metadata simulada, lint y hashes Git exactos cotejados; suite sharing ampliada sin ejecutar. Compatibilidad de proveedores y endpoint autorizado, cancelación, entrega real y PHP 8.5 siguen pendientes (DT-042).

## Implementación vigente del QR local

`LocalQrEncoder` implementa directamente QR Model 2, byte mode, ECC M, versiones 3–8 según capacidad, Reed–Solomon/interleaving, patrones de función, BCH y selección de menor penalización entre ocho máscaras; salida PNG grayscale 8 bits sin chunks auxiliares, 12 píxeles por módulo y quiet zone de cuatro módulos (444–684 px). Sólo acepta URL HTTPS canónica del evento, sin credenciales, tokens, query, fragmentos o slugs reservados. No usa GD, Composer, Endroid, ejecutables ni red. `InvitationCard::print` conserva puerto y tamaños nominales. No utilizar QR como prueba de permiso. Pruebas: 115 checks independientes (12 URLs con decodificación ZBar a tamaño nativo y simulación de impresión), 1545 checks de suite sharing completa, PHP 8.4.24 y blobs cotejados. Falta auditoría y aceptación PHP 8.5, impresión/dispositivo real, exportación PDF/raster integrada y tarjetas privadas con entrega autorizada. No se habilitan rutas ni cambia calendario.

## Incremento vigente: formatos derivados y agenda invitada

Micrositio público de laboratorio enlaza dos formatos digitales (vertical y cuadrado), tres imprimibles (horizontal, vertical y postal) y descarga QR PNG. Cada ruta vuelve a leer publicación live, revisión y metadata autorizada; los formatos HTML reutilizan paleta y mark/kicker/date/place, título y descripción, no todo el arte vectorial. La URL en QR y tarjeta es la canónica prevista y no está montada en producción; la página avisa incluso al imprimir. QR máximo 134 bytes, regresión independiente ampliada a 124 checks. No se promete PDF/raster ni dimensión impresa certificada.

El cronograma ICS invitado se descarga desde su agenda con sesión y permisos actuales cuando corresponda; incluye actividades guests, tiempos UTC, UID estable derivado sin ID interno en claro y CLASS:PRIVATE informativo. No es suscripción ni exportación de fecha principal. Ver [79](79-cronograma-ics.md) para separación del cronograma del propietario. Pendientes entrega privada de tarjetas, importación en calendarios reales, fecha estructurada, correo, aceptación visual y montaje HTTP/SQL. Ver [10](10-qa-operaciones.md) para evidencia focalizada.

## Fecha principal privada del organizador

Se incorpora descarga privada puntual GET /organizer/{workspace}/{event}/event-calendar.ics con fecha estructurada (UTC e IANA), título autorizado, UID separado de agenda y SEQUENCE de revisión temporal. No se altera fecha decorativa de la invitación, no se publica la fecha privada ni se emite iTIP/cancelación. No es feed ni integración de proveedor. Ver [79](79-cronograma-ics.md) y [83](83-remember-persistencia.md).

## Tarjetas artísticas publicadas y postal QR de laboratorio

Dos representaciones artísticas públicas de laboratorio, /card/artwork y /card/artwork-print, reutilizan el motor de las 50 bases de Studio (tres densidades), tipografía local/fallback, capas, copias, transformaciones, ornamentos y foto de tarjeta. Mantienen autorización fresca de publicación pública y no indexable; no exponen borradores, IDs de ámbito, secciones de micrositio ni fotos de sección. La postal propone 100 × 150 mm con QR local de URL canónica, margen blanco y control de desbordamiento. No es PDF certificado ni diseño comercial aprobado. La vista de invitados generada permanece idéntica. Se reserva el slug mail-preferences-lab. Se mantienen las cinco salidas SSR previas. No confundir vista web con raster, PDF listo para imprenta o enlace privado. [86](86-tarjetas-arte-publicado.md).

## Incremento 2026-12-14

El exportador de laboratorio admite cinco hojas públicas y dos privadas digitales; las compactas 90×50/50×90 usan QR nominal 20 mm. El PDF comprueba enlace URI y una página; JPG/PNG no son clicables. Descarga HTTP opcional y doble autorización, con advertencia de copia privada no revocable. Pendientes entrega por correo, aceptación real, montaje, fuentes, papel y escaneo. [87](87-exportacion-arte-y-tarjeta-privada.md).

## Entrega y agenda de invitados

El anfitrión puede copiar enlace/código o enviar una vez por correo opcional de laboratorio. El correo no adjunta tarjetas ni incluye botones de calendario; sólo enlace fijo y código separado. Desde agenda compartida el invitado puede elegir Google Calendar, Outlook.com, Microsoft 365 con confirmación de transferencia de título/horario, o descargar ICS para Apple/otros. No se publica fecha principal privada ni se sincroniza calendario. [88](88-entrega-invitaciones.md).

## Fecha principal compartida

Además de la agenda y de la copia privada del organizador, el propietario puede seleccionar explícitamente su horario principal para invitados y retirarlo. ICS separado con UID estable, SEQUENCE y CLASS, sin dirección, notas ni enlace privado; Google/Outlook/Microsoft sólo tras confirmación y con título/horario. Apple Calendar mediante ICS. No es iTIP ni sincronización; falta aceptación en clientes y adjuntos por correo. [89](89-calendario-publicado.md).
