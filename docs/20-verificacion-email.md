# 20 — Verificación de correo electrónico

## 2026-12-16 — entrega de identidad y activación segura

El flujo de correo de laboratorio consume la prueba mediante `PdoIdentityMailActivation`: la contraseña elegida por el titular y la marca de verificación se escriben conjuntamente bajo lock de cuenta, sólo con token VERIFY_EMAIL no revocado, no consumido y vigente asociado al digest de la dirección de outbox. Reenvío rota tras 60 s, código 24 h. Sin sesión automática. El verificador histórico sin contraseña se conserva para fixtures, no es el montaje de esta ruta. Pendientes concurrencia de alta abandonada, cambio de email y entrega real. Ver [91](91-entrega-identidad.md).

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.8.0: servicio interno y adaptador PDO experimental. Sin integración con alta pública, correo, sesión o recuperación. No desplegar.

## Contrato
EmailVerification::issue acepta ID de usuario hex minúsculo de 32 caracteres. Genera token CSPRNG de 32 bytes codificado como 64 caracteres hex, calcula digest SHA-256 binario, solicita emisión al store y sólo retorna bearer tras confirmación del store. Si no elegible, retorna null. El bearer sólo puede pasar a un componente confiable de entrega, nunca a una respuesta HTTP, analítica, logs ni historial de soporte. No entregar a quien conozca un ID. Consume valida formato antes de acceder al store y pasa sólo digest. No concede sesión ni publicación. El store no es mecanismo de autenticación del solicitante.

## Persistencia experimental
PdoEmailVerificationStore requiere PDO MySQL dedicado con excepciones, prepared nativos y sin persistencia; usa 001 intacta. Exige autocommit y no participa en transacción ajena. Todas las mutaciones de verificación bloquean primero fila de usuario con SELECT FOR UPDATE, exigiendo ACTIVE y email_verified_at NULL.
Emisión:
1. Bloquear y comprobar usuario elegible.
2. Revocar tokens VERIFY_EMAIL pendientes del mismo usuario; no tocar RESET_PASSWORD.
3. Insertar digest BINARY(32), propósito, created_at y expires_at=UTC_TIMESTAMP(6)+INTERVAL 24 HOUR. TTL inicial provisional.
4. Confirmar una fila insertada y commit.

Consumo:
1. Resolver user_id por digest y propósito. La lectura inicial no autoriza; las condiciones se revalidan en las escrituras.
2. Bloquear usuario y comprobar elegibilidad.
3. Reclamar exactamente una fila por digest, user_id, propósito, consumed_at NULL, revoked_at NULL y expires_at>UTC_TIMESTAMP(6). El instante de expiración es excluyente.
4. Marcar email_verified_at sólo si cuenta activa y todavía no verificada; exigir una fila.
5. Revocar otras concesiones VERIFY_EMAIL pendientes y confirmar transacción.
6. Retornar false para token no elegible, sin modificar cuenta; fallo de consulta o commit produce excepción genérica, intenta rollback y requiere descartar conexión. Commit ambiguo no implica rollback confirmado ni permite retry ciego.

Todas las rutas que cambien email, estado o tokens deberán compartir el orden de locks y las invariantes. 001 no guarda versión/dirección asociada al token: no implementar cambio de email hasta extender el contrato y revocar atómicamente, vinculando token con dirección/version. Las lecturas y las actualizaciones concurrentes requieren validación real con InnoDB. El código no acredita entrega ni identidad hasta que el flujo completo sea aceptado.

## Entrega futura, no implementada
- Integrar registro y emisión con outbox transaccional revisado. Guardar sólo digest en identidad; si un job debe almacenar bearer para entregar, cifrar payload temporal con clave externa, AEAD, acceso mínimo, expiración y purga. No guardar texto plano. Coordinar clave/rotación con backups.
- Envíos/reenvíos autorizados, límites por cuenta, IP y destino, enfriamiento y cuotas de correo. No revocar/emitir ilimitadamente ni permitir spam o bloqueo de verificación ajena. Respuestas públicas uniformes y estrategia de timing. Deduplicar jobs, cancelar obsoletos y revalidar estado/TTL antes del envío; SMTP no garantiza exactly-once.
- Enlace HTTPS con host canónico; no confiar en Host, sin contenido de terceros, no referrer ni cache. No consumir por GET o previsualizadores. Confirmación explícita mediante POST; diseñar handoff sin bearer en logs, URLs limpias, CSRF y cookies seguras según transporte. No usar el token como sesión.
- Plantillas y errores ES/EN/PT, aviso de expiración y reenvío seguro; entregar sólo a dirección vinculada. No usar verificación para marketing ni Remember.
- Recuperación RESET_PASSWORD, sesión/login, MFA y OAuth son otros flujos, aún pendientes.

## QA
68 aserciones nuevas en PHP 8.4.24: formato y digest, llamadas y predicados SQL, emisión/consumo con fixtures, casos de no elegibilidad, fallo en cada consulta, filas inesperadas, commit, begin y transacción ajena. Fake PDO no ejecuta SQL ni simula verdaderamente concurrencia o rollback. 191 aserciones de registro reejecutadas, 259 aprobadas ahora; 2.202 históricas de otras suites, 2.461 acumuladas. Lint y hashes cotejados. No driver PDO MySQL ni MariaDB local.

Pendiente laboratorio real: 001 validada, cuenta runtime con permisos mínimos; dos conexiones consumiendo el mismo token, consumo vs reenvío, reenvíos simultáneos, expiración exacta, token revocado/consumido y propósito equivocado, cuenta suspendida, fallo en cada sentencia y rollback durable, commit ambiguo, cambios de dirección y revocación. Comprobar reloj DB, InnoDB, locks/deadlocks, errores genéricos y ausencia de secretos. Posteriormente pruebas SMTP/outbox, HTTP, rate limits, antienumeración, navegación y scanner de correo. DT-026/031/033/034 abiertos.

## QA complementario 0.8.0 — 2026-12-06
Se conserva la vigencia provisional de 24 h del código publicado. Se verificaron los blobs de la versión remota y se reejecutaron sus 68 aserciones de verificación y 191 de registro; luego se agregaron cinco aserciones para commit incierto durante consumo e identificador inválido sin acceso al store. Suite final: 73 + 191 = 264 comprobaciones ejecutadas y aprobadas con PHP 8.4.24; 2.202 de otras suites son evidencia histórica (2.466 acumuladas). Sin DB real ni cierre de DT-026/031/033/034. No desplegable.

## Actualización 0.9.0
Verificación permanece separada del login. PasswordSession sólo admite cuentas activas con email verificado y contraseña válida; el token VERIFY_EMAIL no se usa como sesión ni inicia sesión automáticamente. TTL de verificación permanece 24 h. SMTP/outbox, reenvío público y pruebas reales siguen pendientes; no se reejecutó la suite de verificación.

## Actualización 0.10.0
RESET_PASSWORD es propósito independiente y TTL inicial 30 min; VERIFY_EMAIL mantiene 24 h. El nuevo flujo sólo revoca tokens de su propósito. El cambio de email y su vinculación/versionado continúan pendientes, así como entrega y reenvío limitados.

## Actualización 0.11.0
El bloque de email de invitación y calendarios es distinto de VERIFY_EMAIL. No incluir calendario ni tarjetas en mensajes de seguridad, ni reutilizar tokens. La entrega segura de verificación sigue pendiente; este incremento no ejecutó SMTP ni outbox.

## Actualización 0.12.0
AuthThrottle define verify_issue (global/IP/cuenta normalizada) y verify_consume (global/IP, sin usar bearer como identificador). Aplicar antes de emisión/consulta y cualquier coste de entrega. Aún no integrado; falta lookup de destino confiable, cuotas SMTP, reenvío y pruebas HTTP/DB. No exponer si existe cuenta ni el motivo de cuota.

## Actualización 0.13.0
Las acciones verify_issue y verify_consume disponen de scope CSRF preauth; el GET del enlace de correo no consume. El POST debe validar cookie, token CSRF, origen y cuota antes de llamar al servicio; el token VERIFY_EMAIL sigue separado, no sustituye CSRF. Falta integración y entrega.

## Actualización 0.14.0
Sin cambios al ciclo de verificación. El gateway no integra verify_issue ni verify_consume: siguen pendientes caller protegido por preauth/CSRF/cuotas, entrega y pruebas de MariaDB.

## Actualización 0.15.0
El parser de esta versión sólo reconoce login/logout. No habilita emisión o consumo de VERIFY_EMAIL; sus rutas futuras deberán validar contexto, cuerpo, CSRF y cuotas, y no exponer bearer.

## Actualización 0.16.0
Sin cambios al flujo de verificación. No existe endpoint público de emisión/consumo ni entrega de correo. La futura integración deberá utilizar lectura acotada, controles de origen/CSRF, cuota y respuestas uniformes.

## Actualización 0.17.0
Los formularios GET de login/logout no consumen tokens de verificación ni envían correos. El futuro formulario de confirmación debe preservar el contrato de GET sin consumo, POST explícito, preauth y cuotas, sin exponer bearer en logs o HTML público.

## Actualización 0.18.0
No se agregaron rutas de verificación ni entrega. No dirigir tokens de correo al router de login/logout ni ampliar su lista de rutas sin revisar el contrato.

## Actualización 0.20.0
Sin cambios a emisión/consumo de token ni correo. Claves de identidad no se reutilizan para cifrar outbox, firmar enlaces ni autenticar SMTP. Verify necesita integración propia.

## Actualización 0.21.0
No se añadió carga o ejecución del servicio de verificación ni entrega de correo. El bootstrap de login/logout conserva ámbito separado; no reutilizar sus claves para entrega de tokens.

## Actualización 0.22.0
Sin cambios a emisión/consumo de tokens o SMTP. El smoke no envía correos ni prueba verificación de identidad.

## Actualización 0.23.0
No genera claves de correo ni emite tokens de verificación. Mantener entrega y outbox separados.

## Actualización 0.24.0
Sin ruta de verificación o envío. Entrada bloqueada no consume tokens ni despacha correo.

## Actualización 0.25.0
Sin rutas de verificación ni envío de correo. No ampliar el gate de login/logout sin contrato específico.

## Actualización 0.26.0
Se comprueba topología de PK de identity_tokens y FK a users; no propósito, expiración, consumo atómico ni índices no únicos. Verificación y entrega real siguen pendientes.

## Actualización 0.27.0
Se comprueba forma de token_digest BINARY(32), propósito ENUM y timestamps de identity_tokens; no se acredita CHECK de expiración, consumo atómico ni entrega.

## Actualización 0.28.0
Auditor exige CHECK expires_at > created_at en identity_tokens. No prueba enforcement, consumo, expiración efectiva o entrega de correo.

## Actualización 0.29.0
La cuenta candidata de login/logout no accede a identity_tokens ni actualiza users. Verificación requiere contrato propio de permisos, pruebas transaccionales y entrega de correo.

## Actualización 0.30.0
La cuenta de prueba se siembra ya verificada exclusivamente en laboratorio. No se valida emisión/consumo de tokens ni SMTP.

## Actualización 0.32.0
Sin cambios a verificación o SMTP. El prototipo no envía mensajes.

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


## Estado transversal 0.61.0
Escala, rotación, alineación y distribución experimental por pivotes en Studio; ver documentos 66–68. Sin cambios al contrato de este documento. QA integral, 38 bases y aprobación artística pendientes. NO-GO.


## Estado transversal 0.62.0
Studio experimental: transformaciones, distribución de pivotes, imán grupal y runner; ver 66–69. Sin cambios en el contrato de este documento; QA integral, 38 bases, aprobación artística y gates de lanzamiento pendientes. NO-GO.


## Estado del organizador — v0.62.0 (QA)
RSVP, cronograma y wishlist: núcleos PHP aislados, 49 comprobaciones aprobadas con PHP 8.4.24 y blobs cotejados. Ver [31-panel-organizador.md](31-panel-organizador.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No se modifica el contrato de este documento ni se habilita publicación, persistencia, autorización o correo. Gates pendientes; NO-GO.


## Estado vigente del organizador — v0.62.0
Autorización de propietario y composición interna del dashboard; 120 comprobaciones PHP aisladas aprobadas. Consultar el estado vigente y sus límites en [31-panel-organizador.md](31-panel-organizador.md), [10-qa-operaciones.md](10-qa-operaciones.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). Los contratos de este documento se conservan. No se habilitan rutas, DB ni SMTP. NO-GO.


## Requisito transversal vigente — PHP 8.5
PHP 8.5.x de 64 bits es obligatorio en desarrollo, QA y producción. Runner y preflight lo exigen; 10 pruebas de política aprobadas en PHP 8.4.24, evidencia histórica, no certificación 8.5. Ver [10-qa-operaciones.md](10-qa-operaciones.md), [14-hostinger.md](14-hostinger.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No cambia el contrato funcional ni acredita despliegue. NO-GO.

## Evidencia SQL de verificación — 2026-12-15

En el laboratorio real de ciclo de cuenta (CI 49462508319), cuenta no verificada no puede iniciar sesión ni pedir reset; token caducado y token anterior tras reemisión se rechazan; consumo único verifica la cuenta, sin verificar otra cuenta. No se envía correo, no se prueba proveedor ni se habilita endpoint público. Ver [42](42-laboratorio-mariadb.md).

## Autocommit y grants de verificación — 2026-12-15

PdoEmailVerificationStore exige @@autocommit=1 y transacción propia para emisión y consumo, con rechazo sin escritura bajo conexión mal configurada. CI 49583844897: 77 checks con PDO guionado y 39 ciclo real (incluye alta/reset/sesión y verificación; 39 no exclusivamente de verificación). 4081b9a crea cuenta SQL separada por columnas para emisión/consumo, sin acceso a hash/email ni sessions, y sin UPDATE de purpose. La cuenta tiene acceso a columnas de identity_tokens comunes a otros propósitos: no es RLS, las condiciones VERIFY_EMAIL de aplicación siguen obligatorias. 49584228054 confirma 29 aserciones del ejercicio combinado de alta/verify con cuentas separadas; no acredita entrega SMTP, cambio de email ni concurrencia exhaustiva.

## Auditoría de cuenta verify — 2026-12-15

PdoSchemaSecurity::columnRole comprueba contrato verify y rechaza fixture. CI 49600333800: 55 aserciones combinadas signup/verify/reset. Separación de reset/verify; ambos comparten identity_tokens y grants no restringen propósito por fila/valor. No acredita entrega ni cambio de correo.
