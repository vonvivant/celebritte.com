# 05 — Mercado Pago y publicación

## 2026-12-16 — actualización de integración

Usar `BillingLabEntry::dispatchRestricted`, con factory de owner y de webhook separadas; sin factory correspondiente la operación responde 503. Cinco perfiles de facturación del dueño y servidor compartido verificados con 69 aserciones en 49870561090. No se efectuaron cobros ni POST a proveedor real.


> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Checkout Pro hospedado propuesto; comprobar contrato y disponibilidad por país/cuenta (Orders o Preferences, no mezclarlos), monedas, impuestos, comisiones y métodos. Separar sandbox/prod. No almacenar tarjetas ni CVV. LATAM no implica una única cuenta que cobre legalmente en todos los mercados; habilitar país/moneda sólo tras verificación.

1. Cliente autenticado elige evento propio, plan y extras; permiso, quote server-side, price_version, cupón, moneda y cupos. Orden snapshot única; lock para evitar doble compra accidental.
2. Crear orden remota con referencia local única, metadata mínima y clave idempotente estable por intento; reutilizarla en retry. Validar redirect HTTPS de proveedor autorizado; persistir respuesta sin secretos.
3. Retorno muestra estado consultado al servidor, nunca habilita por query; polling acotado.
4. Webhook: firma conforme producto, headers y canonical exactos, timestamp/replay, comparación constante, método/cuerpo/rate limit. Inbox durable deduplicado; éxito sólo tras aceptación durable. Payload no acredita pago; invalidaciones auditadas sin secretos.
5. Worker consulta API oficial; validar recurso, referencia, merchant/cuenta, entorno, monto, moneda, estado final y orden. Desconocido/mismatch -> REVIEW. Pendiente no concede.
6. Transacción/lock: registrar pago único, estado, entitlement único y outbox, cupón; retry no duplica derecho, correo o cobro. Si intención explícita de publicar, validar revisión y permiso; si no conservar borrador con derecho. Flujo gratuito interno separado con autorización, límites y auditoría.
7. Conciliación periódica, backoff, dead-letter, alertas, estado autoritativo y transiciones válidas; webhook viejo no revierte devolución.
8. Reembolso/contracargo auditado, suspensión/revocación según política contractual, preservar exportación/retención. Duplicados reales a revisión finanzas. Reembolso con permiso, MFA, límite saldo; consultar resultado.

## QA
Aprobado, pendiente, rechazado, expirado, cancelado, devolución parcial/total, contracargo, timeout ambiguo, doble clic y concurrencia, firma falsa o monto incorrecto, cuenta/moneda/entorno equivocado, replay, out-of-order, retorno falso, crash/retry, cambio precio, cupón concurrente, vencimiento y revocación. Cero publicación sin derecho y cero concesión duplicada; sandbox y pruebas controladas antes de producción; aprobación financiera y rollback.
El núcleo sólo consume derecho activo confiable; no verifica pagos ni concede derechos. Integración, ledger y sandbox pendientes.

## Actualización 0.4.0
Sin cambios en contrato de Mercado Pago. DDL events incluye lifecycle, visibility y policy_version, pero no ledger, revisión ni entitlement: no habilitar publicación mediante actualización directa de lifecycle. Billing sigue P0.

## Actualización 0.5.0
Sin cambio en reglas de facturación y entitlement. La futura persistencia usará PDO parametrizado y transacciones; falta validar MariaDB y locks reales, no hay tablas billing/ledger ni API Mercado Pago. No habilitar publicación por el éxito de un probe de DB.

## Actualización 0.6.0
Ledger de schema no es ledger financiero ni acredita pago. Sin tablas de facturación, órdenes ni derechos. Futuras migraciones requieren revisión y pruebas reales.

## Actualización 0.7.0
Alta de usuario/espacio no concede entitlements ni cobro; no utilizar propietario de workspace como prueba de pago. Sigue pendiente billing, webhooks, planes/precios y acceso de pago. Sin cambios de mercado o checkout.

## Actualización 0.8.0
Verificar correo no activa un evento ni crea derecho financiero. Sin cambios en Mercado Pago, precios, cupones, estados o conciliación.

## Actualización 0.9.0
Autenticación identifica cuenta; no acredita derecho de publicación ni pago. Checkout exigirá autorización actual del evento, sesión y CSRF; sin cambios en billing.

## Actualización 0.10.0
La recuperación invalida sesiones anteriores, pero no modifica pagos, derechos ni precios. Checkout futuro debe resolver sesión vigente y autorización actual antes de mutaciones; carreras con reset requieren pruebas reales.

## Actualización 0.11.0
Compartir, tarjetas y calendario no crean un entitlement. Para un evento real público, el núcleo exige Policy::isLive (PUBLISHED, derecho activo, revisión publicada) más PUBLIC; no cobrar por cada tarjeta, QR o enlace. Demo sintética separada prevista. Enlace de tarjeta no sustituye validación de derecho/privacidad en destino. No cambia integración Mercado Pago.

## Actualización 0.12.0
El rate limiter actual sólo cubre acciones de identidad enumeradas, no checkout, pagos, callbacks o webhooks. No compartir estos presupuestos con Mercado Pago ni bloquear notificaciones legítimas indiscriminadamente. Billing requiere límites y dedupe propios. Sin cambios de entitlement o precios.

## Actualización 0.13.0
CSRF de cliente no aplica a webhook Mercado Pago. Futuros checkout/mutaciones de usuario requerirán acción explícita, CSRF y autorización; webhook requiere firma y reglas propias. El helper sólo permite acciones enumeradas de identidad y logout. Sin cambios de billing.

## Actualización 0.14.0
No se reutilizan los scopes login/logout para checkout o Mercado Pago. Gateway no concede entitlement ni autorización sobre órdenes. Sin cambios de cobro.

## Actualización 0.15.0
El parser de identidad no admite callbacks/webhooks ni checkout; Mercado Pago necesitará parsing, firma y deduplicación específicos. No cambia derechos ni cobros.

## Actualización 0.16.0
No se habilitaron rutas de pago ni callbacks. El adaptador POST de identidad no debe reutilizarse para webhooks o checkout sin sus propios contratos de autenticidad, autorización e idempotencia.

## Actualización 0.17.0
Formularios de login/logout no autorizan pago ni publicación. No reutilizar scopes CSRF o preauth de identidad como credenciales de checkout ni callbacks. Sin cambios comerciales o de billing.

## Actualización 0.18.0
Router de identidad no admite rutas de cobro o webhooks. No reutilizar su emisor como contrato de Mercado Pago sin diseño específico. Entitlements y precios sin cambios.

## Actualización 0.19.0
Los goals del evento (recaudación declarada, valor de tarjeta de casamiento y referencia de costo) son exclusivamente organizativos. No checkout, botón de pago, pedido, cuenta por cobrar, saldo financiero, conciliación, comisión, transferencia o integración MP para goals. Sólo el anfitrión autorizado actualiza importes declarados; separar recaudación de costo de impresión y evitar sumarlos automáticamente. Mercado Pago sigue sólo para prestaciones de Celebritte. Wishlist no vende ni procesa compras.

## Actualización 0.20.0
Las claves CSRF y cuotas del bootstrap son exclusivas de identidad; no reutilizar para Mercado Pago. Goals manuales y billing siguen separados. Sin cambios de pagos.

## Actualización 0.21.0
Sin cambios a billing ni Mercado Pago. La carga de identidad no incorpora rutas de pago o webhooks. Goals manuales del organizador siguen sin cobros.

## Actualización 0.22.0
Sin cambios a billing, Mercado Pago o goals. Smoke limitado a login/logout, sin llamadas a proveedores ni transacciones de pago.

## Actualización 0.23.0
El aprovisionador sólo genera claves de identidad y cuotas; no credenciales de Mercado Pago ni SMTP. Billing separado de objetivos informativos; sin cobros nuevos.

## Actualización 0.24.0
Entrada bloqueada no permite pagos, callbacks ni activación de eventos. El estado de publicación y los goals manuales siguen separados de billing; sin cambios.

## Actualización 0.25.0
Sin cambios a cobros, Mercado Pago o goals. IdentityEntry no admite rutas de pago.

## Actualización 0.26.0
Sin cambios de esquema de billing ni Mercado Pago. La auditoría cubre únicamente 001 y ledger; no autoriza derechos o cobros. Goals informativos separados.

## Actualización 0.27.0
No se modifica billing, órdenes, Mercado Pago ni goals informativos. Auditoría sólo de esquema inicial de identidad/tenancy y ledger.

## Actualización 0.28.0
Sin cambios a billing, Mercado Pago o goals; ledger de migraciones no es registro de pagos. No se procesan fondos por goals.

## Actualización 0.29.0
El contrato de grants sólo cubre login/logout; no habilita billing, Mercado Pago, cobros ni goals. No reutilizar esas credenciales para otros módulos.

## Actualización 0.30.0
Sin cambios a Mercado Pago, billing o goals informativos. Laboratorio de identidad no procesa pagos ni usa datos comerciales.

## Actualización 0.31.0
Studio piloto permite editar gratuitamente sin cuenta ni pago; no crea orden, derechos, publicación o cobros. Mantener billing separado del editor, tarjetas y goals.

## Actualización 0.32.0
Sin cambios de billing. Calidad visual exigida para los 310 diseños; objetivos económicos del panel siguen informativos, sin pagos.

## Actualización 0.33.0
Sin cambio de billing, duración o derechos por evento; 50 bases como meta comercial.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. Sin cambios en pagos o derechos.


## Actualización 0.38.0
Sin cambio de cobros o derechos. Se conserva la tarjeta de 0.37.0. Transiciones de Studio locales; sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
Sin cambios en precios o derechos. Ver 47. QA de demo aislada, no del subsistema productivo. NO-GO.


## Actualización 0.40.0
Sin cambios de derechos ni cobros; elección de tipografía incluida en la plantilla. Ver 48. No se descargaron paquetes ni se ejecutaron pruebas de navegador/PHP. NO-GO.


## Actualización 0.41.0
Sin cambio de pagos ni derechos. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Sin cambios en pagos.


## Actualización 0.43.0
Sin cambios en pagos o derechos. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
Sin cambios en pagos o derechos. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Sin cambios de pagos o derechos.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. Sin cambios de pagos o derechos.


## Actualización 0.47.0
Sin cambio en pagos o derechos. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Sin cambios de cobros.


## Actualización 0.49.0
Sin cambios de pagos ni derechos. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Sin cambios en pagos o derechos. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
Sin cambios de pagos ni derechos. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
Sin cambios de pagos ni derechos. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Sin cambio en pagos o derechos. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
Sin cambio en pagos o derechos. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
Sin cambio en pagos o derechos. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Sin cambios de pagos ni derechos. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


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


## Incremento: conciliación de pagos

Motor puro de conciliación de pago verificado: BillingOrderState/VerifiedPayment/PaymentReconciliation. Compara referencia de orden, merchant, entorno, moneda, total minor-unit e ID ya vinculado; distingue replay, revisión antigua, conflictos de timestamp de proveedor y regresiones de devolución. Sólo pendiente válido y aprobado produce decisión GRANT_ONCE; observación repetida no concede. Devolución total/contracargo emiten decisión de revocar; parcial/desconocido, estados inconsistentes, segundo pago o aprobación tardía van a revisión. REVIEW no modifica derechos automáticamente; requiere política y operador. observedAt es revisión de proveedor, no recepción. 44 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. No existe aún consulta autenticada Mercado Pago, mapping de estados oficial, inbox, ledger SQL, ni concesión/revocación real; decisiones no son efectos. DT-007/020/022 abiertas.


## Incremento: checkout interno

Checkout interno PDO sobre borrador 005: propietario activo y verificado, sesión vigente y evento permitido bajo lock; precio y adicionales resueltos en servidor, snapshot JSON y SHA-256, idempotencia por evento y request key con fingerprint, una orden abierta por evento, reserva de cupón por contador bloqueado y CAS en la misma transacción de alta. Cero sólo con doble autorización explícita. Crea DRAFT_ORDER, nunca cobra, concede derechos ni publica; no libera reserva por simple expiración. Antes de habilitar un proveedor debe existir transición durable a PENDING, idempotencia externa y cancelación segura; no hay aún API pública ni admin writer. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; no prueba concurrencia ni SQL real. 005 permanece en database/drafts, fuera del migrador activo. DT-007/009/020/022 abiertas.


## Incremento: cancelación local de orden

Cancelación interna DRAFT_ORDER por propietario vigente (también evento archivado), scope de workspace/evento/merchant/entorno/moneda, lock y CAS, liberación atómica del cupón y replay sin doble decremento. PENDING/REVIEW y otros estados no permiten cancelación local. Invariante obligatorio futuro: confirmar PENDING durable antes de cualquier despacho remoto. 45 comprobaciones de checkout (25 previas + 20 nuevas), PHP 8.4.24 E_ALL y lint, PDO simulado; falta prueba SQL real, concurrencia y exposición HTTP. No activa cobros ni derechos.


## Orden de integración restante (2026-12-13)

1. Aceptar 001 y 005 en MariaDB desechable; grants y pruebas de dos conexiones.
2. Administración de versiones inmutables, roles, precios/monedas y reglas gratuitas aprobadas por mercado.
3. Despacho durable PENDING antes de I/O, correlación e idempotencia proveedor; inbox de webhook y verificación autenticada.
4. Aplicar decisiones de conciliación dentro de transacción y ledger, derecho por evento una sola vez; revisión manual, contracargos y expiración.
5. HTTP/CSRF del propietario y admin, UI, sandbox y pruebas end-to-end; release sólo después de gates. Nunca liberar una reserva por simple timeout remoto.


## Incremento: despacho durable de orden local

PdoBillingDispatch::claim revalida propietario, sesión, evento, merchant/entorno/moneda, cotización canónica y aritmética histórica, scope y vigencia contra columnas persistidas; CAS DRAFT_ORDER→PENDING confirmado antes de permitir primer intento. Sólo CLAIMED devuelve referencia estable de orden; PENDING exige RECONCILE, sin reenvío ciego. Cero queda reservado para flujo interno gratuito; no publica, contacta proveedor ni libera cupones. El checksum no autentica un DB comprometido. 37 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint de tres archivos y hashes cotejados; SQL real, dispatcher Mercado Pago, reconciliación posterior a crash, ledger y derechos siguen pendientes. DT-007/020/022 abiertas; 005 permanece borrador.


## Incremento: conciliación transaccional y derechos pagados

Conciliación PDO interna con observación VerifiedPayment autenticada por futuro adaptador: lock de evento/orden, snapshot canónico, binding único por merchant/entorno/pago, ledger normalizado deduplicado, CAS y derecho pagado único por orden en una transacción. Aprobación concede duración cotizada desde procesamiento local confirmado; no publica. Devolución total/contracargo revocan sólo el derecho de la orden, cercan grants incrementando policy_version (suspensión segura si agotada); estados ambiguos se registran para revisión, no sobrescriben evidencia aceptada. Reserva de cupón no se libera por timeout ni rechazo remoto sin política final. 006 y claves compuestas de 005 son borradores, no se ejecutaron. 21 comprobaciones PHP 8.4.24 E_ALL, PDO simulado y lint, hashes exactos. Pendientes motor real, autorización de proveedor, inbox, operador de revisión, derechos gratuitos/renovación, snapshot de publicación, cuotas, concurrencia y rollback operativo. DT-007/022/005 abiertas.


## Incremento: publicación gratuita auditada

PdoFreePublication::grant: orden local de total cero, sesión/propietario actuales, flag global deshabilitado por defecto, precio habilitado con free_allowed y política versionada elegida por servidor. Vigencia, cupo total y por workspace bajo lock/CAS; derecho, auditoría y estado FREE_GRANTED atómicos, sin binding ni ledger de proveedor. Replay no afirma derecho vigente; nunca publica. 007 y cambios 005/006 fuera del migrador. 22 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; se ajustó lectura de órdenes y test de cancelación, no se reejecutó checkout en este incremento. Faltan administración RBAC, revocación gratuita auditada, lectura de derechos, SQL real y aprobación de reglas comerciales. Vigencia empieza al otorgar; cupo histórico por versión no se recicla por expiración. DT-022/007/009 abiertas.


## Incremento: snapshot de publicación y derechos

Lectura transaccional de derechos con evidencia: MAX de vigencias activas, scope workspace/evento/merchant/entorno, estado APPROVED más binding aprobado sin devolución, o FREE_GRANTED más auditoría coherente. PdoPublicationSnapshot obtiene dueño activo/verificado, membresía, ciclo de vida, privacidad, policy_version, reloj DB y puntero de revisión en snapshot repeatable-read/read-only; Policy decide live/index. 008 bosqueja revisiones inmutables y puntero con FK compuesta; no existe todavía escritor/validador de proyecto ni renderer autorizado. No usar el resultado fuera de su snapshot para conceder acceso; lectura de contenido y grants debe ocurrir en la misma transacción. 25 comprobaciones PHP 8.4.24 E_ALL, PDO simulado y Policy exacta, lint y hashes cotejados. SQL real/8.5, publicación, revisión, media y credenciales invitadas pendientes. DT-005/006/007/010/022 abiertas.


## Publicación explícita y retirada — 2026-12-13
PdoEventPublication: transición explícita bajo lock de evento y sesión OWNER vigente; valida revisión privada canónica, CAS de borrador y policy_version, derecho pagado/gratuito actual. Publicación actualiza puntero y política en una transacción; no-op estable, no indexación privada. Retirada elimina puntero sin exigir derecho vigente y bloquea republicación al alcanzar techo de versión; revisiones se conservan. Cualquier cambio real de revisión/visibilidad/indexación invalida grants previos mediante policy_version. 17 comprobaciones PHP 8.4.24 E_ALL con PDO simulado; lint y blobs cotejados. Sin ruta HTTP, render, SQL real ni autorización comercial.


## Adaptador Mercado Pago clásico (AR/ARS, no activado)

Se implementa transporte fijo HTTPS a api.mercadopago.com sin redirecciones ni proxy, respuesta acotada, creación de preferencia a partir de claim confirmado, importe decimal exacto, expiración, comprobación de referencia/vendedor y destino de checkout. Consulta autenticada de pagos normaliza estado, devolución, moneda, entorno y reloj del proveedor a VerifiedPayment. Firma HMAC del webhook con ID de query, request-id y timestamp en segundos o milisegundos, ventana de 300 s. No concede derechos por callback, no reintenta una creación incierta, no monta rutas ni realiza cobros. El producto Preferences clásico mantiene compatibilidad con el reconciliador por pago individual; documentación oficial recomienda Orders para nuevas integraciones, alternativa a decidir antes de activar y sin mezclar contratos. Referencias: https://www.mercadopago.com.ar/developers/es/reference/online-payments/checkout-pro-preferences/create-preference/post ; https://www.mercadopago.com.ar/developers/es/reference/online-payments/checkout-pro-preferences/get-payment/get ; https://www.mercadopago.com.ar/developers/es/docs/checkout-pro-preferences/additional-settings/optional-notifications . 49 checks PHP 8.4.24 aislados con dobles de transporte y clases de dominio mínimas; lint del adaptador; la suite registrada usa clases reales y queda pendiente de ejecución integral. Pendientes persistencia de preferencia, inbox durable, dedupe, worker, config segura, UI, credenciales/cURL y aceptación real. Sin cierre de DT, entrada pública 503.


## Recibo durable de preferencia y despacho

Nuevo borrador 011, tabla inmutable con referencia única por merchant/entorno/preferencia y FK a la orden. Orquestador MercadoPagoDispatch usa claim confirmado, I/O separado, persistencia del recibo y relectura con sesión/derechos actuales. Si se pierde respuesta o commit, retorna RECONCILE sin crear otra preferencia; sólo se entrega URL de recibo persistido para orden PENDING y cotización vigente. Se conserva recibo aun si se revoca dueño o llega webhook antes del commit; no otorga derechos. Se preparó regresión de orquestación de diez casos, no ejecutada aún; SQL/cURL reales, inbox durable, recuperación de preferencia ambigua, configuración y HTTP/UI siguen pendientes. 011 es borrador, no se altera el ejecutor ni public/index.php. DT-007/020 abiertas.


## Webhook e inbox durable (sin montar)

Ruta experimental estricta POST /mercadopago-webhook-lab con data.id y type=payment, firma HMAC, límite de cuerpo, cuota independiente y respuesta 200 sólo tras aceptación durable/replay idéntico. El cuerpo no acredita pago ni aporta scope. Borrador 012 guarda hash de request-id, payment ID y estado de trabajo por merchant/entorno; leases de 120 s, seis intentos, backoff y fencing por intento. Worker consulta GET autenticado y resuelve scope interno por orden; usa reconciliador existente, no crea cobros. Una caída tras conciliar es recuperable mediante ledger idempotente; replays con request-id nuevo pueden repetir lookup pero no entitlement. Casos de contrato HTTP/worker preparados sin ejecutar, SQL real y grants, recuperación de cola y retención, bootstrap/CLI, configuración, notificación de pruebas de proveedor y UI siguen pendientes. 012 no se ejecuta ni se modifica entrada pública. DT-007/020 abiertas.


## Configuración y worker sandbox explícitos

Declaraciones aisladas billing-runtime, configuración privada con permisos 0700/0400/0600, comprobación de identidad del archivo, claves separadas y prefijo TEST-, entorno sandbox obligatorio. CLI --check-config no conecta; --reconcile-sandbox exige PHP 8.5, cURL, DB MariaDB desechable celebritte_lab_* y columnas esperadas, batch máximo 10. No crea preferencias ni programa cron. El prefijo TEST- es una restricción deliberada de laboratorio y se debe contrastar con las credenciales de prueba de la cuenta antes de cualquier ejecución real. Regresión PHP de configuración preparada sin ejecutar. Evidencia local adicional: 49 checks de adaptador reejecutados con PriceQuote y PaymentReconciliation reales, 10 de despacho y 19 de webhook/worker con dobles de persistencia/transporte/claim/reconciliación. Coinciden SHA Git de fuentes y suites comprobadas; PDO/cURL real, montaje HTTP, UI, recuperación de preferencias ambiguas, retención y 8.5 siguen pendientes. 011/012 borradores, sin cierre de deuda ni activación comercial.


## Flujo comercial de propietario en laboratorio

Panel /owner-billing-panel-lab/{workspace}/{event} y API owner-billing-lab con overview, creación, cancelación local y despacho explícito. Lectura autorizada de precios AR/ARS activos, adicionales y órdenes (incluye la abierta); cálculo de importe exclusivamente en checkout existente, CSRF nuevo separado, cuota y revalidación de propietario. Enlace de pago sólo tras recibo registrado y estado PENDING vigente; retorno del navegador jamás acredita pago. Bootstrap y entrada sandbox separados, sin montar en índice público; configuración deshabilitada no crea preferencias. Cupón por ID técnico sólo de laboratorio, precio y orden se consultan en servidor; falta alta de precios/admin, cupón comercial y recuperación de preferencia ambigua. Compilación V8 de panel billing y publicación aprobada. Pendientes pruebas HTTP/SQL, cURL, navegador real y aceptación externa. Sin cierre de DT ni activación pública.


### Verificación y endurecimiento del laboratorio billing

49 comprobaciones de adaptador con clases de dominio reales, 10 de despacho, 19 de webhook/worker y 22 de configuración privada aprobadas en PHP 8.4.24 local (100 en total, no sumar repetición anterior). Se cotejaron hashes de fuentes/pruebas; las pruebas de despacho/inbox usan dobles de puertos y la de config carga subset de declaraciones. 10 comprobaciones V8 del modelo de panel, sin navegador. El montaje webhook ahora exige firma válida y shape de cuerpo antes de invocar fábrica PDO; bootstrap exige cURL si proveedor habilitado antes de cualquier claim. Se agregaron casos PHP de owner/montaje sin ejecutar. Pendientes suite completa, PDO real, HTTP, UI, pagos de prueba, recuperación de preferencia incierta, observabilidad y aceptación comercial. Sin cierre de DT ni activación pública.


### Integración de límites y transporte de administración

Cuotas global/IP/sesión y cuenta antes de password/TOTP, namespace dedicado; cookie __Host-celebritte_admin Strict independiente, máximo 900 s, CSRF de elevación distinto de operaciones admin. Se corrige el uso de UNIX_TIMESTAMP(DATETIME(6)) a FLOOR para evitar decimales del driver. Además se corrige cuota webhook Mercado Pago 300/min incompatible con FixedWindow (máximo 120); queda 120 global/60 por IP y la regresión consume el motor real en memoria. No se montan rutas ni se aplican migraciones. Pruebas nuevas/actualizadas aún pendientes de ejecución.


### Regresiones de seguridad administrativa y cuota billing

PHP 8.4.24 local: 40 checks TOTP/RBAC/vault, 35 Base32/cuotas y 19 regresiones webhook/worker con motor FixedWindow real y dobles de transporte y persistencia. SHA Git cotejados para AdminSecurity, AdminSeedText, AdminThrottle, FixedWindow, MercadoPagoWebhookRouter y suite inbox. La copia local de la suite seed/quota cambia sólo rutas require; la interfaz RateLimitStore se cargó aislada. No se suman los 19 de inbox como nueva cobertura histórica. Integración PDO, HTTP real, aprovisionamiento y PHP 8.5 pendientes.


## Cupones y campañas gratuitas versionadas

Persistencia admin AR/ARS: crear cupones fijos/porcentaje, campañas con vigencia y cupos globales/por workspace, siempre deshabilitados; disponibilidad CAS con versión decimal y auditoría, sin resetear contadores ni modificar términos. Activación rechaza campañas superpuestas, agotadas o vencidas. Switch global separado 015 deshabilitado por defecto. 005/007 amplían versiones de control, siguen borradores. Pendientes API/UI de ofertas, conexión del switch al checkout/grant, aceptación de cupos concurrentes, recuperación de cuotas, revocación de derechos y pruebas SQL. No activa publicaciones ni modifica índice público. DT-007/009/022 abiertas.


## Checkout gratuito controlado por administración

El checkout de laboratorio y el grant usan selector de campaña compartido con la transacción. Revalida switch global 015, campaña única activa para precio, cupo total y por workspace bajo lock; consulta current read del límite por workspace con offset acotado, no snapshot previo de adicionales. Orden cero sólo se crea con campaña elegible; la concesión vuelve a verificarla, no envía nada al proveedor, conserva auditoría/entitlement y permite replay histórico. Ruta grant-free y botón con confirmación en panel del propietario. El switch no revoca derechos ya otorgados; desactivarlo impide nuevas concesiones. El bootstrap billing exige DB MariaDB desechable celebritte_lab_*, incluso con proveedor apagado. Se conserva contrato de política fija para suites previas. Compilación V8 aprobada; aceptación PDO, SQL, HTTP, carga y políticas de revocación aún pendientes. No se habilita producción, 005/007/015 no aplicados.


### Regresión de ofertas y reloj bajo lock

33 checks PHP 8.4.24 de términos de cupón/campaña y 16 de selector previo con PDO doble aprobados. Se retienen las suites en el runner. La selección final revalida reloj DB tras lock global y tras consulta de cupos, devuelve reloj final y rechaza campañas/quotes que vencieron durante la espera; casos adicionales de reloj y prueba estricta del orden SQL añadidos, aún sin ejecutar. Las pruebas no certifican locks/SQL del motor. Sin cierre de DT.


## Revocación gratuita administrativa

SUPERADMIN con step-up puede revocar un derecho gratuito sandbox ARS específico, no pagos. FINANCE y SUPERADMIN consultan derechos por evento, sin datos del invitado. Bajo lock de evento y orden se actualiza sólo revoked_at del entitlement, preservando orden FREE_GRANTED histórica, auditoría y cuota consumida. Revoca credenciales de invitado y avanza política; retira publicación si no queda derecho vigente del mismo comercio/entorno o si alcanzó techo de versión. Reintento histórico ALREADY_REVOKED no restaura acceso. Panel owner distingue derecho revocado/vencido de orden históricamente concedida. Rutas privadas y UI compiladas en V8; pendientes pruebas PHP/SQL, concurrencia, paginación real y revisión de merchant config. No cambia migraciones ni producción.


Evidencia de esta intervención: suite de dominio final 85/85 PASS (63 iniciales + 22 de derechos/ventana MFA) y suite HTTP final 66/66 PASS (37 previas + 29 nuevas), PHP 8.4.24 E_ALL. SHA cotejados de AdminSecurity, AdminModeration, suite de dominio, AdminLabRouter, AdminLabEntry y SessionTransport. HTTP usa backend/cuota dobles y clase de respuesta extraída, no arranque completo; las transacciones PDO nuevas no están ejecutadas. Panel: 13 checks de moderación y 13 de derechos V8, compilación admin/billing aprobada. No se suman reejecuciones intermedias. Sin migraciones, sin cierre de DT y sin lanzamiento.

## Compatibilidad del transporte Mercado Pago

MercadoPagoCurl verifica que la extensión cURL esté cargada antes de inicializar. Usa CURLOPT_PROTOCOLS_STR y CURLOPT_REDIR_PROTOCOLS_STR con HTTPS y límite de redirects cero, conservando las restricciones de host, TLS y tiempos. Requiere libcurl >= 7.85.0. El test compartido de política de transporte se ejecutó sólo en modo estático (24 checks con OIDC); sandbox real y conciliación siguen pendientes. No cambia precio, firma ni concesión.

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

billing-db-lab.php: 121 aserciones SQL PASS en 49547890769. Cupones reserva/liberación, dedupe, monto/config, preferencia local, conciliación y reembolso, derechos gratuitos, lease webhook y aislamiento. Observaciones sintéticas; no cargos ni consulta MP. Pendientes API real sandbox, contracargos extremo a extremo, carreras, grants mínimos, permisos y HTTP persistente.

## Concurrencia y autorización final — 2026-12-15

Checkout abre transacciones READ COMMITTED (sólo la transacción, no modifica el aislamiento global); conserva bloqueo explícito de entidad, propietario/sesión, precio y cupón, selector de campaña y constraints únicas. Evita rangos vacíos innecesariamente bloqueados. Al crear confirma nuevamente dueño, reloj, vencimiento de cotización y campaña; replay/cancelación verifican dueño antes de retornar/confirmar. Despacho comprueba dueño y plazo antes de confirmar PENDING; grant comprueba dueño, reloj, quote y política antes de confirmar FREE_GRANTED, revirtiendo contadores y auditoría al vencer. Fallo previo de carrera no diagnosticado inequívocamente como deadlock. CI 49562815650: checkout 52, despacho 40, gratuito 26; lab publication-admin 214 incluye cupón y último cupo global en dos tenants, un ganador exacto. Billing 121 PASS. Sin proveedor real ni aceptación comercial.

## Recepción y reconciliación separadas — 2026-12-15

mp_webhook: SELECT identidad de recibo e INSERT de recepción, sin UPDATE. mp_reconcile: lease, observación, ledger, derecho y fence de evento por columnas; sin modificar precio/cotización/identidad recibo. INSERT simple tolera sólo 1062 con transacción activa y verifica payment_id bajo lock; no INSERT IGNORE. Error 1143 de ON DUPLICATE KEY UPDATE (49600100690); no ampliar grants. BillingLabEntry admite factory webhook independiente sin fallback; DeferredWebhookInbox abre PDO tras firma/cuerpo/cuota. CLI reconciliación audita grants. 49600333800: 56 SQL con HTTP y GET sintético, aceptación/replay/conflicto, cuota sin SQL, grant único, retry/refund/revocación/denegaciones. Sin POST, API real ni RLS de merchant/entorno. Sandbox externo pendiente.

### Facturación: separación de capacidades de laboratorio (2026-12-16)

Cinco contratos de columnas independientes (`billing_owner_read`, `billing_checkout`, `billing_free_grant`, `billing_dispatch`, `billing_preference`) y fábrica de propietario auditada sin fallback cuando se suministra montaje separado. Checkout y concesión gratuita conservan sus propias transacciones y el selector de campaña comparte únicamente la conexión de su transacción. El laboratorio usa el switch 015 fijado por hash, transporte sintético y denegaciones SQL; no ejecuta operaciones reales del proveedor. Pendiente validar CI de esta revisión y configuración comercial, migración y hosting; sin aprobación de producción.
