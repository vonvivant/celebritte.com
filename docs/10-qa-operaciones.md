# 10 — QA y operaciones

## 2026-12-16 — actualización de integración

CI 49870863798 / 153680391989 sobre 0caaafc: 9/9 laboratorios MariaDB, 2499 aserciones cuantificadas (1537 funcionales, 757 restauración, 205 cuarentena), 346 del auditor sintético de grants y Studio smoke PASS. Se cuentan sólo líneas de evidencia con contador explícito. Regresión integral 49868034604 / 153670436853 sobre 02c9b1e: 125 PHP, 43 Studio, 43 QA, cero fallos. La integral de la revisión 0caaafc aún no está confirmada al registrar esta evidencia. La revisión posterior c7f406d incorpora dos entradas restringidas sin fallback, con 16 nuevos checks HTTP (CI 49871460176 pendiente al registrar). Para habilitación real sigue siendo necesario validar credenciales, TLS/FPM, restauración comercial con reconciliación, cron, límites y observabilidad; no usar laboratorios contra producción.


Unit dominio/validadores; integración MariaDB real con migraciones/transacciones/concurrencia; contratos HTTP, webhook, SMTP fixtures; E2E demo/editor/registro OAuth/checkout sandbox/publicación/RSVP/admin; visual/a11y por plantilla e idioma; aislamiento/privacidad, carga con sintéticos, SAST/DAST autorizado, secrets y dependencias. No ataques a terceros ni datos reales en QA. Safari iOS, Chrome Android, Firefox y Edge, móvil/escritorio. Evidencia por commit/entorno/versión/salida; no declarar aprobado sin ejecutar.

## Release
Entornos aislados, laboratorio local si no hay recursos adicionales. Hostinger compartido: preflight en plan real, procedimiento 14. Instalación, config sin secretos, permisos, cron, TLS, PHP/DB, build, migraciones, health y rollback. Build reproducible, lockfiles, SBOM, checksums. No .env/dumps/.git/claves en webroot. CI según presupuesto; runner local reproducible no depende de Actions pago. Expand/contract, backup previo, mantenimiento, smoke HTTP/pago/email y monitoreo. No migración irreversible sin prueba.

Backups cifrados DB/media/config no secreta, retención/acceso mínimo, copia separada, restore y consistencia. RPO 24h/RTO 4h son propuestas pendientes, billing/outbox reconciliar para reducir pérdida lógica. Alertas colas, SMTP, webhooks, divergencia pago, cuota, errores, latencia, backup. Incidentes: contener, revocar, evidencia mínima, corregir, restaurar, evaluar notificación legal, postmortem. Mantenimiento con webhook durable o error para retry y conciliación. Llaves separadas, logs sin PII.

## NO-GO
Críticos/altos abiertos, aislamiento roto, bypass pago, secretos expuestos, privados indexados, restore no probado, TLS/MFA admin ausente, pagos inconciliados, correo sin cuotas, assets sin licencia, menos de 50 diseños aprobados, idiomas o métodos de login faltantes. Excepciones menores con propietario, mitigación, fecha y aceptación explícita.

Registro autoritativo: 12; IDs históricos previos a 0.2.0 no reutilizados como nuevos bugs. Mantener CHANGELOG, SECURITY, CONTRIBUTING, ADR, OPENAPI, INSTALL, RUNBOOK y QA junto al código; últimos cinco pendientes cuando corresponda.

## Evidencia 0.3.0
PHP 8.4.24 local: bash scripts/test.sh, lint dos archivos y 1.920 aserciones aprobadas tras renombrar namespace. Pruebas puras, no MariaDB, HTTP, E2E, OAuth, pagos, cron, correo, restauración ni hosting real. GitHub se usa como repositorio de código; no despliegue ni CI remoto verificado.

## Actualización 0.4.0
Evidencia 0.4.0: PHP 8.4.24 CLI; lint de cuatro PHP nuevos, 143 aserciones identidad y 1.920 publicación (2.063). Hashes Git de archivos probados cotejados con árbol remoto. Preflight local falló como previsto por versión y cuatro extensiones (pdo_mysql, mbstring, intl, curl); Argon2id, openssl, fileinfo y sodium presentes. No MariaDB ni ejecución DDL; sin evidencia de HTTP, CI, hosting, SMTP, OAuth, pagos, concurrencia o restauración. Ejecutar preflight por separado del runner unitario.

## Actualización 0.5.0
Evidencia 0.5.0: PHP CLI 8.4.24, lint de los cinco nuevos archivos PHP, 41 aserciones infraestructura (configuración válida/negativa, permisos, redacción, enlaces, plan de migraciones y driver ausente). Blobs de esos cinco archivos cotejados con hashes Git locales. 2.063 aserciones anteriores no reejecutadas en este incremento; total acumulado 2.104. No se probó conexión real, SQL mode del servidor, PDO options con driver, DDL, lock/ledger, CI ni Hostinger. `scripts/test.sh` incluye suites previas y nueva suite/plan; exigir corrida integral antes de gate. Ver 17 para prueba DB aislada.

## Actualización 0.6.0
Evidencia 0.6.0: PHP CLI 8.4.24, lint de MigrationRunner, PdoMigrationBackend, MigrationPlan y test; 98 aserciones fake aprobadas. Blobs locales/remotos de los tres nuevos PHP, MigrationPlan y 001 cotejados. Casos: aplicación, no-op, inventario incorrecto, fuente alterada, lock denegado, fallo antes de DDL, fallo en cada una de nueve sentencias, fallo de verificación/transición, drift y reintento bloqueado. 2.104 checks anteriores no reejecutados (2.202 acumulados). No se probó SQL real, GET_LOCK, autocommit, permisos, caída real ni restore. Sin PDO MySQL/MariaDB local ni CLI de aplicación.

## Actualización 0.7.0
Evidencia 0.7.0: PHP CLI 8.4.24, lint de Registration.php, PdoRegistrationStore.php, OwnerDraftAccess.php y tests/registration.php. 191 aserciones nuevas (validación email, alta, errores de las cuatro escrituras, commit, begin y transacción ajena, 128 combinaciones de permisos de borrador y casos de ID inválido). El PDO simulado prueba orquestación, no SQL real ni rollback del motor. Se reejecutaron las 98 de migraciones; 289 aprobadas en esta intervención. Otras 2.104 son evidencia histórica, no nueva ejecución; total acumulado de suites distintas 2.393. Hashes de archivos nuevos, dependencias y migración cotejados con árbol remoto. Sin PDO MySQL, MariaDB real, CI, hosting ni HTTP. Pruebas reales pendientes en 19.

## Actualización 0.8.0
Evidencia 0.8.0: PHP CLI 8.4.24; lint de EmailVerification.php, PdoEmailVerificationStore.php, Credentials.php y tests/email_verification.php. 68 aserciones nuevas con fake PDO, 191 de registro reejecutadas: 259 aprobadas ahora. 2.202 checks históricos de las otras suites (2.461 acumulados de suites distintas). Hashes de los tres archivos nuevos, Credentials y test de registro cotejados; regresión de registro sobre archivos locales con hashes del commit previo. La suite examina secuencia, predicados SQL, respuestas simuladas, fallos en cada consulta, conteo de filas, commit y transacción ajena; no ejecuta SQL ni demuestra concurrencia, reloj DB o rollback real. No PHP 8.5 ni PDO MySQL/MariaDB local; sin CI, SMTP, HTTP o despliegue.

## QA complementario 0.8.0 — 2026-12-06
Se conserva la vigencia provisional de 24 h del código publicado. Se verificaron los blobs de la versión remota y se reejecutaron sus 68 aserciones de verificación y 191 de registro; luego se agregaron cinco aserciones para commit incierto durante consumo e identificador inválido sin acceso al store. Suite final: 73 + 191 = 264 comprobaciones ejecutadas y aprobadas con PHP 8.4.24; 2.202 de otras suites son evidencia histórica (2.466 acumuladas). Sin DB real ni cierre de DT-026/031/033/034. No desplegable.

## Actualización 0.9.0
Evidencia 0.9.0: PHP CLI 8.4.24, lint aprobado de PasswordSession.php, PdoPasswordSessionStore.php y tests/password_session.php. 25 aserciones nuevas aprobadas con fake store: dummy hash inválido, candidato ausente, contraseña incorrecta, input inválido, hash inválido, normalización, tokens nuevos y digests, emisión denegada/commit incierto, resolución y revocación repetida. El adapter PDO sólo pasó lint; no se probaron sus consultas, lock, expiración SQL ni transacciones reales. Hashes Git de los tres archivos y dos dependencias cotejados. 2.466 aserciones anteriores históricas, no reejecutadas (2.491 acumuladas). Sin PDO MySQL/MariaDB local; sin HTTP, CI ni producción.

## Actualización 0.10.0
Evidencia 0.10.0: PHP CLI 8.4.24; lint de PasswordReset.php, PdoPasswordResetStore.php y tests/password_reset.php, además de Credentials.php. 73 aserciones nuevas con fake store y spy PDO: emisión, formato/digest, password hash, elegibilidad y predicados SQL, fallo en cada consulta, fila inesperada, begin/autocommit/commit, rollback solicitado y transacción ajena. Hashes locales y remotos cotejados. 2.491 anteriores históricas no reejecutadas, 2.564 acumuladas. No se probó motor, locks, transacciones reales, SMTP, HTTP ni hosting.

## Actualización 0.11.0
Evidencia 0.11.0: PHP 8.4.24, lint de cuatro archivos PHP nuevos, dependencias Policy/ProfileSlug y test; tests/sharing.php aprobó 1.538 aserciones. Matriz 240 estados y 16 combinaciones de perfiles; meta tags, escape, URLs, no fuga, formatos, encoder fake, rechazo de PNG inválido/encoder ausente, ICS UTC/escape/folding y enlaces. QR fixture sintético generado con Python qrcode y decodificado con OpenCV; no acredita LocalQrEncoder Endroid ni impresión física. Blobs de los cuatro PHP, test, fixture y dependencias cotejados. 2.564 anteriores no reejecutadas (4.102 acumuladas). Sin Composer/GD, lockfile, SMTP/HTTP, hosting, plataformas calendario ni previews reales. No desplegable. Ver 23.

## Actualización 0.12.0
Evidencia 0.12.0: PHP CLI 8.4.24; lint de AuthThrottle.php, FixedWindow.php, FileRateLimitStore.php, tests/rate_limit.php y dependencia Registration.php. Suite aprobó 91 aserciones, incluidas 16 operaciones simultáneas mediante pcntl_fork sobre filesystem local: 8 autorizadas, 8 rechazadas. Casos: políticas por acción, normalización, HMAC sin email/IP crudos, ventanas y capacidad, estado inválido/reloj atrás, archivos ausentes/corruptos, permisos, enlace simbólico, lock ocupado y reemplazo. Blobs nuevos/dependencia cotejados con árbol candidato. 4.102 anteriores no reejecutadas, 4.193 acumuladas. No prueba Hostinger, NFS, múltiples hosts, FPM, carga sostenida, caída de servidor o HTTP. Ver 24.

## Actualización 0.13.0
Evidencia 0.13.0: PHP CLI 8.4.24, lint de SessionTransport.php y tests/session_transport.php, 295 aserciones aprobadas. Casos: cookie host-only y atributos, clearing, duplicados, inyección, tamaño, formato; CSRF por las siete acciones, cross-origin, cross-site, método inválido, binding/acción/clave distintos, expiración exacta, reloj, formato y separación preauth/sesión. Blobs cotejados. 4.193 anteriores históricas no reejecutadas (4.488 acumuladas). No navegador, HTTP, TLS, FPM, DB ni hosting probados.

## Actualización 0.14.0
Evidencia 0.14.0: PHP CLI 8.4.24, lint de IdentityGateway.php y tests/identity_gateway.php. 32 aserciones nuevas con PasswordSession/AuthThrottle/SessionTransport reales y stores simulados: contexto/CSRF/cookies inválidos, orden cuota/lookup/issue, denegación, error de store, credencial inválida, cookie fresca y revocación antes de limpiar. Reejecutadas 295 de transporte (327 aprobadas en esta intervención). Blobs del gateway, test y dependencias cotejados; las otras 4.193 aserciones son históricas (4.520 acumuladas). Sin solicitudes HTTP reales, navegador, MariaDB ni Hostinger. Ver 26.

## Actualización 0.15.0
Evidencia 0.15.0: PHP CLI 8.4.24, lint de IdentityPost.php y tests/identity_post.php; 98 aserciones aprobadas con fixtures de contexto servidor, rutas/métodos, host/TLS, cabeceras, límites, campos y redacción. No se ejecutó dispatch al gateway, ni servidor HTTP, navegador, FPM, TLS, MariaDB o Hostinger. Hashes Git de los dos PHP locales cotejados. 4.520 históricas no reejecutadas (4.618 acumuladas). Ver 27.

## Actualización 0.16.0
Evidencia 0.16.0: PHP CLI 8.4.24, lint de IdentityResponse.php y tests/identity_http.php; 165 aserciones nuevas aprobadas (stream de entrada, parser/gateway reales, stores simulados) y 98 del parser reejecutadas, total 263. Límites de cuerpo, errores antes de lookup, cuota, CSRF, login/logout, revocación fallida, cookies exactas, status y headers, redacción/serialización. Verificados hashes de ambos PHP y dependencias usadas, incluido test previo. 4.520 anteriores de otras suites conservan evidencia histórica, total acumulado 4.783. No tráfico HTTP, navegador, SAPI, MariaDB ni infraestructura real probados.

## Actualización 0.17.0
Evidencia 0.17.0: PHP CLI 8.4.24; lint de IdentityForm.php y tests/identity_form.php. 238 aserciones nuevas aprobadas y 165 de identity_http reejecutadas, 403 en esta intervención. Prueba locale ES/EN/PT, atributos HTML, cabeceras/longitud, cookie preauth fresca, invalidación de formulario anterior con cookie nueva, rutas/contexto inválidos, cookies ambiguas, redacción, CSRF y recorrido GET→POST login/logout con servicios reales y stores simulados. GET logout no revoca. Hashes de archivos y dependencias cotejados. 4.618 aserciones restantes históricas; 5.021 acumuladas. Sin navegador, SAPI, PHP-FPM, MariaDB ni hosting real.

## Actualización 0.18.0
Evidencia 0.18.0: PHP CLI 8.4.24; lint del router y suite, 29 aserciones aprobadas con dobles de IdentityForm/IdentityHttp/SessionTransport, 4 escenarios HTTP por loopback usando PHP -S y curl (GET 200, POST 204 con dos Set-Cookie y sin Content-Length/cuerpo, PUT 405 Allow GET, POST, POST con 401 interno mapeado a 400 sin cookies). Contexto TLS y respuestas sintéticos, no prueba de login real. Hashes de los tres archivos nuevos cotejados. 5.021 anteriores no reejecutadas, 5.050 acumuladas; smoke separado. Sin FPM, TLS, MariaDB, navegador ni Hostinger.

## Actualización 0.19.0
PHP CLI 8.4.24: lint de GoalProgress.php y tests/goal_progress.php, 93 aserciones nuevas aprobadas, hashes cotejados; 5.050 anteriores son evidencia histórica no reejecutada, 5.143 acumuladas. Cálculos de asistencia, dinero en unidades menores, objetivos ausentes, excedente, límites y rechazo de entrada. No pruebas de panel, datos RSVP, DB, SMTP o HTTP. Agregar QA A/B, carreras de RSVP, reenvío/dedupe de notificaciones y permisos de agenda/wishlist/goals antes de lanzamiento.

## Actualización 0.20.0
Evidencia 0.20.0: PHP CLI 8.4.24, lint IdentityConfig.php, IdentityBootstrap.php y tests/identity_config.php. 50 aserciones nuevas aprobadas con archivos temporales y Credentials real: rutas/solapamiento, formato y separación de claves, hash señuelo, modos, symlink/hardlink, archivos ausentes, límite, redacción y serialize, no reparación de cuotas. Hashes cotejados de los tres archivos y Credentials. 5.143 anteriores no reejecutadas, 5.193 acumuladas. Factory sólo lint; sin PDO MySQL, ensamblado ejecutado, HTTP, DB, FPM o hosting. No afirmar integración completa.

## Actualización 0.21.0
Evidencia 0.21.0: PHP CLI 8.4.24, lint de 19 archivos PHP del conjunto local reconstruido y cotejo Git de dependencias. tests/identity_bootstrap.php aprobó 23 aserciones nuevas y tests/identity_config.php 50 regresiones (73 ejecutadas). Carga sin salida, declaración de interfaces/clases, GET sin lookup, CSRF inválido sin cuota, cuota corrupta 503 sin lookup, HMAC persistido, rechazo de contraseña, error de emisión, login y logout, redacción/serialize del router, ausencia PDO MySQL sin fallback. Componentes reales salvo store de cuentas/sesión; contexto y streams sintéticos, sin tráfico HTTP, DB, FPM o hosting. Otras 5.143 aserciones históricas no reejecutadas, 5.216 acumuladas.

## Actualización 0.22.0
Evidencia 0.22.0: PHP CLI 8.4.24 y Python 3 estándar, lint del fixture y IdentityForm; 13 escenarios de red loopback aprobados con PHP -S y cliente http.client, ejecutados dos veces (contabilizados una vez). Reejecutadas 23 aserciones bootstrap y 50 de configuración, 73 aprobadas; 5.216 acumuladas sin nuevas aserciones PHP ni duplicar regresiones, 5.143 históricas. Verifica Host, ruta, método, CSRF, origen, cookies duplicadas, estado corrupto, credenciales, sesión digest y revocación, no-store, 204 sin cuerpo/longitud, cookies separadas. Hashes cotejados. TLS sintético, store secuencial ficticio y cookies manuales; sin navegador, FPM, DB o hosting. Smoke separado de scripts/test.sh.

## Actualización 0.23.0
0.23.0: PHP 8.4.24 local, lint del conjunto reconstruido. 33 aserciones nuevas de aprovisionamiento: rutas, permisos, symlinks, claves independientes, hash señuelo, estado inicial y no sobrescritura. 50 de configuración y 23 de bootstrap reejecutadas: 106 aserciones PHP en esta intervención. 13 escenarios HTTP de loopback y 3 pruebas CLI manuales (éxito, rechazo de repetición con hashes intactos, argumentos) por separado. 5.249 acumuladas, 5.143 históricas no reejecutadas. Sin DB ni TLS/FPM reales. No se simularon fallos físicos de disco o instalación simultánea.

## Actualización 0.24.0
0.24.0: PHP 8.4.24; lint de cuatro PHP nuevos aprobado. 28 aserciones de ReleaseLayout con directorios temporales; 11 escenarios HTTP con PHP -S, root public y router index.php explícito. Todos 503 vacío, no-store, noindex, no-referrer, nosniff, CSP, longitud cero, sin cookies ni redirect. CLI layout correcto, rechazo de raíz app y uso incorrecto, index CLI exit 1. Hashes de seis archivos nuevos cotejados. 5.277 aserciones PHP acumuladas, 5.249 históricas no reejecutadas; 11 escenarios separados. Sin prueba Apache rewrite, TLS, FPM, MariaDB o Hostinger.

## Actualización 0.25.0
0.25.0: PHP 8.4.24, lint de IdentityEntry y suite, 23 aserciones con dobles aprobadas. Se reejecutó prueba local de seis escenarios de cierre contra index.php de 0.24.0, hash cotejado; no se añade smoke redundante al repo. 5.277 aserciones históricas no reejecutadas, 5.300 acumuladas. Sin pruebas de dispatcher habilitado real, PDO, TLS, FPM o hosting.

## Actualización 0.26.0
0.26.0: PHP CLI 8.4.24, lint de cuatro PHP nuevos, php tests/schema_topology.php: 276 aserciones aprobadas con filas sintéticas. Aceptación de orden de filas independiente, rechazo de tablas ausentes/duplicadas/extras, motor, tipo/collation, orden/prefijo/tipo de unique, FK alteradas o externas, acciones CASCADE. CLI sin argumentos exit 2. Hashes Git de cuatro archivos cotejados. 5.576 acumuladas, 5.300 históricas no reejecutadas. Sin PDO MySQL, servidor MariaDB ni acceso a hosting; SELECT no ejecutados contra motor real.

## Actualización 0.27.0
0.27.0: PHP CLI 8.4.24; lint de cuatro PHP nuevos; php tests/schema_columns.php: 585 aserciones aprobadas con fixture independiente de 55 columnas, defaults, nulabilidad, tipos, charset/collation, extras/generación, ausencia y duplicados, formas de seis índices secundarios y orden de filas. CLI sin argumentos exit 2. Hashes cotejados de los cuatro archivos. 6.161 acumuladas, 5.576 históricas no reejecutadas. Sin PDO MySQL ni MariaDB, consultas reales no ejecutadas.

## Actualización 0.28.0
0.28.0: PHP CLI 8.4.24, lint de cuatro archivos nuevos, php tests/schema_integrity.php: 52 aserciones aprobadas (CHECK, inventario fijado, estado APPLIED, checksum, fechas válidas y orden cronológico). CLI sin argumentos exit 2. Cuatro blobs cotejados. 6.213 acumuladas, 6.161 históricas no reejecutadas. Sin PDO MySQL ni servidor MariaDB; no ejecutadas consultas reales.

## Actualización 0.29.0
0.29.0: PHP CLI 8.4.24; lint de cuatro archivos nuevos, php tests/schema_security.php: 97 aserciones aprobadas con metadatos/grants sintéticos. Rechazo de objetos extra o faltantes en reporte, controles desactivados, grants amplios o incompletos, cuentas no locales, delegación, roles, proxy y sintaxis no admitida. CLI sin argumentos exit 2. Cuatro blobs cotejados. 6.310 acumuladas, 6.213 históricas no reejecutadas. Sin driver PDO MySQL ni servidor MariaDB, no consultas reales ni prueba de permisos efectivos.

## Actualización 0.30.0
0.30.0: PHP CLI 8.4.24; lint de MariaDbLab.php, mariadb-lab.php y mariadb_lab_guard.php. 80 aserciones nuevas aprobadas sin DB, dos pruebas CLI de uso incorrecto exit 2. Hashes de los tres archivos cotejados. 6.390 acumuladas, 6.310 históricas no reejecutadas. Las etapas prepare/exercise, consultas, DDL, DML y constraints reales NO se ejecutaron. No hay driver PDO MySQL ni servidor MariaDB. Ver 42.

## Actualización 0.31.0
0.31.0: python tests/studio_catalog_plan.py aprobó 35 familias, suma 310, 12 IDs coincidentes, 298 pendientes y 0 aprobados; python tests/studio_pilot.py aprobó 12 composiciones y 24 vistas, edición segura de texto literal, tema, reordenar, agregar/duplicar/eliminar, undo/redo, RSVP sin efecto, imágenes permitidas/rechazo SVG, export JSON, sin requests externas ni errores JS, viewport 320px. Chromium 144.0.7559.96 y Playwright; carga del HTML en memoria (file:// bloqueado por política del entorno), no prueba despliegue ni otros navegadores. Revisión visual puntual del primer piloto. 6.390 aserciones PHP históricas no reejecutadas; no sumarlas a pruebas Studio. Los cuatro blobs cotejados. Sin aprobación comercial.

## Actualización 0.32.0
0.32.0: python3 tests/studio_art_direction.py aprobado en Chromium local, 12 pilotos, 24 previews, texto y ornamentos editables, undo, 320px, sin JS errors/red externa. Se corrigió nombre accesible del selector tras fallo de localización. Capturas de portada de cuatro bases; sin QA artístico completo, paridad comercial ni corrida integral anterior. 6.390 PHP históricas no reejecutadas. HTML y test cotejados.

## Actualización 0.33.0
Comprobación estructural JS de los 50 briefs únicos y correspondencia 12 IDs/familias con HTML realizada antes de crear árbol. Prueba Python actualizada, no ejecutada; Chromium y PHP no reejecutados. Estudios CSS pendientes de render, contraste, viewport y QA visual.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. Sintaxis JS validada con compilación del script; nueva prueba Playwright de 72 combinaciones preparada, no ejecutada. PHP no reejecutado.


## Actualización 0.38.0 — transiciones de recorrido
Se preserva la tarjeta/apertura explícita de 0.37.0 (384209d) y su foco. Studio incorpora control independiente de transiciones, efecto de entrada al abrir en avanzado y desplazamientos breves por composición al llegar a secciones; IntersectionObserver de un uso por sección y desconexión al reconstruir. No se oculta contenido; minimalista sin scroll animado, intermedio suave, avanzado temático. Respeta apagado global y reduced-motion. 50 bases / 150 presentaciones objetivo, 12 pilotos / 36 variantes, 0 aprobados. Sin nueva ejecución Chromium/PHP ni aprobación humana; no desplegar.


## Actualización 0.39.0 — demostración botánica
Herbario de amor dispone de un estudio artístico HTML independiente en `studio/demos/herbario-de-amor.html`, enlazado desde el Studio. Tres niveles, geometría vectorial original, apertura explícita, navegación y RSVP simulado sin persistencia ni red. Prueba local de la demo en Chromium: 12 combinaciones de 390/1100 px, tres niveles y dos preferencias de movimiento; apertura, foco, reset, ausencia de overflow global y solicitudes HTTP(S). No se reejecutó el Studio integrado ni PHP. La demo no es todavía el renderer editable de producción, no incrementa el catálogo y no acredita aprobación artística ni publicación. 50 bases objetivo, 12 pilotos, 36 presentaciones piloto y 0 aprobaciones. NO-GO.


## Actualización 0.40.0 — catálogo tipográfico ampliado
Inventario Fontsource fijado por blob: 2.192 familias/IDs publicados, 2.183 paquetes estáticos y nueve sólo variables; 16 pilas locales como fallback. Selector buscable, dos fuentes independientes y controles globales de peso, cursiva, escala, tracking, interlineado y alineación; tarjeta y micrositio comparten estado. Las familias no instaladas aparecen deshabilitadas. Instalador npm opt-in por IDs o --all, versiones fijadas, sin scripts, licencias permitidas y textos conservados, CSS local bajo demanda; preview generado separado con CSP de mismo origen. No se descargaron paquetes en esta sesión por falta de red del entorno; no se acredita cobertura real ni QA Chromium/PHP. Pendientes licencia individual, instalación completa, cobertura ES/EN/PT, editor por elemento, exportación, rendimiento y revisión humana. NO-GO. Ver docs/48-tipografias.md.


## Actualización 0.41.0 — colores RGB y recientes
Selector reutilizable para todo campo de color del Studio (fondo, texto, acento y tarjetas): paleta nativa, HEX y RGB entero 0–255, validación y aplicación explícita. Historial compartido de hasta 30 colores distintos, más recientes primero, normalización HEX, sin registrar valores iniciales ni cambios de plantilla/undo. Persistencia local por navegador/origen mediante localStorage, alternativa en memoria si falla; borrar historial manualmente. No sincroniza cuentas ni incluye historial en JSON del evento. Pruebas preparadas, comprobación estática únicamente; no se acredita QA Chromium/PHP. Pendiente integración por elemento, capas artísticas y producción. NO-GO. Ver docs/49-colores-rgb.md.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Sintaxis JS compilada sin ejecución; tests/studio_photo.py prepara 24 combinaciones de vista y encuadre, no ejecutadas. PHP no reejecutado.


## Actualización 0.43.0 — rueda cromática RGB
Por pedido del usuario se reemplaza el selector nativo por rueda cromática completa (tono/saturación) y plano bidimensional de saturación/luminosidad, estilo selector gráfico de diseño, sin sliders. Clic/arrastre aplica al completar gesto; teclado, RGB y HEX siguen disponibles; cancelación restaura valor aplicado. Se conservan los 30 recientes únicos y persistencia local, sin registrar movimientos intermedios. Componente común para fondo, texto, acento y tarjetas; futuro arte por capas pendiente. Se preserva fotografía/encuadre de 0.42.0. Pruebas de navegador ampliadas, no ejecutadas; sin nuevas aprobaciones ni despliegue. Ver 49. NO-GO.


## Actualización 0.44.0 — arte botánico editable
Herbario de amor incorpora dos ilustraciones vectoriales proporcionales compartidas por portada y tarjeta, con capas independientes de follaje, flores y destellos, seis campos nuevos de estado, rueda cromática RGB/HEX y 30 recientes. Minimalista sin atlas, intermedia seis ramas/dos flores, avanzada catorce ramas/ocho flores/32 destellos si están habilitados. Animaciones finitas y movimiento reducido. Se conserva fotografía/encuadre y tipografía. El SVG sigue siendo fijo y no permite editar cada pétalo ni posición. Sintaxis JS comprobada; prueba Chromium preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 36 variantes y cero aprobaciones. No desplegar. Ver 51.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Compilación sintáctica JS y generación de cuatro SVG en DOM simulado aprobadas; 284/39/32/34 nodos incluida raíz. tests/studio_plates.py preparado, no ejecutado en navegador; PHP no reejecutado.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. Sintaxis JS y ejecución de once fábricas en DOM simulado aprobadas; geometrías deterministas distintas y límites de nodos. Primera comprobación rechazó vitral de 18 nodos por mínimo arbitrario 20; se sustituyó por límite estructural 2–350, no criterio artístico. tests/studio_plates_static.py preparado para Node, Playwright ampliado y selector botánico antiguo corregido; no ejecutados en navegador ni PHP.


## Actualización 0.47.0 — inspector de objetos botánicos
Herbario: 54 objetos estables, desplazamiento X/Y, escala, rotación, opacidad, orden relativo por lado, visibilidad, movimiento y color con rueda RGB/HEX y 30 recientes. Herencia de capa, reset por objeto, undo/redo y exportación JSON; tarjeta y portada comparten estado. Se conserva íntegra la colección de doce pilotos con arte temático de 0.46.0. Sin arrastre directo ni edición de pétalos. Sintaxis y DOM simulado comprobados para el atlas; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Ver 54. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Sintaxis JS y DOM simulado: 11 estilos, 219 IDs, límites y orden comprobados. Chromium local: componente applyPlateObjects con tres rectángulos sintéticos pasó color calculado, opacidad, transform, display y orden. No fue render del Studio completo: git directo no resolvió host; integración Playwright preparada, PHP no reejecutado.


## Actualización 0.49.0 — edición directa en lienzo
Herbario incorpora modo explícito Mover ornamentos, selección en el SVG y arrastre de ramas/flores/destellos visibles, indicador de selección y sincronización del inspector. Coordenadas locales por matriz inversa (incluido lado derecho reflejado), límites existentes, borrador visual y un commit de undo por gesto completado; Escape/cancelación revierte, edición no exporta selección. El modo suspende animación del atlas y no afecta apertura ni foto; se desactiva en minimalista o sin ornamento. Se conserva el inspector de 219 objetos de once láminas y 54 botánicos (273 total). Arrastre sólo botánico; tiradores de escala/rotación, teclado directo y otros estilos pendientes. Sintaxis y matemática comprobadas; nueva prueba Playwright preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, cero aprobadas. Ver 56. NO-GO.


## Actualización 0.50.0 — tiradores de transformación
Modo Mover ornamentos de Herbario: contorno de selección, tirador cuadrado de escala uniforme y circular de rotación, tamaño ajustado a pantalla, origen local SVG compartido con inspector, rotación opcional en pasos de 15° con Shift. Un gesto confirmado = un cambio en historial; Escape/cancelación conserva el estado previo. Las marcas de edición son efímeras, no se exportan ni aparecen fuera del modo. Se conservan 273 objetos por inspector y arrastre sólo de Herbario. Sintaxis JS y nueve comprobaciones matemáticas ejecutadas; prueba de navegador preparada, no ejecutada. Falta validar hit testing, tiradores recortados, escala táctil, rotación reflejada, otras láminas y QA integral. 50 bases objetivo, 12 pilotos, cero aprobadas. Ver 57. NO-GO.


## Actualización 0.51.0 — edición directa en doce pilotos
El modo Mover ornamentos se extiende a las once láminas vectoriales: selección, arrastre, escala uniforme y rotación con Shift a 15°, usando los mismos overrides del inspector. Contorno y tiradores son hermanos del objeto para no modificar su pivote CSS. Coordenadas SVG, límites de lámina ±100, historial por gesto y cancelación; tarjeta/micrositio comparten estado. Se conserva Herbario y 273 objetos editables. Sintaxis JS y seis comprobaciones matemáticas ejecutadas; prueba Playwright de once estilos preparada, no ejecutada. Pendiente hit testing, recorte de tiradores, táctil, foco, contraste, guías, agrupación y QA integral. 50 bases objetivo, 12 pilotos, cero aprobadas. Ver 58. NO-GO.


## Actualización 0.52.0 — guías magnéticas
Modo de edición de los doce pilotos con guías de alineación a bordes/centros de objetos visibles del mismo SVG y de su viewBox, tolerancia de seis píxeles CSS, proyección local y límites existentes. Guías independientes por eje, botón de activación y Alt para desplazamiento libre; Shift conserva giro de 15°. Sólo durante arrastre; candidatos congelados por gesto, un cambio de historial, limpieza al cancelar o confirmar. No cruza atlas botánicos ni alinea con texto/foto; no hay distribución o agrupación. Sintaxis y ocho casos matemáticos ejecutados; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 59. NO-GO.


## Actualización 0.53.0 — precisión de selección y movimiento accesible
Umbral de tres píxeles CSS antes de aplicar arrastre/ajuste magnético: clic sin movimiento sólo selecciona. Controles de desplazamiento por botones y teclado, pasos de 1/10 unidades, límites del inspector y sentido visual correcto en atlas derecho reflejado. Movimiento libre sin imán, historial por acción y estado común tarjeta/portada; controles no exportables. Conserva doce pilotos y 273 objetos. Sintaxis y ocho casos lógicos ejecutados; prueba Playwright preparada, no ejecutada. La demostración en línea anterior falló en el cliente de chat, no demuestra un fallo del Studio; sustitución de la vista ilustrativa independiente. Pendiente QA real de gestos, foco, táctil, selección múltiple y panel de capas. 50 bases objetivo, cero aprobadas. Ver 60. NO-GO.


## Actualización 0.54.0 — panel de capas y selección múltiple
Panel de objetos visibles en los doce pilotos, selección por casillas, seleccionar todos/limpiar, contornos de edición y movimiento conjunto por botones/flechas de 1/10 unidades. Límite común preserva desplazamiento relativo en coordenadas locales, incluso atlas derecho reflejado; un cambio de historial por acción, selección fuera del JSON. Clic directo o inspector vuelven a edición individual. No hay arrastre múltiple, agrupación persistente, orden jerárquico ni duplicación libre. Sintaxis y seis casos de movimiento conjunto comprobados; prueba Playwright preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 61. NO-GO.


## Actualización 0.55.0 — grupos y bloqueo de transformación
Panel de capas de los doce pilotos: grupos guardados por composición con IDs/nombres automáticos, selección de miembros visibles no bloqueados, desagrupación, bloqueo individual o conjunto y desbloqueo del estilo. El bloqueo impide posición, escala, rotación, orden y reset; conserva color, opacidad, visibilidad y animación. Arrastre/tiradores, inspector y flechas respetan bloqueo; grupos/locks forman parte del estado local y exportación JSON, con undo/redo. Grupos disjuntos, máximo 27 por estilo, sin jerarquía ni transformación grupal por mouse. Los grupos son selecciones reutilizables, no nodos SVG. Sintaxis y seis casos de lógica comprobados; Playwright integral preparado no ejecutado (checkout remoto no accesible desde runtime local). 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 62. NO-GO.


## Actualización 0.56.0 — arrastre de selección múltiple
Los doce pilotos permiten arrastrar un miembro marcado para mover conjuntamente objetos visibles desbloqueados, incluidos grupos recuperados. Se congelan offsets iniciales; límites comunes, espejo derecho y borrador DOM; contornos actualizados durante gesto. Escape/pointercancel restauran todos, clic sin movimiento no cambia historial; una confirmación = una entrada. Se conserva selección, color, locks y estado compartido. Arrastre múltiple sin imán, giro/escala grupal ni jerarquía. Sintaxis y simulación de traslado, límites, espejo y restauración comprobados; prueba de eventos de navegador preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 63. NO-GO.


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


## Ejecutor integral y evidencia actual

`PHP_BIN=php8.5 bash scripts/test-all.sh` exige versión, preflight, PHP estricto, HTTP/loopback y Studio. La corrida de release sigue bloqueada por ausencia de PHP 8.5 y PDO MySQL.

PHP CLI 8.4.24, E_ALL y rechazo de diagnósticos: 14 suites del organizador reejecutadas, 340 comprobaciones aprobadas (acceso 18, router contenido 40, escritor contenido 45, dashboard 27, outbox 28, lectura 18, router RSVP 45, escritor RSVP 19, política outbox 18, agenda 14, wishlist 20, bandeja 18, resumen RSVP 15, intención 15). Configuración privada: 11 comprobaciones adicionales. Chromium sin red con puente HTTP a PHP loopback: CRUD de agenda y wishlist, moderación, lectura, cupos, RSVP, versión >2^53, conflicto, revocación, texto literal y 320px. Sin servidor MariaDB ni TLS real; el ejercicio desechable de DB pasó lint y rechazo de argumentos incorrectos, no ejecución SQL. No aceptación PHP 8.5 ni release integral.

Evidencia Studio anterior preservada en [70](70-estado-vigente.md). Para DB, seguir [42](42-laboratorio-mariadb.md), jamás usar una base de producción. Inventario: 244 archivos antes de esta revisión, 73 Markdown inspeccionados por encabezados, estado vigente y referencias; 169 archivos de src/scripts/public/database/studio/tests barridos por comentarios iniciales de línea, docstrings y TODO/FIXME/HACK/XXX, más .gitignore y .gitattributes. Sin marcadores detectados en ese barrido. Se corrigieron comentarios desactualizados de integración y pruebas del Studio. No equivale a lectura semántica exhaustiva de todo párrafo ni comentario inline. Se actualizan contratos afectados, no se añade relleno a documentos intactos.

## Backup de artefactos: evidencia parcial

PHP 8.4.24 con Sodium, lint de dos archivos PHP y 50 comprobaciones de CLI sobre datos temporales sintéticos. `tests/backup_artifact.py` añadido al runner integral. Restauración byte a byte a archivo nuevo, no restore SQL ni prueba RPO/RTO; ver [71](71-backup-artefactos.md). DT-008 abierto.


## Regresión de preferencias del organizador

PHP 8.4.24: 191 comprobaciones ejecutadas sobre los blobs exactos de las cinco suites afectadas (settings 41, lectura 23, router contenido 50, dashboard 31, escritor contenido 46); 50 adicionales del backup offline, total 241 de esta intervención. No sumar a las 340 históricas como una única corrida. Sintaxis JS del panel verificada en V8; regresión Chromium ampliada y casos MariaDB preparados, no ejecutados. Sin aceptación PHP 8.5 ni SQL real. Los scripts de prueba incluyen la ruta de settings y preservan el gate de PHP 8.5 en el runner integral. No equivale a una prueba completa de aceptación ni a restore SQL.


Worker del outbox: 81 comprobaciones con dobles PHP 8.4.24, incluyendo los 12 pares de locale/tipo, supresión, fallas previas, transporte incierto, fencing y límites. Runner incorpora la suite. Sin prueba de entrega real, simultaneidad o aceptación PHP 8.5. [72](72-worker-outbox.md).


## Incremento de catálogo Studio

Grulla de papel (22 wrappers SVG) y Estancia del sur (29): fragmentos exactos cotejados, Chromium aislado a 320/1100 px, límites geométricos y unicidad de IDs. Factory real de 15 láminas ejecutada en V8 con DOM simulado: 7076 aserciones de estructura/atributos/transformación/determinismo, 325 wrappers vectoriales recontados; 54 botánicos son evidencia histórica (379 total estimado). JavaScript completo compilado; inventario de 50 conceptos, 16 estilos/perfiles y órdenes de ocho bloques únicos, 34 pendientes y 0 aprobados. Regresiones de navegador ampliadas por inventario compartido, no ejecutadas integralmente. Sin gate artístico, contraste integral ni aprobación comercial.


## Backup streaming: regresión

Formato V2 streaming: Sodium secretstream XChaCha20-Poly1305, bloques de 64 KiB, registro final obligatorio incluso para múltiplos exactos, máximo 1 GiB por artefacto. Verificación sin salida, restauración privada sin publicación hasta autenticar todo y cotejar EOF/identidad. V1 y sus comandos se conservan. PHP 8.4.24: lint de los dos PHP, 190 comprobaciones V2 y 50 V1 aprobadas, incluyendo 32 MiB + 19 bytes bajo memory_limit=12M, alteración/reordenamiento/truncamiento, clave errónea, formatos cruzados, permisos y limpieza. No se probó copia de 1 GiB completa ni SQL real; DT-008 abierto.

## Regresión de importación Studio

62 comprobaciones del esquema ejecutadas en V8 con factories reales y DOM simulado (16 round-trips base, capas y rechazos); 12 comprobaciones de imágenes y ocho de transacción asíncrona en Chromium aislado con adaptador simulado para la UI. JavaScript completo compilado. Regresión de navegador integral preparada, no ejecutada. No aceptación del esquema de servidor ni persistencia. Runner lógico incorpora tests/studio_import.py; suite Chromium completa incluye tests/studio_import_browser.py y pruebas aisladas tests/studio_import_isolated.py (requiere Pillow para fixtures).

Transporte SMTP de TLS implícito (TLS 1.2/1.3, verificación de CA y hostname, AUTH PLAIN sólo dentro de TLS, MIME UTF-8/base64, tiempo acotado de I/O y clasificación de resultado final DATA). 55 comprobaciones ejecutadas en PHP 8.4.24 y servidor TLS sintético loopback; blobs exactos cotejados. No SMTP externo, no credenciales reales, no resolver persistente ni cron. El timeout de DNS del sistema puede exceder el plazo interno; no garantiza exactly-once. Ver [contrato](72-worker-outbox.md). DT-058 abierto.


## Avisos: consentimiento y transporte

35 comprobaciones de consentimiento y resolución con PDO simulado; 93 del worker actualizado y 55 del transporte TLS (reejecutadas) en PHP 8.4.24. Blobs de esas suites cotejados, sintaxis JS del panel compilada. Regresiones de router/read store/dashboard y laboratorio MariaDB ampliadas, no ejecutadas. Sin aceptación PHP 8.5, motor, concurrencia, SMTP externo o cron. El laboratorio MariaDB verifica 003 sólo en esquema desechable, nunca en producción. [74](74-consentimiento-avisos.md).


## Worker CLI: operación y cuota

51 comprobaciones PHP 8.4.24 de configuración, permisos/enlaces, exclusión mutua, redacción, cuota previa a claim y persistencia de presupuesto en archivos reales; blobs nuevos y dependencias FixedWindow/FileRateLimitStore cotejados. Lint de los tres PHP y rechazo CLI sin argumentos exit 2. No ejecución del worker contra DB o SMTP externo, ni aceptación 8.5. [75](75-worker-cli.md).

## Studio: ampliación de catálogo y cuota

Carta de obsidiana (20 wrappers) y Meridiano (43) incorporan arte original, perfiles, paletas, composición y movimientos propios, compartidos por tarjeta/micrositio. Los fragmentos exactos se verificaron en Chromium aislado a 320/1100 px (cuatro casos); la factory de 17 láminas pasó 10.115 aserciones estructurales en V8 con DOM simulado, 388 wrappers recontados. JavaScript completo compilado. 18 pilotos, 32 por implementar, cero aprobados. Gate artístico, contraste, licencias y QA integral pendientes.

Duplicar una sección ahora revalida el presupuesto agregado de imágenes antes de modificar historial, IDs o estado. Ocho casos en V8 con cabeceras PNG sintéticas (límite, referencia extraña, sección sin imagen, datos inválidos y ausencia de mutación). Regresión Chromium con PNG reales preparada, no ejecutada en esta intervención.


## Metas monetarias

65 comprobaciones PHP 8.4.24 con E_ALL y PDO simulado, blobs de código/prueba y dependencia GoalProgress cotejados; 14 aserciones V8 de conversión exacta de importes y compilación JS completa. Pruebas de router, lectura, dashboard, navegador loopback y laboratorio MariaDB extendidas, no ejecutadas. No aceptación PHP 8.5 ni motor. [76](76-metas-monetarias.md).


## Gestión de eventos propios

48 comprobaciones PHP de dominio/PDO simulado y 27 de router real con backend sintético, PHP 8.4.24 E_ALL, hashes Git de código, suites y dependencias cotejados. Smoke Chromium sobre HTML exacto y fetch simulado: crear, editar, conflicto, archivo confirmado, texto literal, móvil 320px y revocación. Regresiones de identidad/CSRF, PHP loopback con navegador y ejercicio SQL ampliadas, no ejecutadas todavía; sin aceptación PHP 8.5/MariaDB. [77](77-eventos-propios.md).

## Cuatro composiciones adicionales

Marea de perlas (28), Vinilo privado (27), Bosque de bolsillo (22) y Primera lluvia (18): cuatro composiciones, paletas y perfiles de movimiento propios con 95 nuevos wrappers originales. Fragmentos SVG exactos verificados en Chromium aislado a 320/1100 px (ocho casos); 12.257 aserciones de factory V8 con DOM simulado sobre 21 láminas, 483 wrappers recontados; JavaScript completo compilado. 22 pilotos, 28 por implementar, cero aprobados. No acredita QA integral ni aprobación artística.

Copia de recuperación local explícita de una sola ranura mediante IndexedDB, con guardar/reemplazar, recuperar y eliminar. No autoguardado, sincronización, cifrado ni recuperación automática; no se modifica edición al borrar. Revalida esquema y presupuesto de imágenes, espera confirmación de transacción y protege contra restauración obsoleta. 12 escenarios aislados en Chromium con IndexedDB/editor/importador simulados; JS completo compilado. Prueba integral con almacenamiento real preparada pero no ejecutada: navegación HTTP/file bloqueada en este entorno. No equivale a persistencia de servidor.

## Autoguardado Studio

21 comprobaciones de controlador y CAS ejecutadas en V8 con IndexedDB serializado simulado; JavaScript completo compilado. Prueba multi-pestaña con IndexedDB real preparada, no ejecutada. Sin persistencia servidor ni certificación comercial. Runner lógico incorpora tests/studio_autosave.py. [78](78-autoguardado-studio.md).

## Incremento: cronograma ICS privado

Exportación puntual del cronograma privado del organizador: GET /organizer/{workspace}/{event}/calendar.ics sobre snapshot propietario autorizado, cuota GET y controles de sesión/origen existentes. ICS UTC, UID determinista por ámbito/actividad, CLASS:PRIVATE, escape y folding UTF-8, 500 actividades y 512 KiB máximo, descarga attachment/no-store. Incluye sólo títulos e intervalos de las actividades autorizadas; no enlace público, token, invitado, mensaje ni metadatos de cobro. No sincronización, iTIP, SEQUENCE/cancelaciones ni borrado de copias importadas. 51 comprobaciones PHP 8.4.24 E_ALL del generador privado, lint y blobs cotejados (incluida dependencia EventSchedule); JS del panel compilado. Regresión de router ampliada, no ejecutada. Sin aceptación de runtime 8.5, MariaDB, SAPI ni clientes de calendario reales. DT-015/042 abiertos. [79](79-cronograma-ics.md).


## Club terracota y Circo de papel

Club terracota (22 wrappers) y Circo de papel (18) añaden composiciones originales, arte editable, perfiles de movimiento y estilos compartidos entre tarjeta y micrositio. Factory V8 con DOM simulado: 13.062 aserciones de estructura/atributos/determinismo/transformación sobre 23 láminas, 523 wrappers recontados. Esquema de importación: 78 aserciones sobre 24 bases y rechazos. JS completo compilado; regresión Chromium ampliada, no ejecutada. Sin aceptación artística ni visual integral.

Historial undo/redo: máximo 16 estados y presupuesto estimado de 32 MiB de payload UTF-16 serializado por pila (hasta 64 MiB entre ambas; no es límite de heap). Cada snapshot se clona y su tamaño se cachea mientras permanece inmutable. Se descartan los más antiguos; un estado individual que excede el presupuesto vacía la pila destino para no conservar una secuencia discontinua. Al restaurar se invalida el tamaño cacheado. No afecta la copia manual ni el autoguardado. 12 comprobaciones V8 de límites, evicción, independencia y undo/redo; JS completo compilado. Integración de navegador pendiente. Ver [73](73-importacion-studio.md).

## Hito 25 y membresía de grupos

Arrecife feliz: mirilla submarina, banco de peces, corales, conchas y burbujas; 23 wrappers editables, composición, paleta y movimiento propios. 25 pilotos, 25 restantes, cero aprobados. 13.740 aserciones de factory V8 con DOM simulado sobre 24 láminas, 546 wrappers recontados; 80 aserciones del importador sobre 25 bases y rechazos. JavaScript completo compilado. Prueba geométrica Chromium ampliada, no ejecutada; gate artístico y QA integral pendientes.

Grupos guardados: añadir/quitar selección de un grupo existente, sin robar miembros ajenos, truncar ni aplicar parcialmente; sólo objetos visibles y no bloqueados para las operaciones de membresía. Máximo 54 miembros al crear/ampliar y 27 grupos; al quedar menos de dos, se disuelve sin borrar objetos ni modificar locks. Un cambio de historial por operación, formato v1 sin cambios. Se conservan grupos grandes previamente importados, que pueden reducirse. 18 comprobaciones V8 del planificador; regresión browser ampliada, no ejecutada.

## Incremento: exportación HTML autónoma

Exportación local de la vista actual (tarjeta o micrositio) como HTML autónomo, desde el Studio. Conserva textos, colores, ilustraciones SVG, transformaciones y fotos locales; elimina botones, guías, IDs y metadatos de edición, fuerza movimiento desactivado, verifica el esquema y decodifica imágenes, rechaza cambios de revisión/modo durante la validación. CSP sin scripts ni red, lista positiva de elementos/atributos, CSS fijo, hasta 16 MiB; impresión desde navegador (sin formato físico certificado). No publica, no concede acceso, no ejecuta RSVP, no incluye QR ni enlaces activos; fuentes de biblioteca no embebidas, posible fallback, tamaños tipográficos explícitos se conservan desde el preview. JSON compacto ahora valida esquema y límite de 13 MiB antes de descargar.

32 aserciones V8 del límite de contenido con DOM simulado, inventario de atributos de 2.435 nodos SVG de las 24 láminas, 25 aserciones Chromium sobre fragmento exacto (hash Git e147d3f8d84014653901b77b32f98d6fa0e8aec7), DOM/validador de foto/CSS sintéticos: texto literal, foto PNG, transformación, exclusión de controles, CSP, 320/1100 px, impresión CSS. JS completo compilado. Suite integral card/site para las 25 bases preparada, no ejecutada. [80](80-exportacion-html-local.md).

## Ampliación de 25 a 29 pilotos

Olivos y piedra (20 wrappers), Crown Nocturne (30), Agua y paloma (17) y Álbum de una vida (14): 81 objetos nuevos, composiciones, paletas y perfiles de movimiento propios compartidos entre tarjeta y micrositio. 29 pilotos, 21 restantes, cero aprobados. 15.859 aserciones estructurales de factory V8 con DOM simulado y compatibilidad de atributos de exportación sobre 28 láminas, 627 wrappers recontados; 88 aserciones de importación para 29 bases y rechazos. Ocho casos de fragmentos SVG exactos en Chromium aislado 320/1100px; se corrigió un recorte de ramas de olivo y se reejecutaron los ocho (hash fragmento final 7bff246478f8cac2cead6be1a4eeaf1a113a4b46). JS completo compilado. Sin aceptación del Studio integral ni aprobación artística.

## Incremento: conversor horario local

El cronograma de propietario incorpora conversor local explícito: zona IANA, fecha 2000–2100, segundos, selección primera/última ocurrencia ante hora repetida y rechazo de horas inexistentes. Enumeración de offsets de minuto en ±14h y verificación de campos mediante Intl/ICU, sin usar la zona implícita del servidor. Carga UTC existente con roundtrip, aplica ambos campos sólo si el intervalo es válido; no guarda hasta pulsar Guardar/Crear. Persiste UTC como antes: la zona elegida no queda guardada ni se reinterpreta automáticamente. No cambia esquema, router, autorización, ni el ICS. Depende de datos IANA del navegador; no certifica reglas futuras ni offsets históricos subminuto.

30 aserciones V8 con Intl real: Argentina, UTC, Nepal, extremos de zona, DST gaps/folds, Lord Howe, orden de intervalo, formatos, zonas inválidas y roundtrip. JavaScript completo compilado. Regresión HTTP/browser ampliada, no ejecutada. Aceptación PHP 8.5/MariaDB y navegadores objetivo pendiente. DT-059/042 abiertos. [81](81-horario-local-cronograma.md).

## Incremento: política de acceso por versión

Policy::guestMayRead para PRIVATE/INVITE_ONLY exige coincidencia exacta de policyVersion entre snapshot confiable y grant, adicional a live, eventId, scope, expiración y no revocado. Versiones enteras 1..999999999999999999; null de snapshot incompleto deniega acceso privado, incluso si ambos faltan. PUBLIC y reglas de indexación conservan contrato. Volver a una visibilidad anterior no revalida un grant de versión vieja si persistencia incrementa la versión en cada transición. 2.653 aserciones de política pura ejecutadas en PHP 8.4.24 E_ALL: matriz 240 × 11 + 13 casos de versiones, cambios ida/vuelta, ausencia y extremos. Lint y blobs exactos cotejados. Falta resolver versiones/derechos/revisiones/grants mediante persistencia transaccional, emisión/canje/TTL/revocación y autorización HTTP; no se habilitan rutas ni se aplica SQL. DT-005/006/032 abiertos. [13](13-contrato-publicacion.md).


## Regresión focalizada 2026-12-13

230 checks PHP en seis suites ejecutadas juntas sobre copias cotejadas (owner_events, organizer_wishlist_csv, preauth_tabs, price_quote, payment_reconciliation, billing_checkout), lint de 15 PHP y 10 checks V8 de filtros por separado. Las suites nuevas están registradas en test.sh/test-all.sh según corresponda. Sin ejecución del runner integral PHP 8.5, SQL 005, pruebas reales de concurrencia, proveedor o navegador integral. No promover a producción.


## Runner Studio — 2026-12-13
Runner Studio: 13 suites Python entregan el JS generado a Node por stdin UTF-8, no mediante un argumento -e sujeto a MAX_ARG_STRLEN; ajustado argv de inventario de láminas. Se reprodujo E2BIG con 200.000 bytes y la variante stdin completó conservando el argumento de inventario. Prueba del transporte, no ejecución integral de las 13 suites.

## Regresiones de compatibilidad — 2026-12-13

- `tests/oidc_flow.php`: 35 PASS en PHP 8.4.24, firma RSA real, transporte y almacén simulados; los dos fallos se reprodujeron al revertir aisladamente cada corrección.
- `tests/php85_curl_policy.php --static-only`: 24 PASS sobre adapters reales; sin opción el test exige cURL y comprueba capacidades sin tráfico de proveedor. El entorno disponible no lo supera.
- `tests/qa_guards.py`: 19 PASS con Node sintético; runner rechaza `PYTHONOPTIMIZE`, argumentos desconocidos y catálogos/proyectos/estilos inconsistentes. `bash -n` aprobado. Manifiesto real reconstruido en V8 y cotejado exactamente con el versionado (50 proyectos, 1206 raíces).
- `tests/guest_details_ui.js`: 22 PASS en Node con fragmento exacto y DOM/API simulados; versión anterior falla con fecha civil imposible.
- Renderer invitado: 1067 checks; modelos de panel Studio/billing/admin/moderación/derechos: 21/10/27/13/13 checks V8 con dobles. No equivalen a E2E de navegador.

Ejecutar `scripts/test-all.sh` con PHP 8.5.x de 64 bits, extensiones exigidas y Node/Python/Chromium disponibles. El runner usa PHP estricto para check/preflight y no admite optimización Python; Studio sólo acepta sus argumentos documentados. No promover si falla un requisito. Preflight observado: seis incumplimientos con PHP 8.4.24 y sin pdo_mysql, mbstring, intl, curl ni opciones HTTPS de cadena. No se ejecutó el runner integral ni aceptación MariaDB/proveedores/hosting.

## Regresiones de sitemap y QR — 2026-12-13

PHP 8.4.24 E_ALL: `tests/public_sitemap.php` 517 PASS (incluye 240 combinaciones de política), `tests/public_sitemap_store.php` 18 PASS (PDO doble, snapshot y derechos reales cotejados; métodos identifier/opaque extraídos localmente sin modificar su lógica), `tests/sharing.php` 1545 PASS (regresión completa de metadata/tarjetas/calendario, fuente/fixture y dependencias relevantes con SHA Git cotejados). Lint de los PHP del laboratorio. `tests/qr_decode.py` 115 PASS con qrcode 8.2, Pillow 12.3.0, pyzbar 0.1.9 y libzbar local; 12 URLs en fronteras de versiones 3–8, matrices exactas frente a referencia, máscara de menor penalización, quiet zone, uniformidad, decodificación nativa y 354px; sin impresora ni lector móvil real. No sumar reejecuciones históricas como nueva cobertura. Total focalizado 2195 comprobaciones de estas cuatro suites. Los nuevos tests se incorporan al runner PHP y `test-all.sh`. Para escaneo QA instalar libzbar del sistema y `python3 -m pip install -r tests/requirements-qr.txt` en entorno de pruebas; pines directos, no lock transitivo con hashes. No son dependencias de PHP productivo. El runner integral y la nueva regresión de carga del runtime no se ejecutaron por falta de clon completo/PHP 8.5 y extensiones. Sin aceptación SQL ni impresión física.

## Evidencia focalizada — tarjetas, sitemap íntegro y agenda invitada (2026-12-13)

PHP 8.4.24 E_ALL: public_card_routes 136 checks finales, public_sitemap 517, public_sitemap_store 25, sharing 1545, guest_agenda_calendar 75. Los nueve casos añadidos de agenda a published_event_reader se ejecutaron en harness focalizado con PDO doble y resolución de grant extraída, no la suite completa. Node: guest_details_ui 25 checks con DOM/API dobles (fragmento real cotejado). Python: qr_decode 124 checks con matrices y decoder independientes, 13 URLs hasta 134 bytes y simulación de impresión. Total 2456 comprobaciones de estas ejecuciones, incluye regresiones y no es cobertura totalmente nueva. Se reproduce y corrige rechazo de PNG malformado; se comprueban corrupción/hash/schema y límites de revisión, permisos privados, grant obsoleto, agenda vacía/privada, headers, cuota y cierre incierto. Código y fixtures completos copiados cotejados por blob en los componentes relevantes; para routers, resolución de grant y billing se usaron extracciones de las partes ejercitadas y un runtime local reducido. Lint del harness. La vista guest-view se regeneró con el generador del repositorio y se verificó sintaxis JS en V8; no navegador de extremo a extremo. Los runners incluyen las nuevas suites; no se ejecutaron runtime completo ni regresión completa de montaje. Sin clon completo (DNS), PHP 8.5, pdo_mysql, MariaDB, aceptación HTTP real, impresora ni clientes de calendario. NO-GO.

## Evidencia focalizada — segmentación, reloj, descargas y Remember (2026-12-13)

PHP CLI 8.4.24 E_ALL: 1326 sitemap/particiones/router/cuotas (fuentes principales cotejadas por blob, interface RateLimitStore extraída), 20 reloj final (PdoPublicationSnapshot y Policy exactos, PDO simulado, sin construir entitlement), 76 RememberPlanner y 27 router Remember (suite y dependencias cotejadas; sección completa de route+preview y helpers cotejados por longitud/FNV, harness omite métodos no ejercitados; backend/cuota dobles). Python: 57 checks de emisión real por servidor PHP loopback de descriptores sintéticos, con OrganizerResponse y OrganizerEmitter extraídos y cotejados, no autenticación real. V8: 11 checks de renderRemember con dobles DOM/fetch/URLSearchParams y compilación del JS completo. Total 1517 comprobaciones aprobadas, incluye regresiones; no representa 1517 tests independientes del runner completo. Las suites ampliadas de store sitemap y published_event_reader se registraron pero no se ejecutaron íntegramente. No hay PHP 8.5, pdo_mysql, MariaDB ni checkout completo (DNS GitHub no disponible); QA de DB, concurrencia, navegador, montaje y proveedores sigue pendiente.

## Evidencia focalizada — fecha principal y Remember persistente (2026-12-13)

PHP CLI 8.4.24 E_ALL: 63 fecha principal/almacén, 58 reglas/almacén, 31 ICS principal, 31 preview HTTP, 47 mutaciones HTTP y consentimiento, 76 planificador, 35 materialización, 27 consentimiento/almacén (368 comprobaciones). Python/servidor PHP loopback: 65 checks de emisión de adjuntos sintéticos; total 433, incluidas regresiones. Fuentes de dominio, stores y suites cotejadas por SHA de blob; harness HTTP reducido con interfaces y dobles PDO/backend/cuota, secciones de route/preview, parsers y values cotejadas por longitud/FNV sin comentarios y whitespace; descriptor y emisor cotejados exactos. JavaScript completo de organizer.html compilado en V8, sin prueba de navegador integral. No se ejecuta runner completo ni SQL real, PHP 8.5, proveedores, cron, SMTP, clientes de calendario o hosting.

CLI y DDL 018–021 preparados, no ejecutados contra DB. Las suites nuevas están registradas en scripts/test.sh. Aceptación pendiente: SQL y transacciones concurrentes, montaje HTTP, navegador, runtime 8.5 y envío. NO-GO.

## Evidencia focalizada — entrega Remember y barrido (2026-12-13)

398 comprobaciones PHP 8.4.24 E_ALL: 21 política de entrega, 103 worker (incluye regresión de avisos), 42 cola PDO, 24 historial, 12 scan, 35 materialización, 76 planificador, 58 reglas y 27 consentimiento. 17 checks UI ejecutados en V8 sobre HTML remoto exacto con DOM/FS dobles y compilación JS completa. Total 415 comprobaciones focalizadas, no pruebas independientes nuevas en su totalidad. Fuentes principales y suites PHP cotejadas por SHA de blob; cola/scan con PDO simulado y clases reales de snapshot/derechos, métodos identifier/opaque de billing extraídos para el harness local. No se ejecutó runner integral, CLI de envío, SQL real, SMTP, cron, navegador completo, PHP 8.5 ni Hostinger. PHP disponible 8.4.24 sin drivers PDO; clon directo bloqueado. Las suites se registran en scripts/test.sh y test-all.sh. Falta aceptar CLI completa, SQL y locks reales, carreras, planes de consulta y tiempos de barrido bajo carga, servidor SMTP, navegador y despliegue.

## Evidencia focalizada — supresión y baja externa (2026-12-13)

75 comprobaciones PHP 8.4.24 E_ALL (32 supresión y 43 baja/retención/transporte/mount); 14 UI V8 con fuentes remotas y dobles de DOM/FS, JavaScript completo del panel compilado. Total 89 comprobaciones focalizadas. Stores, decoradores, router, entrada de laboratorio y suites PHP nuevos cotejados por SHA de blob; harness local con métodos Credentials/OwnerEvents e interfaces extraídos y GuestEventResponse parcial exacto en los métodos ejercitados. PDO y transporte simulados. Ampliadas suites de consentimiento ordinario, cola Remember, worker, dashboard y read store, aún no ejecutadas íntegramente. Ejercicio MariaDB de dos conexiones ampliado, no ejecutado. No hay PHP 8.5, PDO MySQL, MariaDB, checkout directo, CI, navegador integral ni SMTP real.

El ejercicio organizer-db-lab.php instala 024/025 sólo en esquema desechable y ensaya dos conexiones, baja, reactivación de bloqueo operativo sin recuperar avisos antiguos y aislamiento de destinatarios. No ejecutar en producción; fuentes fijadas por blob. NO-GO.

## Evidencia focalizada — tarjetas artísticas y postal QR (2026-12-13)

926 comprobaciones JS sobre el renderer generado exacto y suite versionada con DOM simulado en V8 (incluyen 150 variantes, fotos, traducciones, URL y geometría simulada; base64 mediante dobles). 26 comprobaciones PHP 8.4.24 E_ALL del renderer y proyección con fuentes cotejadas por SHA de blob (PublishedArtworkCard antes del ajuste exclusivo de comentario, StudioPng, PublicEventUrl, ProfileSlug); documento contenedor, metadatos y QR simulados. Nueve aserciones de Chromium real sobre maqueta reducida de CSS y función de geometría, no sobre las 150 composiciones completas. Total 961 checks focalizados. Compilación JS y verificación de generación sin drift; suites PHP de ruta/mount y navegador completo incorporadas al runner, no ejecutadas íntegramente. Git directo y descarga raw bloqueados; PHP 8.5/PDO MySQL/MariaDB ausentes; no CI ni aceptación de hosting. No se verificó impresión física ni escaneo de esta postal.

scripts/test-all.sh incluye tests/artwork_card.js y tests/artwork_card_browser.py; scripts/test.sh incluye tests/artwork_card_routes.php. Se amplían publication_lab_entry, publication_runtime y registro. El generador comprueba ambos HTML, y la vista de invitados anterior se conserva byte a byte. Se corrige reporte de tests/studio_card.py a PILOT_COUNT × 3 × 2 combinaciones. No equivale al runner integral.

## Exportación artística y tarjeta privada — 2026-12-14

Evidencia final: 942 checks de artwork y 1069 de invitados en V8 con DOM simulado y base64 mediante dobles (incluyen regresiones); dos generaciones HTML cotejadas. Fixture reducido Chromium: nueve archivos reales (tres PDF de una página con dimensiones y enlace URI verificados, tres PNG y tres JPG), formatos y casos negativos. Otros 27 checks de Chromium reducido sobre geometría y PDF, no catálogo completo. Suites PHP y navegador del checkout completo preparadas, no ejecutadas. No PHP 8.5, MariaDB ni hosting. scripts/test-all.sh incorpora las dos suites Python de exportación; scripts/test.sh incorpora guest_artwork_routes.php. Requiere Chromium, Playwright, Pillow y pypdf para ejecutar la parte de exportación; usar sandbox del navegador por defecto, excepción de QA únicamente en entorno aislado. Validar los 50 diseños por dispositivo/idioma/formato, grants reales, papel/escaneo y proveedores antes de aprobar. [87](87-exportacion-arte-y-tarjeta-privada.md).

## Formatos físicos y descargas autorizadas — 2026-12-14

945+1072 checks V8 con DOM/base64 simulados; fixture exacto Chromium: 21 archivos (15 públicos/6 privados) en dos ejecuciones, QR sintético 1×1; dimensiones, URI PDF y negativos. PHP 8.4.24 E_ALL: 23 checks proceso con hijo sintético, 28 descarga pública y 38 arte/descarga privada con harness reducido, fragmentos de router/emisor y dobles, no runtime completo. Suites versionadas tests/artwork_export_fixture.py, tests/artwork_export_browser.py, tests/artwork_export_process.php, tests/artwork_download_routes.php y tests/guest_artwork_routes.php. Requiere ejecutar checkout completo, PHP 8.5, MariaDB concurrente, navegador real para las 150 composiciones, QR/papel y worker con sandbox en entorno aislado. No usar opt-out de sandbox en HTTP. Ver operación y límites en [87](87-exportacion-arte-y-tarjeta-privada.md).

## Entrega de invitaciones — 2026-12-14

945 artwork + 1072 guest en V8 con DOM/base64 simulados; 27 controles del parser de fragmentos, 30 controles de detalles con dobles DOM/API/URL y 13 comprobaciones adicionales de enlaces y confirmación (incluyen cobertura superpuesta); 10 de UI de correo con dobles. PHP 8.4.24 E_ALL: 10 controles focalizados del reloj y 14 del store con blobs exactos y PDO/snapshot simulados; 24 de servicio con fuente y suite exactas, transporte y store dobles, declaración de puerto reducida. No checkout completo, PHP 8.5, SMTP real, SQL real, navegador de recorrido integral ni CI. Suites de store/ruta/panel ampliadas; 026 fijado por blob en ejercicio desechable. No ejecutar correo real ni activar por defecto. Validar concurrencia A/B, reserva/commit ambiguo, cuota, TLS, supresión, consentimiento, calendario y navegador; [88](88-entrega-invitaciones.md).

## Evidencia focalizada — calendario principal y supresión

- Supresión global 024 obligatoria también para correo individual de invitación: última lectura independiente tras reserva y reautorización, sin motivo expuesto, sin handoff ante bloqueo/error o presupuesto agotado. No equivale a consentimiento verificable.
- Fecha principal compartible explícitamente por propietario mediante selección CAS de revisión horaria inmutable, revisión publicada y versión de política. Lectura pública/privada autorizada, ICS con UID estable/SEQUENCE y acciones Google/Outlook/Microsoft con confirmación. Cambios privados no se publican automáticamente; retirada conserva secuencia. 027 borrador, feature flag desactivado por defecto.
- Evidencia focalizada: 2104 checks V8 con DOM/API/URL/base64 simulados (1072 invitado, 945 arte, 27 enlace privado, 10 correo, 30 detalles, 20 nuevo UI); 29 PHP de envío con store/transporte/política dobles y puerto reducido, 32 ICS con dependencias reales, 17 persistencia con PDO simulado y dos validadores de billing reducidos. Fuentes/suites PHP seleccionadas cotejadas por SHA. Total 2182 checks de esta intervención, incluye regresiones; no SQL, SMTP, proveedores, recorrido HTTP completo ni PHP 8.5. Rutas y casos de integración versionados pero no ejecutados integralmente.
- 61 DT abiertas, 50 bases/150 variantes/0 aprobación comercial; índice público y migraciones activas intactos. NO-GO. Pendientes ejecutables y auditoría exhaustiva no agotados.

Ejecutar las suites nuevas de persistencia, ICS, rutas/entrada y UI mediante los runners versionados en checkout completo PHP 8.5. Verificar dos conexiones para CAS/withdraw/publicación/revocar derechos, y SMTP no invocado ante supresión/error. Los checks de V8 no son Chromium real; los PDO simulados no acreditan FKs ni locking. [89](89-calendario-publicado.md).

## Runner aislado de fecha principal

Disponible `scripts/published-timing-db-lab.php --disposable DB_CONFIG WEB_ROOT`, exclusivamente esquema nuevo desechable con 001 aceptada y auditada. Seis blobs cotejados y orden de tablas verificado antes de DDL; lint PHP 8.4.24 y dos guardas CLI (exit 2) ejecutadas con script exacto. Casos SQL con dos conexiones listos, no ejecutados. Ver [89](89-calendario-publicado.md).

## Consentimiento de destinatario: evidencia y gate

Evidencia focalizada: 949 comprobaciones de transporte CSRF PHP 8.4.24, 34 de envío con dobles, 21 de persistencia con PDO simulado y validadores auxiliares reducidos; 2091 comprobaciones V8 con dobles DOM/API (1072 invitado, 945 arte, 27 enlace privado, 23 fecha principal, 10 consentimiento y 14 correo). Total 3095, incluye regresiones; suites PHP focalizadas cotejadas con blobs Git. HTML invitado regenerado, HTML artístico idéntico. Nuevas pruebas de ruta y montaje versionadas; ejecución integral PHP 8.5/MariaDB/SMTP pendiente. Runners scripts/test.sh y test-all.sh incluyen las nuevas suites. Ejecutar con PHP 8.5, MariaDB desechable y navegador real; probar dos conexiones, cambio de email/verificación, policy_version, revocación, expiry, supresión, reserva concurrente y ausencia de red ante denegación. Ver [90](90-consentimiento-destinatario.md). No presentar dobles como aceptación real.

## Regresión de límites Remember UTC

`tests/remember_utc_bounds.php` se incorpora a `scripts/test.sh`. PHP 8.4.24 local: 13/13 checks con E_ALL sobre el planificador original cotejado por blob y luego corregido. El caso inicial falla antes del cambio; lint de fuente y prueba aprobado. Esto no acredita PHP 8.5, MariaDB ni entrega real.

## Contención del lock de cuotas

Dos ejecuciones CI con PHP 8.5 (49378711249 y 49457512784) llegaron a `tests/rate_limit.php`, assertion 62, y fallaron. La excepción del hijo antes se descartaba; no se afirma causa exacta a partir de esos logs. Se reprodujo localmente el agotamiento del lock de 100 ms con otro proceso reteniéndolo 300 ms. Se amplió el presupuesto a 1 s; nueva regresión 9/9 y lint aprobados en PHP 8.4.24, con FileRateLimitStore y FixedWindow cotejados y declaración RateLimitStore aislada. Runner incorpora prueba obligatoria con pcntl; CI de la corrección y carga real pendientes.

## CI 8.5 y ejecución de suites independientes — 2026-12-15

Run 49457866826, e059ae4: PHP 8.5.13 CLI; preflight 0 faltantes; 335 lint correctos. Runner PHP terminó, incluida cuota 91 (8/8 concurrentes), contención 9 y límites UTC 13. Skip explícito de ausencia del driver (PDO MySQL instalado). QR 124 y paridad de 50 proyectos sin foto aprobados; HTTP loopback sintético y navegador del organizador llegaron a aprobación. El run global falló después: selector Archivado del smoke owner resolvía dos elementos. Se corrigió el ámbito del locator y se añadió comprobación del lifecycle.

test-all.sh conserva optimización Python, QA guards, gate PHP y preflight como requisitos duros. Después ejecuta las 41 suites/pasos de nivel superior, registra etiqueta y exit code, continúa tras errores independientes y termina exit 1 si alguno falla. No sustituye la aceptación de pasos internos de test.sh/test-studio.sh ni vuelve verde un renderer con deriva. Cinco checks sintéticos de orquestación aprobados localmente con runner blob 0e09956da892ce32167531b89c4b44441f36ef8f: éxito, dos fallos, continuación sin mensaje de éxito, preflight fallido y pipefail. Test de ciclo privado Chromium añadido al runner, no afirmar PASS hasta disponer del log.

MariaDB, TLS/FPM, restauración y proveedores reales siguen separados.

## Regresiones agregadas y MariaDB desechable — 2026-12-15

CI 49459471308: 37/41 pasos superiores PASS, 4 FAIL. 24 QA guards, owner events Chromium y prueba de ciclo privado de dos paneles PASS; falló cuota por lock unavailable, después un hijo vio replacement not confirmed mientras el fixture podía borrarse antes de recolectar todos los hijos. Se conserva fallo cerrado; el fixture ahora recolecta todos, reintenta sólo timeout previo a carga (máximo cinco intentos), no fallos de escritura. Optimización no-op: 9/9 nuevas pruebas locales y 9/9 regresión contención PHP 8.4.24; FileRateLimitStore, FixedWindow y suite no-op cotejados por blob; declaración de puerto aislada. CSS de publicación ajustado sin overflow:hidden global, tests de arte/Studio comparan textContent y conservan visibilidad/overflow. Pendiente confirmar los cuatro fallos resueltos. Conversor principal 38/38 checks Intl V8 con fragmento y suite de blobs exactos; 8 nuevos, compilación JS completa. Nuevo test DOM real pendiente.

Runner PHP recoge 124 pasos independientes tras runtime, política cURL y lint; Studio recoge cada suite lógica/browser tras requisitos y sintaxis. Runner global ahora 42 pasos. Las guardas sintéticas verifican agregación interna, preflight/lint y cuatro invocaciones rechazadas del launcher SQL; no afirmar PASS hasta ejecución.

Workflow añade disposable-mariadb: exclusivamente GitHub-hosted y --disposable-ci, Docker MariaDB 11.4 en loopback y puerto elegido, configuración aleatoria 0600 fuera del repo/webroot, tres bases celebritte_lab_<hex> y cuenta login de privilegios mínimos en identidad. Se ejecuta prepare 001 por esquema, luego exercise de identidad, organizer-db-lab y published-timing-db-lab. Espera listener TCP y socket interno; limpieza de contenedor/config local; logs de etapa sin credenciales. Imagen por tag (no digest fijado), registra ID y versión. Job independiente de browser, no publica ni toca Hostinger. Primera ejecución de esta revisión todavía sin resultado confirmado. Borradores no se promueven a migraciones de producción. Ver [70](70-estado-vigente.md).

## Aceptación SQL real e inventario — 2026-12-15

CI 49462508319 (3f5b5d8), job 152262800750: PHP 8.5.13 y MariaDB 11.4.14; cinco laboratorios reales aprobados en esquemas sintéticos independientes. Identidad básica, ciclo de cuenta (31 aserciones), organizador, fecha publicada y Remember (139 aserciones, sin SMTP). La imagen se fija al digest sha256:221c31c85c2243416cd7067326bc803694243bcf1d1edd3e655bee3e3124a476 observado en la primera ejecución positiva 49460898895. 001 se aplica sólo en esquemas desechables; los borradores siguen fuera del ledger productivo. No acredita hosting, grants completos, proveedores, restauración ni lanzamiento.

Run 49460898895, job 152257508738, revisión 61b4e2e: 37 guardas QA, 124/124 suites PHP, cuotas 8/8 concurrentes, 9 no-op, fecha principal Chromium, privacidad de ambos paneles, publicación a 320 px, 150 variantes artísticas y 300 combinaciones tarjeta/micrositio aprobadas. El job se canceló al recibir un nuevo commit antes de terminar Studio; no hay aprobación global derivable de ese run. La separación de concurrencia por job conserva ejecuciones iniciadas y permite SQL independiente; GitHub puede sustituir un run en cola.

Una regla absoluta canónica anterior a la validación UTC puede permanecer editable/archivable aunque su recurrencia resuelva fuera de 2000–2100. RememberRule::decodeForRepair valida campos, bytes, canonicalización y toda la recurrencia civil; no devuelve instantes ni autoriza entrega. Alta, actualización y planificación usan validación estricta; la excepción tipada RememberUtcRangeException separa ese caso del almacenamiento corrupto. Materialización cuenta la regla como bloqueada y continúa con las demás; resolución de entrega devuelve null sólo si se confirma el payload canónico recuperable. Otros errores conservan rechazo cerrado. CAS, límites, consentimiento y autorización no se relajan. 17 checks del planificador y 10 checks focalizados de regla aprobados en PHP 8.4.24, fuente exacta cotejada; 139 aserciones del lab SQL 49462508319 incluyen recuperación y supresión.

Nuevo paso de CI previo a PHP: python3 tests/source_inventory.py y python3 scripts/source-inventory.py --list-files. Usa git ls-files --stage -z, clasifica archivos y registra path/línea/marcador sin imprimir contenido. Incluye comprobación de rutas faltantes, texto Unicode, binarios, symlink y no rastreados. Fixture local PASS (blobs cd2ee0d586bafdc6067730b0a181266bdc457af9 y d6be0a88e927ad04118f1713a881b547754d3b97), paso CI PASS. Los marcadores requieren triage manual y pueden incluir pruebas/strings. Inventario no sustituye auditoría semántica.

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

Run 49547890769, job 152553925416: PHP 8.5.13, MariaDB 11.4.14 desechable, 8/8 laboratorios PASS. Nuevos: billing 121, invitados 158 y admin/OIDC 82 aserciones (361 nuevas); identidad ciclo 31 y Remember 139 reejecutadas. No SMTP, llamadas de proveedor ni datos reales.

Runs 49462508319 y 49461789648 completaron 124/124 suites PHP, 41/42 pasos y 40/43 Studio: tres fallos (geometría de espigas, defaults duplicados y espera Playwright incompatible con CSP). eced8c7 corrige el arte dentro del lienzo, diferencia título y orden de secciones, regenera ambas vistas con el generador oficial, y reemplaza la espera eval por locator. Se conservan los controles de unicidad, límites y CSP; validación Chromium final pendiente.

RSVP y buzón de invitados vuelven a consultar reloj SQL inmediatamente antes de retornar datos protegidos o confirmar la transacción; límite mínimo entre derecho, concesión y sesión. Si vence, rollback incluso después de escrituras de RSVP/outbox o mensaje/recibo/outbox; si retrocede reloj, error cerrado. Ocho casos adicionales con PDO guionado; job SQL incluye ambas suites focalizadas. El recorrido SQL normal de invitados pasa en b5dd1b3; no prueba simultaneidad real durante expiración.

## Evidencia y corrección — 2026-12-15

CI 49548274326, 152555284235: 8/8 laboratorios SQL PASS y 32 checks RSVP + 30 checks inbox (62, ocho nuevos) PASS en el mismo job. La ejecución se independiza del tiempo de espera Chromium. No se cuenta dos veces la reejecución de aserciones SQL.

## Resultado de regresión Studio — 2026-12-15

Run 49546556781 / 152549256882 (eced8c7): 124/124 PHP, 42/43 Studio, 41/42 QA. Se confirman espigas (28 wrappers, 320/1100 px), scroll progresivo bajo CSP y unicidad de 50 pilotos (recorrido alcanzó el editor de color). Único fallo: selector histórico `Fondo`, ya sustituido en UI por `Fondo HEX` y aplicación explícita. 06af905 actualiza la prueba a Enter, espera el resultado del rechazo SVG e incorpora job Chromium smoke independiente; aún no acredita aceptación completa.

## Revalidación del smoke — 2026-12-15

Run 49549004616: smoke no iniciado por apt 403 en repositorio Microsoft del runner. 89932a5 usa librerías de sistema del Ubuntu hospedado y descarga sólo Chromium en smoke; no desactiva firmas ni comprobaciones. Run 49549269990, job 152558773728, Chromium 143: PASS de los 50 pilotos distintos, 100 previews, edición (HEX con Enter), reordenamiento/duplicado/eliminación, undo/redo, restricciones imagen, JSON, aislamiento y viewport 320 px. Las 43 suites Studio disponen de evidencia positiva combinando 42/43 del run 49546556781 y smoke de la revisión corregida. No equivale a un run integral 43/43 sobre la misma revisión. Job SQL del run 49549269990 también PASS. Regresión completa de la última revisión pendiente al cierre.

## Evidencia CI integrada — 2026-12-15

49549269990/152558773495: 42/42 QA, 43/43 Studio, 124/124 PHP. 49562815650/152606882786: nueve labs SQL y 201 checks focalizados; smoke 152606882798 PASS, full-regression de esa revisión pendiente. 49562170534 y 49562407687 fallaron en carrera de cupón; 2790b3e pasa manteniendo aserciones y locks, con READ COMMITTED local a checkout. Los procesos separados usan handshake/lock y espera acotada; no registrar tokens ni diagnóstico InnoDB con datos de usuarios. La generación Studio se completa antes de stdin PHP, evitando error de tubería secundario. 49563612122/152609738625: lector 25, publicación/admin 222, nueve labs, 201 focalizadas y smoke PASS. 49561187621/152601018463: 42/42 QA, 43/43 Studio; integral de a5e8005 pendiente.

## Recuperación y regresión — 2026-12-15

49563612122/152609737951 confirma 124/124 PHP, 43/43 Studio, 42/42 QA, además SQL y smoke del mismo run. 49583844897/152682274985: 9/9 SQL + 9/9 round trips, 1738 aserciones cuantificadas, backup 50/190/154, lector 37, seguridad de grants 109, montaje 70, alta 195, verificación 77 (las últimas suites PHP son con dobles). Se corrige etiquetado de runner backup_set.py para no ejecutar backup_stream dos veces, el runner integral pasa de 42 a 43 pasos al incorporar suite real. Los nuevos runs integrales pueden permanecer en cola; no inferir éxito por SQL/smoke. 49584228054/152683655278: 1767 SQL cuantificadas (29 alta/verify añadidas), nueve restore, 394 backup y focalizadas; smoke PASS. 49581537192/152674005700: integral 124/43/42 PASS en 13efd35. Integral de 4081b9a pendiente. CI contiene datos sintéticos y no acredita hosting ni restauración de servicio.

## Evidencia de cuentas de servicio — 2026-12-15

49584228054/152683655418: integral 4081b9a PASS 124 PHP, 43 Studio, 43 QA. 49600333800/152741564336: 9/9 SQL, 1909 aserciones, 394 backup, 201 billing/guest/publicación, 195/77 identidad, 133 grants, 70 montaje, 11 OIDC PASS; smoke 152741564915 PASS. Integral 152741564736 pendiente. Fallos 49599608056/49599897624/49600100690 en recepción restringida; probe 1143, solución 732d4cf INSERT sin UPDATE, 1062 específico y lectura bloqueada, sin relajar grants. No contar runs cancelados como pruebas. Transportes/datos sintéticos.
