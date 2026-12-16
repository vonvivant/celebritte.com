# 31 — Panel privado del organizador

## 2026-12-16 — evidencia y dependencias actuales

CI 49837568763/153562051840 y 49838529270/153565458818 validan 66 aserciones del montaje restringido, incluidos CRUD, CAS, RSVP, denegaciones, revocación y ruta de laboratorio. La combinación de todas las características opcionales aún no tiene prueba SQL integral; no hay TLS real.

## 2026-12-16 — separación del organizador

`OrganizerBootstrap::assembleRestricted` exige conexiones independientes para lectura, RSVP y contenido, y una cuarta opcional para gestión de eventos. Audita cada perfil, incluido el conjunto de características habilitadas, antes de crear el router; `production()` rechaza la configuración de una sola cuenta. `assemble()` se conserva para fixtures aislados sin acreditación de permisos. No abre la entrada pública.

Estado vigente v0.62.0: panel privado del organizador y flujos de invitados RSVP, mensajes y deseos integrados en laboratorio con adaptadores PDO, outbox y moderación. Borradores SQL 002–004 y 008–010 sin aplicar; SMTP real y rutas de producción no habilitados. [Evidencia vigente](70-estado-vigente.md). El estado 0.19.0 corresponde al núcleo GoalProgress histórico. No desplegar.

## Acceso y navegación

Cada evento de un mismo anfitrión tiene panel privado propio en /app/eventos/{id}. No es /admin, ni concede privilegios globales. El dueño activo y verificado administra su evento; colaboradores sólo con membresía activa y capacidad explícita para invitados, mensajes, agenda, objetivos o wishlist. Permisos por evento y workspace en cada lectura, modificación, exportación y job. No confiar en IDs, contadores, roles o flags del cliente. Proteger con sesión, CSRF, cuotas, revalidación y pruebas A/B. No indexar, cachear públicamente ni exponer PII en OG/sitemap.

## Dashboard y bandeja

Dashboard muestra personas invitadas, confirmadas (incluidos acompañantes autorizados), rechazadas y pendientes; distinguir personas de invitaciones/familias y no duplicar acompañantes por reenvío o reintento. RSVP admite cambio de estado, cupos y fecha de respuesta; revalidar permisos/cupo y deduplicar en transacción. Los datos de contacto y preferencias alimentarias son privados y minimizados. Bandeja interna con mensajes privados y buenos deseos en categorías distintas, fecha, no leídos, búsqueda/filtros, moderación, estados de archivo y borrado según retención. Deseos sólo visibles a invitados si el anfitrión opta por ello, existe autorización y moderación aprobada; mensajes privados nunca publicados automáticamente. Exportaciones autorizadas y CSV seguro. Evitar spam, contenido activo e IDOR.

## Notificaciones

Por cada confirmación, cambio de RSVP, mensaje, deseo y notificación relevante, crear evento interno durable y una notificación por email al organizador. Destino por defecto: correo verificado del dueño; colaboradores/destinos adicionales sólo con autorización y verificación explícitas. No permitir que invitado elija destinatario. Outbox atómico con escritura de origen y dedupe por evento/ocurrencia/destinatario; revalidar permiso, estado, destino y supresión antes de despachar. Plantillas ES/EN/PT, asunto y cuerpo con información mínima, sin secretos ni texto privado por defecto, enlace al panel autenticado. No enviar contraseña, bearer o credencial de invitado. SMTP con retry limitado, lease, alertas, estado ambiguo separado y métricas honestas; fallo de email no elimina RSVP ni bandeja. Evitar bombardear al organizador mediante límites de ingreso y políticas de agrupación sólo si éste las elige; por defecto se notifica cada evento válido. No mezclar notificación con correo comercial o invitaciones Remember. Sin envío real todavía.

## Cronograma

CRUD de actividades con título, descripción, fecha/hora de inicio y fin, ubicación opcional, orden y visibilidad (privado organizador por defecto, invitados autorizados opcionalmente). Zona IANA y timestamps UTC; admitir cambio de día, actividades simultáneas y señalar conflictos sin bloquearlos arbitrariamente. Versiones y revisión publicada coherentes con cambios del evento; no publicar datos privados ni revelar agenda por cache/ICS. Bloque opcional en editor; distinguir cronograma para invitados de tareas internas. Validación y persistencia pendientes.

## Goals sin pagos

- Asistencia: objetivo de personas editable por organizador, actual derivado de personas confirmadas y acompañantes autorizados desde RSVP persistido; correcciones auditadas al registro de asistencia, no inventar asistentes mediante el cálculo.
- Recaudación: meta e importe acumulado declarado manualmente por anfitrión; faltante, excedente y barra. No afirmar que el dinero fue recibido o verificado por Celebritte.
- Casamientos: valor de referencia por tarjeta y cantidad (unidad configurable: persona/tarjeta/familia), total estimado y monto cubierto declarado. Es un objetivo informativo, no monto debido por invitado. Separar valor de referencia de aporte de costo de impresión de tarjetas físicas; presupuesto de impresión futuro con cantidades y costos propios. No sumar automáticamente goals para evitar doble conteo. No solicitar dinero ni habilitar pago.
- Goals privados por defecto. Cualquier visualización voluntaria para invitados requiere consentimiento/visibilidad explícitos y datos agregados; no exponer importes por persona. La cuenta organizadora puede actualizar metas y valores declarados con historial actor/fecha/versión y control de concurrencia. No existe checkout, pedido, cartera, saldo, deuda, pago, comisión, transferencia, recaudación efectiva ni integración Mercado Pago por goals. Billing de Celebritte permanece separado.

GoalProgress::guests, fundraising y weddingCards son cálculos puros sobre datos confiables, no permisos ni persistencia. Enteros no negativos; objetivo positivo o null deshabilitado, tarjeta con producto cero deshabilita meta. Máximo provisional 1.000.000 personas/unidades y 1.000.000.000.000 unidades monetarias menores; validar producto antes de multiplicar, PHP 64 bits requerido. Código de moneda de tres mayúsculas: sintaxis únicamente; futuro caller valida moneda soportada, exponente y formato locale. Sin conversión monetaria ni float. Devuelve objetivo, actual, faltante, excedente, basisPoints truncados y acotados 0–10000; ausencia de objetivo retorna null para progreso/faltante/excedente. No se deducen importes entre metas.

## Wishlist

Lista editable de regalos/experiencias deseados, separada de mensajes y buenos deseos escritos: nombre, descripción, imagen autorizada, cantidad, prioridad, enlace externo opcional validado y estados deseado/reservado/recibido. Propietario controla visibilidad privada o para invitados. Reservas por invitado son una extensión propuesta con validación de cupo y concurrencia; no revelar identidad del reservante salvo permiso. No pagos, compra ni marketplace. No usar URL externa arbitraria como fetch del servidor. Moderación, accesibilidad e i18n.

## Aceptación y evidencia

F3: panel, RSVP, mensajes/deseos y permisos; F5: email, agenda, goals, wishlist y editor; gate básico F6. F7 conserva gestión avanzada. DT-057/058/059 abiertas, no sustituir gates previos de identidad, MariaDB, SMTP, Hostinger y 310 plantillas. Probar aislamiento A/B, roles revocados, replay y concurrencia RSVP, dedupe y fallos SMTP, cambios de fecha/zona, visibilidad, límites de importes, moneda, historial y ausencia de cualquier orden/pago generado por goals. Demo sólo fixtures sin email ni RSVP real. PHP 8.4.24: lint de GoalProgress.php y tests/goal_progress.php, 93 aserciones aprobadas y hashes cotejados; 5.050 anteriores no reejecutadas, 5.143 acumuladas. No DB, UI, SMTP ni HTTP nuevos probados. Bootstrap F1 sigue pendiente.

## Actualización 0.20.0
Sin cambios al panel ni GoalProgress. Bootstrap de login/logout es dependencia de identidad futura, no concede capacidades del organizador. RSVP, mensajes/deseos, emails, agenda, goals sin pagos y wishlist mantienen alcance de lanzamiento; DT-057/058/059 abiertas.

## Actualización 0.21.0
Sin cambios al panel ni GoalProgress. El bootstrap de identidad ya fue ejecutado con store simulado, pero no concede autorización del panel ni acredita persistencia. Se mantienen RSVP, mensajes, deseos, notificaciones email, cronograma, goals manuales sin pagos y wishlist como requisitos de lanzamiento. DT-057/058/059 abiertas.

## Actualización 0.22.0
Sin cambios al panel o GoalProgress. El smoke de identidad no acredita persistencia de cuentas ni autorización del organizador. Mantener RSVP, bandeja, emails, cronograma, goals sin pagos y wishlist como requisitos de lanzamiento.

## Actualización 0.23.0
Sin cambios a panel o GoalProgress. Aprovisionar identidad no autoriza recursos del organizador. Se mantienen RSVP, mensajes/deseos, notificaciones email, cronograma, goals manuales sin pagos y wishlist como requisitos de lanzamiento.

## Actualización 0.24.0
Sin cambios a panel ni GoalProgress. Entrada bloqueada no permite acceder a eventos o al panel; RSVP, mensajes, deseos, correo, cronograma, wishlist y goals manuales sin pagos siguen requisitos de lanzamiento.

## Actualización 0.25.0
Sin cambios a panel o GoalProgress. Se mantienen RSVP, mensajes/deseos, email, cronograma, objetivos sin pagos y wishlist como requisitos de lanzamiento.

## Actualización 0.26.0
Sin cambios a GoalProgress ni al panel. La auditoría de FK iniciales no acredita permisos de anfitrión, datos de RSVP o notificaciones. Se conservan cronograma, deseos, wishlist y objetivos sin pagos.

## Actualización 0.27.0
Sin cambios al panel ni GoalProgress. La auditoría de 001 no acredita persistencia de RSVP, mensajes/deseos, cronograma, wishlist, metas o notificaciones; requisitos intactos y sin pagos para goals.

## Actualización 0.28.0
Sin cambios al panel ni GoalProgress. Se conservan RSVP, mensajes, deseos, emails, agenda, wishlist y objetivos informativos sin pagos; auditoría de 001 no acredita permisos o persistencia del panel.

## Actualización 0.29.0
Sin cambios al panel ni GoalProgress. El contrato de permisos de login/logout no autoriza datos del organizador. RSVP, mensajes/deseos, email, cronograma, wishlist y goals manuales sin pagos siguen requisitos.

## Actualización 0.30.0
Sin cambios al panel ni GoalProgress. RSVP, mensajes, buenos deseos, emails, agenda, wishlist y metas informativas sin pagos conservan alcance y prioridades; el laboratorio sólo cubre sesiones.

## Actualización 0.31.0
El editor piloto incluye bloques visuales de agenda, RSVP, deseos y wishlist sin efectos externos. No sustituye panel, bandeja, metas, correos, autorización o persistencia. Se mantienen objetivos informativos sin pagos.

## Actualización 0.32.0
La mejora de invitaciones no equivale a panel del organizador. Se mantienen RSVP, mensajes, deseos, notificaciones por email, cronograma, wishlist y goals informativos sin pagos; persistencia y autorización pendientes.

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


## Requisito transversal vigente — PHP 8.5
PHP 8.5.x de 64 bits es obligatorio en desarrollo, QA y producción. Runner y preflight lo exigen; 10 pruebas de política aprobadas en PHP 8.4.24, evidencia histórica, no certificación 8.5. Ver [10-qa-operaciones.md](10-qa-operaciones.md), [14-hostinger.md](14-hostinger.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No cambia el contrato funcional ni acredita despliegue. NO-GO.


## Persistencia experimental y política de entrega
Borrador 002 fuera de migraciones activas: settings/invitaciones/agenda/wishlist/inbox/outbox con scope compuesto, versión y unique de intención. Lectura PDO: propietario activo/verificado y membresía OWNER, snapshot read-only repeatable-read, límites 5000 invitaciones, 500 agenda/wishlist, 1000 inbox; error en exceso, nunca truncamiento silencioso. Escritura RSVP owner-only: lock de cuenta/membresía/evento/invitación, CAS, valida capacidad, UNCHANGED sin outbox, actualización e intención atómicas. Actor viene de sesión, nunca request. No blind retry tras commit ambiguo. No invitado/colaborador aún. OutboxPolicy: cinco esperas (60,300,1800,7200,21600 s), máximo seis intentos, AMBIGUOUS para SMTP incierto; lease vencido requiere cuarentena, no reenvío automático. La evolución posterior añade el adaptador con fencing, la API privada y la UI de laboratorio (ver contrato vigente abajo); faltan worker/SMTP, schema/grants reales y CRUD restante. 50 checks PHP con 8.4 (18+15+17); sin motor real ni PHP 8.5. Ver 70.

## Contrato vigente de integración privada

GET /organizer/{workspace}/{event}: dashboard, versiones decimales exactas y tokens CSRF separados. POST /organizer/{workspace}/{event}/rsvp/{invitation}: csrf, version, status, confirmed; límite 2048 bytes. POST /organizer/{workspace}/{event}/{schedule|wishlist|inbox|invitation}/{id}: csrf (valor contentCsrf del GET), op, version y campos permitidos; límite 20000 bytes. Crear con versión 0; actualizar/eliminar con versión positiva de hasta 18 dígitos, inferior al máximo reservado 999999999999999999. Agenda: título, inicio/fin UTC y visibilidad; wishlist: título, descripción, cantidad, prioridad, estado, visibilidad y enlace HTTPS opcional; bandeja: sólo actualizar moderación, lectura y archivo; invitación: crear, cambiar capacidad o eliminar si pendiente, sin reducir confirmados ni borrar respuestas finalizadas. Límites: 500 actividades, 500 deseos, 1000 mensajes en lectura, 5000 invitaciones y un millón de cupos. IDs hex de 32 caracteres, propietario activo/verificado, membresía OWNER y sesión revalidados bajo lock de evento, ámbito compuesto y CAS; RSVP e intención atómicos. 200 éxito, 400 entrada inválida, 403 sesión/CSRF/origen, 404 no autorizado/no encontrado, 405 método, 409 conflicto/límite, 411 longitud ausente, 413 exceso de bytes, 415 formato, 429 cuota, 503 fallo. Los nombres exactos de campos son title/start/end/visibility (agenda), title/description/quantity/priority/status/visibility/link (wishlist; link vacío equivale a null), moderation/read/archived (bandeja, flags 0/1), capacity (invitación). En delete sólo csrf/op/version. Host/HTTPS canónicos, sin forwarded, no-store/noindex, cuota HMAC global 120/min, GET 60/min y POST 20/min por IP y sesión. UI de laboratorio permite las operaciones, confirma borrados, recarga ante conflicto y limpia el DOM privado ante revocación. OrganizerBootstrap compone PDO real mediante configuración privada, sin montar rutas en public/index.php. 002 sigue borrador; no se ejecutó DDL.

Outbox conserva claim, lease/fencing, elegibilidad y cuarentena; pendientes worker/consentimiento/SMTP. PHP CLI 8.4.24, E_ALL y rechazo de diagnósticos: 14 suites del organizador reejecutadas, 340 comprobaciones aprobadas (acceso 18, router contenido 40, escritor contenido 45, dashboard 27, outbox 28, lectura 18, router RSVP 45, escritor RSVP 19, política outbox 18, agenda 14, wishlist 20, bandeja 18, resumen RSVP 15, intención 15). Configuración privada: 11 comprobaciones adicionales. Chromium sin red con puente HTTP a PHP loopback: CRUD de agenda y wishlist, moderación, lectura, cupos, RSVP, versión >2^53, conflicto, revocación, texto literal y 320px. Sin servidor MariaDB ni TLS real; el ejercicio desechable de DB pasó lint y rechazo de argumentos incorrectos, no ejecución SQL. No aceptación PHP 8.5 ni release integral.

## Preferencias y meta de asistencia

GET devuelve `settings` con `guestTarget` (null o entero 1–1000000), `shareWishes` (booleano) y `version` decimal como cadena; sin fila, null/false/"0". POST `/organizer/{workspace}/{event}/settings/{event}` exige el mismo ID de evento en ambos segmentos, `csrf` de contenido, `op=create|update`, `version` decimal (0 para crear, positiva para actualizar, máximo reservado), `guestTarget` vacío o entero positivo, `shareWishes=0|1`. No admite delete. Revalida sesión y membresía OWNER dentro de transacción, serializa mediante lock de evento y CAS; 409 ante conflicto. La preferencia de compartir deseos aprobados no concede acceso a invitados ni publica contenido.

El panel permite guardar y actualizar ambos valores, refresca el progreso a partir del snapshot y mantiene la versión en cadena. No se modifica 002. PHP 8.4.24: 191 comprobaciones ejecutadas sobre los blobs exactos de las cinco suites afectadas (settings 41, lectura 23, router contenido 50, dashboard 31, escritor contenido 46); 50 adicionales del backup offline, total 241 de esta intervención. No sumar a las 340 históricas como una única corrida. Sintaxis JS del panel verificada en V8; regresión Chromium ampliada y casos MariaDB preparados, no ejecutados. Sin aceptación PHP 8.5 ni SQL real.

Faltan metas monetarias, alta de eventos, invitados y colaboradores, envío y aceptación SQL real. [Estado vigente](70-estado-vigente.md).


## Procesamiento del outbox

El worker aplica cuarentena, reclama hasta 100 intenciones, revalida elegibilidad dos veces y resuelve al destinatario autorizado con el fence en la última consulta, genera contenido mínimo localizado y completa con fencing. Sólo las fallas inequívocas antes del envío o resultados explícitamente seguros pueden reintentarse; excepción de transporte se trata como ambigua. Resolver PDO disponible en borrador 003; sin SMTP real ni cron habilitados. [72](72-worker-outbox.md).

Transporte SMTP de TLS implícito (TLS 1.2/1.3, verificación de CA y hostname, AUTH PLAIN sólo dentro de TLS, MIME UTF-8/base64, tiempo acotado de I/O y clasificación de resultado final DATA). 55 comprobaciones ejecutadas en PHP 8.4.24 y servidor TLS sintético loopback; blobs exactos cotejados. No SMTP externo, no credenciales reales, no resolver persistente ni cron. El timeout de DNS del sistema puede exceder el plazo interno; no garantiza exactly-once. Ver [contrato](72-worker-outbox.md). DT-058 abierto.


## Preferencia de avisos por correo

El ensamblaje explícito de laboratorio 003 proyecta `notifications:{enabled,version}`; versión decimal como cadena. POST `/organizer/{workspace}/{event}/notifications/{event}` con CSRF de contenido, op=create/update, version y enabled=0|1. No acepta email, no delete, no habilitación por defecto. La UI sólo aparece si hay proyección. [74](74-consentimiento-avisos.md).


## Metas monetarias privadas — 004

GET agrega `moneyGoals` sólo cuando el ensamblaje lo habilita. POST `/organizer/{workspace}/{event}/money-goals/{event}` usa CSRF de contenido, op=create|update, version y siete campos exactos: currency, fundTarget (vacío=null), fundDeclared, cardUnit, cardQuantity, cardDeclared, cardBasis. Importes en unidades menores, sin floats; moneda fija desde creación. Revisión auditada con actor y timestamp de DB. No pagos. [76](76-metas-monetarias.md).


## Listado y gestión de eventos propios

La capacidad opcional de eventos usa `/owner-events/{workspace}` (GET/POST) y `/owner-events/{workspace}/{event}` (POST). El panel de evento permanece separado. Crear/editar/archivar borradores no publica ni genera pagos. [77](77-eventos-propios.md).

## Descarga del cronograma

En el panel de laboratorio, con actividades disponibles, aparece Descargar cronograma (.ics). Incluye las actividades privadas y de invitados visibles al propietario; la autorización se verifica nuevamente en el GET. No incluye invitados, inbox, metas o enlaces. [79](79-cronograma-ics.md).

El cronograma de propietario incorpora conversor local explícito: zona IANA, fecha 2000–2100, segundos, selección primera/última ocurrencia ante hora repetida y rechazo de horas inexistentes. Enumeración de offsets de minuto en ±14h y verificación de campos mediante Intl/ICU, sin usar la zona implícita del servidor. Carga UTC existente con roundtrip, aplica ambos campos sólo si el intervalo es válido; no guarda hasta pulsar Guardar/Crear. Persiste UTC como antes: la zona elegida no queda guardada ni se reinterpreta automáticamente. No cambia esquema, router, autorización, ni el ICS. Depende de datos IANA del navegador; no certifica reglas futuras ni offsets históricos subminuto. Ver [81](81-horario-local-cronograma.md).


## Incremento: CSV privado de asistencia

Exportación privada RSVP CSV desde el panel y GET exacto `/organizer/{workspace}/{event}/rsvp.csv`: sesión, origen, cuota y snapshot autorizado del propietario reutilizados; no-store, attachment fijo, hasta 5.000 filas y 512 KiB. Columnas ASCII fijas, ID prefijado `id:`, status y conteos coherentes con RsvpSummary; sin contactos, texto libre, tokens ni versiones. CSV vacío con encabezado; errores sin attachment. PHP 8.4.24 E_ALL: 20 comprobaciones del renderer y lint de renderer/suite aprobados; pruebas de router ampliadas no ejecutadas aquí. Sin aceptación PHP 8.5, HTTP/browser, MariaDB ni acceso público. DT-057 sigue abierta.


## Incremento: búsqueda y filtros de asistencia/bandeja

Panel propietario: búsqueda de invitaciones por ID y filtro RSVP; búsqueda textual de mensajes insensible a mayúsculas/acentos y filtros combinables por tipo, moderación, lectura y archivo. Fecha UTC y estado visibles, contador accesible y limpieza. Sólo snapshot privado cargado; no persistencia, solicitudes adicionales ni markup de usuario. Ocultar conserva formularios sin guardar; recarga limpia la vista antes de revalidar sesión y reconstruir datos. Fragmento 9cbd83671a09059a6a4793b470b844e44cbf21f7: 18 comprobaciones Chromium aislado (incluida edición conservada, cero coincidencias y texto literal) y JS completo compilado V8. Suite HTTP/browser integrada ampliada, no ejecutada; DT-057 abierto por aceptación de DB, permisos A/B reales y flujo de invitados.


## Incremento: CSV privado de wishlist

GET privado /organizer/{workspace}/{event}/wishlist.csv, mismo snapshot y cuota de propietario, no-store y attachment fijo. Hasta 500 ítems/3 MiB; columnas ID, título, descripción, cantidad, prioridad, estado y visibilidad. Prefijos visibles id:/text: y comillas CSV duplicadas para impedir interpretación de fórmulas al abrir el archivo; no exportar URLs, versiones ni actor. Incluye texto privado, no compartir sin autorización. 28 comprobaciones PHP 8.4.24 E_ALL con Wishlist real (blob cotejado), lint de renderer/suite y compilación JS aprobados. Router/HTTP ampliados sin ejecutar; falta aceptación 8.5/MariaDB. DT-059 abierta.


RSVP invitado familiar: almacenamiento y outbox implementados en laboratorio; [contrato y pruebas](13-contrato-publicacion.md). Pendiente transporte, UI y aceptación SQL real.


RSVP de invitado ya dispone de transporte de laboratorio con CSRF específico y cuota; ver [13](13-contrato-publicacion.md). No activa rutas públicas ni envía correo.


Micrositio invitado incorpora respuesta familiar por cupo y CAS; [contrato y evidencia](13-contrato-publicacion.md). La notificación se encola, no se envía desde la petición.


Almacén de mensajes y deseos invitados con dedupe, moderación y outbox disponible en laboratorio; [contrato y pruebas](13-contrato-publicacion.md). Sin aplicación de 010 ni cierre DT-005/006/016/042/057/058.


Bandeja invitada integrada con API paginada y CSRF específico; ver [13](13-contrato-publicacion.md).


Micrositio invitado integra mensajes y deseos con moderación, paginación y reintento idempotente en memoria; [contrato y evidencia](13-contrato-publicacion.md).


## Incremento — agenda y lista de deseos de invitados

Agenda y wishlist dinámicas de invitado: GET /guest-event-lab/{workspace}/{event}/details, sólo lectura, no-store, cuota GET existente y snapshot repeatable-read con derecho vigente y grant cuando la visibilidad lo exige. Se consultan únicamente filas guests del mismo evento; en evento PUBLIC son visibles a visitantes públicos. Proyección sin IDs, versiones, actores ni prioridades; máximo 500 filas por colección, fechas UTC, enlaces HTTPS sin credenciales, sin reserva ni compra. Botones de consulta en bloques agenda/gifts, texto literal, se descarta el resultado al recargar o cambiar vista. No se cambia DDL ni entrada pública. Renderer generado y 1056 comprobaciones estructurales V8 con DOM doble aprobadas; casos PDO/router nuevos aún no ejecutados en PHP. Falta MariaDB/8.5, navegador integral, traducciones y aceptación de política comercial; DT-005/006/057/059 abiertas.


### Verificación de agenda y wishlist

PHP 8.4.24 E_ALL: 19 comprobaciones de proyección pura aprobadas y lint de EventSchedule, Wishlist y PdoGuestDetails sobre blobs cotejados con Git. Suite incorporada al runner (sólo cambia la ruta relativa de require respecto de la copia local). Compilación JS del panel organizador aprobada; se agregó advertencia de visibilidad: los elementos compartidos en un evento público se exponen a sus visitantes. Pruebas PDO/router/montaje nuevas no reejecutadas; prueba aislada adicional del cliente no completada por ausencia de API URL en el entorno V8 del conector; navegador real y MariaDB pendientes. Sin cierre de DT ni activación pública.


## Recuperación manual de identificador de envío

El formulario emite un ID de reintento aleatorio de 128 bits antes de enviar. El invitado puede guardarlo manualmente y, con la misma credencial, volver a ingresar ese ID, tipo y texto exacto después de cerrar/reabrir. El servidor conserva la comprobación de hash e idempotencia por grant: mismo ID y contenido es replay, mismo ID y contenido distinto es conflicto si existe recibo. No guarda mensaje, hash ni código en almacenamiento local, no usa URL y no concede acceso; no es un sistema de recuperación automática. ID inválido bloquea POST, el campo queda de sólo lectura durante un envío incierto, éxito/descartar renuevan el ID. Regresión Chromium ampliada, aún no ejecutada. Renderer regenerado, compilación y 1056 checks estructurales V8 aprobados (regresión repetida, no sumar). El test aislado de agenda/wishlist se completó en Node 22 con 13 checks aprobados sobre funciones copiadas del cliente, DOM/API dobles y URL nativa; se añade al runner integral. Pendientes navegador integral, recuperación automática segura y SQL real; sin cierre de DT ni activación pública.

## Incremento — previsualización de recordatorios y descargas

El panel muestra Remember sólo si dashboard incluye rememberCsrf. Formulario para recurrencias y fecha relativa a actividad del cronograma; devuelve instante UTC o razón de omisión. No persiste ni envía; denegación limpia datos privados. Emisor acepta ICS y dos CSV con pareja de MIME y nombre exactos, corrigiendo el rechazo anterior. Prueba SAPI focalizada con fixture sintético; flujo real con DB y navegador pendiente. Contrato en [82](82-remember-preview.md).

## Incremento — fecha principal, reglas y consentimiento

Fecha principal privada con inicio/fin UTC canónicos y zona IANA explícita (2000–2100), revisiones y borrado lógico. Remember admite ancla de evento o actividad, reglas persistentes versionadas y eliminación irreversible del ID. Consentimiento independiente vinculado al propietario activo y correo verificado; no recibe direcciones del cliente. Materialización manual de ocurrencias debidas en ventana de 900 s, con identidad estable por regla/ordinal, transacción y dedupe. Exportación privada de fecha principal ICS con UID separado y SEQUENCE de fecha. Cuatro borradores SQL 018–021 sin aplicar; flags de laboratorio independientes y desactivados por defecto. No se conecta la materialización al outbox de entrega, no se programa cron ni se envía correo. Dashboard expone eventTiming/eventTitle, rememberRules y rememberConsent sólo con flags correspondientes. Formularios usan CSRF de contenido y versiones decimales; preview mantiene rememberCsrf separado. Rutas exactas, campos y CLI en [83](83-remember-persistencia.md).

## Incremento — historial Remember

Con flag rememberHistory, dashboard devuelve rememberHistory.items (hasta 100) y hasMore. Filtra al propietario actual, valida identidad de ocurrencia/orden/estado, muestra nombre de revisión histórica, instante UTC, estado e intentos; no expone correo, keys, tokens o IDs internos. SENT se representa SMTP_ACCEPTED, no recibido. El panel no ejecuta correo; reglas y consentimiento conservan mutaciones privadas. [84](84-remember-entrega.md).

## Preferencias globales de correo opcional

Flag mailSuppression de OrganizerBootstrap::assemble, false por defecto. Snapshot propietario incluye mailSuppressed booleano, sin dirección, hash ni motivo. Panel muestra aviso en notificaciones y Remember cuando true; las preferencias locales pueden editarse pero no levantan bloqueo global. No se devuelve este estado a invitados. Ver [85](85-correo-supresion-baja.md).

## Ciclo de página privada

Al abandonar la vista (pagehide), se invalidan lecturas, mutaciones RSVP/contenido y previsualización Remember pendientes; se eliminan tokens CSRF y DOM de los datos privados. Las continuaciones, errores y finally de la época anterior no pueden modificar la vista restaurada. pageshow persistido obliga a nueva lectura autorizada. No cancela una transacción ya iniciada ni sincroniza datos entre pestañas; el servidor conserva CAS y autorización por operación. Regresión Chromium controlada añadida al runner, pendiente evidencia del recorrido completo y BFCache real.

## Evidencia de motor real y reparación Remember — 2026-12-15

CI 49462508319 aprobó organizer-db-lab y remember-db-lab (139 aserciones del último), más fecha publicada. La proyección privada puede abrir una regla absoluta anterior al límite UTC para corregirla o archivarla bajo CAS; no produce ocurrencias ni autoriza correo. Se mantiene bloqueo de datos malformados. El resto del evento no se bloquea por una regla canónica antigua. Ver [83](83-remember-persistencia.md) y [42](42-laboratorio-mariadb.md). Sin SMTP ni habilitación comercial.

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

Aceptación SQL invitados: 158 aserciones (49547890769). RSVP con CAS/cupo, buzón idempotente, deseos moderados, visibilidad agenda y wishlist, consentimiento e historial correo. RSVP y buzón de invitados vuelven a consultar reloj SQL inmediatamente antes de retornar datos protegidos o confirmar la transacción; límite mínimo entre derecho, concesión y sesión. Si vence, rollback incluso después de escrituras de RSVP/outbox o mensaje/recibo/outbox; si retrocede reloj, error cerrado. Ocho casos adicionales con PDO guionado; job SQL incluye ambas suites focalizadas. El recorrido SQL normal de invitados pasa en b5dd1b3; no prueba simultaneidad real durante expiración.

## Carreras SQL — 2026-12-15

En el lab guest, dos procesos con conexiones independientes compiten por el mismo código, versión RSVP y request de buzón: exactamente un canje, un UPDATED frente a CONFLICT, un SUBMITTED frente a ALREADY_SUBMITTED. Comprueba filas y outbox, no envía correo. 166 aserciones totales de guest en 49562815650 (ocho nuevas respecto de 158). No implica carga masiva ni entrega SMTP.

### Integración simultánea del organizador (2026-12-16)

Se añade ejercicio con todas las opciones activas, máscaras `organizer_read_127` y `organizer_content_31`, RSVP y eventos independientes. Reutiliza el esquema Remember descartable con borradores 003 y 004 fijados por hash. Prueba alta, metas, consentimientos, fecha principal, reglas relativas a fecha y actividad, historial persistente, proyección HTTP, CAS y rechazo de permisos de cola e historial. No se activa cron ni SMTP; pendiente evidencia de CI de esta revisión.
