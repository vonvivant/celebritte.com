# 42 — Laboratorio desechable de MariaDB

## 2026-12-16 — actualización de contrato

El laboratorio lifecycle aplica 029 únicamente al schema desechable, con verificación de blob; ejercita alta, emisión, activación, entrega, cuota, cooldown, reset, rollback inducido, rechazo de roles amplios, leases, incertidumbre y restauración. CI 49891101052 / 153752038019: 5 aserciones DDL, 78 de flujo, 57 OIDC, 378 de grants y los nueve laboratorios PASS. Pruebas adicionales de identidad 155, vault 57 y config 26. Sin envío real. Ver [91](91-entrega-identidad.md).

## 2026-12-16 — login por columnas

`identity_login` limita lectura de usuario a id, email, hash y elegibilidad; sólo permite insertar los campos de sesión y modificar revoked_at. IdentityBootstrap::production audita el contrato exacto antes de montar el router. El ejercicio lifecycle usa cuatro cuentas separadas y comprueba login/reset/logout y denegaciones cruzadas. El contrato histórico por tabla se conserva sólo en el primer fixture. Pendiente CI de esta revisión, no habilitar producción.

## Evidencia consolidada de laboratorio — 2026-12-16

CI 49870863798 / 153680391989 sobre 0caaafc: 9/9 laboratorios MariaDB, 2499 aserciones cuantificadas (1537 funcionales, 757 restauración, 205 cuarentena), 346 del auditor sintético de grants y Studio smoke PASS. Se cuentan sólo líneas de evidencia con contador explícito. Regresión integral 49868034604 / 153670436853 sobre 02c9b1e: 125 PHP, 43 Studio, 43 QA, cero fallos. La integral de la revisión 0caaafc aún no está confirmada al registrar esta evidencia. La revisión posterior c7f406d incorpora dos entradas restringidas sin fallback, con 16 nuevos checks HTTP (CI 49871460176 pendiente al registrar).

OIDC (36 SQL), admin (70), owner (51), fecha/calendario y correo/consentimiento (87), billing y prueba de servidor (69), organizador combinado (43): 356 aserciones en seis ejercicios nuevos o ampliados, sin sumar reejecuciones. 600 blobs y 93 Markdown en c7f406d. Los contratos exactos por columnas no son RLS; las rutas públicas siguen bloqueadas.


## 2026-12-16 — opciones restringidas de publicación

El guest lab añade borradores 018/024/027 verificados y un ejercicio opcional con catorce cuentas independientes, montaje, calendario público/privado, consentimiento, replay, supresión y correo sintético. CI 49869337341 confirma 87 aserciones; OIDC/admin/owner confirmados en 49868715570.

## 2026-12-16 — separación del propietario

Nuevo owner-restricted-db-lab.php usa fixture publicado, revisiones canónicas, CAS, cambio de visibilidad, grant, revocación, retirada y retorno al puntero público original; comprueba montaje HTTP sin fallback y denegaciones SQL. 51 aserciones confirmadas en 49868715570.

## 2026-12-16 — separación administrativa

Nuevo admin-restricted-db-lab.php después del lector público en publication-admin: elevación, replay TOTP, precios CAS, ofertas, moderación, revocación y denegaciones; sin llamadas de proveedor. 70 aserciones confirmadas en 49868314877.

## 2026-12-16 — separación de OIDC

`oidc-restricted-db-lab.php` verifica las tres cuentas en esquema desechable: cifrado y consumo, replay, expiración, alta/login/link y revocación, rechazo de permisos cruzados. No consulta proveedor; 36 aserciones confirmadas en 49868034604.

## 2026-12-16 — evidencia y dependencias actuales

CI 49838529270/153565458818 confirma 9/9 laboratorios MariaDB, 2126 aserciones SQL cuantificadas (1194 funcionales, 728 restore, 204 cuarentena) y 232 comprobaciones sintéticas de grants; smoke 153565457507 PASS. Los nuevos ejercicios suman 37 materialización, 45 entrega/cursor, 66 organizador y 65 invitados (213), más 4 del preflight del borrador 025. Integral anterior 49835816096/153555816623 PASS: 125 PHP, 43 Studio, 43 QA. La integral de a19b953 permanece pendiente al registrar esta evidencia; no extrapolar. La revisión nueva añade 65 aserciones invitado; no usa transporte real, datos comerciales ni restauración a producción.

## 2026-12-16 — separación del organizador

Se agrega ejercicio `organizer-restricted-db-lab.php` al finalizar los labs de organizador y worker: perfiles 67/3, RSVP y eventos; creación, lectura, CAS, borrado permitido/denegado, revocación, y ruta de aplicación con metadatos HTTP sintéticos. El ejercicio no monta TLS/FPM. Aceptación SQL de esa revisión confirmada en 49837568763. Remember ya pasó 82 aserciones adicionales en 49836495996.

## 2026-12-16 — permisos del materializador Remember

El laboratorio Remember de CI se amplía en dos pasos posteriores al ejercicio general: cuentas de materialización y cuentas de cola/cursor, con fixtures sintéticos, grants exactos y pruebas positivas y negativas. Se incluye borrador 025 con checksum ya registrado para probar el enlace sin SMTP. CI 49835816096 confirmó el primer paso de integración SQL; la ampliación de cola pasó en 49836495996. No promover borradores ni ejecutar el laboratorio sobre datos reales.

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado vigente 0.62.0, 2026-12-15: nueve laboratorios reales aprobados en GitHub-hosted CI. No desplegar. Los registros 0.30–0.62 anteriores son históricos; ver evidencia al final.

## Condiciones obligatorias

Este comando es MUTANTE: crea tablas y filas sintéticas. Nunca ejecutarlo en producción, hosting con datos reales ni servidor compartido con producción. Usar un servidor MariaDB aislado y descartable, sin tráfico ni DDL/DML concurrente, autorizado por el operador, con PHP y PDO MySQL, Argon2id, configuración privada y visibilidad completa de metadatos. El operador debe verificar independientemente aislamiento, identidad del servidor, cuentas, versión y procedencia de código. El nombre de base y flag son barreras contra errores, no prueba de aislamiento.

Crear previamente un esquema completamente vacío con nombre celebritte_lab_ seguido de exactamente 16 dígitos hexadecimales minúsculos. No usar el ejemplo como nombre real sin verificar. Preparar configuración de migración privada para ese esquema exclusivamente, sin privilegios sobre otros esquemas. DatabaseConfig exige host local, archivo fuera de ambas raíces y permisos privados; no enviar secretos por argumentos o logs. No automatizar CREATE DATABASE, CREATE USER, GRANT, DROP o limpieza contra un servidor externo o compartido. Excepción aislada: el launcher CI crea esquemas únicamente dentro de su propio contenedor desechable; no se conecta a hosting. El operador debe aprovisionar las cuentas de forma separada y comprobar su alcance antes de ejecutar.

## Fase prepare

```sh
php scripts/mariadb-lab.php prepare --disposable /ruta/privada/migration-db.json /ruta/webroot
```

Rutas ilustrativas. Exige CLI, flag exacto, nombre permitido, DATABASE() idéntico, versión que contenga MariaDB, controles de sesión y ausencia de objetos visibles, y esquema sin tablas. Invoca MigrationRunner y PdoMigrationBackend reales con la migración fijada 001. Sólo tras éxito confirmado repite deliberadamente para comprobar que no reaplica DDL. Audita topología, columnas, CHECK y ledger; exige aplicación sin filas. LAB_PREPARED significa que la fase terminó, no que producción esté aprobada.

## Ejercicio separado del organizador (borrador 002)

Preparar una base desechable independiente con `php8.5 scripts/mariadb-lab.php prepare --disposable /ruta/privada/migration-db.json /ruta/webroot`. No ejecutar la fase exercise de identidad antes: se exige 001 íntegro y tablas de aplicación vacías. Después, sólo en ese servidor aislado y autorizado, ejecutar:

```sh
php8.5 scripts/organizer-db-lab.php --disposable /ruta/privada/migration-db.json /ruta/webroot
```

El script es MUTANTE: toma lock, audita 001 y ledger, verifica los blobs exactos de 002, 003 y 004, crea ocho tablas borrador fuera del ledger de migraciones, inserta dos tenants sintéticos y prueba adaptadores reales con dos conexiones secuenciales (no concurrencia simultánea). Incluye CRUD, aislamiento negativo, versión obsoleta, FK, fencing y revocación. No prueba grants mínimos con cuentas separadas; no hay envío. No repetir tras fallo, no limpia ni revierte DDL; desechar entorno por operación autorizada. Sólo lint y rechazo de argumentos incorrectos ejecutados; no se dispone de PHP 8.5 ni MariaDB real. No aprobar 002 por existencia del script.

## Fase exercise

Aprovisionar previamente dos cuentas distintas, fixture y login, para el mismo esquema, host y puerto. La cuenta fixture debe tener visibilidad completa de metadatos, lectura del ledger y todas las tablas, e INSERT de users/sessions para las pruebas. La cuenta login debe respetar el contrato candidato de 41: SELECT users y SELECT, INSERT, UPDATE sessions. No ampliar grants para hacer pasar las pruebas por inferencia; revisar resultados reales. No usar la cuenta migradora como cuenta de login. Mantener configuraciones privadas distintas.

```sh
php scripts/mariadb-lab.php exercise --disposable /ruta/privada/fixture-db.json /ruta/privada/login-db.json /ruta/webroot
```

Comprueba nuevamente objetos, checks de sesión, topología, columnas e integridad, y que las nueve tablas de aplicación estén vacías. Comprueba cuentas distintas por CURRENT_USER(), configuración coincidente y grants de login. Dos operaciones de cero filas deben ser rechazadas por privilegios: UPDATE users y SELECT identity_tokens, código esperado 1142. Si son aceptadas o fallan por otro motivo, detener.

Si todo coincide, siembra un usuario ACTIVE y verificado con ID y credenciales aleatorios y correo example.invalid, sin crear perfil ni enviar mensajes. Prueba CHECK de expiración igual a creación (4025) y FK a usuario inexistente (1452) sobre sessions con cuenta fixture dentro de transacción que revierte. Después usa PasswordSession y PdoPasswordSessionStore reales: contraseña incorrecta sin sesión, login correcto y resolución, digest binario y usuario exactos, TTL 43200 segundos, logout repetido y rechazo de sesión revocada. No atraviesa gateway, rate limiting, CSRF ni HTTP. No prueba concurrencia, registro, verify/reset, FK compuestas o CHECK de identity_tokens. Los códigos de error y formatos de metadatos son expectativas pendientes de verificación real.

LAB_EXERCISE_OK significa que el flujo previsto terminó. El usuario sintético y la sesión revocada quedan persistidos intencionalmente. No realizar limpieza automática, DROP, DELETE ni repetir sobre esquema usado. Exit 1 informa únicamente etapa fija del fallo; revisar el estado offline y no reintentar tras DDL parcial o commit incierto. Exit 2 indica uso incorrecto. El operador decide cómo descartar el entorno completo después de conservar evidencia no sensible. No publicar tokens, hashes, credenciales, SHOW GRANTS ni diagnósticos que los contengan.

## Evidencia local

PHP CLI 8.4.24: lint de los tres PHP nuevos aprobado; php tests/mariadb_lab_guard.php, 80 aserciones aprobadas con inventarios y excepciones sintéticos. Casos de nombres inválidos, conteos ausentes/no cero/extra, tipos inesperados y códigos exactos de rechazo. CLI sin argumentos y flag incorrecto exit 2. Los tres blobs fueron cotejados por hash Git. 6.390 aserciones PHP acumuladas; 6.310 anteriores no reejecutadas. No hay PDO MySQL ni servidor MariaDB local; ninguna fase prepare/exercise, consulta real, migración, inserción, transacción o login contra motor fue ejecutada. No contabilizar el laboratorio como aprobado.

## Siguiente gate

Con un entorno aislado autorizado, ejecutar las dos fases y revisar metadatos, visibilidad, privilegios y enforcement real. Si falla por diferencias de versión, documentar evidencia antes de ajustar contrato. Después extender pruebas a registro, verify/reset, aislamiento A/B, concurrencia y restore; integrar despacho privado y HTTP con persistencia real. DT-023/027/028/029/030 y demás bloqueantes continúan abiertos. Sin cambios a 001 ni a public/index.php. No desplegar.

## Actualización 0.31.0
Avance de catálogo independiente del laboratorio MariaDB. No se ejecutaron prepare/exercise ni se modificó la migración. Los gates F0/F1 permanecen abiertos.

## Actualización 0.32.0
No se ejecutó prepare/exercise. El refinamiento visual no cierra los gates de motor.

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


El ejercicio desechable del organizador incorpora casos de creación/actualización de settings, proyección y conflictos de versión sobre la tabla ya prevista por 002; no se alteró el borrador SQL. Casos preparados, no ejecutados por ausencia de PHP 8.5 y MariaDB/PDO MySQL.


## Ampliación 003

El ejercicio incluye opt-in por evento, ausencia de consentimiento, aislamiento de otro propietario, CAS, rechazo de backlog previo, resolución de destinatario posterior, baja y cambio de timestamp de verificación. Sólo direcciones sintéticas, sin SMTP. 001/002 no se alteran. Casos SQL preparados, no ejecutados. [74](74-consentimiento-avisos.md).


El ejercicio incluye 004: creación, actualización, CAS, cambio de moneda rechazado, aislamiento A/B, revocación y persistencia de dos revisiones. Preparado, no ejecutado. [76](76-metas-monetarias.md).


El ejercicio desechable incluye alta de segundo evento, slug duplicado, listado A/B, edición CAS y archivo sin borrado, con dos conexiones secuenciales. No se altera 001 ni se ejecutó el motor. [77](77-eventos-propios.md).

## Evidencia vigente y ampliación del laboratorio

CI 49462508319 (3f5b5d8), job 152262800750: PHP 8.5.13 y MariaDB 11.4.14; cinco laboratorios reales aprobados en esquemas sintéticos independientes. Identidad básica, ciclo de cuenta (31 aserciones), organizador, fecha publicada y Remember (139 aserciones, sin SMTP). La imagen se fija al digest sha256:221c31c85c2243416cd7067326bc803694243bcf1d1edd3e655bee3e3124a476 observado en la primera ejecución positiva 49460898895. 001 se aplica sólo en esquemas desechables; los borradores siguen fuera del ledger productivo. No acredita hosting, grants completos, proveedores, restauración ni lanzamiento.

scripts/identity-lifecycle-db-lab.php ejecuta el registro real en 001, comprueba alta de cuatro filas, rollback por email y slug duplicados, verificación con reemisión/caducidad/consumo único, dos sesiones A y una B, recuperación con tokens caducados/revocados, cambio de contraseña y revocación exclusiva A, rechazo de snapshot de hash obsoleto. Dos conexiones secuenciales; no entrega de email ni prueba de concurrencia simultánea. scripts/remember-db-lab.php verifica hashes de borradores 002/005–008/018–024 antes de DDL, usa fixtures con timestamps ajustados exclusivamente en DB desechable, dos tenants, reglas, consentimiento, materialización idempotente, legacy, sweep, enqueue/claim/fence, supresión y cuarentena. Sin SMTP; resultados uncertain/suppressed son simulados explícitamente. 31 y 139 aserciones respectivamente. No se promueven borradores ni se cambia 001.

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

Run 49547890769, job 152553925416: PHP 8.5.13, MariaDB 11.4.14 desechable, 8/8 laboratorios PASS. Nuevos: billing 121, invitados 158 y admin/OIDC 82 aserciones (361 nuevas); identidad ciclo 31 y Remember 139 reejecutadas. No SMTP, llamadas de proveedor ni datos reales.

El launcher crea un esquema independiente por lab. billing-db-lab.php aplica borradores 005/006/007/011/012 con hashes revisados, verifica reserva/liberación de cupón, idempotencia de órdenes, preferencia sintética, monto/config, conciliación, revocación por reembolso, grant gratuito y lease de webhook. guest-db-lab.php usa 002/005–010/026/028; verifica canje único, aislamiento A/B, RSVP CAS, mensajes idempotentes, deseos aprobados, agenda/regalos, ICS, consentimiento y recuperación de reserva de correo; comprueba cascadas sin eliminar historial de intento. admin-oidc-db-lab.php usa 005/013/014/017; TOTP, replay, cuota, rol, sesión base, precios/CAS/solapamiento, revocación, estado OIDC cifrado, consumo único, altas y vinculación. Relojes de sesión congelados únicamente en fixture TOTP, identidades/observaciones sintéticas. No prueba proveedor, SMTP, moderación completa ni concesiones mínimas para todos los adapters. RSVP y buzón de invitados vuelven a consultar reloj SQL inmediatamente antes de retornar datos protegidos o confirmar la transacción; límite mínimo entre derecho, concesión y sesión. Si vence, rollback incluso después de escrituras de RSVP/outbox o mensaje/recibo/outbox; si retrocede reloj, error cerrado. Ocho casos adicionales con PDO guionado; job SQL incluye ambas suites focalizadas. El recorrido SQL normal de invitados pasa en b5dd1b3; no prueba simultaneidad real durante expiración.

## Ejercicio publicación/admin y cuenta lectora — 2026-12-15

En el launcher exclusivo GitHub-hosted, preparar 001 en esquema nuevo y ejecutar `python3 scripts/studio-manifest.py --projects` a archivo privado antes de pasar stdin a `scripts/publication-admin-db-lab.php --disposable FIXTURE_CONFIG WEB_ROOT`. Verifica hashes de borradores 002/005–009/013–016, mantiene lock y crea sólo fixtures. Las carreras arrancan procesos PHP separados con conexión propia; padre coordina bajo lock de evento, recibe resultados sin tokens, espera hijos y registra sólo delta de deadlocks ante fallo. No repetir un esquema parcialmente modificado. Run 49562815650 confirma nueve labs, publicación/admin 214 e invitados 166 aserciones.

Tras el ejercicio, la variante a5e8005 conserva un evento público ganador y otro borrador sin derecho; el launcher provisiona una cuenta distinta SELECT por columna sobre perfiles, usuarios (sin hash/email), eventos, membresías, publicaciones, revisiones y cuatro tablas billing. `publication-reader-db-lab.php --disposable FIXTURE_CONFIG READER_CONFIG WEB_ROOT` prueba lectura autorizada y denegaciones SQL (incluidas escrituras de cero filas). No es una cuenta con aislamiento por fila: las columnas de revisiones contienen contenido no publicado. No reutilizarla para guest privado/fecha principal/edición. CI 49563612122/152609738625: 25/25 aserciones de lector y 222 publicación/admin. Deniega SELECT de password_hash, email_key, sesiones, cotización, drafts, grants de invitado y sesiones admin, más UPDATE/DELETE/INSERT de cero filas. El esquema conserva fixtures hasta destruir el contenedor. No es una receta de provisioning comercial.

## Ensayo de restore y cuarentena — 2026-12-15

Cada uno de los nueve labs, después de un resultado exitoso, genera un dump lógico consistente dentro del contenedor aislado y lo cifra con V2. Se restaura a archivo nuevo y a esquema distinto, importando con una cuenta restringida a ese nuevo esquema. Se comparan dumps ordenados por PK byte a byte, se comprueba ledger 001, objetos/checks de sesión, ausencia de FK huérfanas (incluidas compuestas) y publicación recuperada. En publication-admin también se prueba set SQL + manifiesto Studio. Después la copia se pone en cuarentena, se induce fallo CHECK para comprobar rollback de revocación, se verifica sesión real denegada, se comprueba segunda ejecución sin cambios y se compara de nuevo el origen. 49583844897 confirma 728 checks post-restore, 204 cuarentena y nueve round trips. Restauración no incluye cuentas SQL, media externa, proveedores, cron ni secretos reales. El nuevo ejercicio de cuentas signup/verify de 4081b9a se ejecuta antes del dump lifecycle; resultado 29/29 PASS en 49584228054; el laboratorio de ciclo de cuenta conserva 39 aserciones.

## Cuentas y workers — 2026-12-15

Launcher amplía lifecycle con reset y auditor exacto (55 aserciones combinadas); organizer con dos cuentas worker/links y transporte sintético (54); billing con receptor/reconciliador separados, HTTP y GET sintéticos (56); admin/OIDC con vigencia/autocommit (88). Probe recepción confirma 1062, lectura bloqueada y rollback; diagnóstico numérico sólo ante fallo. CI 49600333800/152741564336 aprueba nueve labs/restores, 1909 SQL (977 funcionales, 728 restore, 204 cuarentena). No importa cuentas/grants al restore, no usa secretos de proveedor ni envía SMTP.

### Avance de seguridad — 2026-12-16

El nuevo laboratorio guest-restricted-db-lab.php se ejecuta tras guest-db-lab.php en el esquema descartable con cinco credenciales distintas y un proyecto Studio canónico. Comprueba canje, lectura, RSVP, idempotencia, agenda, revocación, montaje HTTP y denegaciones SQL. Resultado SQL confirmado en 49838529270: 65 aserciones.

### Integración simultánea del organizador (2026-12-16)

Se añade ejercicio con todas las opciones activas, máscaras `organizer_read_127` y `organizer_content_31`, RSVP y eventos independientes. Reutiliza el esquema Remember descartable con borradores 003 y 004 fijados por hash. Prueba alta, metas, consentimientos, fecha principal, reglas relativas a fecha y actividad, historial persistente, proyección HTTP, CAS y rechazo de permisos de cola e historial. No se activa cron ni SMTP; pendiente evidencia de CI de esta revisión.
