# 11 — Decisiones y referencias

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


## Confirmadas — 2026-12-05
Marca Celebritte, celebritte.com; repositorio https://github.com/vonvivant/celebritte.com.git; reemplaza nombres anteriores. Hosting Hostinger compartido. Mercado LATAM. Cobro por evento + adicionales. Duración configurable desde admin. Publicaciones reales gratuitas configurables desde admin. Registro email, Google y Microsoft. Idiomas español, inglés, portugués. 50 plantillas totalmente editables desde el primer lanzamiento comercial. Alto SEO/GEO y meta tags, sin IA, Mercado Pago, Google Maps, calendarios, Remember mensual/semanal/personalizado, canciones, LookBook, admin precios/usuarios, /miusuario, múltiples eventos y privacidad pública/privada/por invitación, demo y edición gratuitas, seguridad máxima.

## Propuestas y pendientes
- PHP 8.5/MariaDB, Composer, React/TypeScript y SSR; comprobar hosting plan, SSH, extensiones, cron, TLS, cuotas, almacenamiento y backup.
- Essential/Premium/Exclusive propuestos; precios, monedas/países, cupos, impuestos y reembolso pendientes. No cobrar por compartir enlace. Publicación gratuita se habilita mediante configuración; default fail-closed hasta fijar política.
- Demo fixtures, preview privado; preview compartible ficticio opcional. No efectos externos.
- Público no indexable por defecto, perfil opt-in; privado ACL y contraseña opcional; invitación token individual/familiar con OTP opcional.
- MFA admin obligatorio, cliente opcional; soporte minimizado. OAuth con issuer/subject y link explícito.
- SMTP central, WhatsApp manual inicial; oficial automático sólo con costos/consentimiento aprobados. Retención/almacenamiento por definir.
- Eslogan y marca visual propuestos, verificar registro efectivo del dominio y antecedentes marcarios (similitud fonética con Cellebrite) antes de operar.
- Cumplimiento por país, privacidad, menores, contratos, moneda e impuestos con asesoría local. No certificación legal ni auditoría de aplicación.

## Referencias del diseño anterior (2026-12-05; revalidar al implementar)
- OWASP ASVS: https://owasp.org/projects/ASVS
- OWASP Cheat Sheets: https://cheatsheetseries.owasp.org/IndexASVS
- Mercado Pago Checkout Pro Orders: https://www.mercadopago.com.ar/developers/es/reference/online-payments/checkout-pro-orders/overview
- Orders: https://www.mercadopago.com.ar/developers/es/docs/checkout-pro-orders/create-order?scope=prod
- Notificaciones: https://www.mercadopago.com.ar/developers/es/docs/checkout-pro-orders/notifications
- Producción: https://www.mercadopago.com.ar/developers/es/docs/checkout-pro-orders/go-to-production?scope=prod
- Google contenido compartido: https://developers.google.com/search/docs/crawling-indexing/control-what-you-share
- SEO para desarrolladores: https://developers.google.com/search/docs/fundamentals/get-started-developers
- Canonical: https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls
- Argentina AAIP: https://www.argentina.gob.ar/aaip/datospersonales/derechos
- Ley 25.326: https://www.argentina.gob.ar/normativa/nacional/64790/actualizacion

Las decisiones aquí prevalecen sobre propuestas previas. No se verificaron capacidades del hosting, mercado de pagos ni registro del dominio en esta migración.

## Actualización 0.4.0
Decisiones técnicas provisionales: slug ASCII 3–30, tokens hex minúscula de 64 caracteres (32 bytes aleatorios), digest SHA-256 binario, Argon2id inicial 64 MiB/3/1, IDs BINARY(16) aleatorios y fechas UTC. Calibrar, revisar política email normalizado y rutas, probar MariaDB antes de aceptar. Sin cambios a las nueve decisiones de negocio.

## Actualización 0.5.0
Decisiones provisionales 0.5.0: formato JSON externo de cinco campos, archivo sin permisos grupo/otros (0600 recomendado) fuera de webroot y repo, host localhost/127.0.0.1 únicamente; verificar si Hostinger exige host remoto y diseñar TLS validado antes de ampliar. Inventario SQL 001..999 consecutivo, SHA-256 de bytes exactos y ledger APPLIED prefijo; DDL no se ejecuta aún. Sin cambio a decisiones confirmadas.

## Actualización 0.6.0
Decisiones provisionales: SHA-256 fijado a 001 y LF, sin parser SQL general; conexión dedicada, lock cooperativo por esquema, ledger compare-and-set desde APPLYING. Sin reparación automática ni aplicación productiva. Nuevas migraciones requieren revisión explícita. Decisiones comerciales intactas.

## Actualización 0.7.0
Decisiones provisionales 0.7.0: email ASCII no quoted, sin espacios, 254 bytes máximo, case-fold del mailbox completo y sin alias rewriting; revisar compatibilidad de local parts sensibles a mayúsculas, EAI/IDN y dirección de entrega antes de lanzamiento. Alta interna crea cuatro filas, sin sesión ni verificación automática. Primera política de borrador requiere propietario y email verificado, no concede colaboración ni publicación. No modificar decisiones comerciales.

## Actualización 0.8.0
Decisiones provisionales: TTL 24 h por reloj UTC de DB, token de 256 bits, digest SHA-256 binario, propósito VERIFY_EMAIL, revocación de pendientes al emitir y consumir, lock de usuario antes de mutar tokens. No permitir cambio de email hasta vincular tokens a dirección/version e invalidarlos bajo el mismo lock. El token crudo sólo es para entrega confiable, sin transporte aún. Ninguna decisión comercial cambia.

## Actualización 0.9.0
Decisiones provisionales 0.9.0: login por contraseña sólo para cuenta activa y email verificado; sesión absoluta inicial 12 horas UTC, no se renueva por lectura. Dummy hash precomputado con parámetros actuales y comparación fuera de transacción; revalidación de hash bajo lock antes de emitir. No se habilita login público ni sesiones admin. Vigencia de verificación de email se mantiene en 24 h. Sin cambios comerciales.

## Actualización 0.10.0
Decisiones provisionales 0.10.0: recuperación por contraseña sólo para usuario ACTIVE/verificado con hash local; RESET_PASSWORD tiene TTL 30 min UTC, reenvío revoca anteriores; reset consume token, cambia hash y revoca todas las sesiones, sin login automático. No modifica verificación de 24 h ni sesión de 12 h. OAuth-only y MFA requieren flujos separados. Sin cambios comerciales.

## Actualización 0.11.0
Decisiones del usuario: Open Graph y descripción/imagen individual por perfil y evento; tarjetas físicas QR y digitales con vínculo integrado; email con agregar a calendarios Google/Outlook/Apple y otros. No extra premium. Propuestas iniciales: digital 9:16/1:1 (raster objetivo 1080×1920/1080×1080), físico 90×50, 50×90, 100×150 mm nominales; imagen OG 1200×630; QR local con Endroid 6.x/GD (dependencia aún no instalada ni fijada, https://github.com/endroid/qr-code); público live inicial y privado pendiente de mecanismo autorizado. Referencia ICS RFC 5545 https://www.rfc-editor.org/rfc/rfc5545 . No cambia modelo comercial, 310 plantillas ni idiomas.

## Actualización 0.12.0
Decisiones provisionales 0.12.0: global 120/min; por IP/cuenta 15 min: login 20/8, register 8/4, reset_request y verify_issue 8/3, reset_consume y verify_consume 15/sin cuenta previa. IPv6 /64, IPv4-mapped unificado. Ventana fija, HMAC con clave independiente 32 bytes, 4096 buckets, máximo archivo 1 MiB, espera lock acotada a 100 ms nominales. Store local de un host; no Redis ni DB nuevos. Revisar carga, disponibilidad, política de abuso y calibración antes de aceptar. Sin cambios comerciales.

## Actualización 0.13.0
Decisiones provisionales: origen https://celebritte.com exacto, cookies __Host- Secure/HttpOnly/Path=/, sesión SameSite=Lax (hasta 12 h, nunca más que TTL restante), preauth Strict (10 min); CSRF HMAC ligado a tipo/binding/acción/expiry (10 min), POST y Origin obligatorio, Fetch Metadata same-origin si presente. Rechazar origen ausente; compatibilidad de navegador y flujos OAuth deben probarse. No cambia decisiones comerciales.

## Actualización 0.14.0
Decisión técnica provisional: login sólo sin cookie de sesión previa (logout primero), preauth CSRF y cuota; 204 al emitir/revocar correctamente, 403 contexto inválido, 401 credencial/eligibilidad, 429 cuota, 503 fallo. Cookie con Max-Age 43140 s y DB autoritativa; no se obtiene TTL restante exacto. Revisar UX de sesión expirada/cookie inválida, antienumeración, tiempos y logout abusivo. Sin cambios comerciales.

## Actualización 0.15.0
Decisiones provisionales: rutas exactas POST /auth/login y /auth/logout; HTTPS=on y host celebritte.com, modo directo sin proxy; Content-Type exacto URL-encoded, Content-Length canónica y máximo 8192 bytes. Campos literales permitidos email/password/csrf o csrf; rechazar forwarding y override. Compatibilidad Hostinger/proxy y navegador real pendiente; no relajar silenciosamente. Sin cambios comerciales.

## Actualización 0.16.0
Decisiones 0.16.0: respuesta interna vacía, lista de pares header para conservar Set-Cookie separados; 204 sin Content-Length (RFC 9110), otros status con longitud 0, 405 Allow POST. CSP default-src none/frame-ancestors none/base-uri none y no-store/noindex/no-referrer/nosniff. Leer 8193 bytes como máximo en stream bloqueante confiable. Status internos, incluido 401, requieren mapeo final y UX HTTP antes de exposición. Sin cambios comerciales.

## Actualización 0.17.0
Decisiones provisionales 0.17.0: formularios HTML sin JS/CSS externo, ES/EN/PT seleccionados por caller confiable; rutas GET /auth/login y /auth/logout compartidas con POST, sin query/body declarado. Origin ausente o canónico, Fetch-Site ausente/none/same-origin. Nueva cookie preauth cada render de login, TTL 600 s; no login con cookie de sesión previa. Logout GET sólo formulario, POST revoca. Revisar experiencia de navegación externa, prefetch y múltiples pestañas antes de publicar. Sin cambios de producto.

## Actualización 0.18.0
0.18.0: rutas compartidas GET/POST y Allow GET, POST; lectura de 1 byte en GET; status 401 interno mapeado a 400 de formulario para no emitir 401 sin challenge. Emisor rechaza buffers activos y headers preexistentes; configurar expose_php=0 y output_buffering=0 en laboratorio. Requiere validar compatibilidad en hosting y UX. No cambia producto.

## Actualización 0.19.0
Requisito del usuario: mini panel por evento, confirmaciones/mensajes/deseos y notificaciones por email al organizador, cronograma editable, goals de invitados/recaudación y costo/valor de tarjeta de casamiento sin pagos, wishlist. Decisiones provisionales: privado por defecto, importe por tarjeta y cantidad de unidades, progreso declarado manualmente, asistencia calculada por personas confirmadas incluyendo acompañantes, wishlist separada de deseos escritos. Diferenciar costo de impresión de valor de referencia; no generar obligaciones. Ver 31.

## Actualización 0.20.0
0.20.0: layout privado canónico fijo, csrf.hex y quota.hex con 64 hex minúscula+LF, dummy.hash Argon2id actual+LF, quotas/ preaprovisionado, directorios 0700 y archivos 0400/0600; dueño consistente, nlink=1. Claves distintas no cero, entropía generada fuera de request. Factory PDO dedicado y assemble explícito para lab, sin fallback. No autoload ni ruta pública. Decisiones técnicas provisionales pendientes de aceptación hosting.

## Actualización 0.21.0
0.21.0: carga explícita fija de 16 archivos, no autoload por nombre ni Composer requerido para identidad actual; usar require_once desde código confiable. Protege grafo de router en var_dump/serialize; no garantizar redacción independiente de todos los objetos. Factory production no sustituye PDO por dobles. Sin cambios comerciales.

## Actualización 0.22.0
0.22.0: fixture CLI/cli-server sólo loopback, directorio privado efímero 0700, raíz web vacía, sesiones de prueba en digest hex de archivo y ejecución secuencial. Harness Python estándar administra puerto local, proceso y limpieza; no usar -O. Host/origen/método/URI/cookies/cuerpo reales de HTTP; HTTPS se sintetiza exclusivamente en lab. No incorporar fixture a producción.

## Actualización 0.23.0
0.23.0: instalación nueva únicamente mediante CLI explícito, padre privado existente 0700, destino inexistente y basename ASCII permitido; mkdir y archivos exclusivos, umask 077 restaurada, fsync de archivo y validación runtime. Fallo incompleto se conserva offline sin borrar ni reintentar. No rotación ni recuperación automática. Sin cambios comerciales.

## Actualización 0.24.0
0.24.0: no habilitar por env, cookie, query o header; el punto de entrada no carga runtime. Raíz pública exacta de dos archivos para release bloqueado, app/public o copia disjunta. Verificador sólo lectura y comparación SHA-256 con fuente confiable; no es firma, attestación ni autorización. Apache 2.4 candidata. No cambios de producto.

## Actualización 0.25.0
0.25.0: gate privado con booleano de confianza y factory por solicitud, no conectado al index. Se conserva exactamente entrada pública, htaccess e inventario 0.24.0 tras detectar avance concurrente en main. No activación por entorno o solicitud.

## Actualización 0.26.0
0.26.0: contrato parcial explícito de topología en código, separado de ejecutor y runtime; no comparar nombres de constraints generados, sí columnas ordenadas y tipo primaria/única; exigir FK locales sin cascada. Ledger InnoDB sin exigir collation de tabla porque DDL hereda default. No aprobar por metadatos parciales ni asumir equivalencias entre versiones. No cambios comerciales.

## Actualización 0.27.0
0.27.0: comparar metadatos de columnas con representación MariaDB esperada, sin normalización permisiva (excepto NULL nullable), collation de state del ledger heredada de tabla, seis índices no únicos por columnas ordenadas sin nombres específicos. Rechazar extras y diferencias conservadoramente; revisar formatos e índices implícitos en motor real. No cambios comerciales.

## Actualización 0.28.0
0.28.0: aceptar únicamente CHECK expires_at > created_at con quoting opcional y paréntesis exteriores; no normalizar SQL arbitrario. Exigir un único ledger APPLIED de 001 con hash fijado y timestamps datetime(6) válidos, fin no anterior a inicio. No asumir equivalencia de metadatos o enforcement sin motor real.

## Actualización 0.29.0
0.29.0: contrato candidato por tabla para login/logout, users SELECT, sessions SELECT/INSERT/UPDATE; no es contrato de mínimo privilegio por columna ni de registro/verify/reset. Cuenta de auditoría separada del login en mismo esquema; parser restrictivo de SHOW GRANTS sin normalizar formatos desconocidos. Aceptar USAGE sin opciones o con representación nativa de verificador de contraseña; no imprimirlo. Verificar representaciones, roles y operación real antes de aceptar.

## Actualización 0.30.0
0.30.0: laboratorio opt-in de dos etapas, nombre celebritte_lab_ seguido de 16 hex minúsculos y flag --disposable; cuenta migradora separada, fixture y login distintos, esquema vacío antes de migrar y aplicación sin filas antes de ensayo. No borrar ni limpiar automáticamente; conservar filas y estados para inspección. Validar aislamiento real independientemente.

## Actualización 0.31.0
0.31.0: anticipar catálogo y demo local sin esperar MariaDB; 12 composiciones originales CSS, datos ficticios y fuentes del sistema sin assets remotos. No contar pilotos como aprobados ni variantes cromáticas como diseños nuevos. Prototipo HTML/CSS/JS nativo fuera de public/, no reemplaza decisión React/TS/SSR productiva. Manifest distingue meta, piloto y aprobado; hito 40 posterior.

## Actualización 0.32.0
Se establece benchmark Greenery Premium, Salvia, Esencia, Pasaporte, Magnolia. No se pudo inspeccionar visualmente la demo en vivo con el acceso actual; fichas comerciales sí recuperadas. Prioridad calidad sobre cantidad. Umbral artístico propuesto 27/30 sin criterio <4, revisión humana obligatoria y no certificada. Ver 44.

## Actualización 0.33.0
Decisión explícita del usuario: reducir 310 a 50 y superar ejemplos; distribución creativa propuesta, conservar 12 pilotos sin aprobación. Gate 95/100 propuesto, pendiente revisión humana. Ver 45.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. La apertura por botón nativo y foco en título son decisiones de prototipo, no diseño final.


## Actualización 0.38.0
Se mantiene decisión de tres niveles y movimiento configurable; sin aprobación artística. Se conserva la tarjeta de 0.37.0. Transiciones de Studio locales; sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
Conserva 50 diseños, tres niveles, gate 27/30 y revisión humana. Ver 47. QA de demo aislada, no del subsistema productivo. NO-GO.


## Actualización 0.40.0
Pedido vigente: todas las familias abiertas del snapshot Fontsource, más fallback local; no distribuir fuentes propietarias. Ver 48. No se descargaron paquetes ni se ejecutaron pruebas de navegador/PHP. NO-GO.


## Actualización 0.41.0
Decisión del usuario: paleta RGB siempre y 30 colores recientes. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Encuadres discretos y foto visible por defecto en tarjeta son decisiones de prototipo.


## Actualización 0.43.0
Decisión del usuario: rueda cromática estilo Adobe, no sliders. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
Se conserva decisión de rueda cromática sin sliders y tres niveles. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Decisión experimental: láminas vectoriales en flujo normal, escala y opacidad discretas; se preserva el atlas de la versión concurrente 0.44.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. Decisión experimental: siete nuevas escenas SVG en flujo normal, colores temáticos y controles discretos existentes; no equivalen a ilustraciones finales.


## Actualización 0.47.0
Se conserva rueda cromática y tres niveles. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Se eligió granularidad de hijo raíz (grupo/trazo); no todos los pétalos/nodos internos. Transformación alrededor de caja del objeto. Sin arrastre libre ni animación por objeto de estas once láminas.


## Actualización 0.49.0
Decisión: modo explícito de edición, conserva rueda y tres niveles. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Escala uniforme y giro con Shift a 15°; inspector numérico alternativo. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
Se conserva rueda cromática y tres densidades; escala uniforme. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
Tolerancia de seis píxeles CSS; ajuste opcional. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Umbral de tres píxeles CSS, paso local 1/10; imán omitido por teclado. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
Se incorpora panel plano de capas visibles; agrupación persistente pendiente. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
Grupos planos y bloqueo geométrico, no bloqueo total ni jerarquía. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Grupos reutilizables y arrastre múltiple sin imán grupal. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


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

## Decisión técnica: QR local y sitemap acotado

Se reemplaza la propuesta Endroid 6.x/GD por encoder PHP/zlib de alcance limitado a URLs públicas canónicas de Celebritte (28–134 bytes, Model 2 ECC M, versiones 3–8). Validado con referencia independiente y decoder local; dependencias externas sólo en QA. No cambia precio, formatos ni obligación de autorización. Sitemap se limita inicialmente a 500 candidatos por documento con fallo cerrado; no se monta ni se cambia política global. Se conserva objetivo editorial 1.000, de las cuales 740 están asignadas y 260 requieren planificación editorial.

## Decisiones incrementales

Índice SEO fijo por 256 rangos del primer byte de ID, sin cálculo de ocupación; presupuesto conservador por shard y fallo cerrado. Se conserva render original para clientes de laboratorio. Remember usa calendario gregoriano civil e IANA: fechas mensuales inexistentes y horas silenciosas se omiten, no se desplazan; hora repetida requiere política explícita; días son civiles y horas transcurridas. Preview no autoriza entrega; no se persisten reglas. Estas son decisiones de implementación conservadoras hasta revisión de UX/comercial.

## Decisiones de planificación Remember — laboratorio

Instantes UTC autoritativos con zona civil IANA, sin interpretar fechas decorativas. Reglas de planificación no contienen direcciones; consentimiento de propietario separado. Límites de revisión reservan último paso para eliminación/revocación. Ledger conserva identidad por ámbito/regla/ordinal aunque cambie versión o destinatario, sin backfill más allá de 15 min: evita rematerializar una ocurrencia, pero puede omitir avisos tras indisponibilidad. No confundir registro con entrega ni prometer exactamente una vez. Estas políticas conservadoras deben revisarse antes del lanzamiento. Ver [83](83-remember-persistencia.md).

## Decisiones de entrega Remember — laboratorio

Sólo propietario con consentimiento específico y publicación vigente; no se envían borradores. Revisión de publicación nueva invalida ocurrencias anteriores; cambio de ancla posterior al instante debido invalida incluso retorno a la fecha previa. El margen de 50 s reduce ventana útil de 900 a 850 s antes de comenzar transporte; retry sólo de fallo conocido y dentro de ventana. Aceptación SMTP no equivale a entrega. Cursor compartido por merchant/environment entre modos plan y send, una entrega por evento/pasada, pausa por cuota y presupuesto blando entre eventos, abortar ante operación incierta. Políticas conservadoras de laboratorio, requieren calibración/aceptación comercial.

## Decisiones — preferencias globales de correo

La baja afecta avisos opcionales de ambos workers para el email canónico en una DB de despliegue. No afecta cuenta ni comunicaciones esenciales de identidad. Motivos con precedencia operador < unsubscribe < hard_bounce < complaint; sólo bloqueo operativo liberable mediante CAS, avisos anteriores al cambio no recuperados. Capacidad de revocación reusable hasta 90 días, sin token plano persistido, GET sin efecto. Política conservadora de re-suscripción y retención pendiente de aceptación. No confundir POST de confirmación web con RFC 8058. [85](85-correo-supresion-baja.md).

## Decisiones — tarjeta publicada y postal artística

No duplicar ilustraciones en PHP ni sustituir las cinco tarjetas SSR anteriores: ofrecer vistas artísticas separadas con renderer común y modelo publicado mínimo. La tarjeta digital es responsive, no formato raster fijo. La postal 100 × 150 mm conserva arte dentro de su área y QR en blanco separado de 30 mm; ante desbordamiento rechazar impresión de la postal en vez de truncar texto. Tipografías de biblioteca no embebidas; fallback conocido. No afirmar certificación de PDF/impresora ni calidad comercial. [86](86-tarjetas-arte-publicado.md).

## Decisiones — exportación y privado

Elegir Chromium offline como primer exportador verificable de operador sin introducir procesos de navegador en el hosting compartido. Fijar hojas 540 CSS px de ancho y raster 2× para digital; postal nominal 100×150 mm y alrededor de 300 dpi. Reusar el renderer de web para evitar deriva. El arte privado sólo web por ahora: no QR canónico público, bearer ni descarga privada. Mantener versión 0.62.0 y gates.

Ver [87](87-exportacion-arte-y-tarjeta-privada.md).
