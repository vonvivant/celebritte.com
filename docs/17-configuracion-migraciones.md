# 17 — Configuración privada, conexión y planificación de migraciones

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.5.0: componentes de infraestructura, no aplicación desplegable. No hay driver PDO MySQL en el laboratorio; no se ha verificado MariaDB real. No ejecutar DDL de producción.

## Archivo privado
La conexión PDO requiere PHP 8.5.x de 64 bits mediante PhpRuntime; no admite fallback.
Crear manualmente en ubicación autorizada fuera del directorio web y del repositorio, con permisos 0600 y propietario del proceso autorizado. Ejemplo ilustrativo (no es credencial real ni archivo para commitear):

~~~json
{"host":"localhost","port":3306,"database":"NOMBRE_DB","user":"USUARIO_DB","password":"REEMPLAZAR_EN_ARCHIVO_PRIVADO"}
~~~

Campos exactos, tamaño máximo 16 KiB, ruta absoluta canónica idéntica a realpath, archivo regular de modo exacto 0400/0600 y nlink=1. El loader coteja dev/ino/uid de lstat y fstat y exige ubicación fuera de raíces suministradas; estas deben ser correctas y confiables. Verificar propiedad, ACL y permisos de directorios padres; no compartir cuenta del proceso con otros sitios no confiables. No permitir path controlado por HTTP, ni archivos alternativos en webroot. Mantener secretos fuera de backups públicos y rotarlos. No imprimir el JSON, objetos ni variables; var_dump redacta algunos campos y serialize se rechaza, pero reflection, var_export y trazas pueden exponer información. Configurar display_errors=Off y zend.exception_ignore_args=On en producción. No se implementó secret vault.

## PDO
Sólo localhost/127.0.0.1 en esta versión, port entero y nombres permitidos ASCII alfanumérico/underscore. No permitir host remoto sin ADR y TLS validado (CA, hostname, verificación). localhost puede usar socket del driver; comprobar ubicación y propietario. UTF8MB4, native prepares, exceptions, no persistent connection, no multi-statements, session UTC, modo estricto requerido. No interpretar éxito como validación del schema. Separar usuarios DML de runtime y DDL del migrador, no root ni grants globales. No se ha probado opción de driver con PHP 8.5. No exponer errores PDO ni reintentar escrituras automáticamente.

CLI (sólo entorno autorizado):
- php scripts/preflight.php
- php scripts/db-probe.php /ruta/privada/config.json /ruta/webroot-real
- php scripts/migration-plan.php

El probe usa SELECT 1 y comprueba modo estricto mediante el conector; no modifica schema ni comprueba tablas. Si falla, mensaje genérico; diagnóstico privado por operador. No ejecutar desde web. El plan sólo lee fuentes.

## Migraciones
Inventory acepta SQL numerados 001..999, prefijo consecutivo, nombre ASCII, sin enlaces o archivos extra; hashes SHA-256 de bytes exactos. Mantener migraciones aplicadas inmutables (incluyendo line endings). pending compara inventario confiable con ledger ordenado de filas name, sha256, state. Sólo prefijo APPLIED exacto permite devolver pendientes. Drift, huecos, desconocidos, FAILED/APPLYING detienen operación. No supone que un ledger de memoria refleje una DB. No hay SQL parser ni aplicación automática.

Contrato futuro de ejecutor: ledger persistente, lock por DB durante todo el proceso, preflight con permisos, verificar hash al aplicar, marcar APPLYING durably antes de DDL, comprobar poscondiciones y marcar APPLIED, registrar fallo seguro y bloquear continuación. DDL MariaDB puede hacer commits implícitos; no prometer rollback transaccional. Ante crash/partial DDL, inspección y restauración o reparación explícita, no DROP/retry automático. Verificar backup/restore en laboratorio. No ejecutar SQL de usuarios ni archivos fuera del release validado.

## Pruebas siguientes
1. MariaDB aislada, datos sintéticos, PHP 8.5 con PDO MySQL; verificar opciones y errores reales.
2. Probar 001 desde cero, charset/collation, fechas, FK cross-workspace y duplicados.
3. Implementar ledger/lock y simulación de error/crash a mitad de DDL, drift, concurrencia, cuentas separadas, recuperación y restore.
4. Revisar ubicación y permisos en Hostinger real, incluyendo credenciales fuera de webroot y respuesta HTTP 404/403.
5. Sólo tras gates implementar alta transaccional y autorización multiusuario.

## Evidencia
PHP 8.4.24 local: cinco nuevos archivos PHP pasaron lint y 41 aserciones infraestructura, incluyendo falta de PDO MySQL, permisos, redacción, serialización, paths, esquema JSON, checksum drift y ledger incompleto. Los 2.063 checks de 0.4.0 son evidencia previa, no se reejecutaron. No prueba MariaDB, driver real, DDL, restore, ACL del hosting ni conexión de red. DT-027/028 abiertos.

## Actualización 0.6.0
El contrato de ejecución tiene ahora MigrationRunner y PdoMigrationBackend experimentales: fuente SHA-256 fija, lock cooperativo, ledger persistente y rechazo de estados no APPLIED. Sin CLI de aplicación ni DB real probada. Ver 18. Probes existentes no aplican DDL.

## Actualización 0.7.0
Registration usa conexión runtime DML, no cuenta de migración. No iniciar alta dentro de transacción ajena ni reusar conexión tras fallo; el commit incierto exige reconciliación sin retry ciego. Sin DDL nuevo ni validación real. Probes no modifican datos. Ver 19.

## Actualización 0.8.0
Sin migración nueva; 001 permanece inmutable. Adaptador de verificación usa conexión DML dedicada con transacción propia. Descartar tras fallo y reconciliar commit ambiguo; no retry ciego. Sin pruebas de motor ni credenciales reales.

## Actualización 0.9.0
Sesiones usan conexión runtime DML, no migrador; requieren autocommit y ausencia de transacción ajena. No compartir conexión con una unidad de trabajo abierta. Ante error descartar conexión y reconciliar commit incierto sin retry automático. No se alteró 001; idle expiry y demás extensiones requerirán migración explícita.

## Actualización 0.10.0
Reset usa conexión runtime DML con autocommit y transacción propia, descartar ante error. Sin nueva migración ni cambios a 001. No retry ciego ante commit incierto; pruebas reales pendientes.

## Actualización 0.11.0
Sharing no agrega DDL ni toca conexión o ledger. Persistir metadata/card design/asset approval/fecha/UID/sequence mediante futuras migraciones revisadas. La dependencia opcional Endroid/GD requiere instalación reproducible y auditoría antes de producción.

## Actualización 0.12.0
Store local de cuotas no agrega DDL ni usa cuenta DB; clave HMAC separada de credenciales y ruta privada preaprovisionada. No guardar clave/estado en repo o webroot, no compartir con otros sitios, no inicializar sobre estado existente. Rotación/migración de estado requiere procedimiento controlado. Si Hostinger no cumple semántica single-host/local, diseñar adapter atómico compartido.

## Actualización 0.13.0
No DDL nuevo. Clave CSRF aleatoria de 32 bytes independiente de HMAC de cuotas y de secretos DB/SMTP, configuración privada de bootstrap pendiente; rotación invalida tokens activos, no hacerla silenciosamente en tráfico sin procedimiento. No almacenar clave en repositorio o archivos web.

## Actualización 0.14.0
Sin nuevas migraciones. Bootstrap futuro proveerá clave CSRF, HMAC cuota, dummy hash, conexión runtime y store local mediante configuración privada. No imprimir objetos ni cabeceras. 001 intacta.

## Actualización 0.15.0
Sin DDL ni cambios a secretos DB. Adaptador no lee configuración; bootstrap privado y composición de dependencias permanecen pendientes. No aceptar contexto de servidor desde cuerpo.

## Actualización 0.16.0
Sin DDL ni cambios de conexión. El nuevo adaptador no configura secretos ni abre DB; bootstrap privado futuro debe ensamblar stores y gateway, pasar contexto/stream confiables y fallar cerrado.

## Actualización 0.17.0
Sin DDL, secretos nuevos ni cambios a 001. Formularios reutilizan SessionTransport y requieren clave CSRF ya prevista en bootstrap privado; idioma y reloj seleccionados por servidor. No guardar ni cachear HTML con CSRF.

## Actualización 0.18.0
Sin cambios DDL ni secretos. Bootstrap futuro debe configurar SessionTransport, stores, gateway y contexto privado, sin cargar fixtures. Configuración SAPI limpia es requisito adicional pendiente de aceptación en hosting.

## Actualización 0.20.0
IdentityConfig añade layout fijo privado separado del archivo DB; realpath canónico disjunto de ambas raíces, archivos acotados y dueño consistente, claves y hash validado. No crea ni repara estado de cuotas. IdentityBootstrap::production compone DatabaseConfig::connect y PdoPasswordSessionStore; sin ejecución real. DDL 001 intacto. Ver 32.

## Actualización 0.21.0
Carga fija y composición ejecutadas, 50 regresiones de IdentityConfig aprobadas. Factory production con driver ausente bloquea antes de conexión; no se probó MariaDB. No tocar 001 ni ledger.

## Actualización 0.22.0
El smoke crea secretos aleatorios y cuota inicial exclusivamente en directorio temporal de instalación ficticia. No genera secretos de producción, no conecta DB ni cambia 001. No usar init de fixture para aprovisionar runtime.

## Actualización 0.23.0
IdentityProvisioner crea layout de IdentityConfig para destino nuevo, valida mediante loader y no genera db.json ni ejecuta SQL. DatabaseConfig sigue independiente. No tocar cuotas existentes ni 001. Ver 35.

## Actualización 0.24.0
ReleaseLayout no lee secretos ni conecta DB; compara sólo dos archivos públicos con fuente. Configuración privada y migración 001 intactas; no usar el resultado como habilitación de runtime.

## Actualización 0.25.0
IdentityEntry acepta factory por solicitud; no abre DB ni carga secretos por sí misma. El caller futuro usará IdentityBootstrap::production. Sin DDL nuevo.

## Actualización 0.26.0
SchemaTopology y PdoSchemaTopology separados de migrador. CLI reutiliza DatabaseConfig y SELECT estáticos de information_schema, no ejecuta 001 ni altera ledger. Auditoría parcial, requiere esquema completo y quiescente. Ver 38.

## Actualización 0.27.0
Auditor de columnas separado del migrador; SELECT de COLUMNS, STATISTICS y collation de ledger, sin DDL/DML. CLI ejecuta primero auditoría topológica; no verifica contenido de ledger ni checksum. 001 intacta. Ver 39.

## Actualización 0.28.0
Nuevo CLI usa MigrationPlan::inventory y compara contra SHA-256 fijado de 001 y ledger. No ejecuta DDL/DML ni modifica secretos. No sustituye restauración o verificación de permisos. Ver 40.

## Actualización 0.29.0
CLI de seguridad usa dos DatabaseConfig privadas, misma conexión objetivo lógica y cuentas distintas. No concede/revoca grants ni modifica DDL o datos; verifica estados observados mediante consultas de lectura. Separar cuentas de auditor, migrador y login; ver 41.

## Actualización 0.30.0
prepare reutiliza DatabaseConfig y MigrationRunner con bytes fijados de 001, exige esquema vacío y audita resultado; exercise exige aplicación sin filas y cuentas separadas. No modificar 001, ni lanzar sobre producción. Ver 42.

## Actualización 0.32.0
Revisión 0.32.0: avance de Studio exclusivamente local; configuración privada y migración 001 sin cambios.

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

## Capacidad de cURL

Preflight de PHP 8.5.x incluye ahora libcurl >= 7.85.0 y las dos opciones *_PROTOCOLS_STR necesarias para OIDC y MP. No sustituye validación de configuración privada, CA, DNS, TLS ni conexión real. No cambia DDL ni se aplica ninguna migración.

## Borradores 018–021

018 fecha principal privada, 019 revisiones Remember, 020 consentimiento de propietario, 021 ledger de ocurrencias. Sólo database/drafts, no se añaden al inventario activo ni se aplican. 021 requiere 001, 019 y 020; 018 para ancla de fecha principal, 002 para actividades. CLI materializador requiere configuración privada, PHP 8.5 y MariaDB de nombre celebritte_lab_*; no automatizar ni usar en producción. Ver [83](83-remember-persistencia.md).

## Borradores 022–023

022 añade remember_changed_at a organizer_schedule y cola organizer_remember_delivery con merchant/environment y FK al ledger; 023 añade organizer_remember_scan con cursor compuesto y versión. Sólo database/drafts, requiere 002, 018–021 y contratos de publicación/billing aplicables; no se agrega al inventario activo. MariaDB real debe verificar semántica UTC, ON UPDATE, SQL nativo, locks, grants mínimos, índices y recuperación parcial. No aplicar en vivo. CLI sandbox exige base celebritte_lab_* y directorio privado de worker compartido.

## Borradores 024–025

024 registro de supresión opcional global por digest; 025 capacidades de baja, requiere 024. Sólo database/drafts. Los tres CLI de entrega requieren 024, modo con enlace exige también 025. Ejercicio organizer-db-lab.php instala ambos mediante blobs fijados en esquema desechable y no borra fixtures; no migración aprobada ni aplicación automática. Ver [85](85-correo-supresion-baja.md).

## Borrador 026

guest_invitation_mail_attempts, PK compuesta por ámbito/evento/grant, FK al evento y tombstone de intento sin FK al grant, índice de cuota temporal y CHECK de estado/tiempos. No guarda dirección ni token. Sólo database/drafts, blob fijado en ejercicio organizer-db-lab.php; no migración activa ni aplicación real. Verificar retención y borrado controlado, FKs, límites, locking y fencing con dos conexiones. [88](88-entrega-invitaciones.md).

## Borrador 027

`event_published_timing`: PK ámbito/evento, FK a evento, revisión Studio y revisión horaria; selección completa o tombstone sin referencias, contador monotónico hasta 2147483647 y último valor reservado a retirada. Requiere 018, revisión/publicación 008 y derechos aplicables. No forma parte de migraciones activas. La entrega de invitaciones exige además 024 junto a 026. Aceptar DDL, CHECK/FK, concurrencia y recuperación en MariaDB desechable antes de migrar. [89](89-calendario-publicado.md).

## Ejercicio desechable 027

El runner `scripts/published-timing-db-lab.php` fija 005–008/018/027, comprueba todas las fuentes antes de DDL, exige esquema aislado con 001 aceptada y conserva filas sintéticas. No es migrador ni ejecución aceptada; requiere PHP 8.5 y MariaDB real.

## Borrador 028 — consentimiento de invitación

Dependencias: identidad, evento y concesiones invitado (009) con publicación/derechos vigentes; para entrega conjunta 024 y 026. PK workspace/event/recipient, referencia a cuenta y evento, CAS INT acotado, campos digest/verificación/política/expiración nulos en retirada. No se almacena el código de invitación. No agregar a migraciones activas sin aceptación SQL, aislamiento, límites, conservación y estrategia de rollback. [90](90-consentimiento-destinatario.md).

## Pruebas de schema aislado — 2026-12-15

CI 49562815650 ejecuta nueve esquemas desechables con migración activa 001; publicación/admin valida blobs de borradores 002/005–009/013–016 antes de su DDL aislado. No cambia ledger ni promueve borradores. El launcher crea cuenta de lectura pública por columna únicamente en el contenedor efímero después de poblar fixtures; no ejecutar DDL de grants comercial a partir de este ejemplo. Separación de cuentas migradora/servicios y restore siguen pendientes.

## Estado de conexión y restore — 2026-12-15

PHP 8.5.13/PDO MariaDB 11.4.14 confirmados en CI 49584228054. Conexiones autocommit independientes para alta/verify; cuenta INSERT restringida de alta y SELECT/INSERT/UPDATE de verificación, lector público SELECT por columna con audit exacto. Nueve clones restaurados mediante cuenta destino separada, cotejo de dumps y ledger. No modificar 001 ni aplicar borradores comercialmente; configuración de cuentas y secretos de hosting continúa pendiente.
