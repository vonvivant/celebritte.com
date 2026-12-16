# 32 — Configuración privada y ensamblado de identidad

## 2026-12-16 — entrega de identidad y activación segura

`IdentityMailLabBootstrap::fromConfig` exige cuatro conexiones de mismo destino desechable, audita roles signup/request/activate/reset y separa clave de sobres de CSRF/cuotas. El worker usa quinta cuenta `identity_mail_worker`. No existe fallback a credenciales amplias ni a verificador legado; falta montaje unificado en hosting. Ver [91](91-entrega-identidad.md).

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.20.0: IdentityConfig implementado y probado con archivos temporales; IdentityBootstrap definido y validado sintácticamente, aún no ejecutado. No hay entrypoint ni despliegue.

## Layout y aprovisionamiento

El operador debe seleccionar un directorio absoluto canónico real, separado del webroot y de la raíz de la aplicación en ambas direcciones. No colocar una raíz pública dentro del directorio privado ni viceversa. Nunca derivar rutas de headers, formulario o parámetros HTTP. Verificar dueño, UID efectivo de PHP-FPM, ACL y todos los padres confiables. Directorio de identidad y subdirectorio quotas con modos 0700, archivos regulares 0400 o 0600 y un solo enlace, mismo propietario que directorio; usar 0600 para estado mutable. No habilitar lectura por otros usuarios o sitios compartidos.

Layout fijo:
- csrf.hex: 64 caracteres hex minúsculos y LF final (65 bytes), clave aleatoria de 32 bytes.
- quota.hex: mismo formato, clave aleatoria independiente.
- dummy.hash: hash Argon2id de una contraseña aleatoria no utilizada por ninguna cuenta, generado con Credentials::hashPassword offline, seguido de LF. No guardar la contraseña origen.
- quotas/quota.lock: archivo estable preexistente, no reemplazar durante tráfico.
- quotas/quota.json: estado preexistente, inicialmente {"last":0,"buckets":[]} exclusivamente en instalación limpia autorizada. No resetear estado existente.
- DatabaseConfig conserva archivo separado de conexión y contrato anterior; no incluir credenciales DB en archivos de identidad.

Generar claves con CSPRNG fuera de la solicitud, umask 077 y permisos comprobados; no imprimir ni versionar valores, tampoco ejemplos de secretos reales. No introducir claves por panel. El cargador rechaza claves iguales o todo cero pero no certifica su entropía. El hash señuelo exige formato PHC actual (Argon2id v19, m=65536,t=3,p=1, salt y digest de longitudes esperadas) y no requerir rehash. Esto no demuestra que su contraseña origen sea aleatoria; es responsabilidad del aprovisionamiento.

## Validación y límites

IdentityConfig::load verifica realpath canónico exacto, raíces existentes y disjuntas; directorios privados y quota writable; archivos no symlink final ni hardlink, propietario consistente, modo restrictivo, dev/ino de lstat/fstat coincidentes, tamaño limitado. Lecturas de claves y dummy acotadas, no se generan secretos al arrancar. Sólo inspecciona existencia/metadatos de cuota; el contenido se valida bajo lock en FileRateLimitStore al consumir. Nunca reconstruye archivos ausentes o corruptos. Una inspección concurrente con rename puede fallar de forma conservadora; probar disponibilidad y carreras antes de producción.

No es sandbox contra procesos con mismo UID, padres no confiables, ACL, cambios concurrentes maliciosos o actores privilegiados. Revisar permisos efectivos, propietario FPM y aislamiento de cuenta en hosting. La configuración comprueba coherencia de dueño, no que sea UID efectivo. Debug redactado y serialize bloqueado, pero no protege frente a reflexión, var_export o volcados de memoria. No registrar objetos ni errores con argumentos; display_errors deshabilitado en runtime. Revisar también redacción de objetos de servicios ensamblados. Rotar secretos y hash en ventana controlada, no durante tráfico; rotación CSRF invalida formularios, rotación HMAC cuotas requiere política para no resetear límites.

## Ensamblado

IdentityBootstrap::production recibe IdentityConfig y DatabaseConfig validados, crea conexión dedicada y PdoPasswordSessionStore, y delega a assemble(). assemble recibe store explícito para laboratorio y construye SessionTransport, AuthThrottle con FileRateLimitStore, PasswordSession, IdentityGateway, IdentityHttp e IdentityRouter. No autoload ni entrypoint en esta versión: el caller deberá cargar dependencias reproduciblemente y usar production en runtime, nunca dobles de laboratorio. No abrir rutas sin validar schema 001, credenciales runtime mínimas, conexión real y configuración SAPI. Factory no ejecuta migraciones, no lee superglobales, no emite respuesta ni llama route. Ante fallo de configuración/conexión el futuro caller debe fallar cerrado y devolver error genérico sin cookies; nunca fallback permisivo o retry automático de operación comprometida. No reutilizar conexión tras operación incierta.

## Evidencia y pendientes

PHP CLI 8.4.24: lint de IdentityConfig.php, IdentityBootstrap.php y tests/identity_config.php; 50 aserciones nuevas aprobadas usando Credentials real y archivos temporales. Casos: éxito, rutas/solapamiento, formato de claves y duplicación, dummy incompatible, modos, ausencia/symlink/hardlink, tamaños, debug/serialize, cuotas no reparadas. Hashes Git de archivos nuevos y Credentials cotejados. 5.143 aserciones históricas no reejecutadas, 5.193 acumuladas. No prueba de ensamblado, PDO MySQL, MariaDB, HTTP, TLS, FPM ni hosting. Factory sólo lint. DT-060/061 abiertas junto con DT-027/044/046/050/055 y anteriores. Próximo: carga reproducible de dependencias y prueba de composición real con store de laboratorio, provisionamiento seguro, entrypoint restringido, pruebas HTTP y motor real. Sin despliegue.

## Actualización 0.21.0
Avance 0.21.0: carga fija de 16 archivos mediante src/identity-runtime.php, ejecución de IdentityBootstrap::assemble con store de sesión simulado y resto real. 23 aserciones nuevas, 50 regresiones de configuración. Se verificó fallo de production() por ausencia de PDO MySQL sin fallback; no se probó conexión real. Router redactado en debug; revisar objetos internos. Ver 33. No habilitar rutas.

## Actualización 0.22.0
IdentityConfig y assemble ejecutados en cada solicitud HTTP de laboratorio, configuración temporal inicializada offline por fixture exclusivo. No utilizar ese inicializador en producción; provisionamiento real y factory PDO pendientes. 50 regresiones de configuración aprobadas.

## Actualización 0.23.0
IdentityProvisioner y CLI implementan instalación nueva del layout descrito; usan loader real para confirmar configuración. Padre canónico 0700 y destino inexistente, sin rotación o reparación. 33 aserciones nuevas, 50 de configuración reejecutadas. Ver 35.

## Actualización 0.24.0
El nuevo punto de entrada no carga IdentityConfig ni IdentityBootstrap. Verificador de layout no lee secretos ni reemplaza preflight de configuración privada.

## Actualización 0.25.0
Factory de producción sigue separado. IdentityEntry prepara su invocación por solicitud y traduce error de factory a 503; falta integración real.

## Actualización 0.26.0
El auditor reutiliza DatabaseConfig desde CLI, no IdentityBootstrap ni secretos CSRF/cuotas. Sin conexión real probada ni cambio al contrato privado.

## Actualización 0.27.0
CLI de columnas reutiliza DatabaseConfig, sin cargar IdentityBootstrap ni secretos de CSRF/cuotas. Adaptador no ejecutado en motor real; contrato privado intacto.

## Actualización 0.28.0
CLI de integridad reutiliza DatabaseConfig y MigrationPlan sin cargar IdentityBootstrap ni secretos CSRF/cuotas. Sin conexión real probada.

## Actualización 0.29.0
El auditor usa configuraciones DatabaseConfig distintas para auditoría y login, sin cargar IdentityBootstrap. La factory de producción no cambia; no se conecta a motor real en esta intervención.

## Actualización 0.30.0
Laboratorio reutiliza DatabaseConfig y carga de identidad fija, no aprovisiona secretos de runtime ni invoca IdentityBootstrap. Configuraciones separadas de migración, fixture y login; sin ejecución real.

## Actualización 0.32.0
Sin cambios a bootstrap o configuración privada; Studio local no los carga.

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
