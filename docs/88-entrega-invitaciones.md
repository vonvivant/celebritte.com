# 88 — Entrega de invitaciones y acciones de calendario

## 2026-12-16 — opciones restringidas de publicación

El montaje owner acepta mailStore, consentReader, suppression y transporte sólo como conjunto completo; no fallback ni permisos de canje. El invitado usa guest_mail_consent para elegir/retirar; el dueño lee autorización y supresión en cuentas independientes. Nuevo lab con transporte sintético, pendiente de CI.

Estado 2026-12-14, v0.62.0, laboratorio NO-GO. Complementa [23](23-tarjetas-compartir-calendario.md), [87](87-exportacion-arte-y-tarjeta-privada.md) y [85](85-correo-supresion-baja.md). No monta public/index.php ni cambia migraciones activas.

## Entrega manual

El propietario puede copiar el enlace HTTPS fijo /guest-view-lab/{workspace32}/{event32} y el código por separado, o elegir el enlace con #access={64hex}. El segundo contiene una capacidad de un solo canje: el servicio de mensajería o el portapapeles puede conservarlo; no usar en redes públicas, QR, OG, analítica, calendario, query ni adjuntos. Preferir código separado cuando el canal no sea confiable. No es autenticación del destinatario por identidad: quien obtenga primero la capacidad puede canjearla. No se recupera del servidor el código emitido.

El cliente invitado acepta sólo el fragmento exacto de su ruta, elimina el fragmento con history.replaceState antes de consultar o canjear, no inicia fetch si recibe un fragmento y sólo rellena el campo de acceso. La acción humana Abrir con código ejecuta el POST existente. Fragmento malformado, ruta/query no coincidente o fallo al limpiar el historial se rechazan. No se escribe en localStorage. Pagehide limpia la vista; BFCache requiere lectura fresca. El campo del anfitrión y dirección de correo se limpian al descartar, navegar o perder autorización. No se promete eliminar el enlace original, historial del proveedor, portapapeles o copias.

PdoGuestAccess vuelve a comprobar la sesión de propietario y el reloj DB después de esperar locks, y rechaza derecho o credencial vencidos antes de INSERT/UPDATE. El plazo se calcula desde el instante revalidado; reloj regresivo falla cerrado. No elimina toda carrera posterior al último reloj.

## Correo privado de un único intento

POST /owner-publication-lab/{workspace32}/{event32}/deliver. JSON canónico exacto: id (grant32), token (64hex), address (ASCII mailbox hasta 254 bytes), locale (es/en/pt), consent (true). Requiere cookie de propietario, origen directo HTTPS, CSRF de acción owner_invitation_delivery, cuota general y cuota dedicada de correo. El GET grants devuelve deliveryCsrf y mailAttempts sólo si se inyectó el transporte dedicado y se autorizó historial. El panel ofrece envío sólo de la credencial recién emitida aún PENDING y sin intento anterior. Confirmación del anfitrión de que el destinatario espera la invitación; no equivale a verificación independiente del consentimiento o titularidad del email.

GuestInvitationDelivery::send valida y compone un mensaje fijo trilingüe. El correo contiene un enlace de primera parte sin token y el código por separado. No incluye nombre de invitado, título, lugar, agenda, enlaces de terceros, adjuntos ni metadata privada. El proveedor de correo necesariamente recibe dirección y código; revisar retención/consentimiento, contrato y supresión antes de uso real. Nunca usar el decorador de avisos opcionales ni la lista de destinatarios de recordatorios como autorización de invitación. No hay envío masivo, automático, diferido o reintento.

026 guest_invitation_mail_attempts es borrador no aprobado: PK compuesta por ámbito/evento/grant, claim aleatorio interno, instantes y estado. FK al evento, deliberadamente no al grant para conservar el tombstone aun si se elimina la invitación. No almacena dirección, bearer, cuerpo, asunto ni digest de dirección. El propietario no puede editar los intentos. El store PdoGuestInvitationDelivery:

1. Transacción independiente: propietario y sesión bajo lock, snapshot vigente de publicación privada, grant exacto no canjeado/revocado y digest coincidente, ausencia de intento, presupuesto y reloj final. Reserva durable antes de invocar SMTP.
2. Segunda transacción antes de entregar: vuelve a resolver propietario, publicación, política, grant y claim RESERVED; edad de reserva inferior a 60 s, derecho y grant con más de 60 s restantes.
3. Transporte fuera de DB, un solo intento. Resultados SMTP_ACCEPTED, TRANSIENT_FAILURE, PERMANENT_FAILURE, UNCERTAIN o SUPPRESSED; cierre por claim y estado RESERVED con CAS. Si se pierde confirmación, no reintentar ni borrar reserva. Una reserva que queda tras crash requiere revisión; no hay recuperación automática ni orden de reenvío.
4. Historial de propietario sin claim, dirección ni bearer. Aceptado por SMTP no implica recepción. El panel limpia secretos y advierte ante resultado incierto. Si se desea otro envío, revisar el historial, revocar el acceso anterior cuando corresponda y decidir expresamente una nueva credencial.

Cuotas provisionales: 6/min global, 3/min por IP, sesión y evento, más 20 reservas en 24 h y máximo histórico 10.000 por evento bajo lock. Los límites se suman a OrganizerThrottle y requieren store compartido eficaz; no certifican antispam distribuido ni capacidad comercial. El transport se inyecta opcionalmente por PublicationLabBootstrap, nulo por defecto. No abrir SMTP en HTTP hasta verificar TLS, timeout <=45 s, cuenta/worker dedicado, logs sin cuerpo/secretos, proveedor, supresión de destinatarios y concurrencia. No se aplican 026 ni cambios de configuración en esta intervención.

## Calendario del invitado

Cada actividad de agenda autorizada puede abrir Google Calendar, Outlook.com o Microsoft 365 con confirmación explícita. El enlace se genera sólo con título compartido y comienzo/fin UTC, codificados; no envía workspace, event ID, token, cookie, URL de retorno ni agenda privada. No se llama a proveedores sin clic y confirmación. ICS existente sigue disponible para Apple Calendar y clientes compatibles. No es feed, sincronización ni cancelación automática; el proveedor puede conservar los datos que el usuario decide transferir. La fecha principal estructurada sigue siendo privada hasta que exista política de publicación explícita. No se implementan botones de calendario en el correo de invitación ni adjuntos de arte.

## Evidencias y gates

945 artwork + 1072 guest en V8 con DOM/base64 simulados; 27 controles del parser de fragmentos, 30 controles de detalles con dobles DOM/API/URL y 13 comprobaciones adicionales de enlaces y confirmación (incluyen cobertura superpuesta); 10 de UI de correo con dobles. PHP 8.4.24 E_ALL: 10 controles focalizados del reloj y 14 del store con blobs exactos y PDO/snapshot simulados; 24 de servicio con fuente y suite exactas, transporte y store dobles, declaración de puerto reducida. No checkout completo, PHP 8.5, SMTP real, SQL real, navegador de recorrido integral ni CI.

Versionadas: tests/guest_shared_code.js, tests/guest_details_ui.js, tests/guest_invitation_delivery.php, tests/guest_invitation_mail_store.php, tests/owner_publication_router.php, tests/owner_invitation_mail_ui.js y tests/owner_publication_panel.py. Se añade el blob fijado de 026 al ejercicio desechable de DDL; falta ejecución real. Revisión de las diez ramas: ocho ancestros históricos, una rama PHP 8.5 divergente por un commit, cuyos contratos de versión, driver y QA están cubiertos por PhpRuntime/check-php/php-strict y pruebas actuales; no fusionar runner anterior. No se auditó línea por línea todo el repositorio.

Pendientes: PHP 8.5, MariaDB 026 con dos conexiones, verificación A/B y rollback/commit incierto, ruta real, correo SMTP de laboratorio con proveedor dedicado, gestión de supresión/abuso/retención, confirmación de consentimiento y entregabilidad, calendario real, publicación de fecha principal, correo con botones y adjuntos autorizados, 50 diseños/150 variantes y gates restantes. Se mantienen 61 DT abiertas; no se declara producción.

## Evolución del envío y del calendario principal

La supresión 024 pasa a ser obligatoria para envío individual por medio del puerto `InvitationRecipientPolicy`. Tras reservar y reautorizar, consulta independiente de dirección normalizada antes de SMTP; bloqueo => SUPPRESSED, error o presupuesto conjunto de 4 s agotado => TRANSIENT_FAILURE sin transporte y sin retry automático. No se revela el motivo ni se prueba consentimiento. Las referencias anteriores a supresión pendiente se refieren ahora a aceptación real y política comercial. La publicación explícita de fecha principal se implementa mediante 027 y queda descrita en [89](89-calendario-publicado.md). No agrega adjuntos ni botones al correo individual.

## Evolución: autorización del destinatario y recuperación

Consentimiento individual positivo en laboratorio: cuenta activa con correo verificado, código de invitación vigente sin canjear, selección explícita por evento, política, expiración y CAS; retirada sin código. 028 es un borrador no aplicado. SMTP de invitación exige este control y la supresión global 024 después de la reserva 026. Sin autoenvío ni consentimiento inferido; ver [90](90-consentimiento-destinatario.md). La confirmación del anfitrión sigue siendo necesaria, pero no sustituye el registro positivo del destinatario. El destinatario recibe primero el código por canal manual, lo utiliza para elegir desde su cuenta verificada sin canjearlo, y puede retirarlo posteriormente. No se admiten correos de primer contacto sin opt-in. La reserva incierta puede recuperarse mediante acción explícita del propietario tras la ventana de 900 segundos; sólo cambia historial, no reenvía. Los ámbitos CSRF de entrega y recuperación son distintos y están registrados.

## Evidencia y corrección — 2026-12-15

SQL real 49547890769: guest-db-lab 158 aserciones totales, incluye reserva única, recuperación incierta, conservación de historial tras eliminar concesión y separación de cuentas. Resultado de transporte simulado; ninguna conexión SMTP ni entrega real. No se autoriza retry de entrega incierta.
