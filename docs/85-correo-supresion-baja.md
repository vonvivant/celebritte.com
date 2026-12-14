# 85 — Supresión y baja de correo opcional

Estado: laboratorio NO-GO. 024–025 son borradores no aplicados; no se habilita HTTP público, cron ni SMTP real. Complementa 003/020 (consentimientos) y 022 (cola Remember).

## Supresión global

PdoOrganizerMailSuppression normaliza email ASCII en minúsculas como identidad, sin quitar alias + ni puntos; SHA-256 hexadecimal externo y binario en DB. Hash es pseudónimo sensible, no anonimización. 024 no almacena email en claro. Clave global por DB de despliegue, aislar sandbox/producción. Ausencia significa sin bloqueo registrado, no permiso de entrega. Prioridad operador, unsubscribe, hard_bounce, complaint de menor a mayor; un motivo menor no debilita bloqueo. Bloquear es idempotente, elevar motivo incrementa versión. Release sólo permite bloqueo operator, versión exacta, conserva fila y changed_at, reserva versión futura para bloquear. Baja/rebote/queja no se liberan con esta herramienta; futuro flujo de nueva autorización y revisión de proveedor/legal aún pendiente.

Los tres CLI de entrega exigen columnas 024 antes de reclamar. Activan filtro de resolver: NOT EXISTS bloqueo activo o changed_at >= created_at de aviso ordinario / planned_at de Remember; enqueue Remember también filtra. SuppressedOrganizerRecipient reconsulta bloqueo en autocommit después de resolver y limita resolución total a <4 s. No reemplaza consentimiento, sesión, dueño, derecho de publicación ni fence. No se garantiza exclusión de una revocación concurrente posterior a la última consulta ni de una liberación concurrente durante la autorización. No se modifica un envío ya iniciado. Una ausencia de tabla/consulta fallida impide iniciar transporte.

## Baja externa

PdoOrganizerUnsubscribe::issue sólo para emisor confiable; genera 256 bits aleatorios, guarda digest de token y digest email, UTC DB y vencimiento a 90 días. 025 indexa expiración; purgeExpired borra máximo 500 por defecto, 1000 límite, no elimina bloqueos. Capacidad sólo permite bloquear avisos opcionales de ambos workers, no leer cuenta/eventos ni cancelar avisos esenciales de identidad. Reutilizable hasta vencimiento; replay no debilita motivo y no revela resultado de cuenta. Lookup autorizado puede terminar de bloquear al vencer, sin otorgar acceso.

Ruta exacta /mail-preferences-lab. Link HTTPS con capacidad en fragmento (no query). GET página ES/EN/PT sin DB ni efecto, borra fragmento del historial mediante replaceState, no realiza fetch hasta click. No usa cookies, analytics, storage ni recursos remotos. POST form-urlencoded exacto token=64hex (70 bytes), origen canónico directo y same-origin si header presente; cuota 120/min global y 12/min por IP o IPv6 /64, sin claves de cuota derivadas del token. 200 {"processed":true} tanto para válido como expirado/desconocido. No confirma pertenencia ni baja para capacidad inválida. 400/403/404/405/411/413/415/429/503 según contrato, sin echo de token. No-store/noindex/no-referrer. No loguear request body, bearer, links, direcciones ni parámetros SQL. Fragmento no protege contra quien tenga acceso al email, link reescrito o navegador comprometido.

PublicationLabEntry::dispatch exige habilitación y dos dependencias explícitas unsubscribeQuota y unsubscribeFactory; ausentes => 404. Cargar organizer-runtime y publication-runtime, factory request-local con PDO dedicado y configuración privada. No se monta en public/index.php. Este flujo web confirmado por click no implementa RFC 8058 List-Unsubscribe-Post.

## CLI y transporte

024 obligatorio para organizer-worker, remember-delivery-lab y remember-tick-lab. Sólo --send-authorized-with-unsubscribe-lab añade enlace mediante UnsubscribeLinkMailTransport (requiere 025 y DB celebritte_lab_*). Operador debe comprobar montaje y conectividad de ruta antes de usarlo; no es una prueba automática de disponibilidad. El modo normal de laboratorio se conserva sin enlace; no aprobado comercialmente. Decorador emite capacidad tras resolver destinatario, reconsulta supresión, limita preparación <1 s y no invoca SMTP si falla. Resultado suppressed sólo antes de transporte SMTP; errores conocidos pueden reintentar; incertidumbre del transporte real nunca se reenvía ciegamente. Token emitido sin entrega queda hasta purga. Los presupuestos 4s+1s y SMTP hasta 45s se apoyan en margen 50s, no certifican pausas del OS ni red.

CLI operador sólo DB de laboratorio, mailbox sintético por stdin, no argumentos:
~~~text
php scripts/organizer-mail-suppression-lab.php --status DB_CONFIG WEB_ROOT < MAILBOX_FILE
php scripts/organizer-mail-suppression-lab.php --block DB_CONFIG WEB_ROOT complaint < MAILBOX_FILE
php scripts/organizer-mail-suppression-lab.php --release DB_CONFIG WEB_ROOT EXPECTED_VERSION < MAILBOX_FILE
php scripts/organizer-unsubscribe-lab.php --issue DB_CONFIG WEB_ROOT < MAILBOX_FILE > PRIVATE_LINK_FILE
php scripts/organizer-unsubscribe-lab.php --purge DB_CONFIG WEB_ROOT
~~~
Crear MAILBOX_FILE y PRIVATE_LINK_FILE fuera de webroot/app con permisos 0600, ancestros privados, umask 077; salida de --issue exige archivo regular vacío 0600 de un enlace. No reutilizar archivo ni compartir la capacidad. --release sólo para operator. No usar con datos reales. No se instala cron ni se envían correos por estas dos herramientas.

## Panel y QA

mailSuppression flag false por defecto, dashboard mailSuppressed booleano, no dirección/motivo/digest. Preferencias de evento no levantan bloqueo. Ejercicio MariaDB desechable amplía 002/003/004 con 024/025 fijados por hash; dos conexiones y pruebas de bloqueo, cutoff de backlog, baja replay, expiración/purga e aislamiento. No se ejecutó contra motor.

75 comprobaciones PHP 8.4.24 E_ALL (32 supresión y 43 baja/retención/transporte/mount); 14 UI V8 con fuentes remotas y dobles de DOM/FS, JavaScript completo del panel compilado. Total 89 comprobaciones focalizadas. Stores, decoradores, router, entrada de laboratorio y suites PHP nuevos cotejados por SHA de blob; harness local con métodos Credentials/OwnerEvents e interfaces extraídos y GuestEventResponse parcial exacto en los métodos ejercitados. PDO y transporte simulados. Ampliadas suites de consentimiento ordinario, cola Remember, worker, dashboard y read store, aún no ejecutadas íntegramente. Ejercicio MariaDB de dos conexiones ampliado, no ejecutado. No hay PHP 8.5, PDO MySQL, MariaDB, checkout directo, CI, navegador integral ni SMTP real.

Pendientes: aceptación MariaDB/índices/grants/concurrencia, montaje TLS y navegador real, SMTP y entregabilidad, automatización autenticada del proveedor de bounce/complaint, política de re-suscripción, retención legal de supresiones, requisitos comerciales de baja, invitados y segmentos, carga/cron/alertas. Ninguna aprobación de producción.

## Distinción de correo de invitación

El envío único de invitación de [88](88-entrega-invitaciones.md) es una acción explícita de propietario para destinatario declarado, no recordatorio ni aviso opcional. No reutilizar el resolver o decorador de baja de organizador. El servicio individual exige ahora 024 a través de InvitationRecipientPolicy: respeta todos los motivos activos, incluida la baja de avisos opcionales por criterio conservador. No usa el resolver de avisos. Error de consulta bloquea SMTP; no expone motivo ni dirección en el resultado. Sigue pendiente consentimiento verificable, política comercial específica, retención, abuso y proveedor; 024–026 no aplicados. [89](89-calendario-publicado.md).

## Invitación individual: doble gate

Consentimiento individual positivo en laboratorio: cuenta activa con correo verificado, código de invitación vigente sin canjear, selección explícita por evento, política, expiración y CAS; retirada sin código. 028 es un borrador no aplicado. SMTP de invitación exige este control y la supresión global 024 después de la reserva 026. Sin autoenvío ni consentimiento inferido; ver [90](90-consentimiento-destinatario.md). La retirada por evento no levanta bloqueos globales, ni un registro global permitido crea opt-in. El dueño no puede consultar el correo o estado de consentimiento del destinatario a través de una lista; sólo recibe estado genérico de entrega. No se aplica el nuevo registro al correo Remember del organizador.
