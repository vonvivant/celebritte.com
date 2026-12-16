# 12 — Deuda técnica y bloqueantes

## 2026-12-16 — montaje privado común

DT-047/055/056/061: montaje privado común y emisor por tipo, 32 checks confirmados en 49892719565; ampliación cf7439e aprobada en SQL/smoke y 40 checks de despacho. Faltan composición completa desde configuración operativa y pruebas SAPI/Hostinger, no habilitar index. DT-010/013/014: smoke de navegación catálogo PASS 49891965034, sin gate artístico. Se conservan los 61 registros abiertos.

## 2026-12-16 — evidencia de activación y catálogo

DT-031/033/034: activación por código + contraseña elegida aprobada en CI 49891101052. DT-010/013/014: búsqueda y filtro de catálogo implementados; 0 diseños aprobados, sin cierre de DT.

## 2026-12-16 — entrega de identidad y activación segura

DT-003/019/026: unlink OIDC y re-vinculación con revocación aprobados en SQL sintético (57 aserciones). Quedan alta no autoritativa, recuperación de federados sin password y proveedores reales. DT-025: reserva `identity-mail-lab`; inventario semántico de rutas y reciclado aún pendientes. DT-031/033/034: outbox transaccional, cifrado, cooldown, cuotas, formularios y activación sin contraseña previa; SQL de entrega 73 en add2f89; activación ff53b67 pendiente de CI al registrar. DT-008/027/029/030: restauración de cola en clones y perfiles exactos avanzan; falta restore comercial, RLS y hosting. DT-017: última integral confirmada 4f785ec, 125/43/43. No cerrar registros: 61 abiertos (60 P0, 1 P1). Detalle [91](91-entrega-identidad.md).

## 2026-12-16 — desvinculación federada

CI 49872027133 de 4f785ec aprobó 125 PHP, 43 Studio, 43 QA, 9 laboratorios SQL, 68 aserciones de identidad restringida y 352 del auditor. Se añade desvinculación opcional de todas las identidades del issuer elegido, con contraseña local vigente, sesión reciente, CSRF específico, cuota y revocación de sesiones en transacción. Cuenta `oidc_unlink` separada, sin lectura de subject ni inserción de identidades. No habilita alta no autoritativa ni recuperación de cuentas sin contraseña. Pendiente CI de esta revisión; NO-GO.

## 2026-12-16 — consolidación de capacidades restringidas

CI 49870863798 / 153680391989 sobre 0caaafc: 9/9 laboratorios MariaDB, 2499 aserciones cuantificadas (1537 funcionales, 757 restauración, 205 cuarentena), 346 del auditor sintético de grants y Studio smoke PASS. Se cuentan sólo líneas de evidencia con contador explícito. Regresión integral 49868034604 / 153670436853 sobre 02c9b1e: 125 PHP, 43 Studio, 43 QA, cero fallos. La integral de la revisión 0caaafc aún no está confirmada al registrar esta evidencia. La revisión posterior c7f406d incorpora dos entradas restringidas sin fallback, con 16 nuevos checks HTTP (CI 49871460176 pendiente al registrar).

OIDC (36 SQL), admin (70), owner (51), fecha/calendario y correo/consentimiento (87), billing y prueba de servidor (69), organizador combinado (43): 356 aserciones en seis ejercicios nuevos o ampliados, sin sumar reejecuciones. 600 blobs y 93 Markdown en c7f406d. Los contratos exactos por columnas no son RLS; las rutas públicas siguen bloqueadas.

Persisten 61 DT (60 P0, 1 P1): separación final login y montaje privado obligatorio de todos los servicios, autorización por fila, alta OIDC no autoritativa/unlink, validación TLS/FPM y carga, recuperación comercial DB/media/config y reconciliación, credenciales reales OIDC/SMTP/MP, hosting, calidad comercial de 50 diseños, ES/EN/PT, CMS/SEO y F7/F8. No cerrar registros por aprobación parcial ni promover borradores SQL. Producción NO-GO.

Los apartados anteriores por revisión conservan su valor histórico; el estado operativo es este bloque.


## 2026-12-16 — opciones restringidas de publicación

DT-004/005/006/011/015/027/029/058: variantes de fecha y correo montadas con credenciales separadas. Faltan CI de esa revisión, montaje real, RLS, carga, SMTP autorizado, restantes integraciones. No cerrar DT por contratos.

## 2026-12-16 — separación del propietario

DT-004/005/006/010/019/027/029: montaje base owner restringido implementado; faltan variantes de correo/consentimiento/timing, integración obligatoria en despliegue, pruebas y aislamiento por fila. OIDC restringido validado en 02c9b1e; no cerrar deuda.

## 2026-12-16 — separación administrativa

DT-003/004/009/019/027/029 avanzan con perfiles admin y OIDC; pendientes aceptación CI, permisos de publicación/propietario, aislamiento por fila, proveedor real y despliegue. No se cierra deuda.

## 2026-12-16 — separación de OIDC

DT-003/004/019/026/027/029: OIDC separa intentos, federación y prueba local; falta evidencia de esta revisión, proveedores reales, alta no autoritativa, unlink/recuperación y despliegue. DT-017: integral a19b953 PASS. No se cierran registros.

## 2026-12-16 — evidencia y dependencias actuales

DT-004/005/006/010/011/017/027/029/058: avances de perfiles y montaje verificados con 213 aserciones nuevas y 4 de preflight; 2126 SQL y 232 de auditor en a19b953. Faltan aislamiento SQL por fila, variantes opcionales, permisos de dueño/admin/OIDC, despliegue, pruebas reales externas y demás criterios. Los 61 registros (60 P0 y 1 P1) siguen abiertos; no hay cierre íntegro.

## 2026-12-16 — separación del organizador

DT-004/011 avanzan: Remember separado con 82 nuevas aserciones SQL aprobadas; DT-004/010 y panel organizador avanzan con perfiles de lector, RSVP, contenido y eventos. El DELETE físico se mantiene sólo en invitaciones, cronograma y wishlist, sin RLS. Montaje básico validado; faltan módulos opcionales combinados, aislamiento por fila, variantes invitado, permisos admin/propietario, HTTP real, carga y gates externos. No se cierran DT.

## 2026-12-16 — permisos del materializador Remember

DT-011 y DT-004 avanzan: roles de materialización, entrega y cursor; el barrido rechaza cuentas de esquema/servidor distinto y audita cada conexión antes de mutar. Pendientes aceptación de las nuevas variantes, separación adicional por operación si el análisis de amenazas la exige, aislamiento por fila, cron, carga y SMTP real. No cerrar registros; se mantiene el total de 61.

Registro iniciado el 2026-12-05; los apartados por versión son históricos. Para el estado operativo consultar la tabla consolidada y [70](70-estado-vigente.md). P0 bloquea lanzamiento; P1 bloquea módulo indicado. No son vulnerabilidades observadas en aplicación inexistente. No cerrar sin evidencia.

| ID | Prioridad | Tarea / riesgo | Evidencia |
|---|---|---|---|
| DT-001 | P0 | Remoto y protección de rama | Repo y escritura confirmados; verificar push y protección, sin force push |
| DT-002 | P0 | Hostinger PHP 8.5/MariaDB y entornos | Preflight TLS, permisos, secretos fuera root, cron, límites |
| DT-003 | P0 | Identidad, MFA y sesiones | Login, verificación, recuperación, fijación, revocación, rate limit |
| DT-004 | P0 | Tenancy persistente | Migraciones/FK, A/B API/media/export/jobs |
| DT-005 | P0 | Concesión invitado | CSPRNG/hash/canje/expiry/revoke/policy_version; replay e ida/vuelta |
| DT-006 | P0 | HTTP y media | Bypass, IDOR, caché, OG, 404 y revisión |
| DT-007 | P0 | Billing/publicación atómica | Sandbox, firma, monto/moneda, replay, concurrencia, contracargos |
| DT-008 | P0 | Backups | Restore real, RPO/RTO, rollback |
| DT-009 | P0 | Admin/precios | RBAC/MFA/versionado/auditoría/tests |
| DT-010 | P0 | Editor/media | Schema, XSS, SVG, cuota, cuarentena, EXIF |
| DT-011 | P0 | Remember lanzamiento | Outbox, retry, consentimiento/baja, tz, dedupe |
| DT-012 | P0 | SEO base y CMS | Meta tags, canonical, sitemap, privados excluidos, auditoría; 1000 páginas crecimiento |
| DT-013 | P0 | Demo gratuita | Fixtures, sin correo/invitado real, cuota |
| DT-014 | P0 | 50 plantillas premium lanzamiento | 50 aprobadas, edición completa, licencias, responsive |
| DT-015 | P0 | Integraciones lanzamiento | Maps/calendario/audio/LookBook, licencias y límites |
| DT-016 | P0 | Legal/retención/incidentes | Políticas por mercado, canal privado, borrado comprobado |
| DT-017 | P1 | CI/versiones | Runner reproducible PHP 8.5 y futura DB; CI no obligatorio si evidencia local |
| DT-018 | P0 | ES/EN/PT | Cobertura de traducciones, locale, hreflang, correo y QA |
| DT-019 | P0 | Google/Microsoft OIDC | Firma/issuer/aud/nonce/PKCE y pruebas de takeover/linking |
| DT-020 | P0 | LATAM billing/localización | Matriz país/moneda/cuenta, precios/impuestos y contratos habilitados |
| DT-021 | P0 | Marca/dominio | Registro, DNS/TLS y antecedentes marcarios comprobados |
| DT-022 | P0 | Publicación gratuita y duración admin | Derechos internos auditados, cupos/expiración/revocación, no pago falso |

Parcial: núcleo puro (1.920 aserciones), repo accesible con permiso push. DT-005/006 siguen abiertos; faltan persistencia y HTTP. Catálogo cero implementado. DT-001 no cerrar hasta validar rama y política de protección. Ninguna aprobación de producción.

## Actualización 0.4.0
DT-001: push anterior verificado; rama main sin protección, sigue abierto. DT-002: preflight CLI parcial implementado; pendiente configuración segura y entorno real. DT-003: primitivas de password y tokens, sin flujo auth. DT-004: DDL con FK compuestas, pendiente ejecución y pruebas A/B. DT-019: identities issuer+subject en DDL, sin OIDC. No cerrar ninguna de estas tareas.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-023 | P0 | Validar 001 y migrador | MariaDB aislada, versión real, instalación limpia, recuperación de DDL parcial, FK negativas y rollback/restauración |
| DT-024 | P0 | Calibrar Argon2id y protección de login | Prueba memoria/concurrencia en plan Hostinger, rate limit, dummy hash y no enumeración, política password por caracteres y blocklist |
| DT-025 | P0 | Reservas de perfiles y email | Unicidad transaccional, inventario de rutas, alias/reciclado y política de normalización email revisada |
| DT-026 | P0 | Consumo de identidad y sesiones | Atomicidad, TTL, revocación, purpose, reautenticación, rotación y expiración inactiva/absoluta |

Total: 26 tareas registradas; ninguna de estas altas equivale a vulnerabilidad explotable verificada.

## Actualización 0.5.0
DT-001: rama main sigue sin protección. DT-002: configuración privada, PDO y probe CLI implementados, integración/hosting pendiente. DT-023: inventario y comparación de checksums implementados, DDL 001 y migrador persistente siguen abiertos. DT-003/004/019/026 siguen abiertos; sin alta ni sesión funcional. No cerrar por pruebas puras.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-027 | P0 | Conexión DB real y aislamiento secretos | PHP 8.5 + PDO MySQL en Hostinger/lab, strict SQL mode, utf8mb4, UTC, permisos/ACL/padres, usuario mínimo, prueba no-exposición y error redactado; si host remoto, TLS verificado |
| DT-028 | P0 | Ledger y ejecutor seguro | Lock exclusivo, registro APPLYING/APPLIED/FAILED persistente, checksum, DDL parcial, restore, no reintento ciego, cuentas DDL/DML separadas, concurrencia y drift |

Total 28 tareas registradas; 41 aserciones nuevas aprobadas, sin evidencia DB real. Mantener los bloqueantes anteriores.

## Actualización 0.6.0
DT-001 sigue abierto (main sin protección). DT-023/028 avanzan con ejecutor restringido y adaptador PDO escritos, 98 pruebas simuladas aprobadas. DT-027 sigue abierto: sin PDO MySQL/MariaDB. No cerrar P0 por simulación.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-029 | P0 | Validar estructura de schema y ledger | Tablas base InnoDB, columnas, índices, FK, CHECK, defaults, collations, permisos y definición ledger; rechazar schema adulterado aunque coincidan nombres |
| DT-030 | P0 | Aceptación real y CLI restringida | MariaDB aislada, lock en dos conexiones, interrupción real, autocommit, transición ambigua, roles separados, visibilidad de schema, restore y CLI fail-closed con destino confirmado, sin HTTP |

Total 30 tareas registradas. Ningún nuevo cierre P0.

## Actualización 0.7.0
DT-001 sigue abierto (main sin protección); DT-002/023/027/028/029/030 siguen pendientes de MariaDB real y hosting. DT-003/004/025 avanzan con alta, normalización, perfil y política pura; no cerrar sin integración. DT-026/019 siguen abiertos (sesiones y OAuth).

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-031 | P0 | Alta pública y verificación segura | Outbox/token/TTL, recuperación de cuentas pendientes, rate limit y cuotas antes de Argon2id, antienumeración incl. tiempos, correo real, bloqueo concurrente de duplicados, rollback real y reconciliación de commit incierto |
| DT-032 | P0 | Autorización de borradores persistidos | Sesión confiable, membresía/rol y estado resueltos por SQL, aislamiento A/B, condiciones atómicas ante revocación, no confiar en snapshot de cliente, permisos de colaboradores definidos |

Total 32 tareas registradas; ningún bloqueante cerrado por simulación. 191 checks nuevos y 98 reejecutados; falta evidencia de persistencia/HTTP. Ver 19.

## Actualización 0.8.0
DT-001 abierto (main sin protección). DT-002/023/027/028/029/030 pendientes de MariaDB y hosting. DT-026/031 avanzan en verificación interna; no hay sesiones, reset, outbox, SMTP, endpoint ni control de abuso. DT-032 no cambia. No cerrar por simulación.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-033 | P0 | Verificación real y vínculo con dirección de email | MariaDB aislada, dos conexiones, replay/reenvío concurrente, caducidad exacta, propósito y revocación, bloqueo ante suspensión, rollback real; cambio de email bajo lock y versión/dirección vinculada |
| DT-034 | P0 | Entrega y confirmación protegidas | Outbox transaccional y cifrado de bearer temporal, gestión de claves, TTL, dedupe/reintentos y revocación, SMTP probado, GET sin efecto y POST explícito, rate limit, respuesta uniforme, no referrer/logs/analytics y pruebas HTTP |

Total 34 tareas registradas. Ningún P0 cerrado sólo por pruebas simuladas.

## QA complementario 0.8.0 — 2026-12-06
Se conserva la vigencia provisional de 24 h del código publicado. Se verificaron los blobs de la versión remota y se reejecutaron sus 68 aserciones de verificación y 191 de registro; luego se agregaron cinco aserciones para commit incierto durante consumo e identificador inválido sin acceso al store. Suite final: 73 + 191 = 264 comprobaciones ejecutadas y aprobadas con PHP 8.4.24; 2.202 de otras suites son evidencia histórica (2.466 acumuladas). Sin DB real ni cierre de DT-026/031/033/034. No desplegable.

## Actualización 0.9.0
DT-026 avanza con sesión interna de cliente, resolución y logout individual; no cerrar. DT-024/031/034 y los bloqueantes de MariaDB/hosting siguen abiertos. Rama main no protegida al inicio.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-035 | P0 | Login público y mitigación de abuso | Rate limiter antes de Argon2id, cuotas de recursos, dummy hash precomputado, respuestas/timing uniformes, pruebas de carga y antienumeración; rehash seguro |
| DT-036 | P0 | Sesiones HTTP y ciclo completo | Cookies seguras, CSRF, expiración por inactividad y absoluta, rotación al autenticar/elevar, no bearer en URL/log, logout POST, pruebas de fijación y replay, límites y purga |
| DT-037 | P0 | Revocación global y carreras de identidad | Reset/cambio de password/email, suspensión y reactivación revocan todas las sesiones en transacción bajo lock del usuario; MariaDB real con dos conexiones, emisión vs reset, revocación vs mutación, commit incierto; MFA admin separado |

Total: 37 tareas registradas. 25 nuevas aserciones unitarias; ninguna integración real ni cierre de bloqueante. Ver 21.

## Actualización 0.10.0
DT-026/037 avanzan con reset interno y revocación global asociada; no cerrar hasta pruebas reales, cambio de email/estado, revocación de mutación y ciclo de sesiones. DT-024/033/035/036 y bloqueantes DB/hosting permanecen. Main no protegido al inicio.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-038 | P0 | Recuperación pública y entrega | Lookup autorizado y respuesta uniforme, rate limit previo a Argon2id, outbox protegido, expiración, POST, no auto-login, notificación de cambio y pruebas de abuso/reenvío |
| DT-039 | P0 | Reset y revocación en motor real | Dos conexiones login vs reset y consumo/reenvío, TTL exacto, propósito separado, rollback de todas las escrituras, commit ambiguo, sesiones previas inválidas, cuenta suspendida, revocación concurrente y cambio de email |

Total: 39 tareas registradas. 73 aserciones nuevas aprobadas con simulado, sin cierre de bloqueantes. Ver 22.

## Actualización 0.11.0
DT-012/015 avanzan con generadores puros de metadata y calendario; DT-006/010 siguen abiertos por media/HTTP/editor, DT-005 por grants privados, DT-035 y demás de F1 pendientes. No cerrar por tests puros.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-040 | P0 | Metadata social por perfil/evento y media | Persistencia editable y revisiones, SSR, imagen JPEG 1200×630 aprobada y fallback de marca, autorización media real, visibilidad/indexación separadas, purga de caché, prueba de previews de redes |
| DT-041 | P0 | Tarjetas editables, QR y exportación | Editor, QR local con lockfile/licencias/auditoría, decodificación real, contraste/quiet zone, PDF clicable e impresión a tamaño/bleed/overflow, raster + enlace, acceso/expiración/privacidad y pruebas de dispositivos |
| DT-042 | P0 | Invitaciones email y calendario | SMTP/outbox, enlaces Google/Outlook reales, ICS Apple/otros, endpoint seguro, fecha/zona/UID/SEQUENCE y cancelaciones, consentimiento y entrega privada autorizada sin token en URLs externas |

Total: 42 tareas registradas. 1.538 aserciones nuevas y escaneo sintético, sin cierre de bloqueantes. No se avanzó en rate limiter en este incremento; sigue priorizado en F1.

## Actualización 0.12.0
DT-024/031/035/038 avanzan con gate y store local de cuotas, no integrados a HTTP. No cerrar antienumeración, fuerza bruta o protección de recursos por pruebas de componente. DT-001 y bloqueantes DB/hosting permanecen.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-043 | P0 | Integración obligatoria del gate y abuso | Todos los endpoints antes de lookup/hash/entrega, proxy confiable, límites por cuerpo y concurrencia, errores genéricos fail-closed, métricas sin PII, pruebas A/B y carga; evitar lockout provocado |
| DT-044 | P0 | Almacenamiento y operación de cuotas | Verificar FS local/ACL/ownership, permisos/locks/rename en Hostinger y FPM, capacidad, rotación HMAC y reloj, crash/disk-full, recuperación controlada y alertas; si multi-host, store compartido atómico y tests |

Total: 44 tareas registradas. 91 aserciones nuevas aprobadas con concurrencia local; ningún bloqueante cerrado. Ver 24.

## Actualización 0.13.0
DT-036 avanza con helpers de cookie y CSRF; DT-043 y demás bloqueantes siguen abiertos por falta de rutas reales. No cerrar por tests puros.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-045 | P0 | Middleware HTTP de identidad | HTTPS/Host y proxy confiables, cabeceras y parámetros no ambiguos, cookies reales, CSRF preauth/sesión, rate limit, no-store, login con rotación y logout con revocación, pruebas de navegador y HTTP sin bypass |
| DT-046 | P0 | Operación de secretos y ciclo de sesión | Clave CSRF externa separada, permisos/rotación y alertas, expiry real de cookie, inactividad, revocación global, no PII/token en logs/cache, reautenticación y MFA separados, compatibilidad ES/EN/PT |

Total: 46 tareas registradas. 295 aserciones nuevas de helper, sin cierre de bloqueantes. Ver 25.

## Actualización 0.14.0
DT-036/043/045 avanzan con integración interna de login/logout, no rutas. DT-046 y bloqueantes de DB/hosting siguen abiertos. No cerrar por tests de composición.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-047 | P0 | Adaptador HTTP y formularios reales | TLS/Host y peer confiables, límites y parser estricto, emisión separada de cookies, no-store, formulario CSRF, rutas sin bypass, cuota en todas las acciones, pruebas HTTP/navegador y errores sin PII |
| DT-048 | P0 | Ciclo de sesión y errores de transporte | TTL restante exacto, recuperación de cookie caducada/malformada sin fijación, revocación global/idle, protección de abuso logout, resultados ambiguos de DB/red, timing y métricas, pruebas de concurrencia real |

Total: 48 tareas registradas. 32 nuevas aserciones y 295 reejecutadas, ninguna integración externa ni cierre de P0. Ver 26.

## Actualización 0.15.0
DT-045/047 avanzan con parser y dispatch definido; no cerrar hasta probar composición y HTTP real. DT-043/048 y bloqueantes DB/hosting siguen abiertos.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-049 | P0 | Entrada y parser en infraestructura real | Lectura limitada antes de asignación, límites del servidor, rechazo de cabeceras duplicadas y framing ambiguo, mapeo de HTTPS/Host/peer y proxy confiable, rutas exactas, pruebas HTTP y dispatch con gateway real |
| DT-050 | P0 | Bootstrap y respuesta de identidad | Configuración privada y fail-closed, formularios preauth/logout, cookies separadas, no-store, status y Allow, respuestas localizadas, CSRF/cuotas obligatorios y pruebas de navegador sin bypass |

Total: 50 tareas registradas. 98 aserciones nuevas de parser, ningún bloqueante cerrado. Ver 27.

## Actualización 0.16.0
DT-045/047/049/050 avanzan con composición parser/gateway, lectura acotada y descriptor de respuesta; no cerrar hasta prueba SAPI, navegador, bootstrap e infraestructura. DT-048 y demás bloqueantes siguen abiertos. Main sin protección al inicio.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-051 | P0 | Emisión SAPI y semántica HTTP final | Emitir status y headers exactamente una vez, cookies separadas sin salida previa, no-store efectivo, 204 sin Content-Length, mapeo correcto de 401 (incluida exigencia de desafío si se conserva), 405/429/503, errores/UX localizados y pruebas de navegador y proxy |
| DT-052 | P0 | Límites y fallos reales de transporte | Límites previos a PHP, timeouts, buffering, framing y duplicados, interrupción de stream, pérdida de respuesta tras commit, recuperación de sesión/cookie y telemetría redactada; pruebas PHP-FPM/Hostinger y carga |

Total: 52 tareas registradas. 165 aserciones nuevas y 98 regresiones aprobadas; sin cierre de P0. Ver 28.

## Actualización 0.17.0
DT-045/047/050/051 avanzan con formularios y recorrido GET→POST en memoria; no cerrar hasta SAPI, navegador y servidor reales. DT-048/049/052 y demás bloqueantes se mantienen.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-053 | P0 | Integración real de formularios GET y POST | Router con Allow correcto de ambos métodos, lectura de cuerpo y contexto directo verificados, selección de idioma confiable, emisión segura de HTML/cookies, CSP/no-store, pruebas de navegador y ausencia de mutación de cuenta en GET |
| DT-054 | P0 | UX segura de identidad y preauth | Múltiples pestañas, caducidad/recuperación de cookies, navegación externa y prefetch, límites de GET, errores localizados, accesibilidad y compatibilidad con gestores de contraseña; evaluar reuso/rotación de preauth sin fijación ni bypass |

Total: 54 tareas registradas. 238 aserciones nuevas y 165 regresiones aprobadas; sin cierre de bloqueantes. Ver 29.

## Actualización 0.18.0
DT-047/050/051/053 avanzan con router y emisor SAPI probado en loopback con dobles; no se cierran hasta bootstrap, integración con servicios reales, navegador y hosting. DT-049/052/054 y bloqueantes DB siguen abiertos.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-055 | P0 | Bootstrap y recorrido HTTP real de identidad | Ensamblar dependencias y configuración privada, sin fixtures; probar GET/POST con servicios reales y stores de laboratorio y posteriormente MariaDB, validación TLS/Host/peer, no bypass, navegador y FPM |
| DT-056 | P0 | Emisión terminal y compatibilidad de servidor | Verificar contexto limpio, output buffering/compresión, cabeceras automáticas y cookies, pérdida de respuesta tras commit, semántica y mensajes 400/429/503, no logs sensibles, pruebas reales en hosting |

Total: 56 tareas registradas. 29 nuevas aserciones y 4 escenarios sintéticos HTTP aprobados; ningún bloqueante cerrado. Ver 30.

## Actualización 0.19.0
Nuevo alcance de panel organizador; GoalProgress es cálculo puro, no cierra persistencia ni seguridad. DT-055/056 continúan abiertas; no se avanzó con bootstrap en esta intervención.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-057 | P0 | Panel, RSVP y bandeja por evento | Permisos A/B, conteos por persona, acompañantes, cambios/duplicados, lectura/moderación, privacidad, exportación y UI |
| DT-058 | P0 | Notificaciones al organizador | Outbox durable, email verificado, preferencias y destinos autorizados, dedupe, retry, no fuga de PII, SMTP real ES/EN/PT y pruebas de abuso |
| DT-059 | P0 | Cronograma, goals y wishlist | CRUD versionado y permisos, zonas horarias y visibilidad, montos minor-unit y moneda válida, edición manual auditada, estados, UI responsive y tests de aislamiento; sin órdenes ni pagos |

Total: 59 tareas registradas. 93 aserciones nuevas aprobadas, sin cierre de bloqueantes. Ver 31.

## Actualización 0.20.0
DT-027/044/046/050/055 avanzan con cargador y factory definidos, 50 pruebas de configuración. Factory sólo lint, sin pruebas de ensamblado ni PDO real; no cerrar. Panel DT-057/058/059 y resto intactos.

| ID | Prioridad | Tarea | Evidencia requerida |
|---|---|---|---|
| DT-060 | P0 | Provisionamiento y custodia de identidad | Generación offline CSPRNG/hash señuelo, UID/FPM, ACL/padres/modes y rutas reales, cuota privada, rotación coordinada, recuperación y redacción de secretos; probar concurrencia de inspección/rename |
| DT-061 | P0 | Ensamblado ejecutable y bootstrap HTTP | Carga reproducible de dependencias, prueba factory con store de laboratorio y PDO real, contexto confiable, errores de arranque fail-closed, entrypoint y recorrido HTTP, integración Hostinger sin fixtures públicos |

Total: 61 tareas registradas. 50 nuevas aserciones de configuración aprobadas, ningún bloqueante cerrado. Ver 32.

## Actualización 0.21.0
DT-061 avanza: carga fija y assemble ejecutado con store de sesión simulado, componentes restantes reales. DT-043/044/046/055/060 avanzan con integración y redacción superior; no cerrar hasta evidencia real de hosting/DB/HTTP y aprovisionamiento. Se mantiene DT-046 para redacción de todos los objetos sensibles, errores, logs y argumentos, no sólo router. DT-057/058/059 del panel sin cambios. Total: 61 tareas registradas; 23 aserciones nuevas y 50 regresiones aprobadas, sin cierre de P0 ni alta redundante. Ver 33.

## Actualización 0.22.0
DT-055/056/061 avanzan con recorrido HTTP real en loopback y emisión SAPI con componentes reales; mantener abiertos por TLS, FPM, navegador, bootstrap de producción y MariaDB pendientes. DT-043/044 avanzan con rechazo de cuota corrupta en red; DT-047/051/053 avanzan con rutas y cookies reales, no exposición pública. DT-060 sigue pendiente de aprovisionamiento de producción. DT-057/058/059 intactas. Total: 61 tareas; no duplicar deuda ni cerrar bloqueantes. 13 escenarios HTTP nuevos, 73 regresiones PHP aprobadas, ver 34.

## Actualización 0.23.0
DT-060 avanza con aprovisionamiento offline reproducible y 33 pruebas nuevas, más 3 escenarios CLI. Mantener abierta por verificación UID/FPM/ACL/padres, durabilidad, concurrencia de instalación, recuperación y rotación. DT-055/056/061 conservan evidencia HTTP de laboratorio reejecutada, pendientes entrada real, TLS/FPM/DB/hosting. DT-044 sigue abierta para cuotas reales. No abrir deuda duplicada ni cerrar P0; total 61 tareas. 106 aserciones PHP ejecutadas, 13 escenarios HTTP y 3 CLI separados. Ver 35.

## Actualización 0.24.0
DT-002/006/055/056/061 avanzan con entrada bloqueada e inventario local; no cerrar por prueba PHP -S. DT-060 sigue pendiente de aprovisionamiento real. Verificar docroot efectivo, Apache AllowOverride/rewrite/Options, rutas estáticas y aliases, ACL/padres, procedencia de release, configuración PHP, TLS, MariaDB y pruebas de no exposición antes de cualquier despliegue. No habilitar mediante flag. 28 aserciones nuevas, 11 escenarios HTTP separados; 61 tareas registradas, sin alta redundante ni cierre de P0. Ver 36.

## Actualización 0.25.0
DT-047/055/056/061 avanzan con IdentityEntry y 23 pruebas de contrato; pendientes integración con factory real, emisión, TLS/Host/peer, FPM/DB/hosting. Se preservan los avances de DT-002/006 de 0.24.0; DT-060, DT-001 y panel DT-057/058/059 abiertos. Total 61 tareas; ningún cierre ni alta redundante. Ver 37.

## Actualización 0.26.0
DT-029 avanza con auditor parcial de inventario, motor/collation, claves primarias/únicas y FK ordenadas; 276 aserciones sintéticas. Pendientes columnas, defaults, CHECK, índices no únicos, ledger y checksum, triggers, privilegios, integridad y enforcement real. DT-023/027/028/030 siguen pendientes de MariaDB aislada y restauración, DT-055/056/061 de integración real, DT-001 de protección de rama. No agregar deuda redundante ni cerrar P0. Total 61 tareas. Ver 38.

## Actualización 0.27.0
DT-029 avanza con contrato de columnas y seis índices secundarios, 585 aserciones sintéticas; siguen pendientes CHECK, contenido/checksum/estado del ledger, triggers, permisos, enforcement y datos, compatibilidad de metadatos e índices implícitos en MariaDB. DT-023/027/028/030 y DT-055/056/061 siguen abiertas; DT-001 protección de rama pendiente. Total 61 tareas, sin duplicar ni cerrar P0. Ver 39.

## Actualización 0.28.0
DT-029 avanza con CHECK y ledger, 52 aserciones sintéticas. Pendientes privilegios, triggers/rutinas, integridad de filas, enforcement, visibilidad completa, formatos de metadatos e índices implícitos de MariaDB. DT-023/027/028/030 y DT-055/056/061 siguen abiertas; DT-001 protección de rama pendiente. Total 61 tareas, sin altas redundantes ni cierres P0. Ver 40.

## Actualización 0.29.0
DT-029 avanza con objetos visibles, checks de sesión y grants directos de login/logout; 97 aserciones sintéticas. Pendientes visibilidad completa, roles heredados/implícitos, privilegios efectivos y suficiencia de grants (incluido SELECT FOR UPDATE), objetos fuera de esquema, enforcement e integridad de filas en MariaDB. DT-023/027/028/030 y DT-055/056/061 siguen abiertas; DT-001 protección de rama pendiente. Total 61 tareas, sin altas redundantes ni cierres P0. Ver 41.

## Actualización 0.30.0
DT-023/027/028/029/030 avanzan con laboratorio reproducible preparado y 80 pruebas de barreras. Mantener abiertas hasta ejecución de motor, auditorías, permisos efectivos, CHECK/FK, transacciones y restore. Revisión de errores MariaDB 1142/4025/1452, visibilidad e índices implícitos pendiente. DT-055/056/061 y DT-001 siguen abiertas. Total 61 tareas registradas; sin alta redundante ni cierre de P0. Ver 42.

## Actualización 0.31.0
DT-010/013/014 avanzan con primer editor piloto y 12 diseños renderizados; 298 por crear y 310 por aprobar. DT-010: pendiente schema cliente/servidor, renderer/edición completa, undo/redo persistente, media (validación real, límites, EXIF, licencia), a11y, XSS y autorización. DT-013: demo anónima pública aislada, cuotas y no efectos. DT-014: 310 base originales, QA por idioma/dispositivo, licencias y fichas. DT-012/015/018 pendientes SEO, integraciones, ES/EN/PT. DT-032 borradores persistidos y DT-057/058/059 panel pendientes. Gates MariaDB y hosting no cerrados, DT-001 rama sin protección. Total 61 tareas registradas, sin alta redundante ni cierres P0. Ver 43.

## Actualización 0.32.0
DT-010/013/014 avanzan con cuatro refinamientos y prueba de ornamentos, no cierran. Exigir comparación visual real de referencias, revisión humana por base, recursos originales/licenciados, editor completo (incluidos ornamentos y capas), a11y, animaciones y responsive, i18n y módulos reales. 12 pilotos, 298 por crear, 310 por aprobar. DT-012/015/018/032 y panel DT-057/058/059 abiertos; 61 tareas, sin alta redundante. Gates DB/hosting y protección de rama pendientes.

## Actualización 0.33.0
DT-010/013/014 siguen abiertas; 50 briefs, 12 pilotos, 38 por crear, 50 por aprobar. Exigir assets originales/licenciados, editor completo, revisión de 1.225 pares, evidencia responsive e i18n, comparación visual real con referencias. DT-012/015/018/032 y panel pendientes; sin cierres ni alta redundante.


## Actualización 0.34.0
Meta vigente: 50 diseños, hitos 12/25/40/50; 12 pilotos, 38 pendientes, 0 aprobados. Las metas anteriores son históricas. Gate artístico vigente: seis criterios 0–5, mínimo 27/30 y ninguno inferior a 4, revisión humana y gates técnicos/licencias adicionales. Sin nueva validación Chromium/PHP ni producción.

DT-014 sigue P0: validar los ocho estudios refinados en Chromium, recursos originales y licenciados, edición completa y evidencia de tarjeta/micrositio. No cerrar ninguna deuda por CSS o documentación.


## Actualización 0.35.0 — niveles de riqueza visual
Cada base tiene tres perfiles: minimalista, intermedio y avanzado. Meta 50 bases únicas y hasta 150 presentaciones, no 150 bases. Studio piloto: selección reversible en estado local, conserva textos, imágenes, paleta y bloques; exportación JSON incluye density y motion. Intermedio por defecto; avanzado añade capas decorativas y animaciones CSS acotadas, con apagado explícito y prefers-reduced-motion. Son prototipos compartidos, no tres direcciones artísticas finales por base. Pendientes: recursos temáticos originales por nivel, coreografía de apertura y scroll, transiciones específicas, tarjeta coherente, QA 36 variantes piloto y 150 finales, rendimiento móvil, accesibilidad y revisión humana. No desplegar.

DT-014/010 siguen P0: validar los tres niveles por base, conservar datos al cambiar, undo/redo, exportación, contraste, movimiento y límites de rendimiento. Sin cierre.


## Actualización 0.36.0 — arte temático avanzado
Los 12 pilotos reciben motivos vectoriales propios de geometría fija y 12 entradas animadas diferenciadas por composición. Se reemplazan los glifos decorativos compartidos por SVG DOM sin markup de usuario; 16 motivos acotados en márgenes, animaciones finitas, sin red. Conserva niveles, controles de ornamento y movimiento reducido. No equivale a ilustración comercial final, apertura cinematográfica, scroll coreografiado ni validación visual. Pendiente Chromium, PHP, contraste, edición, rendimiento y revisión humana; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobados, NO-GO.

DT-014/010: mantener abiertos; verificar 36 combinaciones de piloto, ausencia de solapamiento, apagado de efectos, reduced-motion y coherencia con tarjeta. Sin cierre.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. DT-010/013/014 y tarjeta/publicación siguen abiertas; faltan foto, QR, exportación de tarjeta, capas completas, comparación visual, accesibilidad y QA real. Sin cierres ni altas redundantes.


## Actualización 0.38.0 — transiciones de recorrido
Se preserva la tarjeta/apertura explícita de 0.37.0 (384209d) y su foco. Studio incorpora control independiente de transiciones, efecto de entrada al abrir en avanzado y desplazamientos breves por composición al llegar a secciones; IntersectionObserver de un uso por sección y desconexión al reconstruir. No se oculta contenido; minimalista sin scroll animado, intermedio suave, avanzado temático. Respeta apagado global y reduced-motion. 50 bases / 150 presentaciones objetivo, 12 pilotos / 36 variantes, 0 aprobados. Sin nueva ejecución Chromium/PHP ni aprobación humana; no desplegar.

DT-010/014: ejecutar pruebas de scroll, apertura, teclado/foco, contraste, ausencia de clipping, observador desconectado, apagado independiente y movimiento reducido. Pendientes arte final, parallax y coreografía de apertura completa. No cerrar.


## Actualización 0.39.0 — demostración botánica
Herbario de amor dispone de un estudio artístico HTML independiente en `studio/demos/herbario-de-amor.html`, enlazado desde el Studio. Tres niveles, geometría vectorial original, apertura explícita, navegación y RSVP simulado sin persistencia ni red. Prueba local de la demo en Chromium: 12 combinaciones de 390/1100 px, tres niveles y dos preferencias de movimiento; apertura, foco, reset, ausencia de overflow global y solicitudes HTTP(S). No se reejecutó el Studio integrado ni PHP. La demo no es todavía el renderer editable de producción, no incrementa el catálogo y no acredita aprobación artística ni publicación. 50 bases objetivo, 12 pilotos, 36 presentaciones piloto y 0 aprobaciones. NO-GO.

DT-010/014 permanecen abiertos: portar el arte a esquema y renderer editable, sustituir textos fijos por datos de evento, integrar tarjeta/exportación y módulos reales, ampliar QA, mejorar riqueza avanzada y revisar visualmente. El SVG de la demo se adapta mediante escalado no uniforme; revisar geometría en móvil. No cerrar por smoke test.


## Actualización 0.40.0 — catálogo tipográfico ampliado
Inventario Fontsource fijado por blob: 2.192 familias/IDs publicados, 2.183 paquetes estáticos y nueve sólo variables; 16 pilas locales como fallback. Selector buscable, dos fuentes independientes y controles globales de peso, cursiva, escala, tracking, interlineado y alineación; tarjeta y micrositio comparten estado. Las familias no instaladas aparecen deshabilitadas. Instalador npm opt-in por IDs o --all, versiones fijadas, sin scripts, licencias permitidas y textos conservados, CSS local bajo demanda; preview generado separado con CSP de mismo origen. No se descargaron paquetes en esta sesión por falta de red del entorno; no se acredita cobertura real ni QA Chromium/PHP. Pendientes licencia individual, instalación completa, cobertura ES/EN/PT, editor por elemento, exportación, rendimiento y revisión humana. NO-GO. Ver docs/48-tipografias.md.

DT-010/014/018: instalar, validar licencias por familia y comprobar cobertura, pesos, fallbacks, contraste, métricas y exportación; no contar inventario como fuentes disponibles. Portar el arte integral de Herbario sigue pendiente. Sin cierre de P0.


## Actualización 0.41.0 — colores RGB y recientes
Selector reutilizable para todo campo de color del Studio (fondo, texto, acento y tarjetas): paleta nativa, HEX y RGB entero 0–255, validación y aplicación explícita. Historial compartido de hasta 30 colores distintos, más recientes primero, normalización HEX, sin registrar valores iniciales ni cambios de plantilla/undo. Persistencia local por navegador/origen mediante localStorage, alternativa en memoria si falla; borrar historial manualmente. No sincroniza cuentas ni incluye historial en JSON del evento. Pruebas preparadas, comprobación estática únicamente; no se acredita QA Chromium/PHP. Pendiente integración por elemento, capas artísticas y producción. NO-GO. Ver docs/49-colores-rgb.md.

DT-010/014: comprobar RGB/HEX, deduplicación, expulsión del 31.º color, persistencia/restricciones de almacenamiento, foco, contraste y edición por elemento; aislar historial por cuenta en futuro editor autenticado. Sin cierre de bloqueantes.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. DT-010/013/014 y media/tarjetas permanecen abiertas. Se avanza en encuadre y visibilidad compartidos; faltan validación de imagen, exportación, controles avanzados, QA y evidencia visual. Sin cierres ni altas redundantes.


## Actualización 0.43.0 — rueda cromática RGB
Por pedido del usuario se reemplaza el selector nativo por rueda cromática completa (tono/saturación) y plano bidimensional de saturación/luminosidad, estilo selector gráfico de diseño, sin sliders. Clic/arrastre aplica al completar gesto; teclado, RGB y HEX siguen disponibles; cancelación restaura valor aplicado. Se conservan los 30 recientes únicos y persistencia local, sin registrar movimientos intermedios. Componente común para fondo, texto, acento y tarjetas; futuro arte por capas pendiente. Se preserva fotografía/encuadre de 0.42.0. Pruebas de navegador ampliadas, no ejecutadas; sin nuevas aprobaciones ni despliegue. Ver 49. NO-GO.

DT-010/014: validar precisión del círculo/plano, tacto, cancelación de pointer, teclado, contraste y almacenamiento; extender componente común a capas futuras. Portar arte botánico al renderer sigue pendiente. Sin cierre.


## Actualización 0.44.0 — arte botánico editable
Herbario de amor incorpora dos ilustraciones vectoriales proporcionales compartidas por portada y tarjeta, con capas independientes de follaje, flores y destellos, seis campos nuevos de estado, rueda cromática RGB/HEX y 30 recientes. Minimalista sin atlas, intermedia seis ramas/dos flores, avanzada catorce ramas/ocho flores/32 destellos si están habilitados. Animaciones finitas y movimiento reducido. Se conserva fotografía/encuadre y tipografía. El SVG sigue siendo fijo y no permite editar cada pétalo ni posición. Sintaxis JS comprobada; prueba Chromium preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 36 variantes y cero aprobaciones. No desplegar. Ver 51.

DT-010/014: traslado parcial de Herbario al Studio; verificar capas, visibilidad, contraste, móvil, exportación, undo/redo, foto y accesibilidad. Falta geometría editable por elemento, composición de capítulos de la demo y revisión humana; no cerrar P0.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. DT-010/013/014 siguen abiertas: cuatro láminas adicionales, faltan revisión visual, licencias/procedencia, editor de capas, refinamiento tipográfico, recursos restantes, QA y 38 pilotos. Sin cierres ni altas redundantes.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. DT-010/013/014 siguen abiertas: cobertura temática de doce pilotos, faltan edición completa por capa, recursos finales, evaluación humana, QA navegador, 38 bases y gate de publicación. No se cierran tareas por conteo de nodos.


## Actualización 0.47.0 — inspector de objetos botánicos
Herbario: 54 objetos estables, desplazamiento X/Y, escala, rotación, opacidad, orden relativo por lado, visibilidad, movimiento y color con rueda RGB/HEX y 30 recientes. Herencia de capa, reset por objeto, undo/redo y exportación JSON; tarjeta y portada comparten estado. Se conserva íntegra la colección de doce pilotos con arte temático de 0.46.0. Sin arrastre directo ni edición de pétalos. Sintaxis y DOM simulado comprobados para el atlas; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Ver 54. NO-GO.

DT-010/014: validar inspector, límites, orden, undo/redo, exportación, foco, clipping, contraste y movimiento; arrastre directo, edición de pétalos y otros estilos pendientes. No cerrar.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. DT-010/013/014 siguen abiertas: 219 nuevos objetos editables y 54 botánicos previos, falta QA integral, edición interna/arrastre, arte profesional y revisión, 38 bases y gates técnicos. Sin cierres.


## Actualización 0.49.0 — edición directa en lienzo
Herbario incorpora modo explícito Mover ornamentos, selección en el SVG y arrastre de ramas/flores/destellos visibles, indicador de selección y sincronización del inspector. Coordenadas locales por matriz inversa (incluido lado derecho reflejado), límites existentes, borrador visual y un commit de undo por gesto completado; Escape/cancelación revierte, edición no exporta selección. El modo suspende animación del atlas y no afecta apertura ni foto; se desactiva en minimalista o sin ornamento. Se conserva el inspector de 219 objetos de once láminas y 54 botánicos (273 total). Arrastre sólo botánico; tiradores de escala/rotación, teclado directo y otros estilos pendientes. Sintaxis y matemática comprobadas; nueva prueba Playwright preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, cero aprobadas. Ver 56. NO-GO.

DT-010/014: validar hit testing, gestos táctiles, pointer capture/cancel, clipping y matriz reflejada, navegación y foco, undo/redo, rendimiento y exportación. Tiradores, teclado directo y otras láminas pendientes. Sin cierre.


## Actualización 0.50.0 — tiradores de transformación
Modo Mover ornamentos de Herbario: contorno de selección, tirador cuadrado de escala uniforme y circular de rotación, tamaño ajustado a pantalla, origen local SVG compartido con inspector, rotación opcional en pasos de 15° con Shift. Un gesto confirmado = un cambio en historial; Escape/cancelación conserva el estado previo. Las marcas de edición son efímeras, no se exportan ni aparecen fuera del modo. Se conservan 273 objetos por inspector y arrastre sólo de Herbario. Sintaxis JS y nueve comprobaciones matemáticas ejecutadas; prueba de navegador preparada, no ejecutada. Falta validar hit testing, tiradores recortados, escala táctil, rotación reflejada, otras láminas y QA integral. 50 bases objetivo, 12 pilotos, cero aprobadas. Ver 57. NO-GO.

DT-010/014: validar hit testing de tiradores, tamaños extremos, clipping, reflejo derecho, pointer capture/cancel, Shift, teclado/inspector y undo/redo. Faltan guías magnéticas, selección múltiple, extensión de lienzo a otras láminas y revisión visual. No cerrar.


## Actualización 0.51.0 — edición directa en doce pilotos
El modo Mover ornamentos se extiende a las once láminas vectoriales: selección, arrastre, escala uniforme y rotación con Shift a 15°, usando los mismos overrides del inspector. Contorno y tiradores son hermanos del objeto para no modificar su pivote CSS. Coordenadas SVG, límites de lámina ±100, historial por gesto y cancelación; tarjeta/micrositio comparten estado. Se conserva Herbario y 273 objetos editables. Sintaxis JS y seis comprobaciones matemáticas ejecutadas; prueba Playwright de once estilos preparada, no ejecutada. Pendiente hit testing, recorte de tiradores, táctil, foco, contraste, guías, agrupación y QA integral. 50 bases objetivo, 12 pilotos, cero aprobadas. Ver 58. NO-GO.

DT-010/014: edición directa implementada en doce estilos, validar en navegador geometría, captura, gestos, recorte, cambios de resolución, foco, móvil, undo/redo y paridad. Guías magnéticas, selección múltiple, agrupación y QA pendientes. No cerrar.


## Actualización 0.52.0 — guías magnéticas
Modo de edición de los doce pilotos con guías de alineación a bordes/centros de objetos visibles del mismo SVG y de su viewBox, tolerancia de seis píxeles CSS, proyección local y límites existentes. Guías independientes por eje, botón de activación y Alt para desplazamiento libre; Shift conserva giro de 15°. Sólo durante arrastre; candidatos congelados por gesto, un cambio de historial, limpieza al cancelar o confirmar. No cruza atlas botánicos ni alinea con texto/foto; no hay distribución o agrupación. Sintaxis y ocho casos matemáticos ejecutados; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 59. NO-GO.

DT-010/014: validar proyección, precisión con offsets enteros, escalas, reflejo, hit testing, tacto, Alt, limpieza y rendimiento de guías. Faltan alineación entre SVG, texto/foto, distribución, agrupación y QA integral. No cerrar.


## Actualización 0.53.0 — precisión de selección y movimiento accesible
Umbral de tres píxeles CSS antes de aplicar arrastre/ajuste magnético: clic sin movimiento sólo selecciona. Controles de desplazamiento por botones y teclado, pasos de 1/10 unidades, límites del inspector y sentido visual correcto en atlas derecho reflejado. Movimiento libre sin imán, historial por acción y estado común tarjeta/portada; controles no exportables. Conserva doce pilotos y 273 objetos. Sintaxis y ocho casos lógicos ejecutados; prueba Playwright preparada, no ejecutada. La demostración en línea anterior falló en el cliente de chat, no demuestra un fallo del Studio; sustitución de la vista ilustrativa independiente. Pendiente QA real de gestos, foco, táctil, selección múltiple y panel de capas. 50 bases objetivo, cero aprobadas. Ver 60. NO-GO.

DT-010/014: verificar clic sin desplazamiento, umbral en táctil, foco, teclado, límites, reflejo y undo. Falta ejecución de suite real, selección múltiple, bloqueo, agrupación y panel de capas. No cerrar.


## Actualización 0.54.0 — panel de capas y selección múltiple
Panel de objetos visibles en los doce pilotos, selección por casillas, seleccionar todos/limpiar, contornos de edición y movimiento conjunto por botones/flechas de 1/10 unidades. Límite común preserva desplazamiento relativo en coordenadas locales, incluso atlas derecho reflejado; un cambio de historial por acción, selección fuera del JSON. Clic directo o inspector vuelven a edición individual. No hay arrastre múltiple, agrupación persistente, orden jerárquico ni duplicación libre. Sintaxis y seis casos de movimiento conjunto comprobados; prueba Playwright preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 61. NO-GO.

DT-010/014: validar casillas, foco, contornos, densidad/visibilidad, límites comunes, espejo, undo/redo, cambio de vista y rendimiento. Pendientes arrastre múltiple, agrupación persistente, bloqueo, distribución, reordenamiento jerárquico y QA integral. No cerrar.


## Actualización 0.55.0 — grupos y bloqueo de transformación
Panel de capas de los doce pilotos: grupos guardados por composición con IDs/nombres automáticos, selección de miembros visibles no bloqueados, desagrupación, bloqueo individual o conjunto y desbloqueo del estilo. El bloqueo impide posición, escala, rotación, orden y reset; conserva color, opacidad, visibilidad y animación. Arrastre/tiradores, inspector y flechas respetan bloqueo; grupos/locks forman parte del estado local y exportación JSON, con undo/redo. Grupos disjuntos, máximo 27 por estilo, sin jerarquía ni transformación grupal por mouse. Los grupos son selecciones reutilizables, no nodos SVG. Sintaxis y seis casos de lógica comprobados; Playwright integral preparado no ejecutado (checkout remoto no accesible desde runtime local). 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 62. NO-GO.

DT-010/014: validar bloqueo en todas las rutas, grupos disjuntos, cambio de estilo/densidad, foco, export/import, undo y rendimiento. Arrastre múltiple, jerarquía, distribución, duplicación libre y QA integrado pendientes. No cerrar.


## Actualización 0.56.0 — arrastre de selección múltiple
Los doce pilotos permiten arrastrar un miembro marcado para mover conjuntamente objetos visibles desbloqueados, incluidos grupos recuperados. Se congelan offsets iniciales; límites comunes, espejo derecho y borrador DOM; contornos actualizados durante gesto. Escape/pointercancel restauran todos, clic sin movimiento no cambia historial; una confirmación = una entrada. Se conserva selección, color, locks y estado compartido. Arrastre múltiple sin imán, giro/escala grupal ni jerarquía. Sintaxis y simulación de traslado, límites, espejo y restauración comprobados; prueba de eventos de navegador preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 63. NO-GO.

DT-010/014: verificar captura real, tacto, cancelación de todos, grupos reflejados, selección y bloqueo; imán grupal, distribución, duplicación y jerarquía pendientes. No cerrar.


## Actualización 0.57.0 — duplicación experimental
Copias de SVG propio con IDs y overrides independientes, desplazamiento acotado, máximo 54 copias por estilo, historial atómico y estado compartido tarjeta/micrositio. Excluye bloqueados. No clona grupos como entidad ni permite eliminar copias individualmente aún. Prueba lógica preparada; ejecución, integración y QA real pendientes. Sin nuevas plantillas ni aprobaciones. NO-GO.


## Actualización 0.58.0 — eliminación de copias
Elimina únicamente copias visibles desbloqueadas seleccionadas; conserva originales, limpia overrides y referencias a grupos, disuelve grupos de menos de dos miembros y registra una operación de historial. Sin eliminación de originales ni copias ocultas desde capas. Prueba lógica preparada; ejecución y navegador pendientes. NO-GO.


## Actualización 0.59.0 — escala grupal experimental
Botones ±10% sobre selección visible desbloqueada dentro de un único SVG. Escala uniforme y desplazamiento de pivotes alrededor de su media; se rechaza toda operación fuera de límites, con redondeo entero. Una entrada de historial. No cruza atlas, no hay tiradores grupales ni rotación grupal. Prueba lógica preparada, ejecución y QA navegador pendientes. NO-GO.


## Actualización 0.60.0 — rotación grupal experimental
Botones ±15° en una selección visible desbloqueada de un único SVG; pivote medio, inversión angular en atlas reflejado, rechazo conjunto de límites y una entrada de historial. Conserva escala, duplicación y borrado. No hay tiradores, transformación entre atlas ni imán grupal. Prueba lógica preparada; ejecución integral pendiente. NO-GO.


## Actualización 0.61.0 — alineación y distribución experimental
Alineación por pivotes X/Y y distribución equidistante de pivotes X/Y (mínimo tres miembros), en un único SVG, selección visible desbloqueada, rechazo atómico fuera de límites, historial único. No equivale a distribución por huecos entre bordes ni alineación entre atlas. Rotación y escala grupal por botones conservadas. Pruebas preparadas, no ejecutadas; sin nuevas bases ni aprobación comercial. NO-GO.


## Actualización 0.62.0 — imán grupal y runner
Arrastre conjunto con guías de bordes/centros de la unión de selección en un único SVG; excluye miembros seleccionados de candidatos, tolerancia previa de seis píxeles CSS, límites comunes, Alt libre y limpieza al cancelar. Entre atlas sigue libre. Runner separado scripts/test-studio.sh para sintaxis y seis suites lógicas; --browser ejecuta suites restantes. Preparado, no ejecutado en este entorno. Sin nuevas bases ni aprobaciones. NO-GO.


## Avance backend v0.62.0 — resumen RSVP
RsvpSummary calcula invitaciones, cupos/personas invitadas, confirmadas, rechazadas y pendientes desde snapshots previamente autorizados. Rechaza duplicados y datos inconsistentes; límite provisional un millón de personas. Confirmación final libera acompañantes no confirmados, contabilizados como rechazados. Núcleo puro sin persistencia, permisos, endpoint ni outbox. Lint y 15 comprobaciones ejecutadas localmente con PHP 8.4.24 sobre el código de este componente (ruta de require adaptada al laboratorio). DT-057/058/059 permanecen abiertas. QA integral, 38 bases y aprobación artística pendientes. NO-GO.


## Avance v0.62.0 — cronograma experimental
EventSchedule valida intervalos UTC canónicos, IDs únicos, visibilidad y títulos; ordena actividades y detecta solapamientos (intervalos semiabiertos), incluidos cruces de medianoche. Proyección de invitados omite privados y metadatos internos; no sustituye autorización. Límite provisional 500 actividades. Sin persistencia, CRUD HTTP, conversión IANA ni UI. 14 comprobaciones preparadas, no ejecutadas en esta intervención. DT-057/058/059 y gates de producción abiertos. NO-GO.

Nota de evidencia: la ejecución histórica de 15 pruebas RSVP requiere reproducción independiente; no se verificó en esta intervención.


## Avance v0.62.0 — lista de deseos
Wishlist valida y ordena regalos/experiencias, cantidad, prioridad, estado deseado/reservado/recibido, privacidad por defecto y enlaces HTTPS sin credenciales. Proyección explícita sin actor ni metadata interna. No realiza fetch, pagos, reservas, autorización, CRUD o persistencia. Límites provisionales: 500 ítems, 10000 unidades, prioridad 1–5. Lint PHP 8.4.24 y 20 comprobaciones locales aprobadas; verificar blobs publicados contra evidencia local. DT-057/058/059 siguen abiertas. QA integral, 38 bases y aprobación artística pendientes. NO-GO.


## QA de componentes del organizador — v0.62.0
PHP CLI 8.4.24: lint de seis archivos y 49 comprobaciones aprobadas (RSVP 15, cronograma 14, wishlist 20), ejecutadas sobre copias con SHA-1 de blob idéntico al remoto. No es una corrida integral. Sin DB, HTTP, SMTP, UI ni autorización integrada. DT-057/058/059 siguen abiertas; ningún gate de lanzamiento cerrado. NO-GO.


## Avance v0.62.0 — bandeja del organizador
GuestInbox separa mensajes privados y buenos deseos; valida UTF-8, estados, IDs, fecha y límites; ordena por fecha y cuenta no leídos no archivados. Sólo comparte deseos aprobados no archivados si el anfitrión habilita expresamente la vista; no expone remitente, ID interno ni estados privados. Texto sin escapar: el renderer deberá escapar según contexto. Máximos provisionales 1000 registros y 4000 bytes por mensaje. PHP 8.4.24: lint y 18 comprobaciones aisladas aprobadas. Sin CRUD, persistencia, permisos, moderación activa, SMTP ni UI. DT-057/058/059 abiertas, sin cierre de gates. NO-GO.


## Avance v0.62.0 — intención de notificación
NotificationIntent define una intención pura para confirmación/cambio RSVP, mensajes y deseos; clave SHA-256 estable por workspace, evento, ocurrencia, destinatario y tipo, independiente del idioma ES/EN/PT. Sin cuerpo privado, email ni token; IDs deben proceder de estado autorizado. No deduplica por sí mismo: falta restricción UNIQUE persistente, outbox atómico, revalidación de permisos, lease, retry y SMTP. Lint y 15 comprobaciones aisladas ejecutadas con PHP 8.4.24; DT-058 permanece abierta. NO-GO.


## Avance v0.62.0 — autorización del organizador
OrganizerAccess: política pura para propietario activo, verificado y miembro OWNER activo, con igualdad estricta de actor/propietario, workspace y evento, IDs hexadecimales de 32 caracteres y estados DRAFT/PUBLISHED/UNPUBLISHED. Deniega archivados, suspendidos y colaboradores hasta política específica. El snapshot debe provenir de servidor y resolverse bajo transacción; no es autorización HTTP ni prueba de aislamiento real. Lint y 18 comprobaciones ejecutadas con PHP 8.4.24 en laboratorio local; blobs pendientes de cotejo remoto. DT-004/032/057/058/059 abiertos. NO-GO.


## Avance v0.62.0 — composición del dashboard
OrganizerDashboard compone RSVP, progreso de asistencia, agenda, wishlist y bandeja mediante OrganizerAccess. Comprueba autorización antes de procesar datos y rechaza snapshots y filas con ámbito workspace/evento discordante o incompleto. Sólo modelo interno de lectura; el futuro store debe obtener el snapshot y la autorización coherentemente bajo transacción. No hay ruta HTTP, persistencia, interfaz, ni permiso de colaboradores. Lint y 20 comprobaciones ejecutadas en PHP 8.4.24 con componentes reales locales, pendientes de cotejo de blobs. DT-004/032/057/058/059 abiertas. NO-GO.


## QA consolidado del organizador — v0.62.0
PHP CLI 8.4.24: lint de ocho componentes y siete suites; 120 comprobaciones ejecutadas y aprobadas (RSVP 15, agenda 14, wishlist 20, bandeja 18, notificación 15, autorización 18, dashboard 20). Los componentes y pruebas de integración coinciden con los blobs remotos; las suites anteriores se reejecutaron sobre las copias previamente cotejadas. Dashboard interno compuesto y limitado a propietario activo, verificado, con ámbito estricto por fila. No hay store transaccional, ruta HTTP, UI, SMTP ni evidencia de aislamiento real. DT-004/032/057/058/059 abiertos. Esta sección reemplaza el estado de evidencia anterior, no los contratos. NO-GO.


## Migración obligatoria a PHP 8.5 — v0.62.0
Runtime objetivo PHP 8.5.x de 64 bits para desarrollo, QA y producción. Política PhpRuntime central, check CLI y preflight coherentes; runner usa PHP_BIN (un único ejecutable, por defecto php) y aborta antes de lint/pruebas si no cumple. PHP 8.6+ requiere revisión explícita. Evidencia local PHP 8.4.24: lint de tres archivos nuevos, 10 comprobaciones de política y rechazo real exit 1. Esto NO acredita compatibilidad ni ejecución bajo 8.5. Pendientes instalación PHP 8.5, revisión de API/deprecaciones, extensiones, regresiones, SAPI/FPM, cron, MariaDB y Hostinger. DT-002/017/027 y demás bloqueantes abiertos. NO-GO.


## Revisión transversal de los 61 ítems — 2026-12-10
Todos permanecen abiertos hasta evidencia de aceptación; se preservan sus requisitos individuales anteriores.

| IDs | Estado vigente y siguiente evidencia |
|---|---|
| DT-001 | Remoto actualizado sin force; verificar política de protección, integración y revisión. |
| DT-002,017,027 | PHP 8.5 obligatorio, incluido DatabaseConfig::connect; runner estricto y configuración canónica con identidad de archivo. 11 checks de seguridad. Faltan intérprete/extensiones, ejecución integral, FPM/cron, MariaDB y hosting. |
| DT-003,019,024–026,031,033–039,043–056,060–061 | Identidad parcial; completar login/alta/verify/reset, cuotas, MFA/OIDC, sesiones, HTTP, secretos, revocación y pruebas reales. |
| DT-004,023,028–030,032 | Borrador 002, bootstrap PDO y ejercicio DB desechable preparado; sesión revalidada en SQL y CAS. 001 no modificado. Ejecutar ejercicio real y aceptar migraciones, roles, permisos, aislamiento, locks y concurrencia. |
| DT-005,006,040 | Emisión, canje, revocación e inventario owner, lector de revisión publicada, API y panel owner, vista invitado con RSVP familiar, mensajes y deseos moderados y montaje sandbox implementados. 008–010 sin aplicar. Pendientes autorización/SQL/HTTP real, aislamiento A/B y concurrencia, entrega segura/retención de credenciales y recibos, agenda/wishlist de invitado, media, cache/revocation, URLs públicas/SSR y metadata comercial. |
| DT-007,009,020,022 | Cotización, checkout/cancelación, claim durable, conciliación/ledger, derechos y publicación/retirada implementados parcialmente en PDO. 005–008 sin aplicar. Pendientes SQL/concurrencia, admin/RBAC, mercados/precios, webhook autenticado y proveedor, sandbox, revocación gratuita y aceptación integral. |
| DT-008 | BackupEnvelope/CLI V1 y V2 streaming hasta 1 GiB con restore a archivo nuevo, 240 checks sintéticos reejecutados; faltan snapshot integral, almacenamiento externo, retención, restore MariaDB real, RPO/RTO y aceptación PHP 8.5. [71](71-backup-artefactos.md). |
| DT-010,013,014,041 | Studio: 50 pilotos, 0 bases por implementar, cero aprobadas; 1152 wrappers vectoriales recontados y 54 botánicos históricos, fix duplicación. Import/export JSON local, persistencia privada, guardado directo, historial/restore y PNG normalizado disponibles en laboratorio; renderer invitado comparte estilos, arte y media autorizada con Studio. Pendientes jerarquía, aceptación media/retención/cuotas, PDF/QR, QA visual e interacción, licencias y aprobación. |
| DT-011,042 | Remember, outbox de invitaciones, SMTP/ICS y consentimiento pendientes. |
| DT-012 | SEO/GEO y CMS, privados excluidos, contenidos y auditoría pendientes. |
| DT-015 | Mapas/música/LookBook/calendario integrados y licencias pendientes. |
| DT-016 | Legal, retención, incidentes y borrado comprobado pendientes. |
| DT-018 | ES/EN/PT integral pendiente. |
| DT-021 | Marca/dominio/TLS y registro comprobados pendientes. |
| DT-057,058,059 | CRUD owner de agenda/wishlist, moderación, invitaciones/cupos y RSVP integrados en API/UI de laboratorio. 340 checks PHP y recorrido Chromium/loopback. Outbox claim/fencing/cuarentena preparado. Meta de asistencia y preferencia de deseos integradas con PDO/API/UI; 191 checks de regresión afectados. Alta/restauración privada de eventos, filtros, CSV wishlist, metas monetarias y preferencias con implementación de laboratorio. RSVP familiar y mensajes/deseos de invitado integrados en API/UI sandbox; outbox y dedupe en transacción. Faltan aceptación SQL real, concurrencia, permisos de colaboradores, agenda/wishlist invitados, retención y envío/worker real. |

La tabla cubre 001–061. No se agrega ni cierra un ID por duplicar tareas; el estado detallado de evidencia está en [70](70-estado-vigente.md).

### Evidencia y cobertura actuales

Ver [70](70-estado-vigente.md) y [10](10-qa-operaciones.md): 340 checks del organizador y 11 de configuración privada reejecutados en PHP 8.4.24, más recorrido HTTP/Chromium sintético. No aceptación PHP 8.5 ni motor MariaDB. Los 61 ítems siguen abiertos; se avanzaron subtareas pero no se cierra un gate por una implementación parcial.


Incremento de preferencias: PHP 8.4.24: 191 comprobaciones ejecutadas sobre los blobs exactos de las cinco suites afectadas (settings 41, lectura 23, router contenido 50, dashboard 31, escritor contenido 46); 50 adicionales del backup offline, total 241 de esta intervención. No sumar a las 340 históricas como una única corrida. Sintaxis JS del panel verificada en V8; regresión Chromium ampliada y casos MariaDB preparados, no ejecutados. Sin aceptación PHP 8.5 ni SQL real. DT-057/058/059 y restantes gates siguen abiertos; 61 ítems abiertos.


DT-058: orquestador de lotes, contrato de transporte y resolución de consentimiento, mensajes mínimos ES/EN/PT, doble elegibilidad y fencing integrados. 81 checks con dobles ejecutados en PHP 8.4.24. Faltan resolución real y preferencias persistentes, SMTP, cron, límites temporales, MariaDB y pruebas de revocación concurrente. [72](72-worker-outbox.md). Sigue abierto.


Grulla de papel (22 wrappers SVG) y Estancia del sur (29): fragmentos exactos cotejados, Chromium aislado a 320/1100 px, límites geométricos y unicidad de IDs. Factory real de 15 láminas ejecutada en V8 con DOM simulado: 7076 aserciones de estructura/atributos/transformación/determinismo, 325 wrappers vectoriales recontados; 54 botánicos son evidencia histórica (379 total estimado). JavaScript completo compilado; inventario de 50 conceptos, 16 estilos/perfiles y órdenes de ocho bloques únicos, 34 pendientes y 0 aprobados. Regresiones de navegador ampliadas por inventario compartido, no ejecutadas integralmente. Sin gate artístico, contraste integral ni aprobación comercial. DT-010/013/014/041 abiertos.


Formato V2 streaming: Sodium secretstream XChaCha20-Poly1305, bloques de 64 KiB, registro final obligatorio incluso para múltiplos exactos, máximo 1 GiB por artefacto. Verificación sin salida, restauración privada sin publicación hasta autenticar todo y cotejar EOF/identidad. V1 y sus comandos se conservan. PHP 8.4.24: lint de los dos PHP, 190 comprobaciones V2 y 50 V1 aprobadas, incluyendo 32 MiB + 19 bytes bajo memory_limit=12M, alteración/reordenamiento/truncamiento, clave errónea, formatos cruzados, permisos y limpieza. No se probó copia de 1 GiB completa ni SQL real; DT-008 abierto. No cerrar DT-008: consistencia multiarchivo, almacenamiento/retención y restore de aplicación pendientes.

DT-010/041: importación local v1 y validación compartida de fotos incorporadas. 62 comprobaciones del esquema ejecutadas en V8 con factories reales y DOM simulado (16 round-trips base, capas y rechazos); 12 comprobaciones de imágenes y ocho de transacción asíncrona en Chromium aislado con adaptador simulado para la UI. JavaScript completo compilado. Regresión de navegador integral preparada, no ejecutada. No aceptación del esquema de servidor ni persistencia. Permanecen abiertos: validación de servidor, persistencia CAS, migración, recodificación/EXIF, exportación final y QA real. [Contrato de importación local](73-importacion-studio.md).

DT-058: Transporte SMTP de TLS implícito (TLS 1.2/1.3, verificación de CA y hostname, AUTH PLAIN sólo dentro de TLS, MIME UTF-8/base64, tiempo acotado de I/O y clasificación de resultado final DATA). 55 comprobaciones ejecutadas en PHP 8.4.24 y servidor TLS sintético loopback; blobs exactos cotejados. No SMTP externo, no credenciales reales, no resolver persistente ni cron. El timeout de DNS del sistema puede exceder el plazo interno; no garantiza exactly-once. Ver [contrato](72-worker-outbox.md). DT-058 abierto.


DT-058: borrador 003 y adaptador PDO con opt-in, vínculo a verificación actual, CAS, supresión de backlog y resolución exacta de lease; panel y ruta opcionales. 35 comprobaciones de consentimiento y resolución con PDO simulado; 93 del worker actualizado y 55 del transporte TLS (reejecutadas) en PHP 8.4.24. Blobs de esas suites cotejados, sintaxis JS del panel compilada. Regresiones de router/read store/dashboard y laboratorio MariaDB ampliadas, no ejecutadas. Sin aceptación PHP 8.5, motor, concurrencia, SMTP externo o cron. Pendientes: aceptación de 003, invalidación bajo cambios de propietario/membresía, configuración y cuotas de worker, entrega externa, alerta/conciliación y cron.


DT-058: ensamblaje CLI, configuración privada, deshabilitación explícita, mutex y cuota durable previa a claim implementados. 51 comprobaciones PHP 8.4.24 de configuración, permisos/enlaces, exclusión mutua, redacción, cuota previa a claim y persistencia de presupuesto en archivos reales; blobs nuevos y dependencias FixedWindow/FileRateLimitStore cotejados. Lint de los tres PHP y rechazo CLI sin argumentos exit 2. No ejecución del worker contra DB o SMTP externo, ni aceptación 8.5. Faltan aceptación de DB/SMTP, grants, carga, retención y alertas, cron e invalidación transaccional de identidad/propiedad. [75](75-worker-cli.md).

DT-010/013/014/041: Carta de obsidiana (20 wrappers) y Meridiano (43) incorporan arte original, perfiles, paletas, composición y movimientos propios, compartidos por tarjeta/micrositio. Los fragmentos exactos se verificaron en Chromium aislado a 320/1100 px (cuatro casos); la factory de 17 láminas pasó 10.115 aserciones estructurales en V8 con DOM simulado, 388 wrappers recontados. JavaScript completo compilado. 18 pilotos, 32 por implementar, cero aprobados. Gate artístico, contraste, licencias y QA integral pendientes. Duplicar una sección ahora revalida el presupuesto agregado de imágenes antes de modificar historial, IDs o estado. Ocho casos en V8 con cabeceras PNG sintéticas (límite, referencia extraña, sección sin imagen, datos inválidos y ausencia de mutación). Regresión Chromium con PNG reales preparada, no ejecutada en esta intervención. No cerrar registros.


DT-059: metas monetarias privadas con moneda fija, unidades menores, CAS, historial append-only, proyección y formulario; borrador 004 separado. 65 comprobaciones PHP 8.4.24 con E_ALL y PDO simulado, blobs de código/prueba y dependencia GoalProgress cotejados; 14 aserciones V8 de conversión exacta de importes y compilación JS completa. Pruebas de router, lectura, dashboard, navegador loopback y laboratorio MariaDB extendidas, no ejecutadas. No aceptación PHP 8.5 ni motor. Pendientes: historial consultable/paginado, retención, grants, concurrencia real, presupuesto de impresión y zona horaria integral. No cerrar DT-059.


DT-025/032/057/061: gestión de eventos propios sobre 001, rutas privadas y nuevas reservas de perfiles; alta DRAFT/PRIVATE, CAS, archivo no destructivo. 48 comprobaciones PHP de dominio/PDO simulado y 27 de router real con backend sintético, PHP 8.4.24 E_ALL, hashes Git de código, suites y dependencias cotejados. Smoke Chromium sobre HTML exacto y fetch simulado: crear, editar, conflicto, archivo confirmado, texto literal, móvil 320px y revocación. Regresiones de identidad/CSRF, PHP loopback con navegador y ejercicio SQL ampliadas, no ejecutadas todavía; sin aceptación PHP 8.5/MariaDB. Pendientes: colisiones de perfiles preexistentes, aceptación SQL y grants, concurrencia, paginación, dispatcher/navegación y roles. Todos los registros siguen abiertos.

DT-010/013/014/041: Marea de perlas (28), Vinilo privado (27), Bosque de bolsillo (22) y Primera lluvia (18): cuatro composiciones, paletas y perfiles de movimiento propios con 95 nuevos wrappers originales. Fragmentos SVG exactos verificados en Chromium aislado a 320/1100 px (ocho casos); 12.257 aserciones de factory V8 con DOM simulado sobre 21 láminas, 483 wrappers recontados; JavaScript completo compilado. 22 pilotos, 28 por implementar, cero aprobados. No acredita QA integral ni aprobación artística. Registros abiertos.

DT-010/041: Copia de recuperación local explícita de una sola ranura mediante IndexedDB, con guardar/reemplazar, recuperar y eliminar. No autoguardado, sincronización, cifrado ni recuperación automática; no se modifica edición al borrar. Revalida esquema y presupuesto de imágenes, espera confirmación de transacción y protege contra restauración obsoleta. 12 escenarios aislados en Chromium con IndexedDB/editor/importador simulados; JS completo compilado. Prueba integral con almacenamiento real preparada pero no ejecutada: navegación HTTP/file bloqueada en este entorno. No equivale a persistencia de servidor.

DT-010/041: Autoguardado local voluntario, desactivado al abrir, ranura independiente de la copia manual, debounce 1,5 s después de edición/undo/redo, validación de esquema y fotos, confirmación de transacción, CAS por token, tombstone al eliminar y detención ante conflicto. No restaura automáticamente; exige recuperar/eliminar una copia de otra sesión antes de activar. Cambio/restablecimiento de plantilla e importación desactivan el autoguardado. 21 comprobaciones de controlador y CAS ejecutadas en V8 con IndexedDB serializado simulado; JavaScript completo compilado. Prueba multi-pestaña con IndexedDB real preparada, no ejecutada. Sin persistencia servidor ni certificación comercial. Persistencia servidor, historial durable de múltiples proyectos y aceptación real siguen pendientes. [78](78-autoguardado-studio.md).

DT-015/042: exportación privada puntual del cronograma y enlace de panel implementados. 51 comprobaciones PHP 8.4.24 E_ALL del generador privado, lint y blobs cotejados (incluida dependencia EventSchedule); JS del panel compilado. Regresión de router ampliada, no ejecutada. Sin aceptación de runtime 8.5, MariaDB, SAPI ni clientes de calendario reales. Continúan abiertos: aceptación HTTP/DB, compatibilidad clientes, calendario público y de invitados autorizado, eventos/zonas/sequence, cancelaciones, Remember y entrega por correo. [79](79-cronograma-ics.md).


DT-010/013/014/041: Club terracota (22 wrappers) y Circo de papel (18) añaden composiciones originales, arte editable, perfiles de movimiento y estilos compartidos entre tarjeta y micrositio. Factory V8 con DOM simulado: 13.062 aserciones de estructura/atributos/determinismo/transformación sobre 23 láminas, 523 wrappers recontados. Esquema de importación: 78 aserciones sobre 24 bases y rechazos. JS completo compilado; regresión Chromium ampliada, no ejecutada. Sin aceptación artística ni visual integral. Permanecen abiertos.

DT-010/041: Historial undo/redo: máximo 16 estados y presupuesto estimado de 32 MiB de payload UTF-16 serializado por pila (hasta 64 MiB entre ambas; no es límite de heap). Cada snapshot se clona y su tamaño se cachea mientras permanece inmutable. Se descartan los más antiguos; un estado individual que excede el presupuesto vacía la pila destino para no conservar una secuencia discontinua. Al restaurar se invalida el tamaño cacheado. No afecta la copia manual ni el autoguardado. 12 comprobaciones V8 de límites, evicción, independencia y undo/redo; JS completo compilado. Integración de navegador pendiente. Ver [73](73-importacion-studio.md).


DT-010/013/014/041: Arrecife feliz: mirilla submarina, banco de peces, corales, conchas y burbujas; 23 wrappers editables, composición, paleta y movimiento propios. 25 pilotos, 25 restantes, cero aprobados. 13.740 aserciones de factory V8 con DOM simulado sobre 24 láminas, 546 wrappers recontados; 80 aserciones del importador sobre 25 bases y rechazos. JavaScript completo compilado. Prueba geométrica Chromium ampliada, no ejecutada; gate artístico y QA integral pendientes.

Grupos guardados: añadir/quitar selección de un grupo existente, sin robar miembros ajenos, truncar ni aplicar parcialmente; sólo objetos visibles y no bloqueados para las operaciones de membresía. Máximo 54 miembros al crear/ampliar y 27 grupos; al quedar menos de dos, se disuelve sin borrar objetos ni modificar locks. Un cambio de historial por operación, formato v1 sin cambios. Se conservan grupos grandes previamente importados, que pueden reducirse. 18 comprobaciones V8 del planificador; regresión browser ampliada, no ejecutada. Siguen abiertos.

DT-010/041: descarga HTML autónoma local implementada y validación JSON compacta. 32 aserciones V8 del límite de contenido con DOM simulado, inventario de atributos de 2.435 nodos SVG de las 24 láminas, 25 aserciones Chromium sobre fragmento exacto (hash Git e147d3f8d84014653901b77b32f98d6fa0e8aec7), DOM/validador de foto/CSS sintéticos: texto literal, foto PNG, transformación, exclusión de controles, CSP, 320/1100 px, impresión CSS. JS completo compilado. Suite integral card/site para las 25 bases preparada, no ejecutada. Permanecen abiertos persistencia servidor, exportación física/PDF/QR, enlaces publicados y aceptación integral. [80](80-exportacion-html-local.md).


DT-010/013/014/041: Olivos y piedra (20 wrappers), Crown Nocturne (30), Agua y paloma (17) y Álbum de una vida (14): 81 objetos nuevos, composiciones, paletas y perfiles de movimiento propios compartidos entre tarjeta y micrositio. 29 pilotos, 21 restantes, cero aprobados. 15.859 aserciones estructurales de factory V8 con DOM simulado y compatibilidad de atributos de exportación sobre 28 láminas, 627 wrappers recontados; 88 aserciones de importación para 29 bases y rechazos. Ocho casos de fragmentos SVG exactos en Chromium aislado 320/1100px; se corrigió un recorte de ramas de olivo y se reejecutaron los ocho (hash fragmento final 7bff246478f8cac2cead6be1a4eeaf1a113a4b46). JS completo compilado. Sin aceptación del Studio integral ni aprobación artística. Permanecen abiertos.

DT-059/042: El cronograma de propietario incorpora conversor local explícito: zona IANA, fecha 2000–2100, segundos, selección primera/última ocurrencia ante hora repetida y rechazo de horas inexistentes. Enumeración de offsets de minuto en ±14h y verificación de campos mediante Intl/ICU, sin usar la zona implícita del servidor. Carga UTC existente con roundtrip, aplica ambos campos sólo si el intervalo es válido; no guarda hasta pulsar Guardar/Crear. Persiste UTC como antes: la zona elegida no queda guardada ni se reinterpreta automáticamente. No cambia esquema, router, autorización, ni el ICS. Depende de datos IANA del navegador; no certifica reglas futuras ni offsets históricos subminuto. 30 aserciones V8 con Intl real: Argentina, UTC, Nepal, extremos de zona, DST gaps/folds, Lord Howe, orden de intervalo, formatos, zonas inválidas y roundtrip. JavaScript completo compilado. Regresión HTTP/browser ampliada, no ejecutada. Aceptación PHP 8.5/MariaDB y navegadores objetivo pendiente. Siguen abiertos. [81](81-horario-local-cronograma.md).

DT-005/006/032: Policy::guestMayRead para PRIVATE/INVITE_ONLY exige coincidencia exacta de policyVersion entre snapshot confiable y grant, adicional a live, eventId, scope, expiración y no revocado. Versiones enteras 1..999999999999999999; null de snapshot incompleto deniega acceso privado, incluso si ambos faltan. PUBLIC y reglas de indexación conservan contrato. Volver a una visibilidad anterior no revalida un grant de versión vieja si persistencia incrementa la versión en cada transición. 2.653 aserciones de política pura ejecutadas en PHP 8.4.24 E_ALL: matriz 240 × 11 + 13 casos de versiones, cambios ida/vuelta, ausencia y extremos. Lint y blobs exactos cotejados. Falta resolver versiones/derechos/revisiones/grants mediante persistencia transaccional, emisión/canje/TTL/revocación y autorización HTTP; no se habilitan rutas ni se aplica SQL. Siguen abiertos.


## Incremento: CSV privado de asistencia

Exportación privada RSVP CSV desde el panel y GET exacto `/organizer/{workspace}/{event}/rsvp.csv`: sesión, origen, cuota y snapshot autorizado del propietario reutilizados; no-store, attachment fijo, hasta 5.000 filas y 512 KiB. Columnas ASCII fijas, ID prefijado `id:`, status y conteos coherentes con RsvpSummary; sin contactos, texto libre, tokens ni versiones. CSV vacío con encabezado; errores sin attachment. PHP 8.4.24 E_ALL: 20 comprobaciones del renderer y lint de renderer/suite aprobados; pruebas de router ampliadas no ejecutadas aquí. Sin aceptación PHP 8.5, HTTP/browser, MariaDB ni acceso público. DT-057 sigue abierta.


## Incremento: cuatro nuevas composiciones

Jardín secreto (21 wrappers), Opalina (25), Huellas gigantes (25) y Trazo futuro (32): 103 objetos raíz SVG originales, paletas, composiciones y movimiento propios; edición de objetos y vistas compartidas tarjeta/micrositio. 33 pilotos, 17 por implementar, cero aprobados. Fragmento exacto e8d608f49c38cc90801d3dcfc36aa0f9b84cd578: ocho comprobaciones geométricas Chromium aislado 320/1100 px, tras corregir ancho de selección de trazos verticales. JS completo compilado en V8, 33739 aserciones de factory con DOM simulado, 730 wrappers vectoriales recontados, 3337 nodos comprobados contra la lista de atributos de exportación; 96 aserciones de importación. QA integral del Studio y gate artístico 27/30 pendientes; no son aprobaciones comerciales.


## Incremento: búsqueda y filtros de asistencia/bandeja

Panel propietario: búsqueda de invitaciones por ID y filtro RSVP; búsqueda textual de mensajes insensible a mayúsculas/acentos y filtros combinables por tipo, moderación, lectura y archivo. Fecha UTC y estado visibles, contador accesible y limpieza. Sólo snapshot privado cargado; no persistencia, solicitudes adicionales ni markup de usuario. Ocultar conserva formularios sin guardar; recarga limpia la vista antes de revalidar sesión y reconstruir datos. Fragmento 9cbd83671a09059a6a4793b470b844e44cbf21f7: 18 comprobaciones Chromium aislado (incluida edición conservada, cero coincidencias y texto literal) y JS completo compilado V8. Suite HTTP/browser integrada ampliada, no ejecutada; DT-057 abierto por aceptación de DB, permisos A/B reales y flujo de invitados.


## Incremento: cinco nuevas composiciones

La casa de las rosas (20 wrappers), Ballet de nubes (21 wrappers), Tren de caramelo (31 wrappers), Nido de lino (25 wrappers), Pan y espiga (28 wrappers): 125 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 38 pilotos, 12 por implementar, cero aprobados. JS completo compilado; 40673 aserciones de factory en V8 con DOM simulado, 855 wrappers recontados en 37 láminas, 4029 nodos validados contra atributos de exportación y 106 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas cinco bases; aceptación artística y QA integral pendientes.


## Incremento: hito 50 bases piloto

Sueños de tinta (28 wrappers), Satín eléctrico (29 wrappers), Aurora real (25 wrappers), Cuento de liebres (22 wrappers), Pequeño sol (27 wrappers), Capilla de lino (26 wrappers), Jardín de fe (25 wrappers), Dos anillos (18 wrappers), Última página (28 wrappers), Materia (21 wrappers), Solsticio (23 wrappers), Máscara de Venecia (25 wrappers): 297 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 50 pilotos codificados, 0 por implementar como base, cero aprobados comercialmente. JS completo compilado; 52675 aserciones de factory en V8 con DOM simulado, 1152 wrappers recontados en 49 láminas, 5299 nodos validados contra atributos de exportación y 130 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas doce bases; aceptación artística y QA integral pendientes. Los tres niveles son perfiles de las bases, no 150 plantillas aprobadas.


### Corrección geométrica de Materia y Pequeño sol

Geometría aislada Chromium: Materia y Pequeño sol reprobaron inicialmente por y mínima -9 y -2,576; se corrigieron altura del bloque central y unión tronco/frondas, respectivamente. Cuatro combinaciones aprobadas (320/1100 px, 21/27 wrappers únicos, bounds finitos y sin overflow). Fragmento cotejado con Git 6cd63bef3dd452e0dbc2872283cbb63ebbc6e8b4. El recuento de objetos no cambia; los otros quince pilotos de los dos últimos lotes requieren ejecución de su prueba geométrica; no es QA integral ni aprobación artística.


## Incremento: transformación grupal directa

Tiradores grupales: cuadrado escala uniforme y círculo gira la selección de dos o más objetos desbloqueados dentro de un único SVG. Pivotes locales congelados, Shift cuantiza a 15°, límites atómicos, borrador inválido restaura todos; un gesto válido produce una entrada de historial, cancelación no escribe. Atlas derecho usa matriz local; selección entre atlas conserva botones/arrastre sin tirador común. El exportador HTML elimina los controles. 13 comprobaciones de aritmética ejecutadas en V8 sobre funciones exactas y compilación JS completa; aceptación de interacción Chromium pendiente. DT-013/014/041 siguen abiertas.


## Incremento: etiquetas de grupos y exportación limpia

Renombrado de grupos guardados desde el panel, por ID estable y sin alterar miembros ni transformaciones; botón/Enter, undo/redo mediante change, nombres de 1–48 unidades UTF-16, sin controles, bidi overrides o surrogates aislados. Importación v1 acepta nombres antiguos y personalizados, texto literal, sin HTML activo; se conservan grupos grandes importados previamente. Exportación HTML elimina tiradores grupales sin modificar DOM original. 143 comprobaciones de importación (50 bases), 34 de exportación estática simulada y compilación JS completa aprobadas en V8. Regresiones Chromium ampliadas, no ejecutadas; no cambiar estado de producción.


## Incremento: cuota independiente de cierre de sesión

Logout POST validado por origen/cookie/CSRF antes de cuota propia (120 global, 30 por IP / prefijo IPv6 /64 y 10 por digest de sesión por minuto, HMAC, namespace distinto del login). Peer proviene de IdentityPost. 429 si se agota; 503 si falla el store o revocación; no borrar cookies ni confirmar revocación en esos casos. Presupuesto separado, pero el mismo store puede saturarse o fallar; calibración y UX de reintento pendientes. AuthThrottle redacted en debug y serialización prohibida. PHP 8.4.24 E_ALL: 15 pruebas de cuota + 8 de gateway con dobles, lint de los dos componentes y hashes Git cotejados. Suite real de gateway ampliada no reejecutada; falta HTTP, DB y PHP 8.5. DT-036/043/044/048 permanecen abiertas.


## Incremento: calendario público con ubicación opcional

Calendario público: ubicación opcional aprobada de la misma revisión (texto UTF-8, máximo 300 puntos de código/1.200 bytes, sin controles); LOCATION escapado en ICS y parámetro location en enlaces Google/Outlook. Omitida por defecto. Rechaza años UTC fuera de 0001–9999, inicio/fin fraccionarios; DTSTAMP conserva precisión a segundos por RFC 5545. No concede permisos ni permite direcciones privadas. 41 comprobaciones PHP 8.4.24 E_ALL con metadata simulada, lint y hashes Git exactos cotejados; suite sharing ampliada sin ejecutar. Compatibilidad de proveedores y endpoint autorizado, cancelación, entrega real y PHP 8.5 siguen pendientes (DT-042).


## Incremento: recuperación privada de borradores

Recuperación de evento archivado privado: POST op=restore, versión CAS y sin campos adicionales, exige OWNER verificado, sesión vigente, ARCHIVED/PRIVATE/index_opt_in=0 bajo lock; restaura a DRAFT, incrementa policy_version y conserva slug/datos. Nunca publica ni concede derechos. UI con confirmación; oculta snapshot y CSRF anteriores durante recarga. Fixture, pruebas PDO/router/browser y ejercicio MariaDB ampliados; compilación JS completa aprobada. Pruebas PHP/browser integrales pendientes de ejecución; no habilitar producción.


## Incremento: CSV privado de wishlist

GET privado /organizer/{workspace}/{event}/wishlist.csv, mismo snapshot y cuota de propietario, no-store y attachment fijo. Hasta 500 ítems/3 MiB; columnas ID, título, descripción, cantidad, prioridad, estado y visibilidad. Prefijos visibles id:/text: y comillas CSV duplicadas para impedir interpretación de fórmulas al abrir el archivo; no exportar URLs, versiones ni actor. Incluye texto privado, no compartir sin autorización. 28 comprobaciones PHP 8.4.24 E_ALL con Wishlist real (blob cotejado), lint de renderer/suite y compilación JS aprobados. Router/HTTP ampliados sin ejecutar; falta aceptación 8.5/MariaDB. DT-059 abierta.


## Incremento: preauth entre pestañas

Identidad: un GET login con cookie preauth válida reutiliza el binding anónimo y renueva Max-Age=600. Cada CSRF tiene su propio TTL de 600 s; no es de un solo uso. Cookies malformadas/duplicadas y presencia de sesión siguen rechazadas; login POST genera un bearer independiente y limpia preauth. Mejora pestañas secuenciales, no resuelve primera carga simultánea sin cookie, prefetch ni replay de una pareja anónima copiada. Pruebas de formulario y HTTP ampliadas; ejecución pendiente. DT-054 sigue abierta.


## Incremento: filtros de eventos propios

Mis eventos: búsqueda por nombre/slug sin distinguir mayúsculas ni acentos, filtro de ciclo de vida combinado, contador y limpieza. Oculta tarjetas sin recrear formularios, preserva cambios sin guardar durante filtrado; no persistir filtros ni llamar a red. Revocación limpia filtros y DOM. 10 comprobaciones V8 sobre helpers exactos y compilación JS completa; prueba Chromium ampliada no ejecutada.


## Incremento: cotizaciones versionadas

Primer motor de cotización ejecutable: PriceVersion/CouponTerms/PriceQuote, términos confiables de servidor, ID de versión/evento/workspace, mercado/moneda configurados, base y adicionales en minor units enteros, cantidades acotadas, descuento fijo o puntos base, impuesto configurado sobre neto con redondeo half-up; total máximo 10^12 minor units. Cotización inmutable, orden de líneas determinista, TTL provisional 15 min limitado por vigencia de precio/cupón, total cero requiere autorización explícita. No inventa precios ni habilita mercados; verificar moneda, impuestos y rounding contractual antes de cobro. No consume cupón ni concede derecho. 36 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. Pendientes persistencia de catálogo/versiones/quotes, autorización, reserva atómica de cupón, orden, Mercado Pago, conciliación y aceptación PHP 8.5/DB; DT-007/009/020/022 abiertas.


## Incremento: conciliación de pagos

Motor puro de conciliación de pago verificado: BillingOrderState/VerifiedPayment/PaymentReconciliation. Compara referencia de orden, merchant, entorno, moneda, total minor-unit e ID ya vinculado; distingue replay, revisión antigua, conflictos de timestamp de proveedor y regresiones de devolución. Sólo pendiente válido y aprobado produce decisión GRANT_ONCE; observación repetida no concede. Devolución total/contracargo emiten decisión de revocar; parcial/desconocido, estados inconsistentes, segundo pago o aprobación tardía van a revisión. REVIEW no modifica derechos automáticamente; requiere política y operador. observedAt es revisión de proveedor, no recepción. 44 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. No existe aún consulta autenticada Mercado Pago, mapping de estados oficial, inbox, ledger SQL, ni concesión/revocación real; decisiones no son efectos. DT-007/020/022 abiertas.


## Incremento: checkout interno

Checkout interno PDO sobre borrador 005: propietario activo y verificado, sesión vigente y evento permitido bajo lock; precio y adicionales resueltos en servidor, snapshot JSON y SHA-256, idempotencia por evento y request key con fingerprint, una orden abierta por evento, reserva de cupón por contador bloqueado y CAS en la misma transacción de alta. Cero sólo con doble autorización explícita. Crea DRAFT_ORDER, nunca cobra, concede derechos ni publica; no libera reserva por simple expiración. Antes de habilitar un proveedor debe existir transición durable a PENDING, idempotencia externa y cancelación segura; no hay aún API pública ni admin writer. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; no prueba concurrencia ni SQL real. 005 permanece en database/drafts, fuera del migrador activo. DT-007/009/020/022 abiertas.


## Incremento: cancelación local de orden

Cancelación interna DRAFT_ORDER por propietario vigente (también evento archivado), scope de workspace/evento/merchant/entorno/moneda, lock y CAS, liberación atómica del cupón y replay sin doble decremento. PENDING/REVIEW y otros estados no permiten cancelación local. Invariante obligatorio futuro: confirmar PENDING durable antes de cualquier despacho remoto. 45 comprobaciones de checkout (25 previas + 20 nuevas), PHP 8.4.24 E_ALL y lint, PDO simulado; falta prueba SQL real, concurrencia y exposición HTTP. No activa cobros ni derechos.


## Incremento: despacho durable de orden local

PdoBillingDispatch::claim revalida propietario, sesión, evento, merchant/entorno/moneda, cotización canónica y aritmética histórica, scope y vigencia contra columnas persistidas; CAS DRAFT_ORDER→PENDING confirmado antes de permitir primer intento. Sólo CLAIMED devuelve referencia estable de orden; PENDING exige RECONCILE, sin reenvío ciego. Cero queda reservado para flujo interno gratuito; no publica, contacta proveedor ni libera cupones. El checksum no autentica un DB comprometido. 37 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint de tres archivos y hashes cotejados; SQL real, dispatcher Mercado Pago, reconciliación posterior a crash, ledger y derechos siguen pendientes. DT-007/020/022 abiertas; 005 permanece borrador.


## Incremento: conciliación transaccional y derechos pagados

Conciliación PDO interna con observación VerifiedPayment autenticada por futuro adaptador: lock de evento/orden, snapshot canónico, binding único por merchant/entorno/pago, ledger normalizado deduplicado, CAS y derecho pagado único por orden en una transacción. Aprobación concede duración cotizada desde procesamiento local confirmado; no publica. Devolución total/contracargo revocan sólo el derecho de la orden, cercan grants incrementando policy_version (suspensión segura si agotada); estados ambiguos se registran para revisión, no sobrescriben evidencia aceptada. Reserva de cupón no se libera por timeout ni rechazo remoto sin política final. 006 y claves compuestas de 005 son borradores, no se ejecutaron. 21 comprobaciones PHP 8.4.24 E_ALL, PDO simulado y lint, hashes exactos. Pendientes motor real, autorización de proveedor, inbox, operador de revisión, derechos gratuitos/renovación, snapshot de publicación, cuotas, concurrencia y rollback operativo. DT-007/022/005 abiertas.


## Incremento: publicación gratuita auditada

PdoFreePublication::grant: orden local de total cero, sesión/propietario actuales, flag global deshabilitado por defecto, precio habilitado con free_allowed y política versionada elegida por servidor. Vigencia, cupo total y por workspace bajo lock/CAS; derecho, auditoría y estado FREE_GRANTED atómicos, sin binding ni ledger de proveedor. Replay no afirma derecho vigente; nunca publica. 007 y cambios 005/006 fuera del migrador. 22 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; se ajustó lectura de órdenes y test de cancelación, no se reejecutó checkout en este incremento. Faltan administración RBAC, revocación gratuita auditada, lectura de derechos, SQL real y aprobación de reglas comerciales. Vigencia empieza al otorgar; cupo histórico por versión no se recicla por expiración. DT-022/007/009 abiertas.


## Incremento: snapshot de publicación y derechos

Lectura transaccional de derechos con evidencia: MAX de vigencias activas, scope workspace/evento/merchant/entorno, estado APPROVED más binding aprobado sin devolución, o FREE_GRANTED más auditoría coherente. PdoPublicationSnapshot obtiene dueño activo/verificado, membresía, ciclo de vida, privacidad, policy_version, reloj DB y puntero de revisión en snapshot repeatable-read/read-only; Policy decide live/index. 008 bosqueja revisiones inmutables y puntero con FK compuesta; no existe todavía escritor/validador de proyecto ni renderer autorizado. No usar el resultado fuera de su snapshot para conceder acceso; lectura de contenido y grants debe ocurrir en la misma transacción. 25 comprobaciones PHP 8.4.24 E_ALL, PDO simulado y Policy exacta, lint y hashes cotejados. SQL real/8.5, publicación, revisión, media y credenciales invitadas pendientes. DT-005/006/007/010/022 abiertas.


Persistencia privada de revisiones sin fotos implementada en laboratorio; contrato, límites y evidencia en [73 — Importación y persistencia](73-importacion-studio.md) y estado 70. Pendientes media, HTTP, DB y QA.


DT-005/006/007/010/022/032/041: PdoEventPublication: transición explícita bajo lock de evento y sesión OWNER vigente; valida revisión privada canónica, CAS de borrador y policy_version, derecho pagado/gratuito actual. Publicación actualiza puntero y política en una transacción; no-op estable, no indexación privada. Retirada elimina puntero sin exigir derecho vigente y bloquea republicación al alcanzar techo de versión; revisiones se conservan. Cualquier cambio real de revisión/visibilidad/indexación invalida grants previos mediante policy_version. 17 comprobaciones PHP 8.4.24 E_ALL con PDO simulado; lint y blobs cotejados. Sin ruta HTTP, render, SQL real ni autorización comercial. Sin cierre de tareas.


## Incremento: credenciales de invitados persistentes

PdoGuestAccess: emisión por dueño verificado de evento live privado o sólo invitación (este último requiere invitación del mismo evento), token aleatorio de 256 bits con digest persistido, TTL máximo 30 días limitado al derecho vigente, canje atómico de un solo uso por sesión independiente de máximo 12 h, revocación por dueño y lectura en el mismo snapshot de publicación. Cambio de policy_version, pérdida de derecho, vencimiento o revocación deniegan; borrado de invitación elimina sus grants por FK compuesta. Límite provisional de 5000 filas por evento, incluye revocados; retención y reemisión operativa pendientes. No autoriza RSVP ni mutaciones de invitado, no prueba identidad del portador, no genera enlaces ni cookies ni rutas HTTP. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado y Policy/Credentials exactos, lint, hashes cotejados. 009 sigue fuera del migrador; faltan motor real, pruebas concurrentes, cuota y entrega/POST/cookie segura, proyección de contenido, auditoría/retención, OTP opcional. DT-005/006/040 abiertas.


## Incremento: proyección autorizada de revisión publicada

PdoPublishedEventReader obtiene derechos, revisión publicada, política y grant en una sola lectura repeatable-read/read-only; denegación no carga payload. Revalida SHA-256 y JSON canónico v1, proyecta sólo campos de render, bloques sin ID y arte del estilo activo (sin grupos, locks, arte de otros estilos o imágenes). No entrega borrador, credenciales, IDs de DB ni metadata privada. Texto sigue siendo literal y requiere escape contextual; no es renderer HTML ni ruta HTTP. 18 comprobaciones PHP 8.4.24 E_ALL con fixture Studio real y PDO simulado; lint y hashes cotejados. Pendientes HTML fiel a las 50 bases, transporte, SEO/media, QA real, derechos vigentes por request y no-store. DT-005/006/010/040 abiertas.


## Incremento: transporte de invitado de laboratorio

GuestEventRouter de laboratorio: GET /guest-event-lab/{workspace}/{event} devuelve proyección autorizada y POST .../redeem acepta exactamente token=hex64 (70 bytes), con HTTPS/host y Origin canónicos, Fetch Metadata, sin forwarded, query, GET de canje ni redirecciones. Respuesta 204 Set-Cookie __Host-celebritte_guest_{event}, Secure/HttpOnly/Strict/Path=/, máx. 12 h; cookies de otras invitaciones/propietario no sirven. GET JSON no-store/noindex incluso para público, 404 uniforme, sin secreto en cuerpo. Cuotas HMAC por método: GET 120 global/30 IP/15 evento-IP, POST 30/10/5 por minuto, IPv6 /64; límites provisionales, falta calibrar NAT y saturación, tamaño agregado de cookies 8 KiB y UX de eliminación/canje. 41 comprobaciones PHP 8.4.24 E_ALL con backend y cuota simulados, lint y hashes exactos; no montado en entrada pública, ni navegador/servidor HTTPS/DB real. Falta panel de emisión/revocación y renderer final, entrega, observabilidad sin tokens y pruebas integrales. DT-005/006/040/048 abiertas.


## Incremento: cierre de sesión de invitado y runtime

POST /guest-event-lab/{workspace}/{event}/leave: cuerpo vacío, origen exacto y cuota POST; revoca sólo sesión de invitado canjeada en ámbito correcto bajo lock, cookie expirada sólo tras commit confirmado (o ausencia de cookie). Repetición sin efectos adicionales. No revoca sesiones de dueño ni otras invitaciones; 429/503 conservan cookie. Runtime fijo de publicación carga declaraciones sin I/O de red/DB/secretos ni despacho. 28 comprobaciones guest_access, 47 guest_event_router y 1 carga repetida, PHP 8.4.24 E_ALL; 10 nuevas respecto de las pruebas previas. Sin SQL real, HTTPS/browser, panel, renderer o activación pública; DT-005/006/040/048 abiertas.


Inventario owner de credenciales implementado; [contrato y evidencia](13-contrato-publicacion.md). DT-005/006/040 abiertas.


API owner de publicación, borrador y credenciales implementada; [contrato y evidencia](13-contrato-publicacion.md). Sin activación pública.


Panel owner de publicación e invitados disponible como laboratorio; [alcance y evidencia](13-contrato-publicacion.md). Entrada pública bloqueada.


Vista de invitado generada desde Studio implementada en laboratorio; [contrato y evidencia](13-contrato-publicacion.md). QA visual y montaje pendientes.


Montaje privado de publicación sandbox implementado; [contrato y pruebas](13-contrato-publicacion.md). No se cambia el gate público.


RSVP invitado familiar: almacenamiento y outbox implementados en laboratorio; [contrato y pruebas](13-contrato-publicacion.md). Pendiente transporte, UI y aceptación SQL real.


Almacén de mensajes y deseos invitados con dedupe, moderación y outbox disponible en laboratorio; [contrato y pruebas](13-contrato-publicacion.md). Sin aplicación de 010 ni cierre DT-005/006/016/042/057/058.


## Incremento — agenda y lista de deseos de invitados

Agenda y wishlist dinámicas de invitado: GET /guest-event-lab/{workspace}/{event}/details, sólo lectura, no-store, cuota GET existente y snapshot repeatable-read con derecho vigente y grant cuando la visibilidad lo exige. Se consultan únicamente filas guests del mismo evento; en evento PUBLIC son visibles a visitantes públicos. Proyección sin IDs, versiones, actores ni prioridades; máximo 500 filas por colección, fechas UTC, enlaces HTTPS sin credenciales, sin reserva ni compra. Botones de consulta en bloques agenda/gifts, texto literal, se descarta el resultado al recargar o cambiar vista. No se cambia DDL ni entrada pública. Renderer generado y 1056 comprobaciones estructurales V8 con DOM doble aprobadas; casos PDO/router nuevos aún no ejecutados en PHP. Falta MariaDB/8.5, navegador integral, traducciones y aceptación de política comercial; DT-005/006/057/059 abiertas.


### Verificación de agenda y wishlist

PHP 8.4.24 E_ALL: 19 comprobaciones de proyección pura aprobadas y lint de EventSchedule, Wishlist y PdoGuestDetails sobre blobs cotejados con Git. Suite incorporada al runner (sólo cambia la ruta relativa de require respecto de la copia local). Compilación JS del panel organizador aprobada; se agregó advertencia de visibilidad: los elementos compartidos en un evento público se exponen a sus visitantes. Pruebas PDO/router/montaje nuevas no reejecutadas; prueba aislada adicional del cliente no completada por ausencia de API URL en el entorno V8 del conector; navegador real y MariaDB pendientes. Sin cierre de DT ni activación pública.


## Recuperación manual de identificador de envío

El formulario emite un ID de reintento aleatorio de 128 bits antes de enviar. El invitado puede guardarlo manualmente y, con la misma credencial, volver a ingresar ese ID, tipo y texto exacto después de cerrar/reabrir. El servidor conserva la comprobación de hash e idempotencia por grant: mismo ID y contenido es replay, mismo ID y contenido distinto es conflicto si existe recibo. No guarda mensaje, hash ni código en almacenamiento local, no usa URL y no concede acceso; no es un sistema de recuperación automática. ID inválido bloquea POST, el campo queda de sólo lectura durante un envío incierto, éxito/descartar renuevan el ID. Regresión Chromium ampliada, aún no ejecutada. Renderer regenerado, compilación y 1056 checks estructurales V8 aprobados (regresión repetida, no sumar). El test aislado de agenda/wishlist se completó en Node 22 con 13 checks aprobados sobre funciones copiadas del cliente, DOM/API dobles y URL nativa; se añade al runner integral. Pendientes navegador integral, recuperación automática segura y SQL real; sin cierre de DT ni activación pública.


## Guardado directo del Studio privado

Ruta de laboratorio `/owner-studio-lab/{workspace}/{event}` con shell fijo, cookie owner presente y API de borrador existente que revalida sesión, workspace y evento. El piloto offline conserva connect-src none; únicamente el shell privado habilita same-origin y fotos locales data: para preview. Carga explícita, guardado sin fotografías de hasta 2 MiB, CSRF fresco, CAS decimal sin pérdida de precisión, sin publicación automática. Conflicto o respuesta incierta exige recargar; edición posterior a POST se conserva; no se habilita recuperación local en el shell autenticado para evitar mezcla de cuentas. En pagehide se elimina la vista y se invalida lectura; BFCache recarga. 13 comprobaciones V8 con DOM/API dobles aprobadas, compilación de ambos scripts y renderer invitado idéntico. Pruebas PHP de montaje ampliadas, aún sin ejecutar; pendiente navegador real, SQL/8.5, media y cuota/retención. DT-004/006/010/032/041 abiertas. Entrada pública 503 intacta.


## Historial y restauración de revisiones privadas

GET history devuelve hasta 100 revisiones del evento, sólo metadatos (ID, fecha UTC, bytes y marcas de borrador/publicación); POST restore exige CSRF de Studio, versión CAS y una revisión del mismo evento con hash y JSON canónico revalidados. Mueve únicamente el puntero de borrador, incrementa versión sin copiar payload y sin modificar publicación, permisos ni cuotas; no elimina revisiones. Integrado al Studio con consulta explícita, confirmación, edición local intacta y recarga obligatoria antes de guardar. 21 comprobaciones V8 (13 de transporte previas + 8 nuevas de historial) aprobadas con dobles; compilación JS y renderer invitado sin deriva. Cuatro casos PDO adicionales preparados no ejecutados. Sin migración, retención destructiva, navegador real, SQL/8.5 ni cierre de DT. Entrada pública bloqueada.


## Ingesta PNG acotada para Studio

StudioPng valida PNG RGB/RGBA estático de 8 bits, sin entrelazado, dimensiones máximas 2048 y 1.048.576 píxeles, 512 KiB comprimidos, CRC y longitud de cada chunk, flujo zlib completo sin cola, tamaño descomprimido y filtros. Normaliza a IHDR/IDAT/IEND y elimina chunks auxiliares; no admite animación ni transparencia por color tRNS. No depende de GD. 25 comprobaciones PHP 8.4.24 E_ALL aprobadas y lint del componente; SHA de blob local 93182e818add87ff0d85bf35fd46f295e1cc3513. Aún no conectado al guardado en este commit; aceptación de integración, navegador, cuotas, 8.5 y SQL siguen abiertas. Entrada pública 503 intacta.


### Evidencia adicional del flujo de fotografías

Chromium real aislado: 12 comprobaciones de conversión JPEG/WebP/PNG con canvas, copia no destructiva, límites y decodificación del resultado. Tres PNG de ese navegador normalizados y revalidados por PHP 8.4.24; se cotejaron longitud y huella FNV-1a de las funciones copiadas con el remoto, y SHA Git del codec. Renderer V8: 1067 comprobaciones, incluidas 11 nuevas de media, encuadre, ocultación de foto en tarjeta y rechazo de formatos/URLs/shape no admitidos, con DOM doble. La regresión detectó y corrigió la ausencia de invitationPhoto en el generador. Test de conversión incorporado al runner integral; regresión PHP de router historial preparada, sin ejecutar. No equivale a integración SQL/HTTP real, carga, aprobación artística ni aceptación PHP 8.5. Sin cierre de DT.


## SSR público por slug (laboratorio)

GET /public-event-lab/{perfil}/{evento} resuelve slugs, propietario activo/verificado, derecho vigente, visibilidad PUBLIC, puntero y payload dentro del mismo snapshot. Perfil público opt-in sigue independiente de la visibilidad del evento; privados/no live devuelven 404 y no se resuelve cookie. Cuota por IP/global y hash de ruta antes de SQL. HTML semántico sin JavaScript, paleta validada, texto escapado y PNG normalizado; enlace a vista interactiva con arte completo y RSVP. Metadata ShareMetadata con canonical de contrato /perfil/evento, título/description OG/Twitter, sin imagen social hasta contar con asset aprobado. Sandbox siempre noindex/no-store, CSP sin scripts, canonical definitivo todavía no montado. 12 comprobaciones PHP 8.4.24 E_ALL del renderer con doble de metadata aprobadas y lint; SHA Git local 9aed67e9013d2b7fce9fc65656a00c942d3ca595. Suite real de metadata/SSR y rutas SQL nuevas preparadas, sin ejecutar. Pendiente fidelidad artística SSR, aceptación MariaDB/HTTP, rutas definitivas, sitemap y CMS. No se activa producción ni se cierra deuda.


## Adaptador Mercado Pago clásico (AR/ARS, no activado)

Se implementa transporte fijo HTTPS a api.mercadopago.com sin redirecciones ni proxy, respuesta acotada, creación de preferencia a partir de claim confirmado, importe decimal exacto, expiración, comprobación de referencia/vendedor y destino de checkout. Consulta autenticada de pagos normaliza estado, devolución, moneda, entorno y reloj del proveedor a VerifiedPayment. Firma HMAC del webhook con ID de query, request-id y timestamp en segundos o milisegundos, ventana de 300 s. No concede derechos por callback, no reintenta una creación incierta, no monta rutas ni realiza cobros. El producto Preferences clásico mantiene compatibilidad con el reconciliador por pago individual; documentación oficial recomienda Orders para nuevas integraciones, alternativa a decidir antes de activar y sin mezclar contratos. Referencias: https://www.mercadopago.com.ar/developers/es/reference/online-payments/checkout-pro-preferences/create-preference/post ; https://www.mercadopago.com.ar/developers/es/reference/online-payments/checkout-pro-preferences/get-payment/get ; https://www.mercadopago.com.ar/developers/es/docs/checkout-pro-preferences/additional-settings/optional-notifications . 49 checks PHP 8.4.24 aislados con dobles de transporte y clases de dominio mínimas; lint del adaptador; la suite registrada usa clases reales y queda pendiente de ejecución integral. Pendientes persistencia de preferencia, inbox durable, dedupe, worker, config segura, UI, credenciales/cURL y aceptación real. Sin cierre de DT, entrada pública 503.


## Recibo durable de preferencia y despacho

Nuevo borrador 011, tabla inmutable con referencia única por merchant/entorno/preferencia y FK a la orden. Orquestador MercadoPagoDispatch usa claim confirmado, I/O separado, persistencia del recibo y relectura con sesión/derechos actuales. Si se pierde respuesta o commit, retorna RECONCILE sin crear otra preferencia; sólo se entrega URL de recibo persistido para orden PENDING y cotización vigente. Se conserva recibo aun si se revoca dueño o llega webhook antes del commit; no otorga derechos. Se preparó regresión de orquestación de diez casos, no ejecutada aún; SQL/cURL reales, inbox durable, recuperación de preferencia ambigua, configuración y HTTP/UI siguen pendientes. 011 es borrador, no se altera el ejecutor ni public/index.php. DT-007/020 abiertas.


## Webhook e inbox durable (sin montar)

Ruta experimental estricta POST /mercadopago-webhook-lab con data.id y type=payment, firma HMAC, límite de cuerpo, cuota independiente y respuesta 200 sólo tras aceptación durable/replay idéntico. El cuerpo no acredita pago ni aporta scope. Borrador 012 guarda hash de request-id, payment ID y estado de trabajo por merchant/entorno; leases de 120 s, seis intentos, backoff y fencing por intento. Worker consulta GET autenticado y resuelve scope interno por orden; usa reconciliador existente, no crea cobros. Una caída tras conciliar es recuperable mediante ledger idempotente; replays con request-id nuevo pueden repetir lookup pero no entitlement. Casos de contrato HTTP/worker preparados sin ejecutar, SQL real y grants, recuperación de cola y retención, bootstrap/CLI, configuración, notificación de pruebas de proveedor y UI siguen pendientes. 012 no se ejecuta ni se modifica entrada pública. DT-007/020 abiertas.


## Configuración y worker sandbox explícitos

Declaraciones aisladas billing-runtime, configuración privada con permisos 0700/0400/0600, comprobación de identidad del archivo, claves separadas y prefijo TEST-, entorno sandbox obligatorio. CLI --check-config no conecta; --reconcile-sandbox exige PHP 8.5, cURL, DB MariaDB desechable celebritte_lab_* y columnas esperadas, batch máximo 10. No crea preferencias ni programa cron. El prefijo TEST- es una restricción deliberada de laboratorio y se debe contrastar con las credenciales de prueba de la cuenta antes de cualquier ejecución real. Regresión PHP de configuración preparada sin ejecutar. Evidencia local adicional: 49 checks de adaptador reejecutados con PriceQuote y PaymentReconciliation reales, 10 de despacho y 19 de webhook/worker con dobles de persistencia/transporte/claim/reconciliación. Coinciden SHA Git de fuentes y suites comprobadas; PDO/cURL real, montaje HTTP, UI, recuperación de preferencias ambiguas, retención y 8.5 siguen pendientes. 011/012 borradores, sin cierre de deuda ni activación comercial.


## Flujo comercial de propietario en laboratorio

Panel /owner-billing-panel-lab/{workspace}/{event} y API owner-billing-lab con overview, creación, cancelación local y despacho explícito. Lectura autorizada de precios AR/ARS activos, adicionales y órdenes (incluye la abierta); cálculo de importe exclusivamente en checkout existente, CSRF nuevo separado, cuota y revalidación de propietario. Enlace de pago sólo tras recibo registrado y estado PENDING vigente; retorno del navegador jamás acredita pago. Bootstrap y entrada sandbox separados, sin montar en índice público; configuración deshabilitada no crea preferencias. Cupón por ID técnico sólo de laboratorio, precio y orden se consultan en servidor; falta alta de precios/admin, cupón comercial y recuperación de preferencia ambigua. Compilación V8 de panel billing y publicación aprobada. Pendientes pruebas HTTP/SQL, cURL, navegador real y aceptación externa. Sin cierre de DT ni activación pública.


### Verificación y endurecimiento del laboratorio billing

49 comprobaciones de adaptador con clases de dominio reales, 10 de despacho, 19 de webhook/worker y 22 de configuración privada aprobadas en PHP 8.4.24 local (100 en total, no sumar repetición anterior). Se cotejaron hashes de fuentes/pruebas; las pruebas de despacho/inbox usan dobles de puertos y la de config carga subset de declaraciones. 10 comprobaciones V8 del modelo de panel, sin navegador. El montaje webhook ahora exige firma válida y shape de cuerpo antes de invocar fábrica PDO; bootstrap exige cURL si proveedor habilitado antes de cualquier claim. Se agregaron casos PHP de owner/montaje sin ejecutar. Pendientes suite completa, PDO real, HTTP, UI, pagos de prueba, recuperación de preferencia incierta, observabilidad y aceptación comercial. Sin cierre de DT ni activación pública.


## Seguridad administrativa: RBAC y MFA

Matriz de siete roles globales separada de OWNER de workspace; permisos conocidos explícitos, TOTP SHA-1 de seis dígitos/30 s con tolerancia ±1 y contador creciente; custodia de semilla XChaCha20-Poly1305 vinculada a usuario, llave externa. 40 checks PHP 8.4.24 E_ALL (incluye seis vectores RFC 6238 reducidos a seis dígitos), lint aprobado. Borrador 013 define principal, sesión administrativa vinculada a sesión base/generación y auditoría; sin administradores por defecto ni activación. Persistencia de elevación, step-up, cuotas, operaciones, recuperación/rotación y aceptación SQL pendientes. DT-003/009 abiertas.


## Elevación administrativa y escritura versionada de precios

PdoAdminAccess exige sesión base vigente, password actual y TOTP, revalida hash/rol/semilla bajo lock, consume contador y emite bearer administrativo independiente (sólo digest persistido, máximo 15 min y no más que la sesión base). Sustituye sesiones admin previas; cada operación verifica vínculo a base, generación y estado actual bajo lock; escritura requiere MFA de menos de cinco minutos. Auditoría transaccional, sin credenciales. PdoAdminPrices crea versión AR/ARS deshabilitada con adicionales y motivo, lista por cursor y cambia sólo disponibilidad CAS con bloqueo singleton 014 y rechazo de vigencias solapadas. No modifica términos históricos, derechos ni órdenes. Sin panel HTTP, cuota de elevación, aprovisionamiento, pruebas integradas ni aceptación SQL todavía; no habilitar. Borradores 013/014 no aplicados, DT-003/009 abiertas.


### Integración de límites y transporte de administración

Cuotas global/IP/sesión y cuenta antes de password/TOTP, namespace dedicado; cookie __Host-celebritte_admin Strict independiente, máximo 900 s, CSRF de elevación distinto de operaciones admin. Se corrige el uso de UNIX_TIMESTAMP(DATETIME(6)) a FLOOR para evitar decimales del driver. Además se corrige cuota webhook Mercado Pago 300/min incompatible con FixedWindow (máximo 120); queda 120 global/60 por IP y la regresión consume el motor real en memoria. No se montan rutas ni se aplican migraciones. Pruebas nuevas/actualizadas aún pendientes de ejecución.


## API y panel administrativo de precios (laboratorio)

Rutas exactas /admin-lab y shell /admin-panel-lab; sesión base + cookie admin Strict, CSRF por acción, reautenticación contraseña/TOTP, cuotas, listados paginados, creación de versiones deshabilitadas y disponibilidad CAS con motivo de auditoría. Sin asignación web de roles, sin gestión de credenciales en panel, sin entrada productiva. UI compilada en V8; falta ejecutar regresiones HTTP/SQL y navegador. El runtime y mount son privados, requieren factory confiable y habilitación explícita; no se modificó public/index.php. DT-003/009 siguen abiertas.


## Aprovisionamiento administrativo offline

Configuración privada sandbox, tres claves distintas, permisos y cotejo de archivos, cuotas dedicadas, factory limitado a DB MariaDB celebritte_lab_*. CLI de preparación de semilla Base32 en archivo privado 0600 exclusivo, alta/rotación con TOTP recibido por stdin, CAS de generación, usuario activo/verificado con password, revocación de sesiones y auditoría separada con UID del operador; deshabilitación explícita. El seed no se imprime ni se guarda en Git. El operador debe eliminar el archivo de enrolamiento tras confirmar el commit; no se borra automáticamente ante resultado incierto. No hay admin por defecto. Pendientes aceptación SQL, configuración/CLI y navegador reales, recuperación/rotación de llave maestra, revisión de custodia y flujo productivo. Sin cambios en índice público ni migraciones aplicadas.


### CAS administrativo sin ABA

Las versiones de precio incorporan admin_version decimal creciente independiente del flag; lectura, mutación, auditoría y UI usan cadenas de hasta 18 dígitos. Evita que una pantalla vieja reactive una versión después de dos cambios opuestos de disponibilidad. Las órdenes existentes mantienen su snapshot; 005 sigue borrador sin aplicar. Compilación V8 del panel aprobada, integración SQL/HTTP pendiente.


### Regresiones de seguridad administrativa y cuota billing

PHP 8.4.24 local: 40 checks TOTP/RBAC/vault, 35 Base32/cuotas y 19 regresiones webhook/worker con motor FixedWindow real y dobles de transporte y persistencia. SHA Git cotejados para AdminSecurity, AdminSeedText, AdminThrottle, FixedWindow, MercadoPagoWebhookRouter y suite inbox. La copia local de la suite seed/quota cambia sólo rutas require; la interfaz RateLimitStore se cargó aislada. No se suman los 19 de inbox como nueva cobertura histórica. Integración PDO, HTTP real, aprovisionamiento y PHP 8.5 pendientes.


## Cupones y campañas gratuitas versionadas

Persistencia admin AR/ARS: crear cupones fijos/porcentaje, campañas con vigencia y cupos globales/por workspace, siempre deshabilitados; disponibilidad CAS con versión decimal y auditoría, sin resetear contadores ni modificar términos. Activación rechaza campañas superpuestas, agotadas o vencidas. Switch global separado 015 deshabilitado por defecto. 005/007 amplían versiones de control, siguen borradores. Pendientes API/UI de ofertas, conexión del switch al checkout/grant, aceptación de cupos concurrentes, recuperación de cuotas, revocación de derechos y pruebas SQL. No activa publicaciones ni modifica índice público. DT-007/009/022 abiertas.


## API y panel de ofertas

El panel admin consulta hasta 100 cupones y 100 campañas por versión de precio; permite crear con motivo y activar/desactivar con CAS decimal, y cambiar switch global con CSRF separado. UI valida proyección y conserva estado privado; código de cupón por ahora es ID hexadecimal aleatorio compatible con checkout existente, no código corto promocional. Se impide crear más que el presupuesto de lectura. Compilación V8 aprobada; integración SQL/HTTP/navegador pendiente, no hay otorgamientos automáticos por editar el switch. Entrada pública intacta.


## Checkout gratuito controlado por administración

El checkout de laboratorio y el grant usan selector de campaña compartido con la transacción. Revalida switch global 015, campaña única activa para precio, cupo total y por workspace bajo lock; consulta current read del límite por workspace con offset acotado, no snapshot previo de adicionales. Orden cero sólo se crea con campaña elegible; la concesión vuelve a verificarla, no envía nada al proveedor, conserva auditoría/entitlement y permite replay histórico. Ruta grant-free y botón con confirmación en panel del propietario. El switch no revoca derechos ya otorgados; desactivarlo impide nuevas concesiones. El bootstrap billing exige DB MariaDB desechable celebritte_lab_*, incluso con proveedor apagado. Se conserva contrato de política fija para suites previas. Compilación V8 aprobada; aceptación PDO, SQL, HTTP, carga y políticas de revocación aún pendientes. No se habilita producción, 005/007/015 no aplicados.


### Regresión de ofertas y reloj bajo lock

33 checks PHP 8.4.24 de términos de cupón/campaña y 16 de selector previo con PDO doble aprobados. Se retienen las suites en el runner. La selección final revalida reloj DB tras lock global y tras consulta de cupos, devuelve reloj final y rechaza campañas/quotes que vencieron durante la espera; casos adicionales de reloj y prueba estricta del orden SQL añadidos, aún sin ejecutar. Las pruebas no certifican locks/SQL del motor. Sin cierre de DT.


### Cierre de verificación parcial admin/ofertas

37 checks HTTP/mount en PHP 8.4.24 sobre copias verificadas de router, entry, SessionTransport y Credentials, con backend y cuotas dobles y clase de respuesta extraída. 18 checks del selector final con PDO doble, incluyendo reloj tras lock. Suites incorporadas al runner; falta ejecución del runtime completo y del motor real. Total de esta intervención: 163 comprobaciones nuevas aisladas (40 seguridad, 35 seed/cuotas, 33 términos, 18 selector, 37 HTTP), más 19 regresiones del webhook. No implica aceptación integral ni cierra DT.


### Panel y semántica HTTP

27 comprobaciones V8 de validación del modelo del panel admin, incluyendo versiones decimales mayores de 2^53, rangos, estados, campañas y cupones. El response compartido elimina Content-Length y Content-Type en 204 (elevación/logout/canje), preservando Set-Cookie y cabeceras de seguridad. Regresión HTTP ampliada y reejecutada: 37/37 PASS en PHP 8.4.24 E_ALL con respuesta extraída y backend/cuotas dobles; lint de respuesta PASS. No se suma como cobertura nueva. Sin aceptación FPM ni cierre de DT-051.


### Moderación: permisos de lectura y reactivación

Las vistas de SUPPORT/auditoría no reciben CSRF de mutación ni botones de escritura. La reactivación retira también publicaciones heredadas que pudieran permanecer activas desde una suspensión externa. 63 checks PHP 8.4.24 de política/roles con SHA de fuentes cotejados y 13 checks V8 de proyección del panel aprobados; no prueban transacciones SQL ni navegación. 016 es borrador. DT-003/006/009/037 siguen abiertas.


Regresión HTTP de administración ampliada: 56/56 PASS (37 existentes + 19 nuevos) en PHP 8.4.24 con fuentes router/entry/SessionTransport cotejadas, respuesta extraída y backend/cuotas dobles. Comprueba cursor, CSRF aislado, proyección de sólo lectura, acciones y errores de moderación. No prueba el motor SQL ni el arranque completo.


## Revocación gratuita administrativa

SUPERADMIN con step-up puede revocar un derecho gratuito sandbox ARS específico, no pagos. FINANCE y SUPERADMIN consultan derechos por evento, sin datos del invitado. Bajo lock de evento y orden se actualiza sólo revoked_at del entitlement, preservando orden FREE_GRANTED histórica, auditoría y cuota consumida. Revoca credenciales de invitado y avanza política; retira publicación si no queda derecho vigente del mismo comercio/entorno o si alcanzó techo de versión. Reintento histórico ALREADY_REVOKED no restaura acceso. Panel owner distingue derecho revocado/vencido de orden históricamente concedida. Rutas privadas y UI compiladas en V8; pendientes pruebas PHP/SQL, concurrencia, paginación real y revisión de merchant config. No cambia migraciones ni producción.


### Ventana de elevación y panel de derechos

La sesión administrativa y la sesión base tienen vencimientos efectivos; AdminWindow comprueba el límite exacto de MFA y sesión, y freshNow revalida reloj antes de auditar mutaciones comerciales/moderación, tras esperas de locks. Si venció se revierte la transacción y responde 403. 13 checks V8 de modelo de derechos aprobados; se añadieron regresiones PHP de ventanas y permisos, 85/85 en la suite de dominio final. No certifica SQL. DT-003/007/009/022 siguen abiertas.


Evidencia de esta intervención: suite de dominio final 85/85 PASS (63 iniciales + 22 de derechos/ventana MFA) y suite HTTP final 66/66 PASS (37 previas + 29 nuevas), PHP 8.4.24 E_ALL. SHA cotejados de AdminSecurity, AdminModeration, suite de dominio, AdminLabRouter, AdminLabEntry y SessionTransport. HTTP usa backend/cuota dobles y clase de respuesta extraída, no arranque completo; las transacciones PDO nuevas no están ejecutadas. Panel: 13 checks de moderación y 13 de derechos V8, compilación admin/billing aprobada. No se suman reejecuciones intermedias. Sin migraciones, sin cierre de DT y sin lanzamiento.


## OIDC: flujo durable y cuentas

Cliente cURL HTTPS sin redirects/proxy, sin persistir access/refresh tokens, respuesta acotada y JWKS fijo. Borrador 017: state y cookie browser por digest, nonce/PKCE cifrados y ligados a proveedor/cliente/intent, TTL 600 s, consumo DELETE atómico antes de intercambio. Store de cuentas usa issuer+subject y revalida usuario bajo lock, no enlaza por email, link exige sesión de menos de cinco minutos y revoca sesiones; cuentas con principal admin excluidas. Alta Google sólo con email Gmail/Workspace autoritativo, slug explícito, workspace/perfil/membresía e identidad atómicos; Microsoft y otros emails requieren prueba local antes de alta, pendiente flujo de entrega. Aún sin montaje HTTP/config/validación de proveedores ni aceptación SQL. 017 no aplicado, DT-019 abierta.


### Configuración y montaje OIDC

Config privada sandbox disjunta, claves cifrado/cuota distintas de identidad, permisos/cotejo de archivos, 1–2 proveedores, factory limitado a MariaDB celebritte_lab_* y cURL. Entrada deshabilitada antes de construir router; emisor terminal preserva cookies y 303. Se conserva intento ante callback inválido/estado ajeno y sólo se consume cancelación con state/browser válidos. Purga acotada de intentos vencidos antes de crear. CSP de formularios permite redirección hacia las dos autoridades fijas. Falta aceptación real, pruebas y alta por email local. No se modifica public/index.php.


### Evidencia criptográfica OIDC

42 checks PHP 8.4.24 E_ALL con RSA 2048 generado por OpenSSL; SHA de Provider/Jwt cotejados antes del cambio de expiración; EmailKey extraída sin alterar su contrato. Suite retiene firmas válidas/alteradas, issuer/aud/azp/nonce, tiempos, hashes, clave/tenant Microsoft, autoridad de correo y PKCE. Se conserva exp validado en identidad y store vuelve a comprobar reloj DB antes de mutar/iniciar sesión; regresión adicional de exp ejecutada: 43/43 PASS en PHP 8.4.24 E_ALL, SHA d262adf22a70787b46dc773d2a314ec00ff58bf9 cotejado. No prueba cURL, proveedor, SQL ni montaje real. Alta Microsoft sin email local todavía bloqueada. DT-019 abierta.

DT-019 permanece abierta: completar alta mediante prueba local de correo, desvinculación/recuperación, probar almacenes PDO, callback HTTP y proveedor real. DT-003/007/009/022 avanzan en moderación, MFA temporal y revocación gratuita sin aceptación SQL. 61 identificadores permanecen abiertos.

## Incremento — compatibilidad de transporte y QA

DT-001: push por conector con verificación de HEAD; protección de main pendiente (protected=false). DT-002/017: preflight exige libcurl >= 7.85.0 y opciones de cadena; runner PHP estricto y guardas Python/Studio comprobadas con fixtures. DT-019: validación previa al consumo de state e intercambio de código, 35 comprobaciones con firma real y dobles. DT-007: transporte MP HTTPS actualizado, 24 checks estáticos compartidos con OIDC; falta ejecución real de cURL. DT-010/013/014/041: manifiesto coteja catálogo y proyectos/estilos, sin aprobar plantillas; 19 checks de guardas y manifiesto real coincidente. Contrato de agenda invitada reforzado; 22 checks Node con dobles. El detalle de evidencia está en docs/10 y docs/70. Sin cerrar ninguno de los 61 identificadores ni aplicar SQL.

## Incremento — sitemap y QR local

DT-012/040: XML público de eventos condicionado a opt-in/política/derechos/revisión, adapter PDO de sólo lectura y URL canónica compartida; 517 + 18 comprobaciones focalizadas aprobadas. Pendientes SQL real, payload/SSR concordante, index/segmentación y montaje, CMS y SEO editorial. DT-015/041: QR PHP/zlib reemplaza Endroid/GD, 115 verificaciones independientes y 1545 de suite sharing (regresión, no 1545 nuevas). Quedan aceptación PHP 8.5, auditoría del encoder, escaneo físico/dispositivos, exportación PDF y entrega autorizada. DT-017: nuevas suites y pines directos de QA; falta runner integral. No se cierran los 61 identificadores.

## Incremento — tarjetas, integridad de publicación y agenda invitada

DT-012/040: PdoPublishedRevision unifica lectura y validación de revisión de micrositio/sitemap (2 MiB por revisión, 32 MiB acumulados en sitemap); faltan escala, SQL real y montaje/indexación. DT-015/041: cinco formatos de tarjeta HTML y QR PNG conectados a lector público de laboratorio, tema publicado permitido y advertencia de destino aún no activo; faltan fidelidad artística total, edición, PDF/raster, prueba de tamaño/impresión y entrega privada. DT-005/006/042: agenda invitada ICS puntual reautoriza en servidor, sólo actividades guests, sin credenciales, sin feed; faltan aceptación de sesión/SQL/navegador, fecha principal estructurada, proveedores, cancelación y correo. DT-017: nuevas regresiones registradas en runners, 2456 checks focalizados incluidos los de regresión; no equivale al runner integral. No se cierra ninguno de los 61 DT ni se aplican migraciones.

## Incremento — sitemap segmentado, expiración, adjuntos y Remember

DT-012/040: índice de 256 particiones y router XML con cuota; queda aceptación SQL/escala/EXPLAIN, saturación adicional, SSR/CMS y montaje. DT-005/006: reloj final para vencimiento de derecho/grant, pendiente concurrencia SQL/HTTP. DT-057/042: corrección de emisor CSV/ICS con prueba SAPI focalizada; falta flujo completo autenticado con MariaDB. DT-015: cálculo y previsualización Remember por evento; falta fecha principal, persistencia, destinatarios/consentimiento, dedupe/outbox y worker/SMTP. DT-017: 1517 comprobaciones focalizadas aprobadas, no runner integral. Los 61 identificadores continúan abiertos; no se aplican migraciones.

## Incremento — fecha y Remember persistente

DT-011: fecha/zonas, reglas versionadas, consentimiento propio del dueño y dedupe materializado implementados en laboratorio; faltan revalidación/cancelación de entrega, destinatarios invitados y baja/supresión, leases/retry, cron y SMTP real. DT-042/059: fecha principal estructurada e ICS privado implementados, no publicación ni sincronización; importación real y concurrencia pendientes. DT-057/058: panel y consentimiento separados, sin entrega comercial. DT-017: 433 checks focalizados (incluyen regresiones); falta PHP 8.5, runner integral y navegador. DT-004: DDL 018–021 sin aplicar, falta motor real y pruebas FK/A-B. No se cierra ningún ID: 61 abiertos. Ver [83](83-remember-persistencia.md).

## Incremento — entrega Remember

DT-011: cola aislada, revalidación, supresión, retries/fencing, historial y barrido durable implementados en código de laboratorio. Faltan SQL/concurrencia, SMTP/cron real, carga, audiencia de invitados, baja externa/bounce/queja, retención y observabilidad. DT-004/027/029: 022–023 sólo borradores; verificar FK, índices, timestamp de ancla, CAS/GET_LOCK en motor real. DT-057/058: historial y categorías separadas, QA de panel y SMTP pendiente. DT-017: 415 checks focalizados con regresiones y dobles; no suite integral PHP 8.5. DT-018: textos fijos de recordatorio ES/EN/PT, no localización integral. 61 IDs abiertos, ninguno cerrado. Ver [84](84-remember-entrega.md).

## Incremento — supresión y baja opcional

DT-011/058: supresión compartida y baja externa por capacidad de laboratorio implementadas; faltan ingesta proveedor autenticada, re-suscripción y requisitos de baja comercial, SMTP/cron reales, audiencia invitada, observabilidad y aceptación. DT-004/027/029: 024–025 borradores, ejercicio real ampliado sin ejecutar. DT-016: política conservadora de retención de tokens, pendiente retención de supresiones, derechos y auditoría legal. DT-057: aviso global en panel, QA integral pendiente. DT-017: 89 comprobaciones focalizadas, no runner integral. 61 IDs abiertos; ninguno cerrado. [85](85-correo-supresion-baja.md).

## Incremento — tarjetas artísticas y postal QR

DT-010/014/041: nuevo renderer compartido y postal QR nominal con control de desbordamiento; 50 pilotos/0 aprobados, no nuevos diseños ni aceptación visual. Falta PDF/raster, formatos artísticos 9:16/1:1 y 90×50/50×90, tipografía final, pruebas de impresión/escaneo y entrega privada. DT-005/006/040: rutas PUBLIC/noindex con proyección mínima, pendientes concurrencia/montaje/hosting. DT-025: slug mail-preferences-lab reservado, falta auditar colisiones previas y política completa. DT-017: 961 checks focalizados, no runner integral. Se mantienen 61 IDs abiertos. [86](86-tarjetas-arte-publicado.md).

## Incremento — 2026-12-14, exportación de arte y tarjeta privada

DT-010/014/041: salida CLI PDF/PNG/JPG y hojas artísticas 9:16/1:1 implementadas en laboratorio; faltan descarga de usuario, 90×50/50×90, fuente final, aceptación visual 50/50, impresión/escaneo y entrega privada. DT-005/006/040: ruta privada con lectura de grant en snapshot, sin bearer en URL ni fallback público; pendientes montaje, concurrencia, pruebas SQL y HTTP reales. DT-017: Evidencia final: 942 checks de artwork y 1069 de invitados en V8 con DOM simulado y base64 mediante dobles (incluyen regresiones); dos generaciones HTML cotejadas. Fixture reducido Chromium: nueve archivos reales (tres PDF de una página con dimensiones y enlace URI verificados, tres PNG y tres JPG), formatos y casos negativos. Otros 27 checks de Chromium reducido sobre geometría y PDF, no catálogo completo. Suites PHP y navegador del checkout completo preparadas, no ejecutadas. No PHP 8.5, MariaDB ni hosting. Ningún ID cerrado; se mantienen 61. [87](87-exportacion-arte-y-tarjeta-privada.md).

## Incremento — formatos físicos y descargas autorizadas

DT-041/010/014: cinco hojas públicas y CLI, 90×50/50×90 y descargas de usuario implementadas en laboratorio; falta impresión/escaneo real, bleed, fuentes, aceptación visual y montaje. DT-005/006/040: export privado digital con grant fresco antes/después, identidad de revisión/política y hash; falta concurrencia SQL, carrera final, pruebas HTTP/hosting y retención. DT-018: locale de tarjeta privada acotado ES/EN/PT; no cobertura integral. DT-043/044/051/052/061: adaptador opcional con lock, timeout y presupuesto; exige worker aislado, cuotas efectivas de OS, limpieza crash, FPM/proxy y prueba real. DT-042: entrega por correo permanece pendiente. DT-017: 945+1072 checks V8; 21 archivos reales de fixture reducido; 23+28+38 checks PHP 8.4 focalizados con dobles/fragmentos. Sin runner integral ni certificación PHP 8.5. 61 IDs abiertos, ninguno cerrado. [87](87-exportacion-arte-y-tarjeta-privada.md).

## Incremento — entrega de invitaciones y calendario

DT-005/006/026: reloj final de emisión/canje, fragmento con limpieza y POST explícito; quedan concurrencia SQL/HTTP, revocación, navegador. DT-015/042: acciones de calendario de agenda y envío único opcional sin adjuntos ni fecha principal; falta consentimiento verificable, supresión de destinatarios, correo/calendario reales y montaje. DT-004/027/029: 026 borrador, exige pruebas SQL/FK/locks/fencing y recuperación. DT-043/044/052/058/061: reserva durable, cuota dedicada, CSRF y panel, faltan control antispam multi-host, retención, proveedor, crash y operación. DT-018: textos ES/EN/PT del correo, no cobertura integral. DT-017: 945 artwork + 1072 guest en V8 con DOM/base64 simulados; 27 controles del parser de fragmentos, 30 controles de detalles con dobles DOM/API/URL y 13 comprobaciones adicionales de enlaces y confirmación (incluyen cobertura superpuesta); 10 de UI de correo con dobles. PHP 8.4.24 E_ALL: 10 controles focalizados del reloj y 14 del store con blobs exactos y PDO/snapshot simulados; 24 de servicio con fuente y suite exactas, transporte y store dobles, declaración de puerto reducida. No checkout completo, PHP 8.5, SMTP real, SQL real, navegador de recorrido integral ni CI. DT-001: ramas comparadas sin force; rama PHP 8.5 divergente sustituida funcionalmente, protección pendiente. 61 IDs abiertos, ninguno cerrado. [88](88-entrega-invitaciones.md).

## Actualización — fecha principal y supresión de invitaciones

DT-005/006/015/042: selección explícita con CAS, ICS y acciones confirmadas, sin exponer fecha privada actual; resta SQL, montaje HTTP, clientes reales y revocación concurrente. DT-004/027/029: 027 borrador, no aplicado, verificar FKs, límites, rollback y dos conexiones. DT-016/043/052/058: supresión 024 obligatoria previa a SMTP; quedan consentimiento verificable, retención, abuso multi-host y proveedor. DT-017/061: 2182 comprobaciones focalizadas incluyendo regresiones; runners nuevos versionados, falta ejecución integral PHP 8.5. DT-018: UI y traducciones nuevas parciales; no cobertura ES/EN/PT completa. 61 IDs abiertos, ninguno cerrado. [89](89-calendario-publicado.md).

DT-004/017/027/029 — Runner desechable de dos conexiones para selección de fecha principal versionado; hash/orden de seis DDL, lint y guardas CLI comprobados. Falta ejecutar SQL real, validar permisos mínimos y recuperación de commit ambiguo. Sin cierre.

## Consentimiento de destinatario (avance, no cierre)

DT-003/005/006: ámbitos CSRF de correo, recuperación y fecha principal corregidos; elección individual ligada a cuenta verificada y código vigente. DT-004/027/029: 028 borrador, probar FKs/CHECK, concurrencia y CAS con dos conexiones. DT-016/043/052/058: consentimiento positivo obligatorio antes de supresión/SMTP, queda aceptación real, retención, abuso distribuido, revocación concurrente y proveedor. DT-017/061: Evidencia focalizada: 949 comprobaciones de transporte CSRF PHP 8.4.24, 34 de envío con dobles, 21 de persistencia con PDO simulado y validadores auxiliares reducidos; 2091 comprobaciones V8 con dobles DOM/API (1072 invitado, 945 arte, 27 enlace privado, 23 fecha principal, 10 consentimiento y 14 correo). Total 3095, incluye regresiones; suites PHP focalizadas cotejadas con blobs Git. HTML invitado regenerado, HTML artístico idéntico. Nuevas pruebas de ruta y montaje versionadas; ejecución integral PHP 8.5/MariaDB/SMTP pendiente. DT-018: interfaz nueva en ES, traducciones completas pendientes. 61 IDs abiertos. [90](90-consentimiento-destinatario.md).

## Remember: límite UTC del planificador

Corregida la discrepancia entre cálculo civil y rango UTC del ledger; regresión focalizada 13/13. Mantener abiertos los gates de persistencia y entrega: revisar reglas absolutas preexistentes inválidas, ejecutar SQL y runner 8.5, validar materialización y barrido. Sin cierre de deuda global.

## Contención del lock de cuotas

DT-044/017: corregida fragilidad de presupuesto de espera del lock bajo contención, sin relajación de cuotas; 9 comprobaciones nuevas con procesos/FS reales locales. El fallo de CI anterior en la aserción 62 no incluye causa del hijo; se incorpora diagnóstico de fixture y verificación de waitpid. Pendientes CI verde, carga FPM, saturación, recuperación, almacenamiento y seguridad del hosting. Sin cierre de IDs.

## Evidencia de QA y ciclo de página

DT-017/044: CI 49457866826 confirmó suite PHP 8.5.13, 91 cuotas y 9 contención; DT-011 también 13 límites UTC. Permanece pendiente CI integral (fallo posterior de locator Chromium), carga y FS de hosting. DT-032/052/057/059: Mis eventos y Organizador ahora invalidan el estado y respuestas asíncronas al salir de página, restauran sólo con GET fresco. Test browser controlado incorporado; pruebas BFCache real, autorización SQL/HTTP y condiciones de carrera pendientes. No cerrar IDs por el resultado parcial. Runner integral de suites independientes validado con 5 checks sintéticos locales; ver [10](10-qa-operaciones.md).

## Regresiones y motor SQL CI

DT-017/044: 37/41 pasos de CI anterior, cuatro fallos documentados; corrección de contención/I/O y recolección de procesos de prueba, 9/9 + 9/9 locales. DT-006/010/014/041: CSS móvil y pruebas de paridad de texto tipográfico corregidas, falta CI/aceptación visual. DT-011/059: fecha principal con folds independientes, roundtrip y rango UTC, 38/38 V8; falta DOM/SQL. DT-002/004/023/027–030/057: nuevo job real MariaDB desechable para migración 001, identidad, organizador y calendario publicado; sin evidencia de aprobación aún. Restan migraciones completas, grants de producción, concurrencia real, aislamiento y restore. Mantener 61 IDs abiertos; no confundir job preparado con validación ejecutada.

## Evidencia SQL y compatibilidad de reglas

DT-002/023/027–030: cinco laboratorios reales PHP 8.5.13/MariaDB 11.4.14 PASS; no sustituye Hostinger ni el despliegue. DT-031/033/037/039: 31 aserciones reales registro/verificación/reset y revocación con dos conexiones, pendiente entrega y HTTP persistente. DT-011/057–059: 139 aserciones Remember real y recuperación canónica de regla absoluta antigua, 17+10 checks locales, sin SMTP; pendientes concurrencia ampliada, cron y transporte. DT-017/044: 124/124 PHP, cuota y las tres pruebas UI anteriormente fallidas pasan en run 49460898895; cancelado antes del cierre global. Inventario automatizado por paths y marcadores, sin revisión semántica exhaustiva. Mantener 61 IDs abiertos.

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

DT-003/004/005/007/009/019/057–059: evidencia ampliada SQL (121 billing, 158 invitados, 82 admin/OIDC); no cierre de IDs: falta HTTP persistente, permisos mínimos, concurrencia, restore, proveedores, correo y producción según cada contrato. DT-014/017/044: Runs 49462508319 y 49461789648 completaron 124/124 suites PHP, 41/42 pasos y 40/43 Studio: tres fallos (geometría de espigas, defaults duplicados y espera Playwright incompatible con CSP). eced8c7 corrige el arte dentro del lienzo, diferencia título y orden de secciones, regenera ambas vistas con el generador oficial, y reemplaza la espera eval por locator. Se conservan los controles de unicidad, límites y CSP; validación Chromium final pendiente. RSVP y buzón de invitados vuelven a consultar reloj SQL inmediatamente antes de retornar datos protegidos o confirmar la transacción; límite mínimo entre derecho, concesión y sesión. Si vence, rollback incluso después de escrituras de RSVP/outbox o mensaje/recibo/outbox; si retrocede reloj, error cerrado. Ocho casos adicionales con PDO guionado; job SQL incluye ambas suites focalizadas. El recorrido SQL normal de invitados pasa en b5dd1b3; no prueba simultaneidad real durante expiración. Mantener 61 IDs abiertos.

## Resultado de regresión Studio — 2026-12-15

Run 49546556781 / 152549256882 (eced8c7): 124/124 PHP, 42/43 Studio, 41/42 QA. Se confirman espigas (28 wrappers, 320/1100 px), scroll progresivo bajo CSP y unicidad de 50 pilotos (recorrido alcanzó el editor de color). Único fallo: selector histórico `Fondo`, ya sustituido en UI por `Fondo HEX` y aplicación explícita. 06af905 actualiza la prueba a Enter, espera el resultado del rechazo SVG e incorpora job Chromium smoke independiente; aún no acredita aceptación completa.

DT-001: inventario remoto de 10 ramas, API marca protected=false. Se verifica avance fast-forward en rama de laboratorio; la divergencia histórica PHP85 tiene política equivalente en PhpRuntime. No cambiar protección ni fusionar main sin gate.

## Revalidación del smoke — 2026-12-15

DT-014/017: Run 49549004616: smoke no iniciado por apt 403 en repositorio Microsoft del runner. 89932a5 usa librerías de sistema del Ubuntu hospedado y descarga sólo Chromium en smoke; no desactiva firmas ni comprobaciones. Run 49549269990, job 152558773728, Chromium 143: PASS de los 50 pilotos distintos, 100 previews, edición (HEX con Enter), reordenamiento/duplicado/eliminación, undo/redo, restricciones imagen, JSON, aislamiento y viewport 320 px. Las 43 suites Studio disponen de evidencia positiva combinando 42/43 del run 49546556781 y smoke de la revisión corregida. No equivale a un run integral 43/43 sobre la misma revisión. Job SQL del run 49549269990 también PASS. Regresión completa de la última revisión pendiente al cierre. La aprobación artística, revisión cross-browser, protección de rama y release gates continúan abiertos.

## Avance 2026-12-15 — integración y carreras

DT-005/006/007/009/010/022: evidencia SQL integrada con publicación de fábrica real, revisión y privacidad, moderación, precios y campañas, rollback por expiración y cinco carreras concurrentes (canje, RSVP, buzón, cupón, grant); CI 49562815650 9/9 SQL, 214 publicación/admin, 166 invitados. DT-017: 49549269990 42/42 QA, 43/43 Studio y 124/124 PHP; nueva revisión integral no confirmada. DT-004/027: lector limitado 25/25 PASS en 49563612122; sin aislamiento SQL por fila ni aceptación de grants completos. DT-001 sigue abierto (protección false); DT-002/008/015/019/020 requieren entorno, restore/proveedores y pruebas específicas. DT-014 no se cierra con 50 pilotos estructurales. Permanecen los 61 registros (60 P0/1 P1); no declarar módulos completos por estas pruebas.

## Avance — recuperación y separación de identidad, 2026-12-15

DT-008: nueve restores reales aislados, cifrado y cotejo exacto, 728 controles post-restore y 204 de cuarentena/rollback; set SQL/catálogo y 154 aserciones multiartefacto. Pendientes coordinación DB/media/config comercial, rotación, retención, RPO/RTO, conciliación y reactivación autorizada. DT-003/026/031/033: autocommit de alta/verify, 39 ciclo SQL, cuentas restringidas signup/verify 29/29 PASS en 49584228054. DT-004/006/027/029: lector separado y grants exactos 37 SQL, 109 auditoría y 70 montaje; no RLS y falta permisos mínimos restantes. DT-017: baseline 124/43/42 PASS; última revisión integral pendiente. Mantener los 61 registros (60 P0/1 P1), sin cierre integral por evidencia parcial.

## Avance — cuentas y workers, 2026-12-15

DT-003/026/031/033/039: alta/verify/reset grants exactos 55 SQL, revocación propia; entrega/ciclo público pendientes. DT-007/020: webhook/reconciliación separadas, 56 SQL, sin proveedor. DT-011/058: avisos/baja restringidos 54 SQL; Remember, SMTP real y cron abiertos. DT-019: 88 admin/OIDC SQL y 11 PDO guionado, vigencia final; proveedores/linking completo pendientes. DT-004/006/027/029: ocho perfiles de columnas auditados; otros servicios y RLS pendientes. DT-017: integral 4081b9a 124/43/43 PASS; 49600333800 integral pendiente. DT-008: 9/9 restore/cuarentena reejecutados, no recuperación comercial. 61 abiertos (60 P0/1 P1).

### Avance de seguridad — 2026-12-16

Avance 16/12/2026: roles de Remember y organizador comprobados en MariaDB; montaje separado de invitados validado en MariaDB; integral pendiente. No se cierra ningún DT por el mero contrato de columnas: faltan variantes opcionales, integración de despliegue, aislamiento por filas y los demás criterios originales.

### Facturación: separación de capacidades de laboratorio (2026-12-16)

Cinco contratos de columnas independientes (`billing_owner_read`, `billing_checkout`, `billing_free_grant`, `billing_dispatch`, `billing_preference`) y fábrica de propietario auditada sin fallback cuando se suministra montaje separado. Checkout y concesión gratuita conservan sus propias transacciones y el selector de campaña comparte únicamente la conexión de su transacción. El laboratorio usa el switch 015 fijado por hash, transporte sintético y denegaciones SQL; no ejecuta operaciones reales del proveedor. Pendiente validar CI de esta revisión y configuración comercial, migración y hosting; sin aprobación de producción.
