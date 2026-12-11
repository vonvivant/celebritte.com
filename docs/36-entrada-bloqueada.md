# 36 — Punto de entrada bloqueado y verificación del release

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.24.0: primer punto de entrada público, bloqueado incondicionalmente. No desplegar ni activar autenticación.

## Contrato de bloqueo

public/index.php no carga declaraciones de identidad, configuración privada, dependencias, sesiones ni base de datos. En CLI termina con código 1; al ejecutarse por HTTP responde 503 con cuerpo vacío, Content-Length 0, Content-Type text/plain; charset=UTF-8, Cache-Control no-store, X-Robots-Tag noindex, nofollow, Referrer-Policy no-referrer, X-Content-Type-Options nosniff y CSP default-src 'none'; frame-ancestors 'none'; base-uri 'none'. No emite Set-Cookie ni Location. No hay camino de activación por entorno, query, header, cookie o formulario. El bloqueo se aplica a las solicitudes que efectivamente llegan a este archivo; no garantiza configuración de servidor, tratamiento de métodos especiales, aliases, errores externos o archivos servidos fuera de él.

public/.htaccess es configuración candidata Apache 2.4: Options -Indexes, DirectoryIndex index.php y rewrite a index.php mediante END. No se ha probado en Apache, LiteSpeed, Hostinger ni FPM; no instalar sin comprobar módulos, AllowOverride, reglas del vhost, TLS, aliases, archivos ocultos, rutas estáticas y ausencia de exposición del repositorio. PHP -S no interpreta .htaccess.

## Inventario de release cerrado

La raíz pública exclusiva de esta versión debe ser app/public o una copia disjunta de la raíz de aplicación, con exactamente index.php y .htaccess. Ningún otro archivo o subdirectorio, tampoco .git, tests, uploads, credenciales o scripts. No admitir automáticamente .well-known/ACME: si el hosting lo requiere, revisar y probar el contrato antes de cambiar el inventario. Este inventario no es el futuro catálogo de assets de una versión habilitada.

ReleaseLayout::verify recibe directorios canónicos absolutos, sin aliases, y exige la relación de raíces descrita. Rechaza escritura de grupo/otros, archivos no regulares, enlaces simbólicos finales y duros, archivos vacíos o superiores a 16384 bytes; compara dev/ino de lstat/fstat y SHA-256 de cada archivo abierto con la fuente app/public. Lee como máximo 16385 bytes. No escribe ni instala archivos. No autentica la fuente, no verifica firma o commit, UID, ACL, padres, configuración de vhost o docroot efectivo. Es una comprobación puntual y no resiste modificaciones posteriores ni actores privilegiados o del mismo UID. Comparar con una fuente de procedencia previamente verificada y revisar infraestructura fuera del código.

CLI de sólo lectura, exclusivamente en entorno autorizado:

```sh
php scripts/release-layout.php /ruta/canonica/public
```

La ruta es ilustrativa. Exit 0 y LOCKED_LAYOUT_OK no constituyen aprobación de release; exit 1 indica fallo, 2 argumentos incorrectos. El script no habilita runtime ni crea configuración. No copiar el repositorio completo a public_html.

## Evidencia reproducible

PHP 8.4.24 local. Lint de los cuatro archivos PHP nuevos. Ejecutar php tests/release_layout.php: 28 aserciones aprobadas con directorios temporales, raíz propia y copia disjunta, rechazo de raíces incompatibles, extras, permisos, enlaces, archivos alterados o demasiado grandes. CLI layout correcto, rechazo de raíz app, uso incorrecto; index por CLI exit 1. Ejecutar por separado python3 tests/locked_entry_http.py: 11 escenarios aprobados usando PHP -S sobre 127.0.0.1, docroot public y router index.php explícito. GET, POST, HEAD, PUT, OPTIONS, rutas de identidad/admin y archivos, Host alternativo y flags ficticios por entorno/query/cookie/headers: todos 503, cuerpo vacío y cabeceras defensivas, sin cookies ni redirección. El test termina el servidor y utiliza puerto local temporal; no abrirlo a Internet. Se verificaron hashes Git de los seis archivos nuevos. 5.277 aserciones PHP acumuladas; 5.249 anteriores no reejecutadas. Los 11 escenarios HTTP se contabilizan aparte.

No se probó Apache/LiteSpeed, PHP-FPM, TLS, navegador, Hostinger, MariaDB ni autenticación de producción. No usar el resultado para habilitar login. DT-002/006/055/056/061 avanzan pero siguen abiertas; DT-060 y demás bloqueantes permanecen. Próximo: aceptación de base de datos y servidor real, diseño y revisión del gate de activación antes de cualquier exposición. No desplegar.

## Actualización 0.25.0
La entrada pública, htaccess y ReleaseLayout permanecen exactamente como en 0.24.0; se añadieron pruebas de frontera privada separada en 0.25.0. Seis escenarios de cierre reejecutados contra index.php remoto, sin probar Apache/TLS/hosting. Ver 37.

## Actualización 0.26.0
Entrada pública y verificador de layout permanecen intactos. El auditor no altera public/ ni habilita el bloqueo. Sin pruebas HTTP nuevas.

## Actualización 0.27.0
Entrada pública y verificador de layout permanecen intactos. El auditor no habilita runtime ni modifica public/. Sin nuevos ensayos HTTP.

## Actualización 0.28.0
Entrada pública y layout permanecen intactos. El auditor de integridad no constituye gate de apertura. Sin nuevos ensayos HTTP.

## Actualización 0.29.0
Entrada pública y verificador de layout permanecen intactos. La auditoría de seguridad no activa runtime ni modifica public/.

## Actualización 0.30.0
public/index.php y .htaccess permanecen intactos. El laboratorio no tiene vía de activación de runtime ni autorización de release.

## Actualización 0.31.0
Studio piloto se almacena fuera de public/. No modifica el front controller, .htaccess o inventario de release bloqueado; no habilitar rutas mediante este archivo.

## Actualización 0.32.0
El piloto sigue fuera de public/; el punto de entrada permanece bloqueado e intacto.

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
