# 38 — Auditoría parcial de topología de esquema

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.26.0: contrato puro probado con metadatos sintéticos; adaptador PDO preparado, aún no validado contra motor real. No desplegar.

## Alcance

SchemaTopology::verify compara tres conjuntos de filas con el contrato explícito de migración 001 y su ledger. Espera exactamente las nueve tablas de aplicación y celebritte_schema_ledger. Todas deben ser BASE TABLE e InnoDB; las nueve tablas de aplicación deben declarar utf8mb4_unicode_ci. El ledger hereda la collation de tabla de la base según su DDL actual, por lo que no se exige una collation específica para esa tabla.

Las claves primarias y únicas se comparan por tipo y columnas ordenadas, no por el nombre de índices secundarios. Se exigen índices BTREE ascendentes sin prefijos, posiciones consecutivas y ausencia de claves únicas adicionales. Las claves foráneas se comparan por tabla, columnas locales ordenadas, tabla de referencia y columnas referenciadas en el mismo esquema. Sólo RESTRICT o NO ACTION para UPDATE/DELETE. Se rechazan faltantes, extras, duplicados y referencias cruzadas. Los nombres generados por MariaDB no forman parte del contrato. Las posiciones pueden recibirse como enteros o cadenas decimales canónicas; el orden de las filas devueltas no importa.

Las FK compuestas de profiles, events y event_members son especialmente relevantes para evitar referencias entre workspaces. La existencia de esas restricciones no acredita por sí sola autorización de aplicación ni ausencia de datos inconsistentes.

## Adaptador y comando

PdoSchemaTopology requiere una conexión mysql dedicada no persistente, errores por excepción, prepared nativos y autocommit, sin transacción activa. Ejecuta SELECT estáticos sobre information_schema.TABLES, STATISTICS, KEY_COLUMN_USAGE y REFERENTIAL_CONSTRAINTS para el esquema seleccionado. No aplica DDL/DML, ni repara tablas, ni cambia el ledger. DatabaseConfig configura previamente la sesión de conexión según su contrato. Los errores se convierten en mensajes genéricos para no exponer detalles de conexión o del esquema.

Sólo ejecutar por CLI en laboratorio aislado y quiescente, con autorización y credenciales de auditoría que tengan visibilidad completa de metadatos del esquema:

```sh
php scripts/schema-topology.php /ruta/privada/db.json /ruta/webroot
```

Las rutas son ilustrativas. No pasar secretos por argumentos; no copiar el script a webroot. El comando devuelve exit 0 y SCHEMA_TOPOLOGY_OK únicamente cuando coincide la topología cubierta; exit 1 ante fallo y exit 2 por argumentos incorrectos. No equivale a aprobación de release. No ejecutar en producción sin autorización explícita y revisión operativa.

## Evidencia reproducible

PHP CLI 8.4.24 local: lint de los cuatro archivos PHP nuevos y ejecución de php tests/schema_topology.php, 276 aserciones aprobadas. Fixtures independientes representan tablas, índices y relaciones de 001 y ledger; pruebas de orden invertido, eliminación de filas, tablas adicionales o duplicadas, motor, tipo y collation incompatibles, columnas/posiciones de índices alteradas, índices con prefijo o dirección descendente, claves duplicadas, FK externas y cascadas. Se comprobó el código 2 del CLI sin argumentos. Hashes Git de los cuatro archivos nuevos cotejados con el árbol candidato. 5.576 aserciones PHP acumuladas; las 5.300 anteriores son evidencia histórica no reejecutada.

No hay PDO MySQL ni servidor MariaDB en el entorno local; no se ejecutaron las consultas de metadatos contra un motor real. El adaptador sólo pasó lint. La compatibilidad exacta de aliases, representaciones y metadatos debe verificarse sobre la versión de MariaDB de destino.

## Límites y próximos gates

No se verifican tipos de columnas, longitudes, nullability, defaults, collation individual, CHECK, índices no únicos, contenido/checksum/estado del ledger, triggers, rutinas, privilegios, enforcement de FK, integridad de filas ni datos históricos. Las consultas separadas no aseguran snapshot consistente frente a DDL concurrente; no ejecutar con cambios de esquema en curso. Metadatos filtrados por privilegios pueden ocultar objetos; comprobar visibilidad y aislamiento del esquema. No sustituye validación transaccional, pruebas A/B, restauración, migrador ni autorización. No se modificó 001, ni se conecta al runtime o entrada pública.

DT-029 avanza, permanece abierta; DT-023/027/028/030 y gates de activación continúan pendientes. Siguiente: contrato de columnas, CHECK, índices secundarios y ledger, auditoría de permisos y laboratorio MariaDB real. El punto de entrada público sigue cerrado. No desplegar.

## Actualización 0.27.0
La auditoría de columnas e índices secundarios complementa este contrato sin modificarlo. El nuevo CLI schema-columns.php ejecuta primero topología y luego columnas; sigue pendiente comprobar CHECK, contenido del ledger, privilegios, enforcement y formatos reales de MariaDB. Ver 39.

## Actualización 0.28.0
SchemaIntegrity complementa topología con CHECK y ledger; CLI schema-integrity.php combina las tres auditorías. No se reejecutó la suite topológica ni se validó MariaDB real. Ver 40.

## Actualización 0.29.0
SchemaSecurity añade inventario de objetos visibles y contrato de grants de login/logout, con dos cuentas separadas. No sustituye topología ni acredita permisos efectivos. No se reejecutó esta suite; ver 41.

## Actualización 0.30.0
Laboratorio prepare y exercise invocan el auditor topológico real; no se ejecutaron contra MariaDB. El contrato y los fixtures anteriores no cambian; revisar compatibilidad de metadatos en la primera ejecución autorizada.

## Actualización 0.32.0
Sin cambios al auditor de topología; no reejecutado en esta intervención de diseño.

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
