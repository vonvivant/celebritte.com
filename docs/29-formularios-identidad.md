# 29 — Formularios seguros de identidad

## 2026-12-16 — entrega de identidad y activación segura

Nuevas páginas privadas SSR ES/EN/PT bajo `/identity-mail-lab/`: register (email/slug), verify-request (email), verify (código/contraseña nueva), reset-request (email), reset (código/contraseña nueva). Sin JS ni terceros, no-store/noindex/no-referrer, respuestas uniformes para casos de negocio; errores de transporte diferenciados. No montadas en public/index.php. El selector de contraseña se movió a verificación para no conservar una credencial plantada durante el alta. Ver [91](91-entrega-identidad.md).

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.17.0: descriptores HTML GET y recorrido GET→POST probado en memoria. No existe router público, emisión de cabeceras SAPI ni despliegue.

## Contrato de entrada

IdentityForm::render recibe variables de servidor confiables, SessionTransport configurado con clave privada, locale elegido por servidor (es/en/pt) y tiempo de servidor. No aceptar el contexto de formulario, headers o reloj como autoridad suministrada por cliente. Modo directo HTTPS exactamente on y HTTP_HOST exactamente celebritte.com; REMOTE_ADDR válida. Rechaza forwarding, override y transfer/content encoding representados en variables. Infraestructura debe impedir framing ambiguo, cabeceras duplicadas colapsadas y cuerpos GET, y validar TLS/Host/peer real. Se admiten rutas exactas GET /auth/login y /auth/logout, sin query ni alias; Content-Length ausente o "0" y Content-Type ausente o vacío. Origin ausente o canónico; Sec-Fetch-Site ausente, none o same-origin. Se rechaza cross-site/same-site si se informa, decisión provisional que debe probarse en navegación real. Cookie cruda acotada a 8192 bytes y sin controles/comas; rechazar valores pertinentes ambiguos.

## Formularios y bindings

- Login: rechazar cualquier ocurrencia del nombre de cookie de sesión previa, y preauth malformada/duplicada cuando presente. Crear binding anónimo CSPRNG nuevo de 32 bytes, cookie host-only __Host-celebritte_preauth de 600 s, Secure/HttpOnly/SameSite=Strict, CSRF ligado a binding y acción login. La cookie no se expone en HTML; el CSRF sí aparece exclusivamente como campo oculto. Desde el incremento de reutilización, si existe un binding válido se conserva y renueva el Max-Age de la cookie. Cada CSRF mantiene su propio vencimiento, y la autenticación crea una sesión independiente. Evaluar prefetch, cargas simultáneas sin cookie, navegación y recuperación.
- Logout: exigir bearer de sesión bien formado y no duplicado; sólo generar CSRF ligado a logout. GET no resuelve identidad activa, no revoca, no modifica cuenta, no emite cookie nueva. El POST conserva revocación del gateway y limpieza posterior. Un bearer válido sintácticamente no prueba sesión vigente.
- HTML fijo ES/EN/PT, UTF-8, lang, viewport, etiquetas asociadas, email/password con autocomplete y límites orientativos, botón y formulario POST same-origin. Los límites del servidor se miden en bytes y son autoritativos. No interpolar datos de usuario, URLs arbitrarias ni bearer; sólo texto de catálogo fijo, ruta y locale permitidos y CSRF de formato controlado. No hay CSS/JS ni recursos externos. Diseño visual final, accesibilidad y mensajes de error pendientes.

## Respuesta y conexión al POST

IdentityForm contiene status, lista de pares header y body; no ejecuta header(), http_response_code() ni salida. 200 con HTML UTF-8 y Content-Length en bytes, cabeceras Cache-Control no-store, X-Robots-Tag noindex, nofollow, Referrer-Policy no-referrer, nosniff y CSP default-src 'none'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'. 405 interno incluye Allow GET; router para ruta compartida debe anunciar GET, POST según semántica final. Errores 400/403/404/405/503 sin cuerpo ni cookies. Debug redactado y serialize bloqueado; no volcar objetos, cabeceras, token CSRF o HTML a logs/cache. No se protege contra reflexión u otro proceso con permisos.

El POST de ambos formularios usa IdentityPost, IdentityHttp, IdentityGateway y SessionTransport sin cambios. Login verifica contexto/CSRF y cuota antes de lookup/Argon2id, emite sesión nueva y limpia preauth; logout revoca antes de limpiar cookies. No se adopta preauth como identidad, no se altera TTL absoluto de sesión ni se elimina la necesidad de revisar expiración exacta y revocación real. GET no gasta cuota de login; requiere controles propios de infraestructura.

## Evidencia

PHP CLI 8.4.24: lint de IdentityForm.php y tests/identity_form.php; 238 aserciones nuevas aprobadas, más 165 de tests/identity_http.php reejecutadas, total 403 aprobadas en esta intervención. Verificaciones: cabeceras, longitud, locale ES/EN/PT, estructura HTML y campos, token y cookie, cambio de binding, rechazo de rutas y contextos, cookies ambiguas, redacción/serialize, login GET→POST y logout GET→POST con servicios existentes reales y stores simulados. Se comprobó que GET logout no invoca revocación y que un CSRF asociado a otro binding es rechazado antes de cuota/lookup. Hashes Git de código nuevo, test, dependencias y test de regresión cotejados. 4.618 aserciones de otras suites conservan evidencia histórica, 5.021 acumuladas sin duplicar regresiones. No corrida integral ni pruebas de navegador, SAPI, FPM, DB o Hostinger.

## Gates pendientes

- Router/dispatcher y bootstrap privado, lectura real de cuerpo y validación de servidor, emisión de status/headers/body con cookies separadas, no-store efectivo y semántica de errores/Allow/401.
- Compatibilidad de navegador, formularios y password managers, accesibilidad, idioma y mensajes uniformes, navegación externa y prefetch, múltiples pestañas, recuperación de cookie caducada/malformada y protección contra abuso de GET/logout. Prueba de TLS/Host/proxy y headers duplicados.
- MariaDB real, cuotas y carga, TTL exacto, inactividad y revocación por estado, registro/verificación/reset, SMTP/outbox, OAuth y MFA administrativos. DT-045/047/048/049/050/051/052/053/054 abiertas. No desplegar.

## Actualización 0.18.0
IdentityRouter selecciona GET o POST en las rutas compartidas, rechaza cuerpo leído de GET y responde 405 con Allow GET, POST. IdentityEmitter puede emitir el descriptor HTML en SAPI limpio. Smoke local usa formulario sintético; no acredita el recorrido real de autenticación. Mantener pendientes de UX, navegador, bootstrap y hosting.

## Actualización 0.20.0
IdentityConfig y factory no cambian formularios, CSRF, cookies ni locale. Carga de dependencias y recorrido GET/POST con bootstrap real pendientes; no exponer formularios todavía.

## Actualización 0.21.0
Recorrido GET→POST de login/logout en español ejecutado desde el bootstrap con claves privadas temporales, CSRF y cuotas locales reales. No se probó navegación real ni se modificaron las traducciones o el diseño. Continúan pendientes UX y cookies de múltiples pestañas.

## Actualización 0.22.0
GET real por loopback obtiene formulario de login/logout y CSRF; cliente Python envía POST URL-encoded con cookies explícitas. Comentario del formulario actualizado para reconocer chequeo de cuerpo por IdentityRouter y responsabilidad de framing del servidor. Sin navegador, UX o TLS real.

## Actualización 0.23.0
Sin cambios a formularios o idioma. Se reejecutó recorrido HTTP de laboratorio con configuración temporal; navegador real y UX siguen pendientes.

## Actualización 0.24.0
Los formularios internos permanecen disponibles sólo para pruebas aisladas; public/index.php no los renderiza ni emite preauth. Sin nuevas traducciones o UI.

## Actualización 0.25.0
Sin cambios a formularios; el punto público sigue bloqueado. No se reejecutó suite de formularios.

## Actualización 0.26.0
Sin cambios de formularios, cookies o idioma. No se habilitaron rutas públicas; el auditor no sustituye pruebas de autenticación o navegador.

## Actualización 0.27.0
Sin cambios a formularios, traducciones o cookies. Auditoría de columnas no sustituye pruebas de navegador o autenticación real.

## Actualización 0.28.0
Sin cambios a formularios, traducciones o cookies. Auditoría no sustituye pruebas de navegador.

## Actualización 0.29.0
Sin cambios a formularios, idiomas o cookies. La auditoría no acredita autenticación en navegador ni habilita las rutas.

## Actualización 0.30.0
Sin cambios a formularios y traducciones. Ejercicio CLI no sustituye navegador o pruebas de transporte.

## Actualización 0.32.0
Los controles de Studio incorporan nombres accesibles explícitos; no se modificaron formularios de autenticación.

## Actualización 0.33.0
Meta vigente de catálogo: 50 bases premium, 12 pilotos, 0 aprobados; cifras previas históricas. Sin cambios funcionales o nuevas pruebas en este módulo; gates intactos. Ver 45.

## Actualización 0.37.0
Avance limitado al Studio offline: tarjeta y apertura experimental. Sin cambios funcionales ni nuevas pruebas de este módulo; conservar gates existentes. Ver 46.


## Actualización 0.38.0
Sin cambio funcional en este subsistema; recorrido del Studio exclusivamente local. Se mantienen los bloqueantes y las evidencias previas. Sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
Sin cambio funcional en este subsistema; demo artística independiente, sin identidad ni persistencia. Se mantienen bloqueantes y evidencias previas. QA de demo aislada, no del subsistema. Ver 47. NO-GO.


## Actualización 0.40.0
Sin cambio funcional en este subsistema; catálogo y elección tipográfica limitados al Studio. Se mantienen bloqueantes y evidencias previas. No se instalaron paquetes ni se ejecutaron pruebas Chromium/PHP. Ver 48. NO-GO.


## Actualización 0.41.0
Sin cambio funcional en este subsistema; selector RGB e historial sólo en Studio local. Se mantienen bloqueantes y evidencias previas. Ver 49. Sin nueva prueba Chromium/PHP. NO-GO.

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
Sin cambio funcional en este subsistema; guías limitadas al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 59. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.53.0
Sin cambio funcional en este subsistema; movimiento accesible limitado al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 60. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.54.0
Sin cambio funcional en este subsistema; selección múltiple limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 61. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.55.0
Sin cambio funcional en este subsistema; grupos y bloqueo geométrico limitados al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 62. Sin nueva prueba Chromium/PHP. NO-GO.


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


## Incremento: preauth entre pestañas

Identidad: un GET login con cookie preauth válida reutiliza el binding anónimo y renueva Max-Age=600. Cada CSRF tiene su propio TTL de 600 s; no es de un solo uso. Cookies malformadas/duplicadas y presencia de sesión siguen rechazadas; login POST genera un bearer independiente y limpia preauth. Mejora pestañas secuenciales, no resuelve primera carga simultánea sin cookie, prefetch ni replay de una pareja anónima copiada. Pruebas de formulario y HTTP ampliadas; ejecución pendiente. DT-054 sigue abierta.


Evidencia adicional: 19 comprobaciones PHP 8.4.24 E_ALL de pestañas preauth con IdentityForm y SessionTransport reales, hashes e5827af5a2dc7297383452c5a450c0de82f4b62f y 3d5e9c3f674f1e25a0865ce551dfcad21137c471, lint aprobado. Prueba preauth_tabs.php integrada en test.sh; owner_events_filters.py en test-all.sh. No es aceptación del POST real, navegador o 8.5.
