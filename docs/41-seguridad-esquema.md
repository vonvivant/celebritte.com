# 41 — Auditoría de seguridad del esquema y grants de login/logout

## 2026-12-16 — actualización de contrato

El borrador 029 incorpora cuatro roles de entrega de identidad: identity_mail_signup sin INSERT password_hash, identity_mail_request para elegibilidad/rotación/emisión, identity_mail_activate para consumo y vínculo con digest de email, identity_mail_worker para leases y terminales. El rol reset se conserva separado. No se permite wildcard, grants delegados ni acceso al sobre desde activación/reset. CI 49891101052 valida 378 aserciones sintéticas del auditor y 78 del flujo SQL. El unlink usa DELETE explícito sólo en identities, autorización de fila en aplicación. Ver [91](91-entrega-identidad.md).

## 2026-12-16 — desvinculación federada

CI 49872027133 de 4f785ec aprobó 125 PHP, 43 Studio, 43 QA, 9 laboratorios SQL, 68 aserciones de identidad restringida y 352 del auditor. Se añade desvinculación opcional de todas las identidades del issuer elegido, con contraseña local vigente, sesión reciente, CSRF específico, cuota y revocación de sesiones en transacción. Cuenta `oidc_unlink` separada, sin lectura de subject ni inserción de identidades. No habilita alta no autoritativa ni recuperación de cuentas sin contraseña. Pendiente CI de esta revisión; NO-GO.

## 2026-12-16 — login por columnas

`identity_login` limita lectura de usuario a id, email, hash y elegibilidad; sólo permite insertar los campos de sesión y modificar revoked_at. IdentityBootstrap::production audita el contrato exacto antes de montar el router. El ejercicio lifecycle usa cuatro cuentas separadas y comprueba login/reset/logout y denegaciones cruzadas. El contrato histórico por tabla se conserva sólo en el primer fixture. Pendiente CI de esta revisión, no habilitar producción.

## 2026-12-16 — contratos de montaje

Facturación usa lector, checkout, grant gratuito, despacho y persistencia de preferencias separados. Los montajes de múltiples servicios auditan sus cuentas y verifican mismo servidor/esquema con lock aleatorio, no de negocio. Los perfiles opcionales del organizador 127/31 fueron probados juntos. PublicationLabEntry::dispatchRestricted y BillingLabEntry::dispatchRestricted no admiten fábrica amplia; una capacidad ausente responde 503. La entrada previa se conserva para fixtures. Auditoría sintética: 346 PASS en 0caaafc. No equivale a RLS ni certifica hosting.


## 2026-12-16 — opciones restringidas de publicación

Opcionales: public_timing/guest_reader_timing leen las dos tablas de fecha sin escribir; owner_timing sólo cambia selección publicada. guest_mail_consent escribe elección del destinatario; invitation_consent_reader e invitation_suppression son lecturas separadas; owner_invitation_mail reserva y termina intentos sin canjear grants. Sin RLS ni permisos de tabla amplios.

## 2026-12-16 — separación del propietario

`owner_drafts`, `owner_publication`, `owner_guest_grants` separan escritura de revisión, puntero/política y emisión/revocación. El último inserta digest de invitación sin leerlo y no puede canjear sesiones. Retirada requiere DELETE explícito de event_publications; ninguna de las tres puede modificar derechos.

## 2026-12-16 — separación administrativa

Roles admin_elevation, admin_prices, admin_offers y admin_moderation. El último tiene DELETE explícito en event_publications para retirada; sin DELETE en auditoría, usuarios ni sesiones. El perfil OIDC federado usa defaults de password/state/opt-in y no concede inserción de esas columnas.

## 2026-12-16 — separación de OIDC

`oidc_attempts` puede leer, insertar y borrar intentos; sin UPDATE ni acceso a identidad. `oidc_accounts` puede persistir identidad, alta y sesiones sin leer hashes de contraseña; `oidc_link_proof` sólo lee columnas para prueba local, sin mutaciones. No RLS. El DELETE de intentos es una excepción exacta adicional a las tres tablas del editor.

## 2026-12-16 — separación del organizador

Organizador usa `organizer_read_<máscara>` y `organizer_content_<máscara>`, `organizer_rsvp` y `owner_events`. Bits de lector: 1 avisos, 2 metas, 4 fecha, 8 reglas, 16 consentimiento Remember, 32 historial, 64 supresión; bits de contenido 1–16 equivalentes. El auditor admite DELETE sin columnas exclusivamente en el perfil de contenido para invitaciones, cronograma y wishlist. No admite DELETE global, delegación, roles o permisos extras. Las demás cuentas del organizador no pueden borrar filas; otros perfiles tienen excepciones explícitas para intentos OIDC y retirada de publicaciones. Los contratos no limitan filas ni sustituyen autorización de aplicación.

## 2026-12-16 — permisos del materializador Remember

Los contratos Remember contienen dos variantes de materializador, cuatro de cola y un perfil de cursor. El materializador sólo agrega ocurrencias; la cola puede insertar y actualizar estado de entrega, nunca alterar reglas, ocurrencias, consentimiento o supresión; el cursor sólo escribe sus columnas de avance. Las variantes de enlaces agregan SELECT/INSERT de capacidades de baja, nunca consumo o purga. SELECT por columnas no restringe filas; no concede autorización por workspace.

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.29.0, 2026-12-08: contratos puros probados con fixtures; adaptador PDO pendiente de validación real en MariaDB. Entrada pública bloqueada. No desplegar.

## Inventario y controles de sesión

SchemaSecurity::objects exige cero triggers, rutinas (procedimientos y funciones), eventos y vistas visibles en el esquema 001. No se infiere visibilidad completa de un conteo cero. SchemaSecurity::session exige foreign_key_checks, check_constraint_checks y unique_checks iguales a 1 en la conexión observada. No cambia variables ni acredita aplicación efectiva de restricciones, ni su permanencia en otras conexiones.

## Contrato candidato de grants de login/logout

La cuenta dedicada a login/logout es distinta de migración, auditoría y futuros servicios de registro, verificación y recuperación. Se propone exclusivamente SELECT sobre users y SELECT, INSERT, UPDATE sobre sessions, en el esquema configurado. No es política de mínimos privilegios por columna ni contrato para toda identidad. No concede acceso a identity_tokens, perfiles, workspaces o eventos. Verificar suficiencia de estos grants para las consultas reales, en particular SELECT FOR UPDATE, sin ampliar permisos por inferencia.

SchemaSecurity::loginGrants exige cuenta local explícita user@localhost o user@127.0.0.1, nombres ASCII restringidos y CURRENT_ROLE() nulo. Interpreta un subconjunto deliberadamente estricto de SHOW GRANTS de MariaDB: un grant directo por tabla con el conjunto exacto de privilegios, principal entre acentos graves, y opcionalmente USAGE global sin opciones o con la forma IDENTIFIED BY PASSWORD y verificador nativo hexadecimal. El orden de filas y de privilegios no altera el resultado. No permite delegación, roles declarados, PROXY, grants globales distintos de USAGE, grants de esquema, otras tablas, privilegios por columna, duplicados o sintaxis desconocida. Las representaciones legítimas no contempladas (incluyendo otros plugins de autenticación y opciones de cuenta) se rechazan conservadoramente; no cambiar la autenticación para satisfacer el parser. Revisar con evidencia del motor real.

SHOW GRANTS puede contener un verificador de autenticación: jamás imprimir, registrar o conservar sus filas. Los errores públicos del CLI son genéricos. No se verifica expansión de roles, PUBLIC si existe, grants heredados, permisos efectivos de servidor, objetos en otros esquemas, ni visibilidad completa. No considerar este contrato una certificación de mínimo privilegio.

## Procedimiento CLI

PdoSchemaSecurity exige PDO mysql dedicado, no persistente, excepciones, prepared nativos, autocommit, sin transacción activa y checks de sesión habilitados. La conexión de auditoría consulta information_schema.TRIGGERS, ROUTINES, EVENTS y VIEWS; la cuenta debe tener visibilidad completa confirmada independientemente. La conexión de login consulta DATABASE(), CURRENT_USER(), CURRENT_ROLE() y SHOW GRANTS propios. El CLI exige dos configuraciones privadas distintas, con mismo host, puerto y base, y cuentas distintas según CURRENT_USER(). DatabaseConfig inicializa previamente la sesión según su contrato. No concede o revoca grants, no escribe datos ni ejecuta DDL. No hay snapshot atómico ni garantía frente a cambios concurrentes.

Sólo ejecutar en laboratorio autorizado y quiescente, con rutas verificadas:

```sh
php scripts/schema-security.php /ruta/privada/audit-db.json /ruta/privada/login-db.json /ruta/webroot
```

Rutas ilustrativas, no pasar contraseñas por argumentos. Exit 0 con SCHEMA_SECURITY_CONTRACT_OK significa coincidencia de observaciones cubiertas, no aprobación de producción; exit 1 fallo, exit 2 uso incorrecto. Ejecutar también schema-integrity.php con cuenta de auditoría autorizada; ambos auditores son complementarios, no se sustituyen. No ejecutar sobre producción sin autorización.

## Evidencia reproducible

PHP CLI 8.4.24 local: lint de los cuatro PHP nuevos, php tests/schema_security.php con 97 aserciones aprobadas (metadatos y grants sintéticos). Casos de inventario exacto, conteos no cero, variables de sesión no habilitadas, grants válidos y orden independiente, grants ausentes, extra, duplicados, globales, de esquema, de otras tablas, delegación, roles, proxy, principal incorrecto y formato inesperado. CLI sin argumentos exit 2. Cuatro archivos nuevos cotejados por hash Git. Total acumulado 6.310 aserciones PHP, 6.213 históricas no reejecutadas. No se ejecutaron consultas contra MariaDB ni se probó el adaptador PDO con el motor.

## Pendientes y gates

Validar formatos de metadatos y SHOW GRANTS en MariaDB real; comprobar visibilidad, permisos heredados/implícitos, suficiencia y restricciones de grants con pruebas positivas y negativas de SQL, integridad de filas, transacciones, enforcement FK/CHECK y aislamiento. Revisar privilegios mínimos por columna y contratos separados para registro, verificación, recuperación y demás servicios. DT-029 avanza y sigue abierta, junto con DT-023/027/028/030 y gates de infraestructura/identidad. Sin cambios al DDL 001, al front controller o al runtime público. No desplegar.

## Actualización 0.30.0
exercise integra auditor de objetos y grants, más dos pruebas negativas de privilegios de login y FK/CHECK sobre sessions. Sigue pendiente comprobar visibilidad, roles efectivos, códigos de error y suficiencia en MariaDB real. Ver 42.

## Actualización 0.32.0
Sin cambios a auditoría de privilegios y objetos; gates reales pendientes.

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

## Separación de lectura pública e identidad — 2026-12-15

SchemaSecurity::publicationReaderGrants exige los grants directos SELECT por columna exactos sobre diez tablas, USAGE y sin rol activo; rechaza globales/esquema, permisos de tabla completa, otros campos, escrituras, duplicados y delegación. PdoSchemaSecurity::publicationReader valida sesión/SHOW GRANTS propios sin exponer hashes. PublicationLabEntry admite factory pública separada, sin fallback a escritor si falla; assemblePublic usa conexión diferida tras validación y cuota. 49583844897: lector real 37 aserciones, 109 contrato sintético, 70 montaje. No autoriza lectura privada ni calendario principal con esta cuenta; no RLS.

4081b9a añade cuenta INSERT por columnas para registro (no SELECT, no email_verified_at/state/public_opt_in explícitos; 001 fija defaults), y cuenta SELECT/INSERT/UPDATE por columnas para verificación, sin acceso a password/email/sessions ni UPDATE de propósito. Son contratos candidatos probados mediante operaciones positivas y negativas en lab; CI 49584228054/152683655278: 29/29 aserciones en cuentas reales, sin permisos de escritura fuera de las columnas concedidas en el contrato. Los rechazos de INSERT...SELECT también pueden deberse al SELECT denegado; no prueban aislados el privilegio de INSERT. El acceso a purpose de identity_tokens para INSERT y lectura no constituye restricción por fila o por valor, por lo que la autorización de aplicación y separación de secretos siguen siendo necesarias.

## Contratos exactos por servicio — 2026-12-15

SchemaSecurity::columnGrants exige conjunto directo SELECT/INSERT/UPDATE por tabla/columna exacto, USAGE, principal local, rol activo nulo, representación reconocida. Perfiles public/signup/verify/reset/organizer_mail/organizer_mail_links/mp_webhook/mp_reconcile. PdoSchemaSecurity::columnRole audita sin exponer SHOW GRANTS. CI 49600333800: identidad 55, avisos 54, billing worker 56, lector 37 y 133 checks sintéticos. Reset cambia hash/revoca sesiones sin leer email o crear sesiones; webhook sin UPDATE; reconciliador sólo mutaciones de estado/derecho necesarias. No RLS ni restricción por propósito/merchant/entorno. CLI avisos/MP exige audit previo. No ejecutar grants de laboratorio contra hosting.

### Avance de seguridad — 2026-12-16

Se incorporan guest_session, guest_reader, guest_rsvp, guest_inbox y guest_details con contratos exactos. Solo sesión modifica el canje/revocación; RSVP modifica confirmaciones; buzón inserta mensajes y recibos. Los lectores no escriben. Ninguno accede a contraseñas ni sesiones de propietarios.

### Facturación: separación de capacidades de laboratorio (2026-12-16)

Cinco contratos de columnas independientes (`billing_owner_read`, `billing_checkout`, `billing_free_grant`, `billing_dispatch`, `billing_preference`) y fábrica de propietario auditada sin fallback cuando se suministra montaje separado. Checkout y concesión gratuita conservan sus propias transacciones y el selector de campaña comparte únicamente la conexión de su transacción. El laboratorio usa el switch 015 fijado por hash, transporte sintético y denegaciones SQL; no ejecuta operaciones reales del proveedor. Pendiente validar CI de esta revisión y configuración comercial, migración y hosting; sin aprobación de producción.

### Auditoría conjunta de conexiones (2026-12-16)

Los montajes restringidos de organizador, invitado, propietario, OIDC, administración y facturación comprueban grants exactos, principales distintos, esquema común y prueba de servidor MariaDB mediante lock aleatorio efímero visible desde todas las conexiones. Liberación confirmada incluso ante error; no es un lock de negocio ni RLS. No se devuelven nombres de cuentas ni de lock. Los montajes de laboratorio de publicación, OIDC, administración y billing exigen esquema descartable; organizador conserva el destino de configuración privada. Se amplían casos negativos del lab de facturación. Pendiente CI de esta revisión.
