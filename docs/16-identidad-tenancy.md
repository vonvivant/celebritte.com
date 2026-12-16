# 16 — Identidad y tenancy: primer incremento

## 2026-12-16 — entrega de identidad y activación segura

El alta por correo montada en laboratorio se separa del adaptador interno Registration: solicita dirección y slug, crea cuenta sin contraseña y encola prueba. La confirmación POST exige código y contraseña nueva, verifica digest del buzón y fija credencial junto a email_verified_at. No concede sesión. El alta por OIDC no autoritativo todavía requiere un flujo específico; no se enlaza por mera coincidencia de correo. Contrato [91](91-entrega-identidad.md).

## 2026-12-16 — re-vinculación idempotente

La vinculación repetida del mismo issuer/subject al mismo usuario conserva la identidad, pero ahora revoca todas las sesiones tal como la vinculación nueva. Revalida sesión y vencimiento de prueba antes de confirmar; en caso de vencimiento, rollback. Se agregan tres fences simulados y comprobación SQL de dos sesiones. No modifica usuarios ajenos. Pendiente CI de esta revisión.

## 2026-12-16 — desvinculación federada

CI 49872027133 de 4f785ec aprobó 125 PHP, 43 Studio, 43 QA, 9 laboratorios SQL, 68 aserciones de identidad restringida y 352 del auditor. Se añade desvinculación opcional de todas las identidades del issuer elegido, con contraseña local vigente, sesión reciente, CSRF específico, cuota y revocación de sesiones en transacción. Cuenta `oidc_unlink` separada, sin lectura de subject ni inserción de identidades. No habilita alta no autoritativa ni recuperación de cuentas sin contraseña. Pendiente CI de esta revisión; NO-GO.

## 2026-12-16 — login por columnas

`identity_login` limita lectura de usuario a id, email, hash y elegibilidad; sólo permite insertar los campos de sesión y modificar revoked_at. IdentityBootstrap::production audita el contrato exacto antes de montar el router. El ejercicio lifecycle usa cuatro cuentas separadas y comprueba login/reset/logout y denegaciones cruzadas. El contrato histórico por tabla se conserva sólo en el primer fixture. Pendiente CI de esta revisión, no habilitar producción.

## 2026-12-16 — separación de OIDC

OidcLabConfig::router exige además del PDO de intentos dos PDO independientes para cuentas y prueba de contraseña. Audita los tres perfiles antes de crear el flujo; no hay fallback. La prueba local no escribe; la cuenta federada no lee hashes. No abre login público.

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.4.0, código puro y DDL borrador, no desplegable.

## Primitivas
Credentials::hashPassword usa Argon2id con 65536 KiB, 3 pasadas, 1 hilo, sal aleatoria PHP. El límite de 12–1024 bytes sin NUL no reemplaza una política humana por caracteres y contraseñas comprometidas. Verify acepta Argon2id y rechaza entradas inválidas; requiere hash confiable de BD. El endpoint futuro debe limitar intentos antes de calcular hashes y usar estrategia contra enumeración con dummy hash; calibrar consumo bajo carga. No loguear secretos; SensitiveParameter no sustituye redacción de logs.

issueToken produce 64 caracteres hex minúsculos a partir de 32 bytes aleatorios; tokenDigest valida sintaxis y devuelve 32 bytes SHA-256. Persistir sólo digest BINARY(32). No reutilizar tokens para otros propósitos; comparar/consultar sin exponer bearer. Consumo único y atómico, expiry, revocación y scope deben implementarse por separado.

ProfileSlug exige ASCII minúscula 3–30, alfanumérico en extremos, guiones simples, rutas reservadas. No normaliza ni decodifica inputs; router debe rechazar ambiguos y DB imponer unicidad. Antes de añadir rutas reservar nombres, no reutilizar perfiles borrados sin política.

## Migración 001
Nueve tablas InnoDB, IDs BINARY(16), UTC DATETIME(6), collation de slugs ASCII binaria, email_key binaria (normalización pendiente), OIDC issuer/subject compuesto, perfiles vinculados a membresía, eventos a propietario del workspace y colaboradores a evento y membresía del mismo workspace. Estado inicial DRAFT/PRIVATE/noindex. FK impiden referencias cruzadas inconsistentes pero no verifican rol activo, propiedad real, MFA o estado de usuario. No conceden derechos de publicación. No contiene tabla admin, entitlements o revisiones.

No ejecutar en producción. DDL puede hacer commits implícitos. Usar base desechable y sin datos reales; registrar versión del motor, SQL mode, permisos y salida, probar instalación desde cero, duplicados, FK cruzada, expiración y fallo parcial. Plan de restauración antes de migración sobre datos. No repetir automáticamente un DDL parcial. Migrador versionado, checksums y lock pendientes.

## Próximo contrato de aplicación
Alta email: validar y normalizar según política explícita, hash fuera de transacción breve, insertar usuario/workspace/membresía OWNER/perfil en una sola transacción, emitir token y outbox, verificar antes de publicar. Si falla unicidad, revertir sin revelar email. PDO con prepared statements nativos y excepciones; resolver workspace desde sesión y membresía activa, nunca desde petición sin autorización.
OAuth: verificar issuer/audience/nonce/PKCE/firma; no vincular por coincidencia email, reauth y consentimiento; guardar issuer+subject. MFA admin obligatorio antes de panel.
Sesión: rotar token al login/elevación, cookies seguras, CSRF, expiración inactiva y absoluta, revocación. Reset: consumir atómicamente sólo token vigente de propósito correcto y revocar sesiones. No registrar valores bearer.
Eventos: crear sólo como DRAFT/PRIVATE, FK + autorización por request, permiso específico por evento, no confiar en workspace enviado; pruebas A/B API/media/export/jobs y locks.

## Evidencia
PHP 8.4.24 local: 143 aserciones identidad (password, formato, tokens, slugs) + 1.920 de publicación. No son pruebas criptográficas de aleatoriedad, integración DB, autorización HTTP, ni auditoría ASVS. Preflight CLI local no cumple PHP 8.5, pdo_mysql, mbstring, intl y curl. No se ejecutó SQL. DT-023 a DT-026 abiertos.

## Actualización 0.5.0
Nueva infraestructura permite preparar conexión PDO para repositorios futuros, pero no existe alta transaccional, consumo de tokens, queries de membresía ni pruebas A/B reales. Mantener contrato de identidad y DDL 001 sin modificaciones; validar en laboratorio aislado y no ejecutar sobre datos reales. Ver 17.

## Actualización 0.6.0
001 permanece byte a byte. El runner orquesta nueve CREATE TABLE, no implementa registro. Antes de repositorios/alta, validar estructura, FK cruzadas, unicidad, estados y restore en MariaDB aislada. Fake backend no acredita persistencia ni aislamiento.

## Actualización 0.7.0
Registration implementa alta interna con cuatro INSERT parametrizados y transacción propia en adaptador PDO experimental; hash antes de transacción, email no verificado, workspace personal, OWNER y perfil no público. OwnerDraftAccess es política pura sobre snapshot del servidor; no consulta BD ni crea eventos. EmailKey y política provisional detalladas en 19. Pendientes token/outbox, session/login, recuperación, OAuth y pruebas de DB.

## Actualización 0.8.0
EmailVerification y adaptador experimental usan identity_tokens de 001; no alteran schema. Emisión/consumo internos con lock de usuario, propósito, digest, TTL y revocación. No integrados al alta ni al login, sin reset, SMTP u outbox. Ver 20. El cambio de email futuro requiere versión/dirección vinculada al token y revocación atómica.

## Actualización 0.9.0
Se añadió PasswordSession y PdoPasswordSessionStore experimental. Login con contraseña para cuenta activa/verificada, token nuevo y digest, revalidación de hash bajo lock; resolución de identidad y logout individual. No roles de evento ni sesión admin, ni autorización SQL real. Ver 21. Mantener separados verificación, recuperación, sesión, OAuth y grants de invitados.

## Actualización 0.10.0
PasswordReset añade recuperación interna separada de verificación y sesión, con token de propósito RESET_PASSWORD y revocación global al consumir. No concede sesión ni rol, no recupera OAuth/MFA. Falta entrega, endpoints, control de abuso y pruebas DB real; ver 22.

## Actualización 0.11.0
Meta tags de perfil exigen cuenta activa/verificada y opt-in público según snapshot del servidor; indexOptIn y política separados aún sin columnas/flujo. Tarjetas y calendario no autentican ni sustituyen autorización del dueño. Rutas y asociación de imagen, pertenencia y revisión deben verificarse en persistencia; no confiar en flags cliente. Sin modificaciones a identidad.

## Actualización 0.12.0
AuthThrottle prepara control previo para login, registro, verificación y reset, independiente de los permisos de workspace. El gate no modifica los servicios ni sus adapters, y aún no está conectado a un caller HTTP; no afirmar protección efectiva de login. IP confiable, EmailKey, HMAC y cuotas. Ver 24.

## Actualización 0.13.0
SessionTransport prepara cookies de preauth y sesión separadas, y CSRF por acción. No autentica ni resuelve usuario o workspace. La capa HTTP debe integrar gate, servicios y autorización persistente; no confiar en binding como identidad.

## Actualización 0.14.0
Login/logout internos coordinados por IdentityGateway; sesión nueva sólo después de quota y PasswordSession, logout revoca antes de limpiar. No implementa resolución de actor para otros endpoints ni RBAC, registro, verificación o reset HTTP. Ver 26.

## Actualización 0.15.0
Se prepara parser de login/logout y dispatch a IdentityGateway. No crea rutas de registro o verificación ni resuelve roles/tenant. Parsear solicitud no implica autorización, y dispatch debe probarse con servicios reales y stores de laboratorio.

## Actualización 0.16.0
La cadena de entrada HTTP interna llega a IdentityGateway con parser y respuestas probados; login/logout únicamente. No crea sesiones reales de navegador ni resuelve actor/rol en rutas protegidas. Registro, verify/reset, OAuth/MFA y autorización persistente pendientes.

## Actualización 0.17.0
GET de login crea únicamente binding anónimo; GET logout genera CSRF ligado a bearer sin verificar identidad activa ni revocar. POST sigue validando contexto, cuota y credenciales o revocación. No se añadió sesión admin, autorización de workspace ni endpoints públicos.

## Actualización 0.18.0
Router y emisor no resuelven actor ni permisos; sólo delegan login/logout al contrato previo. Las pruebas nuevas son dobles de componentes, no certifican sesión o aislamiento real.

## Actualización 0.19.0
Panel exige actor activo y capacidad scoped a evento/workspace; anfitrión no adquiere admin global. Colaboradores requieren permisos específicos, con revocación efectiva. Datos y notificaciones no deben escapar de su evento. Sin nuevas tablas o autorización implementadas.

## Actualización 0.20.0
Factory de identidad compone login/logout y PDO dedicado; no prueba persistencia ni resuelve actor/roles, no otorga permisos al panel. Sin nuevas tablas ni migraciones.

## Actualización 0.21.0
IdentityBootstrap::assemble ya ejecutado con store de sesión simulado, no actor persistido ni roles reales. No otorga acceso a workspace/evento; autorización A/B y panel pendientes.

## Actualización 0.22.0
Store de laboratorio sólo persiste un digest de sesión ficticio entre solicitudes secuenciales, no valida tenancy, rol, expiración o transacciones. No es adapter de producción. Separar autorización real del panel.

## Actualización 0.23.0
Instalación privada genera únicamente secretos de transporte, cuotas y hash señuelo; no crea usuarios, sesiones, workspaces ni roles. Sin cambios a schema o aislamiento persistente.

## Actualización 0.24.0
Entrada bloqueada no carga IdentityBootstrap ni crea sesiones o actor. No resuelve permisos, workspaces o panel; autorización persistente pendiente.

## Actualización 0.25.0
Gate no resuelve actor, roles o sesiones; autorización persistente de eventos y panel pendiente.

## Actualización 0.26.0
Contrato topológico verifica PK/unique de users, profiles, workspaces, memberships, events y FK compuestas de evento/perfil/event_members; no sustituye autorización por capacidad, RLS lógica ni pruebas A/B persistentes. Faltan tipos y constraints completos y datos reales.

## Actualización 0.27.0
Contrato de columnas verifica IDs BINARY(16), digests BINARY(32), claves de email/issuer/subject binarias, roles/estados ENUM y defaults, timestamps y seis índices. Complementa FK de topología; faltan pruebas A/B persistentes y autorización por recurso.

## Actualización 0.28.0
Se verifica contrato CHECK de expiración para sessions e identity_tokens y registro de migración APPLIED; no acredita expiración real, autorización o aislamiento entre workspaces.

## Actualización 0.29.0
El contrato candidato de login/logout permite lectura users y lectura/alta/actualización sessions, sin grants de otros recursos. No acredita autorización por workspace o roles efectivos, ni es política de todos los adaptadores de identidad. Se requiere prueba A/B y de mínimos privilegios real.

## Actualización 0.30.0
Laboratorio prevé comprobar FK y CHECK en sessions, login/logout real y digest persistido. No prueba todavía aislamiento A/B entre workspaces, registro o permisos de eventos. Ninguna etapa real ejecutada.

## Actualización 0.31.0
Prototipo sin usuario o workspace, no guarda borradores ni concede acceso. Futuro Studio requiere actor, autorización A/B, revisión CAS y persistencia segura.

## Actualización 0.32.0
Cambios visuales locales sin usuario/workspace; no añaden persistencia, autorización ni roles.

## Actualización 0.33.0
Meta vigente de catálogo: 50 bases premium (12 pilotos, 0 aprobados); cifras anteriores son históricas. Sin cambios funcionales ni nuevas pruebas en este módulo. Se mantienen sus gates y restricciones. Ver 45.

## Actualización 0.37.0
Avance limitado al Studio offline: tarjeta y apertura experimental. Sin cambios funcionales ni nuevas pruebas de este módulo; conservar gates existentes. Ver 46.


## Actualización 0.38.0
Sin cambios de autenticación, aislamiento o persistencia. Se conserva la tarjeta de 0.37.0. Transiciones de Studio locales; sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
No modifica identidad, tenancy ni persistencia. Ver 47. QA de demo aislada, no del subsistema productivo. NO-GO.


## Actualización 0.40.0
Sin cambio de identidad o aislamiento; elección tipográfica sólo en estado local. Ver 48. No se descargaron paquetes ni se ejecutaron pruebas de navegador/PHP. NO-GO.


## Actualización 0.41.0
Historial local de laboratorio no equivale a aislamiento por usuario. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Cambio limitado a fotografía y encuadre del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Se mantienen gates. Ver 50.


## Actualización 0.43.0
Sin cambios en identidad; historial local no aislado por cuenta. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
Sin cambios de identidad ni aislamiento. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Avance limitado a ilustraciones del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 52.

## Actualización 0.46.0
Cambio limitado a arte del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 53.


## Actualización 0.47.0
Sin cambio de identidad ni aislamiento. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Cambio limitado al inspector vectorial del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 55.


## Actualización 0.49.0
Sin cambio de identidad ni aislamiento. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Sin cambio de identidad ni aislamiento. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
Sin cambio de identidad ni aislamiento. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
Sin cambio de identidad ni aislamiento. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Sin cambio de identidad ni aislamiento. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
Sin cambio de identidad ni aislamiento. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
Sin cambio de identidad ni aislamiento. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Sin cambio de identidad ni aislamiento. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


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


Rutas de control reservadas para nuevas altas: organizer, organizer-lab, owner-events, owner-events-lab. Auditar perfiles existentes antes de activar dispatcher. El CRUD de borradores usa el esquema 001 sin DDL nuevo, siempre bajo autorización server-side. [77](77-eventos-propios.md).


## Identidad federada: autoridades y token

Se añaden autoridades Google y Microsoft configurado por tenant GUID (incluye consumers); URLs HTTPS fijas, PKCE S256, nonce y state aleatorios, scope openid/email, sin offline_access. Verificador RS256 con clave RSA de JWKS confiable, kid sin ambigüedad, issuer y tenant/issuer de clave, audience/azp, exp/iat/nbf, nonce y c_hash/at_hash cuando presentes. Identidad canónica issuer+subject; email sólo pista salvo Google Gmail/Workspace autoritativo verificado, nunca enlaza por correo. Referencias: https://developers.google.com/identity/openid-connect/openid-connect ; https://learn.microsoft.com/en-us/entra/identity-platform/v2-oauth2-auth-code-flow ; https://learn.microsoft.com/en-us/entra/identity-platform/access-tokens . Pendientes transporte, persistencia state, alta/linking, HTTP y pruebas. Sin activación de proveedor ni cierre DT-019.


## OIDC: flujo durable y cuentas

Cliente cURL HTTPS sin redirects/proxy, sin persistir access/refresh tokens, respuesta acotada y JWKS fijo. Borrador 017: state y cookie browser por digest, nonce/PKCE cifrados y ligados a proveedor/cliente/intent, TTL 600 s, consumo DELETE atómico antes de intercambio. Store de cuentas usa issuer+subject y revalida usuario bajo lock, no enlaza por email, link exige sesión de menos de cinco minutos y revoca sesiones; cuentas con principal admin excluidas. Alta Google sólo con email Gmail/Workspace autoritativo, slug explícito, workspace/perfil/membresía e identidad atómicos; Microsoft y otros emails requieren prueba local antes de alta, pendiente flujo de entrega. Aún sin montaje HTTP/config/validación de proveedores ni aceptación SQL. 017 no aplicado, DT-019 abierta.


## Transporte HTTP OIDC de laboratorio

Rutas exactas /oidc-lab, begin POST con CSRF y cuota, callback GET con cookie __Host-celebritte_oidc Lax de 600 s y state único; no reemplaza sesión existente, vinculaciones requieren sesión reciente y contraseña al inicio más revalidación de sesión al callback. Respuesta 303 a resultados fijos, no refleja código/token, cookies separadas, no-store/no-referrer. Formularios ES/EN/PT. Altas no autoritativas devuelven EMAIL_PROOF_REQUIRED sin crear usuario. Requiere configuración privada, montaje restringido, redacción de query en logs, pruebas de navegador/proveedor/SQL. No modifica índice público.


### Configuración y montaje OIDC

Config privada sandbox disjunta, claves cifrado/cuota distintas de identidad, permisos/cotejo de archivos, 1–2 proveedores, factory limitado a MariaDB celebritte_lab_* y cURL. Entrada deshabilitada antes de construir router; emisor terminal preserva cookies y 303. Se conserva intento ante callback inválido/estado ajeno y sólo se consume cancelación con state/browser válidos. Purga acotada de intentos vencidos antes de crear. CSP de formularios permite redirección hacia las dos autoridades fijas. Falta aceptación real, pruebas y alta por email local. No se modifica public/index.php.


### Evidencia criptográfica OIDC

42 checks PHP 8.4.24 E_ALL con RSA 2048 generado por OpenSSL; SHA de Provider/Jwt cotejados antes del cambio de expiración; EmailKey extraída sin alterar su contrato. Suite retiene firmas válidas/alteradas, issuer/aud/azp/nonce, tiempos, hashes, clave/tenant Microsoft, autoridad de correo y PKCE. Se conserva exp validado en identidad y store vuelve a comprobar reloj DB antes de mutar/iniciar sesión; regresión adicional de exp ejecutada: 43/43 PASS en PHP 8.4.24 E_ALL, SHA d262adf22a70787b46dc773d2a314ec00ff58bf9 cotejado. No prueba cURL, proveedor, SQL ni montaje real. Alta Microsoft sin email local todavía bloqueada. DT-019 abierta.

## Validación previa OIDC

OidcFlow comprueba reloj positivo y digest de sesión base de 32 bytes (si se presenta) antes de consumir el intento. OidcClient comprueba código, verifier, nonce y reloj antes del intercambio remoto. Un dato local inválido no debe gastar state ni invocar el transporte. Se libera CurlHandle sin curl_close deprecado. La suite oidc_flow usa RSA real y almacén/transporte simulados (35 PASS), sin aceptar proveedor ni SQL; DT-019 permanece abierta.

## Vigencia de enlace federado — 2026-12-15

PdoFederatedAccounts::permitsLink exige autocommit y reconsulta hash/sesión reciente tras Argon2id. authenticate verifica prueba OIDC antes de commit de sesión/alta/enlace; tras insertar enlace revalida sesión local antes de revocar sesiones. Si vence, rollback sin bearer. CI 49600333800: admin/OIDC 88 SQL (6 nuevas), 11 checks PDO guionado para expiración durante escritura. Sin proveedores reales ni carrera temporal SQL; no acredita Microsoft signup con prueba local, unlink o recuperación social.
