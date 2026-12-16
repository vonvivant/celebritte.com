# 90 — Consentimiento positivo del destinatario de invitaciones

## 2026-12-16 — actualización de integración

La variante de consentimiento de destinatario fue ejercitada con cuentas separadas de escritura, lectura/supresión y reserva de correo; suite integrada 87 aserciones, 49869337341, transporte sintético. La aceptación SMTP real y el despliegue quedan pendientes.


Estado 2026-12-14, laboratorio v0.62.0, NO-GO. Complementa [88](88-entrega-invitaciones.md) y [85](85-correo-supresion-baja.md).

## Flujo y autorización

1. El anfitrión emite una concesión privada vigente y comparte el código por un canal manual. No hay correo de primer contacto automático.
2. El destinatario inicia sesión con cuenta activa y correo verificado, abre Preferencias de correo de invitación y confirma el alta para ese evento. El código debe seguir sin canjear y no revocado. El consentimiento no concede acceso al evento, no canjea el código y no envía correo.
3. El anfitrión solicita envío individual y declara autorización. El servicio reserva 026, reautoriza evento, propietario y concesión; consulta consentimiento positivo 028 y supresión 024 en lecturas independientes dentro del presupuesto conjunto de 4 s. Sólo entonces puede invocar SMTP. Denegación => SUPPRESSED, error o agotamiento => TRANSIENT_FAILURE. No hay reintento automático.
4. El destinatario puede retirar su elección sin código ni derecho de publicación activo, con sesión vigente y CAS. No se revoca un correo ya entregado ni se promete cancelar SMTP después del último check.

## Contrato

GET /guest-event-lab/{workspace32}/{event32}/mail-consent: JSON version (decimal string), enabled (bool), expiresAt (epoch o null), csrf. Exclusivamente cookie de sesión de cuenta; la sesión de invitado no sirve. POST mismo recurso, JSON canónico exacto: version, enabled, token (64 hex para alta; null para retirada). Origen HTTPS exacto, mismo origen, límite 256 bytes y cuota; CSRF guest_invitation_consent. 404 deshabilitado/denegado, 409 CAS/límite, 503 fallo. La UI pide confirmación humana; no guarda secretos localmente. El propietario no recibe un listado de destinatarios con consentimiento.

028 PK workspace/event/recipient, límite 5000 filas por evento, CAS máximo 2147483647 reservando el último valor para retirada. Alta ligada al digest del correo normalizado y verificado_at actual, policy_version de la concesión y caducidad mínima entre concesión, derecho de publicación y 30 días. La elección es por evento/política, no por dirección arbitraria ni autorización de envío global. Un cambio de identidad verificada o política, retirada, vencimiento o supresión invalida el gate. La interfaz muestra la preferencia registrada, sujeta a vigencia de publicación. No se persiste bearer. La retirada conserva tombstone y borra binding de correo, verificación, política y expiración.

PublicationLabBootstrap recibe recipientConsent=false por defecto. Entregar invitationMail sin habilitar consentimiento provoca InvalidArgumentException. El registro positivo no sustituye 024 ni 026. El índice público permanece sin montaje y 028 no forma parte del conjunto de migraciones activas.

## Integración CSRF y QA

Reparados owner_invitation_delivery, owner_invitation_recovery, owner_published_timing; guest_invitation_consent nuevo. Todos exclusivos de sesión de cuenta, con propósito separado y TTL del transporte. No se abre un comodín para acciones desconocidas.

Evidencia focalizada: 949 comprobaciones de transporte CSRF PHP 8.4.24, 34 de envío con dobles, 21 de persistencia con PDO simulado y validadores auxiliares reducidos; 2091 comprobaciones V8 con dobles DOM/API (1072 invitado, 945 arte, 27 enlace privado, 23 fecha principal, 10 consentimiento y 14 correo). Total 3095, incluye regresiones; suites PHP focalizadas cotejadas con blobs Git. HTML invitado regenerado, HTML artístico idéntico. Nuevas pruebas de ruta y montaje versionadas; ejecución integral PHP 8.5/MariaDB/SMTP pendiente.

## Gates

Pendiente ejecución SQL real (FK/CHECK/rollback, concurrencia, cambio de política/verificación), montaje y navegador con cuenta real de prueba, proveedor SMTP, abuso distribuido, retención y borrado, aceptación de privacidad y traducción ES/EN/PT. El diseño requiere cuenta verificada y entrega manual previa del código; no resuelve invitaciones a personas sin cuenta. No se certifica producción, no se cierran DT.

## Evidencia y corrección — 2026-12-15

SQL real 49547890769: guest-db-lab 158 aserciones totales, incluye consentimiento explícito de cuenta verificada y código sin canjear, retirada CAS, cambio de versión de política y rechazo cruzado. No envía correo ni prueba entrega real. Los borradores sólo se aplicaron en esquemas desechables.
