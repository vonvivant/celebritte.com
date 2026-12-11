# 30 — Router y emisión HTTP de identidad

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.18.0: composición de rutas GET/POST, descriptor unificado y emisor SAPI. Sin front controller público, bootstrap real ni despliegue.

## Router

IdentityRouter recibe SessionTransport e IdentityHttp; route() recibe variables de servidor confiables, stream bloqueante desde comienzo del cuerpo, locale seleccionado por servidor y reloj. Exige HTTPS exactamente on, HTTP_HOST exactamente celebritte.com, REQUEST_URI exactamente /auth/login o /auth/logout. Otros host/TLS: 403; ruta no admitida: 404. GET y POST únicos métodos permitidos; otros: 405 y Allow GET, POST. Stream inválido: 503. GET lee un byte para detectar cuerpo; cuerpo presente: 400, lectura fallida o indeterminada: 503; delega a IdentityForm sólo si vacío. POST delega a IdentityHttp y sus controles existentes. No sustituye validación de framing y headers de servidor, límites previos a PHP, TLS ni peer confiable. El caller cierra stream. No normalizar rutas arbitrarias ni aceptar forwarding sin contrato aprobado.

IdentityWire combina status, pares de headers y cuerpo de descriptores existentes. Conserva el HTML y cookies del GET y los headers del POST; traduce 401 interno de credenciales a 400 de formulario (no emite 401 sin desafío). Otros status preservados. En error de método del router usa Allow GET, POST. Debug redactado y serialización bloqueada; no volcar objetos o datos sensibles. No añade autorización o sesiones ni modifica TTL/CSRF.

## Emisión SAPI

IdentityEmitter::emit requiere headers_sent falso, headers_list vacío y ob_get_level cero. Rechaza contexto con respuesta previa o buffers en vez de mezclar cookies con otra respuesta. Antes de emitir comprueba lista permitida de nombres, ausencia de controles y Content-Length coherente con bytes del cuerpo, o ausencia de longitud y cuerpo en 204. Usa http_response_code(), header() con reemplazo excepto Set-Cookie (false), y echo del cuerpo sólo si no es 204. El caller debe terminar la solicitud después de emitir y no añadir salida. No prometer que el cliente recibió la respuesta ni reintentar una mutación comprometida por un fallo de red o SAPI. No agregar cabeceras de otro módulo ni registrar cookies, contraseñas, CSRF o cuerpos.

En laboratorio se configuró expose_php=0 y output_buffering=0. Verificar defaults de PHP-FPM, compresión, buffers, headers automáticos y comportamiento real de Hostinger antes de habilitar. El servidor puede añadir Content-Type automático a una respuesta sin cuerpo; el smoke sólo acredita los headers y condiciones comprobados. Falta política de respuesta final localizada, navegación externa, múltiples pestañas, cookie inválida y antienumeración.

## Evidencia reproducible

PHP 8.4.24. Lint de IdentityRouter.php y tests/identity_router.php. Ejecutar php tests/identity_router.php: 29 aserciones aprobadas con dobles aislados de SessionTransport, IdentityForm, IdentityHttp e IdentityResponse. Pruebas de rutas, método, cuerpo GET, stream, dispatch, preservación de cookies, mapeo de status, redacción, serialize y rechazo de buffer. Ejecutar por separado bash tests/identity_router_http.sh (requiere curl, Bash y puerto local libre; CELEBRITTE_TEST_PORT opcional): cuatro escenarios HTTP reales en loopback con PHP -S y respuestas sintéticas, GET 200 con cuerpo/longitud, POST 204 sin cuerpo ni longitud y dos Set-Cookie independientes, PUT 405 con Allow GET, POST y fallo simulado de credenciales mapeado a 400. Cache-Control no-store comprobado. El fixture usa contexto HTTPS sintético y cookies ficticias, nunca autentica ni conecta DB. No ejecutar en una dirección pública ni copiar tests a webroot. Los tres archivos nuevos cotejados por hash. 5.021 aserciones anteriores son evidencia histórica no reejecutada; 5.050 acumuladas. Los cuatro escenarios HTTP se contabilizan por separado. No corrida integral, navegador, TLS real, PHP-FPM, MariaDB ni Hostinger.

## Gates

- Bootstrap privado y front controller cerrado por defecto hasta pruebas de servicios reales, contexto HTTP confiable, configuración de servidor y DB; no usar dobles de laboratorio en runtime.
- Integrar servicios reales en smoke HTTP, revisar respuesta final de errores, no-store/cookies/CSRF con navegador, carga, duplicados/framing, timeouts, GET y logout abusivos, pérdida de respuesta.
- Validar MariaDB y Hostinger; exactitud del TTL, revocación por estado e inactividad, registro, verify/reset, SMTP, OAuth y MFA. DT-047/049/050/051/052/053/054/055/056 abiertas. No desplegar.

## Actualización 0.20.0
IdentityBootstrap define ensamblado del router con configuración privada y PDO dedicado; no invoca route() ni IdentityEmitter. Factory sólo lint, falta autoload, entrada y pruebas completas de laboratorio antes de uso real. Ver 32.

## Actualización 0.21.0
Router ejecutado con grafo real de componentes, salvo persistencia de sesiones. Añadidos __debugInfo y __serialize para redactar el grafo y bloquear serialización. Esto no protege objetos internos inspeccionados individualmente. No se reejecutó smoke SAPI; el nuevo recorrido usa streams sintéticos.

## Actualización 0.22.0
IdentityRouter e IdentityEmitter ejecutados con el grafo real por HTTP local; 13 escenarios aprobados. Verificados 405 Allow GET, POST, 204 sin Content-Length, cookies separadas y no-store. Sigue pendiente FPM/TLS/hosting; fixture no es front controller de producción. Ver 34.

## Actualización 0.23.0
Sin cambios de router/emisor; smoke de bootstrap HTTP de 13 escenarios reejecutado. Aprovisionamiento no habilita entrypoint público ni invoca emisor.

## Actualización 0.24.0
Primer punto de entrada público deliberadamente bloqueado; no conecta IdentityRouter ni IdentityEmitter y no existe opción de desbloqueo en runtime. La candidata .htaccess y el docroot efectivo requieren aceptación real. Ver 36.

## Actualización 0.25.0
IdentityEntry valida antes de construir IdentityRouter y delega route() si procede; probado con dobles. No cambia emisor ni se conecta a index.

## Actualización 0.26.0
Sin cambios al router o emisor. Auditoría de topología no se ejecuta por solicitud ni constituye gate de activación. FPM, TLS y MariaDB siguen pendientes.

## Actualización 0.27.0
Router y emisor sin cambios; auditoría no se ejecuta por solicitud ni constituye gate de activación. FPM, TLS y MariaDB pendientes.

## Actualización 0.28.0
Sin cambios al router o emisor. Auditor no se ejecuta por solicitud ni constituye autorización para activar runtime.

## Actualización 0.29.0
Router y emisor intactos. Auditoría de seguridad no se ejecuta por solicitud; no habilita entrada pública ni acredita FPM/TLS.

## Actualización 0.30.0
Sin cambios al router/emisor. Laboratorio separado de entrada HTTP, sin habilitación o prueba de FPM.

## Actualización 0.32.0
Sin cambios al router/emisor; no se habilita runtime.

## Actualización 0.33.0
Meta vigente de catálogo: 50 bases premium, 12 pilotos, 0 aprobados; cifras previas históricas. Sin cambios funcionales o nuevas pruebas en este módulo; gates intactos. Ver 45.

## Actualización 0.37.0
Avance limitado al Studio offline: tarjeta y apertura experimental. Sin cambios funcionales ni nuevas pruebas de este módulo; conservar gates existentes. Ver 46.


## Actualización 0.38.0
Sin cambio funcional en este subsistema; recorrido del Studio exclusivamente local. Se mantienen los bloqueantes y las evidencias previas. Sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
Sin cambio funcional en este subsistema; demo botánica independiente, sin persistencia ni efectos productivos. Se mantienen bloqueantes y evidencias previas. QA de demo aislada, no del subsistema. Ver 47. NO-GO.


## Actualización 0.40.0
Sin cambio funcional en este subsistema; catálogo y selección tipográfica limitados al Studio. Se mantienen bloqueantes y evidencias previas. Sin aprovisionamiento de fuentes ni pruebas Chromium/PHP. Ver 48. NO-GO.


## Actualización 0.41.0
Sin cambio funcional en este subsistema; selector RGB e historial limitados al Studio local. Se mantienen bloqueantes y evidencias previas. Sin nuevas pruebas Chromium/PHP. Ver 49. NO-GO.

## Actualización 0.42.0
Cambio limitado a fotografía y encuadre del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Se mantienen gates. Ver 50.


## Actualización 0.43.0
Sin cambio funcional en este subsistema; rueda cromática limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 49. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.44.0
Sin cambio funcional en este subsistema; arte botánico limitado al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 51. Sin nueva prueba Chromium/PHP. NO-GO.

## Actualización 0.45.0
Avance limitado a ilustraciones del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 52.

## Actualización 0.46.0
Cambio limitado a arte del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 53.


## Actualización 0.47.0
Sin cambio funcional en este subsistema; inspector botánico limitado al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 54. Sin nueva prueba Chromium/PHP. NO-GO.

## Actualización 0.48.0
Cambio limitado al inspector vectorial del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 55.


## Actualización 0.49.0
Sin cambio funcional en este subsistema; edición directa limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 56. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.50.0
Sin cambio funcional en este subsistema; tiradores limitados al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 57. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.51.0
Sin cambio funcional en este subsistema; edición directa de láminas limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 58. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.52.0
Sin cambio funcional en este subsistema; guías magnéticas limitadas al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 59. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.53.0
Sin cambio funcional en este subsistema; movimiento accesible limitado al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 60. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.54.0
Sin cambio funcional en este subsistema; selección múltiple limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 61. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.55.0
Sin cambio funcional en este subsistema; grupos y bloqueo limitados al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 62. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.56.0
Sin cambio funcional en este subsistema; arrastre múltiple limitado al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 63. Sin nueva prueba Chromium/PHP. NO-GO.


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
