# 01 — Producto y reglas comerciales

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


## Actores
Visitante: catálogo, SEO, demos y editor de prueba con fixtures y cuotas. Cliente: cuenta verificada, perfil, múltiples eventos/borradores, compras, configuración y publicación. Colaborador: permiso explícito por evento y capacidad (diseño, invitados, agenda, check-in), sin billing/publicación salvo concesión. Invitado: acceso público o concesión; RSVP, agenda, sugerencias musicales y álbum según módulos, sin cuenta global obligatoria. Admin: roles separados de soporte, catálogo, SEO, finanzas, seguridad y superadmin.

## Conversión
1. Catálogo indexable, demo real editable con datos ficticios sin registro; sin correo ni QR real.
2. Editor completo gratis en borrador; cuenta para guardar, cuotas de borradores/tamaño/tiempo/tráfico configurables y aviso previo.
3. Preview privada con todos los módulos simulables; nunca efectos externos ni exposición de datos. Preview compartible ficticia con marca de agua es propuesta, no publicación real.
4. Publicar muestra plan, vigencia, prestaciones, precio final, moneda, impuestos aplicables, adicionales, visibilidad y condiciones. Confirmación explícita.
5. Orden calculada por servidor; derecho de publicación tras pago verificado o flujo interno de publicación gratuita/cupón 100% habilitado por admin. No falsificar pago externo.
6. Publicación de revisión inmutable; editar borrador y actualizar publicación durante vigencia sin cobrar por compartir ni por cada enlace. Pago no hace público automáticamente el evento.
7. Despublicar, reanudar si derecho vigente, cambiar privacidad, archivar, exportar y borrar según retención. Vencimiento comunicado, renovación configurable; no borrar automáticamente recuerdos por deuda.

Modelo confirmado: pago por evento + adicionales; vigencia, cuotas y publicaciones gratuitas configurables en admin. LATAM, ES/EN/PT. Planes, moneda inicial y precios concretos pendientes; marca blanca y profesionales futuros, sin suscripción obligatoria no acordada. No custodiar fondos de regalos: enlaces/datos propios del anfitrión con advertencias.

## URL y privacidad
- /miusuario: perfil público opt-in o vista autenticada del dueño. /miusuario/mi-evento: invitación canónica. /app/eventos/{id}: privado. /i/{token}: canje con sesión limitada, redirección a URL limpia; no indexar ni referrer. /admin: administración. /plantillas/{slug}, /guias/{slug}, /eventos/{tipo}, /precios, /demo/{slug}: comercial.
- Slug ASCII normalizado, minúsculas, límites, unicidad transaccional; reservar rutas de sistema/idiomas y marcas, evitar suplantación. No email como slug; alias/redirect sólo si no revela contenidos, no reciclar inmediatamente.
- Público: acceso anónimo tras publicar; perfil e indexación opt-in independientes, lista de invitados jamás pública.
- Privado: dueño, colaboradores y personas autorizadas; contraseña opcional no demuestra identidad individual.
- Sólo invitación: credencial individual/familiar, revocable y expirable, OTP opcional para evitar reenvíos; token reenviable no garantiza identidad. Hash en reposo, no logs; sesión scoped; validar vigencia y revocación en cada petición.
- Borrador/suspendido/vencido no disponible para terceros; invalidar acceso, colas, archivos y caché. 404 genérico si revelar existencia es sensible.

## Experiencia
Antes: Save the Date, RSVP individual/familiar, acompañantes, preferencias alimentarias opcionales, mapas/transporte, calendario, LookBook manual, Soundtrack y votos, regalos, encuestas, trivia, tareas y proveedores.
Durante: QR, SeatMap, menú digital, DJ, juegos, sorteos, pantalla de mensajes, álbum moderado.
Después: agradecimientos, Memories, exportación, cápsula del tiempo, sitio conmemorativo y aniversario opcional.
Profesionales: múltiples clientes, duplicación, permisos, marca blanca, dominios y marketplace por fases. Sin IA en ningún módulo.

Estado 0.3.0: sólo política pura de publicación; no existen rutas HTTP, demos, editor ni pagos implementados.

## Actualización 0.4.0
Primer paso técnico de perfiles: slug ASCII canónico de 3–30 caracteres, sin dobles guiones, con reserva de rutas comerciales/idiomas/sistema. No existe todavía registro, perfil HTTP ni editor; el requisito de múltiples eventos se refleja en el DDL propuesto.

## Actualización 0.5.0
Sin modificación del modelo comercial, privacidad, editor gratuito, multievento ni requisitos de salida. Se incorporó infraestructura privada de base de datos; no hay alta de cuentas, rutas HTTP ni persistencia funcional todavía.

## Actualización 0.6.0
Sin cambios comerciales. Avance de infraestructura; no hay registro ni eventos operativos. 310 plantillas, ES/EN/PT, sin IA, demo gratuita, pago por publicación y privacidad por evento permanecen vigentes.

## Actualización 0.7.0
Alta interna prepara cuenta, workspace personal, OWNER y perfil privado opt-in desactivado. No registra invitados, verifica email, inicia sesión ni crea eventos todavía. Para el primer flujo de borradores persistidos se propone dueño con email verificado; demo anónima gratuita sigue separada. Colaboradores y otros estados tendrán permisos específicos. Sin cambios en modelo comercial ni requisitos de lanzamiento.

## Actualización 0.8.0
Verificación interna de correo implementada; el envío, reenvío web y confirmación pública siguen pendientes. No iniciar sesión ni publicar por verificar email. Se conservan demo, multievento, pago por evento/adicionales, tres idiomas y 310 diseños.

## Actualización 0.9.0
Se incorporó autenticación interna por email y contraseña de cuentas verificadas y sesión de cliente; no login web, cookie ni OAuth. Demo anónima sigue independiente. La sesión sólo identifica usuario, no autoriza evento, pago o administración.

## Actualización 0.10.0
Recuperación interna de contraseña para cuentas activas verificadas con contraseña local; no hay formulario web ni entrega. Restablecimiento no autentica automáticamente y revoca sesiones anteriores. Modelo comercial y demo sin cambios.

## Actualización 0.11.0
Requisito obligatorio, incluido sin extra premium para eventos habilitados: pestaña Vista previa al compartir por perfil/evento (título, descripción, imagen, preview y control de indexación independiente); herramienta Crear tarjeta con digital clicable (web/PDF interactivo, no JPG enlazable) y física QR. Presets nominales 90×50, 50×90, 100×150 mm; digital 9:16 y 1:1, exportación raster objetivo 1080×1920/1080×1080. Email de invitación con Agregar al calendario (Google, Outlook.com, Microsoft 365, Apple/ICS y compatibles). Núcleo HTML/ICS implementado para eventos públicos live; editor, PDF, entrega privada y SMTP pendientes. No confundir QR de enlace con Pass de check-in.

## Actualización 0.12.0
Nuevo componente interno de límites de solicitudes para registro, login, recuperación y verificación, con valores provisionales. No hay formularios públicos habilitados. Debe evitar abuso sin excluir usuarios legítimos (IP compartidas, NAT, bloqueos provocados), con respuestas uniformes localizadas. Las tarjetas, calendarios, 310 plantillas y modelo comercial permanecen vigentes.

## Actualización 0.13.0
Preparado transporte de cookies y CSRF para los futuros formularios de cuenta. No hay login web ni sesión de navegador activa; no cambia la experiencia comercial, tarjetas, calendarios o catálogo. Usuarios con formularios caducados deberán renovar el formulario sin perder datos no sensibles.

## Actualización 0.14.0
Login y logout internos coordinados con controles de seguridad, sin UI ni endpoints públicos. Cambio de cuenta requiere cerrar sesión primero; recuperación, OAuth y MFA siguen pendientes de integración. Se mantienen todas las decisiones comerciales y funciones de compartir.

## Actualización 0.15.0
Se prepara entrada HTTP estricta de login/logout; no hay formularios visibles ni endpoints activos. Registro, recuperación, OAuth y MFA siguen pendientes. Las prestaciones comerciales, tarjetas y 310 diseños permanecen intactas.

## Actualización 0.16.0
Login/logout internos ahora están conectados al parser y al contrato de respuesta segura. No hay formulario, UI, ruta pública ni sesión de navegador habilitada. Próximos pasos: formularios seguros, bootstrap y pruebas de servidor. Sin cambios comerciales.

## Actualización 0.17.0
Formularios HTML básicos de iniciar/cerrar sesión en ES/EN/PT, aún sin interfaz visual definitiva, registro ni endpoints públicos. Inicio exige nueva preauth y cierre confirmación POST; GET no cambia cuenta ni revoca sesión. Se mantiene el catálogo y requisitos comerciales.

## Actualización 0.18.0
Se incorporó el router de las dos rutas de identidad y el emisor de respuestas; no constituye aún interfaz accesible a usuarios. Sin cambios a precios, tarjetas, catálogo, calendarios o alcance comercial.

## Actualización 0.19.0
Requisito nuevo de producto: panel privado por cada evento, con dashboard de RSVP/personas/acompañantes, pendientes/rechazos, mensajes privados, buenos deseos moderados, notificaciones internas y email al organizador por cada alta/cambio válido. Cronograma editable con visibilidad por actividad. Goals editables de invitados, recaudación declarada y valor de referencia de tarjeta de casamiento por unidad/cantidad/cubierto, y wishlist de regalos/experiencias con estados. Sin cobro de tarjetas, custodia, pagos, deudas ni dinero procesado; separado del billing de Celebritte. Requisitos de lanzamiento a integrar en F3/F5 y gate F6, funciones avanzadas en F7. GoalProgress implementado; el resto es contrato pendiente.

## Actualización 0.20.0
Avance interno F1 en configuración y ensamblado de login/logout; sin UI o ruta pública nueva. Panel organizador, notificaciones, cronograma, goals sin cobro y wishlist siguen requisitos de lanzamiento pendientes de integración, no se modificó GoalProgress. Sin cambios comerciales.

## Actualización 0.21.0
Bootstrap de login/logout probado internamente con persistencia de sesión simulada. No hay rutas públicas nuevas ni cambios comerciales. Se conservan el panel del organizador, notificaciones, agenda, goals sin cobro, wishlist y catálogo de lanzamiento.

## Actualización 0.22.0
Login/logout recorren HTTP de laboratorio con servicios reales y persistencia simulada; no se habilitaron rutas públicas. Panel, agenda, wishlist, goals manuales sin cobros y demás prestaciones mantienen su alcance.

## Actualización 0.23.0
Avance de infraestructura de identidad sin nuevas rutas de usuario ni cambios comerciales. Panel organizador, mensajes/deseos, RSVP, emails, cronograma, goals sin pagos, wishlist y catálogo mantienen alcance.

## Actualización 0.24.0
El primer punto de entrada está bloqueado a propósito: no ofrece login, registro ni invitaciones. Sin cambios de producto, planes, 310 diseños, panel organizador, notificaciones o goals informativos. No despliegue.

## Actualización 0.25.0
Frontera privada de despacho preparada; no hay login público. Panel, mensajes, RSVP, agenda, goals sin pagos, wishlist y catálogo permanecen como requisitos.

## Actualización 0.26.0
Avance interno de auditoría de esquema, sin UI, alta de eventos ni cambios comerciales. Panel del organizador, 310 diseños, tres idiomas, notificaciones y goals sin pagos mantienen alcance.

## Actualización 0.27.0
Avance de auditoría técnica, sin nueva interfaz o prestación comercial. Panel del organizador, RSVP, mensajes/deseos, correo, agenda, wishlist, goals sin pagos y 310 plantillas conservan alcance.

## Actualización 0.28.0
Avance interno de auditoría de esquema, sin cambios comerciales. Panel organizador, RSVP, correo, cronograma, wishlist, goals sin pagos y 310 plantillas mantienen alcance.

## Actualización 0.29.0
Avance interno de auditoría; no hay nuevos servicios públicos. Panel organizador, RSVP, mensajes y deseos, correo, cronograma, wishlist, goals sin pagos y 310 plantillas mantienen alcance.

## Actualización 0.30.0
Laboratorio interno de identidad preparado, sin nueva interfaz ni prestación comercial. Panel organizador, RSVP, mensajes, emails, agenda, wishlist, goals sin pagos y 310 diseños conservan alcance.

## Actualización 0.31.0
Primer lote de 12 pilotos editables de invitación ficticia y selector de composición, sin registro, pago o publicación. Demo local sin efectos; no equivale a editor comercial gratuito persistente. 298 diseños por crear y 310 aún por aprobar. Se mantienen modelo comercial y panel.

## Actualización 0.32.0
Referencias de calidad mínimas: Greenery Premium, Salvia, Esencia, Pasaporte y Magnolia de InvitArte, sin copiar. Los 310 diseños deben competir por acabado real; cuatro pilotos refinados, no nuevos diseños ni aprobación comercial.

## Actualización 0.33.0
Meta vigente 50 diseños únicos; se mantiene diseño gratis y publicación paga. Las metas de 310 previas quedan sustituidas.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. La tarjeta es una vista local, no un enlace real ni un producto comercial.


## Actualización 0.38.0
50 bases y 150 presentaciones; recorrido avanzado temático y opcional. Se conserva la tarjeta de 0.37.0. Transiciones de Studio locales; sin nueva prueba Chromium/PHP. Ver 43–46. NO-GO.


## Actualización 0.39.0
Estudio botánico de tres niveles, no nuevo diseño comercial. Ver 47. QA de demo aislada, no del subsistema productivo. NO-GO.


## Actualización 0.40.0
Meta tipográfica ampliada a inventario Fontsource completo de 2.192 IDs; no instalados aún. Tres niveles y elección independiente de título/cuerpo incluidos. Ver 48. No se descargaron paquetes ni se ejecutaron pruebas de navegador/PHP. NO-GO.


## Actualización 0.41.0
Todo selector de color debe incluir RGB/HEX y últimos 30 distintos. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Foto opcional en tarjeta y micrositio; no cambia la meta ni el modelo comercial.


## Actualización 0.43.0
Selector de rueda cromática y plano de color, sin sliders; mantener 30 recientes. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
Herbario editable por capas, sin nueva aprobación comercial. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Cuatro pilotos reciben ilustraciones independientes de texto y foto; se conserva el atlas botánico 0.44.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. Los doce pilotos disponen de ilustración temática propia; no se añaden bases al catálogo.


## Actualización 0.47.0
Herbario editable por objeto; se preservan doce pilotos con arte temático. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Doce pilotos con edición de objetos: 219 grupos/trazos en once láminas y 54 objetos botánicos previos; no se añade inventario.


## Actualización 0.49.0
Herbario admite arrastre directo en tarjeta y portada; no aumenta catálogo. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Herbario incorpora escala y rotación directas; no aumenta catálogo. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
Edición directa disponible en los doce pilotos; no añade bases al catálogo. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
Guías magnéticas para doce pilotos, con Alt y toggle. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Selección sin salto y desplazamiento accesible en doce pilotos. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
Selección múltiple por casillas y movimiento conjunto en doce pilotos. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
Grupos reutilizables y bloqueo geométrico en doce pilotos. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Arrastre directo de selecciones múltiples en doce pilotos. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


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


## Preferencias privadas del anfitrión — incremento v0.62.0

La UI de laboratorio permite editar una meta de asistencia opcional y guardar la preferencia de compartir deseos aprobados. La segunda no habilita acceso de invitados ni publicación. Metas monetarias e integraciones públicas pendientes. [Contrato y límites](31-panel-organizador.md).


## Gestión multievento (laboratorio)

El propietario puede crear, listar, cambiar nombre/identificador y archivar borradores sin publicar. No elimina información asociada ni concede derechos de publicación. La navegación autenticada final, Studio persistente, colaboradores y publicación siguen pendientes. [77](77-eventos-propios.md).
