# 08 — Remember, música, mapas y calendario

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


## Remember
Reglas por evento, fecha absoluta o relativa, tz IANA, recurrencias mensual/semanal/diaria/personalizada, calendario y segmentos (confirmó, pendiente, declinó, habilitados). Borrador sólo simulación. Presets 365,180,120,100,90,60,45,30,21,15,14,7,3,1 días, 6h, día del evento, +1,+7,+30 y aniversario. No todos automáticos: anfitrión selecciona frecuencia/plantilla/destinatarios; anti-fatiga, quiet hours y máximos. Cambio fecha recalcula, cancelación revoca pendientes, auditoría. LookBook, música, RSVP, lugar, parking, horarios, agradecimiento y álbum. Emails y plantillas editables ES/EN/PT.
SMTP central configurable, SPF/DKIM/DMARC, Reply-To validado, HTML seguro y texto plano, baja de opcionales, supresión bounce/queja, límites por plan/dominio, privacidad y no adjuntos masivos. Cola durable, lease, retry exponencial+jitter, dead-letter, dedupe única evento/regla/ocurrencia/destinatario/versión. Revalidar derecho, consentimiento, cancelación, permiso y versión al enviar. SMTP no garantiza entrega exactamente una vez ante timeout ambiguo; estado incierto, idempotencia si proveedor permite, no retry ciego. Accepted SMTP no es delivered; métricas honestas; tracking opcional informado, individual deshabilitado por defecto. Cron lock/watchdog y alertas.

## Soundtrack
Catálogo licenciado, géneros/filtros/preview, apertura y ambiente por sección, efectos/volumen/pausa/fade en pistas autorizadas. Carga propia con derechos, cuotas y cuarentena. Spotify embed/enlace oficial sujeto a términos, sin extracción/redistribución. Audio tras gesto y respetar mute/reduced-motion. Sugerencias/votos por invitado, antiabuso, CSV seguro para DJ. No vender música ajena.

## Maps y calendario
Google Maps Embed / Maps URLs, Waze opcional, múltiples sedes, parking, hoteles/transporte. Claves restringidas origen/API, cuotas/presupuesto/alertas. No transmitir tokens ni datos privados al proveedor; mapas privados sólo tras autorización y consentimiento cuando corresponda. No exigir geolocalización. Fallback dirección textual. ICS con UID estable, DTSTAMP, DTSTART/DTEND, tz, escaping, actualización/cancelación; Google Calendar y Outlook enlaces, Apple Calendar ICS. OAuth bidireccional futuro con scopes mínimos, calendario interno independiente sin cuenta Google del invitado.

## LookBook
Curación humana por anfitrión/admin, dress code, paletas sugeridas/reservadas, galería licenciada, recomendaciones por estación/horario/lugar, filtros/enlaces a proveedores. Invitado guarda referencias sin datos corporales necesarios. Recordatorios a sección autorizada. Nada de IA.

## Otros
WhatsApp mediante acción explícita de compartir enlace; automatización oficial futura sólo si proveedor/costos/opt-in/plantillas aprobados. Sin scraping ni SMS inicial. QR, álbum, mesas, marketplace por fases y permisos. Regalos por enlace anfitrión, no custodia terceros. Estado: integraciones pendientes; demo no despacha trabajos reales. Tokens fuera de referrer/logs/analítica.

## Actualización 0.4.0
Tokens de identidad preparados únicamente como primitiva/DDL; no existen verificación por email ni recuperación enviadas. No activar correos o OAuth hasta completar rate limit, consumo atómico, configuración privada y pruebas. Remember, música, LookBook, mapas y calendarios sin cambios.

## Actualización 0.5.0
Sin integraciones externas activas. Las credenciales de DB no se reutilizan para SMTP/OAuth/Mercado Pago; cada integración tendrá secreto privado específico y rotación. El probe sólo verifica conexión SQL, no cron, correo ni Maps.

## Actualización 0.6.0
Sin activación de servicios externos. El ledger técnico no es cola Remember ni inbox de webhooks; la persistencia de correo/pagos requiere migraciones revisadas y transacciones independientes.

## Actualización 0.7.0
Registro por email sólo provisiona filas; no envía correo de verificación ni crea token, sin SMTP/outbox. OAuth Google/Microsoft todavía pendiente; no vincular identidades por email coincidente. No activar recordatorios ni integración externa hasta permisos, cuotas y pruebas.

## Actualización 0.8.0
Se implementó emisión y consumo internos de token; no SMTP ni cola. El token crudo sólo se entrega a componente confiable futuro. Outbox deberá cifrar payload temporal, gestionar TTL, dedupe, supresión y revocación; no guardar token en texto plano ni enviarlo tras reenvío si ya inválido. No confundir con Remember. OAuth Google/Microsoft y resto pendientes.

## Actualización 0.9.0
Autenticación por contraseña interna; no entrega de correos, recuperación, OAuth ni MFA. No compartir token de sesión con SMTP, Maps, Mercado Pago u otros proveedores. Las integraciones de identidad conservarán contrato separado.

## Actualización 0.10.0
Recuperación interna lista para integrar entrega segura, no existe SMTP/outbox ni notificación de cambio. Separar RESET_PASSWORD, VERIFY_EMAIL y Remember, cifrar payload temporal si persistir bearer es indispensable, revalidar TTL y eliminar obsoletos. OAuth/MFA y servicios externos pendientes.

## Actualización 0.11.0
CalendarInvitation genera enlaces de alta voluntaria Google Calendar, Outlook.com y Microsoft 365, y contenido RFC 5545 .ics para Apple Calendar y clientes compatibles; UTC, UID estable por evento, DTSTAMP, SEQUENCE, escape y folding. El fragmento email ES/EN/PT ofrece cuatro botones; requiere integración SMTP/outbox y endpoint ICS real con autorización/revalidación, Content-Type text/calendar y descarga. No afirmar aceptación por proveedores hasta pruebas reales de sus interfaces. Sin OAuth para agregar evento: el invitado decide. Exportación de privados queda bloqueada hasta diseñar entrega autorizada; no incluir token bearer en URLs externas ni revelar PII. QR local para tarjeta física, sin API externa. Ver 23.

## Actualización 0.12.0
Rate limiter cubre emisión/consumo de verificación y recuperación, no SMTP/outbox, invitaciones ni calendario. Deben existir cuotas de envío, dedupe, enfriamiento por destino y control de abuso independiente; no almacenar bearer o dirección de email cruda en contadores. El gate no envía correo ni protege integraciones aún.

## Actualización 0.13.0
El helper de CSRF cubre acciones de identidad y logout, no callbacks OAuth, webhooks ni calendario. OAuth deberá implementar state, nonce, PKCE y binding de flujo separado; correo de verificación y reset deben abrir GET sin mutación y confirmar POST con preauth y token válido. Sin SMTP ni HTTP real.

## Actualización 0.14.0
El gateway sólo integra login/logout de contraseña; no SMTP, verificación, reset, OIDC ni webhooks. Los flujos de retorno OAuth y proveedores mantienen contratos de seguridad propios.

## Actualización 0.15.0
IdentityPost no admite callbacks OIDC, SMTP, webhooks, invitaciones ni calendarios. Cada integración necesita su propia validación de transporte. No cambios a servicios externos.

## Actualización 0.16.0
Sin cambios a SMTP/outbox, calendarios, OAuth ni Mercado Pago. IdentityHttp sólo procesa login/logout de contraseña; los callbacks y webhooks necesitan rutas, validaciones y respuestas propias.

## Actualización 0.17.0
Formularios de identidad sin dependencias externas. No se integró OAuth, SMTP, Mercado Pago ni calendario. Callbacks y verificación por correo necesitarán contratos y flujos propios; no relajar el origen de formularios existentes.

## Actualización 0.18.0
Sin cambios a OAuth, SMTP, calendario, QR o pagos. Router de identidad no acepta callbacks ni webhooks; definir sus propios contratos y pruebas.

## Actualización 0.19.0
Nuevo flujo de email al organizador por cada confirmación/cambio RSVP, mensaje, deseo y notificación relevante. Bandeja interna persistente como fuente primaria; outbox transaccional y dedupe por evento/ocurrencia/destinatario, revalidación de permisos y email verificado, reintentos limitados y alerta ante fallo. SMTP y plantillas ES/EN/PT pendientes; no incluir texto privado o datos sensibles en asunto/cuerpo por defecto, enlazar panel autenticado. No reutilizar bearer ni automatizar cobros. Ver 31.

## Actualización 0.20.0
Bootstrap configura únicamente identidad de contraseña; sin SMTP/outbox, notificaciones del organizador, OAuth, QR o calendarios. Cada integración conserva claves y contratos propios.

## Actualización 0.21.0
Sin cambios a Remember/SMTP, calendario, OAuth o pagos; el cargador de identidad sólo declara componentes de login/logout. Los futuros jobs conservan configuración y permisos propios.

## Actualización 0.22.0
Sin cambios a SMTP, Remember, OAuth, QR, calendario o pagos. La prueba HTTP sólo ejecuta login/logout y no contacta servicios externos.

## Actualización 0.23.0
Aprovisionamiento offline sólo de identidad; no genera SMTP, OIDC, credenciales de calendario o Mercado Pago. Mantener secretos independientes, correo y outbox pendientes.

## Actualización 0.24.0
Entrada bloqueada no despacha OAuth, webhooks, SMTP, Remember ni notificaciones. No integraciones nuevas; conservar contratos de seguridad separados.

## Actualización 0.25.0
Sin cambios a SMTP, OAuth, calendario o Mercado Pago; el gate privado no despacha callbacks ni trabajos.

## Actualización 0.26.0
Auditor sólo cubre esquema inicial de identidad/tenancy y ledger, no outbox, SMTP, OAuth, calendario, webhooks o pagos. No realiza peticiones externas.

## Actualización 0.27.0
Se verifican tipos de issuer/subject en contrato inicial, sin implementar OAuth ni probar motor. Outbox, SMTP, calendario, MP y notificaciones pendientes.

## Actualización 0.28.0
Sin cambios a SMTP, OAuth, calendario, webhooks o notificaciones; auditor sólo cubre integridad del esquema inicial.

## Actualización 0.29.0
Auditoría de grants limitada a login/logout local; no autoriza OAuth, outbox/SMTP, calendario, webhooks o pagos. Integraciones requieren contratos separados.

## Actualización 0.30.0
Laboratorio no envía correo ni llama proveedores; cuenta sintética example.invalid, sin OAuth, SMTP, MP o calendario. Integraciones permanecen pendientes.

## Actualización 0.31.0
Bloques RSVP, deseos, galería, cronograma y regalos son demostraciones locales, sin correo, cobros, mapas, calendario, Remember, música o proveedores. No generan efectos reales. Integraciones completas pendientes.

## Actualización 0.32.0
Benchmark funcional incluye música, galería, calendario, mapa, RSVP, cronograma y secciones temáticas; implementar capacidades sin copiar fuentes o pagos de terceros. Integraciones aún pendientes.

## Actualización 0.33.0
Animaciones y módulos del brief son propuestas, no funcionalidades implementadas. Integraciones siguen pendientes.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. No se implementa envío, calendario ni RSVP real.


## Actualización 0.38.0
Sin integraciones nuevas. Se conserva la tarjeta de 0.37.0. Transiciones de Studio locales; sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
RSVP simulado sin envío ni calendario real. Ver 47. QA de demo aislada, no del subsistema productivo. NO-GO.


## Actualización 0.40.0
npm es herramienta de aprovisionamiento de laboratorio; no integra servicios remotos en invitados. Ver 48. No se descargaron paquetes ni se ejecutaron pruebas de navegador/PHP. NO-GO.


## Actualización 0.41.0
Sin nueva integración externa. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. No hay envío ni servicios nuevos.


## Actualización 0.43.0
Sin integraciones externas. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
Sin nuevas integraciones externas. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Sin cambio a proveedores ni servicios.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. Sin cambio a proveedores ni servicios.


## Actualización 0.47.0
Sin nuevas integraciones. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Sin cambio a proveedores o servicios.


## Actualización 0.49.0
Sin integraciones externas nuevas. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Sin nuevas integraciones. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
Sin nuevas integraciones. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
Sin nuevas integraciones. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Sin integraciones nuevas. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
Sin integraciones nuevas. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
Sin integraciones nuevas. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Sin nuevas integraciones. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


## Estado transversal 0.58.0
Duplicación y eliminación experimental de copias de ornamentos; ver [64](64-duplicacion-objetos.md) y [65](65-eliminacion-copias.md). Sin cambios en el contrato de este documento ni nueva validación de producción. NO-GO.


## Estado transversal 0.61.0
Escala, rotación, alineación y distribución experimental por pivotes en Studio; ver documentos 66–68. Sin cambios al contrato de este documento. QA integral, 38 bases y aprobación artística pendientes. NO-GO.


## Estado transversal 0.62.0
Studio experimental: transformaciones, distribución de pivotes, imán grupal y runner; ver 66–69. Sin cambios en el contrato de este documento; QA integral, 38 bases, aprobación artística y gates de lanzamiento pendientes. NO-GO.


## Estado del organizador — v0.62.0 (QA)
RSVP, cronograma y wishlist: núcleos PHP aislados, 49 comprobaciones aprobadas con PHP 8.4.24 y blobs cotejados. Ver [31-panel-organizador.md](31-panel-organizador.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No se modifica el contrato de este documento ni se habilita publicación, persistencia, autorización o correo. Gates pendientes; NO-GO.


## Estado vigente del organizador — v0.62.0
Autorización de propietario y composición interna del dashboard; 120 comprobaciones PHP aisladas aprobadas. Consultar el estado vigente y sus límites en [31-panel-organizador.md](31-panel-organizador.md), [10-qa-operaciones.md](10-qa-operaciones.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). Los contratos de este documento se conservan. No se habilitan rutas, DB ni SMTP. NO-GO.


## Requisito transversal vigente — PHP 8.5
PHP 8.5.x de 64 bits es obligatorio en desarrollo, QA y producción. Runner y preflight lo exigen; 10 pruebas de política aprobadas en PHP 8.4.24, evidencia histórica, no certificación 8.5. Ver [10-qa-operaciones.md](10-qa-operaciones.md), [14-hostinger.md](14-hostinger.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No cambia el contrato funcional ni acredita despliegue. NO-GO.


## Incremento: calendario público con ubicación opcional

Calendario público: ubicación opcional aprobada de la misma revisión (texto UTF-8, máximo 300 puntos de código/1.200 bytes, sin controles); LOCATION escapado en ICS y parámetro location en enlaces Google/Outlook. Omitida por defecto. Rechaza años UTC fuera de 0001–9999, inicio/fin fraccionarios; DTSTAMP conserva precisión a segundos por RFC 5545. No concede permisos ni permite direcciones privadas. 41 comprobaciones PHP 8.4.24 E_ALL con metadata simulada, lint y hashes Git exactos cotejados; suite sharing ampliada sin ejecutar. Compatibilidad de proveedores y endpoint autorizado, cancelación, entrega real y PHP 8.5 siguen pendientes (DT-042).

## QR local sin dependencia externa de producción

`LocalQrEncoder` implementa QR Model 2 byte mode ECC M (versiones 3–8) con PHP/zlib, origen y slugs canónicos. No genera credenciales de invitación ni check-in. La tarjeta usa PNG incrustado y el invitado navega voluntariamente. QA independiente valida matrices, ocho máscaras y escaneo a tamaño original y 354 px (30 mm a 300 dpi simulados); falta impresión física y flujo exportador/entrega autorizada. El calendario y sus proveedores no cambian.

## Cronograma de invitados: descarga puntual

La vista invitada ofrece enlace a /guest-event-lab/{workspace}/{event}/agenda.ics sólo al recibir actividades visibles. El servidor vuelve a resolver el permiso y snapshot actual, filtra guests, usa UTC y genera ICS con UID estable de dominio separado del propietario. Es una copia importable, no una suscripción ni una integración OAuth. La fecha principal del diseño continúa siendo texto; no se deduce una fecha estructurada. Google Calendar, Outlook, Apple Calendar, entrega por correo, actualización/cancelación y aceptación de importación real quedan pendientes. El QR ya cuenta con descarga PNG de laboratorio y vista imprimible, no con entrega física validada.

## Incremento — Remember de laboratorio

Calculador y previsualización privada disponibles: recurrencia única/diaria/semanal/mensual/anual, intervalos acotados, fecha local explícita o desplazamiento respecto de actividad autorizada del cronograma, IANA, DST y horario silencioso. No se generan reglas persistentes ni correos. No inferir fecha principal desde contenido decorativo ni aceptar destinatarios libres. Faltan fecha principal estructurada, CRUD durable, audiencia y consentimiento, leases/dedupe/reintentos/cancelación, worker y verificación SMTP real. Ver [82](82-remember-preview.md).

## Estado actual — planificación persistente Remember

Fecha principal privada con inicio/fin UTC canónicos y zona IANA explícita (2000–2100), revisiones y borrado lógico. Remember admite ancla de evento o actividad, reglas persistentes versionadas y eliminación irreversible del ID. Consentimiento independiente vinculado al propietario activo y correo verificado; no recibe direcciones del cliente. Materialización manual de ocurrencias debidas en ventana de 900 s, con identidad estable por regla/ordinal, transacción y dedupe. Exportación privada de fecha principal ICS con UID separado y SEQUENCE de fecha. Cuatro borradores SQL 018–021 sin aplicar; flags de laboratorio independientes y desactivados por defecto. No se conecta la materialización al outbox de entrega, no se programa cron ni se envía correo. La identidad de ledger de laboratorio es deliberadamente estable por regla/ordinal, no por versión/recipiente: editar una regla no vuelve a materializar ordinal ya registrado. El futuro outbox debe distinguir planificación de entrega y revalidar versión y consentimiento. Pendientes audiencia de invitados y contactos, presets/plantillas comerciales, cancelación, reintentos/leases, baja/supresión, cron, transporte SMTP e importación real de calendarios. Ver [83](83-remember-persistencia.md).

## Estado actual — entrega Remember del propietario

Remember incorpora una cola separada de entrega al propietario, encolado explícito por comercio/ambiente, leases con fencing, revalidación de publicación/derecho, consentimiento y regla vigentes, ancla actual y antigüedad, supresión y cuarentena de resultados inciertos. El panel privado muestra hasta 100 ocurrencias con estado SMTP_ACCEPTED (no recepción). CLI de laboratorio de un evento y barrido acotado de hasta 20 eventos con cursor persistente y cuota global compartida. 022–023 son borradores SQL sin aplicar; producción, cron y correo real no habilitados ni ejecutados. Aún faltan plantillas de correo editables, invitados y segmentos, bajas/supresión por bounce/queja, métricas y aceptación de proveedores; cron no instalado. La entrega se restringe a ocurrencias posteriores a la publicación vigente y no se recuperan atrasos fuera de ventana. Ver [84](84-remember-entrega.md).

## Estado actual — baja y supresión de correo opcional

Supresión global de avisos opcionales de organizador y Remember por dirección canónica, sin almacenar dirección en claro en el registro. Bloqueos por baja, rebote duro, queja y operador; liberación sólo de bloqueo operativo con CAS y corte de backlog. Los tres CLI de entrega requieren 024 y verifican la supresión; modo explícito de laboratorio con enlace de baja, 025, capacidad aleatoria de 256 bits, TTL 90 días, GET inerte, POST confirmado, cuota separada y respuesta uniforme. Panel propietario muestra bloqueo global independiente del consentimiento de evento. Purga de capacidades expiradas y CLI operador de laboratorio. No hay montaje público, SMTP real ni migración aplicada. No es todavía RFC 8058 List-Unsubscribe de un clic en cliente, ni ingesta automática autenticada de rebotes o quejas. Falta contrato proveedor, re-suscripción con prueba de consentimiento, aceptación legal/retención, SMTP y audiencia invitada. [85](85-correo-supresion-baja.md).

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

Admin/OIDC SQL: 82 aserciones combinadas PASS. Intento cifrado, browser/provider/client/state, TTL, consumo único, Google autoritativo sintético, bloqueo colisión, Microsoft requiere prueba local, link explícito y rotación. Sin API Google/Microsoft; alta no autoritativa, unlink/recuperación, redirect y aceptación HTTP reales pendientes. Mercado Pago SQL 121, sin llamadas de proveedor.
