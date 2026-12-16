# 14 — Preflight Hostinger compartido

## 2026-12-16 — actualización de contrato

Para entrega de identidad se requieren directorios privados disjuntos, clave de sobre separada de CSRF/cuotas, lista explícita de destinatarios de laboratorio y cuentas DB independientes. No montar rutas de laboratorio en public/index.php ni habilitar worker/cron automáticamente. Los jobs GitHub con PHP 8.5 y MariaDB desechable no acreditan capacidad, permisos, TLS, FPM ni SMTP de Hostinger. Ver [91](91-entrega-identidad.md).

Decisión confirmada: Hostinger compartido; no asumir plan, versión, memoria, cuotas, SSH o disponibilidad de extensiones. No aprovisionado ni probado desde aquí. No contratar VPS adicional sin decisión.

## Verificar antes de implementar/desplegar
- PHP web y CLI, objetivo 8.5; PDO mysql, mbstring, intl, openssl, curl, fileinfo, sodium, Argon2id disponible; GD/Imagick según media. MariaDB versión, InnoDB, utf8mb4, constraints y transacciones.
- Acceso SSH y Composer, capacidad de usar PHP CLI y cron, rutas exactas, memoria, ejecución, procesos, CPU, disco/inodos, upload, SMTP y límites de correo; tráfico HTTPS saliente a proveedores.
- Document root exclusivo public_html o directorio público; aplicación, vendor/config, storage privado, logs, backups y .git fuera. Si no se garantiza aislamiento, no desplegar.
- TLS válido, redirect HTTPS, headers y bloqueo de directorios. Pruebas 403/404 de archivos privados; no php ejecutable en uploads. Sin permisos 777.
- Build React fuera de producción si Node no disponible; artefacto verificado con dependencias fijadas y sin secretos.
- Cron jobs breves con flock o lease DB, límites, heartbeats, retry y alertas; no daemon permanente requerido. Evitar solapamiento.
- Separar credenciales dev/test/prod; no imprimir env o tokens en preflight. Backup cifrado fuera del hosting y restore comprobado.
- Entorno local/aislado con datos sintéticos; prohibido usar usuarios reales para pruebas. Pruebas sandbox MP y OAuth con redirect exacto; callback en dominio validado.

## Comandos de lectura orientativos
Ejecutar sólo cuando exista acceso autorizado; ajustar rutas del plan. php -v; php -m; php --ini; command -v php composer git; df -h; df -i; crontab -l (redactar posibles secretos antes de compartir). Verificar versión web por endpoint administrativo temporal restringido, eliminar después; no dejar phpinfo público.
No asumir resultados ni realizar cambios en servidor desde este documento.

## Gate
Inventario firmado/registrado, versiones y cuotas reales, estrategia de aislamiento, cron probado, TLS/DNS, DB integración y restore. Si no cumple, adaptar arquitectura al plan antes de publicar.

## Actualización 0.4.0
Ejecutar `php scripts/preflight.php` por CLI en un entorno autorizado. Reporta sólo OK/MISSING, no secretos. Exige PHP >=8.5, Argon2id, pdo_mysql, mbstring, intl, openssl, curl, fileinfo, sodium. Resultado local: cinco requisitos ausentes; NO representa Hostinger. Aún verificar PHP web, DB, cron, TLS, cuotas, SSH, aislamiento webroot, permisos y restore. No ejecutar 001 en producción.

## Actualización 0.5.0
Nuevo probe CLI: `php scripts/db-probe.php /ruta/privada/config.json /ruta/webroot`; suministrar rutas reales confiables, nunca contraseña en argumentos. `php scripts/migration-plan.php` lista fuentes y SHA-256 sin DB. Config JSON fuera de webroot/repo, chmod 600, directorios padres/ACL seguros y owner correcto. Sólo localhost o 127.0.0.1; si plan usa host remoto, detener y diseñar TLS con CA y validación de identidad, no desactivar verificación. Probar PHP web/CLI, pdo_mysql, modo estricto, charset y UTC; probe aún no ejecutado con DB. Separar cuentas DML y DDL; no correr 001 en producción.

## Actualización 0.6.0
Sin comando de aplicación. Mantener `php scripts/migration-plan.php` como inventario sólo lectura y `db-probe.php` como probe. No ejecutar SQL sobre datos reales. Verificar GET_LOCK, conexión dedicada/autocommit, cuentas DDL/DML, visibilidad de schema, límites del hosting y restore aislado antes de CLI.

## Actualización 0.7.0
Alta PDO aún experimental sin driver real. No instalar ni ejecutar sobre producción. Validar runtime DML separado del migrador, prepared nativos, excepciones, InnoDB y FK; probar rollback y concurrencia, consumo Argon2id, permisos y límites. No exponer scripts, errores ni hashes. Envío de correo, OAuth y login siguen sin integrar.

## Actualización 0.8.0
El adaptador de verificación usa runtime DML, prepared nativos, InnoDB, reloj DB UTC y locks de fila; requiere laboratorio MariaDB real antes de habilitar. Probar zona UTC, precisión temporal y dos conexiones. SMTP, cron de outbox y entrega real siguen pendientes. No ejecutar ni exponer componentes a producción.

## Actualización 0.9.0
Adaptador de sesiones usa PDO MySQL runtime independiente, autocommit y consultas preparadas nativas. Probar SELECT FOR UPDATE, reloj UTC y TTL, permisos DML, consumo Argon2id y límites de hosting con dos conexiones. No exponer scripts ni habilitar login; sin driver local ni aceptación de hosting.

## Actualización 0.10.0
Recuperación experimental usa PDO MySQL dedicado de runtime, autocommit, prepared nativos y lock de usuario. Validar UTC, TTL, concurrencia, rollback, memoria y rate limit antes de habilitar; no desplegar ni enviar correo real todavía.

## Actualización 0.11.0
Nuevo módulo Sharing puro y adaptador QR experimental. Composer y GD no disponibles localmente; verificar extensiones y PHP 8.5 en hosting, fijar Endroid 6.x y transitivas mediante lockfile, auditar dependencias y licencias, probar memoria y escaneo antes de habilitar. Media social propia fuera de webroot con gateway autorizado, HTTPS canónico, sin API QR de terceros. Endpoint ICS pendiente. No se instalaron paquetes ni desplegó.

## Actualización 0.12.0
Store de cuotas de un solo host requiere directorio local preaprovisionado fuera de webroot/repositorio, 0700, quota.lock estable y quota.json 0600; clave HMAC externa 32 bytes aleatorios. No crear estado automáticamente ni resetear en tráfico. Validar paths reales, padres, propietario, ACL, flock/rename/fsync y capacidad bajo PHP 8.5/FPM; no usar en NFS o múltiples nodos sin evidencia. No activar endpoints ante falla. Ver 24 para procedimiento y recuperación. No se probó hosting real.

## Actualización 0.13.0
Validar TLS y origen canónico de producción, redirección de host sin credenciales, proxy confiable y preservación/rechazo de cabeceras duplicadas. Clave CSRF independiente de 32 bytes fuera de webroot/repo; emitir Set-Cookie por separado, nunca concatenar; no cachear formularios o respuestas de sesión. PHP 8.5/FPM y navegadores reales pendientes. Helper no emite headers. Ver 25.

## Actualización 0.14.0
Gateway no es endpoint PHP ni emite headers. Falta configurar TLS/Host/proxy, PHP-FPM parser y límites, claves privadas, cuota local validada, emisión de Set-Cookie separado y headers no-store. No desplegar el gateway ad hoc. MariaDB y entorno real siguen sin validar.

## Actualización 0.15.0
Modo directo del parser requiere HTTPS=on, host exacto y REMOTE_ADDR de servidor; rechaza forwarding/override/encoding. Hostinger/FPM y eventual proxy deben verificarse antes de activar: no asumir variables confiables ni duplicados preservados. Limitar cuerpo y cabeceras en servidor antes de PHP y lectura acotada de php://input. Sin front controller desplegado.

## Actualización 0.16.0
IdentityHttp lee un máximo de 8193 bytes de un stream confiable; no evita buffering previo de PHP o servidor. Validar php://input, límites de webserver, timeouts, headers repetidos, TLS, Host/peer directo y ausencia de output previo. Emisión SAPI debe preservar cada Set-Cookie y no añadir Content-Length a 204. Sin front controller ni pruebas Hostinger reales.

## Actualización 0.17.0
Formularios GET requieren contexto directo HTTPS/host/peer, ausencia de cuerpo real y cabeceras ambiguas. PHP-FPM/webserver deberán comprobar el framing antes de PHP, separar Set-Cookie, emitir HTML sin output previo y aplicar no-store efectivo. Probar prefetch, navegadores, proxies y límites de GET antes de habilitar. Sin pruebas Hostinger reales.

## Actualización 0.18.0
IdentityEmitter exige contexto de salida limpio, sin headers previos ni buffers activos. En laboratorio PHP -S se usó expose_php=0 y output_buffering=0; validar PHP-FPM, compresión, buffering, headers automáticos, TLS y configuración del webserver antes de uso real. No copiar fixtures ni scripts a webroot. No se probó Hostinger.

## Actualización 0.19.0
Panel y email futuro requieren MariaDB, cron/outbox, cuotas SMTP y secretos fuera de webroot, sin daemon permanente. GoalProgress es PHP puro y no necesita DB para probar. No habilitar rutas ni enviar correos desde demo o entorno de pruebas. Sin despliegue.

## Actualización 0.20.0
Validar directorio privado absoluto real disjunto de web/app, UID propietario consistente con FPM, modos 0700/0400/0600, ACL/padres, cuota local y permisos de rename. Configuración DB separada. IdentityBootstrap usa PDO dedicado; falta probar PHP 8.5, PDO MySQL, FPM y hosting. No copiar archivos privados o fixtures a webroot; ver 32.

## Actualización 0.21.0
El cargador de identidad utiliza paths fijos relativos al código; no instalar fixtures en webroot. Pruebas CLI de filesystem local, no FPM ni Hostinger; validar PHP 8.5, PDO MySQL, configuración privada, permisos efectivos y emisión SAPI antes de habilitar.

## Actualización 0.22.0
Smoke PHP -S por 127.0.0.1 con output_buffering=0, expose_php=0 y display_errors=0; no acredita TLS, FPM, compresión, proxy o configuración Hostinger. No subir fixture, Python de QA ni estado de laboratorio a webroot. Validar runtime real antes de habilitar.

## Actualización 0.23.0
CLI de instalación nueva disponible, pero no ejecutado en hosting. Operador verifica rutas reales y disjuntas, padre privado 0700, UID de FPM, ACL, permisos efectivos y filesystem local. No ejecutar como root si el runtime usa otra cuenta sin procedimiento revisado. No colocar scripts/configuración en webroot. No rotar ni reponer cuotas con este comando.

## Actualización 0.24.0
public/ contiene sólo index.php bloqueado y .htaccess candidata Apache 2.4. CLI scripts/release-layout.php permite comprobar inventario canónico de app/public o copia disjunta, nunca repo completo. No copia, cambia permisos ni acredita docroot efectivo. Revisar aliases, AllowOverride, rewrite, Options, ACL, padres, owner, .well-known/ACME y respuestas de vhost antes de instalación; inventario exacto no admite .well-known en esta versión, requiere contrato revisado si hosting lo necesita. PHP -S no prueba Apache/FPM/TLS. No ejecutar en hosting todavía.

## Actualización 0.25.0
Sin cambios al candidato Apache ni ReleaseLayout. Frontera privada no acredita docroot efectivo, TLS, FPM, framing, ACL o PHP 8.5 en Hostinger; no instalar ni habilitar.

## Actualización 0.26.0
Nuevo CLI scripts/schema-topology.php para esquema aislado y quiescente con configuración privada; requiere PDO MySQL, MariaDB y visibilidad completa de metadatos. No ejecutado en hosting; no aplicar a producción sin autorización. Revisar compatibilidad real de information_schema y permisos. Resultado parcial no habilita release.

## Actualización 0.27.0
CLI scripts/schema-columns.php reutiliza DatabaseConfig, ejecuta auditoría topológica y de columnas/índices. Sólo esquema aislado quiescente autorizado, visibilidad completa de metadatos y driver mysql. No probado en hosting; comprobar formatos de COLUMN_TYPE/COLUMN_DEFAULT, collation e índices implícitos de MariaDB real. Sin despliegue.

## Actualización 0.28.0
CLI schema-integrity.php combina los tres auditores de esquema. Ejecutar sólo en laboratorio aislado y quiescente autorizado, con driver mysql, acceso de lectura al ledger y visibilidad completa de metadatos. Compatibilidad de CHECK_CONSTRAINTS y formatos de fechas pendiente de MariaDB real. No desplegar.

## Actualización 0.29.0
Nuevo CLI schema-security.php requiere dos configuraciones privadas y cuentas distintas del mismo esquema: auditor con visibilidad completa y login con grants directos limitados. No ejecutar en producción sin autorización. Verificar SHOW GRANTS real, roles/privilegios efectivos, permisos para locks de fila, checks de sesión, visibilidad y compatibilidad del hosting. Sin despliegue.

## Actualización 0.30.0
No ejecutar laboratorio mutante en producción ni en base de hosting existente. Requiere servidor aislado y esquema nuevo desechable, acceso explícito a MariaDB, PDO MySQL, tres cuentas de laboratorio y configuración privada. El nombre de esquema y flag no prueban aislamiento. Primero realizar ejecución local o entorno descartable autorizado; gates Hostinger intactos.

## Actualización 0.31.0
studio/ y tests/ permanecen fuera de public/. Prototipo se abre localmente; no copiar a public_html ni ampliar inventario de release bloqueado. PHP-FPM, MariaDB, TLS, build y servidor reales continúan pendientes.

## Actualización 0.32.0
Studio refinado sigue fuera de public/; no cambiar inventario de release ni publicar demo. Sin cambios de servidor.

## Actualización 0.33.0
Meta vigente de catálogo: 50 bases premium (12 pilotos, 0 aprobados); cifras anteriores son históricas. Sin cambios funcionales ni nuevas pruebas en este módulo. Se mantienen sus gates y restricciones. Ver 45.

## Actualización 0.37.0
Avance limitado al Studio offline: tarjeta y apertura experimental. Sin cambios funcionales ni nuevas pruebas de este módulo; conservar gates existentes. Ver 46.


## Actualización 0.38.0
Sin despliegue; falta preflight y QA. Se conserva la tarjeta de 0.37.0. Transiciones de Studio locales; sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
No desplegar; demo local y sin cambios de hosting. Ver 47. QA de demo aislada, no del subsistema productivo. NO-GO.


## Actualización 0.40.0
No desplegar. Validar espacio, cuota, WOFF2, MIME, cache y carga selectiva antes de Hostinger. Ver 48. No se descargaron paquetes ni se ejecutaron pruebas de navegador/PHP. NO-GO.


## Actualización 0.41.0
Sin cambio de hosting; persistencia depende del navegador/origen. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Cambio limitado a fotografía y encuadre del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Se mantienen gates. Ver 50.


## Actualización 0.43.0
Sin despliegue ni cambio de hosting. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
Sin despliegue ni cambio de hosting. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Avance limitado a ilustraciones del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 52.

## Actualización 0.46.0
Cambio limitado a arte del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 53.


## Actualización 0.47.0
Sin despliegue ni cambio de hosting. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Cambio limitado al inspector vectorial del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 55.


## Actualización 0.49.0
Sin despliegue ni cambio de hosting. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Sin despliegue ni cambio de hosting. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
Sin despliegue ni cambio de hosting. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
Sin despliegue ni cambio de hosting. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Sin despliegue ni cambio de hosting. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
Sin despliegue ni cambio de hosting. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
Sin despliegue ni cambio de hosting. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Sin despliegue ni cambio de hosting. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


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


## Migración obligatoria a PHP 8.5 — v0.62.0
Runtime objetivo PHP 8.5.x de 64 bits para desarrollo, QA y producción. Política PhpRuntime central, check CLI y preflight coherentes; runner usa PHP_BIN (un único ejecutable, por defecto php) y aborta antes de lint/pruebas si no cumple. PHP 8.6+ requiere revisión explícita. Evidencia local PHP 8.4.24: lint de tres archivos nuevos, 10 comprobaciones de política y rechazo real exit 1. Esto NO acredita compatibilidad ni ejecución bajo 8.5. Pendientes instalación PHP 8.5, revisión de API/deprecaciones, extensiones, regresiones, SAPI/FPM, cron, MariaDB y Hostinger. DT-002/017/027 y demás bloqueantes abiertos. NO-GO.


## Runner PHP 8.5
Confirmar binario CLI real y versión FPM/cron del plan; `PHP_BIN=/ruta/al/php85 bash scripts/test-all.sh` en laboratorio, no en datos reales. No asumir nombre de binario ni acceso; ejecutar preflight y validar extensiones. El laboratorio actual carece de PHP 8.5 y PDO MySQL. DatabaseConfig::connect también exige PHP 8.5.x. Configurar rutas absolutas canónicas privadas, modos 0400/0600, nlink=1, padres/ACL confiables. El ejercicio 002 sólo puede correrse en MariaDB aislada desechable ([42](42-laboratorio-mariadb.md)), nunca en Hostinger compartido. No abrir public/index.php. [Estado vigente](70-estado-vigente.md).

## Respaldo offline parcial

Validar Sodium, memoria, permisos, hard links y fsync del plan antes de considerar el CLI de [71](71-backup-artefactos.md); no ejecutarlo sobre datos reales por la prueba local. No almacenar claves/copia bajo webroot. Falta restore integral en entorno aislado y política operativa.


Backup V2 streaming con límite de 1 GiB; 32 MiB + 19 bytes probados con memory_limit=12M en laboratorio local. Verificar cuota de almacenamiento temporal, duración CLI/cron, Sodium, permisos/links y recuperación de temporales tras interrupción; sin prueba en hosting. [71](71-backup-artefactos.md).


Worker SMTP: CLI explícito, PHP 8.5 y layout privado fuera de webroot/app, CA del sistema, permisos, lock estable y presupuesto por minuto/15 min. Probar permisos, FS, reloj, TLS, límite de ejecución y proveedor antes de autorizar. No instalar cron por esta evidencia. [75](75-worker-cli.md).

## Transporte HTTP saliente

Además de extensión cURL, comprobar libcurl >= 7.85.0 y disponibilidad de CURLOPT_PROTOCOLS_STR/CURLOPT_REDIR_PROTOCOLS_STR en PHP CLI y web. OIDC y Mercado Pago usan HTTPS de forma explícita sin redirects; no habilitar fallback HTTP ni omitir validación TLS. El preflight CLI comprueba capacidades, no conectividad, CA, DNS, cuenta o aceptación del proveedor. Verificar todo eso en el hosting real; no está aprovisionado.

## Requisitos QR y sitemap vigentes

El encoder QR local ahora requiere PHP/zlib (ya incluido en preflight), no GD/Endroid/Composer para QR. Mantener GD/Imagick como evaluación de otras necesidades de media. Las dependencias Python y libzbar son sólo del entorno de QA, no instalar en hosting por este cambio. El sitemap requiere MariaDB aceptada, lectura consistente y permisos mínimos; sandbox y política apagada devuelven vacío. Sin instalación ni montaje en Hostinger.

## Worker artístico opcional (no habilitado)

No asumir Chromium ni proc_open disponibles en plan compartido. Antes de inyectar ArtworkExporter o PrivateArtworkExporter verificar servicio aislado dedicado, sandbox Chromium, Python y dependencias exactas, rutas y permisos del spool/lock, cgroup y cuotas de CPU/RAM/disco, red, descriptores, recuperación de crash y timeouts FPM/proxy. No habilitar rutas por la mera disponibilidad del CLI. [87](87-exportacion-arte-y-tarjeta-privada.md).

## Correo de invitación (no habilitado)

La inyección de transporte dedicado es opcional, no reutilizar automáticamente SMTP de recordatorios. Verificar 026, cuenta/egress dedicado, TLS y timeout <=45 s, FPM/proxy, cuota compartida, no log de cuerpo/credencial, consentimiento, supresión de destinatarios y recuperación de reservas inciertas sin reenvío. No afirmar entrega real hasta aceptación. [88](88-entrega-invitaciones.md).

## Requisitos adicionales de laboratorio

Mantener desactivados el montaje del calendario principal y el correo hasta aceptar 027 y 024/026 respectivamente. No ejecutar borradores en vivo. Confirmar PHP 8.5, PDO nativo, DB UTC, grants mínimos, límites de ejecución y SMTP de prueba antes de habilitar; el índice público permanece bloqueado. [89](89-calendario-publicado.md).

## Aceptación de laboratorio no equivale al hosting — 2026-12-15

Cinco laboratorios de PHP 8.5.13 y MariaDB 11.4.14 aprobados en GitHub-hosted CI, contenedor loopback desechable con digest fijado. No se ha conectado a Hostinger ni verificado FPM, límites, versión MariaDB del plan, TLS, backup/restore ni grants de producción. No copiar el launcher CI a hosting; rechaza explícitamente ese entorno. [42](42-laboratorio-mariadb.md).

## Gate de recuperación actualizado — 2026-12-15

La aceptación de PHP 8.5.13/MariaDB 11.4.14 es exclusivamente de CI hospedado. Nueve round trips lógicos y cuarentena en clones aprobados (49584228054); no demuestra disponibilidad de mariadb-dump, permisos, espacio, cuotas, cron, almacenamiento externo ni RPO/RTO del plan Hostinger. Antes de activar cualquier restauración comercial, verificar integridad coordinada DB/media/config, cuentas/secretos por entorno, acceso de lectura/escritura separado, rotación/revocación, conciliación de efectos externos y autorización explícita de reactivación. Mantener backups fuera del docroot y conservar copia intacta; no ejecutar launcher desechable contra hosting.
