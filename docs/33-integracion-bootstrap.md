# 33 — Carga reproducible e integración del bootstrap

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.21.0: carga fija y composición de identidad ejecutada en CLI. Sin front controller, HTTP de red nuevo, persistencia de sesiones real ni despliegue.

## Carga de declaraciones

El código confiable puede cargar src/identity-runtime.php mediante require_once. El archivo declara una lista fija y ordenada de 16 archivos del ámbito de login/logout. Algunas declaraciones agrupan interfaces y clases, por lo que no se usa un autoload basado en nombre de clase. No recibe rutas del cliente, no abre conexiones, no carga secretos ni despacha HTTP. No es un punto de entrada público ni un cargador general de toda la aplicación. Mantener el código y tests fuera de webroot. No mezclar versiones de archivos o redefiniciones de símbolos en el mismo proceso.

IdentityBootstrap::assemble recibe IdentityConfig y PasswordSessionStore explícito; utiliza SessionTransport, AuthThrottle, FileRateLimitStore, PasswordSession, IdentityGateway, IdentityHttp e IdentityRouter reales. En runtime sólo production() debe crear el store PDO dedicado a partir de DatabaseConfig; no adoptar la inyección de un doble ni fallback cuando falte el driver o falle conexión. El futuro entrypoint debe manejar errores de arranque sin secretos y sin reintentos ciegos.

## Carga privada del organizador

src/organizer-runtime.php declara de forma fija el grafo de identidad y organizador. OrganizerBootstrap::production compone adaptadores PDO, router, transporte y cuota con configuración explícita; sin dispatch automático ni montaje en public/index.php. No confundir método de composición con aprobación de producción. El ejercicio de [42](42-laboratorio-mariadb.md) usa las declaraciones y adaptadores en DB aislada, aún sin ejecución SQL.

## Protección de depuración

IdentityRouter añade __debugInfo redactado y __serialize que rechaza serialización. Su grafo incluye claves HMAC, hash señuelo, configuración y stores; nunca volcarlo en logs o soporte. El control no acredita que todas las dependencias sean seguras si se inspeccionan directamente y no protege reflexión, var_export o memoria. Mantener DT-046 abierta, revisar objetos sensibles de forma independiente y argumentos de excepciones, display_errors, logs y telemetría. El comentario de PdoPasswordSessionStore distingue persistencia de transporte HTTP ya preparado. No se cambió su SQL.

## Evidencia reproducible

PHP CLI 8.4.24. Ejecutar php tests/identity_bootstrap.php y php tests/identity_config.php. Se reconstruyeron archivos del remoto con hashes Git cotejados; lint de los 19 archivos PHP del conjunto local aprobado. 23 aserciones nuevas y 50 regresiones aprobadas (73 en esta intervención). Las restantes 5.143 aserciones son históricas no reejecutadas; total acumulado 5.216, no corrida integral.

Pruebas:
- Carga repetida require_once sin salida, interfaces y clases declaradas.
- Archivos de configuración temporales, claves aleatorias y hash Argon2id sintético.
- Formulario GET de login sin lookup ni cambio de cuotas; POST con CSRF inválido no llega a cuotas ni lookup.
- Estado de cuotas corrupto devuelve 503 sin consultar cuenta, sin cookie y sin alterar estado.
- POST de contraseña incorrecta devuelve 400; cuota real persistida antes de lookup; HMAC de cuenta normalizada cotejado, sin IP ni email crudos en estado.
- Ensamblar nuevamente con configuración y cuotas existentes; fallo simulado de emisión devuelve 503 sin cookie; login correcto emite sesión nueva y limpia preauth.
- GET de logout sin revocación, POST revoca en store simulado y devuelve dos cookies de limpieza.
- Redacción del router y bloqueo de serialización.
- Factory production sin PDO MySQL rechaza arranque sin fallback. El caso de driver ausente se omite explícitamente si PDO MySQL está instalado, sin intentar conexión.

Los componentes son reales excepto store de cuentas/sesiones, que reside en memoria. El contexto HTTPS y streams son sintéticos, no tráfico de red ni prueba de navegador. No hay conexión PDO real, ni validación MariaDB, TLS, PHP-FPM, Hostinger, carga o concurrencia de servidor. La reparación deliberada de quota.json corrupto en el test es sólo de fixture local; runtime no debe reparar o resetear cuotas automáticamente.

## Siguiente gate

Recorrido HTTP de laboratorio con componentes ensamblados y persistencia de sesión de laboratorio, aislado de runtime y sin exposición pública; luego entrypoint cerrado por defecto, provisionamiento reproducible, conexión MariaDB real, validación schema, TLS/Host/peer, PHP-FPM/Hostinger y navegador. Revisar ciclo de vida de sesión y redacción de todos los objetos. Registro, verificación, reset, outbox/SMTP, OAuth y MFA pendientes. DT-043/044/046/055/060/061 siguen abiertas. Panel organizador y prestaciones de lanzamiento sin cambios. No desplegar.

## Actualización 0.22.0
Avance: 13 escenarios HTTP de loopback con componentes ensamblados reales, PHP -S y emisión SAPI; TLS sintetizado exclusivamente en fixture, store de sesión secuencial ficticio. 23 regresiones bootstrap y 50 configuración aprobadas. No se introdujo front controller público ni se probó MariaDB. Ver 34.

## Actualización 0.23.0
Aprovisionador se carga de manera explícita por CLI, fuera de la lista de runtime. Bootstrap conserva factory PDO sin fallback; 23 aserciones de integración reejecutadas. Sin DB real.

## Actualización 0.24.0
El runtime fijo conserva su alcance de laboratorio; no se incluye desde public/index.php. No reejecutadas las suites de bootstrap en esta versión. Factory PDO y aceptación real pendientes.

## Actualización 0.25.0
IdentityEntry requiere carga explícita por futuro caller privado; lista de runtime previa intacta. No se reejecutó suite bootstrap.

## Actualización 0.26.0
Sin cambios al cargador fijo de identidad. El auditor se carga por separado, no se integra al runtime; pruebas de bootstrap anteriores no reejecutadas.

## Actualización 0.27.0
Sin cambios al cargador fijo, factory o pruebas previas. El auditor se carga por separado; ninguna integración nueva con persistencia real.

## Actualización 0.28.0
Sin cambios al cargador fijo ni factory. Auditor separado del runtime; pruebas anteriores no reejecutadas.

## Actualización 0.29.0
Sin cambios de cargador fijo o factory. Auditor separado, sin reejecución de pruebas de bootstrap ni persistencia real.

## Actualización 0.30.0
Laboratorio carga src/identity-runtime.php y usa servicio/adapter de sesión directamente; no prueba nuevo ensamblado con HTTP o factory de producción. Sin reejecución de suite anterior.

## Actualización 0.32.0
No se reejecutó integración de identidad; refinamiento sólo frontend.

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
