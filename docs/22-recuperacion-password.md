# 22 — Recuperación de contraseñas y revocación global

## 2026-12-16 — entrega de identidad y activación segura

La solicitud de recuperación en laboratorio encola RESET_PASSWORD de 30 minutos sólo para usuario activo, verificado y con password local. La respuesta no confirma existencia; el POST de consumo sigue usando PdoPasswordResetStore y revoca todas las sesiones de la cuenta. No recupera federados sin password. El worker valida el digest de correo antes de entregar; el consumo histórico no implementa cambio de correo, que sigue bloqueado. Ver [91](91-entrega-identidad.md).

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.10.0: servicio interno y adaptador PDO experimental. Sin entrega, HTTP ni prueba real de MariaDB. No desplegar.

## Contrato
PasswordReset::issue recibe identificador de cuenta confiable, hex minúscula de 32 caracteres. No es autorización por conocer ID. Genera bearer de 256 bits, guarda digest SHA-256 binario a través del puerto PasswordResetStore y sólo devuelve bearer para entrega interna confiable si la emisión se confirma. Nunca retornar al solicitante público, registrar ni persistir en claro. Cuenta elegible: ACTIVE, email verificado y contraseña local no nula. Las cuentas sólo OAuth no adquieren contraseña por este mecanismo.

PasswordReset::consume rechaza formato inválido antes de Argon2id. Hashea la nueva contraseña con Credentials fuera de transacción, incluso si el token de formato válido no existe; por ello el rate limiter y presupuestos de costo deben preceder la llamada. No auto-login, no cambio de roles, no publicación. No reutilizar token de verificación ni sesión.

## Adaptador PDO
Conexión MySQL dedicada de runtime, exceptions, native prepares, no persistente, autocommit, sin transacción ajena. Requiere 001 aceptada.
Emisión: bloquear cuenta elegible con SELECT FOR UPDATE; revocar tokens RESET_PASSWORD pendientes; insertar digest y TTL de 30 min según UTC de DB; confirmar una fila y commit.
Consumo:
1. Resolver user_id por digest y propósito; lookup no autoriza.
2. Bloquear usuario elegible con el mismo orden usado en emisión de sesiones.
3. Reclamar exactamente un token del usuario/propósito, no consumido ni revocado, expires_at estrictamente posterior a UTC_TIMESTAMP(6).
4. Cambiar hash de contraseña, exigir una fila afectada.
5. Revocar todas las sesiones no revocadas del mismo usuario, incluidas expiradas; revocar restantes tokens RESET_PASSWORD pendientes.
6. Confirmar commit antes de informar éxito. Si no elegible o claim sin fila, false. Excepción: intentar rollback propio y emitir error genérico sin detalle SQL; descartar conexión y reconciliar commit incierto sin retry ciego.

No toca VERIFY_EMAIL ni grants de invitados. No introduce DDL ni cambia TTL de verificación (24 h) o sesión absoluta (12 h). El login anterior revalida hash bajo bloqueo de usuario; el reset emplea el mismo bloqueo. Debe probarse con motor real que una emisión anterior al reset queda revocada y una emisión con hash anterior posterior al reset se deniega. Una sesión ya resuelta no garantiza autorización posterior: verificar identidad y permisos en la operación protegida. Suspensión/reactivación, cambio de email, modificación autenticada de contraseña, recuperación de MFA y revocación global administrativa aún no implementadas.

## Entrega y exposición futura
El endpoint público deberá responder de forma uniforme ante cuenta ausente/no elegible, aplicar cuotas por destino/cuenta/IP/contexto antes de hashing o emisión, limitar reenvío y proteger contra bloqueo malicioso de tokens. El lookup debe resolver cuenta de forma confiable. Entrega HTTPS al buzón verificado con outbox revisado, cifrado autenticado de payload temporal si hace falta persistir bearer, revalidación de expiración, purga, dedupe y notificación del cambio al usuario. Nunca enviar contraseña ni reutilizar tokens. No consumir por GET o preview de correo; POST explícito, CSRF según transporte, host canónico, no-store/no-referrer, sin terceros ni bearer en logs/analytics. ES/EN/PT y respuestas genéricas. No conceder sesión automática. Sin bypass de MFA.

## QA y bloqueantes
PHP CLI 8.4.24: lint de 3 PHP nuevos y Credentials; 73 aserciones aprobadas con store y PDO simulado. Incluye generación/digest, validación, hash, predicados y orden SQL, fallos en las 3 consultas de emisión y 6 de consumo, begin/autocommit, transacción ajena, fallo de commit, cambio no confirmado y rollback solicitado. Blobs cotejados con archivos locales probados. Las 2.491 aserciones previas son históricas, total 2.564 acumuladas; no corrida integral. No se ejecutó SQL en MariaDB.

Antes de abrir: probar 001 real y permisos; expiración exacta, token usado/revocado/incorrecto, aislamiento de propósito y usuario, reenvío y consumo simultáneos con dos conexiones, login versus reset, todos los tokens/sesiones revocados y ningún cambio parcial al fallar cualquier escritura, suspensión y reactivación, cambio de correo y commit ambiguo. Probar que revocación de sesiones no se elude mediante autorización cacheada. Pruebas de entrega y HTTP, abuse/rate limits, antienumeración, recuperación de MFA y alertas. DT-026/033/035/036/037/038/039 siguen abiertas.

## Actualización 0.11.0
Las invitaciones por correo y el calendario no comparten flujo ni token RESET_PASSWORD. No exponer tokens de recuperación en tarjeta, QR, URL pública ni meta tags. La cola de recuperación, rate limit y SMTP siguen pendientes. No se modificó ni reejecutó la suite de reset.

## Actualización 0.12.0
AuthThrottle define reset_request (global/IP/cuenta) y reset_consume (global/IP). Invocar antes de lookup y hashing de nueva contraseña incluso si token de formato válido no existe; no usar token como bucket. Aún sin caller HTTP, entrega, cuotas SMTP, notificación ni DB real. No declarar fuerza bruta resuelta. Ver 24.

## Actualización 0.13.0
reset_request y reset_consume tienen scopes CSRF preauth separados; GET de enlace nunca muta. POST exige cookie, CSRF, origen y cuota antes de coste de hash; no reutilizar bearer RESET_PASSWORD como CSRF o sesión. No hay entrega ni endpoints reales.

## Actualización 0.14.0
Sin modificación de recuperación ni revocación por reset. Gateway no integra reset_request/reset_consume; deben usar CSRF preauth, cuota antes de lookup/Argon2id, entrega autorizada y no auto-login.

## Actualización 0.15.0
El adaptador no admite reset_request ni reset_consume; sus contratos de parsing, CSRF, cuotas y entrega siguen pendientes. No modifica recuperación ni revocación global al reset.

## Actualización 0.16.0
Sin cambios al reset. La integración de login/logout no habilita recuperación pública. El futuro adaptador reset requiere cuota previa a lookup/Argon2id, CSRF, entrega autorizada, revocación confirmada y respuesta sin sesión automática.

## Actualización 0.17.0
Sin cambios al reset. Los formularios de recuperación deberán ser específicos, con contexto confiable, cuota previa a hashing, CSRF y consumo explícito POST; no iniciar sesión automáticamente. Entrega y HTTP real pendientes.

## Actualización 0.18.0
Sin cambios al reset ni sus tokens. Router de identidad aún no admite rutas de recuperación; integrar CSRF, cuotas y revocación transaccional antes de exposición.

## Actualización 0.20.0
Sin cambios a recuperación. El hash señuelo de login no es credencial de reset; mantener flujos, cuotas y secretos separados. Reset HTTP/SMTP pendientes.

## Actualización 0.21.0
Sin cambios al servicio de recuperación ni a su entrega. El cargador sólo ensambla login/logout; reset requiere integración específica y pruebas transaccionales reales.

## Actualización 0.22.0
Sin cambios a reset; no se ejecutó su suite ni se habilitaron rutas de recuperación. Entrega y revocación transaccional real pendientes.

## Actualización 0.23.0
Sin cambios a recuperación. Aprovisionar claves no es restablecer contraseñas ni recuperar cuotas o sesiones. Sin SMTP.

## Actualización 0.24.0
Sin cambios a reset; entrada bloqueada no consume tokens ni altera contraseñas o sesiones.

## Actualización 0.25.0
Sin cambios a reset o entrega; rutas de recuperación no admitidas por la frontera actual.

## Actualización 0.26.0
Auditoría parcial de identity_tokens no acredita consumo de reset, revocación, integridad de datos ni expiración. Sin cambios de recuperación.

## Actualización 0.27.0
Auditoría verifica formas de columnas e índice de identity_tokens; no valida consumo, expiración, revocación ni transacciones de reset. Sin cambios al servicio.

## Actualización 0.28.0
CHECK de identity_tokens auditado con fixture; no acredita consumo de reset, revocación o expiración real. Sin cambios a recuperación.

## Actualización 0.29.0
Contrato de login/logout no habilita reset; recuperación necesita permisos explícitos propios sobre users, identity_tokens y sessions. No ampliar grants sin revisar y probar.

## Actualización 0.30.0
Sin cambios a reset; el ensayo de sesiones no prueba recuperación, consumo de tokens o revocación de todas las sesiones.

## Actualización 0.32.0
Sin cambios a recuperación de contraseña o entrega de tokens.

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

## Evidencia SQL de recuperación — 2026-12-15

CI 49462508319, identity-lifecycle-db-lab: tokens de reset caducados, revocados por reemisión, consumo único y separación VERIFY_EMAIL; cambio de contraseña revoca dos sesiones de A sin afectar B, impide emitir con hash antiguo y permite nuevo login sólo con nueva contraseña. PHP 8.5.13/MariaDB 11.4.14 reales, 31 aserciones del ciclo completo. No se prueba entrega real, HTTP con DB ni carrera simultánea. Ver [42](42-laboratorio-mariadb.md).

## Cuenta reset restringida — 2026-12-15

CI 49600333800: ejercicio conjunto signup/verify/reset 55 aserciones (26 nuevas). Reset cuenta distinta, SELECT id/state/email_verified_at/password_hash y UPDATE password_hash, columnas de identity_tokens para emitir/consumir/revocar, SELECT user_id/revoked_at y UPDATE revoked_at de sessions. No lee email ni crea sesiones. Comprueba reenvío, consumo único, nueva contraseña y revocación propia sin afectar otra cuenta. Auditor rechaza fixture amplia. Pendiente entrega pública, concurrencia ampliada y hosting; no RLS.
