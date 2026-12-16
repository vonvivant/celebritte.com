# Changelog

## 2026-12-16 — evidencia final de despacho

CI 49892929161: 40 checks de despacho, nueve laboratorios, restauración/cuarentena y Studio smoke aprobados; 2615 aserciones SQL contabilizadas y cinco de DDL aparte. Integral pendiente; no habilitar producción.

## 2026-12-16 — montaje privado común

- Despacho privado común con 12 capacidades explícitas, sin fallback a una cuenta general, preflight organizer previo al factory y emisor terminal por tipo.
- Pruebas ampliadas de separación de webhook firmado, sitemap con cuota y baja sin cookies. CI de la primera revisión: 32 checks PASS; smoke y nueve SQL PASS.
- Navegación del catálogo verificada en Chromium (50 pilotos, 100 vistas), sin aprobación comercial de arte.

## 2026-12-16 — evidencia de activación y catálogo

- Studio: búsqueda insensible a tildes, filtro por familia, contador y preservación del borrador activo; smoke ampliado.
- CI ff53b67: 9/9 SQL, 78 correo, 378 auditor, vault 57 y configuración 26; smoke PASS.

## 2026-12-16 — entrega de identidad y activación segura

- Desvinculación OIDC con contraseña, sesión reciente y revocación global; re-vinculación repetida revoca sesiones persistidas.
- Borrador 029: outbox de verificación/reset cifrado con AEAD, emisión transaccional, reenvío con cooldown de 60 s, cuotas, leases y manejo de resultados ambiguos. Formularios ES/EN/PT y worker de laboratorio con allowlist.
- Alta sin credencial elegida por el iniciador: el titular del buzón fija la contraseña al consumir el token; cuenta SQL específica y reserva de `identity-mail-lab`. Restauración de laboratorio invalida tokens y borra sobres pendientes. Ver [91](docs/91-entrega-identidad.md).

## 2026-12-16 — re-vinculación idempotente

La vinculación repetida del mismo issuer/subject al mismo usuario conserva la identidad, pero ahora revoca todas las sesiones tal como la vinculación nueva. Revalida sesión y vencimiento de prueba antes de confirmar; en caso de vencimiento, rollback. Se agregan tres fences simulados y comprobación SQL de dos sesiones. No modifica usuarios ajenos. Pendiente CI de esta revisión.

## 2026-12-16 — desvinculación federada

CI 49872027133 de 4f785ec aprobó 125 PHP, 43 Studio, 43 QA, 9 laboratorios SQL, 68 aserciones de identidad restringida y 352 del auditor. Se añade desvinculación opcional de todas las identidades del issuer elegido, con contraseña local vigente, sesión reciente, CSRF específico, cuota y revocación de sesiones en transacción. Cuenta `oidc_unlink` separada, sin lectura de subject ni inserción de identidades. No habilita alta no autoritativa ni recuperación de cuentas sin contraseña. Pendiente CI de esta revisión; NO-GO.

## 2026-12-16 — login por columnas

`identity_login` limita lectura de usuario a id, email, hash y elegibilidad; sólo permite insertar los campos de sesión y modificar revoked_at. IdentityBootstrap::production audita el contrato exacto antes de montar el router. El ejercicio lifecycle usa cuatro cuentas separadas y comprueba login/reset/logout y denegaciones cruzadas. El contrato histórico por tabla se conserva sólo en el primer fixture. Pendiente CI de esta revisión, no habilitar producción.

## 2026-12-16 — actualización de integración

- Se añaden entradas HTTP restringidas para publicación y billing que no reciben una factory amplia, con 16 checks negativos/positivos de aislamiento.
- OIDC (36 SQL), admin (70), owner (51), fecha/calendario y correo/consentimiento (87), billing y prueba de servidor (69), organizador combinado (43): 356 aserciones en seis ejercicios nuevos o ampliados, sin sumar reejecuciones. 600 blobs y 93 Markdown en c7f406d. Los contratos exactos por columnas no son RLS; las rutas públicas siguen bloqueadas.
- CI 49870863798 / 153680391989 sobre 0caaafc: 9/9 laboratorios MariaDB, 2499 aserciones cuantificadas (1537 funcionales, 757 restauración, 205 cuarentena), 346 del auditor sintético de grants y Studio smoke PASS. Se cuentan sólo líneas de evidencia con contador explícito. Regresión integral 49868034604 / 153670436853 sobre 02c9b1e: 125 PHP, 43 Studio, 43 QA, cero fallos. La integral de la revisión 0caaafc aún no está confirmada al registrar esta evidencia. La revisión posterior c7f406d incorpora dos entradas restringidas sin fallback, con 16 nuevos checks HTTP (CI 49871460176 pendiente al registrar).


## 2026-12-16 — opciones restringidas de publicación

Calendario y correo de invitación: siete perfiles nuevos, fecha compartida con lectura en snapshot autorizado, consentimiento y supresión separados, transporte sintético de integración. No habilitar SMTP real.

## 2026-12-16 — separación del propietario

Separación owner: borradores inmutables/CAS, emisión/revocación de invitación y publicación/retirada con cuentas auditadas; montaje dedicado sin fallback. Nuevo lab SQL y HTTP sintético.

## 2026-12-16 — separación administrativa

Admin: separación de elevación/MFA, precios, ofertas y moderación con transacciones locales y contratos exactos; nuevo laboratorio. OIDC alta federada usa defaults de contraseña, estado, membresía y opt-in.

## 2026-12-16 — separación de OIDC

OIDC: tres credenciales independientes auditadas antes de montar el router; DELETE permitido sólo en tabla de intentos para consumo y expiración. Nueva integración SQL sintética. Regresión integral de a19b953 aprobada.

## 2026-12-16 — evidencia y dependencias actuales

- Evidencias: 213 nuevas aserciones en cuatro ejercicios restringidos, 4 de preflight 025, 2126 SQL acumuladas en una ejecución, nueve restores y 232 pruebas de auditor. Regresión integral confirmada de 670a573; no declarar aceptación integral de a19b953.

## 2026-12-16 — separación del organizador

- Organizador: montaje de cuatro conexiones auditadas, perfiles por características, DELETE de tablas explícitamente permitido sólo al editor de contenido; pruebas SQL/HTTP sintéticas nuevas. Se conserva montaje de fixture sin autorización pública.
- Remember: SQL y smoke confirmados para la separación de conexiones en 00ae051, 82 aserciones SQL nuevas (37+45), 174 checks de grants.

## 2026-12-16 — permisos del materializador Remember

- Materializador: roles exactos de actividades y fecha principal, preflight obligatorio y laboratorio de inserción/replay.
- Cola Remember: perfiles por columnas con fecha principal y enlaces como permisos opcionales; se separan conexión de cursor, materialización y entrega en el barrido. `--enqueue-lab` no construye transporte. Nuevo laboratorio sintético, sin cambios de DDL comercial.

## v0.62.0 — 2026-12-15, cuentas de servicio y vigencia OIDC

- Contratos exactos por columna para signup, verify, reset, público, avisos/links y webhook/reconcile. CLI de aviso/MP exige contrato antes de claim.
- Webhook separado de checkout; conexión diferida hasta firma, cuerpo y cuota. Recibo INSERT sin UPDATE, duplicado 1062 y lectura bloqueada. Worker real con GET sintético confirma grant/replay/retry/refund.
- Worker aviso real con transporte sintético confirma SENT, retry, AMBIGUOUS, lease vencido, supresión y emisión restringida de baja.
- OIDC revalida hash/sesión tras Argon2id y prueba antes de commit; rollback si vence.
- CI 49600333800: 1909 SQL, 394 backups, 133 auditoría de grants, 11 fences OIDC. Baseline 49584228054 integral 124/43/43 PASS. Integral actual pendiente; 61 DT abiertas, sin producción.

## v0.62.0 — 2026-12-15, recuperación verificable y aislamiento de identidad

- Ensayo lógico de nueve esquemas: dump ordenado, cifrado/verify/restore, importación en destino nuevo con cuenta limitada a ese esquema, redump idéntico, revisión de ledger, FK y lectura de publicación. Cuarentena posterior revoca accesos, retira publicaciones, deshabilita admin y elimina intentos OIDC efímeros; conserva datos comerciales y comprueba origen intacto. Fallo inducido y segunda ejecución idempotente.
- Nuevo backup-set/verify-set/restore-set, manifiesto autenticado y exacto, rechazo de conjuntos mezclados/incompletos, marcador final, publicación exclusiva comprobada. Recuperación del dump y manifiesto real Studio. Sin capturar árbol media ni snapshot coordinado comercial.
- Lector público con auditoría estricta de grants y conexión diferida tras cuota, sin fallback al escritor. Alta/verificación exigen autocommit; alta delega defaults de cuenta y visibilidad a 001 para restringir INSERT.
- CI 49583844897: 9/9 SQL y restore, 1738 aserciones SQL cuantificadas (806 de labs funcionales, 728 restore, 204 cuarentena); 394 backup CLI, 109 auditoría de seguridad y 70 montaje. 195 registro y 77 verificación con dobles. 49584228054: signup/verify 29/29, 1767 SQL cuantificadas, backup y focalizadas PASS. Integral 49581537192 PASS, integral de 4081b9a pendiente. NO-GO, 61 DT abiertas.

## v0.62.0 — 2026-12-15, integración de publicación y concurrencia

- Laboratorio de publicación/admin con fábrica Studio, revisiones, derechos, moderación, campañas, cupones y montaje HTTP/PDO con CSRF y cookies reales de aplicación (transporte sintético).
- Cinco carreras de procesos independientes: canje, RSVP, buzón, cupón, último grant global. Checkout usa READ COMMITTED por transacción; mantiene locks explícitos y unicidad. Barreras finales de autorización/plazo en publicación, orden, despacho y grant, con rollback de mutaciones.
- Run 49549269990: integral 42/42, Studio 43/43, PHP 124/124. Run 49562815650: 9/9 SQL, 753 aserciones cuantificadas, 201 checks focalizados, smoke PASS. Run 49563612122: 9/9 SQL, 786 aserciones cuantificadas (222 publicación/admin y 25 lector); 201 focalizadas y smoke PASS. Integral 49561187621 también PASS; integral de a5e8005 pendiente. Borradores no aplicados fuera de lab, 61 DT abiertas, NO-GO.

## v0.62.0 — 2026-12-14, consentimiento positivo y corrección de integración

- Consentimiento individual positivo en laboratorio: cuenta activa con correo verificado, código de invitación vigente sin canjear, selección explícita por evento, política, expiración y CAS; retirada sin código. 028 es un borrador no aplicado. SMTP de invitación exige este control y la supresión global 024 después de la reserva 026. Sin autoenvío ni consentimiento inferido; ver [90](docs/90-consentimiento-destinatario.md).
- CSRF de owner_invitation_delivery, owner_invitation_recovery y owner_published_timing registrados en SessionTransport; guest_invitation_consent separado, exclusivo de sesión de cuenta. Conserva rechazo de tokens cruzados.
- Interfaz de preferencias del invitado y aviso de autorización previa al anfitrión. Sin cambiar arte ni canjear código al consentir.
- Evidencia focalizada: 949 comprobaciones de transporte CSRF PHP 8.4.24, 34 de envío con dobles, 21 de persistencia con PDO simulado y validadores auxiliares reducidos; 2091 comprobaciones V8 con dobles DOM/API (1072 invitado, 945 arte, 27 enlace privado, 23 fecha principal, 10 consentimiento y 14 correo). Total 3095, incluye regresiones; suites PHP focalizadas cotejadas con blobs Git. HTML invitado regenerado, HTML artístico idéntico. Nuevas pruebas de ruta y montaje versionadas; ejecución integral PHP 8.5/MariaDB/SMTP pendiente.
- 61 DT abiertas; 50 bases/150 variantes/0 aprobadas. NO-GO.

## v0.62.0 — 2026-12-14, calendario principal autorizado y supresión de invitaciones

- Supresión global 024 obligatoria también para correo individual de invitación: última lectura independiente tras reserva y reautorización, sin motivo expuesto, sin handoff ante bloqueo/error o presupuesto agotado. No equivale a consentimiento verificable.
- Fecha principal compartible explícitamente por propietario mediante selección CAS de revisión horaria inmutable, revisión publicada y versión de política. Lectura pública/privada autorizada, ICS con UID estable/SEQUENCE y acciones Google/Outlook/Microsoft con confirmación. Cambios privados no se publican automáticamente; retirada conserva secuencia. 027 borrador, feature flag desactivado por defecto.
- Evidencia focalizada: 2104 checks V8 con DOM/API/URL/base64 simulados (1072 invitado, 945 arte, 27 enlace privado, 10 correo, 30 detalles, 20 nuevo UI); 29 PHP de envío con store/transporte/política dobles y puerto reducido, 32 ICS con dependencias reales, 17 persistencia con PDO simulado y dos validadores de billing reducidos. Fuentes/suites PHP seleccionadas cotejadas por SHA. Total 2182 checks de esta intervención, incluye regresiones; no SQL, SMTP, proveedores, recorrido HTTP completo ni PHP 8.5. Rutas y casos de integración versionados pero no ejecutados integralmente.
- 61 DT abiertas, 50 bases/150 variantes/0 aprobación comercial; índice público y migraciones activas intactos. NO-GO. Pendientes ejecutables y auditoría exhaustiva no agotados.

Ver [89](docs/89-calendario-publicado.md).

## v0.62.0 — 2026-12-14, entrega de invitaciones y calendario

- Enlace manual de un solo canje, limpieza de fragmento y POST explícito; código separado disponible.
- Reloj final de emisión/canje y acciones de calendario de agenda compartida.
- Envío único opcional con 026, reserva, segunda autorización, fencing, cuotas y panel de historial. Sin SMTP ni migración aplicados.
- 945 artwork + 1072 guest en V8 con DOM/base64 simulados; 27 controles del parser de fragmentos, 30 controles de detalles con dobles DOM/API/URL y 13 comprobaciones adicionales de enlaces y confirmación (incluyen cobertura superpuesta); 10 de UI de correo con dobles. PHP 8.4.24 E_ALL: 10 controles focalizados del reloj y 14 del store con blobs exactos y PDO/snapshot simulados; 24 de servicio con fuente y suite exactas, transporte y store dobles, declaración de puerto reducida. No checkout completo, PHP 8.5, SMTP real, SQL real, navegador de recorrido integral ni CI. [88](docs/88-entrega-invitaciones.md).

## v0.62.0 — 2026-12-14, formatos físicos y descargas autorizadas

- Hojas artísticas 90×50 y 50×90 mm con QR nominal 20 mm y control geométrico; cinco presets CLI.
- Descargas PDF/PNG/JPG de publicación pública, adaptador opcional de proceso aislado y segunda autorización con revisión/política/hash.
- Dos hojas privadas digitales, seis descargas con opt-in independiente y grant fresco, aviso de copia no revocable e idioma ES/EN/PT negociado.
- 945 + 1072 checks V8, 21 salidas reales de fixture reducido Chromium en dos ejecuciones, 23 checks PHP de proceso sintético, 28 de ruta pública y 38 de privada en harness reducido. Sin gates externos ni aceptación visual, NO-GO. Ver docs/87.

## v0.62.0 — 2026-12-14, exportación artística y vista privada de invitado

- CLI offline de operador, PDF con enlace URI y raster de hoja artística, formatos digital vertical/cuadrado y postal; presupuesto, verificación de geometría y escritura sin sobrescribir.
- Dos rutas públicas con proporciones 9:16/1:1 y opción de impresión; renderer compartido con CLI.
- Ruta artística privada de invitado con grant vigente y proyección mínima, sin QR ni exportación privada; enlace en vista de invitado sólo tras autorización.
- 942 + 1069 comprobaciones V8 focalizadas, nueve archivos de fixture Chromium y 27 comprobaciones de maqueta reducida; QA integral pendiente. NO-GO. Ver docs/87.

## v0.62.0 — 2026-12-13, arte publicado y postal con QR

- Generador compartido de Studio/guest/artwork, dos rutas artísticas públicas de laboratorio con proyección minimizada y CSP sin red.
- Postal nominal 100 × 150 mm, QR local, comprobación de dimensiones/desbordamiento y advertencia al imprimir; no sustituye formatos HTML anteriores.
- Regresiones de 150 variantes, rutas, impresión y reserva mail-preferences-lab; corregido contador de combinaciones de tarjeta/preview.
- 961 comprobaciones focalizadas con alcance indicado en docs/86. Sin nuevos diseños ni aceptación comercial. NO-GO.

## v0.62.0 — 2026-12-13, supresión y baja externa de correo opcional

- Registro global 024, precedencia conservadora de motivos, CAS de liberación operativa, corte de avisos antiguos y comprobación final antes de SMTP.
- Capacidades opacas 025, purga acotada y ruta de laboratorio sin cookies: GET inerte y POST explícito, no dirección ni bearer en query. Enlace sólo en modo CLI explícito.
- Proyección mailSuppressed y aviso en panel propietario; no sustituye el consentimiento por evento. Regresiones y ampliación del ejercicio MariaDB desechable.
- 89 comprobaciones focalizadas; 024–025 sin aplicar, sin envío ni montaje real. NO-GO.

## v0.62.0 — 2026-12-13, entrega Remember de laboratorio

- Cola separada, encolado explícito, comercio/ambiente, fencing, supresión de pendientes y cuarentena de leases vencidos.
- Revalidación de derecho publicado, propietario, consentimiento, versión de regla, fecha de publicación y cambios de ancla antes de resolver dirección. Reserva temporal de 50 s.
- Worker exclusivo de categoría Remember con textos ES/EN/PT, historial privado, CLI de evento y barrido con cursor durable y cuotas compartidas.
- 022–023 borradores; 415 comprobaciones focalizadas aprobadas, sin correo real ni SQL. NO-GO.

## v0.62.0 — 2026-12-13, fecha principal y planificación persistente de Remember

- Fecha privada estructurada, edición/limpieza versionada y ancla Remember; ICS privado de evento separado del cronograma.
- Reglas privadas CRUD, validación estricta, tombstones y límite de revisiones. Consentimiento específico de correo del propietario, opt-out independiente.
- Ledger de ocurrencias y CLI explícita de un evento, ventana 15 min, dedupe estable sin reenvío. SQL 018–021 sólo borradores. Sin worker de entrega ni cambios al índice público.
- 433 comprobaciones focalizadas aprobadas, alcance y límites en docs/10. NO-GO.

## v0.62.0 — 2026-12-13, segmentación SEO, vencimiento final y Remember

- Sitemap index fijo de 256 particiones y rutas XML exactas, cuota HMAC separada, Retry-After ante 429. Sin montaje ni activación comercial.
- Lectura pública, detalles de invitados y sitemap vuelven a consultar reloj DB antes de devolver resultado; fallan cerrado ante retroceso o vencimiento. No certifica revocación concurrente.
- Emisor privado admite los dos CSV y el ICS con parejas MIME/nombre fijas y sin headers duplicados; fixture carga dependencia CSV de regalos.
- Remember: cálculo de ocurrencias IANA, día local/hora transcurrida, saltos y pliegues DST, horarios silenciosos, previsualización privada por evento con CSRF y cuota. Sin persistencia ni envío.
- Evidencia focalizada: 1517 comprobaciones (incluidas regresiones), con alcance descrito en docs/10 y docs/70. No se aplican migraciones ni se desbloquea public/index.php.

## v0.62.0 — 2026-12-13, integración de tarjetas, QR, agenda e integridad de publicación

- Rutas GET de laboratorio para dos tarjetas digitales, tres imprimibles y QR PNG; autorización pública por solicitud, advertencia de destino canónico no montado, cabeceras no-store/noindex y rechazo de PNG inválido.
- Tarjetas con colores y datos de la revisión publicada, escape y validación estrictos; aún sin reproducción completa del arte ni PDF.
- Lector público y sitemap reutilizan PdoPublishedRevision: ámbito, schema_version, SHA-256, máximo 2 MiB por revisión y validador Studio; sitemap limitado además a 32 MiB de revisión acumulada.
- Cronograma ICS puntual de invitados, filtrado guests, UID separado del propietario, UTC, folding UTF-8, control de sesión/permiso y cuota; vista regenerada con enlace y aviso.
- Regresiones de rutas, seguridad, persistencia doble, UI y QR en longitud canónica máxima de 134 bytes. Evidencia focalizada y límites en docs/10 y docs/70. No se modifica el índice público ni se aplican migraciones.

## v0.62.0 — 2026-12-13, sitemap y QR local

- URL pública canónica compartida por metadata, sitemap y QR; rechaza slugs reservados, ambiguos, query y fragmentos.
- Sitemap XML de eventos con política de indexación, snapshot PDO de sólo lectura, filtro de derechos y vencimiento final; máximo 500 candidatos, fail-closed, sin montaje público.
- QR Model 2 versiones 3–8, ECC M, byte mode, Reed–Solomon, ocho máscaras, zona blanca de cuatro módulos y PNG con zlib. Sustituye el adaptador experimental Endroid/GD.
- Regresiones de política, store, tarjetas y escaneo independiente; dependencias QA fijadas por versión directa. Corrección del subtotal editorial SEO: 740 asignadas, 260 por asignar dentro de la meta 1.000. No se aplica SQL ni se habilita producción.

## v0.62.0 — 2026-12-13, endurecimiento de compatibilidad y contratos

- OIDC: eliminar cierre cURL deprecado; validar contexto del callback antes de consumir el intento y prueba local antes de intercambiar el código.
- Mercado Pago: protocolos HTTPS mediante opciones de cadena, redirects deshabilitados explícitamente y fallo controlado sin extensión cURL.
- QA: preflight de libcurl >= 7.85.0; runner estricto, rechazo de Python optimizado y argumentos Studio desconocidos.
- Studio: invariantes del manifiesto no eludibles con optimización; cotejo exacto de IDs, nombres, familias, proyectos y estilos con el catálogo.
- Invitados: fechas civiles UTC estrictas, vista regenerada y regresión de agenda. Evidencia y limitaciones en docs/10 y docs/70. Sin migraciones ni lanzamiento.

- Formularios invitados de mensajes y deseos con reintento idempotente y paginación.

- API paginada de deseos aprobados y envío idempotente de mensajes con CSRF separado.

- Bandeja invitada con deduplicación por credencial/solicitud y aviso transaccional.

- Formulario RSVP familiar integrado en micrositio con recarga de conflicto y prueba Chromium aislada.

- API RSVP familiar con sesión de invitado, CSRF específico y cuotas.

- RSVP invitado vinculado a familia con CAS y outbox transaccional; ver docs/13.

- Conservación de indexación, enlace de invitado sin secreto y limpieza de metadatos del panel.

- Montaje sandbox de API y vistas de publicación; ver docs/13.

- Vista de invitado de sólo lectura generada desde el renderer del Studio; ver docs/13.

- Panel de publicación y credenciales con intercambio de JSON, CAS y prueba Chromium; ver docs/13.

- API owner de borradores, publicación y credenciales con CSRF separado; ver docs/13.

- Inventario privado de credenciales de invitados; ver docs/13.

## v0.62.0 — cierre de sesión de invitado y runtime
- POST /guest-event-lab/{workspace}/{event}/leave: cuerpo vacío, origen exacto y cuota POST; revoca sólo sesión de invitado canjeada en ámbito correcto bajo lock, cookie expirada sólo tras commit confirmado (o ausencia de cookie). Repetición sin efectos adicionales. No revoca sesiones de dueño ni otras invitaciones; 429/503 conservan cookie. Runtime fijo de publicación carga declaraciones sin I/O de red/DB/secretos ni despacho. 28 comprobaciones guest_access, 47 guest_event_router y 1 carga repetida, PHP 8.4.24 E_ALL; 10 nuevas respecto de las pruebas previas. Sin SQL real, HTTPS/browser, panel, renderer o activación pública; DT-005/006/040/048 abiertas.

## v0.62.0 — transporte de invitado de laboratorio
- GuestEventRouter de laboratorio: GET /guest-event-lab/{workspace}/{event} devuelve proyección autorizada y POST .../redeem acepta exactamente token=hex64 (70 bytes), con HTTPS/host y Origin canónicos, Fetch Metadata, sin forwarded, query, GET de canje ni redirecciones. Respuesta 204 Set-Cookie __Host-celebritte_guest_{event}, Secure/HttpOnly/Strict/Path=/, máx. 12 h; cookies de otras invitaciones/propietario no sirven. GET JSON no-store/noindex incluso para público, 404 uniforme, sin secreto en cuerpo. Cuotas HMAC por método: GET 120 global/30 IP/15 evento-IP, POST 30/10/5 por minuto, IPv6 /64; límites provisionales, falta calibrar NAT y saturación, tamaño agregado de cookies 8 KiB y UX de eliminación/canje. 41 comprobaciones PHP 8.4.24 E_ALL con backend y cuota simulados, lint y hashes exactos; no montado en entrada pública, ni navegador/servidor HTTPS/DB real. Falta panel de emisión/revocación y renderer final, entrega, observabilidad sin tokens y pruebas integrales. DT-005/006/040/048 abiertas.

## v0.62.0 — proyección autorizada de revisión publicada
- PdoPublishedEventReader obtiene derechos, revisión publicada, política y grant en una sola lectura repeatable-read/read-only; denegación no carga payload. Revalida SHA-256 y JSON canónico v1, proyecta sólo campos de render, bloques sin ID y arte del estilo activo (sin grupos, locks, arte de otros estilos o imágenes). No entrega borrador, credenciales, IDs de DB ni metadata privada. Texto sigue siendo literal y requiere escape contextual; no es renderer HTML ni ruta HTTP. 18 comprobaciones PHP 8.4.24 E_ALL con fixture Studio real y PDO simulado; lint y hashes cotejados. Pendientes HTML fiel a las 50 bases, transporte, SEO/media, QA real, derechos vigentes por request y no-store. DT-005/006/010/040 abiertas.

## v0.62.0 — credenciales de invitados persistentes
- PdoGuestAccess: emisión por dueño verificado de evento live privado o sólo invitación (este último requiere invitación del mismo evento), token aleatorio de 256 bits con digest persistido, TTL máximo 30 días limitado al derecho vigente, canje atómico de un solo uso por sesión independiente de máximo 12 h, revocación por dueño y lectura en el mismo snapshot de publicación. Cambio de policy_version, pérdida de derecho, vencimiento o revocación deniegan; borrado de invitación elimina sus grants por FK compuesta. Límite provisional de 5000 filas por evento, incluye revocados; retención y reemisión operativa pendientes. No autoriza RSVP ni mutaciones de invitado, no prueba identidad del portador, no genera enlaces ni cookies ni rutas HTTP. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado y Policy/Credentials exactos, lint, hashes cotejados. 009 sigue fuera del migrador; faltan motor real, pruebas concurrentes, cuota y entrega/POST/cookie segura, proyección de contenido, auditoría/retención, OTP opcional. DT-005/006/040 abiertas.

## v0.62.0 — transporte de runner Studio
- Runner Studio: 13 suites Python entregan el JS generado a Node por stdin UTF-8, no mediante un argumento -e sujeto a MAX_ARG_STRLEN; ajustado argv de inventario de láminas. Se reprodujo E2BIG con 200.000 bytes y la variante stdin completó conservando el argumento de inventario. Prueba del transporte, no ejecución integral de las 13 suites.

## v0.62.0 — publicación explícita y retirada
- PdoEventPublication: transición explícita bajo lock de evento y sesión OWNER vigente; valida revisión privada canónica, CAS de borrador y policy_version, derecho pagado/gratuito actual. Publicación actualiza puntero y política en una transacción; no-op estable, no indexación privada. Retirada elimina puntero sin exigir derecho vigente y bloquea republicación al alcanzar techo de versión; revisiones se conservan. Cualquier cambio real de revisión/visibilidad/indexación invalida grants previos mediante policy_version. 17 comprobaciones PHP 8.4.24 E_ALL con PDO simulado; lint y blobs cotejados. Sin ruta HTTP, render, SQL real ni autorización comercial.

## v0.62.0 — persistencia privada del Studio sin fotos
- Persistencia privada Studio sin fotos: validador PHP v1 generado a partir de manifiesto real (50 diseños, 2.208 fuentes/identificadores tipográficos, 1.206 originales), normalización JSON y límites 2 MiB/140.000 tokens estructurales, referencias de objetos/copias/grupos/locks y límites UTF-16. PdoStudioDraftStore: dueño/sesión actuales, revisión inmutable SHA-256, puntero CAS separado de publicación, carga read-only revalidada, no-op de mismo contenido, máximo provisional 100 revisiones/64 MiB por evento sin borrado automático. 52 comprobaciones PHP 8.4.24 E_ALL con PDO simulado y dos proyectos reales de fixture; lint y hashes exactos. Manifiesto generado en V8 desde las factories; paridad PHP de 50 bases preparada en test-all, no ejecutada. Fotos, integración HTTP/editor, cuota global/retención, SQL real y aprobación artística pendientes. DT-010/014/032/041 abiertas.

## v0.62.0 — snapshot de publicación y derechos
- Lectura transaccional de derechos con evidencia: MAX de vigencias activas, scope workspace/evento/merchant/entorno, estado APPROVED más binding aprobado sin devolución, o FREE_GRANTED más auditoría coherente. PdoPublicationSnapshot obtiene dueño activo/verificado, membresía, ciclo de vida, privacidad, policy_version, reloj DB y puntero de revisión en snapshot repeatable-read/read-only; Policy decide live/index. 008 bosqueja revisiones inmutables y puntero con FK compuesta; no existe todavía escritor/validador de proyecto ni renderer autorizado. No usar el resultado fuera de su snapshot para conceder acceso; lectura de contenido y grants debe ocurrir en la misma transacción. 25 comprobaciones PHP 8.4.24 E_ALL, PDO simulado y Policy exacta, lint y hashes cotejados. SQL real/8.5, publicación, revisión, media y credenciales invitadas pendientes. DT-005/006/007/010/022 abiertas.

## v0.62.0 — publicación gratuita auditada
- PdoFreePublication::grant: orden local de total cero, sesión/propietario actuales, flag global deshabilitado por defecto, precio habilitado con free_allowed y política versionada elegida por servidor. Vigencia, cupo total y por workspace bajo lock/CAS; derecho, auditoría y estado FREE_GRANTED atómicos, sin binding ni ledger de proveedor. Replay no afirma derecho vigente; nunca publica. 007 y cambios 005/006 fuera del migrador. 22 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; se ajustó lectura de órdenes y test de cancelación, no se reejecutó checkout en este incremento. Faltan administración RBAC, revocación gratuita auditada, lectura de derechos, SQL real y aprobación de reglas comerciales. Vigencia empieza al otorgar; cupo histórico por versión no se recicla por expiración. DT-022/007/009 abiertas.

## v0.62.0 — conciliación transaccional y derechos pagados
- Conciliación PDO interna con observación VerifiedPayment autenticada por futuro adaptador: lock de evento/orden, snapshot canónico, binding único por merchant/entorno/pago, ledger normalizado deduplicado, CAS y derecho pagado único por orden en una transacción. Aprobación concede duración cotizada desde procesamiento local confirmado; no publica. Devolución total/contracargo revocan sólo el derecho de la orden, cercan grants incrementando policy_version (suspensión segura si agotada); estados ambiguos se registran para revisión, no sobrescriben evidencia aceptada. Reserva de cupón no se libera por timeout ni rechazo remoto sin política final. 006 y claves compuestas de 005 son borradores, no se ejecutaron. 21 comprobaciones PHP 8.4.24 E_ALL, PDO simulado y lint, hashes exactos. Pendientes motor real, autorización de proveedor, inbox, operador de revisión, derechos gratuitos/renovación, snapshot de publicación, cuotas, concurrencia y rollback operativo. DT-007/022/005 abiertas.

## v0.62.0 — despacho durable de orden local
- PdoBillingDispatch::claim revalida propietario, sesión, evento, merchant/entorno/moneda, cotización canónica y aritmética histórica, scope y vigencia contra columnas persistidas; CAS DRAFT_ORDER→PENDING confirmado antes de permitir primer intento. Sólo CLAIMED devuelve referencia estable de orden; PENDING exige RECONCILE, sin reenvío ciego. Cero queda reservado para flujo interno gratuito; no publica, contacta proveedor ni libera cupones. El checksum no autentica un DB comprometido. 37 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint de tres archivos y hashes cotejados; SQL real, dispatcher Mercado Pago, reconciliación posterior a crash, ledger y derechos siguen pendientes. DT-007/020/022 abiertas; 005 permanece borrador.

## v0.62.0 — consolidación 2026-12-13
- Actualizado estado vigente, dependencias de billing, deuda y QA; 230 checks PHP focalizados y 10 checks V8 separados. 50 pilotos sin aprobación comercial; producción NO-GO.

## v0.62.0 — checkout transaccional interno
- Checkout interno PDO sobre borrador 005: propietario activo y verificado, sesión vigente y evento permitido bajo lock; precio y adicionales resueltos en servidor, snapshot JSON y SHA-256, idempotencia por evento y request key con fingerprint, una orden abierta por evento, reserva de cupón por contador bloqueado y CAS en la misma transacción de alta. Cero sólo con doble autorización explícita. Crea DRAFT_ORDER, nunca cobra, concede derechos ni publica; no libera reserva por simple expiración. Antes de habilitar un proveedor debe existir transición durable a PENDING, idempotencia externa y cancelación segura; no hay aún API pública ni admin writer. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; no prueba concurrencia ni SQL real. 005 permanece en database/drafts, fuera del migrador activo. DT-007/009/020/022 abiertas.

## v0.62.0 — decisiones de conciliación
- Motor puro de conciliación de pago verificado: BillingOrderState/VerifiedPayment/PaymentReconciliation. Compara referencia de orden, merchant, entorno, moneda, total minor-unit e ID ya vinculado; distingue replay, revisión antigua, conflictos de timestamp de proveedor y regresiones de devolución. Sólo pendiente válido y aprobado produce decisión GRANT_ONCE; observación repetida no concede. Devolución total/contracargo emiten decisión de revocar; parcial/desconocido, estados inconsistentes, segundo pago o aprobación tardía van a revisión. REVIEW no modifica derechos automáticamente; requiere política y operador. observedAt es revisión de proveedor, no recepción. 44 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. No existe aún consulta autenticada Mercado Pago, mapping de estados oficial, inbox, ledger SQL, ni concesión/revocación real; decisiones no son efectos. DT-007/020/022 abiertas.

## v0.62.0 — motor de cotizaciones
- Primer motor de cotización ejecutable: PriceVersion/CouponTerms/PriceQuote, términos confiables de servidor, ID de versión/evento/workspace, mercado/moneda configurados, base y adicionales en minor units enteros, cantidades acotadas, descuento fijo o puntos base, impuesto configurado sobre neto con redondeo half-up; total máximo 10^12 minor units. Cotización inmutable, orden de líneas determinista, TTL provisional 15 min limitado por vigencia de precio/cupón, total cero requiere autorización explícita. No inventa precios ni habilita mercados; verificar moneda, impuestos y rounding contractual antes de cobro. No consume cupón ni concede derecho. 36 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. Pendientes persistencia de catálogo/versiones/quotes, autorización, reserva atómica de cupón, orden, Mercado Pago, conciliación y aceptación PHP 8.5/DB; DT-007/009/020/022 abiertas.

## v0.62.0 — búsqueda en mis eventos
- Mis eventos: búsqueda por nombre/slug sin distinguir mayúsculas ni acentos, filtro de ciclo de vida combinado, contador y limpieza. Oculta tarjetas sin recrear formularios, preserva cambios sin guardar durante filtrado; no persistir filtros ni llamar a red. Revocación limpia filtros y DOM. 10 comprobaciones V8 sobre helpers exactos y compilación JS completa; prueba Chromium ampliada no ejecutada.

## v0.62.0 — formularios de varias pestañas
- Identidad: un GET login con cookie preauth válida reutiliza el binding anónimo y renueva Max-Age=600. Cada CSRF tiene su propio TTL de 600 s; no es de un solo uso. Cookies malformadas/duplicadas y presencia de sesión siguen rechazadas; login POST genera un bearer independiente y limpia preauth. Mejora pestañas secuenciales, no resuelve primera carga simultánea sin cookie, prefetch ni replay de una pareja anónima copiada. Pruebas de formulario y HTTP ampliadas; ejecución pendiente. DT-054 sigue abierta.

## v0.62.0 — exportación de regalos
- GET privado /organizer/{workspace}/{event}/wishlist.csv, mismo snapshot y cuota de propietario, no-store y attachment fijo. Hasta 500 ítems/3 MiB; columnas ID, título, descripción, cantidad, prioridad, estado y visibilidad. Prefijos visibles id:/text: y comillas CSV duplicadas para impedir interpretación de fórmulas al abrir el archivo; no exportar URLs, versiones ni actor. Incluye texto privado, no compartir sin autorización. 28 comprobaciones PHP 8.4.24 E_ALL con Wishlist real (blob cotejado), lint de renderer/suite y compilación JS aprobados. Router/HTTP ampliados sin ejecutar; falta aceptación 8.5/MariaDB. DT-059 abierta.

## v0.62.0 — recuperación de borradores archivados
- Recuperación de evento archivado privado: POST op=restore, versión CAS y sin campos adicionales, exige OWNER verificado, sesión vigente, ARCHIVED/PRIVATE/index_opt_in=0 bajo lock; restaura a DRAFT, incrementa policy_version y conserva slug/datos. Nunca publica ni concede derechos. UI con confirmación; oculta snapshot y CSRF anteriores durante recarga. Fixture, pruebas PDO/router/browser y ejercicio MariaDB ampliados; compilación JS completa aprobada. Pruebas PHP/browser integrales pendientes de ejecución; no habilitar producción.

## v0.62.0 — ubicación pública y fechas de calendario
- Calendario público: ubicación opcional aprobada de la misma revisión (texto UTF-8, máximo 300 puntos de código/1.200 bytes, sin controles); LOCATION escapado en ICS y parámetro location en enlaces Google/Outlook. Omitida por defecto. Rechaza años UTC fuera de 0001–9999, inicio/fin fraccionarios; DTSTAMP conserva precisión a segundos por RFC 5545. No concede permisos ni permite direcciones privadas. 41 comprobaciones PHP 8.4.24 E_ALL con metadata simulada, lint y hashes Git exactos cotejados; suite sharing ampliada sin ejecutar. Compatibilidad de proveedores y endpoint autorizado, cancelación, entrega real y PHP 8.5 siguen pendientes (DT-042).

- Regresión adicional de tiradores: 12 comprobaciones V8 del ciclo borrador/restauración/commit, rechazo de selección alterada, lock y revisión obsoleta. Se exige la selección exacta congelada para confirmar. Suite Chromium de los 50 pilotos preparada (escala, giro, cancelación, límite, undo/redo); no ejecutada, no acredita hit-testing real.

- Regresión de integración ajustada: identity_http exige cuota antes de revocación, prueba 429/503 sin revocar; identity_bootstrap verifica bucket HMAC de sesión en el store local. Se corrigió una aserción de botón deshabilitado en prueba Chromium de grupos. Estas suites integrales quedan preparadas, no ejecutadas aquí.

## v0.62.0 — cuota de logout
- Logout POST validado por origen/cookie/CSRF antes de cuota propia (120 global, 30 por IP / prefijo IPv6 /64 y 10 por digest de sesión por minuto, HMAC, namespace distinto del login). Peer proviene de IdentityPost. 429 si se agota; 503 si falla el store o revocación; no borrar cookies ni confirmar revocación en esos casos. Presupuesto separado, pero el mismo store puede saturarse o fallar; calibración y UX de reintento pendientes. AuthThrottle redacted en debug y serialización prohibida. PHP 8.4.24 E_ALL: 15 pruebas de cuota + 8 de gateway con dobles, lint de los dos componentes y hashes Git cotejados. Suite real de gateway ampliada no reejecutada; falta HTTP, DB y PHP 8.5. DT-036/043/044/048 permanecen abiertas.

## v0.62.0 — nombres de grupos y regresión de exportación
- Renombrado de grupos guardados desde el panel, por ID estable y sin alterar miembros ni transformaciones; botón/Enter, undo/redo mediante change, nombres de 1–48 unidades UTF-16, sin controles, bidi overrides o surrogates aislados. Importación v1 acepta nombres antiguos y personalizados, texto literal, sin HTML activo; se conservan grupos grandes importados previamente. Exportación HTML elimina tiradores grupales sin modificar DOM original. 143 comprobaciones de importación (50 bases), 34 de exportación estática simulada y compilación JS completa aprobadas en V8. Regresiones Chromium ampliadas, no ejecutadas; no cambiar estado de producción.

## v0.62.0 — tiradores grupales
- Tiradores grupales: cuadrado escala uniforme y círculo gira la selección de dos o más objetos desbloqueados dentro de un único SVG. Pivotes locales congelados, Shift cuantiza a 15°, límites atómicos, borrador inválido restaura todos; un gesto válido produce una entrada de historial, cancelación no escribe. Atlas derecho usa matriz local; selección entre atlas conserva botones/arrastre sin tirador común. El exportador HTML elimina los controles. 13 comprobaciones de aritmética ejecutadas en V8 sobre funciones exactas y compilación JS completa; aceptación de interacción Chromium pendiente. DT-013/014/041 siguen abiertas.

## v0.62.0 — ajuste de límites SVG
- Geometría aislada Chromium: Materia y Pequeño sol reprobaron inicialmente por y mínima -9 y -2,576; se corrigieron altura del bloque central y unión tronco/frondas, respectivamente. Cuatro combinaciones aprobadas (320/1100 px, 21/27 wrappers únicos, bounds finitos y sin overflow). Fragmento cotejado con Git 6cd63bef3dd452e0dbc2872283cbb63ebbc6e8b4. El recuento de objetos no cambia; los otros quince pilotos de los dos últimos lotes requieren ejecución de su prueba geométrica; no es QA integral ni aprobación artística.

## v0.62.0 — últimas doce bases del catálogo piloto
- Sueños de tinta (28 wrappers), Satín eléctrico (29 wrappers), Aurora real (25 wrappers), Cuento de liebres (22 wrappers), Pequeño sol (27 wrappers), Capilla de lino (26 wrappers), Jardín de fe (25 wrappers), Dos anillos (18 wrappers), Última página (28 wrappers), Materia (21 wrappers), Solsticio (23 wrappers), Máscara de Venecia (25 wrappers): 297 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 50 pilotos codificados, 0 por implementar como base, cero aprobados comercialmente. JS completo compilado; 52675 aserciones de factory en V8 con DOM simulado, 1152 wrappers recontados en 49 láminas, 5299 nodos validados contra atributos de exportación y 130 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas doce bases; aceptación artística y QA integral pendientes. Los tres niveles son perfiles de las bases, no 150 plantillas aprobadas.

## v0.62.0 — cinco nuevos pilotos
- La casa de las rosas (20 wrappers), Ballet de nubes (21 wrappers), Tren de caramelo (31 wrappers), Nido de lino (25 wrappers), Pan y espiga (28 wrappers): 125 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 38 pilotos, 12 por implementar, cero aprobados. JS completo compilado; 40673 aserciones de factory en V8 con DOM simulado, 855 wrappers recontados en 37 láminas, 4029 nodos validados contra atributos de exportación y 106 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas cinco bases; aceptación artística y QA integral pendientes.

## v0.62.0 — filtros del organizador
- Panel propietario: búsqueda de invitaciones por ID y filtro RSVP; búsqueda textual de mensajes insensible a mayúsculas/acentos y filtros combinables por tipo, moderación, lectura y archivo. Fecha UTC y estado visibles, contador accesible y limpieza. Sólo snapshot privado cargado; no persistencia, solicitudes adicionales ni markup de usuario. Ocultar conserva formularios sin guardar; recarga limpia la vista antes de revalidar sesión y reconstruir datos. Fragmento 9cbd83671a09059a6a4793b470b844e44cbf21f7: 18 comprobaciones Chromium aislado (incluida edición conservada, cero coincidencias y texto literal) y JS completo compilado V8. Suite HTTP/browser integrada ampliada, no ejecutada; DT-057 abierto por aceptación de DB, permisos A/B reales y flujo de invitados.

## v0.62.0 — cuatro nuevos pilotos
- Jardín secreto (21 wrappers), Opalina (25), Huellas gigantes (25) y Trazo futuro (32): 103 objetos raíz SVG originales, paletas, composiciones y movimiento propios; edición de objetos y vistas compartidas tarjeta/micrositio. 33 pilotos, 17 por implementar, cero aprobados. Fragmento exacto e8d608f49c38cc90801d3dcfc36aa0f9b84cd578: ocho comprobaciones geométricas Chromium aislado 320/1100 px, tras corregir ancho de selección de trazos verticales. JS completo compilado en V8, 33739 aserciones de factory con DOM simulado, 730 wrappers vectoriales recontados, 3337 nodos comprobados contra la lista de atributos de exportación; 96 aserciones de importación. QA integral del Studio y gate artístico 27/30 pendientes; no son aprobaciones comerciales.

## v0.62.0 — CSV privado de RSVP
- Exportación privada RSVP CSV desde el panel y GET exacto `/organizer/{workspace}/{event}/rsvp.csv`: sesión, origen, cuota y snapshot autorizado del propietario reutilizados; no-store, attachment fijo, hasta 5.000 filas y 512 KiB. Columnas ASCII fijas, ID prefijado `id:`, status y conteos coherentes con RsvpSummary; sin contactos, texto libre, tokens ni versiones. CSV vacío con encabezado; errores sin attachment. PHP 8.4.24 E_ALL: 20 comprobaciones del renderer y lint de renderer/suite aprobados; pruebas de router ampliadas no ejecutadas aquí. Sin aceptación PHP 8.5, HTTP/browser, MariaDB ni acceso público. DT-057 sigue abierta.

## v0.62.0 — fence de versión de acceso privado
- Policy::guestMayRead para PRIVATE/INVITE_ONLY exige coincidencia exacta de policyVersion entre snapshot confiable y grant, adicional a live, eventId, scope, expiración y no revocado. Versiones enteras 1..999999999999999999; null de snapshot incompleto deniega acceso privado, incluso si ambos faltan. PUBLIC y reglas de indexación conservan contrato. Volver a una visibilidad anterior no revalida un grant de versión vieja si persistencia incrementa la versión en cada transición. 2.653 aserciones de política pura ejecutadas en PHP 8.4.24 E_ALL: matriz 240 × 11 + 13 casos de versiones, cambios ida/vuelta, ausencia y extremos. Lint y blobs exactos cotejados. Falta resolver versiones/derechos/revisiones/grants mediante persistencia transaccional, emisión/canje/TTL/revocación y autorización HTTP; no se habilitan rutas ni se aplica SQL.

## v0.62.0 — horario local del organizador
- El cronograma de propietario incorpora conversor local explícito: zona IANA, fecha 2000–2100, segundos, selección primera/última ocurrencia ante hora repetida y rechazo de horas inexistentes. Enumeración de offsets de minuto en ±14h y verificación de campos mediante Intl/ICU, sin usar la zona implícita del servidor. Carga UTC existente con roundtrip, aplica ambos campos sólo si el intervalo es válido; no guarda hasta pulsar Guardar/Crear. Persiste UTC como antes: la zona elegida no queda guardada ni se reinterpreta automáticamente. No cambia esquema, router, autorización, ni el ICS. Depende de datos IANA del navegador; no certifica reglas futuras ni offsets históricos subminuto. 30 aserciones V8 con Intl real: Argentina, UTC, Nepal, extremos de zona, DST gaps/folds, Lord Howe, orden de intervalo, formatos, zonas inválidas y roundtrip. JavaScript completo compilado. Regresión HTTP/browser ampliada, no ejecutada. Aceptación PHP 8.5/MariaDB y navegadores objetivo pendiente.

## v0.62.0 — cuatro nuevas composiciones
- Olivos y piedra (20 wrappers), Crown Nocturne (30), Agua y paloma (17) y Álbum de una vida (14): 81 objetos nuevos, composiciones, paletas y perfiles de movimiento propios compartidos entre tarjeta y micrositio. 29 pilotos, 21 restantes, cero aprobados. 15.859 aserciones estructurales de factory V8 con DOM simulado y compatibilidad de atributos de exportación sobre 28 láminas, 627 wrappers recontados; 88 aserciones de importación para 29 bases y rechazos. Ocho casos de fragmentos SVG exactos en Chromium aislado 320/1100px; se corrigió un recorte de ramas de olivo y se reejecutaron los ocho (hash fragmento final 7bff246478f8cac2cead6be1a4eeaf1a113a4b46). JS completo compilado. Sin aceptación del Studio integral ni aprobación artística.

## v0.62.0 — exportación autónoma Studio
- Exportación local de la vista actual (tarjeta o micrositio) como HTML autónomo, desde el Studio. Conserva textos, colores, ilustraciones SVG, transformaciones y fotos locales; elimina botones, guías, IDs y metadatos de edición, fuerza movimiento desactivado, verifica el esquema y decodifica imágenes, rechaza cambios de revisión/modo durante la validación. CSP sin scripts ni red, lista positiva de elementos/atributos, CSS fijo, hasta 16 MiB; impresión desde navegador (sin formato físico certificado). No publica, no concede acceso, no ejecuta RSVP, no incluye QR ni enlaces activos; fuentes de biblioteca no embebidas, posible fallback, tamaños tipográficos explícitos se conservan desde el preview. JSON compacto ahora valida esquema y límite de 13 MiB antes de descargar. 32 aserciones V8 del límite de contenido con DOM simulado, inventario de atributos de 2.435 nodos SVG de las 24 láminas, 25 aserciones Chromium sobre fragmento exacto (hash Git e147d3f8d84014653901b77b32f98d6fa0e8aec7), DOM/validador de foto/CSS sintéticos: texto literal, foto PNG, transformación, exclusión de controles, CSP, 320/1100 px, impresión CSS. JS completo compilado. Suite integral card/site para las 25 bases preparada, no ejecutada.

## v0.62.0 — hito de 25 pilotos y membresía de grupos
- Arrecife feliz: mirilla submarina, banco de peces, corales, conchas y burbujas; 23 wrappers editables, composición, paleta y movimiento propios. 25 pilotos, 25 restantes, cero aprobados. 13.740 aserciones de factory V8 con DOM simulado sobre 24 láminas, 546 wrappers recontados; 80 aserciones del importador sobre 25 bases y rechazos. JavaScript completo compilado. Prueba geométrica Chromium ampliada, no ejecutada; gate artístico y QA integral pendientes.
- Grupos guardados: añadir/quitar selección de un grupo existente, sin robar miembros ajenos, truncar ni aplicar parcialmente; sólo objetos visibles y no bloqueados para las operaciones de membresía. Máximo 54 miembros al crear/ampliar y 27 grupos; al quedar menos de dos, se disuelve sin borrar objetos ni modificar locks. Un cambio de historial por operación, formato v1 sin cambios. Se conservan grupos grandes previamente importados, que pueden reducirse. 18 comprobaciones V8 del planificador; regresión browser ampliada, no ejecutada.

## v0.62.0 — presupuesto de historial Studio
- Historial undo/redo: máximo 16 estados y presupuesto estimado de 32 MiB de payload UTF-16 serializado por pila (hasta 64 MiB entre ambas; no es límite de heap). Cada snapshot se clona y su tamaño se cachea mientras permanece inmutable. Se descartan los más antiguos; un estado individual que excede el presupuesto vacía la pila destino para no conservar una secuencia discontinua. Al restaurar se invalida el tamaño cacheado. No afecta la copia manual ni el autoguardado. 12 comprobaciones V8 de límites, evicción, independencia y undo/redo; JS completo compilado. Integración de navegador pendiente.

## v0.62.0 — ampliación del catálogo
- Club terracota (22 wrappers) y Circo de papel (18) añaden composiciones originales, arte editable, perfiles de movimiento y estilos compartidos entre tarjeta y micrositio. Factory V8 con DOM simulado: 13.062 aserciones de estructura/atributos/determinismo/transformación sobre 23 láminas, 523 wrappers recontados. Esquema de importación: 78 aserciones sobre 24 bases y rechazos. JS completo compilado; regresión Chromium ampliada, no ejecutada. Sin aceptación artística ni visual integral.

## v0.62.0 — descarga privada del cronograma
- Exportación puntual del cronograma privado del organizador: GET /organizer/{workspace}/{event}/calendar.ics sobre snapshot propietario autorizado, cuota GET y controles de sesión/origen existentes. ICS UTC, UID determinista por ámbito/actividad, CLASS:PRIVATE, escape y folding UTF-8, 500 actividades y 512 KiB máximo, descarga attachment/no-store. Incluye sólo títulos e intervalos de las actividades autorizadas; no enlace público, token, invitado, mensaje ni metadatos de cobro. No sincronización, iTIP, SEQUENCE/cancelaciones ni borrado de copias importadas. 51 comprobaciones PHP 8.4.24 E_ALL del generador privado, lint y blobs cotejados (incluida dependencia EventSchedule); JS del panel compilado. Regresión de router ampliada, no ejecutada. Sin aceptación de runtime 8.5, MariaDB, SAPI ni clientes de calendario reales.

## v0.62.0 — autoguardado local Studio
- Autoguardado local voluntario, desactivado al abrir, ranura independiente de la copia manual, debounce 1,5 s después de edición/undo/redo, validación de esquema y fotos, confirmación de transacción, CAS por token, tombstone al eliminar y detención ante conflicto. No restaura automáticamente; exige recuperar/eliminar una copia de otra sesión antes de activar. Cambio/restablecimiento de plantilla e importación desactivan el autoguardado. 21 comprobaciones de controlador y CAS ejecutadas en V8 con IndexedDB serializado simulado; JavaScript completo compilado. Prueba multi-pestaña con IndexedDB real preparada, no ejecutada. Sin persistencia servidor ni certificación comercial.

## v0.62.0 — ensamblaje operativo de avisos
- Worker CLI con configuración privada, opt-in de ejecución, mutex y cuota global antes de reclamar. 51 comprobaciones PHP 8.4.24 de configuración, permisos/enlaces, exclusión mutua, redacción, cuota previa a claim y persistencia de presupuesto en archivos reales; blobs nuevos y dependencias FixedWindow/FileRateLimitStore cotejados. Lint de los tres PHP y rechazo CLI sin argumentos exit 2. No ejecución del worker contra DB o SMTP externo, ni aceptación 8.5.

## v0.62.0 — consentimiento y destino de avisos
- Borrador 003 separado, consentimiento por evento vinculado al propietario/correo verificado, CAS, lectura/proyección y panel opt-in, resolución final con fence y supresión de backlog. 35 comprobaciones de consentimiento y resolución con PDO simulado; 93 del worker actualizado y 55 del transporte TLS (reejecutadas) en PHP 8.4.24. Blobs de esas suites cotejados, sintaxis JS del panel compilada. Regresiones de router/read store/dashboard y laboratorio MariaDB ampliadas, no ejecutadas. Sin aceptación PHP 8.5, motor, concurrencia, SMTP externo o cron.

## v0.62.0 — transporte SMTP de laboratorio
- Transporte SMTP de TLS implícito (TLS 1.2/1.3, verificación de CA y hostname, AUTH PLAIN sólo dentro de TLS, MIME UTF-8/base64, tiempo acotado de I/O y clasificación de resultado final DATA). 55 comprobaciones ejecutadas en PHP 8.4.24 y servidor TLS sintético loopback; blobs exactos cotejados. No SMTP externo, no credenciales reales, no resolver persistente ni cron. El timeout de DNS del sistema puede exceder el plazo interno; no garantiza exactly-once.

## v0.62.0 — recuperación de proyectos Studio
- Importación JSON local v1, validación estricta de inventario, límites y referencias; reemplazo reversible y protección de lecturas obsoletas. Fotos comparten el control de formato, dimensiones y decodificación. 62 comprobaciones del esquema ejecutadas en V8 con factories reales y DOM simulado (16 round-trips base, capas y rechazos); 12 comprobaciones de imágenes y ocho de transacción asíncrona en Chromium aislado con adaptador simulado para la UI. JavaScript completo compilado. Regresión de navegador integral preparada, no ejecutada. No aceptación del esquema de servidor ni persistencia.

## v0.62.0 — backup streaming
- Formato V2 streaming: Sodium secretstream XChaCha20-Poly1305, bloques de 64 KiB, registro final obligatorio incluso para múltiplos exactos, máximo 1 GiB por artefacto. Verificación sin salida, restauración privada sin publicación hasta autenticar todo y cotejar EOF/identidad. V1 y sus comandos se conservan. PHP 8.4.24: lint de los dos PHP, 190 comprobaciones V2 y 50 V1 aprobadas, incluyendo 32 MiB + 19 bytes bajo memory_limit=12M, alteración/reordenamiento/truncamiento, clave errónea, formatos cruzados, permisos y limpieza. No se probó copia de 1 GiB completa ni SQL real; DT-008 abierto.

## v0.62.0 — incremento Studio de dos pilotos
- Grulla de papel y Estancia del sur: arte vectorial, estilos, tarjeta/micrositio, motivos y movimiento propios; 16/50 pilotos, 34 pendientes, 0 aprobados.
- Inventario compartido para las regresiones Studio y factory estática revalidada. Grulla de papel (22 wrappers SVG) y Estancia del sur (29): fragmentos exactos cotejados, Chromium aislado a 320/1100 px, límites geométricos y unicidad de IDs. Factory real de 15 láminas ejecutada en V8 con DOM simulado: 7076 aserciones de estructura/atributos/transformación/determinismo, 325 wrappers vectoriales recontados; 54 botánicos son evidencia histórica (379 total estimado). JavaScript completo compilado; inventario de 50 conceptos, 16 estilos/perfiles y órdenes de ocho bloques únicos, 34 pendientes y 0 aprobados. Regresiones de navegador ampliadas por inventario compartido, no ejecutadas integralmente. Sin gate artístico, contraste integral ni aprobación comercial.

## v0.62.0 — orquestación del outbox
- Worker acotado, contratos de store/resolver/transporte, mensajes ES/EN/PT, doble elegibilidad y manejo conservador de envío incierto. 81 comprobaciones con dobles en PHP 8.4.24. Sin SMTP ni cron activos; DT-058 abierto.

## v0.62.0 — incremento de preferencias del organizador

- Meta de asistencia y preferencia de deseos aprobados: validador, escritor PDO transaccional, lectura, API privada y panel de laboratorio integrados.
- Pruebas de contrato, CAS, autorización y valores límite; casos de navegador y MariaDB ampliados. PHP 8.4.24: 191 comprobaciones ejecutadas sobre los blobs exactos de las cinco suites afectadas (settings 41, lectura 23, router contenido 50, dashboard 31, escritor contenido 46); 50 adicionales del backup offline, total 241 de esta intervención. No sumar a las 340 históricas como una única corrida. Sintaxis JS del panel verificada en V8; regresión Chromium ampliada y casos MariaDB preparados, no ejecutados. Sin aceptación PHP 8.5 ni SQL real.
- Sin cambio de DDL, publicación ni estado de lanzamiento.


## 0.62.0 — 2026-12-11, backup offline de artefactos
- Cifrado autenticado Sodium, clave independiente, verificación y restauración sin sobreescritura, CLI privado y 50 comprobaciones sintéticas aprobadas en PHP 8.4.24.
- Integración del test en runner, contrato operativo [71](docs/71-backup-artefactos.md). DT-008 abierto: falta backup consistente, restore SQL real y aceptación PHP 8.5; NO-GO.

## 0.62.0 — 2026-12-11, incremento funcional del organizador
- CRUD agenda/wishlist, moderación de bandeja y gestión de invitaciones/cupos mediante API privada y UI; control de versión, sesión, CSRF y límites.
- Bootstrap PDO y ejercicio MariaDB aislado preparado; configuración privada con ruta canónica, permisos exactos, identidad de archivo y gate PHP 8.5 al conectar.
- PHP CLI 8.4.24, E_ALL y rechazo de diagnósticos: 14 suites del organizador reejecutadas, 340 comprobaciones aprobadas (acceso 18, router contenido 40, escritor contenido 45, dashboard 27, outbox 28, lectura 18, router RSVP 45, escritor RSVP 19, política outbox 18, agenda 14, wishlist 20, bandeja 18, resumen RSVP 15, intención 15). Configuración privada: 11 comprobaciones adicionales. Chromium sin red con puente HTTP a PHP loopback: CRUD de agenda y wishlist, moderación, lectura, cupos, RSVP, versión >2^53, conflicto, revocación, texto literal y 320px. Sin servidor MariaDB ni TLS real; el ejercicio desechable de DB pasó lint y rechazo de argumentos incorrectos, no ejecución SQL. No aceptación PHP 8.5 ni release integral.
- Auditoría documental y corrección de comentarios; sin cambios al catálogo ni cierre de gates.

## 0.56.0 — 2026-12-10
- Arrastre directo de varios objetos seleccionados, con límites conjuntos, restauración y undo atómico.
- Sintaxis y simulación comprobadas; prueba Chromium preparada no ejecutada. Sin nuevas bases ni aprobación comercial.


## 0.55.0 — 2026-12-10
- Grupos guardados y bloqueo de transformaciones en el panel de los doce pilotos, con historial y exportación local.
- Sintaxis y seis casos de lógica comprobados; navegador integral pendiente. Sin nuevas bases ni aprobación comercial.


## 0.54.0 — 2026-12-10
- Panel de capas visibles y selección múltiple con desplazamiento conjunto acotado, historial atómico y paridad tarjeta/portada.
- Sintaxis y seis casos lógicos comprobados; Playwright pendiente. Sin nuevas bases ni aprobación comercial.


## 0.53.0 — 2026-12-09
- Selección sin salto magnético y movimiento por botones/flechas con pasos de 1/10 unidades en los doce pilotos.
- Sintaxis y ocho casos lógicos comprobados; prueba de navegador preparada, no ejecutada. Sin nuevas bases ni aprobación comercial.


## 0.52.0 — 2026-12-09
- Guías magnéticas por eje para los doce pilotos, con tolerancia de seis píxeles, toggle y Alt para movimiento libre.
- Sintaxis y ocho casos matemáticos comprobados; Playwright pendiente. Sin nuevas bases ni aprobación comercial.


## 0.51.0 — 2026-12-09
- Extiende selección, arrastre y tiradores a once láminas; mantiene Herbario, inspector y rueda RGB.
- Sintaxis y seis casos matemáticos comprobados; Playwright pendiente. Sin nuevas bases ni aprobación comercial.


## 0.50.0 — 2026-12-09
- Tiradores de escala uniforme y rotación directa en Herbario, con origen local, Shift a 15°, historial y cancelación.
- Sintaxis y nueve casos matemáticos comprobados; Playwright pendiente. Sin nuevas bases ni aprobación comercial.


## 0.49.0 — 2026-12-09
- Modo de selección y arrastre directo de objetos botánicos con coordenadas SVG, cancelación y undo por gesto.
- Conserva 273 objetos editables por inspector; sintaxis y matemática comprobadas; Playwright pendiente.


## 0.48.0 — 2026-12-09
- Inspector individual de 219 objetos de once láminas: posición, escala, rotación, opacidad, orden, color y visibilidad. Conserva 54 objetos botánicos.
- Sintaxis JS, 11 estilos en DOM simulado y componente aislado en Chromium comprobados. Suite de Studio completa pendiente; sin nuevas bases ni aprobación comercial.

## 0.47.0 — 2026-12-09
- Inspector individual de 54 ornamentos de Herbario, con rueda cromática, transformaciones, orden y movimiento.
- Preserva colección vectorial de doce pilotos; sintaxis y DOM simulado comprobados, navegador pendiente.


## 0.46.0 — 2026-12-09
- Siete láminas SVG originales adicionales, once estilos con fábrica compartida y atlas botánico conservado; controles de escala/opacidad en los once estilos.
- Sintaxis JS y once árboles deterministas en DOM simulado comprobados; prueba estática reproducible Node preparada y regresiones Playwright actualizadas, no ejecutadas. Sin nuevas bases ni aprobación comercial.

## 0.45.0 — 2026-12-09
- Cuatro láminas originales de rosas, art déco, luna/cristales y atlas de viaje, compartidas entre tarjeta y portada, escala y opacidad editables.
- Se conserva íntegro el avance botánico 0.44. Sintaxis JS y cuatro SVG en DOM simulado comprobados; Playwright preparado, no ejecutado. Sin nuevas bases ni aprobación comercial.

## 0.44.0 — 2026-12-09
- Atlas botánico compartido por tarjeta y portada con capas RGB editables, densidades y animaciones finitas.
- Sintaxis JS comprobada; prueba Playwright preparada, no ejecutada. Sin nuevas bases ni aprobación comercial.


## 0.43.0 — 2026-12-09
- Rueda cromática, plano de saturación/luminosidad y selección por clic, arrastre o teclado sin sliders; conserva RGB/HEX y 30 recientes.
- Sin cambio en catálogo, fotos ni aprobación comercial; prueba de navegador ampliada, no ejecutada.


## 0.42.0 — 2026-12-09
- Foto compartida entre tarjeta y micrositio, visibilidad independiente en tarjeta, marcos temáticos y editables, ajuste y encuadre en dos ejes.
- Sintaxis JS comprobada; prueba Playwright de 24 combinaciones preparada, no ejecutada. Sin nuevas bases ni aprobación comercial.

## 0.41.0 — 2026-12-09
- Selector de color reutilizable RGB/HEX/nativo y 30 recientes compartidos con persistencia local.
- Sin sincronización de cuenta ni nueva ejecución de Chromium/PHP.


## 0.40.0 — 2026-12-09
- Inventario Fontsource de 2.192 familias, selector buscable, 16 pilas locales y controles tipográficos.
- Instalador reproducible local por familias o catálogo completo; fuentes aún no aprovisionadas.
- Sin nueva validación Chromium/PHP ni aprobación comercial.


## 0.39.0 — 2026-12-09
- Demo botánica independiente de tres niveles, enlazada desde Studio.
- QA local de 12 combinaciones; sin aprobación artística, sin publicación ni nuevas bases.


## 0.38.0 — 2026-12-09
- Conserva tarjeta y apertura 0.37.0; añade transiciones progresivas de sección y entrada avanzada.
- Doce perfiles de desplazamiento, control independiente, observador acotado; nueva prueba preparada, no ejecutada.


## 0.37.0 — 2026-12-09
- Vista previa de tarjeta para los 12 pilotos con apertura explícita, motivo temático, tres niveles y foco en el micrositio.
- Prueba Playwright de 72 combinaciones preparada; sintaxis JS comprobada, navegador no ejecutado. Sin nuevas bases ni aprobación comercial.

## 0.36.0 — 2026-12-09
- Doce motivos vectoriales y entradas temáticas para nivel avanzado; sin incremento del catálogo ni validación de navegador.

## 0.35.0 — 2026-12-09
- Tres perfiles visuales seleccionables en 12 pilotos, control de animaciones y reducción de movimiento.
- 50 bases / hasta 150 presentaciones; sin aprobación comercial ni nueva ejecución Chromium/PHP.


## 0.34.0 — 2026-12-09
- Corrección de cupos e hitos, restauración del gate 27/30.
- Estudios CSS de Postal del ayer y Luna de cristal; sin nuevos pilotos.
- Prueba de coherencia documental añadida; Chromium/PHP y revisión humana pendientes.

## 0.33.0 — 2026-12-09
- Meta comercial reducida de 310 a 50 diseños premium, 50 briefs individuales, 12 pilotos y 38 pendientes, 0 aprobados.
- Inventario v2, prueba estructural actualizada y estudios CSS de Noir doré y La gran función.
- Sin nueva ejecución de Chromium/PHP ni aprobación visual; no desplegar.

## 0.32.0 — 2026-12-09
- Dirección artística: cuatro pilotos refinados, dos con ornamentos vectoriales originales y editables en visibilidad, sin aumentar inventario.
- Prueba Chromium de 12 pilotos/24 vistas, texto, ornamentos y undo aprobada; nombres accesibles de controles corregidos.
- Gate de calidad visual frente a referencias comerciales, sin afirmar paridad; 12 pilotos, 298 por crear, 0 aprobados. Sin despliegue.

## 0.31.0 — 2026-12-08
- Primer lote de 12 plantillas piloto diferenciadas con editor offline, imágenes locales, bloques editables, undo/redo y export JSON.
- Inventario de 35 familias y 310 diseños objetivo, 12 pilotos, 298 por crear, 0 aprobados comercialmente.
- Smoke Chromium 144 (12 diseños, 24 vistas y edición/aislamiento) y prueba de inventario aprobados. Sin producción, persistencia, i18n completa ni despliegue.

## 0.30.0 — 2026-12-08
- Laboratorio MariaDB desechable en dos fases: migración y ejercicio de permisos, CHECK/FK, login, persistencia y logout.
- 80 aserciones de barreras aprobadas, tres PHP con lint y dos casos CLI de uso incorrecto. Flujo con motor aún no ejecutado.
- Documentación y deuda técnica sincronizadas. Sin cambios a 001 o entrada pública, sin despliegue.

## 0.29.0 — 2026-12-08
- Auditoría de objetos visibles, controles de restricciones en sesión y contrato directo de grants de login/logout con dos cuentas separadas.
- 97 aserciones sintéticas aprobadas; cuatro PHP validados. Adaptador PDO no ejecutado contra motor real; permisos efectivos no acreditados.
- Documentación, deuda técnica y comentarios del código nuevo actualizados. Sin cambios DDL, activación ni despliegue.

## 0.28.0 — 2026-12-08
- Auditoría de CHECK de expiración y ledger APPLIED con checksum fijado y fechas válidas; CLI integra topología, columnas e integridad.
- 52 aserciones sintéticas aprobadas; cuatro PHP validados, adaptador PDO no ejecutado contra motor real.
- Documentación y deuda técnica actualizadas. Sin DDL, activación ni despliegue.

## 0.27.0 — 2026-12-08
- Auditoría de 55 columnas y seis índices secundarios de 001 y ledger; CLI combina topología y columnas sin modificar esquema.
- 585 aserciones sintéticas aprobadas; adaptador PDO validado sintácticamente, no ejecutado en MariaDB.
- Documentación y deuda técnica actualizadas. Sin cambios DDL, activación pública ni despliegue.

## 0.26.0 — 2026-12-07
- Auditor parcial de topología 001 y ledger: tablas, motor, collation, claves primarias/únicas y FK locales ordenadas.
- 276 aserciones con metadatos sintéticos aprobadas; adaptador PDO y CLI preparados, sin ejecución contra motor real.
- Documentación y deuda técnica sincronizadas. Sin cambios DDL, activación pública ni despliegue.

## 0.25.0 — 2026-12-07
- Frontera privada IdentityEntry con gate previo al factory; se preserva la entrada bloqueada y ReleaseLayout de 0.24.0.
- 23 nuevas aserciones de contrato aprobadas y seis escenarios HTTP de regresión sobre el index remoto; sin integración habilitada real.
- Documentación completa y deuda técnica actualizadas; sin despliegue.

## 0.24.0 — 2026-12-07
- Entrada pública bloqueada incondicionalmente, configuración Apache candidata y verificador CLI de inventario de release.
- 28 aserciones nuevas y 11 escenarios HTTP de loopback aprobados; CLI verificado localmente. Sin corrida integral.
- Documentación y deuda técnica sincronizadas. Sin habilitación de identidad, Apache/FPM/TLS/DB/hosting real ni despliegue.

## 0.23.0 — 2026-12-07
- Aprovisionamiento offline create-only de identidad con CSPRNG, Argon2id, cuotas iniciales y validación del cargador; comando CLI sin secretos en salida.
- 33 aserciones nuevas, 73 regresiones PHP, 13 escenarios HTTP de loopback y 3 CLI aprobados; sin sobrescritura de estado.
- Documentación y deuda técnica sincronizadas. Sin rotación, DB real, hosting ni despliegue.

## 0.22.0 — 2026-12-07
- Smoke HTTP de loopback con bootstrap, router, cuotas, credenciales y emisor reales, TLS y store de sesión simulados.
- 13 escenarios HTTP aprobados y 73 aserciones PHP de regresión aprobadas. Comentario del formulario actualizado; sin nuevas aserciones PHP acumuladas.
- Documentación y deuda técnica sincronizadas. Sin front controller público, MariaDB, navegador, TLS real ni despliegue.

## 0.21.0 — 2026-12-07
- Carga fija de dependencias de identidad y prueba ejecutable del bootstrap con cuotas reales locales y persistencia de sesión simulada.
- Redacción del router y bloqueo de serialize; comentario del adaptador PDO actualizado.
- 23 aserciones nuevas y 50 de configuración reejecutadas, 73 aprobadas; falta PDO MySQL real, entrypoint y hosting. Sin despliegue.

## 0.20.0 — 2026-12-07
- IdentityConfig: layout privado fijo, claves separadas, validación de permisos/rutas/archivos/hash señuelo; 50 aserciones aprobadas.
- IdentityBootstrap: factory PDO y ensamblado de identidad definidos, lint aprobado; no ejecutados por falta de integración y PDO MySQL.
- Documentación completa y deuda técnica sincronizadas, preservando requisitos del panel organizador. Sin despliegue.

## 0.19.0 — 2026-12-07
- Contrato de panel organizador por evento: RSVP, mensajes, deseos, email de notificación, cronograma, objetivos manuales y wishlist.
- GoalProgress implementado y 93 aserciones nuevas aprobadas; sin procesamiento de dinero ni datos persistentes.
- Ruta de vuelo, documentación de módulos afectados y deuda técnica actualizadas; sin UI, SMTP, DB ni despliegue.

## 0.18.0 — 2026-12-07
- Router GET/POST de identidad, descriptor unificado y emisión SAPI con cookies separadas; 401 interno mapeado a 400 de formulario.
- 29 aserciones de contrato con dobles y 4 escenarios HTTP de loopback sintéticos aprobados; hashes cotejados. Sin reejecución integral.
- Documentación y deuda técnica sincronizadas. Sin front controller público, bootstrap real, DB ni despliegue.

## 0.17.0 — 2026-12-07
- Formularios GET de login/logout ES/EN/PT con preauth y CSRF, HTML fijo y cabeceras defensivas; recorrido interno GET/POST probado.
- 238 aserciones nuevas y 165 de HTTP reejecutadas: 403 aprobadas, hashes cotejados.
- Documentación y deuda técnica sincronizadas. Sin SAPI, front controller, navegador, DB real ni despliegue.

## 0.16.0 — 2026-12-07
- IdentityHttp integra lectura acotada, parser y gateway de login/logout; IdentityResponse valida cookies y describe cabeceras seguras sin emitir HTTP.
- 165 aserciones nuevas y 98 de parser reejecutadas: 263 aprobadas con stores simulados; hashes cotejados.
- Documentación y deuda técnica sincronizadas. Sin front controller, SAPI, navegador, MariaDB real ni producción.

## 0.15.0 — 2026-12-06
- Adaptador IdentityPost de entrada estricta para login/logout, formulario limitado y dispatch al gateway.
- 98 aserciones nuevas de parser aprobadas y lint; suites anteriores no reejecutadas. Sin ejecución de dispatch ni servidor HTTP real.
- Documentación completa y deuda técnica actualizadas; sin despliegue.

## 0.14.0 — 2026-12-06
- Gateway interno de login/logout que coordina HTTPS/CSRF, cuota, credenciales, cookies y revocación.
- 32 aserciones nuevas y 295 de transporte reejecutadas: 327 aprobadas; hashes cotejados.
- Documentación completa y deuda técnica actualizadas; sin rutas HTTP, navegador, DB real ni producción.

## 0.13.0 — 2026-12-06
- Helper SessionTransport con cookies host-only, parser estricto y CSRF HMAC por acción y binding.
- POST, Origin exacto y Fetch Metadata condicional; 295 aserciones nuevas y lint aprobados, hashes cotejados.
- Documentación completa revisada, contrato de transporte y deuda técnica. Sin endpoints, navegador, idle timeout ni despliegue.

## 0.12.0 — 2026-12-06
- Gate AuthThrottle, transición FixedWindow y almacén FileRateLimitStore de servidor único, HMAC, límites y fallo seguro.
- 91 aserciones nuevas aprobadas, incluidas 16 operaciones concurrentes locales con 8 permitidas y 8 denegadas; lint y hashes cotejados.
- Documentación completa revisada, contrato de cuotas y deuda técnica. Sin endpoints, pruebas Hostinger/carga ni despliegue.

## 0.11.0 — 2026-12-06
- Núcleo ShareMetadata para perfiles y eventos, meta tags sociales individuales y separación compartir/indexar.
- Tarjetas HTML clicables y de impresión con QR mediante encoder local; adaptador Endroid experimental sin dependencia instalada.
- CalendarInvitation genera ICS, Google Calendar, Outlook.com, Microsoft 365 y bloque de email.
- 1.538 aserciones nuevas aprobadas y QR sintético decodificado localmente; suites anteriores históricas.
- Documentación completa revisada, contrato de compartir/tarjetas/calendario y deuda técnica. Sin HTTP, SMTP, editor, PDF ni producción.

## 0.10.0 — 2026-12-06
- Recuperación interna PasswordReset y adaptador PDO experimental; tokens de propósito separado y TTL inicial 30 min.
- Consumo, cambio de hash y revocación global de sesiones/tokens pendientes en una transacción.
- 73 aserciones nuevas con PDO simulado y lint; suites anteriores no reejecutadas.
- Documentación sincronizada, contrato de recuperación y 39 tareas de deuda. Sin HTTP, entrega, rate limit ni MariaDB real; no desplegable.

## 0.9.0 — 2026-12-06
- Servicio interno de autenticación por contraseña y sesiones, puerto y adaptador PDO experimental.
- Comparación dummy, revalidación de hash bajo lock, token nuevo, expiración absoluta y logout individual.
- 25 aserciones nuevas con fake store y lint de tres PHP; suites anteriores no reejecutadas.
- Documentación revisada, contrato de sesiones y 37 tareas de deuda. Sin HTTP, rate limit, idle timeout, revocación global ni MariaDB real; no desplegable.

## 0.8.0 — 2026-12-06
- Servicio interno de verificación de correo y adaptador PDO experimental: digest, vigencia inicial 24 h, revocación y consumo condicional transaccional.
- 68 aserciones nuevas y 191 de registro reejecutadas (259); lint y hashes cotejados. Sin prueba de motor real.
- Documentación completa sincronizada, contrato de verificación y 34 tareas de deuda. Sin envío, outbox, endpoint ni despliegue.

## 0.7.0 — 2026-12-05
- Alta interna Registration, EmailKey, puerto RegistrationStore y adaptador PDO experimental con cuatro escrituras transaccionales.
- Política pura OwnerDraftAccess para dueño verificado; perfil privado por defecto, sin login ni verificación automática.
- 191 aserciones nuevas y 98 de migraciones reejecutadas: 289 en esta intervención. Lint y hashes cotejados; suites restantes históricas.
- Documentación completa revisada, contrato de alta y autorización, 32 tareas de deuda. Sin DB real ni endpoints; no desplegable.

## 0.6.0 — 2026-12-05
- Ejecutor restringido a 001 con SHA-256 fijo, adaptador PDO experimental, lock y ledger persistente.
- Bloqueo ante DDL parcial, LF para migraciones y runner de pruebas ampliado.
- 98 aserciones nuevas con backend simulado; lint y hashes cotejados. Suites previas no reejecutadas.
- Documentación revisada, runbook y 30 tareas de deuda. Sin CLI de aplicación ni MariaDB real; no desplegable.

## 0.5.0 — 2026-12-05
- Configuración JSON privada, PDO MySQL local y probe CLI.
- Inventario SHA-256 y planificación de migraciones; sin ejecutor ni ledger persistente.
- 41 nuevas aserciones y lint de cinco PHP aprobados; suites anteriores no reejecutadas.
- 19 documentos revisados, nuevo contrato de infraestructura, 28 tareas de deuda registradas.
- Sin conexión MariaDB real ni despliegue.

## 0.4.0 — 2026-12-05
- Primitivas de identidad: Argon2id, tokens CSPRNG/digest y validación de perfiles.
- Migración 001 inicial para nueve tablas; no ejecutada.
- Preflight CLI, runner actualizado, 143 aserciones nuevas y 1.920 existentes aprobadas localmente.
- Documentación completa sincronizada; 26 tareas de deuda registradas. No desplegable.

## 0.3.0 — 2026-12-05
- Marca definitiva Celebritte y repositorio vonvivant/celebritte.com; importación de snapshot, no del historial Git local original.
- Namespace del núcleo y tests actualizado a Celebritte; 1.920 aserciones locales con PHP 8.4.24.
- Decisiones confirmadas: Hostinger compartido, LATAM, pago por evento + adicionales, duración y publicación gratuita configurables, email/Google/Microsoft, ES/EN/PT y 310 plantillas obligatorias al lanzamiento.
- Documentación revisada, preflight Hostinger, internacionalización y deuda de lanzamiento.
- No hay despliegue, base de datos, autenticación ni pago real.

## 0.2.0 — 2026-12-05
- Núcleo PHP tipado de acceso, publicación e indexación.
- Matriz de 1.920 aserciones, runner local, SECURITY, contrato y deuda.

## 0.1.0 — 2026-12-05
- Especificación, 310 plantillas objetivo, SEO/GEO, multievento, editor gratuito y monetización.

## QA complementario 0.8.0 — 2026-12-06
Se conserva la vigencia provisional de 24 h del código publicado. Se verificaron los blobs de la versión remota y se reejecutaron sus 68 aserciones de verificación y 191 de registro; luego se agregaron cinco aserciones para commit incierto durante consumo e identificador inválido sin acceso al store. Suite final: 73 + 191 = 264 comprobaciones ejecutadas y aprobadas con PHP 8.4.24; 2.202 de otras suites son evidencia histórica (2.466 acumuladas). Sin DB real ni cierre de DT-026/031/033/034. No desplegable.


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


## 0.62.0 — incremento de persistencia y catálogo
Añadidos OutboxPolicy, borrador SQL 002, lectura PDO y escritura RSVP atómica con outbox. Corrección de duplicación grupal; dos pilotos Villa Limone y Atelier marfil; 55 objetos nuevos. Runner unificado PHP 8.5/HTTP/Studio y ajuste de regresiones. Ejecutadas 50 comprobaciones PHP (18+15+17), 15 Node de extractos, cuatro combinaciones Chromium de arte aislado y rechazo de runner PHP 8.4. No MariaDB/8.5/QA integral; 14 pilotos, 36 por crear, 0 aprobados. Ver [estado vigente](docs/70-estado-vigente.md).

## 0.62.0 — integración privada del organizador

- Runner PHP estricto y corrección del DOM simulado de la fábrica SVG.
- Outbox con claim, lease, fencing, elegibilidad y cuarentena.
- Revalidación de sesión dentro de lectura y escritura SQL; versiones decimales sin pérdida de precisión.
- API privada, CSRF, cuotas y emisión HTTP; dashboard de laboratorio y edición RSVP con conflicto y revocación.
- Regresión consolidada: 250 checks PHP 8.4.24, siete shell, 49 lógicos Studio, 13 láminas estáticas y recorrido loopback con Chromium sin red. Sin certificación PHP 8.5, DB real, SMTP ni producción. [Evidencia y pendientes](docs/70-estado-vigente.md).

### Studio: catálogo y cuota de duplicación

- Carta de obsidiana (20 wrappers) y Meridiano (43) incorporan arte original, perfiles, paletas, composición y movimientos propios, compartidos por tarjeta/micrositio. Los fragmentos exactos se verificaron en Chromium aislado a 320/1100 px (cuatro casos); la factory de 17 láminas pasó 10.115 aserciones estructurales en V8 con DOM simulado, 388 wrappers recontados. JavaScript completo compilado. 18 pilotos, 32 por implementar, cero aprobados. Gate artístico, contraste, licencias y QA integral pendientes.
- Duplicar una sección ahora revalida el presupuesto agregado de imágenes antes de modificar historial, IDs o estado. Ocho casos en V8 con cabeceras PNG sintéticas (límite, referencia extraña, sección sin imagen, datos inválidos y ausencia de mutación). Regresión Chromium con PNG reales preparada, no ejecutada en esta intervención.


### Metas monetarias del organizador

- Borrador 004 y adaptadores, historial de revisiones, CAS, proyección de recaudación y valor de referencia por tarjeta/persona/familia, formulario decimal exacto, sin checkout. 65 comprobaciones PHP 8.4.24 con E_ALL y PDO simulado, blobs de código/prueba y dependencia GoalProgress cotejados; 14 aserciones V8 de conversión exacta de importes y compilación JS completa. Pruebas de router, lectura, dashboard, navegador loopback y laboratorio MariaDB extendidas, no ejecutadas. No aceptación PHP 8.5 ni motor.


### Gestión de eventos propios

- Alta/listado/edición/archivo de borradores sobre 001, autorización revalidada, CAS, slug único, límite 500, CSRF separado, panel responsive; nuevas rutas reservadas. 48 comprobaciones PHP de dominio/PDO simulado y 27 de router real con backend sintético, PHP 8.4.24 E_ALL, hashes Git de código, suites y dependencias cotejados. Smoke Chromium sobre HTML exacto y fetch simulado: crear, editar, conflicto, archivo confirmado, texto literal, móvil 320px y revocación. Regresiones de identidad/CSRF, PHP loopback con navegador y ejercicio SQL ampliadas, no ejecutadas todavía; sin aceptación PHP 8.5/MariaDB.

### Catálogo: cuatro nuevas bases piloto
- Marea de perlas (28), Vinilo privado (27), Bosque de bolsillo (22) y Primera lluvia (18): cuatro composiciones, paletas y perfiles de movimiento propios con 95 nuevos wrappers originales. Fragmentos SVG exactos verificados en Chromium aislado a 320/1100 px (ocho casos); 12.257 aserciones de factory V8 con DOM simulado sobre 21 láminas, 483 wrappers recontados; JavaScript completo compilado. 22 pilotos, 28 por implementar, cero aprobados. No acredita QA integral ni aprobación artística.

Copia de recuperación local explícita de una sola ranura mediante IndexedDB, con guardar/reemplazar, recuperar y eliminar. No autoguardado, sincronización, cifrado ni recuperación automática; no se modifica edición al borrar. Revalida esquema y presupuesto de imágenes, espera confirmación de transacción y protege contra restauración obsoleta. 12 escenarios aislados en Chromium con IndexedDB/editor/importador simulados; JS completo compilado. Prueba integral con almacenamiento real preparada pero no ejecutada: navegación HTTP/file bloqueada en este entorno. No equivale a persistencia de servidor.


Evidencia posterior: suite owner_events.php ejecutada localmente sobre las clases exactas verificadas por hashes 10f7dc9057861675a869010c9930750fd16c8c89 y d3e2a8399b0568660ae4a5d225b8686f1649db6b. La primera ejecución detectó un fixture de ausencia que esperaba DRAFT en vez de ARCHIVED; se corrigió, se reejecutó con PHP 8.4.24 E_ALL y pasaron 58 comprobaciones, más lint. PDO simulado, no motor real, HTTP ni navegador. Suite corregida a6010e0d8da9880c5c1823fabb5260a517cd3126.


Evidencia adicional: 19 comprobaciones PHP 8.4.24 E_ALL de pestañas preauth con IdentityForm y SessionTransport reales, hashes e5827af5a2dc7297383452c5a450c0de82f4b62f y 3d5e9c3f674f1e25a0865ce551dfcad21137c471, lint aprobado. Prueba preauth_tabs.php integrada en test.sh; owner_events_filters.py en test-all.sh. No es aceptación del POST real, navegador o 8.5.


## Incremento: cancelación local de orden

Cancelación interna DRAFT_ORDER por propietario vigente (también evento archivado), scope de workspace/evento/merchant/entorno/moneda, lock y CAS, liberación atómica del cupón y replay sin doble decremento. PENDING/REVIEW y otros estados no permiten cancelación local. Invariante obligatorio futuro: confirmar PENDING durable antes de cualquier despacho remoto. 45 comprobaciones de checkout (25 previas + 20 nuevas), PHP 8.4.24 E_ALL y lint, PDO simulado; falta prueba SQL real, concurrencia y exposición HTTP. No activa cobros ni derechos.


## Incremento — agenda y lista de deseos de invitados

Agenda y wishlist dinámicas de invitado: GET /guest-event-lab/{workspace}/{event}/details, sólo lectura, no-store, cuota GET existente y snapshot repeatable-read con derecho vigente y grant cuando la visibilidad lo exige. Se consultan únicamente filas guests del mismo evento; en evento PUBLIC son visibles a visitantes públicos. Proyección sin IDs, versiones, actores ni prioridades; máximo 500 filas por colección, fechas UTC, enlaces HTTPS sin credenciales, sin reserva ni compra. Botones de consulta en bloques agenda/gifts, texto literal, se descarta el resultado al recargar o cambiar vista. No se cambia DDL ni entrada pública. Renderer generado y 1056 comprobaciones estructurales V8 con DOM doble aprobadas; casos PDO/router nuevos aún no ejecutados en PHP. Falta MariaDB/8.5, navegador integral, traducciones y aceptación de política comercial; DT-005/006/057/059 abiertas.


### Verificación de agenda y wishlist

PHP 8.4.24 E_ALL: 19 comprobaciones de proyección pura aprobadas y lint de EventSchedule, Wishlist y PdoGuestDetails sobre blobs cotejados con Git. Suite incorporada al runner (sólo cambia la ruta relativa de require respecto de la copia local). Compilación JS del panel organizador aprobada; se agregó advertencia de visibilidad: los elementos compartidos en un evento público se exponen a sus visitantes. Pruebas PDO/router/montaje nuevas no reejecutadas; prueba aislada adicional del cliente no completada por ausencia de API URL en el entorno V8 del conector; navegador real y MariaDB pendientes. Sin cierre de DT ni activación pública.


## Recuperación manual de identificador de envío

El formulario emite un ID de reintento aleatorio de 128 bits antes de enviar. El invitado puede guardarlo manualmente y, con la misma credencial, volver a ingresar ese ID, tipo y texto exacto después de cerrar/reabrir. El servidor conserva la comprobación de hash e idempotencia por grant: mismo ID y contenido es replay, mismo ID y contenido distinto es conflicto si existe recibo. No guarda mensaje, hash ni código en almacenamiento local, no usa URL y no concede acceso; no es un sistema de recuperación automática. ID inválido bloquea POST, el campo queda de sólo lectura durante un envío incierto, éxito/descartar renuevan el ID. Regresión Chromium ampliada, aún no ejecutada. Renderer regenerado, compilación y 1056 checks estructurales V8 aprobados (regresión repetida, no sumar). El test aislado de agenda/wishlist se completó en Node 22 con 13 checks aprobados sobre funciones copiadas del cliente, DOM/API dobles y URL nativa; se añade al runner integral. Pendientes navegador integral, recuperación automática segura y SQL real; sin cierre de DT ni activación pública.


## Guardado directo del Studio privado

Ruta de laboratorio `/owner-studio-lab/{workspace}/{event}` con shell fijo, cookie owner presente y API de borrador existente que revalida sesión, workspace y evento. El piloto offline conserva connect-src none; únicamente el shell privado habilita same-origin y fotos locales data: para preview. Carga explícita, guardado sin fotografías de hasta 2 MiB, CSRF fresco, CAS decimal sin pérdida de precisión, sin publicación automática. Conflicto o respuesta incierta exige recargar; edición posterior a POST se conserva; no se habilita recuperación local en el shell autenticado para evitar mezcla de cuentas. En pagehide se elimina la vista y se invalida lectura; BFCache recarga. 13 comprobaciones V8 con DOM/API dobles aprobadas, compilación de ambos scripts y renderer invitado idéntico. Pruebas PHP de montaje ampliadas, aún sin ejecutar; pendiente navegador real, SQL/8.5, media y cuota/retención. DT-004/006/010/032/041 abiertas. Entrada pública 503 intacta.


## Historial y restauración de revisiones privadas

GET history devuelve hasta 100 revisiones del evento, sólo metadatos (ID, fecha UTC, bytes y marcas de borrador/publicación); POST restore exige CSRF de Studio, versión CAS y una revisión del mismo evento con hash y JSON canónico revalidados. Mueve únicamente el puntero de borrador, incrementa versión sin copiar payload y sin modificar publicación, permisos ni cuotas; no elimina revisiones. Integrado al Studio con consulta explícita, confirmación, edición local intacta y recarga obligatoria antes de guardar. 21 comprobaciones V8 (13 de transporte previas + 8 nuevas de historial) aprobadas con dobles; compilación JS y renderer invitado sin deriva. Cuatro casos PDO adicionales preparados no ejecutados. Sin migración, retención destructiva, navegador real, SQL/8.5 ni cierre de DT. Entrada pública bloqueada.


## Ingesta PNG acotada para Studio

StudioPng valida PNG RGB/RGBA estático de 8 bits, sin entrelazado, dimensiones máximas 2048 y 1.048.576 píxeles, 512 KiB comprimidos, CRC y longitud de cada chunk, flujo zlib completo sin cola, tamaño descomprimido y filtros. Normaliza a IHDR/IDAT/IEND y elimina chunks auxiliares; no admite animación ni transparencia por color tRNS. No depende de GD. 25 comprobaciones PHP 8.4.24 E_ALL aprobadas y lint del componente; SHA de blob local 93182e818add87ff0d85bf35fd46f295e1cc3513. Aún no conectado al guardado en este commit; aceptación de integración, navegador, cuotas, 8.5 y SQL siguen abiertas. Entrada pública 503 intacta.


## Fotografías persistidas y publicadas (laboratorio)

Studio convierte una copia de las fotos locales a PNG RGB/RGBA mediante canvas, limita resolución y tamaño y conserva la edición original. El servidor normaliza PNG al guardar, elimina metadatos, valida hasta 4.194.304 píxeles agregados y 2 MiB de JSON; la lectura revalida el formato canónico sin recomprimir. El modelo invitado incluye media únicamente desde la revisión publicada y autorizada, no desde el borrador, con encuadre de portada y fotos de secciones. CSP permite sólo data: para imágenes del editor y vista invitado. JPEG/WebP se convierten en el editor; el API no acepta directamente esos formatos, ni animación, URLs o SVG aportado. La apariencia de color/resolución puede cambiar; no hay galería externa ni almacenamiento independiente. Las 25 pruebas PHP del codec previo fueron ejecutadas; casos PHP de integración preparados sin ejecutar. Regresión V8 21 checks Studio y 1056 renderer sin fotos aprobados, no prueban la conversión real con canvas ni el render con fotos. Pendientes pruebas integrales, carga, retención, cuarentena, 8.5/SQL y aceptación artística. DT-010/032/041 abiertas. Sin activación pública.


### Evidencia adicional del flujo de fotografías

Chromium real aislado: 12 comprobaciones de conversión JPEG/WebP/PNG con canvas, copia no destructiva, límites y decodificación del resultado. Tres PNG de ese navegador normalizados y revalidados por PHP 8.4.24; se cotejaron longitud y huella FNV-1a de las funciones copiadas con el remoto, y SHA Git del codec. Renderer V8: 1067 comprobaciones, incluidas 11 nuevas de media, encuadre, ocultación de foto en tarjeta y rechazo de formatos/URLs/shape no admitidos, con DOM doble. La regresión detectó y corrigió la ausencia de invitationPhoto en el generador. Test de conversión incorporado al runner integral; regresión PHP de router historial preparada, sin ejecutar. No equivale a integración SQL/HTTP real, carga, aprobación artística ni aceptación PHP 8.5. Sin cierre de DT.


## SSR público por slug (laboratorio)

GET /public-event-lab/{perfil}/{evento} resuelve slugs, propietario activo/verificado, derecho vigente, visibilidad PUBLIC, puntero y payload dentro del mismo snapshot. Perfil público opt-in sigue independiente de la visibilidad del evento; privados/no live devuelven 404 y no se resuelve cookie. Cuota por IP/global y hash de ruta antes de SQL. HTML semántico sin JavaScript, paleta validada, texto escapado y PNG normalizado; enlace a vista interactiva con arte completo y RSVP. Metadata ShareMetadata con canonical de contrato /perfil/evento, título/description OG/Twitter, sin imagen social hasta contar con asset aprobado. Sandbox siempre noindex/no-store, CSP sin scripts, canonical definitivo todavía no montado. 12 comprobaciones PHP 8.4.24 E_ALL del renderer con doble de metadata aprobadas y lint; SHA Git local 9aed67e9013d2b7fce9fc65656a00c942d3ca595. Suite real de metadata/SSR y rutas SQL nuevas preparadas, sin ejecutar. Pendiente fidelidad artística SSR, aceptación MariaDB/HTTP, rutas definitivas, sitemap y CMS. No se activa producción ni se cierra deuda.


## Adaptador Mercado Pago clásico (AR/ARS, no activado)

Se implementa transporte fijo HTTPS a api.mercadopago.com sin redirecciones ni proxy, respuesta acotada, creación de preferencia a partir de claim confirmado, importe decimal exacto, expiración, comprobación de referencia/vendedor y destino de checkout. Consulta autenticada de pagos normaliza estado, devolución, moneda, entorno y reloj del proveedor a VerifiedPayment. Firma HMAC del webhook con ID de query, request-id y timestamp en segundos o milisegundos, ventana de 300 s. No concede derechos por callback, no reintenta una creación incierta, no monta rutas ni realiza cobros. El producto Preferences clásico mantiene compatibilidad con el reconciliador por pago individual; documentación oficial recomienda Orders para nuevas integraciones, alternativa a decidir antes de activar y sin mezclar contratos. Referencias: https://www.mercadopago.com.ar/developers/es/reference/online-payments/checkout-pro-preferences/create-preference/post ; https://www.mercadopago.com.ar/developers/es/reference/online-payments/checkout-pro-preferences/get-payment/get ; https://www.mercadopago.com.ar/developers/es/docs/checkout-pro-preferences/additional-settings/optional-notifications . 49 checks PHP 8.4.24 aislados con dobles de transporte y clases de dominio mínimas; lint del adaptador; la suite registrada usa clases reales y queda pendiente de ejecución integral. Pendientes persistencia de preferencia, inbox durable, dedupe, worker, config segura, UI, credenciales/cURL y aceptación real. Sin cierre de DT, entrada pública 503.


## Recibo durable de preferencia y despacho

Nuevo borrador 011, tabla inmutable con referencia única por merchant/entorno/preferencia y FK a la orden. Orquestador MercadoPagoDispatch usa claim confirmado, I/O separado, persistencia del recibo y relectura con sesión/derechos actuales. Si se pierde respuesta o commit, retorna RECONCILE sin crear otra preferencia; sólo se entrega URL de recibo persistido para orden PENDING y cotización vigente. Se conserva recibo aun si se revoca dueño o llega webhook antes del commit; no otorga derechos. Se preparó regresión de orquestación de diez casos, no ejecutada aún; SQL/cURL reales, inbox durable, recuperación de preferencia ambigua, configuración y HTTP/UI siguen pendientes. 011 es borrador, no se altera el ejecutor ni public/index.php. DT-007/020 abiertas.


## Webhook e inbox durable (sin montar)

Ruta experimental estricta POST /mercadopago-webhook-lab con data.id y type=payment, firma HMAC, límite de cuerpo, cuota independiente y respuesta 200 sólo tras aceptación durable/replay idéntico. El cuerpo no acredita pago ni aporta scope. Borrador 012 guarda hash de request-id, payment ID y estado de trabajo por merchant/entorno; leases de 120 s, seis intentos, backoff y fencing por intento. Worker consulta GET autenticado y resuelve scope interno por orden; usa reconciliador existente, no crea cobros. Una caída tras conciliar es recuperable mediante ledger idempotente; replays con request-id nuevo pueden repetir lookup pero no entitlement. Casos de contrato HTTP/worker preparados sin ejecutar, SQL real y grants, recuperación de cola y retención, bootstrap/CLI, configuración, notificación de pruebas de proveedor y UI siguen pendientes. 012 no se ejecuta ni se modifica entrada pública. DT-007/020 abiertas.


## Configuración y worker sandbox explícitos

Declaraciones aisladas billing-runtime, configuración privada con permisos 0700/0400/0600, comprobación de identidad del archivo, claves separadas y prefijo TEST-, entorno sandbox obligatorio. CLI --check-config no conecta; --reconcile-sandbox exige PHP 8.5, cURL, DB MariaDB desechable celebritte_lab_* y columnas esperadas, batch máximo 10. No crea preferencias ni programa cron. El prefijo TEST- es una restricción deliberada de laboratorio y se debe contrastar con las credenciales de prueba de la cuenta antes de cualquier ejecución real. Regresión PHP de configuración preparada sin ejecutar. Evidencia local adicional: 49 checks de adaptador reejecutados con PriceQuote y PaymentReconciliation reales, 10 de despacho y 19 de webhook/worker con dobles de persistencia/transporte/claim/reconciliación. Coinciden SHA Git de fuentes y suites comprobadas; PDO/cURL real, montaje HTTP, UI, recuperación de preferencias ambiguas, retención y 8.5 siguen pendientes. 011/012 borradores, sin cierre de deuda ni activación comercial.


## Flujo comercial de propietario en laboratorio

Panel /owner-billing-panel-lab/{workspace}/{event} y API owner-billing-lab con overview, creación, cancelación local y despacho explícito. Lectura autorizada de precios AR/ARS activos, adicionales y órdenes (incluye la abierta); cálculo de importe exclusivamente en checkout existente, CSRF nuevo separado, cuota y revalidación de propietario. Enlace de pago sólo tras recibo registrado y estado PENDING vigente; retorno del navegador jamás acredita pago. Bootstrap y entrada sandbox separados, sin montar en índice público; configuración deshabilitada no crea preferencias. Cupón por ID técnico sólo de laboratorio, precio y orden se consultan en servidor; falta alta de precios/admin, cupón comercial y recuperación de preferencia ambigua. Compilación V8 de panel billing y publicación aprobada. Pendientes pruebas HTTP/SQL, cURL, navegador real y aceptación externa. Sin cierre de DT ni activación pública.


### Verificación y endurecimiento del laboratorio billing

49 comprobaciones de adaptador con clases de dominio reales, 10 de despacho, 19 de webhook/worker y 22 de configuración privada aprobadas en PHP 8.4.24 local (100 en total, no sumar repetición anterior). Se cotejaron hashes de fuentes/pruebas; las pruebas de despacho/inbox usan dobles de puertos y la de config carga subset de declaraciones. 10 comprobaciones V8 del modelo de panel, sin navegador. El montaje webhook ahora exige firma válida y shape de cuerpo antes de invocar fábrica PDO; bootstrap exige cURL si proveedor habilitado antes de cualquier claim. Se agregaron casos PHP de owner/montaje sin ejecutar. Pendientes suite completa, PDO real, HTTP, UI, pagos de prueba, recuperación de preferencia incierta, observabilidad y aceptación comercial. Sin cierre de DT ni activación pública.


## Seguridad administrativa: RBAC y MFA

Matriz de siete roles globales separada de OWNER de workspace; permisos conocidos explícitos, TOTP SHA-1 de seis dígitos/30 s con tolerancia ±1 y contador creciente; custodia de semilla XChaCha20-Poly1305 vinculada a usuario, llave externa. 40 checks PHP 8.4.24 E_ALL (incluye seis vectores RFC 6238 reducidos a seis dígitos), lint aprobado. Borrador 013 define principal, sesión administrativa vinculada a sesión base/generación y auditoría; sin administradores por defecto ni activación. Persistencia de elevación, step-up, cuotas, operaciones, recuperación/rotación y aceptación SQL pendientes. DT-003/009 abiertas.


## Elevación administrativa y escritura versionada de precios

PdoAdminAccess exige sesión base vigente, password actual y TOTP, revalida hash/rol/semilla bajo lock, consume contador y emite bearer administrativo independiente (sólo digest persistido, máximo 15 min y no más que la sesión base). Sustituye sesiones admin previas; cada operación verifica vínculo a base, generación y estado actual bajo lock; escritura requiere MFA de menos de cinco minutos. Auditoría transaccional, sin credenciales. PdoAdminPrices crea versión AR/ARS deshabilitada con adicionales y motivo, lista por cursor y cambia sólo disponibilidad CAS con bloqueo singleton 014 y rechazo de vigencias solapadas. No modifica términos históricos, derechos ni órdenes. Sin panel HTTP, cuota de elevación, aprovisionamiento, pruebas integradas ni aceptación SQL todavía; no habilitar. Borradores 013/014 no aplicados, DT-003/009 abiertas.


### Integración de límites y transporte de administración

Cuotas global/IP/sesión y cuenta antes de password/TOTP, namespace dedicado; cookie __Host-celebritte_admin Strict independiente, máximo 900 s, CSRF de elevación distinto de operaciones admin. Se corrige el uso de UNIX_TIMESTAMP(DATETIME(6)) a FLOOR para evitar decimales del driver. Además se corrige cuota webhook Mercado Pago 300/min incompatible con FixedWindow (máximo 120); queda 120 global/60 por IP y la regresión consume el motor real en memoria. No se montan rutas ni se aplican migraciones. Pruebas nuevas/actualizadas aún pendientes de ejecución.


## API y panel administrativo de precios (laboratorio)

Rutas exactas /admin-lab y shell /admin-panel-lab; sesión base + cookie admin Strict, CSRF por acción, reautenticación contraseña/TOTP, cuotas, listados paginados, creación de versiones deshabilitadas y disponibilidad CAS con motivo de auditoría. Sin asignación web de roles, sin gestión de credenciales en panel, sin entrada productiva. UI compilada en V8; falta ejecutar regresiones HTTP/SQL y navegador. El runtime y mount son privados, requieren factory confiable y habilitación explícita; no se modificó public/index.php. DT-003/009 siguen abiertas.


## Aprovisionamiento administrativo offline

Configuración privada sandbox, tres claves distintas, permisos y cotejo de archivos, cuotas dedicadas, factory limitado a DB MariaDB celebritte_lab_*. CLI de preparación de semilla Base32 en archivo privado 0600 exclusivo, alta/rotación con TOTP recibido por stdin, CAS de generación, usuario activo/verificado con password, revocación de sesiones y auditoría separada con UID del operador; deshabilitación explícita. El seed no se imprime ni se guarda en Git. El operador debe eliminar el archivo de enrolamiento tras confirmar el commit; no se borra automáticamente ante resultado incierto. No hay admin por defecto. Pendientes aceptación SQL, configuración/CLI y navegador reales, recuperación/rotación de llave maestra, revisión de custodia y flujo productivo. Sin cambios en índice público ni migraciones aplicadas.


### CAS administrativo sin ABA

Las versiones de precio incorporan admin_version decimal creciente independiente del flag; lectura, mutación, auditoría y UI usan cadenas de hasta 18 dígitos. Evita que una pantalla vieja reactive una versión después de dos cambios opuestos de disponibilidad. Las órdenes existentes mantienen su snapshot; 005 sigue borrador sin aplicar. Compilación V8 del panel aprobada, integración SQL/HTTP pendiente.


### Regresiones de seguridad administrativa y cuota billing

PHP 8.4.24 local: 40 checks TOTP/RBAC/vault, 35 Base32/cuotas y 19 regresiones webhook/worker con motor FixedWindow real y dobles de transporte y persistencia. SHA Git cotejados para AdminSecurity, AdminSeedText, AdminThrottle, FixedWindow, MercadoPagoWebhookRouter y suite inbox. La copia local de la suite seed/quota cambia sólo rutas require; la interfaz RateLimitStore se cargó aislada. No se suman los 19 de inbox como nueva cobertura histórica. Integración PDO, HTTP real, aprovisionamiento y PHP 8.5 pendientes.


## Cupones y campañas gratuitas versionadas

Persistencia admin AR/ARS: crear cupones fijos/porcentaje, campañas con vigencia y cupos globales/por workspace, siempre deshabilitados; disponibilidad CAS con versión decimal y auditoría, sin resetear contadores ni modificar términos. Activación rechaza campañas superpuestas, agotadas o vencidas. Switch global separado 015 deshabilitado por defecto. 005/007 amplían versiones de control, siguen borradores. Pendientes API/UI de ofertas, conexión del switch al checkout/grant, aceptación de cupos concurrentes, recuperación de cuotas, revocación de derechos y pruebas SQL. No activa publicaciones ni modifica índice público. DT-007/009/022 abiertas.


## API y panel de ofertas

El panel admin consulta hasta 100 cupones y 100 campañas por versión de precio; permite crear con motivo y activar/desactivar con CAS decimal, y cambiar switch global con CSRF separado. UI valida proyección y conserva estado privado; código de cupón por ahora es ID hexadecimal aleatorio compatible con checkout existente, no código corto promocional. Se impide crear más que el presupuesto de lectura. Compilación V8 aprobada; integración SQL/HTTP/navegador pendiente, no hay otorgamientos automáticos por editar el switch. Entrada pública intacta.


## Checkout gratuito controlado por administración

El checkout de laboratorio y el grant usan selector de campaña compartido con la transacción. Revalida switch global 015, campaña única activa para precio, cupo total y por workspace bajo lock; consulta current read del límite por workspace con offset acotado, no snapshot previo de adicionales. Orden cero sólo se crea con campaña elegible; la concesión vuelve a verificarla, no envía nada al proveedor, conserva auditoría/entitlement y permite replay histórico. Ruta grant-free y botón con confirmación en panel del propietario. El switch no revoca derechos ya otorgados; desactivarlo impide nuevas concesiones. El bootstrap billing exige DB MariaDB desechable celebritte_lab_*, incluso con proveedor apagado. Se conserva contrato de política fija para suites previas. Compilación V8 aprobada; aceptación PDO, SQL, HTTP, carga y políticas de revocación aún pendientes. No se habilita producción, 005/007/015 no aplicados.


### Regresión de ofertas y reloj bajo lock

33 checks PHP 8.4.24 de términos de cupón/campaña y 16 de selector previo con PDO doble aprobados. Se retienen las suites en el runner. La selección final revalida reloj DB tras lock global y tras consulta de cupos, devuelve reloj final y rechaza campañas/quotes que vencieron durante la espera; casos adicionales de reloj y prueba estricta del orden SQL añadidos, aún sin ejecutar. Las pruebas no certifican locks/SQL del motor. Sin cierre de DT.


### Cierre de verificación parcial admin/ofertas

37 checks HTTP/mount en PHP 8.4.24 sobre copias verificadas de router, entry, SessionTransport y Credentials, con backend y cuotas dobles y clase de respuesta extraída. 18 checks del selector final con PDO doble, incluyendo reloj tras lock. Suites incorporadas al runner; falta ejecución del runtime completo y del motor real. Total de esta intervención: 163 comprobaciones nuevas aisladas (40 seguridad, 35 seed/cuotas, 33 términos, 18 selector, 37 HTTP), más 19 regresiones del webhook. No implica aceptación integral ni cierra DT.


### Panel y semántica HTTP

27 comprobaciones V8 de validación del modelo del panel admin, incluyendo versiones decimales mayores de 2^53, rangos, estados, campañas y cupones. El response compartido elimina Content-Length y Content-Type en 204 (elevación/logout/canje), preservando Set-Cookie y cabeceras de seguridad. Regresión HTTP ampliada y reejecutada: 37/37 PASS en PHP 8.4.24 E_ALL con respuesta extraída y backend/cuotas dobles; lint de respuesta PASS. No se suma como cobertura nueva. Sin aceptación FPM ni cierre de DT-051.


## Moderación administrativa y auditoría (laboratorio)

Persistencia de listados cursor de usuarios/eventos sin contenido ni secretos; SUPPORT lectura de metadata mínima, SUPERADMIN mutaciones con step-up y CAS, SECURITY_AUDITOR índice de auditoría sin motivo ni JSON. Suspender retira publicaciones propias, elimina puntero público, revoca concesiones de invitado de esos eventos, sesiones y tokens de identidad en la misma transacción; reactivar no republica ni restaura credenciales. No modifica órdenes, derechos adquiridos ni borradores. Principales administrativos incluso deshabilitados se excluyen de moderación web. Borrador 016 agrega versión de moderación sin modificar 001. Pendientes rutas/panel, pruebas y aceptación de locks/carga SQL; sin cierre DT.


La API /admin-lab añade users/events/audit con cursor y user-change/event-withdraw con CSRF separado, versión y motivo; panel muestra metadata mínima incluso para roles sin acceso comercial. Sin acceso a contenido privado ni edición de principales administrativos. Compilación V8 aprobada; pruebas HTTP/PDO y browser pendientes. Sin montar producción.


### Moderación: permisos de lectura y reactivación

Las vistas de SUPPORT/auditoría no reciben CSRF de mutación ni botones de escritura. La reactivación retira también publicaciones heredadas que pudieran permanecer activas desde una suspensión externa. 63 checks PHP 8.4.24 de política/roles con SHA de fuentes cotejados y 13 checks V8 de proyección del panel aprobados; no prueban transacciones SQL ni navegación. 016 es borrador. DT-003/006/009/037 siguen abiertas.


Regresión HTTP de administración ampliada: 56/56 PASS (37 existentes + 19 nuevos) en PHP 8.4.24 con fuentes router/entry/SessionTransport cotejadas, respuesta extraída y backend/cuotas dobles. Comprueba cursor, CSRF aislado, proyección de sólo lectura, acciones y errores de moderación. No prueba el motor SQL ni el arranque completo.


## Revocación gratuita administrativa

SUPERADMIN con step-up puede revocar un derecho gratuito sandbox ARS específico, no pagos. FINANCE y SUPERADMIN consultan derechos por evento, sin datos del invitado. Bajo lock de evento y orden se actualiza sólo revoked_at del entitlement, preservando orden FREE_GRANTED histórica, auditoría y cuota consumida. Revoca credenciales de invitado y avanza política; retira publicación si no queda derecho vigente del mismo comercio/entorno o si alcanzó techo de versión. Reintento histórico ALREADY_REVOKED no restaura acceso. Panel owner distingue derecho revocado/vencido de orden históricamente concedida. Rutas privadas y UI compiladas en V8; pendientes pruebas PHP/SQL, concurrencia, paginación real y revisión de merchant config. No cambia migraciones ni producción.


### Ventana de elevación y panel de derechos

La sesión administrativa y la sesión base tienen vencimientos efectivos; AdminWindow comprueba el límite exacto de MFA y sesión, y freshNow revalida reloj antes de auditar mutaciones comerciales/moderación, tras esperas de locks. Si venció se revierte la transacción y responde 403. 13 checks V8 de modelo de derechos aprobados; se añadieron regresiones PHP de ventanas y permisos, 85/85 en la suite de dominio final. No certifica SQL. DT-003/007/009/022 siguen abiertas.


Evidencia de esta intervención: suite de dominio final 85/85 PASS (63 iniciales + 22 de derechos/ventana MFA) y suite HTTP final 66/66 PASS (37 previas + 29 nuevas), PHP 8.4.24 E_ALL. SHA cotejados de AdminSecurity, AdminModeration, suite de dominio, AdminLabRouter, AdminLabEntry y SessionTransport. HTTP usa backend/cuota dobles y clase de respuesta extraída, no arranque completo; las transacciones PDO nuevas no están ejecutadas. Panel: 13 checks de moderación y 13 de derechos V8, compilación admin/billing aprobada. No se suman reejecuciones intermedias. Sin migraciones, sin cierre de DT y sin lanzamiento.


## OIDC: flujo durable y cuentas

Cliente cURL HTTPS sin redirects/proxy, sin persistir access/refresh tokens, respuesta acotada y JWKS fijo. Borrador 017: state y cookie browser por digest, nonce/PKCE cifrados y ligados a proveedor/cliente/intent, TTL 600 s, consumo DELETE atómico antes de intercambio. Store de cuentas usa issuer+subject y revalida usuario bajo lock, no enlaza por email, link exige sesión de menos de cinco minutos y revoca sesiones; cuentas con principal admin excluidas. Alta Google sólo con email Gmail/Workspace autoritativo, slug explícito, workspace/perfil/membresía e identidad atómicos; Microsoft y otros emails requieren prueba local antes de alta, pendiente flujo de entrega. Aún sin montaje HTTP/config/validación de proveedores ni aceptación SQL. 017 no aplicado, DT-019 abierta.


## Transporte HTTP OIDC de laboratorio

Rutas exactas /oidc-lab, begin POST con CSRF y cuota, callback GET con cookie __Host-celebritte_oidc Lax de 600 s y state único; no reemplaza sesión existente, vinculaciones requieren sesión reciente y contraseña al inicio más revalidación de sesión al callback. Respuesta 303 a resultados fijos, no refleja código/token, cookies separadas, no-store/no-referrer. Formularios ES/EN/PT. Altas no autoritativas devuelven EMAIL_PROOF_REQUIRED sin crear usuario. Requiere configuración privada, montaje restringido, redacción de query en logs, pruebas de navegador/proveedor/SQL. No modifica índice público.


### Configuración y montaje OIDC

Config privada sandbox disjunta, claves cifrado/cuota distintas de identidad, permisos/cotejo de archivos, 1–2 proveedores, factory limitado a MariaDB celebritte_lab_* y cURL. Entrada deshabilitada antes de construir router; emisor terminal preserva cookies y 303. Se conserva intento ante callback inválido/estado ajeno y sólo se consume cancelación con state/browser válidos. Purga acotada de intentos vencidos antes de crear. CSP de formularios permite redirección hacia las dos autoridades fijas. Falta aceptación real, pruebas y alta por email local. No se modifica public/index.php.


### Evidencia criptográfica OIDC

42 checks PHP 8.4.24 E_ALL con RSA 2048 generado por OpenSSL; SHA de Provider/Jwt cotejados antes del cambio de expiración; EmailKey extraída sin alterar su contrato. Suite retiene firmas válidas/alteradas, issuer/aud/azp/nonce, tiempos, hashes, clave/tenant Microsoft, autoridad de correo y PKCE. Se conserva exp validado en identidad y store vuelve a comprobar reloj DB antes de mutar/iniciar sesión; regresión adicional de exp ejecutada: 43/43 PASS en PHP 8.4.24 E_ALL, SHA d262adf22a70787b46dc773d2a314ec00ff58bf9 cotejado. No prueba cURL, proveedor, SQL ni montaje real. Alta Microsoft sin email local todavía bloqueada. DT-019 abierta.

## Corrección Remember — límites UTC

Validación de año UTC después de resolver la zona, antes de quiet hours; se conserva el rango civil y el contrato de rechazo. 13 comprobaciones nuevas aprobadas con PHP 8.4.24, lint y reproducción previa del fallo. Suite estricta actualizada; aceptación integral pendiente. Sin despliegue.

## Contención del lock de cuotas

FileRateLimitStore espera hasta 1 s monotónico en lugar de 100 ms nominales para el lock exclusivo; conserva fail-closed, fsync, reemplazo atómico y cuotas. Prueba real de contención 300 ms y rechazo sin mutación bajo lock retenido: 9/9 PASS local PHP 8.4.24. Se integra al runner y se mejora diagnóstico de hijos sintéticos. Sin certificación PHP 8.5 ni despliegue.

## Correcciones QA 8.5 y ciclo de panel privado — 2026-12-15

- CI 49457866826 confirma 91 cuotas (16 procesos), 9 contención, 13 límites Remember y runner PHP 8.5.13 completo; termina FAIL posterior en selector ambiguo Archivado. Se corrige selector y se conserva comprobación de lifecycle.
- Mis eventos y Organizador: invalidación por época, limpieza de datos y CSRF en pagehide, recarga en pageshow persistido, fencing de lecturas/POST/preview. Test Chromium con respuestas controladas agregado.
- Runner integral informa fallos independientes y conserva salida no cero; 5 checks sintéticos locales aprobados con blob exacto. Sin aceptación global, SQL real ni activación pública.

## Regresiones, SQL CI y fecha principal — 2026-12-15

- CI 49459471308: 37/41 pasos PASS; privacidad de dos paneles y archivado browser aprobados. Cuatro fallos identificados y correcciones publicadas: CSS móvil, paridad textContent, no-op de cuota y recolección de todos los hijos.
- Cuota 9/9 no-op y 9/9 contención local PHP 8.4.24. Runner PHP y Studio agregan fallos independientes.
- Fecha principal: folds separados, carga UTC a civil y validación de límites UTC; 38/38 Intl V8, 8 nuevos.
- Job disposable-mariadb ejecuta tres laboratorios independientes en contenedor loopback sin secretos de producción; primera aprobación pendiente. No cambia renderer generado ni migraciones activas. NO-GO.

## SQL real y reparación Remember — 2026-12-15

- PHP 8.5.13/MariaDB 11.4.14: 5/5 laboratorios desechables PASS, ciclo de identidad 31 y Remember 139 aserciones; sin SMTP. Imagen fijada por digest observado.
- Reparación canónica de regla absoluta antigua fuera de rango UTC, proyección privada/CAS y bloqueo de materialización/entrega sin afectar reglas válidas; 17+10 checks focalizados locales y SQL real aprobado.
- Regresiones anteriores: 124 suites PHP, 150 variantes artísticas, 300 combinaciones Studio, panel móvil, privacidad y fecha principal PASS en run cancelado antes de terminar. Concurrencia de jobs separada.
- Inventario de rutas y marcadores literal con prueba local y paso CI PASS. Sin cambio de migraciones productivas, NO-GO.

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

Run 49547890769, job 152553925416: PHP 8.5.13, MariaDB 11.4.14 desechable, 8/8 laboratorios PASS. Nuevos: billing 121, invitados 158 y admin/OIDC 82 aserciones (361 nuevas); identidad ciclo 31 y Remember 139 reejecutadas. No SMTP, llamadas de proveedor ni datos reales.

Runs 49462508319 y 49461789648 completaron 124/124 suites PHP, 41/42 pasos y 40/43 Studio: tres fallos (geometría de espigas, defaults duplicados y espera Playwright incompatible con CSP). eced8c7 corrige el arte dentro del lienzo, diferencia título y orden de secciones, regenera ambas vistas con el generador oficial, y reemplaza la espera eval por locator. Se conservan los controles de unicidad, límites y CSP; validación Chromium final pendiente.

RSVP y buzón de invitados vuelven a consultar reloj SQL inmediatamente antes de retornar datos protegidos o confirmar la transacción; límite mínimo entre derecho, concesión y sesión. Si vence, rollback incluso después de escrituras de RSVP/outbox o mensaje/recibo/outbox; si retrocede reloj, error cerrado. Ocho casos adicionales con PDO guionado; job SQL incluye ambas suites focalizadas. El recorrido SQL normal de invitados pasa en b5dd1b3; no prueba simultaneidad real durante expiración.

## Resultado de regresión Studio — 2026-12-15

Run 49546556781 / 152549256882 (eced8c7): 124/124 PHP, 42/43 Studio, 41/42 QA. Se confirman espigas (28 wrappers, 320/1100 px), scroll progresivo bajo CSP y unicidad de 50 pilotos (recorrido alcanzó el editor de color). Único fallo: selector histórico `Fondo`, ya sustituido en UI por `Fondo HEX` y aplicación explícita. 06af905 actualiza la prueba a Enter, espera el resultado del rechazo SVG e incorpora job Chromium smoke independiente; aún no acredita aceptación completa.

## Revalidación del smoke — 2026-12-15

Run 49549004616: smoke no iniciado por apt 403 en repositorio Microsoft del runner. 89932a5 usa librerías de sistema del Ubuntu hospedado y descarga sólo Chromium en smoke; no desactiva firmas ni comprobaciones. Run 49549269990, job 152558773728, Chromium 143: PASS de los 50 pilotos distintos, 100 previews, edición (HEX con Enter), reordenamiento/duplicado/eliminación, undo/redo, restricciones imagen, JSON, aislamiento y viewport 320 px. Las 43 suites Studio disponen de evidencia positiva combinando 42/43 del run 49546556781 y smoke de la revisión corregida. No equivale a un run integral 43/43 sobre la misma revisión. Job SQL del run 49549269990 también PASS. Regresión completa de la última revisión pendiente al cierre.

### Avance de seguridad — 2026-12-16

Seguridad: cinco credenciales SQL para invitado y montaje HTTP separado sin fallback a propietario; laboratorio de integración y contratos negativos. Remember y organizador restringidos aprobaron MariaDB en 615616f.

### Facturación: separación de capacidades de laboratorio (2026-12-16)

Cinco contratos de columnas independientes (`billing_owner_read`, `billing_checkout`, `billing_free_grant`, `billing_dispatch`, `billing_preference`) y fábrica de propietario auditada sin fallback cuando se suministra montaje separado. Checkout y concesión gratuita conservan sus propias transacciones y el selector de campaña comparte únicamente la conexión de su transacción. El laboratorio usa el switch 015 fijado por hash, transporte sintético y denegaciones SQL; no ejecuta operaciones reales del proveedor. Pendiente validar CI de esta revisión y configuración comercial, migración y hosting; sin aprobación de producción.

### Auditoría conjunta de conexiones (2026-12-16)

Los montajes restringidos de organizador, invitado, propietario, OIDC, administración y facturación comprueban grants exactos, principales distintos, esquema común y prueba de servidor MariaDB mediante lock aleatorio efímero visible desde todas las conexiones. Liberación confirmada incluso ante error; no es un lock de negocio ni RLS. No se devuelven nombres de cuentas ni de lock. Los montajes de laboratorio de publicación, OIDC, administración y billing exigen esquema descartable; organizador conserva el destino de configuración privada. Se amplían casos negativos del lab de facturación. Pendiente CI de esta revisión.

### Integración simultánea del organizador (2026-12-16)

Se añade ejercicio con todas las opciones activas, máscaras `organizer_read_127` y `organizer_content_31`, RSVP y eventos independientes. Reutiliza el esquema Remember descartable con borradores 003 y 004 fijados por hash. Prueba alta, metas, consentimientos, fecha principal, reglas relativas a fecha y actividad, historial persistente, proyección HTTP, CAS y rechazo de permisos de cola e historial. No se activa cron ni SMTP; pendiente evidencia de CI de esta revisión.
