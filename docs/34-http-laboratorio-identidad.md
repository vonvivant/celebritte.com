# 34 — Recorrido HTTP de laboratorio de identidad

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.22.0: prueba de red local reproducible del bootstrap y emisor reales. TLS y persistencia de cuentas/sesiones son simulados. Sin front controller público, MariaDB ni despliegue.

## Ejecución

Desde el repositorio, ejecutar python3 tests/identity_bootstrap_http.py con Python 3 estándar (sin -O), PHP CLI con Argon2id y disponibilidad de sockets loopback. No requiere librerías Python adicionales. Ejecutar por separado de scripts/test.sh: la suite HTTP necesita iniciar un proceso local y no debe ejecutarse implícitamente en un hosting. Para regresiones CLI: php tests/identity_bootstrap.php y php tests/identity_config.php.

El harness crea un directorio temporal 0700, inicializa exclusivamente fixtures nuevos mediante tests/fixtures/identity_http_lab.php init, provisiona claves CSPRNG y hashes sintéticos, y abre PHP -S ligado a 127.0.0.1 en puerto efímero con raíz web vacía. Desactiva workers adicionales mediante entorno, display_errors, expose_php y output_buffering. Usa timeouts, termina el proceso en finally y elimina los archivos temporales. No hay tráfico hacia Internet. Puede fallar si el puerto se ocupa entre la selección y el arranque; repetir la prueba local desde cero es seguro. No usar Python optimizado porque omite asserts.

## Alcance y aislamiento

El fixture exige CELEBRITTE_HTTP_LAB, directorio canónico privado, CLI para init o cli-server desde loopback con DOCUMENT_ROOT exacto. No copiar fixtures, hashes o secretos de prueba a webroot ni ejecutar servidor en dirección pública. El cliente realiza solicitudes HTTP reales al servidor local con Host celebritte.com; el fixture marca HTTPS=on únicamente para probar el contrato directo sin TLS. URI, método, Host, Origin, cookie, peer y cuerpo provienen de la solicitud de red local. Nunca aplicar esa sustitución de HTTPS en runtime. Cliente reenvía manualmente cookies Secure sobre loopback; no acredita aceptación, expiración o SameSite en navegador.

El fixture carga el runtime fijo y IdentityConfig, usa IdentityBootstrap::assemble y IdentityEmitter. Sólo el store de cuenta/sesión es ficticio: cuenta sintética, hash de prueba y un digest hex persistido en archivo entre requests secuenciales. No ofrece transacciones, TTL, múltiples sesiones, concurrencia, permisos ni persistencia de producción. No utilizarlo como fallback a PDO. El archivo de cuotas sí lo gestiona FileRateLimitStore real. El test altera y restaura deliberadamente su estado corrupto exclusivamente en el directorio temporal; en runtime no se debe reparar/resetear automáticamente.

## Evidencia

PHP 8.4.24 local. Lint del fixture PHP y del comentario actualizado de IdentityForm. El smoke pasó 13 escenarios HTTP, ejecutados dos veces y contabilizados una vez:
1. Host no canónico: 403.
2. Ruta con query no permitida: 404.
3. Método PUT: 405, Allow GET, POST.
4. GET login: 200, cookie preauth y formulario con CSRF, sin revelar binding.
5. POST con CSRF incorrecto: 403.
6. POST con Origin incorrecto: 403.
7. POST con cookie duplicada: 403.
8. Cuotas corruptas: 503, sin sesión ni reparación.
9. Contraseña incorrecta: 400, cuota persistida, sin sesión.
10. Login válido: 204, dos cookies independientes, digest persistido coincide con SHA-256 del bearer.
11. GET logout: 200, no revoca ni revela bearer.
12. POST logout con CSRF incorrecto: 403, sesión permanece.
13. POST logout válido: 204, digest eliminado y dos cookies de limpieza.

Todos los escenarios comprueban Cache-Control no-store; los 204 carecen de cuerpo y Content-Length, y los errores no tienen cookies. Se verificó que las solicitudes inválidas no modifican cuotas ni sesión, y que el estado de cuotas no contiene email crudo. Se reejecutaron 23 aserciones de bootstrap y 50 de configuración, 73 aprobadas. Total histórico PHP 5.216 aserciones, sin sumar regresiones o escenarios HTTP como nuevas aserciones PHP; 5.143 no reejecutadas. Los 13 escenarios se contabilizan aparte. Hashes de archivos probados cotejados con el árbol candidato.

## Pendientes

Aprovisionamiento offline de producción, front controller cerrado por defecto, PDO MySQL/MariaDB real y pruebas transaccionales, verificación de TLS/Host/peer, FPM/Hostinger, framing y headers ambiguos, navegador y UX, carga y concurrencia. La prueba no acredita autenticación de producción ni autorización de evento. Mantener DT-043/044/047/051/053/055/056/060/061 y demás bloqueantes abiertos. No desplegar.

## Actualización 0.23.0
13 escenarios HTTP reejecutados en PHP 8.4.24, sin TLS real ni persistencia de producción. Fixture conserva init propio y no invoca instalador de producción; el nuevo CLI se probó por separado en destino temporal. Ver 35.

## Actualización 0.24.0
Sin cambios al fixture de login/logout ni reejecución de sus 13 escenarios. Nueva prueba separada tests/locked_entry_http.py comprueba 11 escenarios del bloqueo con el servidor integrado PHP, sin simular una autenticación ni TLS.

## Actualización 0.25.0
Seis escenarios de regresión contra entrada bloqueada de 0.24.0 aprobados; no se reejecutaron 13 escenarios de identidad habilitada. Próximo integrar dispatcher en laboratorio.

## Actualización 0.26.0
Sin cambios a fixture HTTP ni reejecución de sus escenarios. Metadatos de esquema simulados no equivalen a persistencia real de sesiones.

## Actualización 0.27.0
Sin cambios al fixture HTTP ni reejecución de escenarios. Metadatos sintéticos no equivalen a sesiones persistentes o autenticación real.

## Actualización 0.28.0
Sin cambios al fixture HTTP ni reejecución de escenarios. CHECK y ledger sintéticos no prueban sesiones persistentes reales.

## Actualización 0.29.0
Sin cambios al fixture HTTP ni reejecución de escenarios. Grants sintéticos no acreditan permisos efectivos o sesiones persistentes.

## Actualización 0.30.0
El nuevo ensayo MariaDB es CLI, no modifica ni reejecuta el smoke HTTP. Ambos son complementarios; sigue pendiente integrar sesión real al flujo de red.

## Actualización 0.32.0
Sin cambios al laboratorio HTTP; prueba de Studio es Chromium con HTML local, no tráfico HTTP de autenticación.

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
