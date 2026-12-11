# 39 — Auditoría de columnas e índices secundarios

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.27.0, 2026-12-08: implementación probada con metadatos sintéticos; no validada en MariaDB real. No desplegar.

## Alcance

SchemaColumns::verify compara un inventario exacto de 55 columnas de las nueve tablas de migración 001 y celebritte_schema_ledger. Exige nombres, COLUMN_TYPE, nulabilidad, default literal, charset y collation individuales, EXTRA vacío y ausencia de expresión generada. No compara el orden físico de columnas. Los valores esperados se transcribieron de 001 y del DDL del ledger; no se modificó ninguno.

El contrato incluye IDs binarios de 16 bytes, digests de 32 bytes, claves binarias de email/identidad, hashes de contraseña ASCII, slugs ASCII, timestamps datetime(6), enumeraciones de roles/estados/idioma, valores de privacidad por defecto y versión de política unsigned. El ENUM state del ledger hereda el charset/collation de su tabla; el adaptador obtiene ambos de information_schema. Los defaults se comparan estrictamente con la representación esperada de MariaDB, incluyendo literales de texto entre comillas y SQL NULL nullable como null o NULL sin comillas. Los formatos reales de COLUMN_TYPE y COLUMN_DEFAULT deben confirmarse en la versión de destino antes de afirmar compatibilidad. No convertir diferencias automáticamente a equivalencias.

Se comparan seis formas esperadas de índices secundarios no únicos (incluidos soportes de FK implícitos), BTREE ascendentes, sin prefijos y con posiciones consecutivas: identities(user_id), memberships(user_id), events(workspace_id,owner_user_id), event_members(workspace_id,user_id), sessions(user_id,expires_at), identity_tokens(user_id,purpose,expires_at). Se ignoran nombres de índice generados y orden de filas de metadatos, no el orden de columnas dentro de cada índice. Se rechazan faltantes, extras y duplicados. Las formas de índices generados por el motor son una hipótesis pendiente de prueba real; una diferencia legítima bloqueará conservadoramente la auditoría y deberá revisarse.

## Adaptador y procedimiento

PdoSchemaColumns usa una conexión mysql dedicada, no persistente, con errores por excepción, prepared nativos, autocommit y sin transacción activa. Obtiene charset/collation de ledger y metadatos de information_schema.COLUMNS y STATISTICS mediante SELECT estáticos. Los errores se convierten en mensajes genéricos. La auditoría no escribe datos o DDL; DatabaseConfig configura previamente la sesión de conexión. No es una instantánea atómica frente a cambios de esquema concurrentes. Ejecutar sólo sobre laboratorio aislado y quiescente, con autorización y visibilidad completa de metadatos.

```sh
php scripts/schema-columns.php /ruta/privada/db.json /ruta/webroot
```

Las rutas son ilustrativas. No pasar secretos en argumentos ni publicar scripts. El CLI invoca primero PdoSchemaTopology y luego PdoSchemaColumns; exit 0 y SCHEMA_COLUMNS_OK significan sólo coincidencia del contrato cubierto, exit 1 indica fallo, exit 2 argumentos incorrectos. No instala, repara, migra, habilita identidad ni aprueba release.

## Evidencia

PHP CLI 8.4.24 local: lint de los cuatro archivos PHP nuevos. php tests/schema_columns.php: 585 aserciones aprobadas con fixture sintético independiente transcrito de 001 y el ledger. Se probaron 55 columnas, orden invertido de filas, faltantes, duplicados, extras, diferencias de tipo/nulabilidad/default/charset/collation/EXTRA/generación, y seis índices secundarios con mutaciones de posiciones, columnas, prefijo, dirección y tipo. CLI sin argumentos devuelve código 2. Los cuatro blobs nuevos coinciden por hash Git con los archivos locales probados. Total PHP acumulado 6.161 aserciones; 5.576 anteriores no reejecutadas. No se ejecutaron consultas PDO contra un motor ni una suite integral.

## Pendientes

CHECK de expiración, contenido/checksum/estado y fechas del ledger, triggers, rutinas, permisos y visibilidad completa, enforcement de FK y CHECK, integridad de filas y pruebas transaccionales en MariaDB real. Confirmar formatos y formas de índices implícitos en el motor, sin relajar el contrato sin evidencia. No sustituye autorización por recurso ni pruebas A/B, restauración o gates de infraestructura. DT-029 avanza y permanece abierta; DT-023/027/028/030 y demás bloqueantes no se cierran. Entrada pública bloqueada, sin despliegue.

## Actualización 0.28.0
SchemaIntegrity complementa columnas e índices con CHECK de expiración y ledger APPLIED de 001, checksum fijado y fechas válidas. No se reejecutó suite de columnas; quedan pendientes formatos del motor, enforcement, privilegios, triggers y filas. Ver 40.

## Actualización 0.29.0
La auditoría de seguridad complementa los contratos de columnas e índices, sin modificar sus comprobaciones. Persisten las pruebas de representaciones de metadatos, visibilidad y enforcement real. Ver 41.

## Actualización 0.30.0
Laboratorio incluye auditoría de columnas e índices previa al ejercicio; no acredita aún representaciones de MariaDB ni formas implícitas de índices. Sin cambios de contrato.

## Actualización 0.32.0
Sin cambios al auditor de columnas/índices; MariaDB real pendiente.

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
