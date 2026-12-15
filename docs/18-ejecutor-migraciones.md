# 18 — Ejecutor inicial y recuperación de migraciones

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.6.0: experimental, sin CLI de aplicación, no desplegable. No ejecutar contra producción.

## Contrato
MigrationRunner::run recibe exclusivamente bytes de 001_identity_tenancy.sql del release autorizado. SHA-256 fijo: 4468a4e35610721c22e2fa866ba0bbc98c9f58f9fdb4f19dccbe7cd3bfdd0a04. No aceptar paths ni SQL de HTTP. La separación por punto y coma sólo es válida para esta fuente fijada y sus nueve CREATE TABLE sin semicolons internos. No es un parser SQL general. .gitattributes conserva LF. Nuevas migraciones requieren extensión explícita, revisión y pruebas; no editar la 001 aplicada.

MigrationBackend es el puerto de orquestación. PdoMigrationBackend es el adaptador experimental para PDO MySQL/MariaDB, conexión dedicada con excepciones, prepared nativos, sin persistencia/reconexión y autocommit; no usar conexión del runtime. El caller debe cerrarla al terminar, incluso cuando se pierde lock. Requiere cuenta DDL separada y alcance mínimo.

## Secuencia
1. Validar SHA-256 y orden/número de sentencias antes de adquirir lock.
2. Adquirir GET_LOCK por esquema (timeout 0). Verificar posesión mediante CONNECTION_ID; lock cooperativo en una instancia, no barrera contra otros clientes ni cluster. No ejecutar otras operaciones en la misma conexión.
3. Si no existe celebritte_schema_ledger, sólo crear en esquema vacío visible. Si hay tablas preexistentes sin ledger, detener. No adoptar ni eliminar tablas automáticamente.
4. Leer ledger ordenado; MigrationPlan exige prefijo APPLIED y hash idéntico. Si ya aplicada, verificar nombres de tablas y retornar false (sin DDL).
5. Si pendiente, exigir sólo ledger en esquema; insertar APPLYING duradero antes de las nueve sentencias. Ejecutar secuencialmente y verificar nombres de tablas esperados (9 de dominio y ledger).
6. Transición condicional APPLYING a APPLIED; ante excepción intentar FAILED si es posible; si el estado es ambiguo, conservar registro y detener. No forzar APPLIED ni reintentar DDL ciegamente.
7. RELEASE_LOCK en finally. Si no se confirma liberación, cerrar conexión y revisar ledger. Errores del adaptador no deben llegar a usuarios ni logs sin redacción.

## Límites conocidos / NO-GO
- No probado contra MariaDB ni PDO MySQL; PHP 8.4.24 local sin driver.
- La verificación de tablas NO verifica tipo, columnas, claves, constraints, CHECK, collation, motor o permisos. Incluso con nombres correctos podría existir schema incompatible o ledger adulterado. Validar definiciones antes de aceptar esquema.
- GET_LOCK cooperativo, no excluye actores que ignoran lock. Asegurar ventana exclusiva y visibilidad del inventario completo, incluidas vistas y objetos adicionales según alcance. Confirmar instancia y permisos. No permitir reconexión.
- DDL puede producir commits implícitos. No prometer rollback transaccional. Ledger APPLYING/FAILED significa intervención manual; error de liberación o resultado ambiguo exige inspección.
- Sin CLI de aplicación. No ejecutar snippets ad hoc contra producción. Comandos existentes de inventario y conexión no aplican DDL.
- Cuentas, autorización, migraciones posteriores, backups reales y despliegue pendientes.

## Runbook de recuperación (laboratorio autorizado)
Detener despliegue y nuevas escrituras; preservar evidencia redactada, hash del release, versión de motor, estado de ledger y schema real. Confirmar que la sesión anterior terminó y el lock está libre. No editar hash/estado para eludir bloqueo ni usar DROP automático. Comparar schema con definición revisada; restaurar copia consistente y verificar restore en entorno separado, o diseñar reparación explícita revisada por operador. Reanudar sólo tras aprobación y pruebas. En producción futura, preparar backup/restore y ventana antes de DDL; no asumir que restore de DB sola preserva archivos o ledger de pagos.

## Matriz de aceptación pendiente
| Caso | Resultado requerido |
|---|---|
| PHP 8.5 + PDO MySQL/MariaDB real | Config privada, native prepares, UTC, strict SQL mode |
| Schema vacío aislado | Ledger y 9 tablas correctas, constraints y permisos verificados |
| Dos conexiones | Una posee lock, otra no ejecuta DDL |
| Segunda corrida | Sin DDL, estructura real validada |
| DDL parcial, proceso muerto, desconexión | Bloqueo durable, no retry automático |
| Fallo de transición o liberación | Estado inspeccionado, conexión cerrada, recuperación controlada |
| Drift de hash/ledger y schema adulterado | Rechazo antes de publicar |
| Roles runtime/migrador | DML no ejecuta DDL ni modifica ledger, DDL no es root |
| Restore | Copia aislada restaurada, integridad demostrada |
| CLI futura | Destino confirmado, backup/gates, sin HTTP ni secretos en args/logs |

## Evidencia
98 aserciones aprobadas con backend simulado en PHP 8.4.24: recorrido normal, no-op, inventario incorrecto, fuente alterada, lock denegado, fallo al iniciar, fallo en cada CREATE TABLE, fallos de verificación/finalización, drift y bloqueo de reintentos. Lint de 3 PHP nuevos y MigrationPlan. Los blobs probados, incluidos 001 y MigrationPlan, coinciden con los del árbol preparado en GitHub. No prueba sintaxis SQL del motor, lock real, DDL real, persistencia ni restore. DT-023/027/028/029/030 abiertas. Las 2.104 aserciones anteriores son evidencia histórica, no una nueva ejecución.

## Actualización 0.7.0
001 y runner permanecen sin cambios. Las 98 aserciones simuladas se reejecutaron en 0.7.0 y aprobaron. El nuevo registro consume el esquema previsto, no lo crea; sin CLI de aplicación ni aceptación de MariaDB real. Gates estructurales y de recuperación siguen abiertos.

## Actualización 0.8.0
Runner y 001 no modificados en 0.8.0; sus pruebas no se reejecutaron en este incremento. La verificación consume el esquema previsto, no lo crea. Validación estructural, lock de migración y restore siguen como gates.

## Actualización 0.9.0
Sin modificación de 001, runner ni ledger. El adaptador de sesiones depende de la tabla sessions prevista, no la crea. No se reejecutaron tests de migraciones ni se probó MariaDB. Gates de integridad y recuperación permanecen.

## Actualización 0.10.0
001 y runner permanecen intactos. Reset usa tablas previstas por 001; no acredita estructura ni ejecución real. No se reejecutó suite de migraciones; gates de DB y restore abiertos.

## Actualización 0.11.0
Sharing no altera 001, runner ni ledger. No se ejecutó SQL o migración real en este incremento. Metadatos, configuración de tarjetas y calendario necesitarán migraciones separadas revisadas antes de integración persistente.

## Actualización 0.12.0
Sin cambios en 001, runner o ledger; limitación de intentos usa archivo local, no migración SQL. No se reejecutaron pruebas de migración ni DB real. Gates de estructura y recuperación siguen abiertos.

## Actualización 0.13.0
Sin cambios a 001, runner o ledger; helper de transporte puro, no usa DB. No se reejecutaron pruebas de migración. Aceptación de MariaDB y estructura permanecen pendientes.

## Actualización 0.14.0
001, ledger y runner no cambian. No se ejecutó SQL ni suite de migraciones en 0.14.0. Gate de aceptación MariaDB y restore permanece.

## Actualización 0.15.0
001, ledger y runner permanecen intactos. No se ejecutó SQL ni pruebas de migraciones; gates de MariaDB y restauración abiertos.

## Actualización 0.16.0
001, ledger y runner intactos. No se ejecutaron migraciones ni SQL real en 0.16.0. Gate de estructura, rollback/restore y MariaDB permanece.

## Actualización 0.17.0
001, ledger y runner sin modificaciones. Formularios no acceden a DB; no se ejecutó MariaDB ni suite de migraciones en esta intervención. Gates de integridad y restore permanecen.

## Actualización 0.18.0
Sin cambios al runner, ledger ni migración 001. No se ejecutaron SQL ni pruebas de MariaDB; la prueba HTTP de laboratorio no usa base de datos.

## Actualización 0.20.0
IdentityBootstrap no ejecuta migraciones ni repara schema; presupone 001 validada y cuenta runtime separada. No se ejecutó SQL ni runner. Gates de DB real permanecen.

## Actualización 0.21.0
Sin cambios al runner, ledger ni 001. El bootstrap ejecutado con store simulado no ejecuta migraciones ni SQL. Pruebas de estructura, lock y restauración reales siguen pendientes.

## Actualización 0.22.0
El smoke HTTP no ejecuta SQL ni migraciones. Runner, ledger y 001 intactos; siguen pendientes pruebas reales de estructura, locks y restauración.

## Actualización 0.23.0
Aprovisionamiento de identidad no ejecuta migraciones, no modifica ledger ni schema. No se probó DB real.

## Actualización 0.24.0
Entrada bloqueada y verificador de layout no ejecutan SQL ni alteran ledger. Validación MariaDB y restauración siguen pendientes.

## Actualización 0.25.0
Frontera de entrada no ejecuta SQL ni migraciones; 001 y ledger intactos.

## Actualización 0.26.0
La nueva auditoría de topología es independiente del ejecutor: sólo SELECT de metadatos, sin aplicar migraciones ni escribir ledger. Verifica estructura parcial de 001 más ledger, pero no checksum, columnas, CHECK o contenido de ledger. No sustituye aceptación de MariaDB ni recuperación tras fallo.

## Actualización 0.27.0
La auditoría de columnas e índices amplía la comprobación externa de 001 y ledger; no cambia el ejecutor ni aplica migraciones. Todavía falta verificar CHECK, contenido del ledger, compatibilidad real y recuperación ante fallos.

## Actualización 0.28.0
Auditor externo exige ledger APPLIED único de 001, checksum fijado y fechas válidas; no modifica el ejecutor, no repara estados fallidos ni aplica DDL. Prueba real y recuperación siguen pendientes.

## Actualización 0.29.0
Auditor de seguridad separado del ejecutor. No crea ni altera objetos, ni concede permisos, ni escribe ledger. Mantener cuenta de migración independiente de login y auditor; falta probar restauración y enforcement real.

## Actualización 0.30.0
prepare invoca el ejecutor real sólo en esquema desechable nuevo y comprueba segunda ejecución idempotente tras éxito confirmado. No se ejecutó contra MariaDB. No reintentar tras fallo o commit ambiguo ni usar producción.

## Actualización 0.32.0
Sin cambios de ejecutor ni nueva evidencia de MariaDB; gate de migraciones permanece abierto.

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

## Evidencia de recuperación — 2026-12-15

001 se aplicó en los nueve esquemas desechables y se preservó ledger APPLIED/hash en nueve restores 49584228054. Se comprueba igualdad del dump, FK y cuarentena posterior, sin modificar bytes históricos de la migración ni promover borradores. El comentario original de 001 sobre ausencia de validación se mantiene por integridad del checksum; no refleja la evidencia posterior de CI. No se ensayó recuperación de DDL parcial en hosting ni se autoriza reintentar automáticamente.
