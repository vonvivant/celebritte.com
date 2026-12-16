# 19 — Registro interno y autorización inicial de borradores

## 2026-12-16 — entrega de identidad y activación segura

La ruta de laboratorio `/identity-mail-lab/register` solicita email y slug, no contraseña. `PdoIdentityMailSignup` inserta cuatro filas de identidad/tenancy, token y outbox en una sola transacción, sin permiso INSERT de password_hash. Una colisión confirmada por rollback recibe respuesta uniforme; commit incierto no se reintenta. El titular fija contraseña con el código en `/identity-mail-lab/verify`. Registro interno histórico sigue disponible para fixtures, no como fallback HTTP. Reserva nueva de slug y recuperación/expiración de altas abandonadas aún por completar. Ver [91](91-entrega-identidad.md).

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.7.0: componentes internos, adaptador experimental y política pura. No hay endpoints, sesiones, correo, OAuth ni repositorio de eventos. No desplegar.

## Contrato de alta
EmailKey::normalize acepta mailbox ASCII imprimible, máximo 254 bytes, sin espacios, comillas ni barra inversa, válido según FILTER_VALIDATE_EMAIL. Convierte todo a minúsculas y no elimina puntos ni plus tags. Es una decisión provisional de clave de cuenta: SMTP puede distinguir mayúsculas en local part. Revisar dirección original de entrega, compatibilidad y colisiones antes de habilitar alta real; no tratar el email normalizado como prueba de identidad. EAI y dominios Unicode no se aceptan; punycode explícito sí.
Registration::register recibe email, password, slug y locale. Valida email/slug/locale es,en,pt antes del hash; usa Credentials (Argon2id) y random_bytes(16) independientes para user y workspace. Devuelve IDs hex de 32 caracteres y slug, no email, password o hash. IDs no son credenciales. El hash se calcula fuera de la transacción breve. No es endpoint público; límites/antienumeración y verificación deben preceder su exposición.

PdoRegistrationStore implementa RegistrationStore con PDO MySQL dedicado, excepciones, prepared nativos y sin persistencia. Depende de 001 validada y conexión runtime DML, no migrador. Valida de nuevo IDs, clave normalizada, slug, locale y algoritmo del hash. Rechaza transacción existente; no asume propiedad de la ajena. Una transacción propia:
1. users: ID binario, email_key único, hash, locale; 001 fija email_verified_at NULL y ACTIVE por defecto.
2. workspaces: ID binario personal.
3. memberships: OWNER/ACTIVE, usuario y workspace asociados.
4. profiles: usuario/workspace/slug y public_opt_in=0.
Confirmar una fila afectada por INSERT y commit. No crea token, correo, sesión, evento, entitlement ni rol de admin. Si hay excepción, intentar rollback sólo de la propia transacción; devolver error genérico sin SQL ni datos sensibles. Fallo de conexión o commit ambiguo no equivale a rollback confirmado: descartar conexión y reconciliar por procedimiento privado. No reintentar automáticamente. La unicidad de email/slug y FK dependen de DB real, no de validación de entrada.

## Autorización
OwnerDraftAccess::allows consume snapshot coherente resuelto por servidor: actor desde sesión válida, workspace autorizado, propietario del evento, workspace del evento, cuenta activa, email verificado, membresía activa OWNER del actor en el mismo workspace y lifecycle DRAFT. Valida sintaxis de los cuatro IDs y exige igualdad de actor/owner y workspace/eventWorkspace más todos los flags. Deniega todo lo demás; no es política de colaboración ni acceso a publicado. Los datos NO provienen de parámetros de cliente, cookie no verificada o JSON editable; la clase no consulta DB ni autentica. Futuros repositorios deben acotar por actor y workspace, verificar ownership, estados y revocación en la misma operación/transacción; usar locks o condición atómica para mutaciones. Evitar TOCTOU, no reutilizar snapshot tras cambio de sesión/permisos. No retornar 403/404 que enumeren recursos privados.

Demo anónima y edición simulada gratuita siguen separadas del flujo de borradores persistidos del dueño verificado. Alta no concede publicación; Policy del dominio de publicación sigue siendo independiente del pago y privacidad.

## Próximos gates
- MariaDB aislada: 001 y estructura/constraints verificadas, roles DML/DDL, pruebas con dos conexiones de email/slug duplicados y competencia, error real en cada INSERT, ausencia de filas parciales y preservación de transacción ajena; verificar commit incierto y reconciliación. Sin datos reales.
- Normalización: revisar entrega, IDN/EAI, alias, colisiones y ciclo de cuentas; distinguir email sintáctico de dirección verificada. UI con traducciones y respuestas uniformes.
- Antes de abrir alta: rate limit multidimensional (antes de Argon2id), cuotas, medición de memoria/concurrencia, protección anti-enumeración y timing, CSRF según transporte, límites de cuerpo. No publicar hashes ni PII en logs.
- Verificación: token hash, TTL/purpose/uso único atómico, outbox transaccional, reenvío acotado, caducidad de cuentas pendientes, invalidación de tokens anteriores y no canjear por previews de correo. Separar verificación de sesión/login; recuperación y revocación.
- Autorización real: pruebas A/B contra DB/HTTP, cuenta suspendida, membresía revocada, rol incorrecto, cambio concurrente, acceso por ID y slug, archivos/exports/jobs, otros estados y colaboradores. No asumir que FK implica permiso.
- OAuth Google/Microsoft: OIDC issuer+subject, firma/nonce/PKCE y consentimiento de linking; no vincular por email coincidente.

## Evidencia
PHP CLI 8.4.24: lint de tres archivos de producción nuevos y suite; 191 aserciones aprobadas. RecordingStore y FakeAccountPdo ejercitan flujo y rollback solicitado, no almacenamiento ni SQL real. Matriz de 128 combinaciones de autorización más ID inválido. Reejecución adicional de 98 aserciones del runner de migración. 289 checks ejecutados en este incremento; 2.104 históricos de otras suites. Total de suites distintas 2.393. Hashes de archivos probados y dependencias cotejados con árbol remoto. No hay driver PDO MySQL ni MariaDB en laboratorio. DT-003/004/025/026/027/031/032 abiertos.

## Actualización 0.8.0
Verificación interna disponible por separado: emisión y consumo de token para cuenta activa no verificada; todavía no se llama desde Registration, no hay outbox/SMTP ni endpoint. No afirmar registro público funcional. Reejecutadas 191 aserciones de registro y autorización con fake PDO. Ver 20 para gates de entrega, cambio de email y concurrencia.

## Actualización 0.9.0
Alta no inicia sesión automáticamente. El nuevo servicio interno sólo considera cuentas activas y verificadas con password_hash; aplica dummy hash para candidato ausente e inválido. OwnerDraftAccess sigue política pura; resolver sesión no concede acceso a borradores sin verificar workspace/rol/estado actuales. Ver 21.

## Actualización 0.10.0
Recuperación no cambia el alta ni crea sesión. Cuenta elegible requiere contraseña local y verificación previa. OwnerDraftAccess necesita actor y permisos actuales; tras reset, no aceptar sesiones revocadas. Sin HTTP ni SQL de autorización de eventos.

## Actualización 0.11.0
Perfil público e indexación son decisiones independientes del alta. El generador ShareMetadata exige cuenta activa/verificada y opt-in público para perfil, y snapshot de evento live PUBLIC para invitaciones públicas. Resolver pertenencia y permiso de exportación por separado, sin usar datos del cliente como autoridad. No modifica alta ni OwnerDraftAccess.

## Actualización 0.12.0
El futuro registro HTTP debe invocar AuthThrottle::allow('register', peer confiable, email) antes de lookup y Argon2id, y bloquear ante false/error. Presupuestos provisionales global/IP/cuenta; no confiar en IP proporcionada por cliente ni exponer motivo de denegación. El servicio Registration aún no tiene caller integrado; antienumeración, cuotas de recursos y DB real pendientes.

## Actualización 0.13.0
El registro web futuro exigirá cookie preauth, CSRF vinculado a register, POST/origen canónico, validación de request y AuthThrottle antes de lookup/hash. SessionTransport no autentica ni ejecuta alta; el caller debe emitir cookie y formulario sin cachear y no incluir token en URL/log. No hay endpoints.

## Actualización 0.14.0
IdentityGateway integra exclusivamente login/logout. El registro público aún requiere adaptador HTTP con preauth CSRF y AuthThrottle antes de Argon2id; no se modificaron alta, roles, perfiles ni OwnerDraftAccess.

## Actualización 0.15.0
IdentityPost no admite /auth/register. Alta pública sigue pendiente de allowlist de formulario, CSRF, cuota, entrega y pruebas reales. No cambia el servicio interno de registro ni OwnerDraftAccess.

## Actualización 0.16.0
IdentityHttp integra únicamente login/logout. El registro todavía no tiene parser/ruta ni respuesta pública; deberá preservar preauth, CSRF y cuota antes de Argon2id. Sin cambios en Registration ni autorización de dueño.

## Actualización 0.17.0
IdentityForm incorpora sólo login/logout, no formulario de alta. Registro mantiene pendientes de integración HTTP, preauth CSRF, cuotas previas a Argon2id, entrega de verificación y autorización persistente. Sin cambios al servicio Registration.

## Actualización 0.18.0
Router sólo admite login/logout; registro y resolución de actor no se exponen. Alta requiere parser, CSRF, cuota, autorización y pruebas específicas.

## Actualización 0.20.0
Configuración y factory sólo para login/logout. Registro requiere ensamblado propio, CSRF y cuotas antes de hash, verificación y permisos persistentes. No se modificó Registration.

## Actualización 0.21.0
El cargador declara Registration y EmailKey por la dependencia de normalización de login; no llama Registration::register ni activa rutas de alta. Registro público, CSRF/cuotas previas, verificación y autorización persistente siguen pendientes.

## Actualización 0.22.0
Smoke limitado a login/logout; no habilita registro ni verifica autorización persistente. Alta pública y permisos de workspace/evento pendientes.

## Actualización 0.23.0
No se crean cuentas mediante el aprovisionador; sólo configuración de identidad. Alta pública y autorización persistente siguen pendientes.

## Actualización 0.24.0
No se habilitó registro ni autorización de borrador. Las solicitudes que llegan al nuevo index reciben 503 sin acceder a identidad.

## Actualización 0.25.0
IdentityEntry no acepta rutas de alta; registro y autorización persistente siguen pendientes.

## Actualización 0.26.0
Auditoría de claves verifica unicidad de users.email_key, profiles.slug y relaciones de membresía esperadas; no prueba tipos, normalización persistente, transacciones o autorización A/B real. Registro público sigue pendiente.

## Actualización 0.27.0
Contrato de columnas valida email_key binario, password_hash ASCII nullable, slug ASCII y membresías; no prueba persistencia transaccional, unicidad efectiva o autorización real. Registro público pendiente.

## Actualización 0.28.0
CHECK y ledger completan auditoría parcial de metadatos, sin probar alta, transacciones, autorización persistente o aislamiento real.

## Actualización 0.29.0
El contrato de grants de login/logout no permite insertar usuarios, workspaces, memberships ni profiles; registro deberá tener contrato de permisos explícito separado. Sin cambios al servicio ni alta pública.

## Actualización 0.30.0
El laboratorio inserta una cuenta verificada sintética mediante cuenta fixture; no prueba Registration/PdoRegistrationStore ni autorización A/B. Registro real y permisos persistentes siguen pendientes.

## Actualización 0.32.0
El editor refinado sigue anónimo y local; no implementa registro o autorización de borradores.

## Actualización 0.33.0
Meta vigente de catálogo: 50 bases premium (12 pilotos, 0 aprobados); cifras anteriores son históricas. Sin cambios funcionales ni nuevas pruebas en este módulo. Se mantienen sus gates y restricciones. Ver 45.

## Actualización 0.37.0
Avance limitado al Studio offline: tarjeta y apertura experimental. Sin cambios funcionales ni nuevas pruebas de este módulo; conservar gates existentes. Ver 46.


## Actualización 0.38.0
Sin cambio funcional en este subsistema; recorrido del Studio exclusivamente local. Se mantienen los bloqueantes y las evidencias previas. Sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
Sin cambio funcional en este subsistema; demo artística independiente, sin identidad ni persistencia. Se mantienen bloqueantes y evidencias previas. QA de demo aislada, no del subsistema. Ver 47. NO-GO.


## Actualización 0.40.0
Sin cambio funcional en este subsistema; catálogo y elección tipográfica limitados al Studio. Se mantienen bloqueantes y evidencias previas. No se instalaron paquetes ni se ejecutaron pruebas Chromium/PHP. Ver 48. NO-GO.


## Actualización 0.41.0
Sin cambio funcional en este subsistema; selector RGB e historial sólo en Studio local. Se mantienen bloqueantes y evidencias previas. Ver 49. Sin nueva prueba Chromium/PHP. NO-GO.

## Actualización 0.42.0
Cambio limitado a fotografía y encuadre del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Se mantienen gates. Ver 50.


## Actualización 0.43.0
Sin cambio funcional en este subsistema; rueda cromática limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 49. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.44.0
Sin cambio funcional en este subsistema; arte botánico limitado al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 51. Sin nueva prueba Chromium/PHP. NO-GO.

## Actualización 0.45.0
Avance limitado a ilustraciones del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 52.

## Actualización 0.46.0
Cambio limitado a arte del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 53.


## Actualización 0.47.0
Sin cambio funcional en este subsistema; inspector botánico limitado al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 54. Sin nueva prueba Chromium/PHP. NO-GO.

## Actualización 0.48.0
Cambio limitado al inspector vectorial del Studio local; sin cambios funcionales ni nueva evidencia de este módulo. Gates intactos. Ver 55.


## Actualización 0.49.0
Sin cambio funcional en este subsistema; edición directa limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 56. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.50.0
Sin cambio funcional en este subsistema; tiradores limitados al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 57. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.51.0
Sin cambio funcional en este subsistema; edición directa de láminas limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 58. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.52.0
Sin cambio funcional en este subsistema; guías limitadas al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 59. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.53.0
Sin cambio funcional en este subsistema; movimiento accesible limitado al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 60. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.54.0
Sin cambio funcional en este subsistema; selección múltiple limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 61. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.55.0
Sin cambio funcional en este subsistema; grupos y bloqueo geométrico limitados al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 62. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.56.0
Sin cambio funcional en este subsistema; arrastre múltiple limitado al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 63. Sin nueva prueba Chromium/PHP. NO-GO.


## Estado transversal 0.58.0
Duplicación y eliminación experimental de copias de ornamentos; ver [64](64-duplicacion-objetos.md) y [65](65-eliminacion-copias.md). Sin cambios en este contrato ni nueva validación de producción. NO-GO.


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


OwnerEventBackend y su adaptador PDO resuelven sesión, propietario, membresía y workspace actuales; listado privado y escrituras revalidadas. `ProfileSlug` reserva organizer, organizer-lab, owner-events, owner-events-lab para altas futuras. No implica migración de perfiles existentes ni permiso de colaborador. [77](77-eventos-propios.md).

## Reserva adicional

ProfileSlug rechaza mail-preferences-lab para nuevas altas y usos de slug; evita colisión con ruta de laboratorio de baja opcional. Auditar reservas y colisiones existentes en DB antes del montaje; no se modificaron registros ni migraciones.

## Tarjeta privada de invitado

La ruta artística usa la cookie del invitado del evento correspondiente, no la cookie de propietario. No aceptar identificadores de ámbito como credenciales. Se revalida la concesión en lectura específica y se devuelve 404 ante ausencia/denegación; la interfaz sólo enlaza tras recibir privateArtwork=true. QA de revocación, concurrencia SQL y montaje integral pendientes.

Ver [87](87-exportacion-arte-y-tarjeta-privada.md).

Las descargas de invitados exigen opt-in de PrivateArtworkExporter, no el adaptador público. La sesión/grant se comprueba antes y después de generar, se compara revisión y política, sin fallback. No se expone bearer en PDF ni raster. Las copias descargadas no se revocan; sólo el acceso posterior. QA concurrente real pendiente.

La emisión/canje vuelve a consultar reloj DB después de locks y la emisión revalida sesión de propietario. Enlace opcional #access se limpia y requiere POST humano; código separado preferido en canal no confiable. El correo opcional usa CSRF dedicado y grant exacto pendiente antes y después de la reserva. [88](88-entrega-invitaciones.md).

## Autorización de calendario principal

GET/POST de propietario usa sesión activa, cuota y CSRF específico para mutación; los IDs del body no otorgan acceso. Exportación privada requiere concesión válida en el mismo snapshot que selección y revisión, no acepta código de invitación en URL. Exportación pública resuelve slug y estado público, no usa una cookie como bypass. [89](89-calendario-publicado.md).

## Elección individual de destinatario

GET/POST /guest-event-lab/{workspace32}/{event32}/mail-consent usa cookie de cuenta, no la cookie del invitado ni la mera posesión del código. El alta positiva exige cuenta activa y correo verificado, publicación privada vigente y código válido sin canjear. POST con CSRF guest_invitation_consent, mismo origen y CAS; retirada sin código. Ver [90](90-consentimiento-destinatario.md). Sesión de dueño no otorga permiso de otro destinatario.

## Evidencia SQL de alta — 2026-12-15

CI 49462508319, PHP 8.5.13/MariaDB 11.4.14, identity-lifecycle-db-lab: dos altas reales, cuatro filas por cuenta, normalización de correo y perfil privado, rollback observable desde segunda conexión ante email duplicado o slug duplicado en el cuarto INSERT. 31 aserciones de ciclo completo, no 31 sólo de alta. Sin correo, HTTP persistente, grants específicos de alta ni concurrencia simultánea. Ver [42](42-laboratorio-mariadb.md).

## Autocommit y cuenta candidata de alta — 2026-12-15

PdoRegistrationStore exige @@autocommit=1 antes de beginTransaction además de no participar en transacción ajena. CI 49583844897: 195 checks sintéticos y ciclo identidad 39 aserciones SQL, rechazo de autocommit deshabilitado sin filas nuevas. 4081b9a omite en INSERT los campos email_verified_at, state y public_opt_in, que conservan defaults NULL/ACTIVE/false de 001 verificada, permitiendo cuenta separada INSERT por columnas. No se cambia el checksum de 001; no habilitar alta pública por esta evidencia. 49584228054: alta y verificación con cuentas restringidas 29/29 aserciones, incluidas denegaciones SQL.

## Auditoría exacta de alta — 2026-12-15

Cuenta signup pasa contrato exacto INSERT por columna en cuatro tablas y USAGE sin rol. Pruebas INSERT VALUES de email_verified_at y public_opt_in denegadas sin depender de SELECT. CI 49600333800: 55 aserciones combinadas signup/verify/reset; no acredita entrega ni alta pública.
