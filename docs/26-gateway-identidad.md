# 26 — Gateway interno de identidad

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.14.0: composición de componentes existentes, sin adaptador HTTP ni despliegue. No es un parser de solicitudes ni un endpoint.

## Contrato

IdentityGateway recibe SessionTransport, AuthThrottle y PasswordSession. El caller debe proporcionar contexto HTTPS canónico comprobado por servidor/proxy confiable, método, Origin, Sec-Fetch-Site, Cookie crudo no ambiguo, CSRF, peer confiable y reloj del servidor. No confiar en booleanos, IP, Host o reloj suministrados por cliente. Los parámetros de identidad deben provenir de un formulario parseado con límites y rechazo de duplicados.

Login:
1. Rechazar contexto no HTTPS canónico o cualquier ocurrencia del nombre de cookie de sesión preexistente, incluso malformada. Esta decisión conservadora requiere logout primero; falta UX para cookies caducadas y recuperación segura sin fijación.
2. Leer cookie preauth, validar POST, origen, fetch-site y CSRF de login.
3. Aplicar AuthThrottle antes de consultar candidato y ejecutar Argon2id. Denegar si cuota agotada o store falla.
4. PasswordSession valida credenciales y confirma emisión de bearer nuevo en persistencia; no adoptar preauth ni credenciales de sesión anteriores.
5. Retornar 204 con cookie de sesión host-only Secure/HttpOnly/SameSite=Lax y limpieza de preauth. Max-Age provisional de 43140 s (11 h 59 min), margen respecto del TTL DB de 12 h; no garantiza TTL restante exacto si hay retrasos. DB es autoridad de expiración; extender contrato de store para emitir vencimiento real. No renovar en lecturas.

Logout: exigir contexto HTTPS, cookie de sesión y CSRF ligado a logout; invocar revocación del servicio antes de retornar 204 con limpieza de session/preauth. Idempotente si token ya revocado o no existe; no afirma identidad activa ni ejecuta otro permiso. Ante fallo de revocación retornar 503 sin afirmar cierre confirmado. Falta protección de abuso de logout y recuperación de cookies inválidas.

## Resultados internos

| Status | Significado |
|---|---|
| 204 | Emisión o revocación confirmada por servicio |
| 403 | Contexto o CSRF inválido |
| 401 | Login no confirmado por credenciales/elegibilidad |
| 429 | Cuota denegada |
| 503 | Fallo interno o de persistencia |

Los errores no incluyen cookies ni excepciones originales. No implica que un commit ambiguo haya sido revertido; backend debe garantizar recuperación coherente. No exponer detalles SQL ni registrar bearer, password, CSRF, Cookie o cabeceras. IdentityResult redacta cookies en var_dump y bloquea serialize, no protege frente a reflexión u otro proceso con permisos. cookies() es exclusivamente para transporte confiable, emitir cada Set-Cookie por separado. HTTP real debe emitir no-store, manejar cuerpos y errores, localización ES/EN/PT, TLS y headers no ambiguos. No convertir automáticamente status interno en respuesta pública sin revisar antienumeración, diferencias temporales y comportamiento de browsers.

## Evidencia y deuda

PHP CLI 8.4.24: lint de gateway y suite; 32 aserciones nuevas aprobadas con servicios reales y stores simulados. Prueba orden de validación, cuota previa a lookup, rechazo de contexto/cookies/CSRF, fallo de store, credencial inválida, emisión denegada/ambigua, cookie nueva y revocación previa a limpieza. Se reejecutaron 295 aserciones de SessionTransport: 327 en esta intervención; 4193 previas de otras suites conservan evidencia histórica, 4520 acumuladas sin duplicar regresión. Hashes Git cotejados. Sin prueba de PDO real, navegador, HTTP, FPM, TLS o Hostinger.

Pendiente: adaptador HTTP y bootstrap seguro; formularios no-store y parsing estricto; cuotas en todas las acciones, recuperación segura de cookie caducada, TTL restante exacto, logout abusivo, revalidación de sesiones y autorización de recursos, suspensión/reactivación, idle timeout, revocación global, MFA, OIDC, SMTP/outbox, pruebas concurrentes de MariaDB y hosting. DT-036/043/045/046/047/048 abiertas. No abrir endpoints ni producción.

## Actualización 0.15.0
IdentityPost define dispatch hacia este gateway con campos parseados y contexto directo. Requiere que servidor entregue variables auténticas y cuerpo acotado. La suite 0.15.0 prueba parser aislado, no ejecuta dispatch ni composición real. Bootstrap, respuesta, formularios y pruebas de extremo a extremo permanecen pendientes. Ver 27.

## Actualización 0.16.0
IdentityHttp consume IdentityResult mediante IdentityResponse; prueba de composición desde cuerpo URL-encoded hasta login/logout con stores simulados, orden cuota/lookup/issue y revocación antes de limpiar. 165 aserciones nuevas incluyen rechazo de resultados malformados. TTL exacto y semántica pública de status pendientes; no hay front controller.

## Actualización 0.17.0
El recorrido de formulario GET a IdentityHttp POST probó login, rechazo del token firmado para binding distinto y logout con revocación previa a limpieza, usando servicios reales y stores simulados. GET no invoca gateway. No se modificó TTL ni se añadió emisión HTTP.

## Actualización 0.18.0
IdentityRouter delega POST al adaptador existente. IdentityWire mapea 401 interno a 400 de formulario en la salida, sin cambiar el gateway. Pruebas nuevas con dobles y sin persistencia; no reejecutada suite gateway.

## Actualización 0.20.0
IdentityBootstrap::assemble define composición del gateway con SessionTransport, AuthThrottle, store de cuotas local y PasswordSession; factory production usa PDO. Sólo lint del factory, no recorrido ejecutado. No habilitar HTTP.

## Actualización 0.21.0
Gateway real ejecutado vía bootstrap y router, sin dobles de cuota, CSRF o PasswordSession; único doble es store de cuenta/sesión. Fallo de credencial se mapea a 400 de formulario; fallo de emisión 503 sin cookies. Sin consultas DB ni nuevos endpoints.

## Actualización 0.22.0
Gateway real probado por red local con componentes ensamblados, incluyendo fallo de cuota y credencial incorrecta, login y logout. Sólo store de sesión y TLS simulados; no validar persistencia o autorización real.

## Actualización 0.23.0
Aprovisionador no invoca gateway. Regresiones de bootstrap y recorrido HTTP con los componentes existentes aprobadas; persistencia de sesión de laboratorio sigue simulada.

## Actualización 0.24.0
El punto de entrada bloqueado no invoca IdentityGateway; composición interna permanece sin cambios. Ningún flag permite habilitarlo.

## Actualización 0.25.0
Frontera IdentityEntry precede al factory y al gateway; no modifica login/logout ni usa fallback. Prueba con dobles.

## Actualización 0.26.0
Auditor separado de gateway y factory; no se invoca en requests ni habilita autenticación. Sin ejecución de gateway real en esta versión.

## Actualización 0.27.0
Auditoría de columnas fuera de runtime; no se incorpora al gateway ni a la factory, no habilita autenticación. Pruebas anteriores no reejecutadas.

## Actualización 0.28.0
Auditoría fuera de runtime; no habilita autenticación ni invoca gateway. Sin nuevas pruebas de gateway.

## Actualización 0.29.0
Auditor de seguridad separado del gateway y factory. El contrato candidato cubre persistencia de login/logout, no grants de registro, verificación o reset. No activar runtime.

## Actualización 0.30.0
Laboratorio de servicio/DB separado del gateway, no activa rutas. Integración de despacho privado con factory real sigue pendiente.

## Actualización 0.32.0
Refinamiento local de Studio independiente del gateway; ninguna ruta nueva.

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


## Incremento: cuota independiente de cierre de sesión

Logout POST validado por origen/cookie/CSRF antes de cuota propia (120 global, 30 por IP / prefijo IPv6 /64 y 10 por digest de sesión por minuto, HMAC, namespace distinto del login). Peer proviene de IdentityPost. 429 si se agota; 503 si falla el store o revocación; no borrar cookies ni confirmar revocación en esos casos. Presupuesto separado, pero el mismo store puede saturarse o fallar; calibración y UX de reintento pendientes. AuthThrottle redacted en debug y serialización prohibida. PHP 8.4.24 E_ALL: 15 pruebas de cuota + 8 de gateway con dobles, lint de los dos componentes y hashes Git cotejados. Suite real de gateway ampliada no reejecutada; falta HTTP, DB y PHP 8.5. DT-036/043/044/048 permanecen abiertas.
