# 13 — Contrato de publicación y autorización

## 2026-12-16 — actualización de integración

En montaje privado usar `dispatchRestricted`, con factories pública, invitado y propietario independientes y sin fallback al montaje amplio de fixtures. Las variantes fecha/correo/consentimiento pasaron 87 aserciones en 49869337341; propietario 51 en 49868715570. No habilitar rutas comerciales.


## 2026-12-16 — opciones restringidas de publicación

Las variantes restringidas admiten fecha publicada y consentimiento explícitos; envío exige tres cuentas SQL adicionales más transporte. Los montajes base siguen sin esas capacidades. No montar en producción.

## 2026-12-16 — separación del propietario

`PublicationLabBootstrap::assembleOwnerRestricted` monta tres PDO para grants, drafts y publicación. `PublicationLabEntry` acepta ownerFactory independiente sin fallback al montaje compartido en caso de error. La variante base no incluye correo ni fecha publicada; ninguna ruta pública se activa.

## 2026-12-16 — evidencia y dependencias actuales

CI 49838529270/153565458818 valida 65 aserciones del invitado restringido con proyecto Studio canónico, canje, lectura privada, RSVP, buzón idempotente, agenda, revocación, denegaciones SQL y ausencia de fallback al propietario. La variante no cubre consentimiento opcional, fecha principal compartida ni montaje comercial.

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Policy::isLive exige PUBLISHED, entitlement activo y revisión publicada. guestMayRead admite anónimo sólo si live + PUBLIC. PRIVATE/INVITE_ONLY exigen grant server-side con eventId, scope compatible, no revocado, expiración estrictamente posterior al reloj y policyVersion presente e idéntico al snapshot de evento. mayIndex añade opt-in y política.
Grant es una decisión verificada, no parser de token. La política no autoriza edición, administración ni mutaciones. Dueños acceden a borradores por flujo autenticado aparte.

## Integración obligatoria
1. Resolver evento/tenant, derecho y revisión vigente con coherencia transaccional.
2. Verificar identidad, credencial, scope, policy_version, sesión, expiración y revocación; reloj UTC. No hidratar EventState/GuestGrant desde JSON cliente.
3. Snapshot fresco; deny default. Cambiar privacidad incrementa policy_version, revoca antiguos incluso al volver al mismo modo.
4. Evaluar antes de render, media, metadata, RSVP y operaciones; mutaciones además requieren permisos propios, CSRF, cuota e idempotencia.
5. Media privada autorizada por petición y no-store; sin URLs originales o tokens; 404 genérico si revelar existencia es sensible.
6. Transiciones transaccionales/CAS; revalidación de jobs, invalidar cachés. robots.txt no es control de acceso.

Matriz: 5 lifecycle × 3 visibility × 2 derecho × 2 revisión × 2 opt-in × 2 política = 240 combinaciones; 11 aserciones = 2.640 + 13 casos de versión = 2.653. Reloj fijo, expiración exacta, otro evento, scope incorrecto, revocación, versiones ausentes/obsoletas/futuras y cambio de privacidad de ida/vuelta. Prueba pura, no criptografía/DB/concurrencia/HTTP.

## Actualización 0.4.0
DDL events permite modelar estados y policy_version; no contiene derechos de publicación ni revisión publicada. No construir EventState a partir de un campo lifecycle aislado, ni exponer rutas antes de implementar persistencia completa, autorización y contrato de revocación. Política pura no modificada.

## Actualización 0.5.0
El núcleo de publicación no cambia. PDO y planificador no resuelven derecho, revisión, grants o policy_version; la futura lectura debe obtener snapshots coherentes con autorización y revocación. No habilitar rutas por conexión SQL ni inventario aprobado.

## Actualización 0.6.0
001 no contiene derechos de publicación, revisiones ni grants. Runner y ledger no autorizan usuarios ni cambian política. No habilitar rutas por éxito de migración.

## Actualización 0.7.0
OwnerDraftAccess es política interna separada de Policy de publicación. Exige dueño verificado y DRAFT; no permite leer publicación ni invitación, ni concede entitlement. No usar un ID como credencial. Resolver cuenta/membresía/estado coherente en repositorio y aplicar autorización por operación; no cambiar la política pública ni habilitar rutas.

## Actualización 0.8.0
Verificar email cambia sólo email_verified_at y consume la concesión de identidad; no crea sesión ni derecho de publicación. OwnerDraftAccess sigue exigiendo todos los demás predicados. No confundir token VERIFY_EMAIL con grant de invitado. Ninguna ruta pública se habilita.

## Actualización 0.9.0
Resolver una sesión sólo aporta identidad del actor. No reemplaza OwnerDraftAccess, Policy ni autorización SQL actual; no otorga entitlement, grant de invitación o administración. Mutaciones requieren revalidación de sesión y permisos bajo transacción coherente para evitar carreras de revocación. Sin cambios de política pública.

## Actualización 0.10.0
Reset invalida sesiones anteriores por diseño, no grants de invitación ni derechos de publicación. Operaciones privadas deben verificar identidad y permisos actuales bajo transacción coherente; no suponer que una resolución previa sigue vigente después del reset. Sin cambios a Policy.

## Actualización 0.11.0
ShareMetadata usa Policy::isLive más PUBLIC para metadata personalizada, independientemente de Policy::mayIndex. Privado/no live genera head genérico sin ruta propia, texto ni asset. InvitationCard y CalendarInvitation exigen publicEvent (proveniente de snapshot confiable) y no conceden acceso, derecho ni grant. Para privados, diseñar URL/QR opaco revocable por destinatario o acceso autenticado y validación del destino; no usar QR de enlace como Pass. Revalidar permiso, revisión, estado y derecho antes de cada render, media o exportación; no confiar en snapshot obsoleto. Ver 23.

## Actualización 0.12.0
El gate de identidad no concede acceso a evento ni altera Policy/ShareMetadata. La publicación y los grants requieren permisos y cuotas propias (incluidos intentos de invitado y exportaciones); no reutilizar el presupuesto de login como autorización.

## Actualización 0.13.0
CSRF no concede acceso a evento ni reemplaza Policy o autorización SQL. Mutaciones futuras de borrador/publicación y grants deben añadir acciones específicas y verificar sesión/permisos actuales. No reutilizar tokens de preauth/logout; compartir público sigue independiente.

## Actualización 0.14.0
Gateway sólo autentica login/logout; no concede permisos ni crea grants, publicación, entitlement o acceso a media. Las rutas protegidas deben revalidar sesión y autorización actuales dentro de la operación correspondiente.

## Actualización 0.15.0
IdentityPost sólo reconoce dos rutas de autenticación. No autoriza eventos o assets, no resuelve grants ni altera Policy. Las rutas futuras deben tener contrato separado de entrada y revalidación de permisos.

## Actualización 0.16.0
IdentityHttp/IdentityResponse no crean permisos ni autorizan eventos o media. Rutas de publicación, metadata y tarjetas necesitan respuestas propias y autorización vigente por recurso. Sin cambios a Policy.

## Actualización 0.17.0
Formularios GET no autentican ni autorizan eventos. El POST conserva controles de identidad; acceso a edición, media, exportación y publicación exige actor y permisos vigentes. Sin cambios a Policy ni a grants.

## Actualización 0.18.0
Router exclusivo de identidad, no concede autorización de publicación o grants; eventos, media y exportaciones necesitan routers y permisos específicos. Policy intacta.

## Actualización 0.19.0
Panel de organizador privado e independiente de invitación publicada. RSVP/deseos de invitados requieren acceso autorizado y estado elegible; la bandeja, lista de invitados y objetivos económicos nunca se incluyen automáticamente en revisión pública. Cronograma/wishlist y deseos moderados sólo con visibilidad aprobada; revalidar Policy y permisos en acceso y jobs.

## Actualización 0.20.0
Bootstrap sólo ensambla identidad; no autoriza publicación, media, invitaciones, panel o goals. Revalidar actor/capacidad/evento por separado. Sin cambios a Policy.

## Actualización 0.21.0
Bootstrap probado no concede permisos sobre publicación, invitaciones, media o panel. Sesión e identidad siguen separadas de autorización y derechos por evento.

## Actualización 0.22.0
Sin cambios a Policy, derechos ni grants. La autenticación de laboratorio no concede autorización de publicación, media, RSVP o panel.

## Actualización 0.23.0
Aprovisionar identidad no activa eventos ni otorga grants, permisos de media o panel. Policy y requisitos de publicación intactos.

## Actualización 0.24.0
La entrada bloqueada no publica ni consulta eventos, perfiles, grants o media. Policy intacta; 503 de release no implica estado de evento ni autorización. No desplegar.

## Actualización 0.25.0
IdentityEntry sólo contempla login/logout, no permisos de publicación, grants, media o panel. Entrada cerrada preservada.

## Actualización 0.26.0
Auditor de esquema verifica topología FK del evento y membresías, no implementa Policy persistente ni comprueba datos o derechos. No habilita publicación o acceso.

## Actualización 0.27.0
Auditor comprueba tipos y defaults de lifecycle DRAFT, visibility PRIVATE, index_opt_in 0, policy_version 1 en 001. No acredita persistencia de Policy o derechos, ni permite activar eventos.

## Actualización 0.28.0
Auditoría de CHECK/ledger no acredita Policy, derechos o autorización de publicación. Sin cambios a estados de evento ni acceso.

## Actualización 0.29.0
Auditoría de seguridad no acredita Policy ni derechos de publicación. La cuenta de login/logout no dispone de grants de eventos bajo el contrato candidato.

## Actualización 0.30.0
Laboratorio comprueba esquema inicial y sesión, no publicación, derechos, grants de invitados ni autorización de eventos. Policy intacta.

## Actualización 0.31.0
El piloto sólo renderiza invitación ficticia local, no crea ni cambia revisión publicada, visibilidad, grants o derechos. No sustituye Policy ni autorización.

## Actualización 0.32.0
Mejoras visuales no alteran Policy, grants, derechos o publicación; demo local sigue sin efectos reales.

## Actualización 0.33.0
Meta vigente de catálogo: 50 bases premium (12 pilotos, 0 aprobados); cifras anteriores son históricas. Sin cambios funcionales ni nuevas pruebas en este módulo. Se mantienen sus gates y restricciones. Ver 45.

## Actualización 0.37.0
Avance limitado al Studio offline: tarjeta y apertura experimental. Sin cambios funcionales ni nuevas pruebas de este módulo; conservar gates existentes. Ver 46.


## Actualización 0.38.0
Recorrido no cambia publicación ni derechos. Se conserva la tarjeta de 0.37.0. Transiciones de Studio locales; sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
No modifica publicación ni privacidad. Ver 47. QA de demo aislada, no del subsistema productivo. NO-GO.


## Actualización 0.40.0
Exportación JSON conserva IDs y controles; publicación, render determinista y fuentes reales pendientes. Ver 48. No se descargaron paquetes ni se ejecutaron pruebas de navegador/PHP. NO-GO.


## Actualización 0.41.0
Historial excluido del JSON de publicación. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Cambio limitado a fotografía y encuadre del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Se mantienen gates. Ver 50.


## Actualización 0.43.0
Historial separado del evento; color elegido en estado local. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
Sin cambio de publicación; JSON local incluye campos de arte. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Avance limitado a ilustraciones del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 52.

## Actualización 0.46.0
Cambio limitado a arte del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 53.


## Actualización 0.47.0
JSON incluye overrides; persistencia productiva pendiente. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Cambio limitado al inspector vectorial del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 55.


## Actualización 0.49.0
Exportación de offsets existentes; selección y gesto no se exportan. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Exportación conserva transformación, no marcas de edición. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
Exportación incluye overrides, no tiradores ni selección. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
Exportación conserva offsets, no guías ni modo. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Exportación conserva offsets, no controles. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
Exportación conserva offsets, no conjunto seleccionado. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
JSON local contiene grupos y locks; importación/publicación pendiente. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Exportación incluye offsets confirmados, no borradores. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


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


## Gestión de borradores propios

Alta siempre DRAFT/PRIVATE, index_opt_in=0, policy_version=1. Edición o archivo de DRAFT privado con CAS incrementa policy_version; no hay transición a PUBLISHED ni derecho/revisión/grant. Archivo conserva datos relacionados y slug. [77](77-eventos-propios.md).


## Fence de versión vigente

Policy::guestMayRead para PRIVATE/INVITE_ONLY exige coincidencia exacta de policyVersion entre snapshot confiable y grant, adicional a live, eventId, scope, expiración y no revocado. Versiones enteras 1..999999999999999999; null de snapshot incompleto deniega acceso privado, incluso si ambos faltan. PUBLIC y reglas de indexación conservan contrato. Volver a una visibilidad anterior no revalida un grant de versión vieja si persistencia incrementa la versión en cada transición. 2.653 aserciones de política pura ejecutadas en PHP 8.4.24 E_ALL: matriz 240 × 11 + 13 casos de versiones, cambios ida/vuelta, ausencia y extremos. Lint y blobs exactos cotejados. Falta resolver versiones/derechos/revisiones/grants mediante persistencia transaccional, emisión/canje/TTL/revocación y autorización HTTP; no se habilitan rutas ni se aplica SQL.


## Incremento: conciliación de pagos

Motor puro de conciliación de pago verificado: BillingOrderState/VerifiedPayment/PaymentReconciliation. Compara referencia de orden, merchant, entorno, moneda, total minor-unit e ID ya vinculado; distingue replay, revisión antigua, conflictos de timestamp de proveedor y regresiones de devolución. Sólo pendiente válido y aprobado produce decisión GRANT_ONCE; observación repetida no concede. Devolución total/contracargo emiten decisión de revocar; parcial/desconocido, estados inconsistentes, segundo pago o aprobación tardía van a revisión. REVIEW no modifica derechos automáticamente; requiere política y operador. observedAt es revisión de proveedor, no recepción. 44 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. No existe aún consulta autenticada Mercado Pago, mapping de estados oficial, inbox, ledger SQL, ni concesión/revocación real; decisiones no son efectos. DT-007/020/022 abiertas.


## Incremento: conciliación transaccional y derechos pagados

Conciliación PDO interna con observación VerifiedPayment autenticada por futuro adaptador: lock de evento/orden, snapshot canónico, binding único por merchant/entorno/pago, ledger normalizado deduplicado, CAS y derecho pagado único por orden en una transacción. Aprobación concede duración cotizada desde procesamiento local confirmado; no publica. Devolución total/contracargo revocan sólo el derecho de la orden, cercan grants incrementando policy_version (suspensión segura si agotada); estados ambiguos se registran para revisión, no sobrescriben evidencia aceptada. Reserva de cupón no se libera por timeout ni rechazo remoto sin política final. 006 y claves compuestas de 005 son borradores, no se ejecutaron. 21 comprobaciones PHP 8.4.24 E_ALL, PDO simulado y lint, hashes exactos. Pendientes motor real, autorización de proveedor, inbox, operador de revisión, derechos gratuitos/renovación, snapshot de publicación, cuotas, concurrencia y rollback operativo. DT-007/022/005 abiertas.


## Incremento: snapshot de publicación y derechos

Lectura transaccional de derechos con evidencia: MAX de vigencias activas, scope workspace/evento/merchant/entorno, estado APPROVED más binding aprobado sin devolución, o FREE_GRANTED más auditoría coherente. PdoPublicationSnapshot obtiene dueño activo/verificado, membresía, ciclo de vida, privacidad, policy_version, reloj DB y puntero de revisión en snapshot repeatable-read/read-only; Policy decide live/index. 008 bosqueja revisiones inmutables y puntero con FK compuesta; no existe todavía escritor/validador de proyecto ni renderer autorizado. No usar el resultado fuera de su snapshot para conceder acceso; lectura de contenido y grants debe ocurrir en la misma transacción. 25 comprobaciones PHP 8.4.24 E_ALL, PDO simulado y Policy exacta, lint y hashes cotejados. SQL real/8.5, publicación, revisión, media y credenciales invitadas pendientes. DT-005/006/007/010/022 abiertas.


## Publicación explícita y retirada — 2026-12-13
PdoEventPublication: transición explícita bajo lock de evento y sesión OWNER vigente; valida revisión privada canónica, CAS de borrador y policy_version, derecho pagado/gratuito actual. Publicación actualiza puntero y política en una transacción; no-op estable, no indexación privada. Retirada elimina puntero sin exigir derecho vigente y bloquea republicación al alcanzar techo de versión; revisiones se conservan. Cualquier cambio real de revisión/visibilidad/indexación invalida grants previos mediante policy_version. 17 comprobaciones PHP 8.4.24 E_ALL con PDO simulado; lint y blobs cotejados. Sin ruta HTTP, render, SQL real ni autorización comercial.


## Incremento: credenciales de invitados persistentes

PdoGuestAccess: emisión por dueño verificado de evento live privado o sólo invitación (este último requiere invitación del mismo evento), token aleatorio de 256 bits con digest persistido, TTL máximo 30 días limitado al derecho vigente, canje atómico de un solo uso por sesión independiente de máximo 12 h, revocación por dueño y lectura en el mismo snapshot de publicación. Cambio de policy_version, pérdida de derecho, vencimiento o revocación deniegan; borrado de invitación elimina sus grants por FK compuesta. Límite provisional de 5000 filas por evento, incluye revocados; retención y reemisión operativa pendientes. No autoriza RSVP ni mutaciones de invitado, no prueba identidad del portador, no genera enlaces ni cookies ni rutas HTTP. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado y Policy/Credentials exactos, lint, hashes cotejados. 009 sigue fuera del migrador; faltan motor real, pruebas concurrentes, cuota y entrega/POST/cookie segura, proyección de contenido, auditoría/retención, OTP opcional. DT-005/006/040 abiertas.


## Incremento: proyección autorizada de revisión publicada

PdoPublishedEventReader obtiene derechos, revisión publicada, política y grant en una sola lectura repeatable-read/read-only; denegación no carga payload. Revalida SHA-256 y JSON canónico v1, proyecta sólo campos de render, bloques sin ID y arte del estilo activo (sin grupos, locks, arte de otros estilos o imágenes). No entrega borrador, credenciales, IDs de DB ni metadata privada. Texto sigue siendo literal y requiere escape contextual; no es renderer HTML ni ruta HTTP. 18 comprobaciones PHP 8.4.24 E_ALL con fixture Studio real y PDO simulado; lint y hashes cotejados. Pendientes HTML fiel a las 50 bases, transporte, SEO/media, QA real, derechos vigentes por request y no-store. DT-005/006/010/040 abiertas.


## Incremento: transporte de invitado de laboratorio

GuestEventRouter de laboratorio: GET /guest-event-lab/{workspace}/{event} devuelve proyección autorizada y POST .../redeem acepta exactamente token=hex64 (70 bytes), con HTTPS/host y Origin canónicos, Fetch Metadata, sin forwarded, query, GET de canje ni redirecciones. Respuesta 204 Set-Cookie __Host-celebritte_guest_{event}, Secure/HttpOnly/Strict/Path=/, máx. 12 h; cookies de otras invitaciones/propietario no sirven. GET JSON no-store/noindex incluso para público, 404 uniforme, sin secreto en cuerpo. Cuotas HMAC por método: GET 120 global/30 IP/15 evento-IP, POST 30/10/5 por minuto, IPv6 /64; límites provisionales, falta calibrar NAT y saturación, tamaño agregado de cookies 8 KiB y UX de eliminación/canje. 41 comprobaciones PHP 8.4.24 E_ALL con backend y cuota simulados, lint y hashes exactos; no montado en entrada pública, ni navegador/servidor HTTPS/DB real. Falta panel de emisión/revocación y renderer final, entrega, observabilidad sin tokens y pruebas integrales. DT-005/006/040/048 abiertas.


## Incremento: cierre de sesión de invitado y runtime

POST /guest-event-lab/{workspace}/{event}/leave: cuerpo vacío, origen exacto y cuota POST; revoca sólo sesión de invitado canjeada en ámbito correcto bajo lock, cookie expirada sólo tras commit confirmado (o ausencia de cookie). Repetición sin efectos adicionales. No revoca sesiones de dueño ni otras invitaciones; 429/503 conservan cookie. Runtime fijo de publicación carga declaraciones sin I/O de red/DB/secretos ni despacho. 28 comprobaciones guest_access, 47 guest_event_router y 1 carga repetida, PHP 8.4.24 E_ALL; 10 nuevas respecto de las pruebas previas. Sin SQL real, HTTPS/browser, panel, renderer o activación pública; DT-005/006/040/048 abiertas.


## Inventario de credenciales

Inventario de credenciales por propietario bajo lock y snapshot de publicación: máximo 5000, sin tokens/digests, estados PENDING, REDEEMED, CONSUMED, INACTIVE, EXPIRED y REVOKED. La posibilidad de emitir depende de live, privacidad y cupo; listar sigue permitido tras retirada. 38 comprobaciones guest_access (10 nuevas) PHP 8.4.24 E_ALL, PDO simulado y lint; no prueba SQL real. Retención, HTTP owner y panel pendientes.


## API owner de laboratorio

API owner de laboratorio /owner-publication-lab/{workspace}/{event}/{grants|draft|issue|revoke|publish|unpublish}. GET grants/draft devuelve snapshot privado y CSRF; POST JSON con Origin exacto, cookie de propietario, cabecera X-Celebritte-CSRF (acciones independientes para grants, draft y publicación), cuota OrganizerThrottle compartida. Draft recibe JSON crudo hasta 2 MiB y X-Celebritte-Draft-Version decimal; GET devuelve proyecto como objeto. Mutaciones restantes JSON compacto con claves exactas en orden: issue {invitationId,ttl}, revoke {id}, publish {revisionId,draftVersion,policyVersion,visibility,indexOptIn}, unpublish {policyVersion}; versiones como cadenas. 200 resultado, 404 denegado, 409 conflicto/límite/derecho requerido, errores sin secretos. No-store/noindex. 48 comprobaciones PHP 8.4.24 E_ALL con backend simulado, CSRF/cuota reales, lint; falta UI, ensamblaje DB y aceptación real. Entrada pública intacta.


## Panel owner de publicación

Panel studio/publication.html (laboratorio, data-lab-path inyectado por servidor confiable: /owner-publication-panel-lab/{workspace}/{event}) carga inventario y borrador, intercambia JSON sin fotos, confirma publicación/retirada, emite código de canje único, permite ocultarlo y revocar/filtrar credenciales. Guarda y publica por separado, versiones decimales sin redondear; no reintenta conflictos, limpia datos ante denegación y pagehide. El inventario agrega lifecycle, policyVersion, activeUntil y revisionId publicado. 38 checks PHP guest_access reejecutados, sintaxis JS y recorrido Chromium real 320px con API simulada aprobado, sin HTTPS ni DB real. Falta montaje y navegación autenticados, selector de invitaciones, carga directa desde Studio y renderer comercial.


## Vista de invitado generada

Renderer de invitado de laboratorio generado reproduciblemente desde CSS y factories SVG del Studio: node scripts/build-guest-view.js --write; runner verifica drift. studio/guest-view.html usa data-lab-path confiable /guest-view-lab/{workspace}/{event}, GET autorizado, código manual POST y cierre. Reconstruye sólo proyección publicada, valida esquema, renderiza tarjeta con apertura y micrositio con arte/tema/tipografía/animaciones existentes, sin editor, almacenamiento local, fotos ni mutaciones RSVP/deseos. Fuentes no instaladas usan fallback. Noindex/no-store requerido del servidor; JS no convierte contenido en HTML. 1056 comprobaciones V8 con DOM simulado (50 bases × 3 densidades, tarjeta/micrositio y rechazos) y compilación del script; no se ejecutó navegador real de esta vista ni HTTP/SQL real. Quedan montaje, paridad visual, media, fuentes, accesibilidad, módulos activos y SEO comercial.


## Montaje sandbox

PublicationLabEntry/PublicationLabBootstrap: montaje explícito, sandbox solamente; disabled rechaza antes de leer o conectar. Permite las dos familias API y dos shells GET fijos (guest-view.html, publication.html), inyecta únicamente ámbito hexadecimal validado, sin contenido de evento en HTML inicial. API revalida sesión/derechos; shell owner exige cookie bien formada, no es autorización de DB. Entrada directa HTTPS, no forwarded; HTML no-store/noindex, CSP para scripts/estilos authored y fetch same-origin. 22 comprobaciones PHP 8.4.24 E_ALL del montaje con PDO/backend simulados, lint y 47+48 regresiones HTTP, runtime repetido. Sin entrada pública, no ejecuta migraciones ni configura credenciales. Pendientes ejercicio loopback integrado, PHP 8.5/DB, hosting y aprobación.


El panel conserva indexOptIn vigente, ofrece enlace de vista de invitado sin código sólo mientras hay revisión publicada y derecho, y limpia metadatos/enlace además de tokens ante denegación o salida. Se invalidan lecturas de archivo tras pagehide y no se vuelve a revelar un código ocultado durante recarga fallida. 38 checks PHP y recorrido Chromium 320px actualizado aprobados; sin hosting/DB real.


## RSVP de invitación familiar

PdoGuestRsvp lee y actualiza únicamente la invitación resuelta por sesión canjeada INVITE_ONLY del mismo workspace/evento, con dueño activo y verificado, derecho y revisión vigentes, scope/versión/expiry y revocación actuales. Lock de evento antes del snapshot, lock de grant e invitación, CAS decimal, cupo y no-op; cambio real genera intención outbox al dueño, sin SMTP ni identificadores de familia/destinatario elegidos por cliente. PRIVATE y PUBLIC no permiten RSVP en este flujo. 28 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, hashes cotejados. Sin SQL real ni concurrencia demostrada; falta transporte/UI. DT-005/006/042/057/058 abiertas.


### Transporte RSVP familiar

GET /guest-event-lab/{workspace}/{event}/rsvp devuelve capacity, confirmed, status, version decimal y CSRF de diez minutos ligado a cookie/evento; POST mismo endpoint exige JSON compacto exacto {version,status,confirmed}, X-Celebritte-CSRF, origen canónico y cuota por método. 404 uniforme para sesión ausente/no autorizada; 409 CAS, 400 cupo/formato, 429 cuota, 503 incertidumbre. Sin ID de familia/owner en cuerpo. Bootstrap sandbox ensambla el adaptador. 35 checks HTTP aislados, 28 PDO simulado, 47+48+22+1 regresiones HTTP/runtime aprobadas en PHP 8.4.24. Faltan UI y DB/HTTPS real.


### Formulario de RSVP del micrositio

Primer bloque RSVP expone consulta a demanda; el formulario sólo muestra cupo/estado/version/CSRF del grant familiar. Confirmar/rechazar/pendiente, validación de cupo, sin reintento automático; 409/403 recarga snapshot, 404 reconsulta publicación y descarta formulario. Cierre/pagehide invalida respuestas tardías. No hay datos RSVP en proyección pública. 1056 comprobaciones estructurales V8 de las 150 variantes y recorrido Chromium 320 px aislado de funciones/fieldset exactos con API simulada aprobados; no QA visual completo, SQL ni HTTPS real. UI requiere bloque RSVP; autorización backend es por grant familiar, no por presencia del bloque (decisión provisional de laboratorio).


## Mensajes y deseos de invitados: almacenamiento

PdoGuestInbox: lectura de evento live autorizado; sólo deseos aprobados/no archivados si share_wishes explícito (incluye evento público live, sin envío anónimo). Envío requiere sesión canjeada PRIVATE o INVITE_ONLY actual, con revalidación bajo lock de evento/grant. Tipo message o wish, texto literal UTF-8 de hasta 4000 bytes; nunca selecciona destinatario. Request ID 128 bits por grant y hash de payload, replay idéntico ALREADY_SUBMITTED; distinto CONFLICT; límite 20 recibos por grant y 1000 filas por evento. Inbox pendiente + recibo + intención de aviso al dueño atómicos, sin SMTP. 010 es borrador no aplicado; preservar recibos mientras grant usable, políticas de retención por aceptar. 24 checks PHP 8.4.24 E_ALL con PDO simulado, hashes exactos. Pendiente transporte/UI, concurrencia y SQL real.


### API paginada de bandeja invitada

GET /guest-event-lab/{workspace}/{event}/inbox (página 0) o /inbox/page/{1–9}; hasta 100 deseos aprobados, `page` y `hasMore`, `canSend`, CSRF sólo para sesión habilitada. Paginación por offset sobre orden estable created_at DESC/id DESC; cambios de moderación entre páginas pueden desplazar resultados. POST /inbox con JSON compacto UTF-8 {requestId,kind,body} y X-Celebritte-CSRF específico (no sirve para RSVP), cuota, límite 25 KB de transporte y 4000 bytes de texto. 200 SUBMITTED/ALREADY_SUBMITTED, 409 conflicto/límite, 404 denegado. 26 checks almacén y 37 checks HTTP PHP 8.4.24 E_ALL, regresiones de publicación aprobadas, sin DB/HTTPS real. Falta UI y retención.


### Formulario de mensajes y deseos

El primer bloque wishes permite consultar deseos aprobados y enviar texto cuando el servidor autoriza. Paginación 0–9, sin HTML activo ni IDs de remitente. Reintento explícito conserva requestId y cuerpo en memoria de pestaña; no hay reenvío automático. Ante recarga fallida se retiran deseos anteriores; al cerrar o salir se descarta el snapshot. Cambio de pantalla dentro de tarjeta/micrositio conserva intento incierto, recarga del documento o cierre lo pierde: no se garantiza dedupe entre pestañas o después de perder ese ID. 1056 checks estructurales V8, Chromium aislado a 320 px de RSVP y bandeja con API simulada aprobados; falta QA de vista completa y DB/HTTPS real.


### Decisiones provisionales y límites pendientes

RSVP familiar exige INVITE_ONLY y grant vinculado a invitación; PRIVATE no concede ese permiso. Mensajes/deseos requieren grant PRIVATE o INVITE_ONLY; PUBLIC sólo lee deseos aprobados si se habilitó share_wishes. UI muestra acciones cuando la revisión tiene bloques RSVP/wishes, pero backend no condiciona el permiso a presencia del bloque. Revisar este criterio comercial antes del lanzamiento. La cuota de 20 recibos es por grant y no por persona; no autoriza inferir identidad del portador. No eliminar recibos mientras el grant pueda reintentar; reemisión y purga requieren política de retención. Las cuotas globales/por IP son provisionales. La paginación por offset puede cambiar ante moderación concurrente; no garantiza snapshot entre solicitudes. Nunca exponer contenido privado por caché, SEO o notificaciones.


## Incremento — agenda y lista de deseos de invitados

Agenda y wishlist dinámicas de invitado: GET /guest-event-lab/{workspace}/{event}/details, sólo lectura, no-store, cuota GET existente y snapshot repeatable-read con derecho vigente y grant cuando la visibilidad lo exige. Se consultan únicamente filas guests del mismo evento; en evento PUBLIC son visibles a visitantes públicos. Proyección sin IDs, versiones, actores ni prioridades; máximo 500 filas por colección, fechas UTC, enlaces HTTPS sin credenciales, sin reserva ni compra. Botones de consulta en bloques agenda/gifts, texto literal, se descarta el resultado al recargar o cambiar vista. No se cambia DDL ni entrada pública. Renderer generado y 1056 comprobaciones estructurales V8 con DOM doble aprobadas; casos PDO/router nuevos aún no ejecutados en PHP. Falta MariaDB/8.5, navegador integral, traducciones y aceptación de política comercial; DT-005/006/057/059 abiertas.


## Recuperación manual de identificador de envío

El formulario emite un ID de reintento aleatorio de 128 bits antes de enviar. El invitado puede guardarlo manualmente y, con la misma credencial, volver a ingresar ese ID, tipo y texto exacto después de cerrar/reabrir. El servidor conserva la comprobación de hash e idempotencia por grant: mismo ID y contenido es replay, mismo ID y contenido distinto es conflicto si existe recibo. No guarda mensaje, hash ni código en almacenamiento local, no usa URL y no concede acceso; no es un sistema de recuperación automática. ID inválido bloquea POST, el campo queda de sólo lectura durante un envío incierto, éxito/descartar renuevan el ID. Regresión Chromium ampliada, aún no ejecutada. Renderer regenerado, compilación y 1056 checks estructurales V8 aprobados (regresión repetida, no sumar). El test aislado de agenda/wishlist se completó en Node 22 con 13 checks aprobados sobre funciones copiadas del cliente, DOM/API dobles y URL nativa; se añade al runner integral. Pendientes navegador integral, recuperación automática segura y SQL real; sin cierre de DT ni activación pública.


## Guardado directo del Studio privado

Ruta de laboratorio `/owner-studio-lab/{workspace}/{event}` con shell fijo, cookie owner presente y API de borrador existente que revalida sesión, workspace y evento. El piloto offline conserva connect-src none; únicamente el shell privado habilita same-origin y fotos locales data: para preview. Carga explícita, guardado sin fotografías de hasta 2 MiB, CSRF fresco, CAS decimal sin pérdida de precisión, sin publicación automática. Conflicto o respuesta incierta exige recargar; edición posterior a POST se conserva; no se habilita recuperación local en el shell autenticado para evitar mezcla de cuentas. En pagehide se elimina la vista y se invalida lectura; BFCache recarga. 13 comprobaciones V8 con DOM/API dobles aprobadas, compilación de ambos scripts y renderer invitado idéntico. Pruebas PHP de montaje ampliadas, aún sin ejecutar; pendiente navegador real, SQL/8.5, media y cuota/retención. DT-004/006/010/032/041 abiertas. Entrada pública 503 intacta.


## Historial y restauración de revisiones privadas

GET history devuelve hasta 100 revisiones del evento, sólo metadatos (ID, fecha UTC, bytes y marcas de borrador/publicación); POST restore exige CSRF de Studio, versión CAS y una revisión del mismo evento con hash y JSON canónico revalidados. Mueve únicamente el puntero de borrador, incrementa versión sin copiar payload y sin modificar publicación, permisos ni cuotas; no elimina revisiones. Integrado al Studio con consulta explícita, confirmación, edición local intacta y recarga obligatoria antes de guardar. 21 comprobaciones V8 (13 de transporte previas + 8 nuevas de historial) aprobadas con dobles; compilación JS y renderer invitado sin deriva. Cuatro casos PDO adicionales preparados no ejecutados. Sin migración, retención destructiva, navegador real, SQL/8.5 ni cierre de DT. Entrada pública bloqueada.


## Fotografías persistidas y publicadas (laboratorio)

Studio convierte una copia de las fotos locales a PNG RGB/RGBA mediante canvas, limita resolución y tamaño y conserva la edición original. El servidor normaliza PNG al guardar, elimina metadatos, valida hasta 4.194.304 píxeles agregados y 2 MiB de JSON; la lectura revalida el formato canónico sin recomprimir. El modelo invitado incluye media únicamente desde la revisión publicada y autorizada, no desde el borrador, con encuadre de portada y fotos de secciones. CSP permite sólo data: para imágenes del editor y vista invitado. JPEG/WebP se convierten en el editor; el API no acepta directamente esos formatos, ni animación, URLs o SVG aportado. La apariencia de color/resolución puede cambiar; no hay galería externa ni almacenamiento independiente. Las 25 pruebas PHP del codec previo fueron ejecutadas; casos PHP de integración preparados sin ejecutar. Regresión V8 21 checks Studio y 1056 renderer sin fotos aprobados, no prueban la conversión real con canvas ni el render con fotos. Pendientes pruebas integrales, carga, retención, cuarentena, 8.5/SQL y aceptación artística. DT-010/032/041 abiertas. Sin activación pública.


## SSR público por slug (laboratorio)

GET /public-event-lab/{perfil}/{evento} resuelve slugs, propietario activo/verificado, derecho vigente, visibilidad PUBLIC, puntero y payload dentro del mismo snapshot. Perfil público opt-in sigue independiente de la visibilidad del evento; privados/no live devuelven 404 y no se resuelve cookie. Cuota por IP/global y hash de ruta antes de SQL. HTML semántico sin JavaScript, paleta validada, texto escapado y PNG normalizado; enlace a vista interactiva con arte completo y RSVP. Metadata ShareMetadata con canonical de contrato /perfil/evento, título/description OG/Twitter, sin imagen social hasta contar con asset aprobado. Sandbox siempre noindex/no-store, CSP sin scripts, canonical definitivo todavía no montado. 12 comprobaciones PHP 8.4.24 E_ALL del renderer con doble de metadata aprobadas y lint; SHA Git local 9aed67e9013d2b7fce9fc65656a00c942d3ca595. Suite real de metadata/SSR y rutas SQL nuevas preparadas, sin ejecutar. Pendiente fidelidad artística SSR, aceptación MariaDB/HTTP, rutas definitivas, sitemap y CMS. No se activa producción ni se cierra deuda.

## Agenda invitada: instantes UTC canónicos

El renderer invitado exige exactamente YYYY-MM-DDTHH:mm:ssZ, año 0001–9999 y roundtrip ISO idéntico. Rechaza días inexistentes, 24:00, año cero, sufijos o fracciones; no acepta normalizaciones permisivas de Date.parse. Si una fila viola contrato se rechaza el conjunto de agenda mostrado. El backend sigue siendo autoridad de permisos y datos. Vista generada desde el mismo cliente y regresión Node con 22 checks (DOM/API dobles); montaje SQL/HTTP/navegador real pendiente.

## Sitemap, URL canónica y QR

La URL de evento procede del perfil y slug válidos en el mismo ámbito; `PublicEventUrl` no concede permiso. `PdoPublicSitemap` sólo emite destinos indexables tras `Policy::mayIndex` con propietario activo, derecho vigente y revisión, y comprueba vencimiento al finalizar. No consulta contenido de borradores; sólo devuelve URL, en snapshot de sólo lectura sin caché persistente. Sandbox vacío y política global false por defecto; no hay endpoint público. QR de tarjeta pública contiene la misma URL, no un token. El destino debe reautorizar cada consulta aunque un QR antiguo siga impreso. Pendiente DB/HTTP real, revocación concurrente y QA física.

## Tarjeta/QR públicos y agenda ICS de invitados

GET /public-event-lab/{profile}/{event}/card/{digital-portrait|digital-square|print-landscape|print-portrait|print-postcard} y GET /public-event-lab/{profile}/{event}/qr.png: sólo lectura pública live con revisión validada y metadata de la URL canónica solicitada, cuota y noindex; cookies no amplían autorización. QR PNG con nombre fijo; tarjeta HTML muestra advertencia de laboratorio. Sin rutas comerciales montadas. GET /guest-event-lab/{workspace}/{event}/agenda.ics: misma autorización que details (sesión invitada válida cuando corresponde), transacción de sólo lectura, consulta únicamente organizer_schedule del ámbito y visibility=guests; 404 sin permiso o actividades, 429 cuota, 503 error/commit no confirmado. ICS UTC, UID derivado, folding 75 octetos, no-store/noindex, nombre fijo. No es feed ni concede permiso. La integridad de revisión de lector público y sitemap se centraliza en PdoPublishedRevision. Persisten gates de SQL real, HTTP, navegador y aceptación de exportación.

## Incremento — expiración final de lectura

PdoPublicationSnapshot::clock consulta UNIX_TIMESTAMP dentro de la transacción. stillReadable rechaza reloj inválido/regresivo, derecho vencido (límite exclusivo) y concesión expirada según Policy. Los lectores de revisión por ID/slug y detalles de invitados (JSON/ICS) vuelven a comprobar antes de entregar; las tarjetas/QR reutilizan el lector público. Sitemap comprueba reloj final respecto de cada candidato elegible. No sustituye snapshot por bloqueo global, ni prueba cambios concurrentes posteriores. El índice fijo y los shards no alteran permisos ni se montan en producción.

## Tarjetas artísticas de laboratorio

/card/artwork y /card/artwork-print bajo el mismo lector público por slug. Reautorizar cada petición; no usar grant, cookie o borrador. Proyección mínima de tarjeta, QR local sólo canónico, CSP sin conexión, no-store/noindex. Nunca montar shell directamente en webroot. URL canónica todavía no activa y no hay entrega privada. [86](86-tarjetas-arte-publicado.md).

## Extensión 2026-12-14

PublicEventRouter añade artwork-portrait y artwork-square, con el mismo contrato PUBLIC. La tarjeta de invitados privada se sirve desde /guest-event-lab/{workspace}/{event}/card/artwork con sesión de invitado, PRIVATE/INVITE_ONLY, grant y snapshot vigentes; el backend ordinario no se usa como fallback. El indicador privateArtwork de la lectura de invitado habilita el enlace, no una autorización reutilizable. CLI offline admite proyección pública por defecto y privada digital con opt-in explícito; no otorga derecho de publicación. Los endpoints opcionales requieren una segunda lectura autorizada tras render, comparan ámbito/evento/revisión/política/hash, rechazan revocación o cambios, sin fallback público en privado. El backend autorizado, no el proceso ni el ID de retorno, decide acceso. Queda pendiente la carrera posterior a la última lectura.

Ver [87](87-exportacion-arte-y-tarjeta-privada.md).

## Entrega explícita de invitación

PdoGuestAccess reconsulta propietario y reloj tras locks en emisión/canje; vencimiento exclusivo. El enlace manual de fragmento se limpia sin canje automático. Ruta /deliver de propietario opcional exige grant exacto no consumido, reserva, cuota y segunda autorización; nunca concede acceso nuevo ni sustituye Policy. No incluir credencial en correo como query/fragmento, sólo código separado. [88](88-entrega-invitaciones.md).

## Horario principal publicado — opt-in separado

La publicación del Studio no publica 018 automáticamente. La selección 027 exige política, revisión publicada, revisión horaria actual y versión de selección exactas. La selección queda obsoleta si cambia política/revisión; editar el horario privado no modifica el compartido. Retirar conserva secuencia y puede efectuarse sin derecho activo con sesión propietaria vigente. Las lecturas públicas y privadas preservan las condiciones de autorización del evento. No se cambia policy_version por seleccionar horario; la revocación de fecha no revoca el resto del evento. [89](89-calendario-publicado.md).

## Panel móvil

Panel laboratorio de publicación: columnas minmax(0,1fr), controles y leyendas limitados al ancho disponible y texto largo envolvente, sin ocultar desbordamiento global. CI 49459471308 detectó ancho superior a 320px; se mantiene la comprobación original y el resto del recorrido de publicación, credenciales y revocación. Corrección CSS pendiente de nueva aceptación Chromium, sin cambio de autorización, endpoints ni payload.

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

guest-db-lab.php: 158 aserciones en SQL real, incluidas concesión, revocación, política, aislamiento, RSVP, agenda/wishlist y recibos. La publicación fixture no acredita validación de arte publicado ni HTTP real. RSVP y buzón de invitados vuelven a consultar reloj SQL inmediatamente antes de retornar datos protegidos o confirmar la transacción; límite mínimo entre derecho, concesión y sesión. Si vence, rollback incluso después de escrituras de RSVP/outbox o mensaje/recibo/outbox; si retrocede reloj, error cerrado. Ocho casos adicionales con PDO guionado; job SQL incluye ambas suites focalizadas. El recorrido SQL normal de invitados pasa en b5dd1b3; no prueba simultaneidad real durante expiración.

## Evidencia integrada — 2026-12-15

PdoEventPublication revalida dueño/sesión y plazo de derecho tras mutar, antes de commit; DENIED/RIGHT_REQUIRED revierten publicación, puntero y política. Retirar sigue permitido sin derecho. 21 checks focalizados PASS en 49562815650, cuatro nuevos. Lab publication-admin 214: proyecto real, revisión pública anterior a draft, restauración, CAS, lectura privada tras canje, revocación e invalidación de sesión por cambio de política, QR/arte, suspensión/reactivación. Montaje HTTP usa request sintético y DB real, no TLS real. Cuenta pública SELECT por columna en a5e8005: 25/25 aserciones PASS en 49563612122; no garantiza aislamiento de filas, no habilita rutas comerciales.

## Montaje público de sólo lectura — 2026-12-15

PublicationLabEntry::dispatch acepta factory pública separada opcional. Con ella la ruta pública no inicializa writer ni cae a la conexión anterior en caso de fallo; assemblePublic difiere obtención de PDO y auditoría exacta de grants hasta que PublicEventRouter valida solicitud y pasa cuota. CI 49583844897: 37 lector SQL, 70 montaje (incluye rechazo de cuota antes de conexión y error sin fallback). La cuenta sólo soporta lectura pública sin timing, no invitados o escritura; no RLS. La cuarentena de copia restaurada retira punteros y opt-in para evitar reexposición histórica; no habilita la publicación comercial.

### Avance de seguridad — 2026-12-16

PublicationLabEntry acepta un guestFactory separado: sin fallback al propietario ante error. PublicationLabBootstrap::assembleGuestRestricted monta cinco PDO auditados, sin correo/consentimiento opcional ni fecha principal compartida en esta variante. Las rutas básicas conservan su autorización y proyección existentes.
