# 83 — Fecha principal y planificación persistente Remember

## 2026-12-16 — permisos del materializador Remember

Materialización Remember: se añaden los contratos exactos `remember_materialize` (actividades) y `remember_materialize_timing` (incluye lectura de fecha principal). El CLI de un evento audita conexión y permisos antes de materializar; sólo permite insertar ocurrencias, sin UPDATE/DELETE, acceso a sesiones ni cola de entrega. Se añade laboratorio CI desechable con dos cuentas, rechazo cruzado, consentimiento, inserción/replay y denegaciones. Evidencia de ejecución de esta revisión pendiente; no se modifica DDL, no se ejecuta SMTP y no se implementa RLS. Los CLI de entrega y barrido aún necesitan su separación y aceptación. DT-011 y demás bloqueantes siguen abiertos; producción NO-GO.

Estado: laboratorio, producción NO-GO. SQL 018–021 son borradores sin aplicar. El contrato de planificación se conserva; entrega y barrido de laboratorio se documentan en [84](84-remember-entrega.md), sin activación real. La previsualización de [82](82-remember-preview.md) no muta estado.

## Fecha principal

GET dashboard incluye eventTiming (version decimal string y fields null o start/end/zone) y eventTitle autorizado cuando se habilita eventTiming. POST /organizer/{workspace}/{event}/event-timing/{event}, formulario application/x-www-form-urlencoded con csrf de contenido, op=create/update, version y start/end/zone. Instantes UTC exactos AAAA-MM-DDTHH:MM:SSZ; inicio anterior al fin, IANA explícita, año local y UTC 2000–2100. Tres campos vacíos crean revisión de limpieza. Version 0 sólo para crear; CAS para actualizar. Límite 10000, última reservada a limpieza. No modifica la fecha decorativa ni una revisión publicada.

GET /organizer/{workspace}/{event}/event-calendar.ics descarga copia privada de un evento, no de actividades. Título de snapshot autorizado, UID SHA-256 separado por dominio y scope, SEQUENCE de fecha, escape y folding RFC, sin dirección, invitados, enlaces o credenciales. CLASS:PRIVATE no es ACL. No hay sincronización, invitación iTIP ni revocación de copias importadas.

## Reglas

POST /organizer/{workspace}/{event}/remember-rule/{rule}, csrf de contenido, op=create/update/delete y version. ID hexadecimal de 32 caracteres. En create/update, campos exactos string: label, mode, zone, fold, quietStart, quietEnd, local, frequency, interval, count, anchorId, offset, unit. Los campos del modo inactivo deben ser vacíos. JSON canónico máximo 2048 bytes; label máximo 160 bytes y sin controles. En delete no se admiten campos de regla. 100 IDs totales por evento, incluyendo tombstones; hasta 999 revisiones activas, 1000 reservada para eliminación definitiva de ese ID. Crear otro ID no revive el anterior. Relative requiere ancla existente autorizada y, para event, zona igual a la principal actual. Ancla eliminada o zona cambiada bloquea materialización hasta corregir la regla. La edición recalcula previsualización; no rematerializa un ordinal ya registrado. Sin contenido de correo ni destinatarios en regla.

## Consentimiento

POST /organizer/{workspace}/{event}/remember-email/{event}, csrf de contenido, op=create/update, version, enabled=0/1. Estado inicial desactivado. El servidor determina el propietario activo, membresía OWNER, email verificado, hash de dirección y generación de verificación; no acepta dirección del cliente. Opt-in abre ventana nueva con UTC de DB. Opt-out cierra ventana. Independiente de avisos generales; el dashboard no revela la dirección. La última versión queda reservada a desactivar. No otorga permiso de envío de invitados.

## Materialización

PdoRememberMaterializer trabaja sobre un evento bajo transacción y bloqueo, revalida consentimiento y estado, toma reloj UTC microsegundos de DB, consulta reglas vigentes y anclas actuales. Considera sólo ocurrencias planned con now-900s < planned <= now, planned >= creación de revisión de regla y planned > enabled_at. Sin backfill fuera de ventana. Ledger 021 guarda identidad estable por workspace/evento/regla/ordinal, versión de regla, destinatario propietario, versión de consentimiento, instante de ancla si corresponde y tiempos. Un ordinal registrado no se materializa de nuevo incluso con cambios de versión o destinatario. La operación devuelve authorized, rules, blocked, due, created, existing. Cualquier commit no confirmado exige inspección antes de reintentar. La fila no significa queued/sent/delivered, ni autoriza SMTP. Cambios de ancla próximos al vencimiento se recalculan; no existe historial temporal de cada modificación de actividad para certificar que la ocurrencia era debida antes del cambio. Resolver esa semántica y revalidar antes de cualquier entrega.

## CLI y habilitación

OrganizerBootstrap::assemble acepta flags independientes rememberPreview, eventTiming, rememberRules, rememberConsent (todos false por defecto; production conserva defaults). No habilitar antes de preparar los borradores en DB aislada y verificar permisos. CLI explícita de un evento, jamás en webroot:

~~~text
php scripts/remember-materialize-lab.php --check-config DB_CONFIG WEB_ROOT WORKSPACE_ID EVENT_ID --with-main-date
php scripts/remember-materialize-lab.php --materialize-lab DB_CONFIG WEB_ROOT WORKSPACE_ID EVENT_ID --with-main-date
~~~

Alternativa --activities-only. Configuración privada y PHP 8.5 exigidos; sólo nombres celebritte_lab_* y MariaDB. Check-config no conecta ni materializa. Materialize valida schema mínimo y ejecuta una transacción; no aplica migraciones, no programa cron ni envía. No se ejecutó con DB real en esta intervención.

## Evidencia y gates

PHP CLI 8.4.24 E_ALL: 63 fecha principal/almacén, 58 reglas/almacén, 31 ICS principal, 31 preview HTTP, 47 mutaciones HTTP y consentimiento, 76 planificador, 35 materialización, 27 consentimiento/almacén (368 comprobaciones). Python/servidor PHP loopback: 65 checks de emisión de adjuntos sintéticos; total 433, incluidas regresiones. Fuentes de dominio, stores y suites cotejadas por SHA de blob; harness HTTP reducido con interfaces y dobles PDO/backend/cuota, secciones de route/preview, parsers y values cotejadas por longitud/FNV sin comentarios y whitespace; descriptor y emisor cotejados exactos. JavaScript completo de organizer.html compilado en V8, sin prueba de navegador integral. No se ejecuta runner completo ni SQL real, PHP 8.5, proveedores, cron, SMTP, clientes de calendario o hosting.

Pendientes: migraciones reales y carreras, autorización final de entrega y cancelación de ocurrencias obsoletas, supresión/baja, retención, destinatarios invitados, outbox/lease/retry y SMTP, cron y métricas, aceptación integral. Los 61 DT permanecen abiertos. [Estado vigente](70-estado-vigente.md).

## Evolución del contrato de entrega

El ledger 021 sigue sin autorizar SMTP por sí mismo. Se incorpora 022 con cola separada y verificación temporal de ancla; 023 cursor durable de barrido. La planificación puede registrar ocurrencias que posteriormente se suprimen por regla, consentimiento, publicación, derecho o ancla obsoletos. No se habilita correo real ni cron. Ver [84](84-remember-entrega.md).

## Separación de la fecha compartida

018 conserva la fecha privada de planificación. 027 selecciona explícitamente una revisión inmutable para invitados; no cambia anclas Remember ni la fecha decorativa. Editar o limpiar 018 no sustituye ni retira una selección previa: el propietario debe hacerlo explícitamente en el panel de publicación. [89](89-calendario-publicado.md).

## Compatibilidad de límites temporales

El planificador valida tanto el año civil como el año UTC resuelto (2000–2100, inclusive), antes de aplicar horas silenciosas. Un cruce fuera del rango se rechaza; no se desplaza ni se materializa. Las reglas absolutas antiguas fuera del rango deben corregirse o archivarse antes del barrido; las relativas con ancla fuera de rango se bloquean según el contrato del materializador.
No cambia el esquema ni la identidad de ocurrencia; no se aplicaron los borradores SQL.

## UI de fecha principal

Cargar fecha UTC recupera valores civiles y fold de cada extremo; conversión permite elecciones independientes, comprueba año UTC y orden real antes de cambiar campos. No modifica persistencia, revisión ni ancla hasta Guardar; limpiar requiere confirmación y CAS. Ver [81](81-horario-local-cronograma.md). 38 comprobaciones de conversor en V8 aprobadas, prueba DOM y SQL pendientes.

## Recuperación de reglas absolutas anteriores al límite UTC

Una regla absoluta canónica anterior a la validación UTC puede permanecer editable/archivable aunque su recurrencia resuelva fuera de 2000–2100. RememberRule::decodeForRepair valida campos, bytes, canonicalización y toda la recurrencia civil; no devuelve instantes ni autoriza entrega. Alta, actualización y planificación usan validación estricta; la excepción tipada RememberUtcRangeException separa ese caso del almacenamiento corrupto. Materialización cuenta la regla como bloqueada y continúa con las demás; resolución de entrega devuelve null sólo si se confirma el payload canónico recuperable. Otros errores conservan rechazo cerrado. CAS, límites, consentimiento y autorización no se relajan. 17 checks del planificador y 10 checks focalizados de regla aprobados en PHP 8.4.24, fuente exacta cotejada; 139 aserciones del lab SQL 49462508319 incluyen recuperación y supresión.

El propietario puede editar con una regla válida o eliminar mediante tombstone y CAS. No se modifica una revisión anterior, no se reusa ordinal, no hay DDL nueva. La proyección sólo incluye campos privados ya autorizados. El lab verifica que una regla anterior bloqueada no impida materializar tres reglas vigentes ni recorrer el evento. No habilitar envío.
