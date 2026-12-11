# 35 — Aprovisionamiento offline de identidad

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.23.0: instalador create-only implementado y probado localmente. No activa runtime ni ejecuta SQL. No desplegar.

## Procedimiento

Sólo para una instalación nueva y autorizada, sin tráfico. El operador verifica el webroot real, raíz de aplicación, todos los padres y ACL, identidad efectiva de PHP-FPM y filesystem local. Elegir un padre existente, canónico, privado 0700 y un destino inexistente bajo ese padre, fuera de ambas raíces en las dos direcciones. El nombre final admite ASCII alfanumérico inicial y hasta 63 caracteres adicionales alfanuméricos, guion o guion bajo. No usar rutas relativas, alias ni symlink. No ejecutar como una cuenta distinta de la prevista sin validar propietario y permisos efectivos.

Desde el repositorio, con el PHP CLI del entorno autorizado:

```sh
php scripts/identity-provision.php /ruta/privada/identity /ruta/webroot
```

Las rutas son ejemplos; no ejecutar literalmente ni inferir rutas del alojamiento. El padre debe existir antes. La raíz de aplicación se obtiene de dirname(__DIR__) del script. No pasar secretos como argumentos, ni copiar código o archivos privados a webroot. El CLI sólo admite SAPI cli, requiere dos argumentos y devuelve 0 con IDENTITY_PROVISIONED; runtime not enabled, 1 ante error de instalación, 2 ante uso incorrecto. No imprime valores de claves ni hash; no registrar argumentos o trazas sensibles. La aplicación queda deshabilitada hasta cumplir los gates correspondientes.

## Implementación

IdentityProvisioner::create comprueba rutas y modos, exige destino ausente incluso si es un symlink colgante. Usa mkdir exclusivo, umask 077 temporal restaurada en finally y fopen xb para archivos. Crea directorios 0700, archivos 0600. Genera dos claves independientes con random_bytes(32), hash señuelo mediante Credentials::hashPassword sobre contraseña aleatoria que no se almacena, quota.lock vacío y quota.json con {"last":0,"buckets":[]}. El loader IdentityConfig valida la configuración final. No crea db.json, usuario, sesión o schema. No carga ni ejecuta HTTP.

Se comprueba fwrite completo, fflush y fsync antes de cerrar cada archivo. No hay transacción de directorio ni garantía de durabilidad ante corte eléctrico. Si falla después de mkdir, conservar destino parcial para inspección offline; no borrar, reusar o completar automáticamente. Un segundo intento se rechaza sin cambiar archivos. La creación exclusiva evita adoptar un directorio ya creado por otro instalador cooperativo, pero no se probó concurrencia ni interferencia de un actor con mismo UID. No es sandbox contra padres no confiables, ACL o actores privilegiados. Confirmar UID de FPM y todos los permisos efectivos antes de usar.

## Prohibiciones operativas

No usar como rotador, reparador de cuotas, recuperación de sesión o procedimiento de despliegue. Nunca reiniciar quota.json ni reemplazar quota.lock durante tráfico. Rotación coordinada, backups privados, recuperación controlada y validación de durabilidad/ACL quedan pendientes. El instalador no demuestra que un directorio incompleto sea inutilizable en todas las circunstancias: no habilitar runtime a partir de un intento fallido. Inspeccionar en ventana autorizada y decidir recuperación antes de cualquier nuevo intento; no eliminar material de producción por inferencia.

## Evidencia

PHP 8.4.24 local. Ejecutar php tests/identity_provision.php: 33 aserciones nuevas aprobadas, rutas y solapamiento, permisos, alias y symlink colgante, umask, claves independientes, hash vigente, estado inicial, repetición con hashes intactos, destino preexistente parcial preservado e instalaciones independientes. Se ejecutaron tres escenarios CLI manuales: instalación correcta, rechazo del segundo intento con hashes intactos, uso incorrecto (código 2). Lint del conjunto local aprobado. Regresiones: 50 de configuración y 23 de bootstrap, 73 aprobadas; 106 aserciones PHP ejecutadas en esta intervención. 13 escenarios HTTP de loopback reejecutados, con TLS sintético y persistencia de sesiones simulada. Total 5.249 aserciones PHP acumuladas, 5.143 históricas no reejecutadas; escenarios HTTP y CLI contabilizados por separado. Hashes de archivos probados cotejados con candidato.

No se inyectaron fallos de disco o fsync, ni se probó concurrencia de instaladores, power loss, UID/ACL reales de hosting, rotación, MariaDB, TLS real, PHP-FPM o navegador. DT-060 avanza y sigue abierta; DT-044/055/056/061 y gates previos permanecen. Próximo: entrypoint de producción cerrado por defecto, arranque seguro y validación de infraestructura y DB. Sin despliegue.

## Actualización 0.24.0
El CLI de instalación no activa el nuevo index público, que siempre responde 503. Layout de release se verifica por separado; no modifica, rota o recupera secretos. Sin ejecución en hosting.

## Actualización 0.25.0
Sin cambios a instalador. Aprovisionar secretos no desbloquea la entrada pública ni autoriza activar dispatcher.

## Actualización 0.26.0
Sin cambios al instalador offline o sus secretos. Auditoría de topología exige configuración DB independiente y esquema existente; no instala, repara ni aplica migraciones.

## Actualización 0.27.0
Sin cambios al instalador offline o a secretos. Auditoría requiere configuración DB independiente y esquema existente; no instala, repara ni migra.

## Actualización 0.28.0
Sin cambios al instalador offline. Auditor no aprovisiona secretos, repara cuotas, aplica migraciones o habilita runtime.

## Actualización 0.29.0
Sin cambios al aprovisionamiento offline. Auditor no crea cuentas DB, concede grants, instala, rota o repara secretos.

## Actualización 0.30.0
Sin cambios al aprovisionador. El laboratorio no instala claves CSRF/cuotas ni modifica configuración privada; cuentas y base desechable deben provisionarse independientemente.

## Actualización 0.32.0
Sin cambios a aprovisionamiento o secretos.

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
