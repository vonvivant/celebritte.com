# 37 — Frontera privada de despacho

## 2026-12-16 — montaje privado común

`src/private-lab-runtime.php` sólo carga declaraciones fijas. `PrivateLabDispatcher` recibe factories confiables por capacidad, no nombres derivados de petición; una capacidad ausente produce 503 sin fallback. Selecciona por raíz literal, conserva URI para validación exacta del router y exige HTTPS/host/peer/stream/locale/reloj. Identity, identity_mail, oidc, organizer, admin, billing_owner, billing_webhook, publication_public, publication_guest, publication_owner, sitemap y unsubscribe se aíslan. Billing/publicación usan dispatchRestricted. OrganizerLabEntry rechaza método, cookie y origen antes de abrir DB. PrivateLabEmitter conserva emisores especializados y valida framing/headers de guest/sitemap. No se monta en index público. Ver [92](92-montaje-privado-comun.md).

## 2026-12-16 — entrega de identidad y activación segura

`IdentityMailLabEntry` valida enablement, host/HTTPS directo, método, origen, cabeceras de forwarding, ruta y entrada antes de invocar factory. Rechaza rutas con query y operaciones deshabilitadas; `IdentityMailEmitter` valida contexto y longitud/headers. Esta entrada sigue fuera de public/index.php, sin aprobación FPM/TLS/proxy. Ver [91](91-entrega-identidad.md).

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.25.0: gate previo al factory de identidad. No conectado al punto de entrada público, no desplegable.

IdentityEntry::dispatch recibe decisión booleana de activación confiable, contexto de servidor, stream, locale, reloj y factory por solicitud. rejectStatus devuelve 503 si está cerrado. En modo habilitado exige HTTPS=on, host exacto celebritte.com, rutas exactas /auth/login y /auth/logout, métodos GET/POST, peer válido y ausencia de variables de forwarding, override y encoding no admitidas. Stream inválido, locale fuera de es/en/pt o reloj no positivo producen 503. Ninguno de esos rechazos invoca factory. El factory debe devolver IdentityRouter; excepción o retorno incorrecto produce 503, sin retry ni fallback. El router real debe seguir aplicando parser, CSRF, cuota, autenticación y controles de respuesta. La frontera no lee superglobales ni emite cabeceras. No usar booleanos de cliente para activar, ni fabricar TLS; verificar framing, headers duplicados, límites y confianza del servidor antes de usar.

La entrada pública, htaccess y ReleaseLayout de 0.24.0 se conservan sin cambios tras detectar que main avanzó concurrentemente. No se sustituye la entrada ni se agrega una prueba redundante del bloqueo. El caller futuro deberá cargar explícitamente IdentityEntry y el runtime fijo, proporcionar contexto confiable y factory IdentityBootstrap::production, emitir con IdentityEmitter y terminar solicitud. Integrar sólo en laboratorio hasta aceptar infraestructura y DB; no habilitar por flag ni mezclar fixtures con runtime. No repetir mutación ante pérdida de respuesta.

Evidencia PHP 8.4.24: lint de los nuevos PHP y 23 aserciones aprobadas en php tests/identity_entry.php con dobles de IdentityRouter e IdentityWire. Prueba bloqueo previo al factory, rutas/métodos/contexto inválidos, stream/locale/reloj, despacho de cuatro combinaciones, excepción y retorno inválido. Se ejecutaron además seis escenarios HTTP de cierre con script local temporal sobre el index.php remoto exacto (SHA Git cotejado): 503 vacío, no-store, noindex y sin cookies incluso con flags de entorno y cabeceras/query. La suite versionada de cierre de 0.24.0 permanece como referencia reproducible. No se reejecutaron sus 11 escenarios completos ni las 5.277 aserciones PHP históricas. Total acumulado 5.300 aserciones PHP. Sin prueba de dispatcher habilitado real, PDO MySQL, MariaDB, TLS, FPM, Apache, navegador o Hostinger.

DT-047/055/056/061 avanzan y permanecen abiertas. Próximo: integración de frontera con factory real en laboratorio, aceptación DB y entorno, manejo terminal de errores y release revisado. No desplegar.

## Actualización 0.26.0
Sin cambios al despacho privado ni su factory. Auditoría parcial de esquema independiente y no ejecutada contra MariaDB; no usar como autorización de activación.

## Actualización 0.27.0
Sin cambios al dispatcher privado o factory. La auditoría parcial de columnas no constituye autorización de activación ni acredita MariaDB real.

## Actualización 0.28.0
Sin cambios al despacho privado y factory. Auditoría independiente, no probada contra MariaDB; no habilita autenticación.

## Actualización 0.29.0
Sin cambios al despacho privado o factory. El contrato candidato de login requiere validar privilegios efectivos y consultas reales antes de habilitar.

## Actualización 0.30.0
Sin cambios a IdentityEntry ni su factory. Laboratorio de persistencia preparado, no integra el dispatcher habilitado real.

## Actualización 0.32.0
Sin cambios al despacho privado o factory.

## Actualización 0.33.0
Meta vigente de catálogo: 50 bases premium, 12 pilotos, 0 aprobados; cifras previas históricas. Sin cambios funcionales o nuevas pruebas en este módulo; gates intactos. Ver 45.

## Actualización 0.37.0
Avance limitado al Studio offline: tarjeta y apertura experimental. Sin cambios funcionales ni nuevas pruebas de este módulo; conservar gates existentes. Ver 46.


## Actualización 0.38.0
Sin cambio funcional en este subsistema; recorrido del Studio exclusivamente local. Se mantienen los bloqueantes y las evidencias previas. Sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
Sin cambio funcional en este subsistema; demo botánica independiente, sin persistencia ni efectos productivos. Se mantienen bloqueantes y evidencias previas. QA de demo aislada, no del subsistema. Ver 47. NO-GO.


## Actualización 0.40.0
Sin cambio funcional en este subsistema; catálogo y selección tipográfica limitados al Studio. Se mantienen bloqueantes y evidencias previas. Sin aprovisionamiento de fuentes ni pruebas Chromium/PHP. Ver 48. NO-GO.


## Actualización 0.41.0
Sin cambio funcional en este subsistema; selector RGB e historial limitados al Studio local. Se mantienen bloqueantes y evidencias previas. Sin nuevas pruebas Chromium/PHP. Ver 49. NO-GO.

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
Sin cambio funcional en este subsistema; guías magnéticas limitadas al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 59. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.53.0
Sin cambio funcional en este subsistema; movimiento accesible limitado al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 60. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.54.0
Sin cambio funcional en este subsistema; selección múltiple limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 61. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.55.0
Sin cambio funcional en este subsistema; grupos y bloqueo limitados al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 62. Sin nueva prueba Chromium/PHP. NO-GO.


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


Montaje privado de publicación sandbox implementado; [contrato y pruebas](13-contrato-publicacion.md). No se cambia el gate público.
