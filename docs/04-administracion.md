# 04 — Administración y precios

## 2026-12-16 — separación administrativa

AdminLabConfig::router requiere cuatro PDO independientes del mismo esquema descartable. Elevación puede verificar hash y abrir semilla MFA; precios, ofertas y moderación no pueden leer esos campos ni emitir sesiones admin. Cada operación verifica el actor y escribe auditoría dentro de su propia transacción. No se monta producción.

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Panel /admin separado de /app, MFA obligatorio, RBAC granular, CSRF, expiración, auditoría y step-up; la ruta no es una protección. Cliente: eventos, editor, invitados, privacidad, facturación, exportación.

| Módulo | Capacidades |
|---|---|
| Dashboard | Usuarios activos/verificados, eventos por estado/plan, cohortes/conversión, ingresos brutos/netos y devoluciones, alertas |
| Usuarios | Buscar/paginar/filtrar, estado y fechas, planes/conteos, verificación legítima, suspender/reactivar, revocar sesiones, roles y solicitudes de datos; no secretos |
| Eventos | Propietario/estado/plan/vigencia, moderación/despublicación; acceso privado excepcional auditado |
| Precios | CRUD versionado de planes, adicionales, moneda, vigencia, límites, activar/desactivar sin código |
| Publicaciones gratuitas | Flag global y reglas/planes/cupones/cupos; derecho interno auditado; por defecto deshabilitar hasta configuración explícita |
| Cupones | Fijo/porcentaje, ámbito, vigencia, usos, cupos, 100%, auditoría |
| Pagos | Órdenes, estados, reembolsos, contracargos, conciliación y CSV seguro |
| Catálogo | Diseños, revisiones, categorías, fuentes, licencias, preview, retirar |
| CMS/SEO | Páginas/artículos, traducciones, meta tags, canonical, redirects, sitemaps, IndexNow |
| Remember | SMTP enmascarado, plantillas, colas, reintentos, supresiones, alertas, cuotas |
| Seguridad | MFA, roles, sesiones, auditoría, eventos, incidentes |
| Soporte | Tickets, privacidad, motivo/trazabilidad |
| Operaciones | Mantenimiento, health, cron, backups, flags, límites |

## Modelo de precios
Pago por evento + adicionales confirmado. Essential/Premium/Exclusive son nombres propuestos, no definitivos. Duración, renovaciones, cupos, medios, correo, módulos, moneda y publicación gratuita configurables. LATAM requiere precios por moneda/mercado y capacidades verificadas del proveedor. Usar entero en unidades menores de la moneda, no float. No inventar importes. Fecha de vigencia UTC; quote inmutable con moneda, impuestos, prestaciones, descuento, versión y vencimiento; al vencer recalcular con consentimiento. Órdenes vigentes y compras aprobadas no cambian por cambio admin. Cupones reservados/consumidos atómicamente; 100% crea orden interna, no pago externo falso. No descuentos negativos ni combinaciones no autorizadas. Mostrar total y condiciones antes de pagar.

Roles propuestos SUPERADMIN, FINANCE, CATALOG_EDITOR, SEO_EDITOR, SUPPORT, SECURITY_AUDITOR, OPS; separar lectura/escritura y PII. Motivo, confirmación, diff redactado y auditoría para cambios críticos; segunda aprobación cuando viable, no requisito imposible para operador único; step-up obligatorio. No impersonación silenciosa.

Estado: panel aún no implementado. Debe pasar tests de acceso, precios versionados y revocaciones.

## Actualización 0.4.0
La migración incluye estado de usuario y locale, base para futuras consultas de administración. Todavía no hay roles de administrador, MFA, listado ni CRUD de precios; no conectar panel a tablas sin política de autorización y auditoría.

## Actualización 0.5.0
Sin panel ni precios operativos aún. Configuración de conexión DB es exclusivamente de operaciones/bootstrap, no editable por un administrador comercial ni por campos HTTP. No presentar credenciales, rutas privadas o mensajes PDO en panel. Permisos administrativos y auditoría siguen P0.

## Actualización 0.6.0
Migraciones y ledger pertenecen a operaciones, no al administrador comercial. No ofrecer ejecución SQL o reparación en panel. Precios, usuarios, MFA y auditoría aún pendientes.

## Actualización 0.7.0
Alta interna produce filas mínimas de usuario, locale, perfil y membresía; admin podrá consultar sólo metadata autorizada, nunca hashes ni credenciales. No existe listado, suspensión efectiva, MFA o gestión de precios aún. Operaciones de alta no otorgan roles globales.

## Actualización 0.8.0
Estado de verificación podrá mostrarse como metadata a admin autorizado; no exponer tokens/digests ni ofrecer verificación arbitraria sin política auditada. No panel implementado, precios y MFA siguen pendientes.

## Actualización 0.9.0
Sesión de cliente no es sesión administrativa. No concede rol global ni MFA. Suspensión/reactivación y reset deberán revocar todas las sesiones con auditoría y operación transaccional; listado/revocación por admin pendientes.

## Actualización 0.10.0
Reset de contraseña no concede rol admin ni sustituye recuperación MFA. Soporte nunca ve bearer/hash ni cambia contraseña silenciosamente. Suspensión, reactivación y revocación administrativa siguen pendientes; auditoría y alerta de cambio requeridas.

## Actualización 0.11.0
Prever configuración editorial de fallback de marca, presets de tarjetas, límites de texto/imagen/exportación y auditoría de cambios de visibilidad; no permitir acceso admin silencioso a contenido privado. Personalización de meta tags y tarjetas es prestación base, no extra premium. El panel de usuario tendrá controles de vista previa y Crear tarjeta; UI, precios y panel admin siguen pendientes.

## Actualización 0.12.0
Los límites iniciales son constantes técnicas, no configurables aún por panel. Futuro control de parámetros con validación/rangos, auditoría y cambio versionado; no exponer identificadores HMAC, secretos ni datos de intentos individuales a operadores sin necesidad. No resetear cuotas en caliente, ni usar el gate como rol o MFA. Métricas agregadas y alertas pendientes.

## Actualización 0.13.0
La sesión de cliente y CSRF helper no habilitan administración. Admin requiere aislamiento, MFA, reautenticación/rotación, acciones explícitas y autorización propia; no reutilizar preauth o logout como credencial administrativa. Sin cambios al panel.

## Actualización 0.14.0
Gateway exclusivo de cliente, no habilita login de administrador ni MFA. Status internos no son auditoría. Operaciones de soporte, métricas sin PII, suspensión y revocación global pendientes.

## Actualización 0.15.0
Adaptador sólo admite login/logout de cliente, no rutas admin. No expone mensajes, parámetros o auditoría sensible. MFA, gestión de cuentas y autorización administrativa no cambian.

## Actualización 0.16.0
IdentityHttp sólo prepara login/logout de cliente; no panel administrativo ni MFA. No exponer los objetos de respuesta, headers o detalles de error en soporte/telemetría. Auditoría y operaciones de cuenta pendientes.

## Actualización 0.17.0
Formularios exclusivos de cliente; no interfaz ni autenticación administrativa/MFA. No visualizar tokens ni respuestas con cookies en panel o soporte. Auditoría y revocación de cuenta pendientes.

## Actualización 0.18.0
Router limitado a login/logout de cliente; no abre panel, rutas administrativas, MFA ni roles. Los fixtures de prueba no son credenciales y no deben alojarse públicamente.

## Actualización 0.19.0
Nuevo mini panel /app/eventos/{id} por evento, independiente de /admin: dashboard de invitados y RSVP, bandeja de mensajes/deseos, no leídos y notificaciones, cronograma, goals y wishlist. Dueño gestiona objetivos manuales y colaboradores explícitamente autorizados; permisos separados para invitados, agenda, mensajes y goals, sin acceso global ni facturación. Recaudación y valor de tarjeta de casamiento son estadísticas declaradas, no cuentas por cobrar. Registrar cambios con actor/fecha/versión, sin floats; UI, datos y autorización persistente pendientes. Ver 31.

## Actualización 0.20.0
Configuración privada de identidad pertenece a operaciones, no a /admin ni panel del organizador. No permitir editar claves, hash señuelo o archivos de cuotas desde UI; no mostrar rutas/secretos. El panel 31 y sus permisos permanecen pendientes.

## Actualización 0.21.0
La composición de identidad no habilita /admin ni panel organizador. No exponer el grafo del router ni sus stores/secretos en soporte o telemetría. Permisos y MFA separados permanecen pendientes.

## Actualización 0.22.0
Sin cambios de roles o paneles. El fixture de autenticación no es una cuenta administrativa ni credencial de producción; mantener tests y configuración fuera de raíz web. DT-057/058/059 abiertas.

## Actualización 0.23.0
Aprovisionamiento es tarea operativa CLI, nunca función de /admin ni panel organizador. No exponer claves, hashes ni rutas privadas en UI, logs o soporte. Panel y permisos pendientes sin cambios.

## Actualización 0.24.0
La ruta /admin no está habilitada, ni panel organizador. El verificador de layout es CLI de operaciones, nunca función administrativa web. No hay override de bloqueo por rol o flag.

## Actualización 0.25.0
No se incorpora activación desde /admin o panel. La frontera privada no otorga roles ni permisos administrativos.

## Actualización 0.26.0
Auditor es CLI de operaciones, no función de /admin ni panel organizador. No mostrar nombres de esquema, credenciales o diagnósticos PDO a usuarios. Permisos administrativos y panel pendientes.

## Actualización 0.27.0
Auditor CLI de operaciones, no panel administrativo o de organizador. No mostrar detalles de metadatos o configuración a usuarios; no otorga permisos. Sin cambios de UI.

## Actualización 0.28.0
Auditoría de integridad es CLI de operaciones, no función de /admin ni panel. No exponer metadatos ni permitir reparar ledger desde UI.

## Actualización 0.29.0
El nuevo auditor CLI no pertenece a /admin o panel organizador. El operador de auditoría no es una cuenta de usuario final; no exponer grants ni verificadores en la UI. Sin permisos nuevos para administración.

## Actualización 0.30.0
Laboratorio exclusivo de operaciones CLI; no panel administrativo ni del organizador. No crea usuarios reales ni habilita privilegios desde UI. Cuentas de ensayo deben aprovisionarse fuera del script.

## Actualización 0.31.0
Plan de catálogo distingue familias y cupos objetivo, pilotos y aprobados (0). No existe CRUD de catálogo administrativo ni publicación de plantillas por rol; futuros permisos, versionado, aprobación, licencias y auditoría deben controlar el contador comercial.

## Actualización 0.32.0
Aprobación comercial de catálogo requiere evidencia visual humana por base, diferenciación, recursos licenciados y QA; no incrementar contador al refinar una plantilla. Estado 12 pilotos, 0 aprobados.

## Actualización 0.33.0
El contador comercial permanece en cero; aprobación individual con evidencia visual, técnica y licencias.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. No cambia el contador ni los permisos.


## Actualización 0.38.0
Sin cambio de permisos ni aprobación del catálogo. Se conserva la tarjeta de 0.37.0. Transiciones de Studio locales; sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
Sin cambios en permisos ni contadores comerciales. Ver 47. QA de demo aislada, no del subsistema productivo. NO-GO.


## Actualización 0.40.0
Sin cambio de permisos ni contadores comerciales; inventario no equivale a disponibilidad. Ver 48. No se descargaron paquetes ni se ejecutaron pruebas de navegador/PHP. NO-GO.


## Actualización 0.41.0
Sin cambio de administración. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. No cambia aprobación ni permisos.


## Actualización 0.43.0
Sin cambios administrativos. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
Sin cambios administrativos. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. No cambia contador de aprobación ni permisos.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. No cambia contador de aprobación ni permisos.


## Actualización 0.47.0
Sin cambio administrativo. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Sin cambio de permisos o aprobación.


## Actualización 0.49.0
Sin cambio administrativo. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Sin cambio administrativo. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
Sin cambio administrativo. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
Sin cambio administrativo. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Sin cambio administrativo. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
Sin cambio administrativo. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
Sin cambio administrativo. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Sin cambio administrativo. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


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


## Incremento: cotizaciones versionadas

Primer motor de cotización ejecutable: PriceVersion/CouponTerms/PriceQuote, términos confiables de servidor, ID de versión/evento/workspace, mercado/moneda configurados, base y adicionales en minor units enteros, cantidades acotadas, descuento fijo o puntos base, impuesto configurado sobre neto con redondeo half-up; total máximo 10^12 minor units. Cotización inmutable, orden de líneas determinista, TTL provisional 15 min limitado por vigencia de precio/cupón, total cero requiere autorización explícita. No inventa precios ni habilita mercados; verificar moneda, impuestos y rounding contractual antes de cobro. No consume cupón ni concede derecho. 36 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. Pendientes persistencia de catálogo/versiones/quotes, autorización, reserva atómica de cupón, orden, Mercado Pago, conciliación y aceptación PHP 8.5/DB; DT-007/009/020/022 abiertas.


## Incremento: checkout interno

Checkout interno PDO sobre borrador 005: propietario activo y verificado, sesión vigente y evento permitido bajo lock; precio y adicionales resueltos en servidor, snapshot JSON y SHA-256, idempotencia por evento y request key con fingerprint, una orden abierta por evento, reserva de cupón por contador bloqueado y CAS en la misma transacción de alta. Cero sólo con doble autorización explícita. Crea DRAFT_ORDER, nunca cobra, concede derechos ni publica; no libera reserva por simple expiración. Antes de habilitar un proveedor debe existir transición durable a PENDING, idempotencia externa y cancelación segura; no hay aún API pública ni admin writer. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; no prueba concurrencia ni SQL real. 005 permanece en database/drafts, fuera del migrador activo. DT-007/009/020/022 abiertas.


## Incremento: publicación gratuita auditada

PdoFreePublication::grant: orden local de total cero, sesión/propietario actuales, flag global deshabilitado por defecto, precio habilitado con free_allowed y política versionada elegida por servidor. Vigencia, cupo total y por workspace bajo lock/CAS; derecho, auditoría y estado FREE_GRANTED atómicos, sin binding ni ledger de proveedor. Replay no afirma derecho vigente; nunca publica. 007 y cambios 005/006 fuera del migrador. 22 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; se ajustó lectura de órdenes y test de cancelación, no se reejecutó checkout en este incremento. Faltan administración RBAC, revocación gratuita auditada, lectura de derechos, SQL real y aprobación de reglas comerciales. Vigencia empieza al otorgar; cupo histórico por versión no se recicla por expiración. DT-022/007/009 abiertas.


## Seguridad administrativa: RBAC y MFA

Matriz de siete roles globales separada de OWNER de workspace; permisos conocidos explícitos, TOTP SHA-1 de seis dígitos/30 s con tolerancia ±1 y contador creciente; custodia de semilla XChaCha20-Poly1305 vinculada a usuario, llave externa. 40 checks PHP 8.4.24 E_ALL (incluye seis vectores RFC 6238 reducidos a seis dígitos), lint aprobado. Borrador 013 define principal, sesión administrativa vinculada a sesión base/generación y auditoría; sin administradores por defecto ni activación. Persistencia de elevación, step-up, cuotas, operaciones, recuperación/rotación y aceptación SQL pendientes. DT-003/009 abiertas.


## Elevación administrativa y escritura versionada de precios

PdoAdminAccess exige sesión base vigente, password actual y TOTP, revalida hash/rol/semilla bajo lock, consume contador y emite bearer administrativo independiente (sólo digest persistido, máximo 15 min y no más que la sesión base). Sustituye sesiones admin previas; cada operación verifica vínculo a base, generación y estado actual bajo lock; escritura requiere MFA de menos de cinco minutos. Auditoría transaccional, sin credenciales. PdoAdminPrices crea versión AR/ARS deshabilitada con adicionales y motivo, lista por cursor y cambia sólo disponibilidad CAS con bloqueo singleton 014 y rechazo de vigencias solapadas. No modifica términos históricos, derechos ni órdenes. Sin panel HTTP, cuota de elevación, aprovisionamiento, pruebas integradas ni aceptación SQL todavía; no habilitar. Borradores 013/014 no aplicados, DT-003/009 abiertas.


### Integración de límites y transporte de administración

Cuotas global/IP/sesión y cuenta antes de password/TOTP, namespace dedicado; cookie __Host-celebritte_admin Strict independiente, máximo 900 s, CSRF de elevación distinto de operaciones admin. Se corrige el uso de UNIX_TIMESTAMP(DATETIME(6)) a FLOOR para evitar decimales del driver. Además se corrige cuota webhook Mercado Pago 300/min incompatible con FixedWindow (máximo 120); queda 120 global/60 por IP y la regresión consume el motor real en memoria. No se montan rutas ni se aplican migraciones. Pruebas nuevas/actualizadas aún pendientes de ejecución.


## API y panel administrativo de precios (laboratorio)

Rutas exactas /admin-lab y shell /admin-panel-lab; sesión base + cookie admin Strict, CSRF por acción, reautenticación contraseña/TOTP, cuotas, listados paginados, creación de versiones deshabilitadas y disponibilidad CAS con motivo de auditoría. Sin asignación web de roles, sin gestión de credenciales en panel, sin entrada productiva. UI compilada en V8; falta ejecutar regresiones HTTP/SQL y navegador. El runtime y mount son privados, requieren factory confiable y habilitación explícita; no se modificó public/index.php. DT-003/009 siguen abiertas.


## Aprovisionamiento administrativo offline

Configuración privada sandbox, tres claves distintas, permisos y cotejo de archivos, cuotas dedicadas, factory limitado a DB MariaDB celebritte_lab_*. CLI de preparación de semilla Base32 en archivo privado 0600 exclusivo, alta/rotación con TOTP recibido por stdin, CAS de generación, usuario activo/verificado con password, revocación de sesiones y auditoría separada con UID del operador; deshabilitación explícita. El seed no se imprime ni se guarda en Git. El operador debe eliminar el archivo de enrolamiento tras confirmar el commit; no se borra automáticamente ante resultado incierto. No hay admin por defecto. Pendientes aceptación SQL, configuración/CLI y navegador reales, recuperación/rotación de llave maestra, revisión de custodia y flujo productivo. Sin cambios en índice público ni migraciones aplicadas.


### CAS administrativo sin ABA

Las versiones de precio incorporan admin_version decimal creciente independiente del flag; lectura, mutación, auditoría y UI usan cadenas de hasta 18 dígitos. Evita que una pantalla vieja reactive una versión después de dos cambios opuestos de disponibilidad. Las órdenes existentes mantienen su snapshot; 005 sigue borrador sin aplicar. Compilación V8 del panel aprobada, integración SQL/HTTP pendiente.


### Regresiones de seguridad administrativa y cuota billing

PHP 8.4.24 local: 40 checks TOTP/RBAC/vault, 35 Base32/cuotas y 19 regresiones webhook/worker con motor FixedWindow real y dobles de transporte y persistencia. SHA Git cotejados para AdminSecurity, AdminSeedText, AdminThrottle, FixedWindow, MercadoPagoWebhookRouter y suite inbox. La copia local de la suite seed/quota cambia sólo rutas require; la interfaz RateLimitStore se cargó aislada. No se suman los 19 de inbox como nueva cobertura histórica. Integración PDO, HTTP real, aprovisionamiento y PHP 8.5 pendientes.


## Cupones y campañas gratuitas versionadas

Persistencia admin AR/ARS: crear cupones fijos/porcentaje, campañas con vigencia y cupos globales/por workspace, siempre deshabilitados; disponibilidad CAS con versión decimal y auditoría, sin resetear contadores ni modificar términos. Activación rechaza campañas superpuestas, agotadas o vencidas. Switch global separado 015 deshabilitado por defecto. 005/007 amplían versiones de control, siguen borradores. Pendientes API/UI de ofertas, conexión del switch al checkout/grant, aceptación de cupos concurrentes, recuperación de cuotas, revocación de derechos y pruebas SQL. No activa publicaciones ni modifica índice público. DT-007/009/022 abiertas.


## API y panel de ofertas

El panel admin consulta hasta 100 cupones y 100 campañas por versión de precio; permite crear con motivo y activar/desactivar con CAS decimal, y cambiar switch global con CSRF separado. UI valida proyección y conserva estado privado; código de cupón por ahora es ID hexadecimal aleatorio compatible con checkout existente, no código corto promocional. Se impide crear más que el presupuesto de lectura. Compilación V8 aprobada; integración SQL/HTTP/navegador pendiente, no hay otorgamientos automáticos por editar el switch. Entrada pública intacta.


## Checkout gratuito controlado por administración

El checkout de laboratorio y el grant usan selector de campaña compartido con la transacción. Revalida switch global 015, campaña única activa para precio, cupo total y por workspace bajo lock; consulta current read del límite por workspace con offset acotado, no snapshot previo de adicionales. Orden cero sólo se crea con campaña elegible; la concesión vuelve a verificarla, no envía nada al proveedor, conserva auditoría/entitlement y permite replay histórico. Ruta grant-free y botón con confirmación en panel del propietario. El switch no revoca derechos ya otorgados; desactivarlo impide nuevas concesiones. El bootstrap billing exige DB MariaDB desechable celebritte_lab_*, incluso con proveedor apagado. Se conserva contrato de política fija para suites previas. Compilación V8 aprobada; aceptación PDO, SQL, HTTP, carga y políticas de revocación aún pendientes. No se habilita producción, 005/007/015 no aplicados.


### Regresión de ofertas y reloj bajo lock

33 checks PHP 8.4.24 de términos de cupón/campaña y 16 de selector previo con PDO doble aprobados. Se retienen las suites en el runner. La selección final revalida reloj DB tras lock global y tras consulta de cupos, devuelve reloj final y rechaza campañas/quotes que vencieron durante la espera; casos adicionales de reloj y prueba estricta del orden SQL añadidos, aún sin ejecutar. Las pruebas no certifican locks/SQL del motor. Sin cierre de DT.


### Cierre de verificación parcial admin/ofertas

37 checks HTTP/mount en PHP 8.4.24 sobre copias verificadas de router, entry, SessionTransport y Credentials, con backend y cuotas dobles y clase de respuesta extraída. 18 checks del selector final con PDO doble, incluyendo reloj tras lock. Suites incorporadas al runner; falta ejecución del runtime completo y del motor real. Total de esta intervención: 163 comprobaciones nuevas aisladas (40 seguridad, 35 seed/cuotas, 33 términos, 18 selector, 37 HTTP), más 19 regresiones del webhook. No implica aceptación integral ni cierra DT.


## Moderación administrativa y auditoría (laboratorio)

Persistencia de listados cursor de usuarios/eventos sin contenido ni secretos; SUPPORT lectura de metadata mínima, SUPERADMIN mutaciones con step-up y CAS, SECURITY_AUDITOR índice de auditoría sin motivo ni JSON. Suspender retira publicaciones propias, elimina puntero público, revoca concesiones de invitado de esos eventos, sesiones y tokens de identidad en la misma transacción; reactivar no republica ni restaura credenciales. No modifica órdenes, derechos adquiridos ni borradores. Principales administrativos incluso deshabilitados se excluyen de moderación web. Borrador 016 agrega versión de moderación sin modificar 001. Pendientes rutas/panel, pruebas y aceptación de locks/carga SQL; sin cierre DT.


La API /admin-lab añade users/events/audit con cursor y user-change/event-withdraw con CSRF separado, versión y motivo; panel muestra metadata mínima incluso para roles sin acceso comercial. Sin acceso a contenido privado ni edición de principales administrativos. Compilación V8 aprobada; pruebas HTTP/PDO y browser pendientes. Sin montar producción.


### Moderación: permisos de lectura y reactivación

Las vistas de SUPPORT/auditoría no reciben CSRF de mutación ni botones de escritura. La reactivación retira también publicaciones heredadas que pudieran permanecer activas desde una suspensión externa. 63 checks PHP 8.4.24 de política/roles con SHA de fuentes cotejados y 13 checks V8 de proyección del panel aprobados; no prueban transacciones SQL ni navegación. 016 es borrador. DT-003/006/009/037 siguen abiertas.


Regresión HTTP de administración ampliada: 56/56 PASS (37 existentes + 19 nuevos) en PHP 8.4.24 con fuentes router/entry/SessionTransport cotejadas, respuesta extraída y backend/cuotas dobles. Comprueba cursor, CSRF aislado, proyección de sólo lectura, acciones y errores de moderación. No prueba el motor SQL ni el arranque completo.


## Revocación gratuita administrativa

SUPERADMIN con step-up puede revocar un derecho gratuito sandbox ARS específico, no pagos. FINANCE y SUPERADMIN consultan derechos por evento, sin datos del invitado. Bajo lock de evento y orden se actualiza sólo revoked_at del entitlement, preservando orden FREE_GRANTED histórica, auditoría y cuota consumida. Revoca credenciales de invitado y avanza política; retira publicación si no queda derecho vigente del mismo comercio/entorno o si alcanzó techo de versión. Reintento histórico ALREADY_REVOKED no restaura acceso. Panel owner distingue derecho revocado/vencido de orden históricamente concedida. Rutas privadas y UI compiladas en V8; pendientes pruebas PHP/SQL, concurrencia, paginación real y revisión de merchant config. No cambia migraciones ni producción.


### Ventana de elevación y panel de derechos

La sesión administrativa y la sesión base tienen vencimientos efectivos; AdminWindow comprueba el límite exacto de MFA y sesión, y freshNow revalida reloj antes de auditar mutaciones comerciales/moderación, tras esperas de locks. Si venció se revierte la transacción y responde 403. 13 checks V8 de modelo de derechos aprobados; se añadieron regresiones PHP de ventanas y permisos, 85/85 en la suite de dominio final. No certifica SQL. DT-003/007/009/022 siguen abiertas.


Evidencia de esta intervención: suite de dominio final 85/85 PASS (63 iniciales + 22 de derechos/ventana MFA) y suite HTTP final 66/66 PASS (37 previas + 29 nuevas), PHP 8.4.24 E_ALL. SHA cotejados de AdminSecurity, AdminModeration, suite de dominio, AdminLabRouter, AdminLabEntry y SessionTransport. HTTP usa backend/cuota dobles y clase de respuesta extraída, no arranque completo; las transacciones PDO nuevas no están ejecutadas. Panel: 13 checks de moderación y 13 de derechos V8, compilación admin/billing aprobada. No se suman reejecuciones intermedias. Sin migraciones, sin cierre de DT y sin lanzamiento.

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

admin-oidc-db-lab.php: 82 aserciones PASS (admin y federación combinados, 49547890769). TOTP cifrado, bloqueo replay, sesión base, rol financiero, creación y CAS de precios, rechazo de solapamiento, revocación. Relojes TOTP congelados sólo en sesión SQL sintética. No certifica moderación, campañas completas, RBAC HTTP ni operación real.

## Aceptación persistente — 2026-12-15

El laboratorio publication-admin usa TOTP real y adaptadores PDO de admin, catálogo, precios, ofertas y moderación sobre 001 y borradores pertinentes 013–016 aislados. Comprueba CAS, solapamiento de campaña, switch de gratuidad, revocación de derecho con retirada, suspensión y reactivación sin republicación, auditoría e inventarios. CI 49562815650: lab de 214 aserciones (incluye Studio, HTTP y billing; no son 214 exclusivamente admin). No prueba credenciales administrativas de producción, grants de escritura mínimos por rol ni MFA externa.
