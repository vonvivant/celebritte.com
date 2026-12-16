# 03 — Seguridad, privacidad y amenazas

## 2026-12-16 — montaje privado común

El montaje privado común no recibe una fábrica global, no resuelve rutas desde clases/files de usuario y no habilita por flags HTTP. Separa checkout, webhook, publicación pública/invitado/owner y cuotas de sitemap/baja. Se preservan gates de firma, CSRF, autenticación, autorización de filas y framing del router. Los factories y la respuesta no se serializan. No equivale a aislamiento SQL por filas ni certifica SAPI/hosting.

## 2026-12-16 — actualización de integración

La prueba de identidad del servidor mediante lock efímero aleatorio precede al montaje compuesto. Las entradas restringidas de publicación y facturación no tienen fallback a credenciales amplias. 346 checks sintéticos de permisos y 9 laboratorios PASS en 0caaafc; nueva entrada c7f406d pendiente de CI al registrar. Requiere aún aislamiento de filas, TLS/FPM, carga y despliegue privado.


## 2026-12-16 — separación del organizador

El auditor de organizador permite DELETE únicamente para tres tablas del editor de contenido; lector, RSVP y gestión de eventos lo rechazan. Las cuentas que necesitan digests de sesión sólo leen sus columnas de autorización, no credenciales de contraseña. No hay RLS; el acceso directo a SQL sigue siendo un límite de amenaza. El montaje real debe usar archivos privados distintos y verificar los grants.

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Objetivo OWASP ASVS 5.0.0 nivel 2 más controles seleccionados de nivel 3 para llaves, pagos y administración. STRIDE por flujo y matriz de permisos; no afirmar cumplimiento sin auditoría.

## Identidad
Argon2id calibrado en hosting; verificar email antes de operaciones sensibles; rotar sesión al login/elevación, cookies Secure/HttpOnly/SameSite, CSRF, expiración inactiva/absoluta, revocación por dispositivo, rate limit cuenta/IP/contexto, errores genéricos contra enumeración. Recuperación con CSPRNG, hash, uso único, TTL y revocación. MFA TOTP o WebAuthn obligatorio para admin, opcional cliente, códigos de recuperación hasheados; step-up para correo, roles, precios, credenciales, reembolsos y exports. No usuario/contraseña por defecto ni credenciales compartidas.
Email, Google y Microsoft al lanzamiento. OIDC mediante librería auditada, state/nonce/PKCE, issuer/audience/exp/firma y redirect URI exacta; registrar issuer+subject estable, no vincular por email coincidente; reautenticación y confirmación explícita para vincular/desvincular. Microsoft: validar tenant/issuer según política aceptada, sin confiar en claims no verificados. No guardar tokens de proveedores innecesarios. RBAC + tenancy/event, deny by default.

## Tenancy
Derivar workspace y permiso desde sesión/concesión y persistencia; no confiar en tenant_id enviado. Autorizar cada consulta, mutation, media, export, búsqueda, job y caché; protección IDOR/BOLA y mass assignment. Invitado no edita ni accede a otros eventos o guest list. Soporte ve metadata mínima; acceso excepcional autorizado, motivado, MFA, limitado y auditado; sin impersonación silenciosa. Tests A/B incluyendo slugs, QR, archivos, exports y jobs. Cache-Control private,no-store para sensible; caché scoped por revisión y permisos; invalidación ante cambio. CDN sólo público; privados por gateway autorizado o firmas breves con revocación efectiva.

## Editor y uploads
No HTML/JS/CSS arbitrario; bloques tipados, escape contextual, allowlist de propiedades/URLs, sanitización rich text/SVG, CSP estricta, frame-ancestors, HSTS tras TLS, nosniff, Referrer-Policy, Permissions-Policy. Evitar eval, iframes y scripts arbitrarios. Media fuera del webroot, nombres aleatorios, MIME inspeccionado, tamaño/píxeles/duración/cuotas, cuarentena, re-encode de imágenes, quitar EXIF, SVG auditado o rasterizado, no zip bombs ni formatos activos. Sin fetch remoto arbitrario; si se agrega, prevención SSRF (privadas, metadata, DNS rebinding, redirects). Fuentes/audio/video con licencia y límites. Subidas de invitados autorizadas y moderadas.

## Invitaciones/RSVP/QR
Tokens >=128 bits CSPRNG, hash en reposo, no logs/referrer/analytics/OG; canje por cookie scoped y redirección. No consumir por GET de previsualizador de correo; confirmación explícita/OTP si corresponde. Expiración y revocación por petición; policy_version al cambio de privacidad, incluido ida/vuelta. QR independiente de enlace, opaco, un evento/entrada, uso atómico, sin PII, escáner autorizado y auditado, antireplay. RSVP valida cupos/deadline transaccional; evitar enumeración. CSV injection protegida; export con expiración.

## Secretos/operación
Fuera de document root y Git; acceso mínimo, rotación, config dev/test/prod separada, backups cifrados con llaves separadas. Mercado Pago/SMTP nunca frontend. Auditoría actor/acción/objetivo/resultado/fecha/correlación y diff redactado, logs sin PII ni tokens, retención. Alertas acceso, abuso, cambios, pagos, backups y cuotas. Dependencias fijadas, SBOM, SAST, secrets y auditoría de dependencias, parches. TLS, DB mínimo privilegio, fail closed ante fallas. Backup restaurado y rollback.
Repositorio público confirmado: prohibido subir datos reales, secretos, claves, credenciales o dumps.

## Privacidad
Minimización/finalidad, avisos anfitrión/invitado, consentimiento cuando aplique, baja de recordatorios, acceso/rectificación/supresión/exportación y retención. No marketing con invitados sin autorización separada. Alergias opcionales y sensibles con control mínimo y eliminación. Fotos de menores: consentimiento cuando corresponda, moderación y privacidad por defecto. Métricas agregadas, tracking individual deshabilitado por defecto. Revisar normativa de cada mercado LATAM (incluida Ley 25.326 Argentina), transferencias, términos, facturación y menores con asesoría. Nada privado en OG, sitemaps, agenda pública ni logs. Revocación y purga no pueden recuperar capturas ni garantizar desindexación inmediata.

## Matriz
| Riesgo | Evidencia obligatoria |
|---|---|
| IDOR entre clientes | Negativos por API/media/export/job |
| Bypass de pago | Entitlement server-side, requests falsas denegadas |
| Webhook falso/replay/monto | Firma, API, dedupe, locks, conciliación |
| XSS editor/SVG | Escape, CSP, allowlist, fuzzing |
| CSRF/sesión | Cookies, token, rotación, MFA, origen |
| SSRF/ejecución upload | No fetch arbitrario, cuarentena, MIME, fuera webroot |
| Robo de token | Hash, TTL, revoke, OTP, logs limpios |
| Fuga SEO/cache | crawler, OG, media, cambios privacidad |
| Abuso recursos/email | cuotas, rate limits, supresión y presupuestos |
| Fraude admin | separación de roles, MFA, step-up y auditoría |
| Pérdida | restore cifrado probado y simulacro |

Evidencia 0.3.0: 1.920 aserciones puras locales. No hay pruebas de penetración, autenticación, DB, middleware o archivos. Resolver policy_version en persistencia; no reutilizar snapshots antiguos.

## Actualización 0.4.0
Primitivas implementadas y probadas: Argon2id, tokens CSPRNG con digest, slug estricto. Argon2id: 64 MiB, 3 pasadas, 1 hilo; evaluar memoria concurrente y abuso antes de fijar parámetros de producción. Longitud de password 12–1024 bytes sin NUL es límite técnico, no política completa por caracteres; falta blocklist y UX. No guardar tokens crudos. FK compuesta no garantiza membresía activa ni permisos. Tokens de sesión/identidad aún sin canje, rotación, bloqueo ni rate limit.

## Actualización 0.5.0
Nuevas barreras: realpath fuera de raíces, archivo regular privado (sin permisos de grupo/otros), tamaño acotado, campos exactos y DSN local con allowlist, rechazo de secretos vacíos/NUL, errores sin detalle del proveedor. Padres confiables y ACL/propiedad a comprobar; la ruta webroot debe ser la real. No loguear objetos/config/args; __debugInfo y bloqueo de serialize reducen exposiciones accidentales, no protegen reflection/var_export. PDO sin consultas emuladas/múltiples ni persistencia; conexión real no verificada. Drift/ledger FAILED o APPLYING detiene plan, no reintento ciego. Roles DB separados (app DML y migrador DDL), credenciales externas distintas, secretos no compartidos. Ver 17.

## Actualización 0.6.0
SHA-256 fijo antes de lock; APPLYING antes del DDL; fallos quedan FAILED o APPLYING si no se confirma transición. No retry automático. Lock cooperativo; cambios externos, ledger adulterado y permisos excesivos siguen fuera de su garantía. Comparar nombres no valida columnas, FK ni restricciones. Adaptador sin prueba real; no usar en producción ni exponer por HTTP. Ver 18.

## Actualización 0.7.0
Validar email, slug y locale antes de Argon2id; no normalizar aliases, rechazar Unicode/espacios en email hasta ampliar contrato; case-fold ASCII completo es decisión provisional, revisar compatibilidad. Alta no verificada y perfil privado, no sesión. Cuatro INSERT parametrizados en transacción propia; no tomar transacción del caller. Ante error intentar rollback, redactar excepción, descartar conexión y reconciliar commit incierto sin retry ciego. Rate limit, respuesta uniforme/timing, expiración de cuentas pendientes, outbox/verificación, control de unicidad real y recuperación siguen P0. OwnerDraftAccess deniega salvo dueño y workspace iguales, cuenta/email/membresía/rol válidos y DRAFT; resolver actor desde sesión, membership del actor en workspace, snapshot coherente con locks para mutaciones, no datos del cliente. No acredita aislamiento de SQL.

## Actualización 0.8.0
Emisión/consumo sólo para cuenta ACTIVE no verificada, lock FOR UPDATE de usuario, purpose VERIFY_EMAIL, token no consumido/no revocado y expires_at > UTC_TIMESTAMP(6). Reenvío revoca pendientes; fallo de operación intenta rollback y no expone excepción PDO. Commit ambiguo no autoriza retry. Cambio de email futuro debe revocar bajo el mismo lock y vincular token a dirección/version; no implementar cambio sin ese control. No HTTP ni correo; proteger token de URL/log/referrer, GET sin efecto, confirmación POST, cuotas y anti-enumeración antes de habilitar. Simulación no prueba locks reales.

## Actualización 0.9.0
Login interno con límites sintácticos, hash dummy Argon2id precomputado con parámetros actuales para candidato ausente/inválido; no igualdad de timing garantizada ni rate limiter. Revalidar hash y estado bajo lock antes de insertar sesión para cerrar carrera con cambio de contraseña. Token aleatorio sólo para transporte confiable, digest persistido, expiración estricta UTC. Resolución no otorga autorización de evento ni protege operaciones posteriores de carreras; revalidar en transacción de mutación. Logout individual idempotente; revocación global, idle timeout, cookie Secure/HttpOnly/SameSite, CSRF, rotación y MFA pendientes. No reactivar sesiones antiguas tras suspensión/reset: revocar atómicamente bajo lock. No usar en producción. Ver 21.

## Actualización 0.10.0
Recuperación restringida a cuenta activa, verificada, con contraseña local. Token aleatorio con digest y propósito independiente; reemplazo revoca pendientes; consumo revalida TTL, revocación y estado bajo lock del usuario. Argon2id fuera de transacción, pero requiere rate limit previo aun para token inexistente de formato válido. Revocación global de sesiones al reset; no acredita revocación ante suspensión/email/otros cambios, ni revocación de mutaciones ya iniciadas. Usar orden de bloqueo coherente con login y revalidar autorización en operación protegida. Sin DB real, entrega, HTTP, antienumeración, MFA recovery o notificación de cambio.

## Actualización 0.11.0
Nuevo núcleo Sharing: no personalizar contenido de perfiles privados/inactivos/no verificados ni eventos no live PUBLIC; noindex independiente de visibilidad, fallback de marca sin datos. No pasar datos de cliente como snapshots. Head y tarjetas escapan atributos/texto; slugs/asset IDs estrictos y origen fijo; no URL arbitraria ni fetch remoto. Asset aprobado requiere verificación real de propiedad, revisión, MIME, 1200×630, eliminación EXIF y exposición pública vigente; no confiar en nombre de archivo. Cambio de privacidad/expiración debe desactivar acceso, purgar cache y revocar exportaciones o media cuando sea posible; copias descargadas y caches ajenas no recuperables. QR local sólo URL del evento, no secretos/PII; no confundir con check-in. Private/invite-only cards y calendarios requieren grants revocables, entrega autorizada y consentimiento para terceros; no implementados. ICS escapa texto, UTC y folding; no enviar datos privados a calendarios externos automáticamente. Ver 23.

## Actualización 0.12.0
AuthThrottle aplica límite global compartido 120/60 s, presupuestos por acción/IP/cuenta de 900 s; agrupa IPv6 /64, IPv4-mapped normalizado y email según EmailKey; sujetos inválidos comparten bucket. Consumos de token se limitan por global/IP, sin bucket por bearer. Seudonimización HMAC, clave separada y secreta. Reglas se cobran en orden, una denegación posterior conserva cargos anteriores; ventanas fijas admiten ráfagas en límites. Capacidad 4096, limpieza al consumir, no recreación automática de estado ausente, bloqueo ante corrupción/reloj hacia atrás/error. Directorio privado y estable, archivos sin symlink final/hardlink, validar padres/ACL/ownership y FS real. Fallo del gate debe bloquear endpoint. No acredita protección HTTP, distribución, antienumeración de timing, ni resistencia a DoS volumétrico; cuotas globales/por cuenta pueden provocar bloqueo de terceros. Calibrar y monitorear antes de producción.

## Actualización 0.13.0
Cookies host-only con prefijo __Host-, Secure/HttpOnly/Path=/, Lax sesión y Strict preauth, no Domain; parser de cabecera cruda acotado a 8192 bytes rechaza duplicados del nombre y formatos inválidos. CSRF token HMAC-SHA-256 con clave independiente de 32 bytes, expiry 10 min, dominio de firma, tipo de cookie y acción; POST + Origin exacto HTTPS canónico, Sec-Fetch-Site si presente same-origin. Reutilizable dentro de vigencia: no sustituye idempotencia, token de un solo uso ni autorización. No aceptar binding/token desde URL o cabeceras proxy arbitrarias. El servidor debe validar sesión y revocación, TLS, cabeceras no duplicadas, cuerpos y cuotas, limpiar cookies y emitir una nueva sesión tras login; no cachear ni loguear secretos. No hay rutas reales ni protección HTTP demostrada.

## Actualización 0.14.0
Gateway de login valida HTTPS, cookie preauth, POST/origin/fetch-site y CSRF antes de cuota; cuota antes de lookup/hash; no reemplaza sesión previa. Logout valida cookie y CSRF y revoca antes de responder. Fallos de store se traducen a 503 sin cookies; no exponer trazas. No sustituye parser/HTTPS confiable, rate limit de logout, CSRF en otras acciones, rotación de sesiones, expiración exacta, autorización de eventos ni pruebas de antienumeración. No desplegar.

## Actualización 0.15.0
Parser de entrada: host/HTTPS exactos, rutas sin query/alias, POST, tipo exacto application/x-www-form-urlencoded, longitud decimal canónica y cuerpo <=8192 bytes; allowlist de campos, sin duplicados, arrays, nombres codificados, escapes inválidos ni NUL. Rechaza cabeceras con controles/comas y forwarding/override/encoding presentes. REMOTE_ADDR provisto por servidor confiable; no confiar en booleanos ni headers colapsados. CSRF/origen/cookies y cuota siguen responsabilidad del gateway al despachar. No acredita seguridad HTTP de extremo a extremo.

## Actualización 0.16.0
La composición de parser, CSRF, cuota, login/logout y respuesta está probada con stores simulados. Límite de lectura 8192+1, cookies exactas, cabeceras defensivas, rechazo genérico y sin cookies en error. Infraestructura debe limitar request antes de PHP, resolver TLS/peer y evitar duplicados/framing ambiguo. No exponer cuerpos/headers ni asumir revocación tras commit incierto. Falta emisión SAPI, formularios GET, protección de logout abusivo, TTL exacto y pruebas reales. Ver 28.

## Actualización 0.17.0
Formularios GET exactos login/logout, modo directo HTTPS, IP válida, sin cuerpo declarado ni forwarding/override, origen canónico o ausente y Fetch Metadata none/same-origin o ausente. Preauth nueva por render de login, cookie host-only y TTL 600 s, token CSRF oculto; sin sesión previa. Logout exige bearer bien formado, no prueba identidad ni muta en GET. HTML fijo, CSP sin recursos y form-action self, no-store/noindex/no-referrer. No exponer secretos en logs/cache. Validar cuerpos reales GET y headers duplicados en SAPI, límites de GET, prefetch, pestañas y navegación cross-site, recuperación de cookies y pruebas de navegador. Sin producción.

## Actualización 0.18.0
Router rechaza host/TLS no canónicos, rutas y métodos no permitidos; GET lee un byte para detectar cuerpo. Los validadores existentes conservan controles adicionales. Emisor exige headers_sent falso, headers_list vacío y ob_get_level cero, lista de cabeceras y longitud válida, Set-Cookie separado. No garantiza framing anterior a PHP, TLS real, ni atomicidad entre persistencia y respuesta. 401 interno se traduce a 400 de formulario, sin challenge artificial; revisar UX y antienumeración. No desplegar ni exponer fixtures.

## Actualización 0.19.0
Panel organizador no equivale a /admin. Autorización por evento en lecturas, mutaciones, filtros, exports y jobs; verificar actor activo, membresía y capacidad, revocación y concurrencia. RSVP y mensajes privados no indexables; buenos deseos publicados sólo tras opt-in y moderación; wishlist visibilidad explícita. Notificación transaccional deduplicada, revalidar destinatario/permiso antes de envío; no exponer PII o contenido sensible en email por defecto. CSRF, rate limiting, escaping, moderación, retención y export CSV seguro pendientes. GoalProgress valida límites y sintaxis de moneda únicamente, no verifica permisos.

## Actualización 0.20.0
Nuevo cargador de identidad: ruta real canónica, raíces web/app disjuntas, directorios 0700, archivos 0400/0600 regulares y de propietario consistente, nlink=1, comparación dev/ino, lectura acotada. Claves hex minúscula 32 bytes distintas y no cero, hash señuelo Argon2id actual. No garantiza aleatoriedad, hash de contraseña desconocida, ACL/padres o actor mismo UID; generar offline. Revisar carrera con rename de cuotas y rotación fuera de tráfico. Configuración falla con excepción, sin fallback; el futuro caller debe bloquear y redactar. No se ejecutó bootstrap ni PDO real.

## Actualización 0.21.0
Integración probada: CSRF previo a cuota, cuota persistida antes de lookup, datos de cuota HMAC, fallo de archivo y emisión sin cookies, revocación previa a limpieza. Carga fija no controlada por request. Router redacta grafo en debug y bloquea serialización; objetos internos aún requieren revisión de redacción independiente, sin garantías ante reflexión o var_export. Ausencia de driver bloquea factory. Sin HTTP de red, DB ni hosting nuevos.

## Actualización 0.22.0
13 escenarios de red local verifican Host, URI, método, origen, CSRF, duplicación de cookie, cuotas corruptas, login/logout y ausencia de cookies en errores. Prueba usa TLS sintético, cookies Secure reenviadas manualmente, cuenta ficticia y store secuencial no transaccional; no trasladar ese contexto a runtime. Infraestructura real y pruebas de navegador, carga y concurrencia siguen pendientes.

## Actualización 0.23.0
Aprovisionamiento exclusivo offline con rutas canónicas, padre 0700, umask 077, mkdir y fopen xb, archivos 0600, CSPRNG y Argon2id. No sobrescribe claves, lock ni cuotas. Fallo parcial no habilita runtime y requiere inspección; no borrar/reintentar sobre destino existente. Operador verifica padres, ACL, UID/FPM y ausencia de tráfico. fsync de archivo no prueba durabilidad del directorio. Sin rotación ni recuperación automatizada. Ver 35.

## Actualización 0.24.0
Bloqueo de release incondicional sin flags o parámetros habilitantes; sin cookies, redirecciones, PII o carga de secretos. CLI de inventario detecta roots superpuestos no admitidos, extras, symlinks/hardlinks, permisos y contenido divergente; snapshot no verifica ACL, padres, vhost ni provenance de fuente. Reescritura Apache no probada. Prohibido publicar repo o fixtures; no cerrar P0.

## Actualización 0.25.0
Gate privado rechaza contexto antes de conexión, no es fuente de confianza TLS ni verificador de framing. Caller debe aportar contexto real, factory de producción y activación revisada; no usar flags de cliente. No cambia entrada pública bloqueada.

## Actualización 0.26.0
Verificación parcial de topología: inventario exacto de tablas visibles, InnoDB, collation de aplicación, PK/unique BTREE ascendentes sin prefijo y FK locales con orden y RESTRICT/NO ACTION. Rechaza extras, duplicados y referencias a otros esquemas. No prueba tipos/defaults/CHECK, índices no únicos, integridad existente, permisos, enforcement real o snapshot consistente. Auditar offline; no activar runtime.

## Actualización 0.27.0
Auditoría comprueba representación esperada de columnas, nulabilidad, defaults, collation, ausencia de EXTRA/generación y formas de seis índices secundarios. Defaults PRIVATE/DRAFT y opt-ins 0 son relevantes para privacidad; no sustituyen autorización, constraints ejecutadas ni pruebas A/B. Pendientes CHECK, ledger, permisos, integridad y MariaDB real. Sin activación.

## Actualización 0.28.0
Se rechazan CHECK ausentes, extra o debilitados; ledger incompleto, alterado, duplicado o con fechas inválidas. Contrato estricto y SHA-256 fijado de 001, no prueba aplicación efectiva de restricciones ni integridad de registros históricos. Auditoría offline con visibilidad completa; sin activación.

## Actualización 0.29.0
Contrato candidato: cuenta local de login/logout sólo SELECT users y SELECT/INSERT/UPDATE sessions; rechazar grants adicionales, de esquema/globales, de roles, delegación, proxy y formatos no admitidos. No es política de todos los servicios ni privilegios de columna mínimos. Auditar objetos con otra cuenta de visibilidad completa; verificar herencia, PUBLIC si aplica, permisos efectivos y consultas reales, incluido SELECT FOR UPDATE. No registrar SHOW GRANTS. Sin activación.

## Actualización 0.30.0
Se preparan pruebas reales negativas de UPDATE users y SELECT identity_tokens con cuenta login, CHECK/FK en transacción revertida y login/logout con digest. Sólo barreras y sintaxis probadas; códigos MariaDB y suficiencia de grants pendientes. No asumir que el nombre de esquema garantiza aislamiento.

## Actualización 0.31.0
Demo offline, no fetch, no formulario real, texto por textContent y CSS con controles fijos. CSP prototipo permite inline y sólo img data; no autorizarla para producción. Archivos locales sólo MIME permitido y 512 KiB, sin validación de contenido/EXIF/decodificación robusta; no upload. JSON exporta estado e imágenes, no se importa. Faltan XSS/URL/media, contraste, límites globales, autorización y pruebas A/B; no publicar.

## Actualización 0.32.0
Los ornamentos fijos no aceptan SVG arbitrario. Visibilidad en estado local, sin red ni side effects. No equivale a validación de media, CSP de producción, WCAG o autorización. Gate técnico permanece.

## Actualización 0.33.0
Los estudios CSS usan tokens existentes, no incorporan recursos externos ni markup de usuario; sin auditoría nueva.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. Sin red ni efectos reales; autorización y seguridad de publicación siguen pendientes.


## Actualización 0.38.0
Sin markup de usuario nuevo; no acredita seguridad productiva. Se conserva la tarjeta de 0.37.0. Transiciones de Studio locales; sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
SVG fijo por DOM, sin inputs de markup ni operaciones reales. Ver 47. QA de demo aislada, no del subsistema productivo. NO-GO.


## Actualización 0.40.0
Los paquetes y licencias requieren revisión; sólo URL local y descriptores acotados. Sin auditoría de cadena de suministro. Ver 48. No se descargaron paquetes ni se ejecutaron pruebas de navegador/PHP. NO-GO.


## Actualización 0.41.0
localStorage no confiable: validar y limitar datos; sin secretos. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. No se modifican CSP, autenticación ni autorización. Sigue pendiente validación real de bytes y media.


## Actualización 0.43.0
Validación de RGB y almacenamiento local permanece. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
No se acepta SVG arbitrario ni se agrega red. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. No se incorporan scripts SVG, enlaces ni markup de usuario; controles discretos y geometría fija.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. DOM simulado: se comprobaron etiquetas acotadas, sin atributos de eventos, href/src ni coordenadas NaN/Infinity. No es auditoría de seguridad.


## Actualización 0.47.0
No se añade red ni markup arbitrario; no acredita auditoría. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Valores acotados, color HEX y claves de objeto de catálogo; no equivale a auditoría de seguridad.


## Actualización 0.49.0
Sin nueva red, SVG arbitrario ni operaciones de servidor. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Sin nueva red ni cambios de autorización. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
No cambia autorización, CSP ni contratos de servidor. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
No cambia CSP, autorización ni contratos. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Sin cambio de CSP, autorización ni servidor. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
No cambia CSP, autorización ni servidor. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
No cambia autorización, CSP ni contratos de servidor. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Sin cambios de seguridad, CSP o autorización. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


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


Preferencias del organizador: sesión y membresía OWNER revalidadas en la transacción, lock de evento, CAS y CSRF de contenido. `shareWishes` es una preferencia, no una autorización de invitado. Aceptación SQL real pendiente; mantener el índice público cerrado.

El límite local de importación es 13 MiB por JSON, 512 KiB por imagen, 4096 px por lado, 16 millones de píxeles por imagen y 32 millones por proyecto. Sólo PNG/JPEG/WebP estáticos, Base64 canónico y decodificación previa. Sin URLs remotas ni SVG arbitrario. No sustituye cuarentena, recodificación ni controles de servidor. [Contrato de importación local](73-importacion-studio.md).


Avisos de organizador: opt-in explícito, vinculado a destinatario y generación del correo verificado, no autoriza backlog; baja por CAS y resolución final con fence. Persisten carrera después de consulta, invalidación obligatoria al transferir propietario o revocar/reactivar membresía y aceptación real de grants. No habilitar envío. [74](74-consentimiento-avisos.md).


Metas monetarias privadas: validación de moneda y límites enteros, CAS bajo lock, actor derivado de sesión, FK compuesta, historial sin actualización/borrado por API, no flujos de dinero. La cuota de 10.000 revisiones evita crecimiento ilimitado por evento; falta retención y auditoría de grants reales. [76](76-metas-monetarias.md).


Eventos propios: no aceptar campos de lifecycle/visibilidad/indexación, actor o derechos del cliente. Alta privada, CAS sobre policy_version, lock de workspace y revalidación de sesión/membresía. No borrar eventos ni liberar el slug por archivo. [77](77-eventos-propios.md).

ICS del propietario: reautoriza la sesión y el ámbito en lectura, sin token en URI, cuota GET, attachment con nombre constante, no-store y noindex. CLASS:PRIVATE es una indicación del formato y no una barrera de acceso en el cliente. El archivo contiene información privada; no compartirlo ni prometer revocación de archivos ya descargados. [79](79-cronograma-ics.md).

Policy::guestMayRead para PRIVATE/INVITE_ONLY exige coincidencia exacta de policyVersion entre snapshot confiable y grant, adicional a live, eventId, scope, expiración y no revocado. Versiones enteras 1..999999999999999999; null de snapshot incompleto deniega acceso privado, incluso si ambos faltan. PUBLIC y reglas de indexación conservan contrato. Volver a una visibilidad anterior no revalida un grant de versión vieja si persistencia incrementa la versión en cada transición. [13](13-contrato-publicacion.md).


## Incremento: transporte de invitado de laboratorio

GuestEventRouter de laboratorio: GET /guest-event-lab/{workspace}/{event} devuelve proyección autorizada y POST .../redeem acepta exactamente token=hex64 (70 bytes), con HTTPS/host y Origin canónicos, Fetch Metadata, sin forwarded, query, GET de canje ni redirecciones. Respuesta 204 Set-Cookie __Host-celebritte_guest_{event}, Secure/HttpOnly/Strict/Path=/, máx. 12 h; cookies de otras invitaciones/propietario no sirven. GET JSON no-store/noindex incluso para público, 404 uniforme, sin secreto en cuerpo. Cuotas HMAC por método: GET 120 global/30 IP/15 evento-IP, POST 30/10/5 por minuto, IPv6 /64; límites provisionales, falta calibrar NAT y saturación, tamaño agregado de cookies 8 KiB y UX de eliminación/canje. 41 comprobaciones PHP 8.4.24 E_ALL con backend y cuota simulados, lint y hashes exactos; no montado en entrada pública, ni navegador/servidor HTTPS/DB real. Falta panel de emisión/revocación y renderer final, entrega, observabilidad sin tokens y pruebas integrales. DT-005/006/040/048 abiertas.


## Incremento: cierre de sesión de invitado y runtime

POST /guest-event-lab/{workspace}/{event}/leave: cuerpo vacío, origen exacto y cuota POST; revoca sólo sesión de invitado canjeada en ámbito correcto bajo lock, cookie expirada sólo tras commit confirmado (o ausencia de cookie). Repetición sin efectos adicionales. No revoca sesiones de dueño ni otras invitaciones; 429/503 conservan cookie. Runtime fijo de publicación carga declaraciones sin I/O de red/DB/secretos ni despacho. 28 comprobaciones guest_access, 47 guest_event_router y 1 carga repetida, PHP 8.4.24 E_ALL; 10 nuevas respecto de las pruebas previas. Sin SQL real, HTTPS/browser, panel, renderer o activación pública; DT-005/006/040/048 abiertas.

## Incremento: representaciones derivadas autorizadas

Tarjetas y QR se generan desde el lector público y nunca desde un borrador o una URL arbitraria; los cinco formatos y la descarga binaria se restringen a GET, con cuota y no-store/noindex. Las rutas de laboratorio no otorgan nuevos derechos. PdoPublishedRevision exige ámbito exacto, esquema v1, máximo 2 MiB y SHA-256 antes de proyección Studio; sitemap limita 32 MiB acumulados y falla cerrado. Agenda ICS del invitado comparte la transacción de autorización de detalles, no consulta wishlist y sólo exporta filas guests; misma sesión de evento, método GET, rechazo de query token/cookies ambiguas, origen y cuota. Los UID son derivados SHA-256 estables, no credenciales. Las copias descargadas no son revocables. Pendientes DB real, concurrencia, navegador y montaje.

## Incremento — publicación y Remember

Reloj final de DB estricto en lectores de publicación/detalles/sitemap, con fallo cerrado al vencer o retroceder. La decisión permanece en el snapshot de lectura: falta prueba de concurrencia real, no prometer revocación instantánea. Índice fijo sin consulta de ocupación, cuota independiente para sitemap y límite de trabajo por partición. Remember preview sólo devuelve fechas derivadas de solicitud estricta y cronograma autorizado; sesión/CSRF/origen/cuota obligatorios y no-store. Ante denegación la UI elimina proyecciones privadas. El emisor verifica cabeceras únicas y tipo/nombre de descarga.

## Incremento — fecha y Remember

Ámbito y propietario revalidados bajo transacción, CAS de revisiones, CSRF de contenido, rechazo de campos extra y anclas ajenas, hash de correo verificado con consentimiento específico y versión. Nunca heredar autorización de otra categoría. La materialización no otorga permiso de entrega; futuras bajas, supresión, cancelación y revalidación antes de SMTP requieren pruebas reales. La última revisión de fecha/regla y último paso de consentimiento se reservan para revocar/limpiar. Ver [83](83-remember-persistencia.md).

## Incremento — revalidación de entrega Remember

La última resolución de dirección comprueba evento/propietario, derecho actual, merchant/environment, fence/lease, consentimiento vinculado a correo verificado y versión, regla vigente, publicación posterior al borrador y ancla no modificada después de vencimiento. Se reserva margen de 50 s de lease/ventana/derecho, no se mantiene lock durante SMTP y subsiste carrera residual tras commit. La supresión anticipada afecta sólo pendientes, no altera enviados ni inciertos. Los workers rechazan categorías cruzadas. No hay baja externa, bounce/queja o validación real aún. [84](84-remember-entrega.md).

## Correo opcional: bloqueo global y capacidad de revocación

024 bloquea por digest de email canónico en toda la DB de despliegue, sin conceder ningún permiso al levantar el bloqueo. Queja/rebote/baja no se liberan por CLI; operador puede liberar sólo con versión exacta y excluir backlog anterior. 025 token aleatorio, digest persistido, 90 días, replay de baja idempotente, sin exposición de dirección o existencia. Origen directo HTTPS, POST exacto, cuota independiente, GET sin efectos. No registrar token ni cuerpo. Carrera final con SMTP, grants, retención y proveedor real pendientes. [85](85-correo-supresion-baja.md).

## Tarjeta artística de laboratorio

GET exacto, cuota previa a DB, PUBLIC vigente/noindex y canonical exacta, sin cookies para autorización. Sólo datos de tarjeta, foto PNG validada y arte de catálogo; JSON_HEX_TAG/AMP/APOS/QUOT impide cierre del elemento JSON. CSP sin red ni formularios, no-store/no-referrer/noindex. No es exportación privada ni concede acceso. Reservado mail-preferences-lab en ProfileSlug; falta auditoría de colisiones previas y de runtime real. [86](86-tarjetas-arte-publicado.md).

## Tarjeta privada de invitado y exportación offline

Separar representación PUBLIC (slug/canonical) de representación privada (ámbito e ID de evento, sesión, grant, snapshot, sin fallback público). La URL privada no es una capacidad; BFCache se limpia y revalida, sin garantía de borrar copias o impedir captura. CLI offline no es autoridad de publicación: el operador obtiene y custodia la respuesta pública autorizada, verifica release exacto y no trata fuentes de usuarios como autorizadas. No montar el CLI en webroot ni usarlo como servicio público. [87](87-exportacion-arte-y-tarjeta-privada.md).

## Descargas artísticas opcionales

Doble autorización, identidad y hash del documento; descargas privadas por capacidad separada y grant vigente, no por slug ni token en URL. Validar backend nuevamente después del trabajo. El proceso no recibe secretos ambientales ni comandos del cliente, y opera con lock, presupuesto y timeout; falta aislamiento OS real, límites y crash cleanup. La copia descargada no se revoca. [87](87-exportacion-arte-y-tarjeta-privada.md).

## Entrega única y transferencia de calendario

La capacidad manual en fragmento es opcional y puede quedar en servicios de mensajería; no usar query, OG, QR ni analítica. El cliente elimina fragmento y exige POST explícito. El correo separado exige propietario y grant pendiente, CSRF, consentimiento declarado, presupuesto, reserva antes de red y segunda autorización. No se almacenan dirección/cuerpo/bearer; no se reintenta ni borra reserva ambigua. Proveedor recibe secretos, falta aceptación de supresión, antiabuso, retención y operación. Calendario sólo transfiere título/horario autorizado por acción expresa. [88](88-entrega-invitaciones.md).

## Nuevas fronteras: horario publicado y supresión

Amenazas: filtrar fecha privada al publicar, actualizar sin consentimiento mediante una edición posterior, IDOR del ICS, inyección de líneas iCalendar, replay de CAS y correo a destinatario bloqueado. Controles: selección por versión de política/revisión/fecha, lectura autorizada de snapshot, escape/folding, contador monotónico, confirmación explícita y consulta fresca 024 antes de transporte. El bloqueo concurrente posterior a la última lectura y copias importadas no son revocables; falta aceptación real. [89](89-calendario-publicado.md).

## Evidencia y corrección — 2026-12-15

La barrera temporal de RSVP y buzón vuelve a consultar UNIX_TIMESTAMP() antes de commit/retorno de datos; el vencimiento de derecho, concesión o sesión revierte toda la operación. Si reloj retrocede, rechazo cerrado. 32 checks RSVP y 30 buzón PASS en 49548274326/152555284235, ocho nuevos; caminos normales SQL real reejecutados. No sustituye prueba de carrera simultánea bajo locks ni revisión de todos los endpoints.

## Barreras transaccionales y alcance de permisos — 2026-12-15

Publicación, checkout, despacho y grant gratuito revalidan autorización final y vencimientos aplicables con reloj SQL; vencimiento revierte las mutaciones realizadas en la transacción, reloj regresivo se rechaza. Checkout READ COMMITTED por transacción conserva locks explícitos y unicidad. Cinco carreras reales en esquema desechable prueban exclusividad de canje, CAS RSVP, idempotencia de buzón, cupón y último cupo de campaña. CI 49562815650 confirma 9 labs. Nuevo ejercicio de cuenta de lectura limitada a columnas públicas y de autorización, sin sesiones/hash/cotizaciones ni escritura; su acceso a columnas de revisiones no constituye RLS. No afirmar mínimo privilegio completo ni seguridad de hosting.

## Recuperación y separación SQL — 2026-12-15

Copia restaurada desechable se comprueba antes de mutar, luego se revocan sesiones/tokens pendientes/grants y admin, deshabilitan principales, retiran publicaciones y opt-in y eliminan intentos OIDC. Verificación InnoDB, ledger fijado, lock, rollback inducido e idempotencia; fuente permanece idéntica. No resuelve contraseñas/identidades borradas posteriores al snapshot, efectos externos ni activación de servicio. Mantener workers bloqueados operativamente. Conjuntos cifrados rechazan mezcla de miembros; no son mecanismo antirrollback de copia antigua. Lector público separado audita grants exactos tras cuota; registro y verificación exigen autocommit. Cuentas restringidas no equivalen a RLS. Evidencia y límites en 41/42/70/71.

## Grants y autorización federada — 2026-12-15

CI 49600333800 valida grants por columna con cuentas reales y rechazos amplios/cruzados. Receptor webhook sin UPDATE; separar reconciliación. CLI audita antes de claim; validación/cuota antes de conexión de webhook dedicado. OIDC autocommit y hash tras Argon2id, prueba ID-token final y rollback si vence. No RLS; el fence de recuperación no bloquea globalmente workers ni resuelve efectos externos. Hosting NO-GO.

### Avance de seguridad — 2026-12-16

El montaje separado de invitados audita cinco roles SQL: sesión, lector, RSVP, buzón y detalles. No inicializa credenciales del propietario ni recurre al montaje compartido si falla. La separación por columnas no sustituye el aislamiento por filas.

### Auditoría conjunta de conexiones (2026-12-16)

Los montajes restringidos de organizador, invitado, propietario, OIDC, administración y facturación comprueban grants exactos, principales distintos, esquema común y prueba de servidor MariaDB mediante lock aleatorio efímero visible desde todas las conexiones. Liberación confirmada incluso ante error; no es un lock de negocio ni RLS. No se devuelven nombres de cuentas ni de lock. Los montajes de laboratorio de publicación, OIDC, administración y billing exigen esquema descartable; organizador conserva el destino de configuración privada. Se amplían casos negativos del lab de facturación. Pendiente CI de esta revisión.
