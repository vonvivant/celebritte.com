# 21 — Autenticación por contraseña y sesiones

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.9.0: servicio interno y adaptador PDO experimental. No desplegable ni endpoint público. Sin autenticación administrativa, OAuth, recuperación o transporte HTTP.

## Contrato y ciclo de sesión
PasswordSession usa PasswordSessionStore. El caller debe aplicar límites de cuerpo, cuotas, rate limiter y controles de abuso antes de Argon2id. Configurar dummy hash precomputado con los mismos parámetros actuales de Credentials, fuera del request; no generar por login ni usar un hash real de cliente. El servicio rechaza dummy hash que requiera rehash. Normaliza email mediante EmailKey y limita contraseña a 1024 bytes sin NUL; entradas sintácticamente inválidas se rechazan antes de consultar. La consulta candidate recupera sólo ID y hash de cuenta activa, verificada y con contraseña. Si no hay candidato o algoritmo es incorrecto, se compara contra el dummy hash y jamás se concede sesión. Una comparación dummy reduce diferencias obvias de costo; no garantiza timing uniforme, en especial con hashes antiguos, consultas y errores diferentes.

Verificar Argon2id fuera de transacción. Si contraseña coincide, generar 32 bytes CSPRNG codificados hex minúscula y persistir sólo digest SHA-256 binario. Retornar bearer únicamente al transporte confiable tras confirmación de persistencia. No retornar hash, PII o token en logs, URLs o respuestas de error. Cada login emite un token nuevo; no adopta un ID de sesión suministrado por cliente. No implementa rotación de una sesión previa ni invalidación de todas las anteriores.

## Adaptador PDO
Requiere 001 validada y conexión independiente de runtime con PDO MySQL, exceptions, native prepares, no persistente y autocommit. No operar dentro de transacción ajena.
- candidate: SELECT id,password_hash por email_key y estado elegible.
- issue: validar ID hex de 32 caracteres, digest de 32 bytes y algoritmo Argon2id. Abrir transacción propia. SELECT password_hash de cuenta activa verificada FOR UPDATE; comparar exacto con hash de snapshot mediante hash_equals. No emitir si cambió. Si elegible, INSERT sessions digest, user_id, UTC_TIMESTAMP(6) y expiración +12 horas. Confirmar fila y commit; ante error rollback si posible, excepción genérica, descartar conexión y reconciliar sin retry ciego.
- resolve: validar digest, SELECT JOIN sessions/users; exigir no revocado, expires_at estrictamente mayor que reloj DB, cuenta activa y verificada. Retornar sólo ID hex o null. No renovar TTL.
- logout/revoke: UPDATE revocación por digest si no revocado, idempotente. Error de DB no debe presentarse como revocación confirmada.

TTL absoluto inicial 12 h (provisional). No existe idle timeout, renovación, limpieza, límite de sesiones o control de dispositivos. Resolver sesión no equivale a autorización sobre workspace, evento, datos privados, pagos o administración. El snapshot no es garantía ante revocación concurrente; revalidar identidad y autorización en la operación protegida. Los futuros flujos de reset/cambio de contraseña, cambio de email, suspensión, eliminación/reactivación deben bloquear usuario y revocar sesiones atómicamente. No reactivar cuentas con sesiones anteriores aún válidas. Falta implementación de revocación global y prueba de carrera con emisión. No reutilizar este servicio para MFA admin.

## Transporte futuro
Cookie host-only con Secure, HttpOnly, SameSite adecuado, Path=/, sin Domain compartido y expiración no mayor que TTL; TLS, CSRF para mutaciones, logout POST, rotación tras login/elevación y manejo de sesión anterior. No poner bearer en localStorage ni URL. Respuesta genérica y localizada, no-store, rate limiting por cuenta/IP/contexto, auditoría redactada y mitigación de carga Argon2id. No confiar en IP reenviada sin proxy confiable. Rehash gradual con compare-and-set y prueba de carrera. Separar autenticación, MFA, autorización y OAuth. No abrir endpoints hasta gates completos.

## QA
25 aserciones con fake store y PHP 8.4.24: rechazo de dummy inválido, cuenta ausente, contraseña incorrecta, normalización e input inválido, hash incorrecto, token fresco y digest, emisión denegada/commit incierto, resolución, logout y repetición. Lint de tres PHP nuevos, y hashes Git de éstos y dependencias cotejados con árbol remoto. El adaptador PDO sólo fue cargado/lintado, no se ejecutaron sus métodos con motor ni spy. Las 2.466 aserciones anteriores son históricas; total acumulado 2.491, no suite integral. No hay driver PDO MySQL ni MariaDB local.

Pendiente: MariaDB aislada, consultas/locks, TTL exacto, revocación, estado suspendido/no verificado, cambios de hash, dos conexiones emitiendo frente a reset, error en INSERT/commit, rollback y recuperación; validación de autorización bajo revocación concurrente. HTTP, cookies, CSRF, sesiones fijadas, replay, inactividad, carga, antienumeración, MFA y recuperación. DT-024/026/031/035/036/037 abiertas. Mantener F0/F1 abiertas.

## Actualización 0.10.0
PasswordReset consume el token y revoca todas las sesiones del usuario en la misma transacción que cambia el hash. Comparte el bloqueo de usuario con la emisión de sesión; el login revalida el hash antes de emitir. Esto implementa el contrato de revocación asociado a reset, no una prueba real de concurrencia. Revocación por suspensión/reactivación, cambio de email, idle timeout y operaciones protegidas en curso siguen pendientes. Ver 22. No reejecutada la suite de sesiones.

## Actualización 0.11.0
Tarjetas públicas no usan bearer de sesión en URL, QR, metadata ni enlaces externos. Exportación privada futura exige autorización y grants separados, sin reutilizar sesión de cliente. No cambió el servicio de sesiones; rate limiter y transporte HTTP pendientes.

## Actualización 0.12.0
AuthThrottle incorpora política login global/IP/cuenta. Caller futuro debe invocarla antes de candidate/Argon2id y denegar ante false o fallo. Dummy hash permanece complementario; no garantiza timing uniforme. No se cambió PasswordSession ni se incorporaron cookies, inactividad, MFA, revocación de cuenta o HTTP. Ver 24.

## Actualización 0.13.0
SessionTransport prepara cookies __Host-celebritte_session (Lax) y preauth (Strict) y CSRF por acción. El login requiere preauth, POST/origen exacto y AuthThrottle, y una sesión nueva confirmada antes de emitir cookie con TTL restante; borrar preauth. Logout requiere cookie de sesión, CSRF logout y revocación de servidor antes de confirmar. El helper no consulta DB ni emite headers. No hay idle timeout, rotación integrada, browser/HTTP real ni revocación por suspensión. Ver 25.

## Actualización 0.14.0
IdentityGateway coordina login y logout internos: preauth válido y ausencia de cookie de sesión previa, cuota antes de credenciales, cookie fresca sólo tras emisión confirmada y limpieza de preauth; logout requiere CSRF y revocación antes de limpiar cookies. Max-Age provisional 43140 s; vigencia DB autoritativa y TTL restante exacto pendiente. Sin emisión de cabeceras, rutas o navegador. Ver 26.

## Actualización 0.15.0
IdentityPost prepara entrada POST estricta y dispatch a IdentityGateway para login/logout. No emite cookies ni procesa solicitudes de red todavía; dispatch no se ejecutó en pruebas nuevas. TTL restante, idle timeout y revocación por estado siguen pendientes. Ver 27.

## Actualización 0.16.0
IdentityHttp conecta parser y gateway para login/logout; IdentityResponse valida el par exacto de cookies de éxito, preserva cabeceras por separado y no devuelve cookies en error. No se emitió HTTP real, no se cambió TTL provisional ni revocación persistente. Ver 28.

## Actualización 0.17.0
IdentityForm genera preauth nueva y CSRF de login o CSRF de logout ligado a cookie de sesión sintácticamente válida. No autentica ni revoca en GET; el POST conserva el gateway. Recorrido GET→POST probado con stores simulados. TTL real, inactividad, recuperación de cookie caducada y emisión SAPI pendientes. Ver 29.

## Actualización 0.18.0
IdentityRouter y IdentityEmitter preparan despacho y emisión del flujo existente; la nueva prueba HTTP usa dobles, no acredita login/logout persistente. TTL exacto, revocación real, inactividad y recuperación de cookie pendientes.

## Actualización 0.20.0
IdentityBootstrap::production usa DatabaseConfig y PdoPasswordSessionStore dedicado, PasswordSession con hash señuelo de IdentityConfig. No se ejecutó factory ni PDO real; no cambiar TTL, idle o revocación sin evidencia.

## Actualización 0.21.0
IdentityBootstrap::assemble ejecutado con PasswordSession real y store simulado; login/logout a través del router con preauth y cuotas locales reales. Verificado rechazo de emisión fallida sin cookie y revocación antes de limpiar. PdoPasswordSessionStore se declara, no ejecuta consultas; comentario actualizado para distinguir persistencia de transporte HTTP. TTL exacto, idle y revocación real pendientes.

## Actualización 0.22.0
Login/logout reales a través de HTTP local, con PasswordSession real y store secuencial ficticio que persiste un digest entre solicitudes. Verificados emisión, GET sin revocación, POST inválido sin revocación y POST válido con limpieza. No acredita TTL, idle, transacciones, concurrencia o MariaDB.

## Actualización 0.23.0
Hash señuelo nuevo generado offline con Credentials; no se almacena contraseña origen. El aprovisionador no crea ni revoca sesiones; rotación y TTL exacto pendientes.

## Actualización 0.24.0
El nuevo index no carga PasswordSession ni el router; 503 sin cookies. No abre login/logout, ni modifica expiración o persistencia. Mantener gates de DB y navegador.

## Actualización 0.25.0
El dispatcher privado evita construir el router ante contexto rechazado, pero no cambia TTL, revocación, sesiones ni cookies. Camino habilitado probado con dobles, no PDO.

## Actualización 0.26.0
Se comprueba PK de sessions y FK a users, no expiración, CHECK, tipos, índices secundarios o comportamiento transaccional. Sin cambios de autenticación o sesiones.

## Actualización 0.27.0
Contrato de sessions incluye digest binario, fechas con precisión 6, revoked_at nullable y el índice user_id,expires_at. No prueba expiración, CHECK, revocación ni sesiones reales.

## Actualización 0.28.0
Se verifica expresión CHECK de expiración en sessions, no su enforcement ni TTL, revocación o comportamiento transaccional real. Sin cambios al servicio.

## Actualización 0.29.0
Se propone cuenta dedicada local con SELECT users y SELECT/INSERT/UPDATE sessions, sin grants adicionales. Verificar suficiencia de permisos para SELECT FOR UPDATE, consultas de resolución y revocación en MariaDB, y considerar privilegios por columna. No se modificó store ni SQL; sin autenticación real.

## Actualización 0.30.0
exercise está preparado para usar PasswordSession y PdoPasswordSessionStore reales con cuenta dedicada: contraseña errónea, login, resolución, digest, TTL 12h y logout repetido. No ejecutado en motor; sin concurrencia, idle o navegador.

## Actualización 0.32.0
Sin cambios a sesiones ni autenticación. El prototipo no carga identidad.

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


## OIDC: flujo durable y cuentas

Cliente cURL HTTPS sin redirects/proxy, sin persistir access/refresh tokens, respuesta acotada y JWKS fijo. Borrador 017: state y cookie browser por digest, nonce/PKCE cifrados y ligados a proveedor/cliente/intent, TTL 600 s, consumo DELETE atómico antes de intercambio. Store de cuentas usa issuer+subject y revalida usuario bajo lock, no enlaza por email, link exige sesión de menos de cinco minutos y revoca sesiones; cuentas con principal admin excluidas. Alta Google sólo con email Gmail/Workspace autoritativo, slug explícito, workspace/perfil/membresía e identidad atómicos; Microsoft y otros emails requieren prueba local antes de alta, pendiente flujo de entrega. Aún sin montaje HTTP/config/validación de proveedores ni aceptación SQL. 017 no aplicado, DT-019 abierta.


## Transporte HTTP OIDC de laboratorio

Rutas exactas /oidc-lab, begin POST con CSRF y cuota, callback GET con cookie __Host-celebritte_oidc Lax de 600 s y state único; no reemplaza sesión existente, vinculaciones requieren sesión reciente y contraseña al inicio más revalidación de sesión al callback. Respuesta 303 a resultados fijos, no refleja código/token, cookies separadas, no-store/no-referrer. Formularios ES/EN/PT. Altas no autoritativas devuelven EMAIL_PROOF_REQUIRED sin crear usuario. Requiere configuración privada, montaje restringido, redacción de query en logs, pruebas de navegador/proveedor/SQL. No modifica índice público.

## Evidencia SQL de sesión — 2026-12-15

CI 49462508319 aprueba laboratorio de login con grants separados SELECT users y SELECT/INSERT/UPDATE sessions; código de rechazo 1142 en accesos extra, CHECK/FK reales, TTL, logout idempotente. El lab de ciclo de cuenta comprueba aislamiento de sesiones A/B, invalidación de snapshot de password tras reset. No sustituye pruebas FPM, cookies/CSRF persistentes, MFA y revocación concurrente. Ver [42](42-laboratorio-mariadb.md).
