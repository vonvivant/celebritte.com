# 89 — Fecha principal publicada y supresión de invitaciones

## 2026-12-16 — opciones restringidas de publicación

`assemblePublic` y `assembleGuestRestricted` admiten flag publishedTiming con perfiles exactos _timing; `assembleOwnerRestricted` acepta PDO owner_timing. Selección y lectura preservan coherencia de snapshot, sin permisos para modificar fecha privada. Laboratorio integrado pendiente.

Estado 2026-12-14, v0.62.0, laboratorio NO-GO. Complementa [83](83-remember-persistencia.md), [85](85-correo-supresion-baja.md) y [88](88-entrega-invitaciones.md).

## Contrato de datos y propietario

018 conserva las revisiones horarias privadas con fecha UTC exacta, fin posterior e IANA válida. 027 añade selección por workspace/evento, referencias a revisión publicada y revisión horaria, policy_version, contador version y changed_at. No se publica por inferencia de la fecha decorativa. La selección exige la revisión privada actual; una edición posterior no cambia la fecha compartida. Un cambio de revisión o política publicada vuelve obsoleta la selección previa. Retirada explícita conserva tombstone y secuencia; no exige derecho activo, sí sesión propietaria vigente y CAS. El último valor del contador queda reservado a retirada.

GET /owner-publication-lab/{workspace32}/{event32}/timing devuelve estado, fecha privada actual, compartida, revisiones/versiones y canShare. POST de la misma ruta requiere cookie, origen HTTPS, cuota y CSRF específico, JSON canónico con policyVersion, revisionId, shareVersion y timingVersion (null para retirar). La UI compara política/revisión de lectura y exige confirmación. No hidratar snapshots desde parámetros HTTP. PdoPublishedTiming usa transacción independiente, lock de propietario/evento y reloj final. No promete impedir revocación posterior al último check.

## Invitado y calendario

GET /guest-event-lab/{workspace32}/{event32}/calendar.ics conserva autorización de lectura de evento y grant. GET /public-event-lab/{profile}/{event}/calendar.ics requiere snapshot público válido por slug. Sin selección aplicable: no se ofrece calendario y la ruta no entrega archivo. Lectura de invitado incluye mainTiming sólo si compartido: título, inicio, fin y zona; sin IDs internos de selección. El ICS usa UID estable por hash separado de ámbito, SEQUENCE monotónico, UTC y DTSTAMP, escape y folding, CLASS según visibilidad; sin dirección, notas, URL privada o bearer. CLASS no es ACL. Enlaces Google/Outlook/Microsoft abren tras confirmación, sólo título y horario. Apple Calendar mediante ICS. Sin sync, iTIP, cancelación remota ni revocación de copias.

Bootstrap publishedTiming desactivado por defecto. 027 no aplicado ni agregado al inventario activo. No se monta public/index.php.

## Correo de invitación

InvitationRecipientPolicy es obligatorio en GuestInvitationDelivery; PdoInvitationRecipientPolicy consulta 024 en autocommit independiente después de reserva y reautorización. Honra operador, baja, rebote duro y queja, por criterio conservador. Sin motivo expuesto. Supresión, error o exceso de presupuesto conjunto de 4 s impiden handoff SMTP; una reserva consumida no se reintenta. El transporte no se inicia al consultar el registro ni por abrir enlace. Ausencia de bloqueo no es consentimiento. Mantener política de retención y proveedor pendientes.

## QA y pendientes

- Supresión global 024 obligatoria también para correo individual de invitación: última lectura independiente tras reserva y reautorización, sin motivo expuesto, sin handoff ante bloqueo/error o presupuesto agotado. No equivale a consentimiento verificable.
- Fecha principal compartible explícitamente por propietario mediante selección CAS de revisión horaria inmutable, revisión publicada y versión de política. Lectura pública/privada autorizada, ICS con UID estable/SEQUENCE y acciones Google/Outlook/Microsoft con confirmación. Cambios privados no se publican automáticamente; retirada conserva secuencia. 027 borrador, feature flag desactivado por defecto.
- Evidencia focalizada: 2104 checks V8 con DOM/API/URL/base64 simulados (1072 invitado, 945 arte, 27 enlace privado, 10 correo, 30 detalles, 20 nuevo UI); 29 PHP de envío con store/transporte/política dobles y puerto reducido, 32 ICS con dependencias reales, 17 persistencia con PDO simulado y dos validadores de billing reducidos. Fuentes/suites PHP seleccionadas cotejadas por SHA. Total 2182 checks de esta intervención, incluye regresiones; no SQL, SMTP, proveedores, recorrido HTTP completo ni PHP 8.5. Rutas y casos de integración versionados pero no ejecutados integralmente.
- 61 DT abiertas, 50 bases/150 variantes/0 aprobación comercial; índice público y migraciones activas intactos. NO-GO. Pendientes ejecutables y auditoría exhaustiva no agotados.

Casos versionados en tests/published_event_timing.php, tests/published_event_calendar.php, tests/published_timing_ui.js y suites de rutas/entrada. Validar 027 sobre 018 y publicación/billing reales: FK, CHECK, CAS con dos conexiones, rollback, compromiso ambiguo y retirada tras expiración; verificar supresión concurrente 024/026 y ausencia de SMTP ante bloqueo. Los clientes de calendario, browser/FPM/hosting, correo dedicado y aceptación comercial permanecen pendientes. No se cierra DT ni se certifica producción.

## Ejercicio de aceptación MariaDB

`scripts/published-timing-db-lab.php --disposable DB_CONFIG WEB_ROOT` requiere un esquema nuevo desechable `celebritte_lab_*` con 001 validada y sin filas de aplicación. Audita base/ledger, obtiene lock cooperativo, comprueba todos los blobs y orden de tablas de 005–008/018/027 antes de DDL. Dos conexiones, cuentas sintéticas A/B y fixture de derecho (sin proveedor ni validación Studio); prueba selección, CAS, aislamiento, edición privada, snapshot/ICS, contención con timeout, cambio de política, FKs/CHECK y retirada tras revocación. No borra ni reintenta DDL parcial. Evidencia actual: seis blobs/orden de tablas verificados, lint PHP 8.4.24 y dos invocaciones inválidas con salida 2; SHA del script cotejado. Sin ejecución SQL real. No ejecutar en producción.

## Corrección de integración

SessionTransport admite ahora owner_published_timing como ámbito de cuenta independiente, sin aceptar tokens de envío ni de recuperación. El envío individual añade consentimiento positivo 028 antes de supresión; [90](90-consentimiento-destinatario.md) sustituye el estado histórico de consentimiento pendiente de implementar, no los gates de aceptación real.
