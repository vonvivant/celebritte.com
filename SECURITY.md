# Seguridad

## 2026-12-16 — montaje privado común

El dispatcher unificado es exclusivamente privado y no se carga desde public/index.php. Las 12 capacidades son explícitas, las factories no seleccionadas no se invocan; prefijos ambiguos o ausentes no caen a otro router. Verificación webhook previa al factory y quota previa a sitemap/baja se conservan. El caller confiable debe construir factories restringidas y configurar cuotas/verificador; el dispatcher no audita por sí mismo una factory arbitraria. Aceptación TLS/FPM y configuración comercial aún obligatorias.

## 2026-12-16 — entrega de identidad y activación segura

El nuevo montaje privado no expone el código en URL/respuesta ni registra secretos. La activación fija contraseña y verificación en una transacción vinculada a digest de dirección de la cola; la cuenta de alta no puede escribir password_hash. Los perfiles de solicitud, activación, reset y worker son distintos; permisos por columna no equivalen a RLS. El worker verifica TTL/estado/destinatario antes de SMTP, limpia el sobre al terminar y no reenvía automáticamente un resultado incierto. El intervalo entre última comprobación y transporte no es atómico con el proveedor; un código revocado no recupera vigencia. Sin cambio de email habilitado, ni validación de SMTP/TLS real ni antienumeración temporal certificada. Ver [91](docs/91-entrega-identidad.md).

## 2026-12-16 — actualización de integración

Las factories compuestas requieren prueba de servidor/esquema común y principales distintos; los montajes HTTP restringidos de publicación y billing no admiten fallback. Las cuentas limitadas por columnas no constituyen aislamiento por fila; no usar credenciales de fixture en despliegue real.


## 2026-12-16 — separación administrativa

Elevación es el único perfil administrativo con acceso al hash de contraseña y semilla MFA cifrada. Los otros tres roles no pueden emitir sesiones admin ni mutar principales; moderación sólo retira punteros publicados. OIDC no puede insertar password ni opt-in. No equivale a RLS.

## 2026-12-16 — evidencia y dependencias actuales

Se validan roles separados Remember, organizador e invitados con MariaDB descartable; autorización por aplicación, no RLS. DELETE sólo se permite explícitamente a contenido del organizador sobre tres tablas; ningún rol invitado puede emitir grants, leer sesiones del dueño ni credenciales. El montaje aislado de invitados no invoca al propietario. No activar rutas, SMTP ni cron comerciales.

Estado: implementación parcial de laboratorio, no aplicación aceptada para despliegue. No publicar este código como sitio web.
Repositorio público: no incorporar secretos, datos de invitados, credenciales, dumps ni respaldos.
La política de publicación es pura; los adaptadores de laboratorio resuelven identidad, concesiones, revocación y derechos. No hidratar snapshots desde HTTP. Su aceptación SQL/HTTP integral permanece pendiente.
Objetivo OWASP ASVS 5 nivel 2 y controles adicionales críticos; no constituye certificación.
Canal privado de reporte, responsables, política de incidentes y divulgación coordinada pendientes. No abrir issues públicos con secretos ni vulnerabilidades explotables.
Ver [modelo de amenazas](docs/03-seguridad.md), [deuda](docs/12-deuda-tecnica.md) y [operaciones](docs/10-qa-operaciones.md).

## Actualización 0.4.0
Nuevas primitivas: Argon2id con memoria inicial 64 MiB, 3 pasadas, 1 hilo (calibrar bajo concurrencia real); tokens aleatorios 256 bits, digest binario, SensitiveParameter. No implementan autenticación ni consumo atómico. Límites/rate limit, control de intentos, anti-enumeración, MFA y pruebas DB siguen siendo bloqueantes.

## Actualización 0.5.0
Configuración de DB sólo desde rutas confiables de bootstrap/CLI, fuera de webroot y repo, archivo regular sin enlace final, sin permisos group/other y máximo 16 KiB. El control depende de rutas reales correctas y padres/ACL confiables; no pretende resistir un actor local capaz de modificar esos padres. No volcar objetos ni argumentos de excepciones (var_export/reflection no son protegidos por __debugInfo); configurar zend.exception_ignore_args=On, display_errors=Off en producción. PDO MySQL local solamente, sin conexión persistente ni multi-statements, excepciones y prepared nativos. Probar driver y permisos antes de producción; TLS remoto no soportado. Migraciones sólo inventario/plan puro, no ejecutor.

## Actualización 0.6.0
El runner sólo acepta los bytes exactos de 001. El adaptador requiere conexión dedicada sin reconexión, autocommit y permisos DDL segregados. Lock cooperativo, no impide cambios externos. Verificación final sólo de nombres de tablas; estructura y permisos pendientes. No exponer por HTTP ni utilizar en producción. Cerrar conexión aun si RELEASE_LOCK falla; redactar errores PDO.

## Actualización 0.7.0
El alta interna no concede sesión ni email verificado ni publicación. Email ASCII case-insensitive, no alias rewriting; política revisable. Preparar rate limit, antienumeración (incluido timing), cuotas y verificación antes de exponer endpoints. PDO usa transacción propia con prepared nativos; errores genéricos y sin retry, cerrar conexión ante fallo/commit ambiguo. No registrar email/password/hash ni argumentos. OwnerDraftAccess exige IDs del actor y workspace verificados, titularidad, cuenta/membresía activas, email verificado y estado DRAFT; snapshot confiable coherente, no datos HTTP. Sin enforcement HTTP/SQL ni pruebas de concurrencia real. Ver 19.

## Actualización 0.8.0
Verificación de correo interna: token CSPRNG de 256 bits, digest binario, propósito VERIFY_EMAIL, vigencia provisional 24 h, revocación y consumo condicional con lock de cuenta. No devolver bearer por HTTP ni registrarlo; sólo componente de entrega confiable. Sin envío implementado. Antes de endpoints: rate limit, respuestas uniformes, POST de confirmación (GET no consume), no-store, no referrer, sin terceros, cambio de email bajo mismo lock y revocación, outbox protegido y pruebas concurrentes reales. No concede sesión. Adaptador PDO experimental sin MariaDB real.

## Actualización 0.9.0
PasswordSession es interno; exige throttling antes de Argon2id. Dummy hash con parámetros actuales reduce diferencias de costo, no garantiza antienumeración. Candidato activo y verificado, hash revalidado bajo lock antes de insertar digest de sesión; TTL absoluto 12 h y resolución comprueba vigencia, revocación y estado de cuenta. No cookie/HTTP, idle timeout, MFA ni revocación global. Cambios de contraseña/email/estado deben revocar todas las sesiones atómicamente bajo lock para impedir resurrección al reactivar cuenta. No exponer hash/token ni reutilizar sesión prelogin; cierre de conexión ante error/commit incierto. Ver 21.

## Actualización 0.10.0
Recuperación interna requiere cuenta activa/verificada con password local, digest de token separado por propósito RESET_PASSWORD, TTL 30 min, bloqueo de usuario antes de escrituras y consumo condicional. Cambio de hash, revocación global de sesiones y tokens de recuperación restantes en una transacción. El bearer sólo se entrega a componente confiable, nunca al solicitante HTTP. Rate limit antes de Argon2id incluso para tokens falsos sintácticamente válidos. No se implementó cambio de email, suspensión, entrega, recuperación MFA ni OAuth. Requerir pruebas reales de carrera login/reset y revocación/mutación; no desplegar.

## Actualización 0.11.0
ShareMetadata sólo personaliza perfiles activos/verificados con opt-in público y eventos live PUBLIC, sin depender de indexación; no confiar en flags o IDs del cliente. Deniega tarjetas/ICS para privados o por invitación en esta versión. No exponer slug privado, nombres, asset IDs, tokens ni fechas. Escapar HTML, validar slugs y generar URL exclusivamente del origen canónico; no usar Host arbitrario. Imagen aprobada por recurso/revisión aún requiere autorización persistente y gateway de media con revocación/purga. Los QR no son grants ni entradas; encoder debe ser local, validar payload, contraste, zona de silencio y formato. No enviar links privados a API QR ni a terceros de calendario. Sin endpoints, CSP, comprobación de media o exportación final. Ver 23.

## Actualización 0.12.0
Nuevo gate interno de cuotas con clave HMAC independiente de 32 bytes aleatorios, presupuestos global, IP y cuenta normalizada, ventanas fijas y almacenamiento privado local con lock estable. Aplicar antes de lookup/Argon2id, incluido reset consume con token sintáctico válido. Todo false/error bloquea operación; no catch-and-continue ni fallback permissivo. IP confiable de transporte, no X-Forwarded-For arbitrario. HMAC es seudonimización, no anonimización. Directorio preaprovisionado fuera de webroot/repositorio, 0700 y archivos 0600, verificar ownership/ACL/parents/local FS; no proteger contra otro proceso con mismos permisos. No rotar key o reemplazar lock/state durante tráfico. Sin HTTP, protección distribuida, política de proxy, métricas ni prueba de carga real. Ver 24.

## Actualización 0.13.0
SessionTransport es helper puro, no middleware. Cookies __Host-celebritte_session (Lax, máximo 12 h y no superar TTL restante real) y __Host-celebritte_preauth (Strict, máximo 10 min), Path=/, Secure, HttpOnly, sin Domain. Validar transporte HTTPS canónico, headers no ambiguos, duplicados de cookies y parámetros de formulario; CSRF HMAC con clave externa independiente 32 bytes, ligada a cookie, acción y expiry, POST/Origin exacto y Fetch Metadata si presente. Preauth no autentica, CSRF no concede permiso ni es one-time; sin token en URLs/logs, no cachear formularios. En login válido emitir sesión fresca y borrar preauth; logout requiere resolver sesión y revocar servidor antes de confirmar. Integración, rotación de claves/cookies, revocación, MFA y pruebas de navegador pendientes. Ver 25.

## Actualización 0.14.0
IdentityGateway exige contexto HTTPS canónico confiable y CSRF antes de login/logout; cuota antes de lookup/hash en login. Rechaza login si detecta cookie de sesión previa; logout revoca antes de limpiar. Respuestas internas 403/429/401/503 sin cookies, 204 con cookies sólo tras confirmación del servicio. No exponer objeto, cabeceras ni excepciones a logs; emitir Set-Cookie por separado y no-store. TTL cookie provisional 43140 s, expiración DB autoritativa, exacta restante pendiente. No garantiza antienumeración ni impide abuso del logout; falta parser, bootstrap, rutas, límites de request/proxy y pruebas reales. Ver 26.

## Actualización 0.15.0
IdentityPost acepta sólo contexto directo HTTPS y host canónico exacto, rutas POST exactas, Content-Length coherente y formulario limitado con nombres literales únicos. Rechaza forwarding, method override y encodings no soportados; no usar detrás de proxy sin contrato confiable. PHP puede colapsar cabeceras antes del parser: verificar rechazo de ambigüedad en servidor/proxy. Validar CSRF, cookies y cuota en IdentityGateway; parsear no autoriza. No registrar cuerpo, server array, cookies o credenciales. No hay rutas activas, emisión HTTP, ni prueba real de dispatch. Ver 27.

## Actualización 0.16.0
IdentityHttp limita lectura a 8193 bytes para detectar exceso sobre 8192, usa parser y gateway sin fallback permisivo. IdentityResponse sólo acepta status enumerados y par canónico sesión/preauth en éxito; errores sin cookies, no-store, noindex, no-referrer, nosniff y CSP restrictiva. 204 sin Content-Length, 405 con Allow POST. No emite headers ni controla framing/duplicados colapsados por infraestructura, TLS o buffering previo. No registrar objetos/cookies/cuerpos; la redacción de debug no sustituye control de logs. El mapeo público de 401 y demás respuestas aún requiere revisión HTTP y UX. No desplegar.

## Actualización 0.17.0
IdentityForm sólo genera descriptores GET de rutas exactas en contexto directo HTTPS/host canónico; rechaza forwarding, método, cuerpo declarado, origen/fetch-site no permitido y cookies ambiguas pertinentes. Login emite nuevo preauth de 600 s y CSRF, no adopta sesión previa; logout liga CSRF a bearer válido sintácticamente sin autenticar ni revocar en GET. HTML fijo sin JS, atributos y etiquetas permitidos, no-store/noindex/no-referrer/nosniff y CSP form-action self. No registrar cuerpo/headers/CSRF, no confiar en contexto cliente. Renovar preauth invalida formularios previos con cookie anterior; navegación cross-site GET se rechaza si Fetch Metadata la indica. Falta probar navegador, infraestructura, cuotas de GET, cookie inválida y SAPI. Ver 29.

## Actualización 0.18.0
IdentityRouter admite sólo dos rutas exactas con HTTPS/host canónicos, GET/POST, GET sin cuerpo leído y POST delegado al parser existente. IdentityEmitter exige contexto de salida limpio, lista permitida de headers, ausencia de controles y longitud coherente; conserva Set-Cookie por separado. Rechaza output buffering activo. No confiar en variables de cliente ni montar fixtures en webroot. Las pruebas SAPI de loopback utilizan contexto y respuestas sintéticos, no prueban TLS, autenticación, PHP-FPM o servidor real. No reintentar mutaciones ante pérdida de respuesta. Ver 30.

## Actualización 0.19.0
Panel organizador: aislamiento por workspace/evento y capacidades; no roles globales por ser dueño. Bandeja/RSVP/objetivos privados por defecto, deseos moderados, wishlist opt-in. Email a destinatario organizador verificado y revalidado, contenido mínimo y enlace autenticado sin token; impedir IDOR, spam, fuga en OG/cache y CSV injection. GoalProgress sólo cálculo, no autorización ni finanzas. Sin UI/DB/SMTP implementados.

## Actualización 0.20.0
IdentityConfig exige directorio canónico privado disjunto de web/app, archivos regulares de propietario consistente, permisos restrictivos, un solo enlace y metadatos coherentes con descriptor abierto. Claves separadas y hash Argon2id de formato/costo actual, no secretos versionados. No acredita entropía real, ACL/padres, UID de FPM ni resistencia a actor local con igual UID; no usar rutas del cliente. Cuotas preexistentes, estado validado al consumir, no reset automático. IdentityBootstrap define producción con PDO dedicado y composición de controles; no ejecutado aún. No abrir rutas hasta pruebas reales; configurar display_errors off y no registrar configuración/objetos. Ver 32.

## Actualización 0.21.0
La carga fija de declaraciones no deriva paths de clases o solicitudes. El router ensamblado redacta var_dump y bloquea serialize; no garantiza redacción de objetos internos inspeccionados por separado, reflexión o var_export. Prueba real de cuotas locales previas a lookup, estado corrupto fail-closed y CSRF inválido sin consumo. Sin fallback ante ausencia de PDO MySQL. No desplegar ni habilitar rutas antes de validar FPM/TLS/DB/hosting; ver 33.

## Actualización 0.22.0
Smoke HTTP aislado en loopback con PHP -S, raíz web vacía y configuración efímera, sin exposición de fixtures. No copiar tests/fixtures/identity_http_lab.php a producción: sintetiza HTTPS sólo para pruebas y usa cuenta ficticia/store secuencial no transaccional. Verifica rechazo de Host/ruta/método/CSRF/origen/cookie duplicada, estado de cuotas corrupto sin reparación, emisión/limpieza de cookies separadas y revocación del digest de laboratorio. No acredita TLS, navegador, framing de proxy, concurrencia, DB o hosting. Ver 34.

## Actualización 0.23.0
Aprovisionador offline create-only: directorio padre privado 0700 y destino inexistente, realpath canónico disjunto de web/app, mkdir exclusivo, umask 077, archivos exclusivos 0600, CSPRNG y hash señuelo actual; validación con cargador real. Nunca ejecutar desde HTTP o sobre estado existente; fallo deja destino para inspección offline, no rollback automático. No garantiza ACL/padres/UID, durabilidad de directorio o aislamiento frente a mismo UID. No imprimir secretos. Sin despliegue.

## Actualización 0.24.0
public/index.php es bloqueo de release, no autenticación: responde 503 vacío, no-store/noindex/no-referrer/nosniff/CSP, sin cookies ni acceso a config o DB. No existe flag de habilitación. .htaccess candidata, no validada en Apache. ReleaseLayout exige raíz canónica, inventario exacto de dos archivos, permisos sin escritura grupo/otros, nlink=1 y hashes coincidentes con fuente local. No acredita origen confiable, ACL/padres, configuración efectiva del servidor o seguridad ante mismo UID. Nunca publicar repo completo. Ver 36.

## Actualización 0.25.0
IdentityEntry exige decisión de activación confiable, HTTPS/Host/ruta/método/peer y ausencia de forwarding/override antes de factory; errores sin fallback. No conectar a public/index.php todavía. Se preservan el bloqueo incondicional y ReleaseLayout de 0.24.0.

## Actualización 0.26.0
Auditor de topología detecta ausencia o alteración de claves únicas y FK compuestas de tenancy, referencias externas y acciones CASCADE. No acredita integridad de filas, columnas, CHECK, privilegios, visibilidad completa, triggers, ni consistencia concurrente de metadatos. CLI offline, cuenta de auditoría autorizada, sin escrituras de datos ni DDL; conexión configura sesión como DatabaseConfig. No usar resultado para activar runtime. Ver 38.

## Actualización 0.27.0
Auditoría de columnas e índices amplía cobertura de esquema; verifica defaults privados, tipos binarios de identificadores y digests, ENUM, precisión temporal y ausencia de expresiones generadas. No verifica CHECK, enforcement, ledger, privilegios, filas ni triggers. Metadatos de motor y formas implícitas de índices deben comprobarse en MariaDB real. No usar resultado como habilitación. Ver 39.

## Actualización 0.28.0
Auditor exige CHECK de expiración exactos y un único registro APPLIED de 001, hash fijado y fechas coherentes. No verifica enforcement de constraints, privilegios, integridad de filas o procedencia del release; sin consultas reales. No habilitar runtime por resultado parcial.

## Actualización 0.29.0
Auditor de seguridad exige cero objetos ejecutables y vistas visibles, FK/CHECK/unique_checks activos en las dos sesiones, y grants directos exactos de login/logout sin delegación ni roles declarados. SHOW GRANTS puede contener verificador de autenticación: no imprimir ni registrar filas. Cuenta de auditoría separada; no se certifican permisos efectivos, roles implícitos, visibilidad o enforcement. No activar runtime por este resultado.

## Actualización 0.30.0
Laboratorio CLI mutante exclusivamente para servidor aislado, esquema desechable nuevo y autorización explícita; prefijo de base y flag son barreras, no prueba de aislamiento. Requiere cuentas separadas, visibilidad completa y ausencia de tráfico. No ejecuta DROP ni limpieza automática, conserva fixtures y falla sin retry. No imprimir secretos. Los tests de enforcement y grants reales están preparados, no ejecutados; ver 42.

## Actualización 0.31.0
Studio piloto fuera de public/, demo local sin red, cuenta, almacenamiento persistente o efectos de RSVP/deseos. CSP local restrictiva (script/style inline sólo prototipo), textContent para textos, imágenes locales JPG/PNG/WebP por MIME y tamaño <=512 KiB; no subir a servidor ni considerar validador de contenido real. Export JSON puede incluir imágenes y texto del usuario: conservar privado. No importar JSON no validado. Editor/renderer productivos requieren esquema validado servidor, CSP sin unsafe-inline, autorización y media segura. Ver 43.

## Actualización 0.32.0
Ornamentos SVG construidos por DOM a partir de geometría fija, sin markup de usuario ni red. Se mantienen las restricciones del piloto; no habilitar upload SVG ni reutilizar CSP experimental en producción. Falta auditoría de seguridad integral y a11y.

## Actualización 0.33.0
Sin cambio a autorización, CSP, media o superficie pública; el Studio sigue aislado. El nuevo catálogo no implica publicación.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. CSP y límites de media intactos; SVG fijo por DOM, sin markup de usuario.


## Actualización 0.38.0
No se amplía superficie pública ni red; falta auditoría real. Se conserva la tarjeta de 0.37.0. Transiciones de Studio locales; sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
Demo local con CSP restrictiva y sin tráfico HTTP(S) observado en smoke test; no acredita auditoría. Ver 47. QA de demo aislada, no del subsistema productivo. NO-GO.


## Actualización 0.40.0
Instalador npm opt-in sin scripts, licencias y versiones fijadas; falta revisión de dependencias, integridades y CSP del preview generado. No cargar fuentes remotas en invitados. Ver 48. No se descargaron paquetes ni se ejecutaron pruebas de navegador/PHP. NO-GO.


## Actualización 0.41.0
Historial local de HEX validados, sin red; futuro aislamiento por cuenta pendiente. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Se reutiliza la entrada local con sus límites anteriores; no se incorporan URLs remotas ni SVG del usuario. Sin auditoría de decodificación.


## Actualización 0.43.0
Sin nueva red ni HTML arbitrario; rueda CSS y RGB validado. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
SVG fijo por DOM, color validado; sin auditoría nueva. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Geometría SVG fija por DOM; sin archivos externos ni SVG arbitrario. No modifica CSP ni seguridad de media.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. Geometría SVG fija por DOM, sin recursos externos ni SVG arbitrario; CSP y media no cambian.


## Actualización 0.47.0
IDs fijos, límites y RGB validado; sin SVG arbitrario. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Geometría fija, transformaciones numéricas acotadas y color HEX validado; sin entrada de SVG arbitrario.


## Actualización 0.49.0
Modo de edición local y offsets acotados; sin nuevos datos arbitrarios. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Transformaciones numéricas acotadas; sin datos arbitrarios. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
Transformaciones acotadas y SVG local; no añade red ni markup arbitrario. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
Guías locales efímeras, no se acepta markup ni se agrega red. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Movimiento acotado local, sin nuevos datos ni markup arbitrario. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
Selección efímera y offsets acotados; no añade markup ni red. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
Bloqueo de geometría de editor, no control de seguridad ni autorización. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Arrastre conjunto local, sin nuevo markup ni red. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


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


## Actualización de fronteras experimentales
Lectura PDO del organizador con propietario activo y scope workspace/evento, snapshot repeatable-read read-only y límite de filas; escritura RSVP con autorización bajo lock y CAS de versión, outbox en la misma transacción. Las pruebas con dobles no acreditan SQL, permisos ni aislamiento real. No usar borrador 002 ni adaptadores en producción. Fallos SMTP ambiguos/lease vencido requieren revisión, no reenvío ciego. Mantener entrada pública bloqueada y secreto fuera de webroot. [Estado vigente](docs/70-estado-vigente.md).

## Superficie privada del organizador

Las mutaciones de propietario (RSVP, agenda, wishlist, bandeja e invitaciones) revalidan sesión y membresía en la transacción, bloquean el evento y aplican CAS. CSRF independiente para contenido; límites de cuerpo 2048/20000 bytes, cuotas, ámbitos compuestos, rechazo de campos extra, texto literal y limpieza DOM al perder acceso. No se habilitan rutas públicas ni permisos de invitados/colaboradores. [Contrato](docs/31-panel-organizador.md).

DatabaseConfig exige archivo regular de ruta absoluta canónica, fuera de raíces, modo 0400/0600, nlink=1, cotejo lstat/fstat de dev/ino/uid; padres y ACL siguen siendo frontera confiable. connect exige PHP 8.5.x 64 bits. Ejercicio DB desechable no ejecutado; sin prueba de aislamiento/concurrencia SQL ni aceptación del esquema 002. Outbox: lease, fencing, elegibilidad y cuarentena; nunca reenvío ciego ante SMTP ambiguo. [Gates](docs/70-estado-vigente.md).

## Backup de artefactos offline

BackupEnvelope autentica antes de restaurar y publica archivos privados sin sobreescritura; no incorpora claves al respaldo. Directorios/ACL confiables y origen quiescente son requisitos. V1 límite 16 MiB; V2 streaming hasta 1 GiB y temporal plaintext privado hasta validar el registro final, no snapshot SQL, no durabilidad de directorio demostrada ni política de rotación/retención completa. Ver [71](docs/71-backup-artefactos.md). DT-008 abierto.


## Preferencias del organizador

La mutación de preferencias exige sesión y OWNER revalidados bajo lock de evento, CSRF de contenido y CAS. Identificador de recurso igual al evento de la ruta. No admite eliminación ni concede autorización a invitados por activar `shareWishes`. La aceptación de concurrencia y grants en MariaDB real sigue pendiente.


El worker de notificaciones exige resolución de consentimiento/destino explícita, revalida lease y propietario antes del transporte, no incluye IDs ni contenido privado en el correo, y no reenvía automáticamente tras resultado ambiguo. Revocación entre última comprobación y entrega aún posible; no activar hasta validar límites temporales, preferencias, SMTP y DB. [72](docs/72-worker-outbox.md).


V2 autentica secuencia y final con Sodium secretstream; falla cerrada, sin reemplazar destino ni publicar salida parcial. Un corte puede dejar plaintext temporal en directorio privado; requiere operación segura, no limpieza destructiva automática. [71](docs/71-backup-artefactos.md).

Importación Studio v1: esquema de campos permitido, catálogo y referencias de capas comprobados; rechaza formatos activos y URLs de foto, limita tamaño y píxeles, decodifica antes de reemplazar, evita lecturas obsoletas. Archivos locales pueden contener fotos privadas: no subir a repositorio ni compartir sin autorización. No equivale a validación de servidor ni saneamiento EXIF de producción. [73](docs/73-importacion-studio.md).

Transporte SMTP de TLS implícito (TLS 1.2/1.3, verificación de CA y hostname, AUTH PLAIN sólo dentro de TLS, MIME UTF-8/base64, tiempo acotado de I/O y clasificación de resultado final DATA). 55 comprobaciones ejecutadas en PHP 8.4.24 y servidor TLS sintético loopback; blobs exactos cotejados. No SMTP externo, no credenciales reales, no resolver persistente ni cron. El timeout de DNS del sistema puede exceder el plazo interno; no garantiza exactly-once. Ver [contrato](docs/72-worker-outbox.md). DT-058 abierto.


Avisos 003: consentimiento explícito y vínculo de correo verificado, sin enviar backlog; resolución final exige fence y margen de lease. No garantiza atomicidad DB/SMTP. `ImplicitTlsSmtpTransport` redacta var_dump y bloquea serialización (no protege reflection/var_export). Mantener fuera de HTTP y sin habilitar entrega hasta validar cambios de propietario/membresía, permisos, credenciales y tiempos. [74](docs/74-consentimiento-avisos.md).


Worker CLI: sólo ejecución explícita con configuración habilitada; no secretos en argumentos, no carga por HTTP, CA del sistema, directorio/archivos privados, mutex local y cuota persistente antes de claim. No protege contra procesos con permisos sobre directorio ni garantiza cuota multi-host; no activar cron hasta aceptar proveedor y DB. [75](docs/75-worker-cli.md).


Metas monetarias: sólo propietario activo verificado, sesión vigente y lock de evento, revisión append-only con actor de servidor, sin datos de pago ni rutas públicas. No autorizar UPDATE/DELETE del historial al proceso de edición; retención y eliminación legal por proceso separado pendientes. [76](docs/76-metas-monetarias.md).


Eventos propios: revalidación de propietario/cuenta verificada/membresía/sesión bajo lock; creación fuerza DRAFT/PRIVATE/noindex; edición y archivo sólo de borradores privados. No admite actor, visibilidad o publicación desde formulario. Las rutas nuevas se reservan para altas de perfiles; auditar colisiones existentes antes de activar. [77](docs/77-eventos-propios.md).

Autoguardado Studio: copia local sin cifrado, opt-in por pestaña, tokens aleatorios y CAS transaccional entre escritores del mismo origen; al eliminar se conserva tombstone sin contenido. No equivale a aislamiento frente a scripts del mismo origen, dispositivos compartidos ni borrado forense. [78](docs/78-autoguardado-studio.md).

ICS del propietario: reautoriza la sesión y el ámbito en lectura, sin token en URI, cuota GET, attachment con nombre constante, no-store y noindex. CLASS:PRIVATE es una indicación del formato y no una barrera de acceso en el cliente. El archivo contiene información privada; no compartirlo ni prometer revocación de archivos ya descargados. [79](docs/79-cronograma-ics.md).

HTML local Studio: exportación estática sin scripts, rutas ni credenciales; CSP con recursos locales data: para fotos, no conexión externa. No es autorización, cifrado ni borrado remoto; contiene datos del proyecto y no debe compartirse si son privados. [80](docs/80-exportacion-html-local.md).

Policy::guestMayRead para PRIVATE/INVITE_ONLY exige coincidencia exacta de policyVersion entre snapshot confiable y grant, adicional a live, eventId, scope, expiración y no revocado. Versiones enteras 1..999999999999999999; null de snapshot incompleto deniega acceso privado, incluso si ambos faltan. PUBLIC y reglas de indexación conservan contrato. Volver a una visibilidad anterior no revalida un grant de versión vieja si persistencia incrementa la versión en cada transición. [13](13-contrato-publicacion.md).

## Controles adicionales del laboratorio

OIDC rechaza código/verifier/nonce/reloj inválidos antes del transporte; reloj y digest de sesión inválidos antes del consumo de state. Transporte HTTPS sin redirects, requisito de libcurl actualizado. El cliente de invitados rechaza fechas UTC normalizadas por Date.parse; no reemplaza validación/autorización server-side. Las pruebas aisladas no acreditan TLS, proveedor, DB ni navegación real.

## Sitemap y códigos QR

El sitemap sólo emite URLs canónicas con `Policy::mayIndex` y snapshot de propietario activo, revisión publicada y derecho vigente; el adaptador PDO devuelve XML vacío sin consultar datos en sandbox o si la política global está apagada. Limita 500 candidatos, rechaza duplicados y no emite resultados si falla la transacción. El QR local valida origen/segmentos, no usa servicios externos y no codifica tokens. Una URL válida no constituye autorización; tarjeta pública requiere ShareMetadata de snapshot autorizado y el destino revalida acceso. No montar hasta aceptación real; no prometer retirada instantánea de buscadores ni revocación de archivos impresos.

## Exportaciones autorizadas y revisión íntegra

Las rutas de tarjeta y QR de laboratorio sólo aceptan lectura pública vigente, revisión validada, dirección canónica exacta y noindex; no admiten bearer en URL. La tarjeta aplica exclusivamente colores hexadecimales y texto escapado de la revisión. El sitemap valida las revisiones con el mismo lector de integridad y limita bytes acumulados; no emite payload ni identificadores internos. La descarga ICS invitada reutiliza snapshot/permiso y cuota GET, sólo agenda guests, sin destinatarios, credenciales ni IDs internos en claro. CLASS:PRIVATE es una indicación de calendario, no una ACL; los archivos ya descargados no pueden revocarse. No hay feed remoto ni sincronización automática. La validación focalizada no autoriza el despliegue.

## Segmentación, reloj final y previsualización Remember

El índice de sitemap no consulta ocupación, incluye las 256 particiones fijas y no expone IDs. Cada partición vuelve a aplicar política y límites; sin resultados parciales ante error. La cuota HMAC separada limita trabajo antes del factory; no montar hasta aceptación de SQL y servidor. El reloj final de DB comprueba vigencia de derecho y grant en el snapshot coherente; no es garantía contra revocaciones concurrentes posteriores a ese snapshot. Remember preview exige sesión, origen, CSRF propio, cuota POST, autorización de evento y ancla presente en el cronograma autorizado. No acepta destinatarios, contenido de correo ni cambios persistentes. El emisor privado limita las tres parejas MIME/filename y prohíbe duplicados de cabecera.

## Fecha privada y Remember — incremento de laboratorio

Las mutaciones de fecha, reglas y consentimiento exigen ámbito workspace/evento, sesión de propietario, CSRF de contenido, cuota y CAS; revalidación bajo transacción. El consentimiento Remember no se hereda de notificaciones generales y se liga al ID del propietario, hash de correo verificado y generación de verificación. Ledger separado, sin destinatarios libres ni envío; no considerar sus filas autorización de entrega. Revalidación al enviar, bajas, supresión, cancelación, retención, carreras MariaDB reales y pruebas E2E pendientes. ICS de evento no contiene dirección, token, asistentes ni URL; CLASS:PRIVATE no sustituye ACL. Ver [83](docs/83-remember-persistencia.md).

## Entrega Remember de laboratorio

Cola propia y consentimiento independiente; merchant/environment se ligan a cada fila, scope y fence a cada operación. Sólo propietario activo/verificado, evento publicado y derecho válido, revisión de regla actual y consentimiento exacto; fecha posterior a publicación y no anterior a cambio de ancla. Sin direcciones libres. Resolver justo antes de SMTP con margen de 50 s; transacción termina antes de red, de modo que no elimina carrera residual de revocación posterior. No reenviar resultados inciertos ni leases vencidos. Los mensajes fijos no incluyen títulos, IDs, tokens o contenido de invitados. CLI sandbox explícita y sin instalación automática. Falta validación de concurrencia SQL, supresión por bounce/queja, baja externa y entrega real. [84](docs/84-remember-entrega.md).

## Supresión y baja de correo opcional

El hash de la dirección normalizada en 024 es pseudónimo sensible, no anonimización. Proteger registros, backups, parámetros SQL y acceso de operadores. 025 guarda sólo digest de capacidad aleatoria y digest de email; capacidad sólo permite bloquear avisos opcionales, no login ni lectura. GET inerte, POST explícito sin cookies, origen y cuota; respuesta uniforme. No loguear cuerpo, enlace ni bearer; no incluirlo en query, analytics o trazas. Los CLI requieren 024; sólo modo explícito de laboratorio añade link tras preparar 025 y verificar montaje. No elimina carrera de revocación posterior a última consulta. Proveedor de rebotes/quejas y aceptación comercial pendientes. [85](docs/85-correo-supresion-baja.md).

## Proyección de tarjetas artísticas

La vista artística reutiliza únicamente el snapshot autorizado publicado PUBLIC de laboratorio, nunca un grant privado o borrador. JSON embebido con JSON_HEX_*; elimina secciones, fotos ajenas a portada y metadata de edición. Shell generado fijo, CSP scripts inline de release, img-src data:, connect-src none, sin formularios ni marcos, no-store/noindex/no-referrer. No admitir HTML/SVG/URL del cliente. El QR codifica URL canónica pública, no credencial. Persisten carreras posteriores al snapshot, guardado de copias y aceptación de navegador/hosting. Reserva mail-preferences-lab evita nuevos perfiles en namespace de bajas; revisar colisiones existentes antes de montar. [86](docs/86-tarjetas-arte-publicado.md).

## Exportación artística y tarjeta privada (2026-12-14)

El CLI acepta una proyección pública guardada con shell exacto del release y reconstruye el renderer confiable sin red; esa comprobación no acredita autenticidad de datos ni vigencia de autorización. Uso exclusivo del operador con fuente recién autorizada, sin archivos privados ni publicación automática. Escritura acotada, atómica y sin sobrescribir. Vista privada requiere grant de invitado, no-store/noindex, sin bearer, QR o recursos remotos; no promete impedir copias ni revocación instantánea de una página ya abierta. Ver [87](docs/87-exportacion-arte-y-tarjeta-privada.md).

## Descargas de arte público y privado — 2026-12-14

Opt-in independiente, cuota previa a snapshot y segunda autorización tras render, comparación de revisión/política/ámbito/hash. Adjunto acotado sin caché; no bearer ni QR privado. El proceso utiliza spool y lock privados, args fijos, timeout y entorno limitado, nunca opt-out de sandbox. Verificar cgroup/descendientes, UID, padres/ACL, descriptores, límites y limpieza tras crash antes de montaje; no afirmar aislamiento de OS por el adaptador. Copia local no revocable, sin entrega automática. [87](docs/87-exportacion-arte-y-tarjeta-privada.md).

## Entrega de invitación y calendario — 2026-12-14

El fragmento opcional contiene una capacidad y sólo se copia bajo acción explícita; preferir código separado en canal no confiable. Limpiar antes de fetch, nunca canjear al abrir. Correo: POST de propietario con CSRF específico, dirección y bearer sensibles, reserva durable y doble autorización; no reintentar resultado incierto. No guardar contenido ni dirección en ledger; proveedor sí los recibe. Cuota dedicada, revisión antispam/retención/supresión y TLS/SQL/FPM reales pendientes. Calendario de actividad sólo por confirmación explícita, sin bearer. [88](docs/88-entrega-invitaciones.md).

## Calendario principal y supresión de invitaciones — 2026-12-14

El correo individual requiere una consulta independiente de supresión global tras la reserva y reautorización; ausencia de bloqueo no acredita consentimiento. Bloqueo, error y exceso de presupuesto impiden SMTP. La fecha principal sólo es visible por selección explícita con CAS de política, revisión y secuencia, bajo lectura autorizada; no se divulga la edición privada más reciente. ICS sin bearer ni URL privada, copias no revocables. Resta aceptación SQL/HTTP, privacidad, abuso y proveedor. [89](docs/89-calendario-publicado.md).

## Consentimiento de invitación y CSRF — laboratorio

Consentimiento individual positivo en laboratorio: cuenta activa con correo verificado, código de invitación vigente sin canjear, selección explícita por evento, política, expiración y CAS; retirada sin código. 028 es un borrador no aplicado. SMTP de invitación exige este control y la supresión global 024 después de la reserva 026. Sin autoenvío ni consentimiento inferido; ver [90](docs/90-consentimiento-destinatario.md). El consentimiento se liga al digest del correo y a su instante de verificación; un cambio de correo/política o caducidad impide entrega. No se añade un listado de consentimientos al propietario. Fallo de lectura, supresión o presupuesto agotado impide SMTP. La revocación posterior a la última comprobación no puede cancelar un handoff ya iniciado. Los cuatro nuevos ámbitos CSRF sólo se admiten con sesión de cuenta; no son intercambiables.

## Contención del lock de cuotas

Cuotas de archivo: espera monotónica acotada de 1 s por lock exclusivo; ningún error concede acceso ni reinicia el estado. Evaluar el impacto de hasta 1 s de ocupación de worker bajo carga antes de habilitar FPM; no se acredita resistencia distribuida. Ver docs/24-rate-limiting.md.

## Ciclo de historial de paneles privados

Mis eventos y Organizador se alinean con publicación, billing, admin y vista invitada: pagehide invalida la época de I/O, retira CSRF y contenido privado; pageshow persistido revalida mediante GET. Las respuestas atrasadas y sus handlers no rehidratan una vista posterior ni liberan su busy. No se considera esta barrera una autorización, borrado de memoria del navegador ni cancelación garantizada de POST; no reemplaza no-store, revocación, CAS ni revalidación del servidor. Pruebas con eventos sintéticos preparadas; falta aceptación real de historial/navegadores.

## Cuota no-op y SQL CI aislado

La omisión de escritura exige igualdad estricta del estado completo tras cargar bajo lock, no sólo una denegación. Cualquier reloj avanzado o carga parcial se persiste. No cambia el fail-closed ni se añade reintento HTTP. La reejecución exclusiva de timeout previo a carga pertenece al fixture sintético. CI SQL usa contenedor efímero loopback y credenciales aleatorias privadas, exige runner GitHub-hosted y flag explícito, no acepta destino remoto ni datos productivos. Sus resultados no sustituyen grants/ACL/restore de hosting.

## Regla antigua y pruebas con motor real

Una regla absoluta canónica anterior a la validación UTC puede permanecer editable/archivable aunque su recurrencia resuelva fuera de 2000–2100. RememberRule::decodeForRepair valida campos, bytes, canonicalización y toda la recurrencia civil; no devuelve instantes ni autoriza entrega. Alta, actualización y planificación usan validación estricta; la excepción tipada RememberUtcRangeException separa ese caso del almacenamiento corrupto. Materialización cuenta la regla como bloqueada y continúa con las demás; resolución de entrega devuelve null sólo si se confirma el payload canónico recuperable. Otros errores conservan rechazo cerrado. CAS, límites, consentimiento y autorización no se relajan. 17 checks del planificador y 10 checks focalizados de regla aprobados en PHP 8.4.24, fuente exacta cotejada; 139 aserciones del lab SQL 49462508319 incluyen recuperación y supresión.

CI MariaDB usa cinco esquemas desechables independientes y digest de imagen fijado. No pasa secretos ni destinos de producción a los labs, no envía SMTP. La aceptación real de permisos mínimos se limita a login de identidad; los demás fixtures usan cuenta de esquema de prueba. Inventario de marcadores registra ubicación y no contenido; no es scanner de secretos ni certificación. [42](docs/42-laboratorio-mariadb.md).

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

RSVP y buzón de invitados vuelven a consultar reloj SQL inmediatamente antes de retornar datos protegidos o confirmar la transacción; límite mínimo entre derecho, concesión y sesión. Si vence, rollback incluso después de escrituras de RSVP/outbox o mensaje/recibo/outbox; si retrocede reloj, error cerrado. Ocho casos adicionales con PDO guionado; job SQL incluye ambas suites focalizadas. El recorrido SQL normal de invitados pasa en b5dd1b3; no prueba simultaneidad real durante expiración.

SQL real amplía evidencia de separación tenant, canje, consentimiento, reembolso, MFA y OIDC (ver 42). No implica aceptación de permisos productivos ni protección de rama. No despliegue.

## Evidencia y corrección — 2026-12-15

Validación del endurecimiento temporal: 49548274326/152555284235, 32 RSVP y 30 inbox PASS, con 8 nuevas regresiones de reloj/rollback; 8/8 SQL real PASS. Sin relajación de CSP ni tolerancia artística.

## Evidencia de seguridad del laboratorio — 2026-12-15

CI 49562815650 confirma publicación/admin y carreras de cinco operaciones críticas, además de 201 comprobaciones focalizadas. Se añade revalidación final de sesión/derecho/cotización/política en mutaciones de publicación y billing, conservando rollback y rechazo cerrado. La cuenta candidata de lectura pública limita columnas, no filas; no es autorización para exponer acceso SQL ni poner el servicio en producción. Reportar hallazgos sin datos, tokens o secretos. Ver docs/03 y docs/70.

## Recuperación y grants — 2026-12-15

Ensayo de restore y cuarentena limitado a nueve esquemas descartables; no se restaura producción. Backup set autentica inventario y miembros, no frescura ni consistencia comercial. Cuarentena revoca accesos y retira publicación en copia, conserva datos para reconciliación y no activa workers. Lector público comprueba SHOW GRANTS exacto, conexión diferida tras cuota y sin fallback a escritor; no RLS. Alta/verificación exigen autocommit, cuentas separadas de columnas candidatas con 29 aserciones SQL aprobadas en 49584228054. No registrar secretos, dumps, hashes de credenciales o grants crudos.

## Separación de servicios — 2026-12-15

Perfiles public/signup/verify/reset/organizer_mail/links/mp_webhook/reconcile auditados en MariaDB; no RLS. Webhook sin UPDATE, worker separado, validación/cuota antes de conexión independiente. CLI audita antes de mutar cola. OIDC revalida prueba/sesión. CI 49600333800 nueve labs PASS; datos/transportes sintéticos, sin proveedor real. No imprimir SHOW GRANTS, mensajes PDO, bearer ni destinos. Producción NO-GO.
