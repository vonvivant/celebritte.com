# 79 — Exportación privada de cronograma ICS

Estado: laboratorio; producción NO-GO. 51 comprobaciones PHP 8.4.24 E_ALL del generador privado, lint y blobs cotejados (incluida dependencia EventSchedule); JS del panel compilado. Regresión de router ampliada, no ejecutada. Sin aceptación de runtime 8.5, MariaDB, SAPI ni clientes de calendario reales.

## Contrato

Exportación puntual del cronograma privado del organizador: GET /organizer/{workspace}/{event}/calendar.ics sobre snapshot propietario autorizado, cuota GET y controles de sesión/origen existentes. ICS UTC, UID determinista por ámbito/actividad, CLASS:PRIVATE, escape y folding UTF-8, 500 actividades y 512 KiB máximo, descarga attachment/no-store. Incluye sólo títulos e intervalos de las actividades autorizadas; no enlace público, token, invitado, mensaje ni metadatos de cobro. No sincronización, iTIP, SEQUENCE/cancelaciones ni borrado de copias importadas.

GET exacto, sin query ni body, bajo HTTPS y host canónico. Usa el mismo límite y validación de sesión/origen que el dashboard; obtiene el snapshot vigente y autoriza nuevamente cada descarga. 404 si no hay acceso o actividades, 405 método distinto de GET, 429 cuota, 503 fallo de proyección/servicio. Errores sin cuerpo privado ni cabecera attachment. No se monta en public/index.php.

El panel muestra enlace sólo cuando existen actividades. Incluye todas las actividades del propietario, incluso las privadas; no usar como invitación ni entregar a terceros. El cliente puede ignorar CLASS:PRIVATE. No contiene descripción, asistentes, dirección, token, URL ni IDs crudos. UID SHA-256 estable por ámbito/actividad, no es credencial ni anonimización. DTSTAMP indica el momento de generación, sin SEQUENCE ni semántica de actualización/cancelación; clientes pueden duplicar eventos si se reimporta. No hay suscripción ni sincronización. No se emiten llamadas a Google, Outlook o Apple.

## QA

`php tests/organizer_calendar.php` valida el formato, scope, fechas, escape, 75 octetos, límite y exclusión de datos no proyectados. `tests/organizer_router.php` incorpora ruta/headers y errores. Pendientes ejecución del router completo en runtime objetivo, prueba de emisión real, autorización SQL, importación en calendarios de proveedores y entrega privada de invitados. Ver [23](23-tarjetas-compartir-calendario.md) y [70](70-estado-vigente.md).
