# 02 — Arquitectura y datos

## 2026-12-16 — montaje privado común

El punto de composición privado común sólo acepta factories por capacidades declaradas, conserva routers de validación y transportes separados y mantiene la entrada pública 503. La selección por URI no habilita servicios ni configura credenciales; el operador sigue necesitando configuración por capacidad y aceptación de infraestructura. Ver [92](92-montaje-privado-comun.md).

## 2026-12-16 — actualización de integración

Montaje privado: usar `PublicationLabEntry::dispatchRestricted` y `BillingLabEntry::dispatchRestricted` con factories por superficie; una capacidad ausente no puede usar el montaje amplio de fixtures. `PdoSchemaSecurity::columnRoles` valida principales y conexiones distintos, mismo servidor MariaDB y esquema antes del montaje compuesto. Mantener `public/index.php` cerrado hasta gates; no confundir separación de grants con RLS.


## 2026-12-16 — separación del organizador

La frontera del organizador se divide en lector de snapshots, escritor RSVP/outbox, editor de contenido y gestión de eventos; cada conexión tiene contrato exacto de permisos. Las conexiones del barrido Remember se separan en materializador, cola y cursor. La separación de credenciales no reemplaza los predicados de tenancy ni los locks de aplicación.

Hostinger compartido confirmado como destino; verificar plan y capacidades reales. Propuesta monolito modular PHP 8.5/MariaDB, Composer, web comercial SSR, Studio TypeScript/React compilado, renderer común, CSS tokens, SVG/Web Animations con reduced-motion. Jobs persistentes MariaDB + cron acotado (no procesos residentes obligatorios). Media abstracta local privada fuera de webroot o S3 compatible; CDN sólo recursos públicos. Entornos y credenciales separados; no VPS adicional supuesto.

Módulos Identity, Tenancy, Profiles, Events, Studio, Catalog, Media, Billing, Publication, Guests, RSVP, Remember, Calendar, LookBook, Soundtrack, SeatMap, Pass, Memories, GiftBox, LiveParty, CMS/SEO, Admin, Audit, Support. Contratos tipados, eventos internos, outbox transaccional, flags y config versionadas; checkout desacoplado del renderer.

## Modelo conceptual, no DDL
| Entidades | Campos y restricciones |
|---|---|
| users, identities, sessions, recovery_codes | ID opaco, email normalizado único según política, estado, verificación, Argon2id, MFA, revocación; OAuth issuer+subject único |
| workspaces, memberships | workspace/user únicos, rol/estado, workspace personal inicial |
| profiles, reserved_slugs, slug_history | owner, slug único, visibilidad, opt-in |
| events, event_members, event_slugs | workspace, owner, slug único por perfil, lifecycle, visibility, tz IANA, fecha UTC, policy_version |
| event_drafts, event_revisions, publications | JSON validado, schema_version, revisión inmutable, hash, CAS y puntero publicado |
| templates, template_versions, asset_licenses, fonts | catálogo, licencia, temática, demo versionada, migración no destructiva |
| media_objects, media_grants | workspace/event, clave opaca, MIME, hash, bytes, scan_status, retención |
| guests, guest_groups, invitations, access_grants, rsvps | event, cupos, token hash, expiry, revoke, consentimiento, RSVP atómico |
| plans, plan_versions, price_versions, add_ons, coupons | moneda, unidades menores enteras, vigencia, límites, snapshot, consumo atómico |
| orders, order_items, provider_payments, refunds, entitlements | evento, referencia única, quote inmutable, idempotencia, provider ID único, ledger, expiración |
| webhook_inbox, outbox, jobs | proveedor/dedupe, payload mínimo, leases, attempts, next_run, terminal |
| reminder_rules, reminder_occurrences, mail_deliveries, suppressions | evento, destinatario, consentimiento, tz, versión, dedupe, bounce/baja |
| venues, calendar_items, tracks, song_votes, looks | event scope, licencia/origen, visibilidad y límites |
| seats, checkins, galleries, uploads, gift_links | event scope, unicidad, moderación, tokens y cuotas |
| cms_pages, seo_metadata, redirects, sitemaps | locale, slug, revisión, canonical, indexabilidad, publicación, autoría |
| admin_roles, audit_events, security_events, support_cases | actor, acción, objetivo, correlación, diff redactado, fecha y control acceso |

FK/unique e índices tenant/event; FK compuesta en relaciones sensibles; consultas parametrizadas. IDs opacos no son autorización. No almacenar tarjeta/CVV. Moneda y límites del servidor; tablas de i18n y disponibilidad por país según ADR futuro.

## Estados
Lifecycle DRAFT/PUBLISHED/UNPUBLISHED/ARCHIVED/SUSPENDED. Visibility PUBLIC/PRIVATE/INVITE_ONLY. Indexación opt-out; exige live+PUBLIC+opt-in+política. Billing DRAFT_ORDER/PENDING/APPROVED/REJECTED/CANCELLED/EXPIRED/REFUNDED/CHARGEBACK/REVIEW. DRAFT_ORDER sólo local; un futuro despacho debe confirmar PENDING durable antes de contactar al proveedor. Entitlement ACTIVE/EXPIRED/REVOKED/REVIEW.
Publicación y privacidad independientes; revisión publicada + derecho activo + permiso para invitados. Transacciones, locks o CAS. Jobs revalidan derecho/estado/consentimiento.

## API orientativa
/api/v1/events, /events/{id}/draft, /preview, /publish, /unpublish, /visibility, /guests, /invites, /rsvp, /media, /orders, /billing/webhooks/mercadopago, /admin/plans, /admin/prices, /admin/users, /admin/audit. POST/PATCH/DELETE para mutaciones, CSRF en cookie, JSON validado, errores sin trazas, paginación y límites. Webhook autenticación propia. OpenAPI y ADR al implementar.

Estado vigente: ver [70](70-estado-vigente.md). PHP 8.5.x obligatorio; evidencia aislada en PHP 8.4.24 no certifica el runtime. El núcleo de publicación mantiene snapshots verificados y actuales; el checkout experimental usa el borrador 005 sin aplicar.

## Actualización 0.4.0
DDL inicial en database/migrations/001_identity_tenancy.sql: users, identities, workspaces, memberships, profiles, events, event_members, sessions, identity_tokens. Identificadores binarios, digest binario y FK compuestas en membresías/eventos. No hay repositorios PDO, transacciones de alta, enforcement de estados, migrador ni conexión ejecutada. El modelo conceptual permanece como objetivo; tablas faltantes se incorporan con migraciones separadas.

## Actualización 0.5.0
src/Infrastructure/DatabaseConfig.php valida JSON externo y construye PDO MySQL local (utf8mb4, UTC, modo estricto, prepared nativos, no multi-statements ni persistencia). MigrationPlan inventaría SQL consecutivos y compara prefijo de ledger APPLIED y SHA-256. No hay ledger persistente ni ejecutor. Probe CLI SELECT 1 no valida schema. No PDO MySQL disponible en laboratorio; integración pendiente.

## Actualización 0.6.0
MigrationRunner y MigrationBackend separan orquestación de persistencia. PdoMigrationBackend experimental usa GET_LOCK por esquema, autocommit y ledger celebritte_schema_ledger con nombre, sha256, estado y timestamps UTC. Sólo 001 soportada; .gitattributes fija LF. Nueve tablas de dominio y una de ledger previstas, ninguna creada en DB real. Validación estructural pendiente.

## Actualización 0.7.0
Nuevos RegistrationStore/Registration y PdoRegistrationStore, EmailKey y OwnerDraftAccess. Adaptador experimental inserta users/workspaces/memberships/profiles en transacción propia, IDs aleatorios de 16 bytes convertidos desde hex, email_verified_at NULL, OWNER activo y public_opt_in=0. 001 permanece inmutable; no nuevos DDL. No hay lookup, endpoints, sessions, outbox o repositorio de eventos; la política de borrador consume un snapshot confiable, no consulta DB. Ver 19.

## Actualización 0.8.0
EmailVerificationStore/EmailVerification y PdoEmailVerificationStore experimental utilizan users e identity_tokens de 001 sin DDL nuevo. Emisión revoca pendientes e inserta digest; consumo resuelve cuenta, bloquea fila de usuario y reclama token condicionalmente, actualiza email_verified_at y revoca restantes, todo en transacción propia. No outbox ni transporte; todavía no hay integración de alta automática.

## Actualización 0.9.0
PasswordSession usa puerto PasswordSessionStore y adaptador PDO experimental sobre users/sessions de 001. Candidato activo/verificado, verificación fuera de transacción, revalidación bajo lock y nueva sesión digest BINARY(32), TTL 12 h. Lectura join estado/expiración/revocación; logout UPDATE condicional. Autocommit requerido y conexión independiente. Sin DDL nuevo; no idle timeout ni revocación global; ver 21.

## Actualización 0.10.0
PasswordResetStore/PasswordReset y PdoPasswordResetStore experimental usan users, identity_tokens y sessions de 001 sin DDL nuevo. Token RESET_PASSWORD de 30 min UTC; lock de usuario, consumo condicional, cambio de hash y revocación de sesiones y tokens restantes en transacción propia. No outbox ni transporte; ver 22.

## Actualización 0.11.0
Nuevo módulo Sharing: ShareMetadata consume snapshots confiables y genera head; InvitationCard renderiza fragmentos HTML y usa QrPngEncoder; LocalQrEncoder adaptador opcional Endroid 6.x/GD no instalado; CalendarInvitation genera ICS y enlaces/fragmento email. Sin DDL nuevo. Futura persistencia versionada de metadatos por perfil/revisión de evento, imagen aprobada y dimensiones, preferencia de indexación, card design y evento/UID/sequence/fecha UTC/zona IANA. Routes /media/share/{perfil}[/{evento}]/{asset}.jpg y /{perfil}/{evento}/calendar.ics son contratos, no rutas activas. Exigir autorización y revalidación en HTTP, exportación, jobs y media; no usar snapshot del cliente.

## Actualización 0.12.0
Módulo Security: AuthThrottle genera reglas ordenadas global/IP/cuenta mediante HMAC; FixedWindow transición pura; FileRateLimitStore usa archivo JSON local preaprovisionado, flock sobre lock estable, escritura temporal/fsync/rename. No nueva migración ni servicio externo; un único host/sistema de archivos local compartido por workers, no arquitectura multi-host. Bootstrap debe configurar clave privada, ruta segura y reloj; router deberá invocar gate antes de operaciones de identidad. Ver 24.

## Actualización 0.13.0
Nuevo helper Security/SessionTransport.php, sin dependencias DB: generación/parsing estricto de cookies, binding anónimo y firma/verificación CSRF por acción, reloj y origen fijo. El router deberá aplicar HTTPS, método, cabeceras no ambiguas, no-store, validación de formulario, gate, autenticación y autorización; generar headers separados y no usar el helper como sesión o middleware autónomo. Sin DDL. Ver 25.

## Actualización 0.14.0
IdentityGateway une SessionTransport, AuthThrottle y PasswordSession; devuelve IdentityResult (status y cookies privadas para transporte), no llama header()/HTTP. Caller debe verificar HTTPS/peer/headers y reloj; backend de sesión y cuota son puertos ya existentes. Sin DDL nuevo. Ver 26.

## Actualización 0.15.0
Nuevo módulo Http: IdentityPost parsea contexto de servidor y cuerpo acotado de dos rutas POST, construye solicitud privada y define dispatch a IdentityGateway. No lee php://input ni emite respuesta por sí mismo, sin front controller. Modo directo HTTPS exclusivamente. Ver 27.

## Actualización 0.16.0
IdentityHttp recibe stream de entrada confiable y contexto de servidor, limita lectura, parsea y ejecuta IdentityGateway. IdentityResponse describe status y lista ordenada de pares de cabeceras, preservando Set-Cookie múltiples; no usa header() ni front controller. No nuevos datos o migraciones. Ver 28.

## Actualización 0.17.0
IdentityForm es descriptor GET con status, headers y cuerpo HTML; reutiliza SessionTransport y rutas de IdentityPost. No accede a DB, no emite headers ni invoca gateway en GET. El POST existente conserva cuota, CSRF y persistencia. Front controller futuro seleccionará GET/POST, idioma confiable y respuesta. Sin DDL. Ver 29.

## Actualización 0.18.0
IdentityRouter coordina IdentityForm (GET) e IdentityHttp (POST) en IdentityWire; IdentityEmitter es adaptador terminal SAPI, no front controller. No abre conexión DB ni carga secretos. Los tests de contrato usan dobles aislados y smoke local separado. Ver 30.

## Actualización 0.19.0
Nuevo módulo Event/GoalProgress puro. Propuesta de datos futuros scoped por workspace/evento: RSVP y personas, mensajes/deseos, estado de lectura/moderación, agenda, goals/ajustes versionados, wishlist y outbox de notificación. No modificar DDL 001 ni crear tablas hasta migración revisada. Persistir moneda y unidades menores, no floats; separar completamente de órdenes y conciliación MP. Rutas privadas /app/eventos/{id} y subrutas requieren actor, membresía y capacidad. Ver 31.

## Actualización 0.20.0
IdentityConfig carga layout privado fijo; IdentityBootstrap::production conecta DatabaseConfig y PdoPasswordSessionStore, assemble compone SessionTransport/AuthThrottle/FileRateLimitStore/PasswordSession/IdentityGateway/IdentityHttp/IdentityRouter. No autoload, entrypoint, migración ni emisión. Assembly sólo lint en esta versión. Ver 32.

## Actualización 0.21.0
src/identity-runtime.php carga 16 archivos de declaraciones de identidad mediante require_once y orden fijo. No autoload genérico, no IO de secretos ni dispatch al incluir. IdentityBootstrap::assemble ejecutado con store de sesión simulado y resto real. Router protege debug y serialización; production sigue con PDO dedicado y sin fallback. Ver 33.

## Actualización 0.22.0
Smoke de integración utiliza src/identity-runtime.php, IdentityConfig y IdentityBootstrap::assemble, recibe HTTP real de loopback y emite por IdentityEmitter. Sólo TLS y persistencia de sesiones se simulan; fixture aislado de runtime. Sin nuevas rutas, DDL o dependencias de producción. Ver 34.

## Actualización 0.23.0
IdentityProvisioner es operación offline separada de IdentityBootstrap, ejecutada por scripts/identity-provision.php. Crea layout fijo nuevo y valida mediante IdentityConfig; no conecta DB ni se carga en runtime. No hay DDL nuevo ni front controller.

## Actualización 0.24.0
public/index.php es punto de entrada aislado y bloqueado; no requiere runtime ni DB. public/.htaccess candidata para enviar rutas a index.php. ReleaseLayout y CLI comprueban inventario y coincidencia con fuente, sin instalar archivos. La raíz pública puede ser app/public o copia disjunta, nunca app completo. Ver 36.

## Actualización 0.25.0
IdentityEntry se sitúa antes de IdentityRouter y del factory de producción. No se conecta al index bloqueado ni modifica ReleaseLayout. Pruebas de contrato con dobles.

## Actualización 0.26.0
SchemaTopology compara metadatos de tablas y claves con el contrato fijo 001 más ledger. PdoSchemaTopology obtiene filas mediante SELECT estáticos a information_schema. CLI separado del migrador y runtime. No DDL ni cambio de arquitectura comercial; ver 38.

## Actualización 0.27.0
SchemaColumns y PdoSchemaColumns complementan SchemaTopology mediante contrato fijo de 55 columnas e índices secundarios y SELECT de information_schema. CLI combina ambas auditorías sin DDL/DML, separado de runtime y migrador. Ver 39.

## Actualización 0.28.0
SchemaIntegrity/PdoSchemaIntegrity complementan topología y columnas con CHECK y ledger. CLI independiente combina los tres auditores sin DDL/DML; no pertenece al runtime. Ver 40.

## Actualización 0.29.0
SchemaSecurity y PdoSchemaSecurity implementan un contrato independiente de auditoría de objetos y grants de login/logout, con dos conexiones dedicadas. El runtime no los invoca y los auditores de estructura previos permanecen separados. Ver 41.

## Actualización 0.30.0
MariaDbLab contiene barreras puras y scripts/mariadb-lab.php orquesta migración inicial y ejercicio separado con cuentas de fixture y login. Fuera del runtime; opera sólo en esquema desechable autorizado, conserva filas sintéticas, no activa HTTP. Ver 42.

## Actualización 0.31.0
Studio piloto aislado en studio/pilot.html (HTML/CSS/JS nativo autocontenido, estado versionado schemaVersion 1 en memoria, render con DOM y registro fijo de tipos). No reemplaza decisión de arquitectura del Studio React/TS y SSR productivo; extraer modelo, renderer y validación compartida al evolucionar. Catálogo plan JSON separado de public/; sin DB ni rutas. Ver 43.

## Actualización 0.32.0
Refinamiento CSS de cuatro composiciones y SVG fijo por DOM en dos, estado ornament visible/oculto y etiquetas accesibles. No cambia arquitectura productiva ni persistencia. Mantener renderer y edición desacoplados de recursos artísticos.

## Actualización 0.33.0
Inventario schemaVersion 2 con briefs y estados separados; no modifica arquitectura productiva ni persistencia.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. Estado de navegación transitorio, fuera del JSON; no modifica renderer productivo.


## Actualización 0.38.0
Observador local al preview; desconexión al reconstruir, sin persistencia del observador. Se conserva la tarjeta de 0.37.0. Transiciones de Studio locales; sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
HTML independiente, enlace desde Studio; pendiente integración con renderer declarativo. Ver 47. QA de demo aislada, no del subsistema productivo. NO-GO.


## Actualización 0.40.0
Manifest de catálogo separado del manifest de fuentes instaladas, CSS bajo demanda de mismo origen sólo en preview generado; modelo de producción pendiente. Ver 48. No se descargaron paquetes ni se ejecutaron pruebas de navegador/PHP. NO-GO.


## Actualización 0.41.0
Componente RGB común; historial separado del estado de evento. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. El estado local incorpora cinco campos de foto; export JSON los incluye, sin persistencia productiva.


## Actualización 0.43.0
HSV para interfaz; RGB HEX canónico en estado y exportación. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
Capas compartidas por tarjeta y micrositio en estado local; renderer productivo pendiente. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Dos campos locales adicionales, artSize y artOpacity; sin migraciones ni almacenamiento productivo.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. Se amplía la fábrica de láminas a once estilos; se conserva el atlas botánico independiente y los campos de estado anteriores.


## Actualización 0.47.0
Overrides locales por ID compartidos por tarjeta y micrositio; renderer productivo pendiente. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Estado plateObjects separado por estilo e identificador estable; overrides locales, sin migración ni persistencia productiva.


## Actualización 0.49.0
Borrador de gesto en DOM, estado confirmado una vez por gesto, selección efímera. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Borrador DOM con pivote SVG local y estado confirmado una vez por gesto. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
Overlays hermanos del objeto, pivote CSS y overrides compartidos; estado confirmado por gesto. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
Proyección SVG local y candidatos congelados por gesto; guías fuera del estado exportable. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Umbral de gesto y nudge con offsets existentes; interfaz efímera. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
Intersección de límites, acción atómica, selección fuera del estado de evento. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
Estado por composición, grupos disjuntos y locks; selección efímera. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Borrador DOM y una operación atómica de offsets acotados. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.57.0 — duplicación experimental
Copias de SVG propio con IDs y overrides independientes, desplazamiento acotado, máximo 54 copias por estilo, historial atómico y estado compartido tarjeta/micrositio. Excluye bloqueados. No clona grupos como entidad ni permite eliminar copias individualmente aún. Prueba lógica preparada; ejecución, integración y QA real pendientes. Sin nuevas plantillas ni aprobaciones. NO-GO.


## Actualización 0.58.0 — eliminación de copias
Elimina únicamente copias visibles desbloqueadas seleccionadas; conserva originales, limpia overrides y referencias a grupos, disuelve grupos de menos de dos miembros y registra una operación de historial. Sin eliminación de originales ni copias ocultas desde capas. Prueba lógica preparada; ejecución y navegador pendientes. NO-GO.


## Actualización 0.59.0 — escala grupal experimental
Botones ±10% sobre selección visible desbloqueada dentro de un único SVG. Escala uniforme y desplazamiento de pivotes alrededor de su media; se rechaza toda operación fuera de límites, con redondeo entero. Una entrada de historial. No cruza atlas, no hay tiradores grupales ni rotación grupal. Prueba lógica preparada, ejecución y QA navegador pendientes. NO-GO.


## Actualización 0.60.0 — rotación grupal experimental
Botones ±15° en una selección visible desbloqueada de un único SVG; pivote medio, inversión angular en atlas reflejado, rechazo conjunto de límites y una entrada de historial. Conserva escala, duplicación y borrado. No hay tiradores, transformación entre atlas ni imán grupal. Prueba lógica preparada; ejecución integral pendiente. NO-GO.


## Actualización 0.61.0 — alineación y distribución experimental
Alineación por pivotes X/Y y distribución equidistante de pivotes X/Y (mínimo tres miembros), en un único SVG, selección visible desbloqueada, rechazo atómico fuera de límites, historial único. No equivale a distribución por huecos entre bordes ni alineación entre atlas. Rotación y escala grupal por botones conservadas. Pruebas preparadas, no ejecutadas; sin nuevas bases ni aprobación comercial. NO-GO.


## Actualización 0.62.0 — imán grupal y runner
Arrastre conjunto con guías de bordes/centros de la unión de selección en un único SVG; excluye miembros seleccionados de candidatos, tolerancia previa de seis píxeles CSS, límites comunes, Alt libre y limpieza al cancelar. Entre atlas sigue libre. Runner separado scripts/test-studio.sh para sintaxis y seis suites lógicas; --browser ejecuta suites restantes. Preparado, no ejecutado en este entorno. Sin nuevas bases ni aprobaciones. NO-GO.


## Avance backend v0.62.0 — resumen RSVP
RsvpSummary calcula invitaciones, cupos/personas invitadas, confirmadas, rechazadas y pendientes desde snapshots previamente autorizados. Rechaza duplicados y datos inconsistentes; límite provisional un millón de personas. Confirmación final libera acompañantes no confirmados, contabilizados como rechazados. Núcleo puro sin persistencia, permisos, endpoint ni outbox. Lint y 15 comprobaciones ejecutadas localmente con PHP 8.4.24 sobre el código de este componente (ruta de require adaptada al laboratorio). DT-057/058/059 permanecen abiertas. QA integral, 38 bases y aprobación artística pendientes. NO-GO.


## Avance v0.62.0 — cronograma experimental
EventSchedule valida intervalos UTC canónicos, IDs únicos, visibilidad y títulos; ordena actividades y detecta solapamientos (intervalos semiabiertos), incluidos cruces de medianoche. Proyección de invitados omite privados y metadatos internos; no sustituye autorización. Límite provisional 500 actividades. Sin persistencia, CRUD HTTP, conversión IANA ni UI. 14 comprobaciones preparadas, no ejecutadas en esta intervención. DT-057/058/059 y gates de producción abiertos. NO-GO.

Nota de evidencia: la ejecución histórica de 15 pruebas RSVP requiere reproducción independiente; no se verificó en esta intervención.


## Avance v0.62.0 — lista de deseos
Wishlist valida y ordena regalos/experiencias, cantidad, prioridad, estado deseado/reservado/recibido, privacidad por defecto y enlaces HTTPS sin credenciales. Proyección explícita sin actor ni metadata interna. No realiza fetch, pagos, reservas, autorización, CRUD o persistencia. Límites provisionales: 500 ítems, 10000 unidades, prioridad 1–5. Lint PHP 8.4.24 y 20 comprobaciones locales aprobadas; verificar blobs publicados contra evidencia local. DT-057/058/059 siguen abiertas. QA integral, 38 bases y aprobación artística pendientes. NO-GO.


## QA de componentes del organizador — v0.62.0
PHP CLI 8.4.24: lint de seis archivos y 49 comprobaciones aprobadas (RSVP 15, cronograma 14, wishlist 20), ejecutadas sobre copias con SHA-1 de blob idéntico al remoto. No es una corrida integral. Sin DB, HTTP, SMTP, UI ni autorización integrada. DT-057/058/059 siguen abiertas; ningún gate de lanzamiento cerrado. NO-GO.


## Avance v0.62.0 — bandeja del organizador
GuestInbox separa mensajes privados y buenos deseos; valida UTF-8, estados, IDs, fecha y límites; ordena por fecha y cuenta no leídos no archivados. Sólo comparte deseos aprobados no archivados si el anfitrión habilita expresamente la vista; no expone remitente, ID interno ni estados privados. Texto sin escapar: el renderer deberá escapar según contexto. Máximos provisionales 1000 registros y 4000 bytes por mensaje. PHP 8.4.24: lint y 18 comprobaciones aisladas aprobadas. Sin CRUD, persistencia, permisos, moderación activa, SMTP ni UI. DT-057/058/059 abiertas, sin cierre de gates. NO-GO.


## Avance v0.62.0 — intención de notificación
NotificationIntent define una intención pura para confirmación/cambio RSVP, mensajes y deseos; clave SHA-256 estable por workspace, evento, ocurrencia, destinatario y tipo, independiente del idioma ES/EN/PT. Sin cuerpo privado, email ni token; IDs deben proceder de estado autorizado. No deduplica por sí mismo: falta restricción UNIQUE persistente, outbox atómico, revalidación de permisos, lease, retry y SMTP. Lint y 15 comprobaciones aisladas ejecutadas con PHP 8.4.24; DT-058 permanece abierta. NO-GO.


## Avance v0.62.0 — autorización del organizador
OrganizerAccess: política pura para propietario activo, verificado y miembro OWNER activo, con igualdad estricta de actor/propietario, workspace y evento, IDs hexadecimales de 32 caracteres y estados DRAFT/PUBLISHED/UNPUBLISHED. Deniega archivados, suspendidos y colaboradores hasta política específica. El snapshot debe provenir de servidor y resolverse bajo transacción; no es autorización HTTP ni prueba de aislamiento real. Lint y 18 comprobaciones ejecutadas con PHP 8.4.24 en laboratorio local; blobs pendientes de cotejo remoto. DT-004/032/057/058/059 abiertos. NO-GO.


## Avance v0.62.0 — composición del dashboard
OrganizerDashboard compone RSVP, progreso de asistencia, agenda, wishlist y bandeja mediante OrganizerAccess. Comprueba autorización antes de procesar datos y rechaza snapshots y filas con ámbito workspace/evento discordante o incompleto. Sólo modelo interno de lectura; el futuro store debe obtener el snapshot y la autorización coherentemente bajo transacción. No hay ruta HTTP, persistencia, interfaz, ni permiso de colaboradores. Lint y 20 comprobaciones ejecutadas en PHP 8.4.24 con componentes reales locales, pendientes de cotejo de blobs. DT-004/032/057/058/059 abiertas. NO-GO.


## QA consolidado del organizador — v0.62.0
PHP CLI 8.4.24: lint de ocho componentes y siete suites; 120 comprobaciones ejecutadas y aprobadas (RSVP 15, agenda 14, wishlist 20, bandeja 18, notificación 15, autorización 18, dashboard 20). Los componentes y pruebas de integración coinciden con los blobs remotos; las suites anteriores se reejecutaron sobre las copias previamente cotejadas. Dashboard interno compuesto y limitado a propietario activo, verificado, con ámbito estricto por fila. No hay store transaccional, ruta HTTP, UI, SMTP ni evidencia de aislamiento real. DT-004/032/057/058/059 abiertos. Esta sección reemplaza el estado de evidencia anterior, no los contratos. NO-GO.


## Migración obligatoria a PHP 8.5 — v0.62.0
Runtime objetivo PHP 8.5.x de 64 bits para desarrollo, QA y producción. Política PhpRuntime central, check CLI y preflight coherentes; runner usa PHP_BIN (un único ejecutable, por defecto php) y aborta antes de lint/pruebas si no cumple. PHP 8.6+ requiere revisión explícita. Evidencia local PHP 8.4.24: lint de tres archivos nuevos, 10 comprobaciones de política y rechazo real exit 1. Esto NO acredita compatibilidad ni ejecución bajo 8.5. Pendientes instalación PHP 8.5, revisión de API/deprecaciones, extensiones, regresiones, SAPI/FPM, cron, MariaDB y Hostinger. DT-002/017/027 y demás bloqueantes abiertos. NO-GO.


## Diseño de persistencia del organizador
Seis tablas propuestas en database/drafts/002_organizer.sql, PK/FK compuestas por workspace/evento, versiones y unique de intención por ocurrencia/destinatario/tipo. PdoOrganizerReadStore devuelve access+snapshot, PdoOrganizerRsvpWriter actualiza RSVP y outbox en transacción. No extender ejecutor pinneado de 001 sin revisar 002, migraciones, constraints, grants, lock/concurrencia y recuperación de DDL. La capa HTTP privada se integra en OrganizerRouter/OrganizerEmitter y la UI de laboratorio en studio/organizer.html; sin montaje público ni SMTP. Ver [contrato](31-panel-organizador.md) y [estado vigente](70-estado-vigente.md).

## Integración del organizador

OrganizerBootstrap y src/organizer-runtime.php ensamblan Router, Backend y adaptadores PDO de lectura, RSVP, contenido y outbox, con configuración privada. PdoOrganizerContentWriter realiza CRUD de agenda/wishlist, moderación y gestión de cupos bajo sesión revalidada, lock y CAS. Delega preferencias en PdoOrganizerSettingsWriter, con identidad de recurso igual al evento y create/update versionados; OrganizerSettings valida y OrganizerDashboard proyecta el snapshot privado. Se reutiliza la tabla del borrador 002 sin modificar DDL. El dashboard proyecta versiones como cadenas decimales. UI usa el mismo contrato en laboratorio; no se monta en índice público. [API](31-panel-organizador.md). Borrador 002 no aplicado, 001 intacto; ejercicio aislado preparado en [42](42-laboratorio-mariadb.md), sin aceptación real de SQL, roles, grants o concurrencia.


OrganizerOutboxWorker depende de OrganizerOutboxStore (implementado por PdoOrganizerOutbox), OrganizerRecipientResolver y OrganizerMailTransport. No compone ni inicia por sí mismo un proceso de envío; la resolución persistente y transporte autorizado deben ensamblarse separadamente. [72](72-worker-outbox.md).

El importador de Studio opera en memoria sobre el JSON v1 de laboratorio; valida estructura completa y referencias de arte por factory, no ejecuta contenido importado ni conecta servicios. Aceptación previa a mutación y recuperación por undo. Persistencia CAS y schema de servidor siguen pendientes. [Contrato de importación local](73-importacion-studio.md).


El adaptador `PdoOrganizerNotificationConsent` añade un almacenamiento opcional 003, separado de 002. La composición con `assemble(..., true)` debe reservarse para un laboratorio con ambos borradores; por defecto no se consulta esa tabla. La última consulta del worker une intención, fence, dueño, membresía, verificación y consentimiento. [74](74-consentimiento-avisos.md).


El borrador 004 almacena metas monetarias en una única tabla de revisiones; la última fila es estado vigente, el INSERT atómico conserva auditoría. Se ensambla opcionalmente con `OrganizerBootstrap::assemble(..., notifications: true, moneyGoals: true)` en laboratorio preparado. Flags independientes, false por defecto. [76](76-metas-monetarias.md).


`PdoOwnerEvents` implementa el backend opcional `OwnerEventBackend` sobre 001. El router privado comparte transporte/cuotas y tiene acción CSRF separada. `OrganizerBootstrap::assemble(..., ownerEvents: true)` lo habilita sólo explícitamente en laboratorio. [77](77-eventos-propios.md).

Autoguardado local voluntario, desactivado al abrir, ranura independiente de la copia manual, debounce 1,5 s después de edición/undo/redo, validación de esquema y fotos, confirmación de transacción, CAS por token, tombstone al eliminar y detención ante conflicto. No restaura automáticamente; exige recuperar/eliminar una copia de otra sesión antes de activar. Cambio/restablecimiento de plantilla e importación desactivan el autoguardado. [78](78-autoguardado-studio.md).

Exportación puntual del cronograma privado del organizador: GET /organizer/{workspace}/{event}/calendar.ics sobre snapshot propietario autorizado, cuota GET y controles de sesión/origen existentes. ICS UTC, UID determinista por ámbito/actividad, CLASS:PRIVATE, escape y folding UTF-8, 500 actividades y 512 KiB máximo, descarga attachment/no-store. Incluye sólo títulos e intervalos de las actividades autorizadas; no enlace público, token, invitado, mensaje ni metadatos de cobro. No sincronización, iTIP, SEQUENCE/cancelaciones ni borrado de copias importadas. [79](79-cronograma-ics.md).

Exportación local de la vista actual (tarjeta o micrositio) como HTML autónomo, desde el Studio. Conserva textos, colores, ilustraciones SVG, transformaciones y fotos locales; elimina botones, guías, IDs y metadatos de edición, fuerza movimiento desactivado, verifica el esquema y decodifica imágenes, rechaza cambios de revisión/modo durante la validación. CSP sin scripts ni red, lista positiva de elementos/atributos, CSS fijo, hasta 16 MiB; impresión desde navegador (sin formato físico certificado). No publica, no concede acceso, no ejecuta RSVP, no incluye QR ni enlaces activos; fuentes de biblioteca no embebidas, posible fallback, tamaños tipográficos explícitos se conservan desde el preview. JSON compacto ahora valida esquema y límite de 13 MiB antes de descargar. [80](80-exportacion-html-local.md).

El cronograma de propietario incorpora conversor local explícito: zona IANA, fecha 2000–2100, segundos, selección primera/última ocurrencia ante hora repetida y rechazo de horas inexistentes. Enumeración de offsets de minuto en ±14h y verificación de campos mediante Intl/ICU, sin usar la zona implícita del servidor. Carga UTC existente con roundtrip, aplica ambos campos sólo si el intervalo es válido; no guarda hasta pulsar Guardar/Crear. Persiste UTC como antes: la zona elegida no queda guardada ni se reinterpreta automáticamente. No cambia esquema, router, autorización, ni el ICS. Depende de datos IANA del navegador; no certifica reglas futuras ni offsets históricos subminuto. Ver [81](81-horario-local-cronograma.md).


## Incremento: cotizaciones versionadas

Primer motor de cotización ejecutable: PriceVersion/CouponTerms/PriceQuote, términos confiables de servidor, ID de versión/evento/workspace, mercado/moneda configurados, base y adicionales en minor units enteros, cantidades acotadas, descuento fijo o puntos base, impuesto configurado sobre neto con redondeo half-up; total máximo 10^12 minor units. Cotización inmutable, orden de líneas determinista, TTL provisional 15 min limitado por vigencia de precio/cupón, total cero requiere autorización explícita. No inventa precios ni habilita mercados; verificar moneda, impuestos y rounding contractual antes de cobro. No consume cupón ni concede derecho. 36 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. Pendientes persistencia de catálogo/versiones/quotes, autorización, reserva atómica de cupón, orden, Mercado Pago, conciliación y aceptación PHP 8.5/DB; DT-007/009/020/022 abiertas.


## Incremento: checkout interno

Checkout interno PDO sobre borrador 005: propietario activo y verificado, sesión vigente y evento permitido bajo lock; precio y adicionales resueltos en servidor, snapshot JSON y SHA-256, idempotencia por evento y request key con fingerprint, una orden abierta por evento, reserva de cupón por contador bloqueado y CAS en la misma transacción de alta. Cero sólo con doble autorización explícita. Crea DRAFT_ORDER, nunca cobra, concede derechos ni publica; no libera reserva por simple expiración. Antes de habilitar un proveedor debe existir transición durable a PENDING, idempotencia externa y cancelación segura; no hay aún API pública ni admin writer. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; no prueba concurrencia ni SQL real. 005 permanece en database/drafts, fuera del migrador activo. DT-007/009/020/022 abiertas.

## Sharing y descubrimiento público: implementación vigente

`PublicEventUrl` centraliza la sintaxis de dirección del evento usada por `ShareMetadata`, `PublicSitemap` y `LocalQrEncoder`. `PdoPublicSitemap` reutiliza `PdoPublicationSnapshot` y `PdoPublicationEntitlements` dentro de una transacción REPEATABLE READ/READ ONLY, sin emitir títulos, emails ni payloads. Ahora lee exclusivamente revisiones publicadas elegibles mediante PdoPublishedRevision para verificar su hash, versión y contrato Studio, con presupuesto acumulado de 32 MiB. El runtime de publicación carga declaraciones nuevas, no las monta. QR: encoder local PHP/zlib en el puerto existente `QrPngEncoder`; se abandona la dependencia productiva Endroid/GD para esta operación. No modifica esquemas ni rutas públicas.

## Incremento — particiones SEO y planificación Remember

SitemapSource separa índice fijo (256 prefijos de ID) de lectura de partición, conservando PdoPublicSitemap::render como operación acotada original. SitemapRouter es un adaptador XML de activación explícita; todavía no existe montaje productivo. PdoPublicationSnapshot centraliza el reloj final compartido. RememberPlanner calcula ocurrencias sin I/O; OrganizerRouter proyecta exclusivamente resultados después de autorizar el dashboard, y OrganizerBootstrap mantiene la opción desactivada por defecto. Persistencia, worker, fecha principal estructurada y autorización de entrega permanecen separados y pendientes.

## Incremento — planificación privada de evento

Fecha principal privada con inicio/fin UTC canónicos y zona IANA explícita (2000–2100), revisiones y borrado lógico. Remember admite ancla de evento o actividad, reglas persistentes versionadas y eliminación irreversible del ID. Consentimiento independiente vinculado al propietario activo y correo verificado; no recibe direcciones del cliente. Materialización manual de ocurrencias debidas en ventana de 900 s, con identidad estable por regla/ordinal, transacción y dedupe. Exportación privada de fecha principal ICS con UID separado y SEQUENCE de fecha. Cuatro borradores SQL 018–021 sin aplicar; flags de laboratorio independientes y desactivados por defecto. No se conecta la materialización al outbox de entrega, no se programa cron ni se envía correo. Separar persistencia de reglas y ledger de ocurrencias del outbox de transporte. El CLI sólo opera sobre un evento de MariaDB de laboratorio; no se invoca desde HTTP. Ver [83](83-remember-persistencia.md).

## Incremento — cola y barrido Remember

Remember incorpora una cola separada de entrega al propietario, encolado explícito por comercio/ambiente, leases con fencing, revalidación de publicación/derecho, consentimiento y regla vigentes, ancla actual y antigüedad, supresión y cuarentena de resultados inciertos. El panel privado muestra hasta 100 ocurrencias con estado SMTP_ACCEPTED (no recepción). CLI de laboratorio de un evento y barrido acotado de hasta 20 eventos con cursor persistente y cuota global compartida. 022–023 son borradores SQL sin aplicar; producción, cron y correo real no habilitados ni ejecutados. Reutiliza OrganizerOutboxWorker y transporte con categoría exclusiva; PdoRememberDelivery implementa puertos de almacén y resolución, pero no usa organizer_outbox ni consentimiento general. PdoRememberScan serializa por lock de DB y avanza cursor CAS en autocommit después de cada evento confirmado. Sin transacción abierta durante SMTP.

## Incremento — supresión transversal de correo

Registro 024 compartido por workers opcionales, separado de consentimiento por evento y autenticación. 025 capacidades de baja y retención acotada. Resolver de categoría verifica lease/consentimiento y corte de backlog; decorador independiente reconsulta bloqueo y presupuesto, transporte opcional de laboratorio añade capacidad de baja. El panel sólo consume booleano mailSuppressed en snapshot propietario. [85](85-correo-supresion-baja.md).

## Incremento — renderizador compartido de tarjeta publicada

build-guest-view.js extrae una sola fuente de arte, CSS y validación de Studio; genera guest-view.html sin drift y artwork-card.html sin cliente de sesión, networking ni editor. PublishedArtworkCard minimiza proyección y embebe JSON escapado en shell confiable; PublicEventRouter reautoriza el recurso y GuestEventResponse emite CSP separada. Postal opcional usa LocalQrEncoder y geometría en navegador. [86](86-tarjetas-arte-publicado.md).

## Continuación — salidas artísticas

El renderer de release se reutiliza en dos hojas digitales públicas y en el exportador Python offline. El montaje privado usa una capacidad GuestArtworkBackend separada, PdoPublishedEventReader con grant y proyección mínima, y el mismo shell con modo guest. El estado anterior era sólo offline. PublicationLabBootstrap admite ahora puertos ArtworkExporter y PrivateArtworkExporter separados, nulos por defecto; ProcessArtworkExporter delega a CLI por argumentos fijos y spool privado. Los routers revalidan después de renderizar sin confiar en el proceso como autoridad. El adaptador no está montado ni aceptado en Hostinger.

Ver [87](87-exportacion-arte-y-tarjeta-privada.md).

## Entrega de invitación

GuestInvitationDelivery orquesta una reserva irreversible por grant, segunda autorización y cierre fenced; PdoGuestInvitationDelivery encapsula SQL 026 y no mantiene transacción durante SMTP. Puerto OrganizerMailTransport inyectado sólo para laboratorio. OwnerPublicationRouter tiene acción y cuota de correo separadas y proyección de historial sin secretos. El renderer de invitado comparte código de agenda y lectura de fragmento sin mutaciones automáticas. [88](88-entrega-invitaciones.md).

## Selección de calendario publicado

`PdoPublishedTiming` separa la fecha privada append-only 018 de la selección 027, vinculada al snapshot de publicación. `PdoPublishedEventReader` incorpora únicamente la selección compatible y autorizada; `PublishedEventCalendar` genera ICS y proyección de cuatro campos. Bootstrap opt-in independiente. `InvitationRecipientPolicy` es puerto obligatorio del servicio de entrega y `PdoInvitationRecipientPolicy` reutiliza 024 sin acoplar destinatarios al worker del organizador. [89](89-calendario-publicado.md).

## Límites de consistencia y acceso — 2026-12-15

Checkout usa READ COMMITTED por transacción y locks explícitos; las lecturas publicadas siguen REPEATABLE READ READ ONLY con puntero, derecho y política en el mismo snapshot. Mutaciones de publicación/billing revalidan autorización y tiempo antes del commit. La cuenta candidata de lectura pública tiene SELECT por columnas, no un filtro de filas en SQL; se debe conservar la autorización de aplicación y separar conexión de edición/guest/admin. La prueba HTTP de aplicación integra el montaje con PDO y metadata sintética, no certifica FPM/TLS.

## Fronteras de recuperación y lectura pública — 2026-12-15

Se separa el lector público del factory de escritura mediante capacidad opcional del montaje privado; el lector diferido obtiene PDO/audita grants sólo tras cuota. La política de filas sigue en PdoPublishedEventReader, no en SQL grants. Backups V1/V2 y sets autentican artefactos explícitos; restore lógico de CI crea esquema nuevo, verifica igualdad, ledger/FK y luego cuarentena de acceso. Nunca reactivar pagos/SMTP desde una copia por igualdad de bytes: conciliar efectos externos antes de habilitar workers. Alta/verificación usan transacción autocommit independiente; defaults de 001 fijan estado inicial.

## Fronteras de servicios y autorización final — 2026-12-15

Roles SQL por capacidad: signup/verify/reset/public/organizer_mail/links/mp_webhook/reconcile. Auditor exacto no implementa RLS. CLI audita antes de claim; webhook HTTP tiene factory independiente con PDO diferido tras validación/cuota. Factory legado conserva compatibilidad de montaje de laboratorio; no afirmar despliegue separado obligatorio. Receptor INSERT sin UPDATE y replay 1062/lectura bloqueada. OIDC revalida prueba tras escrituras y sesión de enlace antes de revocación. Sin producción.
