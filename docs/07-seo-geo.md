# 07 — SEO/GEO, CMS y meta tags

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


GEO es visibilidad en resultados generativos de buscadores, no incorporación de IA a Celebritte. Contenido original, revisión humana, fuentes verificables, estructura semántica y enlaces naturales; sin prometer rankings. Meta 1.000 páginas útiles; no páginas delgadas. Mercado LATAM, ES/EN/PT obligatorios al lanzamiento; la cifra de 1.000 es objetivo editorial, no 3.000 páginas por simple traducción.

| Grupo | Objetivo |
|---|---:|
| Fichas de plantillas | 50 |
| Tipos de eventos | 60 |
| Estilos y temáticas | 80 |
| Funcionalidades | 50 |
| Ciudades y regiones | 100 |
| Guías de organización | 150 |
| Protocolo y vestimenta | 60 |
| Música para eventos | 50 |
| Ideas para invitaciones | 60 |
| Preguntas frecuentes desarrolladas | 50 |
| Comparativas y alternativas | 30 |
| **Subtotal asignado** | **740** |
| Pendiente de asignación editorial | 260 |
| **Objetivo total** | **1000** |

Ejemplos /plantillas/botanicas, /plantillas/{slug}, /eventos/casamientos, /eventos/15-anos, /guias/como-confirmar-asistencia, /estilos/old-money, /funciones/recordatorios, /argentina/buenos-aires/invitaciones-digitales sólo con valor local. Sin oficinas inventadas, investigar intención y solapamientos, fusionar equivalentes. ES/EN/PT con rutas propuestas por locale y hreflang recíproco sólo traducciones reales. Ver 15.

## Técnico
SSR HTML indexable, URLs normalizadas, enlaces internos rastreables, HTTP correcto, 301 sin cadenas, 404/410, canonical absoluto, robots meta por estado, robots.txt, sitemap index por grupo/idioma, lastmod real, sitemap imagen/video si útil. Meta title/description editables y únicos, viewport, OG title/description/image/url/type/locale, twitter:card/title/description/image, alt, lang, hreflang, favicon. Meta keywords no estrategia de ranking. JSON-LD fiel al visible: Organization, WebSite, BreadcrumbList, Product/Offer cuando corresponda con precio real, Article para guías, Event sólo evento público real elegible, nunca demo/privado. Sin reviews inventadas. Validar rich results sin garantía de presentación.
CWV p75 LCP <=2.5s, INP <=200ms, CLS <=0.1; laboratorio antes de tráfico y campo después. Subset fuentes, lazyload bajo fold, AVIF/WebP responsive, limitar JS/animaciones; texto esencial sin JS. Search Console, Bing Webmaster Tools, IndexNow para cambios públicos (no garantía), monitor de sitemaps/errores. llms.txt opcional informativo, no estándar obligatorio ni garantía GEO.

## Privacidad
Sitemap/IndexNow/JSON-LD/OG/perfil excluyen borradores, invitados, tokens y privados. Evento público sólo indexable si publicado, derecho vigente, opt-in y política. Noindex en públicos excluidos y preview; autorización real, no-store y X-Robots-Tag para privados, OG genérico sin PII. Cambio privacidad revoca, purga caché y gestiona retirada; no garantiza desindexación inmediata. Noindex/robots no son acceso.
Integrar Policy::mayIndex en sitemap/robots y reglas OG. Validar URLs de entrada y host canónico desde config, no header Host arbitrario.

## CMS
Roles editor/revisor/publicador; borrador/revisión/programado/publicado/retirado; historial, preview, checklist, alertas duplicados, meta tags faltantes, enlaces rotos, canonical y traducciones. CTA demo/editor, métricas agregadas. Publicación por lotes revisados, no generar ciudades/keywords masivamente sin valor. Priorizar catálogo y landings transaccionales y guías útiles; investigar demanda y regionalismos (casamiento/boda/matrimonio, tarjeta/invitación/participación, evento/fiesta). Estado: CMS, páginas y meta tags no implementados.

## Actualización 0.4.0
ProfileSlug reserva es/en/pt, rutas SEO y de sistema. Ampliar reservas al implementar router y CMS; slugs dinámicos no pueden colisionar con nuevas rutas. Sin HTML/OG/sitemap implementados; mantener indexación deshabilitada por defecto.

## Actualización 0.5.0
Sin nuevas páginas ni meta tags implementados. La configuración privada debe estar fuera del directorio público y de cualquier artefacto SEO. Probe y planificador son CLI y jamás endpoints indexables. Gate de privacidad y contenido diferenciado intacto.

## Actualización 0.6.0
Sin nuevas páginas o meta tags implementados. Scripts, ledger y errores SQL jamás se exponen públicamente. Se mantienen SEO/GEO y privacidad.

## Actualización 0.7.0
Alta crea perfil con public_opt_in=0, sin ruta pública. No incluir emails/IDs privados, cuentas sin verificar ni borradores en indexación, metadata o sitemap. Sin nuevas páginas, meta tags o CMS implementados; objetivo editorial permanece.

## Actualización 0.8.0
Futuras rutas de verificación: no indexar, Cache-Control no-store, Referrer-Policy no-referrer, sin analytics ni metadatos con tokens. No GET mutante; token nunca en sitemap. Sin SEO/CMS nuevo.

## Actualización 0.9.0
Sesiones y futuros endpoints de login/logout no se indexarán; no incluir bearer en URL, analítica, OG ni sitemap. Sin nuevas páginas ni meta tags implementados.

## Actualización 0.10.0
Futuro flujo de recuperación no indexable, sin bearer en metadata, analítica, sitemap, logs o referrer. No consumir por GET/preview. No se añadieron rutas SEO ni páginas.

## Actualización 0.11.0
ShareMetadata implementa HTML de título, description, canonical, robots, OG title/description/url/type/site_name/locale/image/alt/width/height, Twitter Card y title/description/image/alt. Profile exige activo/verificado+public_opt_in; evento exige live PUBLIC. Indexación independiente: Policy::mayIndex sólo para robots de evento; no confundir compartir con indexar. Si privado/no elegible, head genérico, canonical de origen, no imagen personalizada, no slug/token/dato privado. Image ID aprobado de recurso/revisión produce ruta canónica propia con dimensiones declaradas 1200×630; falta media gateway, validación real de tamaño y fallback de imagen de marca. SSR HTML head antes de JS; ruta y CMS/controles editoriales/preview real en plataformas pendientes. Cache externa puede conservar previews; documentar invalidación. No hay páginas SEO nuevas. Ver 23.

## Actualización 0.12.0
El gate cubre identidad, no páginas públicas, crawlers ni endpoints de meta tags/ICS. No aplicar un límite de login indiscriminadamente a Google o previews sociales. Proteger futuros medios/render/exportaciones con cuotas específicas y autorización; no incluir datos HMAC o estado en metadata, sitemap, analytics o HTML. Sin cambios a ShareMetadata.

## Actualización 0.13.0
Formularios de identidad y páginas con tokens CSRF deben ser no-store y noindex según contrato, sin credenciales en URL, OG, sitemap, analytics ni logs. El helper no modifica ShareMetadata, no emite cabeceras HTTP ni afecta crawlers públicos.

## Actualización 0.14.0
Login/logout futuros requieren no-store y noindex según contexto; no publicar cookies ni CSRF en URLs, metadatos, caches, analytics o sitemap. Sin cambios a ShareMetadata, tarjetas o SEO.

## Actualización 0.15.0
Rutas de identidad preparadas excluyen query strings y no deben indexarse ni almacenar datos en caches/logs/analytics. No hay páginas públicas, meta tags nuevos ni respuestas HTTP emitidas; SSR/SEO siguen pendientes.

## Actualización 0.16.0
IdentityResponse incluye X-Robots-Tag noindex,nofollow y Cache-Control no-store para respuestas de identidad; no afecta ShareMetadata, sitemaps ni catálogo. No exponer CSRF, cookies, credenciales o rutas privadas en previews ni analytics. Sin nuevas páginas.

## Actualización 0.17.0
Formularios de identidad incluyen no-store, X-Robots-Tag noindex,nofollow y no-referrer. Nunca indexar ni compartir tokens/cookies/formularios, ni incluirlos en sitemap/OG. Sin cambios a metadata individual ni contenido SEO.

## Actualización 0.18.0
Router conserva cabeceras defensivas de los descriptores de identidad; no incorpora páginas SEO, meta tags nuevos ni sitemap. No exponer rutas o fixtures de autenticación en indexación.

## Actualización 0.19.0
Panel y RSVP, bandeja, metas privadas, invitados y notificaciones fuera de sitemap/OG/indexación/caches. Sólo agenda y wishlist expresamente visibles en revisión pública, deseos aprobados si opt-in y sin datos privados. Los goals económicos serán privados por defecto. No páginas nuevas en este incremento.

## Actualización 0.20.0
Configuración privada y archivos de cuotas fuera de raíces públicas/aplicación; no exponer por rutas, sitemaps, previews, errores ni logs. Sin cambios en ShareMetadata o páginas SEO.

## Actualización 0.21.0
Sin cambios a SEO, OG o sitemap. El cargador y configuración de identidad no son rutas públicas; preservar no-store/noindex en autenticación y exclusión de secretos y panel privado.

## Actualización 0.22.0
Smoke verifica Cache-Control no-store en todas las respuestas de identidad ensayadas; no acredita caché de proxy o buscador. Sin cambios a OG, sitemap o páginas SEO. Nunca publicar fixtures.

## Actualización 0.23.0
Los archivos generados y scripts deben permanecer fuera de webroot; no incluir en sitemap, metadata, previews, logs ni rutas públicas. Sin cambios a SEO o ShareMetadata.

## Actualización 0.24.0
Respuesta 503 con no-store y X-Robots-Tag noindex,nofollow; sin contenido comercial, metadatos ni sitemap nuevos. No publicar este bloqueo como landing definitiva ni asumir que noindex sustituye autorización. Sin despliegue.

## Actualización 0.25.0
Conservar noindex/no-store de mantenimiento. Sin páginas SEO nuevas, panel y secretos no indexables.

## Actualización 0.26.0
Sin cambios a SEO, metadatos o sitemap. No exponer auditor, configuración o errores de esquema por HTTP.

## Actualización 0.27.0
Se verifica default 0 de opt-in de perfil/evento en contrato de columnas; no acredita aplicación de Policy ni indexación segura. No se agregan páginas ni sitemap.

## Actualización 0.28.0
Sin cambios de SEO, metadata o sitemap. Auditor y detalles de ledger deben mantenerse fuera de rutas públicas.

## Actualización 0.29.0
Sin cambios SEO, metadata o sitemap. No exponer scripts de auditoría ni metadatos/grants mediante HTTP.

## Actualización 0.30.0
Sin cambios a SEO o sitemap. Scripts y fixtures de laboratorio fuera de webroot; dominio de correo sintético example.invalid no debe publicarse.

## Actualización 0.31.0
Los 12 pilotos no generan páginas públicas ni fichas SEO; no indexar fixtures. Inventario de familias y slugs sirve para futura estrategia 310 fichas originales, canonical, OG, previews y traducciones revisadas. Mantener SSR y contenido diferencial como gate, no generar landings delgadas.

## Actualización 0.32.0
Mantener fichas SEO/GEO originales sólo para diseños con identidad propia y contenido real, capturas revisadas y ES/EN/PT; no publicar 310 fichas de baja calidad ni indexar pilotos.

## Actualización 0.33.0
Meta 50 fichas de plantilla originales, no 310; mantener objetivo general de páginas útiles separado. No indexar pilotos.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. No indexar vistas ficticias.


## Actualización 0.38.0
Sin nuevas páginas ni indexación; contenido legible sin observar scroll. Se conserva la tarjeta de 0.37.0. Transiciones de Studio locales; sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
No indexar demos ficticias ni publicarlas como producto. Ver 47. QA de demo aislada, no del subsistema productivo. NO-GO.


## Actualización 0.40.0
Sin nuevas páginas indexables; evaluar fuentes, CLS, caché y rendimiento antes de publicar. Ver 48. No se descargaron paquetes ni se ejecutaron pruebas de navegador/PHP. NO-GO.


## Actualización 0.41.0
Sin efecto en indexación. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. No indexar previews ni imágenes privadas.


## Actualización 0.43.0
Sin nuevas páginas ni indexación. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
Sin nuevas páginas indexables. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. No indexar pilotos ni atribuir calidad comercial sin revisión.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. No indexar pilotos ni atribuir calidad comercial sin revisión.


## Actualización 0.47.0
Sin cambio de indexación. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. No indexar pilotos.


## Actualización 0.49.0
Sin cambio de indexación. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Sin cambio de indexación. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
Sin cambio de indexación. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
Sin cambio de indexación. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Sin cambio de indexación. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
Sin cambio de indexación. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
Sin cambio de indexación. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Sin cambio de indexación. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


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


## SSR público por slug (laboratorio)

GET /public-event-lab/{perfil}/{evento} resuelve slugs, propietario activo/verificado, derecho vigente, visibilidad PUBLIC, puntero y payload dentro del mismo snapshot. Perfil público opt-in sigue independiente de la visibilidad del evento; privados/no live devuelven 404 y no se resuelve cookie. Cuota por IP/global y hash de ruta antes de SQL. HTML semántico sin JavaScript, paleta validada, texto escapado y PNG normalizado; enlace a vista interactiva con arte completo y RSVP. Metadata ShareMetadata con canonical de contrato /perfil/evento, título/description OG/Twitter, sin imagen social hasta contar con asset aprobado. Sandbox siempre noindex/no-store, CSP sin scripts, canonical definitivo todavía no montado. 12 comprobaciones PHP 8.4.24 E_ALL del renderer con doble de metadata aprobadas y lint; SHA Git local 9aed67e9013d2b7fce9fc65656a00c942d3ca595. Suite real de metadata/SSR y rutas SQL nuevas preparadas, sin ejecutar. Pendiente fidelidad artística SSR, aceptación MariaDB/HTTP, rutas definitivas, sitemap y CMS. No se activa producción ni se cierra deuda.

## Sitemap de eventos: implementación de laboratorio

`PublicSitemap::render` recibe únicamente snapshots de servidor y aplica `Policy::mayIndex` antes de procesar los slugs. XML determinista, orden lexicográfico, sin datos personales, IDs internos, tokens, fechas lastmod inventadas ni alternates ficticios. `PdoPublicSitemap::render` sólo habilita URLs si entorno production y política global explícita; en sandbox o apagado devuelve vacío sin consulta. Selecciona propietarios activos/verificados, membresía OWNER activa, eventos PUBLIC/PUBLISHED con opt-in y puntero de publicación; revalida derecho y revisión con el snapshot compartido y vuelve a comprobar caducidad con reloj DB final. Máximo 500 candidatos, exceso/duplicado/error/commit incierto rechazan documento completo. 517 checks puros y 18 con PDO doble aprobados; no se prueba SQL real. La validación de integridad del payload se implementó posteriormente: PdoPublishedRevision comparte ámbito, versión de esquema, límite 2 MiB, SHA-256 y validación/proyección Studio con el lector público. El sitemap limita 32 MiB acumulados y falla cerrado si hay corrupción o exceso; no emite resultados parciales ni payload. Regresión store ampliada a 25 checks con PDO doble y validador real. Faltan concordancia SSR HTTP real, escalado mediante sitemap index/segmentación, rutas públicas definitivas, CMS y retirada/monitorización real. No se crea ni sirve sitemap.xml público.

## Incremento — sitemap index y particiones

SitemapIndex enumera los 256 prefijos hexadecimales de un byte de ID binario (00–ff), incluso particiones vacías, sin consultar eventos para el índice. Cada shard usa rango binario inclusivo y valida que las filas pertenecen al prefijo; límite 500 candidatos, 32 MiB acumulados de revisión, sin salida parcial si se excede. El router acepta GET exacto de /sitemap.xml y /sitemap-events-xx.xml, sin query; no-store, MIME XML, cuota global 24/min e IP 8/min, Retry-After 60 ante 429. Sandbox/política apagada dan índice y shards vacíos. No confundir capacidad teórica de particiones con volumen certificado; concentración de IDs puede saturar un shard. Pendientes EXPLAIN, cardinalidad real, estrategia de partición adicional, montaje, crawler y aceptación SSR/CMS.

## Tarjetas artísticas y SEO

Nuevos enlaces de laboratorio desde SSR /public-event-lab/{perfil}/{evento}: card/artwork y card/artwork-print. No-index/no-store, origen canónico fijo aún inactivo y QR sólo para PUBLIC vigente. No añadir variantes de tarjeta al sitemap ni indexar copias como páginas de contenido. No modificar política SEO ni URL canónica. [86](86-tarjetas-arte-publicado.md).

## Nuevas variantes

artwork-portrait y artwork-square heredan noindex/no-store y no son entradas de sitemap. La tarjeta privada de invitado no tiene canonical público ni QR, y no se enlaza desde vistas públicas. No cambian las reglas de indexación del evento.

Ver [87](87-exportacion-arte-y-tarjeta-privada.md).
