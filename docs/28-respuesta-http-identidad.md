# 28 — Composición de entrada y respuesta HTTP de identidad

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.16.0: adaptador interno probado con streams de memoria y stores simulados. Sin front controller público, emisión SAPI, navegador o despliegue.

## Entrada y dispatch

IdentityHttp recibe IdentityGateway y, en handle(), variables confiables de servidor, stream bloqueante de entrada y tiempo de servidor. No construir contexto/tiempo desde datos del cliente. Lee como máximo 8193 bytes (un byte adicional para detectar exceso sobre 8192); si supera el límite, 413. Stream inválido/fallo de lectura: 503. IdentityPost valida HTTPS/Host directo, framing representado por variables de servidor, rutas, POST, contenido, IP, cabeceras y formulario. El dispatch real vuelve a aplicar los controles del gateway: CSRF, cookie, origen y cuota antes de credenciales para login; revocación antes de limpieza para logout. RequestRejected conserva su status permitido; otros errores se convierten en 503 sin revelar excepción.

La lectura acotada no limita memoria ya consumida por el servidor/PHP, no garantiza timeout ni framing correcto de red. Requiere stream bloqueante confiable desde el comienzo del cuerpo, configuración de límites previa a PHP y validación de infraestructura. No usar ruta de archivo controlada por usuario. El caller conserva responsabilidad de cerrar stream.

## Respuesta interna

IdentityResponse contiene status y lista ordenada de pares nombre/valor. No tiene cuerpo ni ejecuta header(), http_response_code() o salida. Los pares Set-Cookie se preservan de forma independiente. Sólo se aceptan los status 204, 400, 401, 403, 404, 405, 411, 413, 415, 429, 503; desconocido se convierte a 503. En 204 se exigen dos cookies: sesión canónica emitida o eliminada y preauth eliminada. La sesión emitida se compara con SessionTransport (token hex64, Max-Age válido <=43200, Path=/, Secure, HttpOnly, SameSite=Lax). No aceptar cookies arbitrarias, duplicadas, atributos alterados ni inyección de cabeceras. En error no se permite ninguna cookie; un resultado incoherente se convierte a 503.

Cabeceras siempre propuestas: Cache-Control no-store, X-Robots-Tag noindex,nofollow, Referrer-Policy no-referrer, X-Content-Type-Options nosniff, Content-Security-Policy default-src 'none'; frame-ancestors 'none'; base-uri 'none'. 405 incluye Allow POST. Respuesta vacía: Content-Length 0 salvo 204, que no debe llevar Content-Length. Referencia RFC 9110. El status 401 es todavía interno; antes de emitir públicamente se debe decidir el mapeo de error de formulario o proporcionar el desafío de autenticación que exige HTTP. Revisar 429/503, Retry-After cuando corresponda, mensajes ES/EN/PT y UX sin enumeración.

Debug redacta cabeceras, serialize bloqueado; no garantiza ocultación ante reflexión, var_export ni procesos con privilegios. No volcar objetos de entrada o salida, cookies, passwords, CSRF ni trazas sensibles. Si falla la respuesta después de persistencia, no asumir rollback: reconciliar estado, gestionar sesión huérfana y no repetir automáticamente operaciones no idempotentes.

## QA

Ejecutar php tests/identity_http.php y php tests/identity_post.php o bash scripts/test.sh. PHP CLI 8.4.24: lint de ambos archivos PHP nuevos; 165 aserciones aprobadas de integración con IdentityPost/IdentityGateway/AuthThrottle/SessionTransport/PasswordSession reales y stores simulados. 98 aserciones de parser reejecutadas: 263 aprobadas en esta intervención. El stream sintético de 100000 bytes se leyó sólo hasta 8193; se verificó rechazo 413. Casos: contexto inválido antes de cuota/lookup, falta de longitud, cuota denegada/error, contraseña incorrecta, fallo emisión, login, logout y fallo de revocación, dos cookies separadas, headers, rechazo de resultado incoherente y redacción/serialize. Hashes Git de archivos nuevos y dependencias probadas cotejados. Otras 4520 aserciones conservan evidencia histórica, total 4783 acumuladas; no corrida integral.

## Gates

- Front controller y bootstrap privado con configuración de servidor confiable; formularios GET no-store/preauth, integración SAPI con cookies separadas y sin salida previa, semántica HTTP correcta, localización y accesibilidad.
- Pruebas de framing, duplicados, TLS, proxy, PHP-FPM/Hostinger, buffering y timeouts; carga, fallos de red y pérdida de respuesta tras commit.
- MariaDB real, expiración exacta de sesión/cookie, recuperación de cookie inválida, inactividad, revocación y cuota de logout.
- Registro, verificación, reset, SMTP/outbox, OAuth/MFA y autorización persistente siguen pendientes. DT-045/047/048/049/050/051/052 abiertas. No desplegar.

## Actualización 0.17.0
IdentityForm describe respuestas GET HTML 200 con Content-Type UTF-8 y longitud en bytes, no-store y CSP form-action self; errores vacíos sin cookies. Los POST conservan IdentityResponse. No emite SAPI; 165 aserciones HTTP reejecutadas y 238 nuevas de formularios. Ver 29.

## Actualización 0.18.0
IdentityWire unifica descriptores GET/POST y mapea 401 interno a 400 sin modificar cabeceras. IdentityEmitter valida contexto limpio, nombres/controles y longitud antes de emitir; no agrega Content-Length a 204 y preserva cookies separadas. Smoke SAPI con respuestas sintéticas, no reejecutada suite anterior. Ver 30.

## Actualización 0.20.0
Factory privado prepara IdentityHttp, pero no emite respuestas ni traduce fallos de arranque. Entrypoint futuro debe bloquear ante error de configuración antes de operación, con respuesta genérica y sin trazas sensibles. Sin nuevas pruebas HTTP.

## Actualización 0.21.0
La composición mediante IdentityBootstrap ejecuta IdentityHttp y genera descriptores reales de login/logout, con persistencia de sesión simulada. Se comprobó ausencia de cookies ante errores y dos cookies en éxito. Sin nueva emisión SAPI o tráfico HTTP de red.

## Actualización 0.22.0
Smoke por loopback verifica no-store, ausencia de cookies en error y dos Set-Cookie independientes en 204 sin Content-Length ni cuerpo, con descriptores reales. No acredita efectos de compresión, buffering o proxy de producción.

## Actualización 0.23.0
Sin cambios al descriptor de respuesta. Aprovisionamiento CLI no emite cookies ni respuesta HTTP de identidad. Los 13 escenarios de laboratorio se reejecutaron correctamente.

## Actualización 0.24.0
El bloqueo de release emite directamente 503 vacío y cabeceras defensivas, sin invocar IdentityResponse. No altera la semántica de las respuestas del router de identidad. PHP -S probado, Apache/FPM no.

## Actualización 0.25.0
IdentityEntry devuelve IdentityWire para rechazo o despacho; no emite por sí misma. Integración con emisor real pendiente.

## Actualización 0.26.0
Sin cambios de descriptores o semántica HTTP. La nueva auditoría opera únicamente desde CLI; no se incorpora a las respuestas ni revela diagnósticos de base de datos.

## Actualización 0.27.0
Sin cambios a descriptores de respuesta HTTP. Auditoría de metadatos es CLI independiente; no expone diagnósticos PDO a usuarios.

## Actualización 0.28.0
Sin cambios a respuestas HTTP. Auditoría de integridad exclusivamente CLI; no se exponen detalles de ledger o de conexión.

## Actualización 0.29.0
Sin cambios en respuestas HTTP; auditor exclusivamente CLI. No revelar grants, verificadores ni diagnósticos PDO en respuestas.

## Actualización 0.30.0
Sin cambios a respuestas HTTP. Laboratorio MariaDB ejercita persistencia directamente, no emite cookies ni respuestas.

## Actualización 0.32.0
Sin cambios al contrato HTTP de identidad; el piloto no emite cookies.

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
