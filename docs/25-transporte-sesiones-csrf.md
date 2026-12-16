# 25 — Transporte de sesiones y CSRF

## 2026-12-16 — entrega de identidad y activación segura

Los cinco formularios de identidad por correo usan binding preauth y acciones register, verify_issue, verify_consume, reset_request y reset_consume. GET no muta; POST exige origen canónico, forma exacta y token ligado a acción/cookie. Cookie de sesión/admin presente se rechaza; no hay login automático. No se transporta código en query string, redirects o respuestas. Unlink OIDC tiene propósito independiente y sesión reciente. Ver [91](91-entrega-identidad.md).

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.13.0: helper puro y tests unitarios. No emite respuestas ni autentica; sin endpoints HTTP, navegador real ni despliegue.

## Cookies
SessionTransport genera valores para cabeceras Set-Cookie independientes. Ambas cookies son host-only (__Host-, sin Domain, Path=/, Secure, HttpOnly) y únicamente deben emitirse sobre HTTPS canónico verificado:
- __Host-celebritte_session: bearer de sesión confirmada por PasswordSession, SameSite=Lax, Max-Age positivo hasta 43200 s (12 h), nunca mayor que vigencia restante real. No emitir ni renovar arbitrariamente en lecturas.
- __Host-celebritte_preauth: binding anónimo CSPRNG de 32 bytes en hex minúscula, SameSite=Strict, hasta 600 s. No es identidad ni sesión; generar en contexto de formulario autorizado y no reflejar valor de cliente como credencial autenticada.
- clear() genera Max-Age=0 y Expires pasado conservando atributos. Logout requiere revocación real antes de afirmar cierre exitoso. Limpiar preauth al login y no adoptar bearer previo.
- readCookie() examina cabecera Cookie cruda acotada a 8192 bytes, rechaza controles, nombre duplicado, valor ausente o distinto de 64 hex minúsculas. No depender de un mapa PHP que colapse duplicados. El servidor/proxy debe rechazar cabeceras ambiguas y preservar las necesarias; el helper no controla parser de red.

## CSRF
Clave HMAC-SHA-256 independiente de 32 bytes aleatorios, externa al repo/webroot y a secretos de DB, SMTP y cuotas. Generar en bootstrap seguro; no exponer configuración, ni registrar tokens/headers. __debugInfo redacta clave y serialize está bloqueado, pero esto no impide accesos por reflexión o por otro proceso con permisos.
Token con expiración decimal canónica y MAC hexadecimal de 64 caracteres; dominio de firma celebritte-csrf-v1, tipo de cookie, acción, expiry y binding. TTL 600 s, frontera exclusiva, reloj servidor. Comparación hash_equals y rechazo de formato inválido, overflow, expiración pasada o demasiado futura. No one-time: puede repetirse mientras cookie y acción sigan válidos; las mutaciones deben aplicar idempotencia, autorización y uso único de tokens de identidad por separado.
Scopes preauth: login, register, verify_issue, verify_consume, reset_request, reset_consume. Scopes de sesión vigentes: logout, organizer_rsvp_update y organizer_content_update. GET privado devuelve csrf y contentCsrf independientes; cada POST envía su token como campo csrf. No intercambiarlos ni reutilizarlos para invitados, pagos o admin. [Contrato organizador](31-panel-organizador.md).
permits() exige POST exacto, Origin https://celebritte.com exacto, y Sec-Fetch-Site si presente igual a same-origin. Origin ausente o null denegado, Fetch Metadata ausente admitido sólo con los otros checks. Esto es una política provisional estricta de formularios same-origin; comprobar navegadores y clientes previstos, canonicalización y flujos de retorno OAuth antes de publicar. No relajar silenciosamente ante incompatibilidad. OAuth y webhooks necesitan validación propia. No aceptar Host, Origin o proxy headers inventados por cliente como configuración confiable.

## Integración pendiente
1. TLS/origen canónico y proxy confiable, límites de request y parsing no ambiguo de cabeceras y formulario. Sin mutación por GET.
2. Renderizar formulario no-store/noindex cuando corresponda, generar binding preauth o resolver sesión vigente, token CSRF oculto en formulario y nunca URL. No cachear HTML con tokens; CSP y no-referrer donde corresponda. Cookies sólo por Set-Cookie separado.
3. POST valida método/origen, Cookie crudo y CSRF. AuthThrottle antes de lookup/hash/envío; false/error impide continuar. Errores genéricos localizados ES/EN/PT. No admitir fallback permisivo.
4. Login: validar cuenta/contraseña con PasswordSession y persistir nuevo bearer; emitir cookie sólo tras éxito, TTL restante y revocación/rotación coherente. No reutilizar preauth o sesión anterior; no auto-login tras reset. Logout: validar sesión y token, revocar en servidor, limpiar cookie.
5. Otras operaciones: comprobar actor/permiso y sesión vigentes en transacción cuando corresponda; CSRF no sustituye autorización, ni XSS se resuelve con CSRF. Pendientes idle timeout, suspensión/reactivación, MFA, revocación y rotación real.
6. Configuración segura y rotación de clave con ventana controlada: la rotación invalida formularios actuales, prever renovación y alertas. No logs, analytics o cache con bearer, CSRF, cabeceras o datos privados.

## Evidencia
PHP CLI 8.4.24: lint de SessionTransport.php y tests/session_transport.php; 295 aserciones aprobadas sobre atributos y clearing, entradas malformadas/duplicadas, método/origen/fetch-site, expiry exacta, reloj, acción, tipo de cookie, binding y clave distintos. Hashes de ambos archivos cotejados con árbol remoto. 4.193 comprobaciones anteriores son evidencia histórica, no reejecutadas (4.488 acumuladas). No se ejecutaron solicitudes HTTP ni pruebas de navegador, proxy, FPM, TLS, MariaDB o Hostinger. No declarar mitigación CSRF operativa hasta integrar y probar todos los endpoints. DT-036/043/045/046 permanecen abiertas.

## Actualización 0.14.0
IdentityGateway compone helpers con login/logout y retorna IdentityResult para futuro transporte. Contexto TLS verificado, método/origen/fetch-site, cookie cruda y CSRF preceden mutación. Login aplica cuota antes de credenciales y limpia preauth tras éxito; logout revoca antes de limpiar. Rechaza cookie de sesión preexistente en login. No emite HTTP ni reemplaza parser/validación de infraestructura. Reejecutadas 295 aserciones de helper; ver 26.

## Actualización 0.15.0
El parser acota cabeceras y cuerpo, admite sólo POST en rutas exactas, y deja la decisión de CSRF/origen/cookie al gateway. No emite Set-Cookie ni garantiza ausencia de duplicados colapsados por servidor. Pruebas HTTP y navegador pendientes.

## Actualización 0.16.0
IdentityResponse acepta únicamente el par canónico de sesión emitida o eliminada y limpieza preauth. Preserva cada Set-Cookie como par separado, sin emitir cabeceras. CSRF real de login/logout probado a través del parser; navegador, emisión SAPI y formularios siguen pendientes.

## Actualización 0.17.0
IdentityForm usa preauth nueva por render de login, TTL 600 s y CSRF firmado ligado a cookie y acción. Logout GET sólo firma token ligado a bearer, no lo revela en HTML ni muta estado. Reemplazar cookie invalida formularios anteriores con binding distinto, no garantiza revocación del token anterior si se conserva su cookie. Navegación externa, múltiples pestañas y navegador real pendientes. Ver 29.

## Actualización 0.18.0
IdentityEmitter conserva cada Set-Cookie por separado en SAPI; verificado con dos cookies sintéticas, no con navegador o credenciales reales. No modificar los atributos de SessionTransport ni confundir emisión con autorización.

## Actualización 0.20.0
CSRF key se carga desde csrf.hex de 64 hex minúscula+LF, se convierte a 32 bytes, distinta de quota key y no cero. La generación offline y rotación coordinada siguen siendo requisitos. No altera cookies, TTL o scopes.

## Actualización 0.21.0
Prueba de composición con SessionTransport real y clave privada cargada: token GET válido atraviesa router POST, token inválido rechaza antes de cuota; login emite dos cookies, logout las limpia después de revocación simulada. Sin prueba de navegador o TLS real.

## Actualización 0.22.0
Prueba HTTP real local con claves y tokens reales temporales, origen inválido y cookie duplicada rechazados, CSRF incorrecto rechazado, cookies Secure/HttpOnly/SameSite verificadas como texto y cabeceras separadas. Cliente reenvía cookies manualmente sobre HTTP local, no prueba comportamiento de navegador ni TLS real.

## Actualización 0.23.0
csrf.hex y quota.hex se generan con llamadas independientes a random_bytes(32), se guardan 0600 y se verifican por IdentityConfig. No se rotan claves existentes ni modifican TTL o cookies.

## Actualización 0.24.0
Entrada bloqueada no crea preauth, CSRF ni cookies. El smoke confirma ausencia de Set-Cookie, no prueba comportamiento de cookies en navegador o TLS.

## Actualización 0.25.0
No cambia CSRF/cookies; IdentityEntry delega a router real en futura integración. Entrada pública sin cookies.

## Actualización 0.26.0
Sin cambios de cookies, CSRF o transporte. La verificación de claves de sessions no demuestra vigencia o revocación de sesiones.

## Actualización 0.27.0
Sin cambios a cookies/CSRF. Validación sintética de forma de digest y timestamps no acredita TTL o transporte real.

## Actualización 0.28.0
Sin cambios a cookies o CSRF. CHECK de expiración es contrato estructural, no prueba vigencia de cookie o sesión.

## Actualización 0.29.0
Sin cambios de cookies, CSRF o TTL. El contrato de permisos de sesiones no acredita autenticación efectiva, cookies o expiración.

## Actualización 0.30.0
Ejercicio de persistencia directa no usa cookies, CSRF o HTTP. Bearer sintético en memoria, nunca en salida CLI; digest comprobado si se ejecuta en motor.

## Actualización 0.32.0
Sin cambios a transporte, cookies o CSRF; Studio no emite sesión.

## Actualización 0.33.0
Meta vigente de catálogo: 50 bases premium (12 pilotos, 0 aprobados); cifras anteriores son históricas. Sin cambios funcionales ni nuevas pruebas en este módulo. Se mantienen sus gates y restricciones. Ver 45.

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


La ruta privada de settings del organizador utiliza el mismo CSRF de contenido separado de RSVP; exige ID de recurso igual al evento, no acepta delete y conserva el contrato de origen/sesión. No autoriza invitados. Ver [31](31-panel-organizador.md).


Acción de sesión adicional `owner_event_mutation`, separada de RSVP, contenido y logout. Token emitido sólo por GET de listado autorizado; POST exacto con Origin canónico, cuota y revalidación de autorización en DB. [77](77-eventos-propios.md).

## Remember preview

La acción organizer_remember_preview tiene token HMAC de sesión de 600 s separado de mutaciones RSVP/contenido. Se emite sólo en dashboard cuando el flag explícito está activo; POST requiere origen canónico y Fetch Metadata permitido, sin bearer en URL. Token no concede permiso: backend reautoriza evento para cada cálculo.
