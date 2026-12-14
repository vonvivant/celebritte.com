# 79 — Exportación privada de cronograma ICS

Estado: laboratorio; producción NO-GO. 51 comprobaciones PHP 8.4.24 E_ALL del generador privado, lint y blobs cotejados (incluida dependencia EventSchedule); JS del panel compilado. Regresión de router ampliada, no ejecutada. Sin aceptación de runtime 8.5, MariaDB, SAPI ni clientes de calendario reales.

## Contrato

Exportación puntual del cronograma privado del organizador: GET /organizer/{workspace}/{event}/calendar.ics sobre snapshot propietario autorizado, cuota GET y controles de sesión/origen existentes. ICS UTC, UID determinista por ámbito/actividad, CLASS:PRIVATE, escape y folding UTF-8, 500 actividades y 512 KiB máximo, descarga attachment/no-store. Incluye sólo títulos e intervalos de las actividades autorizadas; no enlace público, token, invitado, mensaje ni metadatos de cobro. No sincronización, iTIP, SEQUENCE/cancelaciones ni borrado de copias importadas.

GET exacto, sin query ni body, bajo HTTPS y host canónico. Usa el mismo límite y validación de sesión/origen que el dashboard; obtiene el snapshot vigente y autoriza nuevamente cada descarga. 404 si no hay acceso o actividades, 405 método distinto de GET, 429 cuota, 503 fallo de proyección/servicio. Errores sin cuerpo privado ni cabecera attachment. No se monta en public/index.php.

El panel muestra enlace sólo cuando existen actividades. Incluye todas las actividades del propietario, incluso las privadas; no usar como invitación ni entregar a terceros. El cliente puede ignorar CLASS:PRIVATE. No contiene descripción, asistentes, dirección, token, URL ni IDs crudos. UID SHA-256 estable por ámbito/actividad, no es credencial ni anonimización. DTSTAMP indica el momento de generación, sin SEQUENCE ni semántica de actualización/cancelación; clientes pueden duplicar eventos si se reimporta. No hay suscripción ni sincronización. No se emiten llamadas a Google, Outlook o Apple.

## QA

`php tests/organizer_calendar.php` valida el formato, scope, fechas, escape, 75 octetos, límite y exclusión de datos no proyectados. `tests/organizer_router.php` incorpora ruta/headers y errores. Pendientes ejecución del router completo en runtime objetivo, prueba de emisión real, autorización SQL, importación en calendarios de proveedores y entrega privada de invitados. Ver [23](23-tarjetas-compartir-calendario.md) y [70](70-estado-vigente.md).

El cronograma de propietario incorpora conversor local explícito: zona IANA, fecha 2000–2100, segundos, selección primera/última ocurrencia ante hora repetida y rechazo de horas inexistentes. Enumeración de offsets de minuto en ±14h y verificación de campos mediante Intl/ICU, sin usar la zona implícita del servidor. Carga UTC existente con roundtrip, aplica ambos campos sólo si el intervalo es válido; no guarda hasta pulsar Guardar/Crear. Persiste UTC como antes: la zona elegida no queda guardada ni se reinterpreta automáticamente. No cambia esquema, router, autorización, ni el ICS. Depende de datos IANA del navegador; no certifica reglas futuras ni offsets históricos subminuto. Ver [81](81-horario-local-cronograma.md).

## Exportación puntual de invitados (contrato separado)

GuestAgendaCalendar emite sólo actividades guests a partir de PdoGuestDetails::calendar, dentro del mismo límite de autorización/snapshot que details; máximo 500 filas y 512 KiB, null si no hay actividades. UID SHA-256 separado del dominio de OrganizerCalendar, DTSTART/DTEND UTC, DTSTAMP del snapshot, SUMMARY escapado y folding UTF-8 a 75 octetos. No incluye wishlist, IDs internos en claro, URLs ni destinatarios. GET /guest-event-lab/{workspace}/{event}/agenda.ics devuelve attachment celebritte-agenda.ics, no-store/noindex; no se admite token por query. La UI ofrece enlace sólo para agenda no vacía y aclara que no es suscripción. CLASS:PRIVATE no impide compartir un archivo; no hay recuperación de copias ya descargadas. 75 checks calendario/router, 9 store focalizados con PDO doble y 25 UI Node (dobles), sin aceptación de clientes reales, SQL, runtime 8.5 ni montaje. La fecha principal del evento y la zona persistente siguen pendientes; no se interpreta la fecha decorativa.

## Fecha principal privada (ruta distinta)

GET /organizer/{workspace}/{event}/event-calendar.ics: sólo con snapshot del propietario y fecha vigente, título autorizado, UTC DTSTART/DTEND, UID estable de dominio independiente, SEQUENCE igual a la revisión de fecha (no versión de título), DTSTAMP de generación, CLASS:PRIVATE, escape/folding y attachment celebritte-evento.ics. 404 sin fecha o acceso, no-store/noindex, no sincronización ni cancelación. No cambia ICS de actividades ni invitaciones. 31 checks de generador y cobertura de ruta y SAPI en [10](10-qa-operaciones.md).
