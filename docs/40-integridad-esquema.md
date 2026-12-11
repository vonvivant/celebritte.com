# 40 — Integridad de CHECK y ledger de migraciones

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.28.0, 2026-12-08: contrato y pruebas sintéticas aprobados; adaptador PDO no ejecutado contra MariaDB real. No desplegar.

## Alcance

SchemaIntegrity exige exactamente dos CHECK, uno en sessions y otro en identity_tokens, con expresión expires_at > created_at. Sólo acepta whitespace ASCII, quoting opcional de identificadores con acento grave y paréntesis exteriores balanceados. No interpreta SQL arbitrario ni acepta expresiones debilitadas, comentarios, operadores alternativos o referencias calificadas. Los nombres generados de constraints no forman parte del contrato; se exige que sean no vacíos y sin caracteres de control.

El inventario debe contener exactamente 001_identity_tenancy.sql con SHA-256 4468a4e35610721c22e2fa866ba0bbc98c9f58f9fdb4f19dccbe7cd3bfdd0a04. No aceptar migraciones adicionales sin revisión explícita. Se exige un único registro APPLIED con nombre y checksum idénticos, started_at y finished_at en formato datetime(6) válido, fechas de calendario y horas válidas, fin no anterior a inicio. APPLYING, FAILED, ledger vacío, duplicado, checksum cambiado o inventario distinto detienen la auditoría. Se admiten timestamps iguales. Los valores de fecha no acreditan origen, reloj real ni ejecución efectiva de DDL.

## Ejecución

PdoSchemaIntegrity usa PDO mysql dedicado, no persistente, excepciones, prepared nativos y autocommit sin transacción activa. Lee information_schema.CHECK_CONSTRAINTS de MariaDB y el ledger mediante SELECT estáticos. El CLI obtiene inventario con MigrationPlan y ejecuta topología, columnas e integridad, en ese orden. DatabaseConfig establece previamente la sesión según su contrato. No se ejecuta DDL/DML, no se repara el ledger ni se habilita runtime. Errores genéricos sin datos de conexión.

Sólo en laboratorio aislado, quiescente, con autorización y visibilidad completa de metadatos y lectura del ledger:

```sh
php scripts/schema-integrity.php /ruta/privada/db.json /ruta/webroot
```

Rutas ilustrativas; no poner credenciales en argumentos ni publicar scripts. Exit 0 y SCHEMA_INTEGRITY_OK significan coincidencia de los contratos cubiertos, no aprobación de release. Exit 1 ante fallo, 2 por argumentos incorrectos. Las consultas separadas no garantizan snapshot coherente bajo cambios concurrentes. No ejecutar sobre producción sin autorización y revisión operativa.

## Evidencia

PHP CLI 8.4.24 local. Lint de los cuatro PHP nuevos. php tests/schema_integrity.php: 52 aserciones aprobadas con metadatos y ledger sintéticos, incluyendo expresiones exactas y variantes permitidas, rechazo de CHECK incorrectos/faltantes/extra, drift de inventario, estados incompletos, hashes alterados, filas faltantes/duplicadas y fechas inválidas o invertidas. CLI sin argumentos exit 2. Los cuatro archivos cotejados por hash Git. 6.213 aserciones PHP acumuladas, 6.161 anteriores no reejecutadas. No hubo corrida integral. Sin driver PDO MySQL ni servidor MariaDB local; las consultas y representaciones reales de CHECK_CONSTRAINTS y DATETIME(6) no están verificadas.

## Límites y pendientes

No se prueba enforcement de CHECK/FK (incluidas variables de sesión/servidor), integridad de filas, privilegios, triggers/rutinas, procedencia del release, exactitud del reloj, transacciones, aislamiento persistente o restauración. Verificar metadatos e índices implícitos en MariaDB real; diferencias legítimas deben revisarse sin relajar el contrato por inferencia. DT-029 avanza, sigue abierta junto con DT-023/027/028/030 y los gates de identidad/hosting. Siguiente: auditoría de privilegios y objetos ejecutables, laboratorio MariaDB real y pruebas de enforcement/transacciones. Entrada pública permanece bloqueada. No desplegar.

## Actualización 0.29.0
Nuevo auditor independiente de objetos y grants de login/logout. Comprueba variables de sesión de FK/CHECK/unique, no su enforcement efectivo ni privilegios heredados. El CLI de integridad conserva su alcance anterior; ejecutar ambos sólo en entorno autorizado y quiescente. Ver 41.

## Actualización 0.30.0
Laboratorio integra auditoría de CHECK y ledger y prevé una prueba negativa de CHECK de sessions con rollback. No se ejecutó contra el motor ni se acreditó enforcement de identity_tokens.

## Actualización 0.32.0
Sin cambios a CHECK o ledger; 001 intacta.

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
