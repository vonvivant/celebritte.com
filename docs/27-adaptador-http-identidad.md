# 27 — Adaptador de entrada HTTP de identidad

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.15.0: parser estricto y contrato de dispatch. No hay front controller, rutas públicas activas, emisión de respuesta HTTP ni despliegue.

## Contexto y rutas

IdentityPost::parse recibe variables de servidor confiables y cuerpo crudo previamente acotado. No construir el contexto desde datos del cliente ni usar directamente mapas de parámetros que colapsen duplicados. El bootstrap futuro debe leer php://input con límite de 8192 bytes más un byte de detección, validar límites de request en infraestructura antes de PHP y no registrar cuerpo, cookies, contraseñas ni CSRF.

Modo directo únicamente: HTTPS debe ser exactamente "on", HTTP_HOST exactamente "celebritte.com", REMOTE_ADDR una IP válida. Rechaza presencia de Forwarded, X-Forwarded-*, X-Real-IP, override de método, Transfer-Encoding o Content-Encoding representados en variables de servidor. El parser no puede certificar que PHP/FPM o un proxy no colapsaron cabeceras duplicadas o transformaron la solicitud. Validar framing, duplicados, normalización y confianza de variables en servidor real. No habilitar detrás de proxy hasta definir y probar un contrato explícito.

Rutas exactas POST /auth/login y /auth/logout, sin query, alias, ruta codificada ni barras adicionales. Content-Type exactamente application/x-www-form-urlencoded, sin parámetros en este incremento. Content-Length obligatorio, decimal canónico, sin signo ni ceros iniciales salvo cero, coherente con longitud real y máximo 8192 bytes. Compatibilidad real del navegador y hosting pendiente.

## Formulario y cabeceras

Login exige exactamente email (254 bytes), password (1024 bytes), csrf (85 bytes). Logout sólo csrf (85 bytes). Nombres literales; rechaza campos inesperados, duplicados, notación array, segmentos sin igual, escapes porcentuales inválidos y NUL tras decodificación. Decodificación URL-encoded una sola vez; validación de credenciales y token corresponde a servicios posteriores. Origin, Sec-Fetch-Site y Cookie tienen límites de 256, 32 y 8192 bytes y no admiten controles ni comas. La ausencia de esas cabeceras puede pasar el parser; el gateway valida su obligatoriedad y significado antes de operar. No confundir parseo correcto con autenticación o autorización.

IdentityPost::dispatch entrega la acción y los campos a IdentityGateway, que conserva controles de origen, CSRF, cookies, cuota y credenciales, o revocación al cerrar sesión. No se probó dispatch en la nueva suite. El objeto redacta sus datos al usar var_dump y bloquea serialize; no garantiza protección frente a reflexión, var_export o procesos con permisos.

## Resultados de rechazo

| Status interno | Motivo |
|---|---|
| 400 | Contexto, cabeceras, longitud o formulario inválidos |
| 403 | HTTPS/host no admitido |
| 404 | Ruta no reconocida |
| 405 | Método distinto de POST |
| 411 | Content-Length ausente |
| 413 | Cuerpo demasiado grande |
| 415 | Content-Type no admitido |

RequestRejected utiliza mensaje fijo sin valores de entrada. El adaptador futuro debe traducir status a respuesta segura (incluido Allow en 405), no-store, mensajes ES/EN/PT, cabeceras defensivas y Set-Cookie separados. No se emiten headers aún. Sin GET de mutación, sin endpoint público ni fallback permisivo.

## QA y pendientes

PHP CLI 8.4.24: lint de IdentityPost.php y tests/identity_post.php; 98 aserciones nuevas aprobadas con fixtures de variables de servidor. Casos de rutas, método, host/TLS, forwarding, override, longitud, tipo, IP, cabeceras, formulario, límites, redacción y bloqueo de serialize. Hashes de ambos PHP cotejados con árbol remoto. Suite anterior de 4.520 aserciones conserva evidencia histórica y no fue reejecutada; total acumulado 4.618, no corrida integral.

Pendientes: ejecutar dispatch con gateway y stores de laboratorio, bootstrap privado, lectura acotada real y emisión segura de respuesta, formularios GET no mutantes y CSRF, pruebas de parser HTTP/proxy/FPM/TLS/navegador, carga y antienumeración, compatibilidad Hostinger, MariaDB real, registro/verify/reset, idle, revocación y OAuth/MFA. DT-045/047/048/049/050 abiertas. No desplegar.

## Actualización 0.16.0
Se implementó lectura acotada (8193 bytes) de stream bloqueante confiable, dispatch a gateway y descriptor de respuesta. Las 98 aserciones previas del parser fueron reejecutadas; se agregaron 165 de integración/response. No se probó SAPI, tráfico HTTP, navegador o infraestructura. Ver 28.

## Actualización 0.17.0
IdentityForm agrega descriptor GET para las rutas exactas /auth/login y /auth/logout, sin cuerpo declarado, contexto directo y selección de idioma confiable. IdentityPost mantiene parser POST intacto. Router debe comprobar cuerpo real GET, framing y Allow GET, POST para rutas compartidas; no exponer aún.

## Actualización 0.18.0
Router limita rutas exactas y métodos GET/POST, exige HTTPS/host y rechaza cuerpo real de GET mediante lectura de un byte. POST delega al parser previo. No acredita parsing de red o cabeceras duplicadas; no reejecutada suite parser.

## Actualización 0.20.0
Bootstrap no lee variables de servidor ni cuerpo; parser previo intacto. Entrypoint de laboratorio y luego runtime deben suministrar contexto confiable y bloquear ante error de configuración. No prueba HTTP nueva.

## Actualización 0.21.0
IdentityPost se carga mediante lista fija y se ejecuta en el recorrido con streams sintéticos. No se probó parsing HTTP de red, duplicados colapsados por servidor, proxy ni PHP-FPM.

## Actualización 0.22.0
Parser recibe variables de PHP -S y cuerpo real de php://input, no contexto enteramente fabricado; HTTPS se inyecta sólo en fixture. Rechazos de Host, ruta, método y cookie duplicada verificados. No acredita parsing de red ambiguo, proxy ni FPM.

## Actualización 0.23.0
No hay nuevas rutas ni cambios de parser. El script de aprovisionamiento rechaza SAPI no CLI. Prueba HTTP anterior reejecutada, sin TLS real.

## Actualización 0.24.0
El nuevo index no procesa formularios ni rutas de identidad. La reescritura Apache es candidata; el smoke local usa router explícito y no valida framing o cabeceras reales.

## Actualización 0.25.0
Prevalidación directa de contexto antes de factory; parser de cuerpo, cabeceras, origen y CSRF sigue siendo obligatorio. No valida framing de red.

## Actualización 0.26.0
Sin cambios de parser, routes o cuerpo. Auditoría de metadatos CLI no se expone por HTTP; entrada pública continúa bloqueada.

## Actualización 0.27.0
Sin cambios de parser, entradas o rutas HTTP. Herramienta de columnas exclusivamente CLI; no se exponen detalles de metadatos al cliente.

## Actualización 0.28.0
Sin cambios de parser o rutas. Auditoría de integridad exclusivamente CLI; no exponer errores de metadatos por HTTP.

## Actualización 0.29.0
Sin cambios a parser o rutas. Auditor exclusivamente CLI; nunca exponer SHOW GRANTS ni sus errores por HTTP.

## Actualización 0.30.0
Sin cambios de parser o rutas. Laboratorio CLI mutante exclusivamente aislado, sin entrada HTTP.

## Actualización 0.32.0
Sin cambios al parser HTTP ni sus pruebas.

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
