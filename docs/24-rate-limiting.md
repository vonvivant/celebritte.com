# 24 — Rate limiting de identidad

## 2026-12-16 — entrega de identidad y activación segura

El router de correo valida método, origen, formato, cookie y CSRF antes de cuota; verifica cuota antes del hash/operación de DB. Reenvío por email/purpose además conserva un cooldown SQL de 60 s bajo lock de cuenta. Worker limita reclamaciones por minuto y cuarto de hora, incluso antes de reservar leases; CLI exige FileRateLimitStore. Faltan calibración Hostinger, proxy real, carga y prueba de tiempos uniformes. Ver [91](91-entrega-identidad.md).

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.12.0: componente interno y almacén de servidor único probado en filesystem local. Sin endpoints ni integración efectiva con servicios de identidad. No desplegar.

## Contrato y valores provisionales

AuthThrottle recibe RateLimitStore, clave HMAC privada de 32 bytes y acción enumerada, IP confiable y email cuando corresponda. No aceptar IP ni acción arbitrarias desde formulario o header. Usar dirección de conexión o resolver proxy mediante lista de proxies confiables y pruebas de spoofing. EmailKey normaliza igual que registro/login; malformed o ausente comparte bucket inválido. IPv4-mapped se normaliza a IPv4, IPv6 se agrupa por /64. HMAC-SHA-256 separa scope global/acción/IP/cuenta, sin persistir IP o email crudos. Es seudonimización, no anonimización; proteger clave y datos.

| Acción | IP/15 min | Cuenta/15 min |
|---|---:|---:|
| login | 20 | 8 |
| register | 8 | 4 |
| reset_request | 8 | 3 |
| verify_issue | 8 | 3 |
| reset_consume | 15 | — |
| verify_consume | 15 | — |

Global compartido: 120 por minuto. No bucket por bearer o token arbitrario. Aplicar antes de lookup/Argon2id/operaciones de entrega; especialmente reset consume aunque token sea válido sintácticamente. Un false o cualquier fallo debe impedir la operación. Respuestas uniformes, sin revelar dimensión ni existencia de cuenta, mensajes ES/EN/PT. No catch-and-continue. No es autenticación, no concede permiso ni reemplaza dummy hash, CSRF, MFA, límites de request o protección de infraestructura.

FixedWindow usa segundos Unix y ventanas fijas alineadas, 60/900 segundos. Se cargan reglas en orden global, IP y cuenta; si una posterior deniega, los cargos previos se conservan; no asignar buckets posteriores tras denegación. Al alcanzar límite no aumentar contador. Caducados se eliminan al consumir; máximo 4096 buckets. Reloj hacia atrás, datos/reglas incoherentes y fallos de almacenamiento deniegan o lanzan error (caller fail-closed). Las ventanas fijas permiten ráfagas cerca del límite; no garantizan ventana deslizante ni control de concurrencia de Argon2id en ejecución. Un atacante puede provocar bloqueo global, de cuenta o de IP compartida; calibrar, aplicar controles de infraestructura, métricas y políticas de recuperación antes de lanzamiento. No afirmar defensa frente a DoS volumétrico o enumeración por timing.

## Almacenamiento local

FileRateLimitStore exige directorio privado preaprovisionado, 0700, fuera de webroot y repo; files quota.lock y quota.json 0600, inicializados exclusivamente en instalación limpia y autorizada, sin usuarios activos. Estado inicial JSON: {"last":0,"buckets":[]}. El lock vacío permanece estable (no reemplazarlo, truncarlo o borrarlo durante servicio). No recrear archivos ausentes automáticamente. Revisar realpath, todos los padres, ownership, ACL, enlaces, cuenta FPM y filesystem local; el adapter verifica permisos y enlaces finales pero no conoce las raíces HTTP ni protege frente a actor con mismo UID o padre no confiable. No usar rutas de cliente. Clave HMAC aleatoria generada fuera de request, privada, separada de secretos DB y SMTP; no registrar ni versionar.

Al consumir: abrir lock privado, intentar LOCK_EX hasta 20 veces con 5 ms de espera; si no adquiere, error. Leer hasta 1 MiB de estado, validar JSON, transición pura con time() dentro de lock; escribir temporal exclusivo en mismo directorio, chmod 0600, fflush y fsync, rename atómico sobre estado. No truncar estado previo; liberar lock/limpiar temporal en finally. La atomicidad depende del filesystem real; fsync de archivo no acredita durabilidad del directorio ante power loss. Un crash puede dejar temporales; revisar fuera de tráfico bajo procedimiento controlado. No usar en NFS/cluster o varios hosts sin adapter compartido validado. Reemplazar clave, estado o lock durante tráfico puede eludir presupuestos y causar inconsistencias. Si falla el estado, reloj, disco o permisos, detener endpoints afectados, inspeccionar con acceso restringido, recuperar estado coherente bajo ventana operativa, sin reset ciego. Definir alertas, purga y retención de buckets/temporales; no exportar archivos a logs, backups públicos o analytics.

## Evidencia reproducible

Ejecutar php tests/rate_limit.php o bash scripts/test.sh. PHP CLI 8.4.24: lint de 3 PHP nuevos, suite y dependencia Registration; 91 aserciones aprobadas. Prueba de pcntl_fork con 16 procesos simultáneos sobre mismo archivo y presupuesto 8: 8 autorizados, 8 denegados, 0 errores. El test informa SKIP si pcntl no está disponible o se aproxima fin de ventana; no confundir skip con aprobación concurrente. Incluye normalización IPv4/IPv6/email, scopes, HMAC, límites, caducidad/capacidad, reloj, corrupción, archivo ausente, permisos, symlink, lock ocupado y reemplazo. Hashes Git de archivos locales y árbol remoto cotejados. 4.102 aserciones históricas no reejecutadas (4.193 acumuladas).

## Gates pendientes

1. Integrar gate de forma obligatoria en todos los endpoints de identidad, antes de lookup/hash/envío; tests HTTP negativos y ausencia de bypass. Configuración de proxy real, cuerpos y concurrencia.
2. Probar Hostinger PHP 8.5/FPM, ownership/ACL, FS, lock/rename, cuotas, disco lleno, proceso muerto, reloj y recuperación; si varios hosts, store compartido atómico. No usar estado local no compartido.
3. Calibrar con tráfico legítimo, NAT, IPv6, abuso distribuido, ráfagas y account-lockout malicioso; limitar carga de Argon2id/SMTP y DoS en infraestructura. Métricas/alertas sin PII y proceso de respuesta. No revelar existencia de cuenta ni dimensión bloqueada.
4. Cuotas propias para SMTP, invitaciones, grants, media, QR/PDF, calendarios, pagos y otras operaciones. No extrapolar estos valores. Mantener DT-024/031/035/038/043/044 abiertas, y todas las decisiones comerciales previas.

## Actualización 0.13.0
SessionTransport complementa AuthThrottle, no lo sustituye. Caller HTTP: verificar transporte y request, POST/origen/CSRF y después cuotas antes de lookup/Argon2id/entrega; manejar fallos sin bypass ni enumeración. Aún no se conectaron componentes. No usar cookies preauth como cuenta autenticada ni incluir tokens en identificadores de cuota.

## Actualización 0.14.0
AuthThrottle queda integrado al login interno antes del lookup/hash por IdentityGateway; denegación 429 o fallo 503 sin cookies. No se integró aún a registro, verificación, recuperación ni logout. IP debe ser confiable; falta parser, pruebas de carga, antienumeración y validación del store real. Ver 26.

## Actualización 0.15.0
IdentityPost prepara contexto de IP directo desde REMOTE_ADDR, rechazando forwarding y override. Al despachar login, IdentityGateway debe aplicar cuota antes de lookup/hash. No se ejecutó dispatch en las nuevas pruebas, ni se verificó infraestructura/proxy o carga.

## Actualización 0.16.0
Se comprobó mediante composición de stream/parser/gateway real con store de cuota simulado que la cuota se evalúa antes de lookup y emisión de sesión. Denegación 429 y fallo 503 sin cookies. No se probó el store local bajo HTTP/FPM, ni cuotas de otras acciones.

## Actualización 0.17.0
El recorrido de formulario de login hasta POST verificó rechazo de CSRF inválido antes de cuota/lookup y cuota antes de credenciales. GET no usa el presupuesto de login; requiere límites propios de infraestructura y pruebas de abuso/prefetch. Sin store real ni pruebas de carga nuevas.

## Actualización 0.18.0
El router delega POST a IdentityHttp y no añade caminos alternativos de login. Las pruebas nuevas simulan ese componente, por lo que no acreditan cuotas reales en HTTP; límites GET, logout, FPM y carga pendientes.

## Actualización 0.20.0
IdentityConfig exige quota.hex separado de CSRF y directorio quotas preaprovisionado, archivos presentes y privados, mismo UID propietario. Inspecciona metadatos/longitud; no lee/valida contenido de cuota ni toma lock, eso corresponde a FileRateLimitStore al consumir. No reparar o inicializar automáticamente. Validar carreras de rename, rotación y FS real. Ver 32.

## Actualización 0.21.0
Integración de FileRateLimitStore real en bootstrap: cuota persistida antes de lookup, HMAC del email normalizado cotejado, sin IP/email crudos; estado corrupto devuelve 503 sin lookup y permanece intacto. El fixture se repara explícitamente sólo en laboratorio. No prueba FPM, cargas, disco lleno ni concurrencia en hosting.

## Actualización 0.22.0
El smoke con FileRateLimitStore real comprueba que solicitudes inválidas no alteran cuota, estado corrupto devuelve 503 sin cookie ni sesión y permanece intacto, y el login válido pasa por cuota persistida. La reparación del fixture es exclusivamente de laboratorio. No prueba agotamiento de límites, carga, múltiples workers o hosting.

## Actualización 0.23.0
El instalador crea quota.lock y quota.json inicial sólo en destino completamente nuevo. Repetición rechazada antes de modificar estado, verificada por hashes. Nunca usar para reparar archivo corrupto o reiniciar cuotas en tráfico; rotación y recuperación siguen pendientes.

## Actualización 0.24.0
El bloqueo de release no carga cuotas ni modifica estado. No es una defensa de carga de infraestructura; límites previos a PHP y almacenamiento real siguen pendientes.

## Actualización 0.25.0
Rechazos preliminares no invocan factory; no se prueba cuota real en esta suite. Cuotas y protecciones del gateway permanecen.

## Actualización 0.26.0
Sin cambios en el limitador por archivo. La auditoría de esquema no verifica cuotas ni modifica sus archivos. Pruebas reales de concurrencia y hosting pendientes.

## Actualización 0.27.0
Sin cambios al limitador por archivo ni a sus pruebas. Auditoría de base de datos no valida cuotas o su concurrencia.

## Actualización 0.28.0
Sin cambios al almacenamiento de cuotas. Auditoría de CHECK/ledger no modifica ni verifica cuotas.

## Actualización 0.29.0
Sin cambios al almacenamiento de cuotas; auditor de grants y controles de DB no verifica concurrencia o recuperación de FileRateLimitStore.

## Actualización 0.30.0
Ensayo CLI directo de servicio con datos sintéticos; no atraviesa gateway/quotas. No reutilizar como endpoint ni interpretar como prueba de rate limiting.

## Actualización 0.32.0
Sin cambios a cuotas. El piloto es local y no habilita endpoints.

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


## Estado transversal 0.62.0
Studio experimental: transformaciones, distribución de pivotes, imán grupal y runner; ver 66–69. Sin cambios en el contrato de este documento; QA integral, 38 bases, aprobación artística y gates de lanzamiento pendientes. NO-GO.


## Estado del organizador — v0.62.0 (QA)
RSVP, cronograma y wishlist: núcleos PHP aislados, 49 comprobaciones aprobadas con PHP 8.4.24 y blobs cotejados. Ver [31-panel-organizador.md](31-panel-organizador.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No se modifica el contrato de este documento ni se habilita publicación, persistencia, autorización o correo. Gates pendientes; NO-GO.


## Estado vigente del organizador — v0.62.0
Autorización de propietario y composición interna del dashboard; 120 comprobaciones PHP aisladas aprobadas. Consultar el estado vigente y sus límites en [31-panel-organizador.md](31-panel-organizador.md), [10-qa-operaciones.md](10-qa-operaciones.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). Los contratos de este documento se conservan. No se habilitan rutas, DB ni SMTP. NO-GO.


## Requisito transversal vigente — PHP 8.5
PHP 8.5.x de 64 bits es obligatorio en desarrollo, QA y producción. Runner y preflight lo exigen; 10 pruebas de política aprobadas en PHP 8.4.24, evidencia histórica, no certificación 8.5. Ver [10-qa-operaciones.md](10-qa-operaciones.md), [14-hostinger.md](14-hostinger.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No cambia el contrato funcional ni acredita despliegue. NO-GO.


## Incremento: cuota independiente de cierre de sesión

Logout POST validado por origen/cookie/CSRF antes de cuota propia (120 global, 30 por IP / prefijo IPv6 /64 y 10 por digest de sesión por minuto, HMAC, namespace distinto del login). Peer proviene de IdentityPost. 429 si se agota; 503 si falla el store o revocación; no borrar cookies ni confirmar revocación en esos casos. Presupuesto separado, pero el mismo store puede saturarse o fallar; calibración y UX de reintento pendientes. AuthThrottle redacted en debug y serialización prohibida. PHP 8.4.24 E_ALL: 15 pruebas de cuota + 8 de gateway con dobles, lint de los dos componentes y hashes Git cotejados. Suite real de gateway ampliada no reejecutada; falta HTTP, DB y PHP 8.5. DT-036/043/044/048 permanecen abiertas.


## Incremento: transporte de invitado de laboratorio

GuestEventRouter de laboratorio: GET /guest-event-lab/{workspace}/{event} devuelve proyección autorizada y POST .../redeem acepta exactamente token=hex64 (70 bytes), con HTTPS/host y Origin canónicos, Fetch Metadata, sin forwarded, query, GET de canje ni redirecciones. Respuesta 204 Set-Cookie __Host-celebritte_guest_{event}, Secure/HttpOnly/Strict/Path=/, máx. 12 h; cookies de otras invitaciones/propietario no sirven. GET JSON no-store/noindex incluso para público, 404 uniforme, sin secreto en cuerpo. Cuotas HMAC por método: GET 120 global/30 IP/15 evento-IP, POST 30/10/5 por minuto, IPv6 /64; límites provisionales, falta calibrar NAT y saturación, tamaño agregado de cookies 8 KiB y UX de eliminación/canje. 41 comprobaciones PHP 8.4.24 E_ALL con backend y cuota simulados, lint y hashes exactos; no montado en entrada pública, ni navegador/servidor HTTPS/DB real. Falta panel de emisión/revocación y renderer final, entrega, observabilidad sin tokens y pruebas integrales. DT-005/006/040/048 abiertas.

## Cuota de sitemap y Remember

SitemapThrottle namespace HMAC independiente, 24 global/min y 8 IP/min, IPv6 /64 y IPv4 mapeada normalizada; aplicar antes de factory/SQL, 429 con Retry-After 60. Remember preview usa la cuota POST existente del organizador, antes de dashboard y cálculo. No añade presupuesto de correo ni permite entrega.

## Contención del lock de cuotas

El lock estable tiene ahora un presupuesto de espera monotónico de 1 s (antes 20 intentos/100 ms nominales). Se mantiene adquisición exclusiva no bloqueante con pausas de hasta 5 ms y rechazo cerrado al agotarse el plazo: no se modifica el archivo ni se autentica por fallback. El presupuesto es provisional y exige medición de latencia y saturación en FPM/Hostinger. La nueva prueba `tests/rate_limit_contention.php` requiere pcntl en QA CLI (no en runtime web), reproduce una retención de 300 ms y verifica estado intacto al agotar el lock. La prueba original de 16 procesos conserva sus presupuestos.

## Evidencia posterior en PHP 8.5

CI 49457866826 confirma 91 aserciones de cuotas, 8 permitidas/8 denegadas en 16 procesos y 9 comprobaciones de contención/fail-closed. PHP 8.5.13, FS del runner GitHub. El run global falló más adelante en una prueba de UI; no acredita carga, FPM, Hostinger ni seguridad distribuida.

## Reducción de I/O y diagnóstico concurrente

Run 49459471308 confirmó nuevamente contención bajo carga del runner: lock unavailable, y otro hijo recibió replacement not confirmed. La prueba previa podía borrar fixture mientras otros hijos seguían activos; se corrige para recolectar todos antes de evaluar/limpiar. Sólo en estrés sintético se permiten hasta cinco intentos si falla exactamente la adquisición previa a cualquier carga; nunca reintentar escrituras inciertas. El presupuesto de aplicación sigue en 1 s y no hay retry HTTP. FileRateLimitStore omite fsync/reemplazo únicamente si la transición completa (incluido last) es idéntica; persiste reloj avanzado, cargas parciales y cualquier cambio. 9/9 nuevo test determinista con reloj aislado, 9/9 contención reejecutada localmente, PHP 8.4.24; pendiente CI 8.5 y carga real.
