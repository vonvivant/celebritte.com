# Celebritte — invitaciones y experiencias

## 2026-12-16 — montaje privado común

El montaje privado dispone de `private-lab-runtime.php` y `PrivateLabDispatcher` para 12 capacidades independientes; las rutas de billing/publicación usan sólo dispatchRestricted. CI 49892719565 aprobó 32 comprobaciones del despacho, nueve SQL y smoke. La ampliación cf7439e prueba webhook, sitemap y baja por separado; CI 49892929161: SQL y smoke PASS, 40 checks de despacho; integral pendiente. Studio 27c1ce2: smoke de 50 diseños y 100 vistas aprobado en 49891965034. Public index permanece bloqueado.

## 2026-12-16 — evidencia de activación y catálogo

CI 49891101052 sobre ff53b67: SQL y smoke PASS, 78 aserciones de correo, 57 OIDC, 378 grants, vault 57, config 26, identidad 155. Integral de esta revisión cancelada al avanzar. Studio 27c1ce2 agrega búsqueda/filtro de 50 pilotos sin alterar proyecto; CI 49891965034 en curso al registrar. 61 DT, NO-GO.

## 2026-12-16 — entrega de identidad y activación segura

El laboratorio de identidad integra alta sin contraseña inicial, confirmación de buzón con elección de contraseña, reenvío y recuperación mediante outbox cifrado. Worker CLI desactivado por defecto y limitado a destinatarios explícitos. Contratos y procedimiento en [91](docs/91-entrega-identidad.md). CI 49890183502 (add2f89): 9/9 SQL y smoke; 73 aserciones de entrega y 57 OIDC. La revisión ff53b67 añade activación atómica y reserva de ruta; pendiente su aceptación. No hay SMTP real ni habilitación pública.

## 2026-12-16 — desvinculación federada

CI 49872027133 de 4f785ec aprobó 125 PHP, 43 Studio, 43 QA, 9 laboratorios SQL, 68 aserciones de identidad restringida y 352 del auditor. Se añade desvinculación opcional de todas las identidades del issuer elegido, con contraseña local vigente, sesión reciente, CSRF específico, cuota y revocación de sesiones en transacción. Cuenta `oidc_unlink` separada, sin lectura de subject ni inserción de identidades. No habilita alta no autoritativa ni recuperación de cuentas sin contraseña. Pendiente CI de esta revisión; NO-GO.

## 2026-12-16 — consolidación de capacidades restringidas

CI 49870863798 / 153680391989 sobre 0caaafc: 9/9 laboratorios MariaDB, 2499 aserciones cuantificadas (1537 funcionales, 757 restauración, 205 cuarentena), 346 del auditor sintético de grants y Studio smoke PASS. Se cuentan sólo líneas de evidencia con contador explícito. Regresión integral 49868034604 / 153670436853 sobre 02c9b1e: 125 PHP, 43 Studio, 43 QA, cero fallos. La integral de la revisión 0caaafc aún no está confirmada al registrar esta evidencia. La revisión posterior c7f406d incorpora dos entradas restringidas sin fallback, con 16 nuevos checks HTTP (CI 49871460176 pendiente al registrar).

OIDC (36 SQL), admin (70), owner (51), fecha/calendario y correo/consentimiento (87), billing y prueba de servidor (69), organizador combinado (43): 356 aserciones en seis ejercicios nuevos o ampliados, sin sumar reejecuciones. 600 blobs y 93 Markdown en c7f406d. Los contratos exactos por columnas no son RLS; las rutas públicas siguen bloqueadas.

Persisten 61 DT (60 P0, 1 P1): separación final login y montaje privado obligatorio de todos los servicios, autorización por fila, alta OIDC no autoritativa/unlink, validación TLS/FPM y carga, recuperación comercial DB/media/config y reconciliación, credenciales reales OIDC/SMTP/MP, hosting, calidad comercial de 50 diseños, ES/EN/PT, CMS/SEO y F7/F8. No cerrar registros por aprobación parcial ni promover borradores SQL. Producción NO-GO.

Los apartados anteriores por revisión conservan su valor histórico; el estado operativo es este bloque.


## 2026-12-16 — opciones restringidas de publicación

Roles opcionales de calendario publicado y correo de invitación implementados con cuentas auditadas. OIDC/admin/owner ya aprobados en a5e08c5: 36+70+51 aserciones SQL, 282 checks de auditor. Opciones confirmadas posteriormente en 49869337341. NO-GO.

## 2026-12-16 — separación del propietario

Propietario: tres cuentas para grants, borradores y publicación con montaje HTTP independiente. OIDC de 02c9b1e pasó 36 aserciones SQL en 49868034604; revisión posterior aún en CI. Producción NO-GO.

## 2026-12-16 — separación administrativa

Administración: cuatro PDO auditados para elevación, precios, ofertas y moderación. OIDC usa defaults de identidad y elimina permiso INSERT de hash y opt-in. Laboratorios pendientes de CI en esta revisión; no activar producción.

## 2026-12-16 — separación de OIDC

Regresión integral de a19b953 confirmada en 49838529270 (125 PHP, 43 Studio, 43 QA). OIDC pasa a tres cuentas separadas para intentos, federación y prueba de contraseña; nuevo laboratorio confirmado en 49868034604. Producción NO-GO.

## 2026-12-16 — evidencia y dependencias actuales

CI 49838529270/153565458818 confirma 9/9 laboratorios MariaDB, 2126 aserciones SQL cuantificadas (1194 funcionales, 728 restore, 204 cuarentena) y 232 comprobaciones sintéticas de grants; smoke 153565457507 PASS. Los nuevos ejercicios suman 37 materialización, 45 entrega/cursor, 66 organizador y 65 invitados (213), más 4 del preflight del borrador 025. Integral anterior 49835816096/153555816623 PASS: 125 PHP, 43 Studio, 43 QA. La integral de a19b953 fue confirmada posteriormente (125/43/43). Producción NO-GO; ver [70](docs/70-estado-vigente.md).

## 2026-12-16 — separación del organizador

Se agrega montaje de organizador con cuentas independientes de lectura, RSVP, contenido y eventos, sin fallback a una cuenta amplia. Perfiles de lector/contenido calculados por flags de módulos opcionales; DELETE sólo para las tres tablas editables. Laboratorio de montaje y SQL confirmado en 49837568763. Remember: CI 49836495996 confirma 37+45 aserciones de roles, nueve laboratorios y smoke, 174 aserciones del auditor. NO-GO.

## 2026-12-16 — permisos del materializador Remember

Remember exige permisos auditados para materializar, operar la cola y avanzar el cursor. El barrido requiere tres configuraciones privadas del mismo esquema; no hay fallback a una cuenta general. Laboratorio SQL de materialización y smoke Studio aprobados en CI 49835816096; regresión integral confirmada de 670a573 y aceptación SQL de la cola confirmada en 49836495996. NO-GO. Ver [84](docs/84-remember-entrega.md).

**Versión 0.62.0 — 2026-12-15. Desarrollo parcial. Producción NO-GO.**

## Identidad, workers y permisos SQL — 2026-12-15

CI 49584228054/152683655418 confirma la regresión integral de 4081b9a: 124 PHP, 43 Studio y 43 QA, todos PASS. CI 49600333800/152741564336, revisión 732d4cf: 9/9 laboratorios y restores; 1909 aserciones SQL cuantificadas (977 funcionales, 728 restauración, 204 cuarentena), 394 backup CLI. Cuentas restringidas signup/verify/reset (55), worker de avisos y emisor de baja (54), recepción webhook y reconciliación (56), admin/OIDC (88). Lector y webhook pueden montarse con conexión independiente diferida hasta superar cuota. OIDC revalida prueba y sesión tras escrituras; 11 checks focalizados. SMTP y pagos usan transporte sintético, no credenciales ni operaciones reales. Integral de 732d4cf aún pendiente; producción NO-GO. [70](docs/70-estado-vigente.md).

## Recuperación SQL y cuentas restringidas — 2026-12-15

La revisión a5e8005 terminó con 124/124 PHP, 43/43 Studio, 42/42 QA y los tres jobs verdes (49563612122). CI 49584228054 confirma nueve recuperaciones lógicas de MariaDB, con cifrado V2, cotejo exacto de dumps antes/después, 728 aserciones de integridad y 204 de cuarentena/rollback. Conjuntos de respaldo autenticados de 1–32 artefactos, 154 pruebas nuevas; V1 50 y V2 190 también aprobadas. Lector anónimo independiente verifica grants por columna y abre PDO sólo tras pasar cuota. Alta y verificación exigen autocommit independiente; ciclo SQL 39 aserciones. La revisión 4081b9a confirma las cuentas separadas de registro/verificación (29/29); 1767 aserciones SQL cuantificadas. Integral 49581537192 también PASS; integral de 4081b9a confirmado en 49584228054. No es recuperación comercial ni autorización de workers; [70](docs/70-estado-vigente.md), [71](docs/71-backup-artefactos.md).

## Aceptación integrada, concurrencia y seguridad transaccional — 2026-12-15

CI 49549269990 confirmó 42/42 pasos, 43/43 Studio y 124/124 PHP en 89932a5. CI 49563612122 (a5e8005) confirma nueve laboratorios MariaDB 11.4.14/PHP 8.5.13, incluyendo publicación desde el catálogo real, administración, campañas, HTTP persistente mediante montaje sintético y carreras entre procesos. 786 aserciones SQL cuantificadas (más tres recorridos sin contador), 201 checks focalizados. Checkout usa READ COMMITTED por transacción con locks explícitos; publicación, órdenes, despacho y grant gratuito comprueban autorización/plazos antes de confirmar. Cuenta lectora limitada por columnas: 25/25 aserciones PASS; publicación/admin 222. CI 49561187621 también completó integral, Studio y SQL; la regresión integral de a5e8005 también fue confirmada. Sin TLS de hosting ni proveedores reales; no aplicar borradores al entorno comercial. Estado y límites: [70](docs/70-estado-vigente.md).

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

**Evidencia histórica:** Run 49547890769, job 152553925416: PHP 8.5.13, MariaDB 11.4.14 desechable, 8/8 laboratorios PASS. Nuevos: billing 121, invitados 158 y admin/OIDC 82 aserciones (361 nuevas); identidad ciclo 31 y Remember 139 reejecutadas. No SMTP, llamadas de proveedor ni datos reales. Runs 49462508319 y 49461789648 completaron 124/124 suites PHP, 41/42 pasos y 40/43 Studio: tres fallos (geometría de espigas, defaults duplicados y espera Playwright incompatible con CSP). eced8c7 corrige el arte dentro del lienzo, diferencia título y orden de secciones, regenera ambas vistas con el generador oficial, y reemplaza la espera eval por locator. Se conservan los controles de unicidad, límites y CSP; validación Chromium final pendiente. RSVP y buzón de invitados vuelven a consultar reloj SQL inmediatamente antes de retornar datos protegidos o confirmar la transacción; límite mínimo entre derecho, concesión y sesión. Si vence, rollback incluso después de escrituras de RSVP/outbox o mensaje/recibo/outbox; si retrocede reloj, error cerrado. Ocho casos adicionales con PDO guionado; job SQL incluye ambas suites focalizadas. El recorrido SQL normal de invitados pasa en b5dd1b3; no prueba simultaneidad real durante expiración. 61 DT abiertas, 50 pilotos/150 variantes/0 aprobación comercial. [70](docs/70-estado-vigente.md).


Run 49549004616: smoke no iniciado por apt 403 en repositorio Microsoft del runner. 89932a5 usa librerías de sistema del Ubuntu hospedado y descarga sólo Chromium en smoke; no desactiva firmas ni comprobaciones. Run 49549269990, job 152558773728, Chromium 143: PASS de los 50 pilotos distintos, 100 previews, edición (HEX con Enter), reordenamiento/duplicado/eliminación, undo/redo, restricciones imagen, JSON, aislamiento y viewport 320 px. Las 43 suites Studio disponen de evidencia positiva combinando 42/43 del run 49546556781 y smoke de la revisión corregida. No equivale a un run integral 43/43 sobre la misma revisión. Job SQL del run 49549269990 también PASS. Regresión completa de la última revisión pendiente al cierre.

## SQL real y recuperación de reglas Remember — 2026-12-15

Cinco laboratorios MariaDB reales aprobados en CI, incluidos ciclo de cuenta y Remember. Las cuatro regresiones anteriores pasan en sus pruebas específicas de PHP/Chromium; una ejecución fue cancelada antes de concluir el recorrido Studio. Reglas antiguas fuera de límite UTC ahora se pueden corregir o archivar sin permitir entrega. Inventario automático de rutas Git y marcadores literales, con pruebas y ejecución en CI. [Estado vigente](docs/70-estado-vigente.md) y [laboratorio SQL](docs/42-laboratorio-mariadb.md). Producción NO-GO.

## QA, persistencia y conversión de fecha — 2026-12-15

Run 49459471308: 37/41 pasos aprobados; los paneles privados y el archivado Chromium pasan. Cuatro fallos identificados (cuota concurrente, ancho móvil de publicación, texto visual de tarjetas en dos suites). Se ajustan CSS, paridad de texto de DOM, persistencia de cuota sin escrituras redundantes y recolección de procesos de prueba. Fecha principal: elección de fold por extremo, conversión bidireccional y límites UTC. Nuevo job de MariaDB desechable ejecuta identidad, organizador y fecha publicada de forma independiente de UI; no hay aceptación SQL confirmada todavía. [Estado vigente](docs/70-estado-vigente.md).

## QA 8.5 y privacidad de paneles

CI 49457866826: PHP 8.5.13, preflight sin faltantes, suite PHP completada, 50 defaults Studio aceptados por el validador; el recorrido Chromium se detuvo por selector ambiguo del panel de eventos. Se corrige el selector y se añaden barreras de ciclo de página a Mis eventos y Organizador (invalidación de respuestas pendientes, limpieza y recarga autorizada). El runner integral acumula fallos de suites independientes, sin omitir sus estados ni permitir éxito parcial. Ver [estado y gates](docs/70-estado-vigente.md).

## Consentimiento verificable de destinatario — laboratorio

Consentimiento individual positivo en laboratorio: cuenta activa con correo verificado, código de invitación vigente sin canjear, selección explícita por evento, política, expiración y CAS; retirada sin código. 028 es un borrador no aplicado. SMTP de invitación exige este control y la supresión global 024 después de la reserva 026. Sin autoenvío ni consentimiento inferido; ver [90](docs/90-consentimiento-destinatario.md). Corregidos tres ámbitos CSRF faltantes para entrega, recuperación y fecha principal. Montaje opcional, correo sin consentimiento deshabilitado, producción NO-GO.

## Fecha principal compartida y supresión de invitaciones — laboratorio

Selección explícita de una revisión horaria privada bajo política/revisión publicada, exportación ICS pública/privada autorizada y enlaces de calendario confirmados por invitado. 027 borrador, montaje opcional desactivado por defecto. El correo de invitación requiere 024 y supresión fresca; no prueba consentimiento ni SMTP. Ver [contrato](docs/89-calendario-publicado.md).

## Entrega de invitaciones y calendario — laboratorio

Entrega manual por enlace de fragmento con canje POST explícito y opción de código separado; reloj final para emisión/canje; acciones Google Calendar/Outlook/Microsoft 365 sobre agenda compartida y descarga ICS. Envío único de invitación privada por correo opcional: propietario, CSRF propio, consentimiento declarado, doble autorización, reserva persistente y fencing, cuotas específicas, historial sin dirección/bearer y sin retry automático. 026 sólo borrador; SMTP, SQL y montaje reales pendientes. No adjunta tarjetas; la publicación explícita de fecha principal y supresión posterior se describen arriba. NO-GO. Ver [contrato](docs/88-entrega-invitaciones.md).

## Exportación artística y tarjeta privada — laboratorio

Cinco hojas artísticas (9:16, 1:1, 100×150, 90×50 y 50×90 mm), CLI PDF/PNG/JPG y descargas HTTP públicas opcionales. Invitado privado: dos hojas digitales y seis descargas con opt-in independiente, sesión/grant y doble lectura de autorización. Sin QR privado ni entrega por correo. Montaje y worker real pendientes; NO-GO. Ver [contrato y ejecución](docs/87-exportacion-arte-y-tarjeta-privada.md).

## Tarjetas artísticas publicadas — intervención anterior

Dos representaciones artísticas públicas de laboratorio, /card/artwork y /card/artwork-print, reutilizan el motor de las 50 bases de Studio (tres densidades), tipografía local/fallback, capas, copias, transformaciones, ornamentos y foto de tarjeta. Mantienen autorización fresca de publicación pública y no indexable; no exponen borradores, IDs de ámbito, secciones de micrositio ni fotos de sección. La postal propone 100 × 150 mm con QR local de URL canónica, margen blanco y control de desbordamiento. No es PDF certificado ni diseño comercial aprobado. La vista de invitados generada permanece idéntica. Se reserva el slug mail-preferences-lab. Ver [contrato de tarjetas artísticas](docs/86-tarjetas-arte-publicado.md).

## Preferencias de correo y bajas de laboratorio

Supresión global de avisos opcionales de organizador y Remember por dirección canónica, sin almacenar dirección en claro en el registro. Bloqueos por baja, rebote duro, queja y operador; liberación sólo de bloqueo operativo con CAS y corte de backlog. Los tres CLI de entrega requieren 024 y verifican la supresión; modo explícito de laboratorio con enlace de baja, 025, capacidad aleatoria de 256 bits, TTL 90 días, GET inerte, POST confirmado, cuota separada y respuesta uniforme. Panel propietario muestra bloqueo global independiente del consentimiento de evento. Purga de capacidades expiradas y CLI operador de laboratorio. No hay montaje público, SMTP real ni migración aplicada. Ver [contrato de correo](docs/85-correo-supresion-baja.md) y [QA](docs/10-qa-operaciones.md).

## Remember: entrega y recorrido de laboratorio

Remember incorpora una cola separada de entrega al propietario, encolado explícito por comercio/ambiente, leases con fencing, revalidación de publicación/derecho, consentimiento y regla vigentes, ancla actual y antigüedad, supresión y cuarentena de resultados inciertos. El panel privado muestra hasta 100 ocurrencias con estado SMTP_ACCEPTED (no recepción). CLI de laboratorio de un evento y barrido acotado de hasta 20 eventos con cursor persistente y cuota global compartida. 022–023 son borradores SQL sin aplicar; producción, cron y correo real no habilitados ni ejecutados. Ver [contrato de entrega](docs/84-remember-entrega.md) y [estado vigente](docs/70-estado-vigente.md).

## Fecha principal y Remember persistente de laboratorio

Fecha principal privada con inicio/fin UTC canónicos y zona IANA explícita (2000–2100), revisiones y borrado lógico. Remember admite ancla de evento o actividad, reglas persistentes versionadas y eliminación irreversible del ID. Consentimiento independiente vinculado al propietario activo y correo verificado; no recibe direcciones del cliente. Materialización manual de ocurrencias debidas en ventana de 900 s, con identidad estable por regla/ordinal, transacción y dedupe. Exportación privada de fecha principal ICS con UID separado y SEQUENCE de fecha. Cuatro borradores SQL 018–021 sin aplicar; flags de laboratorio independientes y desactivados por defecto. La materialización se conserva independiente de la cola de entrega explícita de laboratorio descrita arriba; no se programa cron ni se ha enviado correo real. Ver [contrato](docs/83-remember-persistencia.md), [QA](docs/10-qa-operaciones.md) y [estado vigente](docs/70-estado-vigente.md).

## Sitemap segmentado y Remember

El sitemap dispone de un índice fijo de 256 particiones por prefijo binario del ID de evento, con límites por partición (500 candidatos y 32 MiB de revisiones), cuota independiente y router XML de habilitación explícita. No se monta en el índice público. Los lectores públicos y de invitados vuelven a verificar el reloj de DB al final de la lectura. El panel privado ofrece previsualización Remember habilitable por configuración de laboratorio, con recurrencias y fechas relativas a actividades existentes; la previsualización no guarda reglas ni entrega correos; las reglas se guardan en rutas separadas de laboratorio. El emisor admite dos ICS privados y dos CSV autorizados. Ver [estado vigente](docs/70-estado-vigente.md) y [Remember](docs/82-remember-preview.md).

## Tarjetas, cronograma de invitados y publicación de laboratorio

Los micrositios públicos de laboratorio enlazan cinco tarjetas HTML (dos digitales y tres imprimibles) y descarga QR PNG. Cada solicitud exige autorización pública vigente y revisión íntegra; las tarjetas comparten paleta, título, fecha y lugar publicados, no el dibujo completo del Studio. Los enlaces y el QR codifican la dirección canónica aún no habilitada; la vista advierte el carácter de laboratorio. El cronograma compartido ofrece descarga ICS puntual, con nueva autorización en servidor y sin actividades privadas. No es un feed ni la exportación de fecha principal del evento. Sitemap y lector público comparten la validación de revisión. [Estado y gates](docs/70-estado-vigente.md) · [Contratos](docs/23-tarjetas-compartir-calendario.md).

## Sitemap y QR de laboratorio

`PublicSitemap` y `PdoPublicSitemap` generan XML de eventos públicos indexables bajo la política existente; indexación deshabilitada por defecto y siempre en sandbox. `LocalQrEncoder` genera PNG QR Model 2 ECC M con PHP/zlib, sin GD, Composer ni API externa, y conserva el puerto de tarjetas físicas. Las pruebas focalizadas y los límites de montaje/SQL/impresión se detallan en [estado vigente](docs/70-estado-vigente.md), [SEO](docs/07-seo-geo.md) y [tarjetas](docs/23-tarjetas-compartir-calendario.md).

## Compatibilidad y regresiones vigentes

Preflight PHP 8.5.x de 64 bits con libcurl >= 7.85.0 y opciones HTTPS de cadena. Los runners rechazan diagnósticos PHP y Python optimizado; el manifiesto coteja catálogo y proyectos reales. OIDC valida datos locales antes de consumir state o iniciar intercambio. Invitados rechazan instantes UTC no canónicos. Ver [QA](docs/10-qa-operaciones.md) y [estado vigente](docs/70-estado-vigente.md). El laboratorio no acredita aceptación integral ni habilita producción.

Marca: Celebritte. Dominio elegido: celebritte.com. Eslogan propuesto: «Antes de vivirlo, empezá a soñarlo».

Plataforma SaaS multiusuario y multievento, sin IA. Diseñá gratis; pagá por activar un evento y sus adicionales. Hosting compartido Hostinger, mercado Latinoamérica, español/inglés/portugués, registro email/Google/Microsoft. El lanzamiento comercial exige 50 diseños base totalmente editables; 250+ familias tipográficas y 150+ paletas son objetivos de catálogo. Meta editorial de 1.000 páginas SEO/GEO útiles, sin multiplicación artificial de contenido. Precios, planes, duración y publicaciones gratuitas configurables desde administración.

## Administración de laboratorio

MFA TOTP y permisos globales, aprovisionamiento CLI, precios versionados, cupones y campañas gratuitas con otorgamiento separado de Mercado Pago. Rutas privadas sin montaje público, moderación de cuentas y eventos e índice de auditoría; borradores 013–016 no aplicados y aceptación SQL confirmada en 49868034604. Ver [contrato](docs/04-administracion.md) y [estado vigente](docs/70-estado-vigente.md).

## Documentación
- [Producto](docs/01-producto.md)
- [Arquitectura y datos](docs/02-arquitectura.md)
- [Seguridad y privacidad](docs/03-seguridad.md)
- [Administración y precios](docs/04-administracion.md)
- [Pagos y publicación](docs/05-pagos.md)
- [Studio y catálogo](docs/06-editor-catalogo.md)
- [SEO/GEO y CMS](docs/07-seo-geo.md)
- [Integraciones](docs/08-integraciones.md)
- [Ruta de vuelo](docs/09-ruta-de-vuelo.md)
- [QA y operaciones](docs/10-qa-operaciones.md)
- [Decisiones y referencias](docs/11-decisiones-referencias.md)
- [Deuda técnica](docs/12-deuda-tecnica.md)
- [Contrato de publicación](docs/13-contrato-publicacion.md)
- [Preflight Hostinger](docs/14-hostinger.md)
- [Internacionalización](docs/15-i18n.md)
- [Identidad y tenancy](docs/16-identidad-tenancy.md)
- [Configuración y migraciones](docs/17-configuracion-migraciones.md)
- [Ejecutor de migraciones](docs/18-ejecutor-migraciones.md)
- [Registro y autorización](docs/19-registro-autorizacion.md)
- [Verificación de correo](docs/20-verificacion-email.md)
- [Autenticación y sesiones](docs/21-autenticacion-sesiones.md)
- [Recuperación de contraseñas](docs/22-recuperacion-password.md)
- [Tarjetas, compartir y calendario](docs/23-tarjetas-compartir-calendario.md)
- [Rate limiting](docs/24-rate-limiting.md)
- [Transporte de sesiones y CSRF](docs/25-transporte-sesiones-csrf.md)
- [Gateway de identidad](docs/26-gateway-identidad.md)
- [Adaptador HTTP de identidad](docs/27-adaptador-http-identidad.md)
- [Respuesta HTTP de identidad](docs/28-respuesta-http-identidad.md)
- [Formularios de identidad](docs/29-formularios-identidad.md)
- [Router y emisión de identidad](docs/30-router-emision-identidad.md)
- [Panel del organizador](docs/31-panel-organizador.md)
- [Bootstrap de identidad](docs/32-bootstrap-identidad.md)
- [Integración del bootstrap](docs/33-integracion-bootstrap.md)
- [HTTP de laboratorio](docs/34-http-laboratorio-identidad.md)
- [Aprovisionamiento de identidad](docs/35-aprovisionamiento-identidad.md)
- [Entrada bloqueada](docs/36-entrada-bloqueada.md)
- [Despacho privado](docs/37-despacho-privado.md)
- [Auditoría de topología](docs/38-topologia-esquema.md)
- [Auditoría de columnas e índices](docs/39-columnas-esquema.md)
- [Integridad de esquema y ledger](docs/40-integridad-esquema.md)
- [Auditoría de seguridad del esquema](docs/41-seguridad-esquema.md)
- [Laboratorio MariaDB](docs/42-laboratorio-mariadb.md)
- [Studio piloto e inventario](docs/43-studio-pilotos.md)
- [Dirección artística](docs/44-direccion-artistica.md)
- [Colección premium de 50](docs/45-coleccion-premium.md)
- [Tarjeta y apertura](docs/46-tarjeta-apertura.md)
- [Demostración botánica y QA](docs/47-demo-herbario.md)
- [Catálogo tipográfico](docs/48-tipografias.md)
- [Paleta RGB e historial](docs/49-colores-rgb.md)
- [Fotografía y encuadre](docs/50-fotografia-encuadre.md)
- [Arte botánico editable](docs/51-arte-botanico.md)
- [Ilustraciones vectoriales](docs/52-ilustraciones-vectoriales.md)
- [Colección vectorial](docs/53-coleccion-vectorial.md)
- [Inspector de objetos botánicos](docs/54-objetos-botanicos.md)
- [Objetos vectoriales](docs/55-objetos-vectoriales.md)
- [Edición directa en lienzo](docs/56-edicion-lienzo.md)
- [Tiradores de transformación](docs/57-tiradores-transformacion.md)
- [Edición directa de láminas](docs/58-edicion-laminas.md)
- [Guías magnéticas](docs/59-guias-magneticas.md)
- [Movimiento accesible](docs/60-movimiento-accesible.md)
- [Selección múltiple y capas](docs/61-seleccion-multiple.md)
- [Grupos y bloqueo](docs/62-grupos-bloqueo.md)
- [Arrastre múltiple](docs/63-arrastre-multiple.md)
- [Duplicación de objetos](docs/64-duplicacion-objetos.md)
- [Eliminación de copias](docs/65-eliminacion-copias.md)
- [Escala grupal](docs/66-escala-grupal.md)
- [Rotación grupal](docs/67-rotacion-grupal.md)
- [Alineación y distribución](docs/68-alineacion-distribucion.md)
- [Imán grupal y QA](docs/69-iman-grupal-qa.md)
- [Estado vigente y gates](docs/70-estado-vigente.md)
- [Seguridad](SECURITY.md) · [Changelog](CHANGELOG.md)

## Invariantes
- Autorización server-side en cada operación, archivo, job, exportación y API.
- Borradores privados por defecto; pago, publicación, privacidad e indexación independientes.
- Nunca activar una publicación por retorno de navegador ni datos de pago enviados por cliente.
- Un motor de plantillas versionado; ninguna IA ni código arbitrario de clientes.
- SEO comercial sin exposición de información privada; noindex no es autorización.
- No-go ante fallas críticas/altas, bypass, aislamiento roto o restore no probado.

## Pruebas
Ejecutar `PHP_BIN=php8.5 bash scripts/test.sh` con PHP 8.5.x de 64 bits (o `bash scripts/test.sh` si `php` apunta a 8.5). Objetivo obligatorio aún no validado en Hostinger. Las pruebas 8.4 son evidencia histórica.
Los 50 pilotos están codificados, sin aprobación comercial. El panel privado, billing y publicación cuentan con adaptadores de laboratorio; no acreditan SQL real, HTTP integral ni despliegue. Consultar [estado vigente](docs/70-estado-vigente.md) y sus evidencias separadas.

## Procedencia
Importación revisada del proyecto local v0.2.0 (anteriormente Celebrélie, commit local 6b7394e0ccbbcb8e843c277bd76c5b6795e254f3). El historial remoto se inicializó por separado; no se afirma que el SHA local sea ancestro remoto. Las decisiones más recientes prevalecen. Confirmar registro de dominio y antecedentes marcarios antes del lanzamiento.

## Actualización 0.4.0
F0/F1: primitivas Credentials y ProfileSlug, preflight CLI y migración inicial de nueve tablas. Ejecutar `bash scripts/test.sh`; 2.063 aserciones locales (1.920 publicación + 143 identidad). `php scripts/preflight.php` debe aprobar en hosting; entorno local no cumple cinco requisitos. Migración sin ejecutar: no instalar en producción. Ver docs/16-identidad-tenancy.md.

## Actualización 0.5.0
F0/F1: nueva configuración JSON externa validada, conexión PDO local, probe CLI y planificador de migraciones SHA-256 de sólo lectura. `bash scripts/test.sh` incluye la nueva suite y el inventario. `php scripts/migration-plan.php` lista archivos y hashes, no consulta la DB ni ejecuta SQL. `php scripts/db-probe.php /ruta/privada/config.json /ruta/webroot` exige rutas reales autorizadas; ver docs/17-configuracion-migraciones.md. 41 aserciones nuevas aprobadas en PHP 8.4.24; 2.063 anteriores conservan evidencia histórica (2.104 acumuladas, no una corrida integral). Sin PDO MySQL/MariaDB local; no desplegar.

## Actualización 0.6.0
Ejecutor experimental de 001 con SHA-256 fijo, puerto MigrationBackend, adaptador PDO, lock y ledger persistente. `bash scripts/test.sh` incluye 98 aserciones nuevas con backend simulado; 2.104 históricas no reejecutadas (2.202 acumuladas). Sin CLI de aplicación ni SQL ejecutado contra MariaDB. Ver docs/18-ejecutor-migraciones.md. No desplegar.

## Actualización 0.7.0
F1: alta interna de cuenta con email ASCII normalizado, Argon2id, IDs aleatorios, espacio personal, membresía OWNER y perfil privado en una transacción PDO experimental. Política pura de acceso a borradores del dueño verificado. Sin endpoints HTTP, login, envío de verificación, sesiones ni eventos persistidos. `bash scripts/test.sh` incluye tests/registration.php. En esta intervención pasaron 191 aserciones nuevas y 98 de migraciones (289 ejecutadas); 2.104 anteriores no reejecutadas, 2.393 acumuladas. Ver docs/19-registro-autorizacion.md. No desplegar.

## Actualización 0.8.0
F1: EmailVerification y PdoEmailVerificationStore experimental emiten tokens de 256 bits, guardan digest, revocan anteriores y consumen con vigencia inicial de 24 horas y transacción. No SMTP, outbox, endpoint público, sesión ni recuperación de contraseña. `bash scripts/test.sh` incorpora tests/email_verification.php. PHP 8.4.24: 68 checks nuevos + 191 de registro reejecutados = 259 en este incremento; 2.202 históricos de otras suites, 2.461 acumulados. Ver docs/20-verificacion-email.md. No desplegar.

## QA complementario 0.8.0 — 2026-12-06
Se conserva la vigencia provisional de 24 h del código publicado. Se verificaron los blobs de la versión remota y se reejecutaron sus 68 aserciones de verificación y 191 de registro; luego se agregaron cinco aserciones para commit incierto durante consumo e identificador inválido sin acceso al store. Suite final: 73 + 191 = 264 comprobaciones ejecutadas y aprobadas con PHP 8.4.24; 2.202 de otras suites son evidencia histórica (2.466 acumuladas). Sin DB real ni cierre de DT-026/031/033/034. No desplegable.

## Actualización 0.9.0
F1: servicio interno PasswordSession y PdoPasswordSessionStore experimental; login por contraseña para cuenta activa/verificada, comparación dummy para ausencia de candidato, token nuevo de 256 bits con digest, revalidación de hash bajo lock, resolución de sesión y logout. TTL absoluto provisional 12 h. Sin cookie, HTTP, inactividad, limitación de intentos, recuperación, MFA ni OAuth. 25 aserciones nuevas aprobadas con fake store y PHP 8.4.24; 2.466 históricas no reejecutadas (2.491 acumuladas). Ver docs/21-autenticacion-sesiones.md. No desplegar.

## Actualización 0.10.0
F1: PasswordReset y PdoPasswordResetStore experimental, recuperación interna para cuentas activas verificadas con contraseña local. Token de 256 bits, digest y TTL provisional 30 min; consume, cambia hash y revoca todas las sesiones y tokens RESET_PASSWORD restantes en una transacción. Sin entrega, HTTP, rate limit ni login automático. `bash scripts/test.sh` incluye nueva suite: 73 aserciones aprobadas con PDO simulado, 2.491 históricas no reejecutadas (2.564 acumuladas). Ver docs/22-recuperacion-password.md. No desplegar.

## Actualización 0.11.0
F2/F3/F5 (anticipado): ShareMetadata genera head HTML individual para perfil público y evento público activo; separa compartir de indexar. InvitationCard renderiza tarjetas HTML clicables 9:16 y 1:1 y formatos físicos nominales 90×50, 50×90, 100×150 mm con QR local mediante puerto. CalendarInvitation genera Google/Outlook.com/Microsoft 365/ICS y bloque de email ES/EN/PT. 1.538 aserciones nuevas en PHP 8.4.24 y QR sintético escaneado; 2.564 históricas no reejecutadas (4.102 acumuladas). LocalQrEncoder experimental requiere GD y Endroid 6.x fijado/auditado; no instalado. No HTTP, editor, exportación PDF, ruta de imagen/ICS ni SMTP. Tarjetas/calendario privados requieren entrega autorizada pendiente. Ver docs/23-tarjetas-compartir-calendario.md. No desplegar.

## Actualización 0.12.0
F1: AuthThrottle, FixedWindow y FileRateLimitStore incorporan presupuestos por acción/IP/cuenta y global, HMAC-SHA-256 y persistencia local con lock estable y reemplazo atómico de archivo. 91 aserciones nuevas aprobadas en PHP 8.4.24, incluida concurrencia real de 16 procesos (8 permitidos, 8 denegados). 4.102 históricas no reejecutadas (4.193 acumuladas). Componente interno sin integración HTTP ni protección del login público acreditada; almacenamiento single-host pendiente de validación Hostinger y carga. Ver docs/24-rate-limiting.md. No desplegar.

## Actualización 0.13.0
F1: SessionTransport genera valores Set-Cookie host-only Secure/HttpOnly y SameSite, valida Cookie crudo, y emite/verifica CSRF HMAC por acción y binding con TTL 10 min. Exige POST y Origin canónico exacto; Fetch Metadata si presente debe ser same-origin. 295 aserciones nuevas aprobadas en PHP 8.4.24, hashes cotejados; 4.193 históricas no reejecutadas (4.488 acumuladas). No hay emisión HTTP, router, autenticación ni rate limit conectado a este componente, idle timeout o MFA. Ver docs/25-transporte-sesiones-csrf.md. No desplegar.

## Actualización 0.14.0
F1: IdentityGateway compone SessionTransport, AuthThrottle y PasswordSession para login/logout internos. Verifica contexto HTTPS, POST, origen, cookie y CSRF antes de cuota y credenciales; logout revoca antes de limpiar. Contrato de respuesta sin emisión HTTP. 32 aserciones nuevas y 295 de transporte reejecutadas (327 en este incremento); 4.520 acumuladas. Sin router, formularios, navegador ni MariaDB/hosting real. Ver docs/26-gateway-identidad.md. No desplegar.

## Actualización 0.15.0
F1: IdentityPost introduce adaptador de entrada para POST /auth/login y /auth/logout, contexto directo HTTPS canónico, formulario URL-encoded estricto de hasta 8192 bytes y dispatch al gateway. No es un endpoint activo ni lee red por sí solo. 98 aserciones nuevas de parser aprobadas en PHP 8.4.24; 4.520 históricas no reejecutadas (4.618 acumuladas). Dispatch, respuesta HTTP, formularios y hosting siguen pendientes. Ver docs/27-adaptador-http-identidad.md. No desplegar.

## Actualización 0.16.0
F1: IdentityHttp conecta lectura acotada del cuerpo, IdentityPost y el gateway real de login/logout; IdentityResponse valida el par de cookies y describe status y cabeceras defensivas sin emitir HTTP. 165 aserciones nuevas y 98 del parser reejecutadas (263 en esta intervención); 4.783 acumuladas sin duplicar regresiones. Sin front controller, formularios GET, SAPI, navegador, DB real ni despliegue. Ver docs/28-respuesta-http-identidad.md.

## Actualización 0.17.0
F1: IdentityForm genera formularios HTML GET de login/logout ES/EN/PT, preauth CSPRNG y CSRF ligado a cookie/acción, sin mutaciones de cuenta ni emisión HTTP. 238 aserciones nuevas y 165 de integración HTTP reejecutadas (403 ejecutadas; 5.021 acumuladas sin duplicar regresiones). Sin front controller, SAPI, navegador, MariaDB ni Hostinger real. Ver docs/29-formularios-identidad.md. No desplegar.

## Actualización 0.18.0
F1: IdentityRouter y IdentityWire unifican GET/POST de login/logout y IdentityEmitter emite status, cabeceras separadas y cuerpo desde SAPI limpio. 29 aserciones de contrato con dobles y 4 escenarios HTTP de loopback sintéticos aprobados en PHP 8.4.24; 5.050 aserciones acumuladas (5.021 históricas no reejecutadas). Ejecutar php tests/identity_router.php y, por separado, bash tests/identity_router_http.sh en laboratorio local. No hay front controller público, bootstrap real, DB, navegador ni despliegue. Ver docs/30-router-emision-identidad.md.

## Actualización 0.19.0
Nuevo requisito: mini panel privado por evento para anfitrión y colaboradores autorizados; RSVP, mensajes y buenos deseos, notificaciones internas y email al organizador, cronograma, goals de asistencia/recaudación/valor de tarjeta de casamiento y wishlist. GoalProgress implementa cálculo puro en enteros de personas y unidades monetarias menores, faltante/excedente y progreso; 93 aserciones nuevas aprobadas en PHP 8.4.24 (5.143 acumuladas, 5.050 históricas). No se procesa dinero ni se generan órdenes por goals. Panel, datos persistentes, SMTP y rutas todavía pendientes. Ver docs/31-panel-organizador.md. El bootstrap privado de F1 continúa pendiente.

## Actualización 0.20.0
F1: IdentityConfig carga claves separadas CSRF/cuotas y hash señuelo desde archivos privados de formato fijo; IdentityBootstrap define ensamblado del router con store de sesión inyectable y factory PDO real. 50 aserciones nuevas de configuración aprobadas en PHP 8.4.24; 5.143 históricas no reejecutadas (5.193 acumuladas). Lint del ensamblado aprobado, no ejecutado; sin PDO MySQL, front controller, HTTP real ni despliegue. Ver docs/32-bootstrap-identidad.md. El panel organizador conserva el contrato 31.

## Actualización 0.21.0
F1: src/identity-runtime.php carga declaraciones de identidad en orden fijo, sin secretos ni dispatch. IdentityBootstrap::assemble probado con componentes reales, cuotas locales y store de sesión simulado. Router redacta debug y bloquea serialize. 23 aserciones nuevas y 50 regresiones de configuración aprobadas (73 ejecutadas; 5.216 acumuladas). Factory production rechaza ausencia de PDO MySQL, no se probó conexión real. Sin entrypoint, HTTP de red nuevo ni despliegue. Ver docs/33-integracion-bootstrap.md.

## Actualización 0.22.0
F1: recorrido HTTP real por loopback con PHP -S, router, formulario, CSRF, Argon2id, cuotas locales y emisor reales; TLS sintetizado y store de sesión de laboratorio secuencial en archivo. 13 escenarios HTTP aprobados (separados de las 5.216 aserciones PHP acumuladas); 23 de bootstrap y 50 de configuración reejecutadas, 73 regresiones aprobadas. Ejecutar python3 tests/identity_bootstrap_http.py con PHP CLI y Python estándar. Sin front controller de producción, MariaDB, navegador, FPM, TLS real ni despliegue. Ver docs/34-http-laboratorio-identidad.md.

## Actualización 0.23.0
F1: IdentityProvisioner y scripts/identity-provision.php preparan configuración privada nueva exclusivamente offline, con claves CSPRNG, hash señuelo, cuotas vacías, permisos y validación por IdentityConfig. Rechazan destinos existentes; no rotan ni reparan estado. 33 aserciones nuevas, 73 regresiones PHP, 13 escenarios HTTP de loopback y 3 escenarios CLI aprobados. 5.249 aserciones PHP acumuladas; 5.143 históricas no reejecutadas. Sin MariaDB, TLS real, FPM o despliegue. Ver docs/35-aprovisionamiento-identidad.md.

## Actualización 0.24.0
F1: primer punto de entrada público bloqueado incondicionalmente (503 sin cuerpo, cookies ni carga de identidad); public/.htaccess candidata Apache 2.4; verificador CLI de inventario y hashes de raíz pública. 28 aserciones nuevas y 11 escenarios HTTP de loopback aprobados, 5.277 aserciones acumuladas (5.249 históricas no reejecutadas). Sin ruta de habilitación, DB, Apache/FPM/TLS/Hostinger validados ni despliegue. Ver docs/36-entrada-bloqueada.md.

## Actualización 0.25.0
F1: IdentityEntry añade frontera privada de despacho antes del factory. La entrada pública y ReleaseLayout de 0.24.0 permanecen intactos. 23 nuevas aserciones con dobles; seis escenarios HTTP de regresión sobre index.php remoto aprobado (5.300 acumuladas; 5.277 históricas no reejecutadas). Sin conexión pública al dispatcher, PDO real ni despliegue. Ver docs/37-despacho-privado.md.

## Actualización 0.26.0
F0/F1: SchemaTopology audita inventario de 001 más ledger, motor, collation de tablas de aplicación, claves únicas/primarias ordenadas y relaciones FK locales. PdoSchemaTopology y CLI de metadatos de sólo lectura preparados, sin ejecución contra motor real. 276 aserciones nuevas con fixtures sintéticos, 5.576 acumuladas; 5.300 históricas no reejecutadas. No modifica DDL, no habilita entrada pública. Ver docs/38-topologia-esquema.md.

## Actualización 0.27.0
F0/F1: SchemaColumns amplía la auditoría a 55 columnas de 001 y ledger (tipo, nulabilidad, default, charset/collation y ausencia de generación) y seis formas esperadas de índices secundarios. CLI schema-columns.php ejecuta primero topología y luego columnas. 585 aserciones nuevas con metadatos sintéticos aprobadas en PHP 8.4.24; 6.161 acumuladas, 5.576 históricas no reejecutadas. Adaptador PDO sólo lint, sin MariaDB real ni despliegue. Ver docs/39-columnas-esquema.md.

## Actualización 0.28.0
F0/F1: SchemaIntegrity comprueba dos CHECK de expiración y ledger APPLIED de 001 con SHA-256 fijado y fechas válidas. CLI schema-integrity.php combina topología, columnas e integridad de migración. 52 aserciones nuevas sintéticas aprobadas en PHP 8.4.24; 6.213 acumuladas, 6.161 históricas no reejecutadas. Adaptador PDO sólo lint, sin motor real ni despliegue. Ver docs/40-integridad-esquema.md.

## Actualización 0.29.0
F0/F1: SchemaSecurity verifica inventario visible de triggers, rutinas, eventos y vistas, controles de restricciones activos en sesión y un contrato estrecho de grants directos para login/logout (users SELECT, sessions SELECT/INSERT/UPDATE). CLI schema-security.php usa dos cuentas distintas del mismo esquema. 97 aserciones nuevas sintéticas aprobadas en PHP 8.4.24; 6.310 acumuladas, 6.213 históricas no reejecutadas. Adaptador PDO sólo lint; sin verificación efectiva de roles heredados, visibilidad, motor real o despliegue. Ver docs/41-seguridad-esquema.md.

## Actualización 0.30.0
F0/F1: laboratorio MariaDB en dos etapas (prepare y exercise) para un esquema desechable explícito, con migración 001, auditores, pruebas negativas de permisos y constraints, y sesiones reales previstas. 80 aserciones nuevas de barreras aprobadas y tres PHP con lint; dos usos incorrectos CLI rechazados. 6.390 aserciones acumuladas, 6.310 históricas no reejecutadas. El flujo con motor no se ejecutó por falta de MariaDB/PDO MySQL; no desplegar. Ver docs/42-laboratorio-mariadb.md.

## Actualización 0.31.0
F2/F5 anticipadas por pedido de catálogo: 12 pilotos editables en studio/pilot.html, inventario studio/catalog-plan.json (35 familias, 310 previstos, 12 pilotos, 298 por crear, 0 aprobados comercialmente). Abrir HTML local, fuera de public/. Chromium 144: smoke de los 12 diseños y 24 vistas, edición, imágenes, JSON y aislamiento; prueba de inventario aprobada. Editor experimental sólo ES, memoria temporal, no servidor, publicación o envíos. 6.390 aserciones PHP históricas sin reejecutar; pruebas Studio separadas. Ver docs/43-studio-pilotos.md. No desplegar.

## Actualización 0.32.0
Studio 0.32.0: se prioriza calidad artística frente al hito de 40 por instrucción del usuario. Cuatro bases refinadas de las 12 existentes: Herbario de amor, Pétalos de seda, Blanco editorial y Pasaporte al sí. Ilustraciones vectoriales propias para dos, controles accesibles y prueba Chromium de 24 vistas aprobada. 12 pilotos, 298 por crear, 0 aprobados comercialmente. Ver docs/44-direccion-artistica.md. Sin despliegue.

## Actualización 0.33.0
Meta comercial vigente: 50 bases premium originales y completamente editables. 50 briefs, 12 pilotos, 38 por implementar, 0 aprobados. Ver docs/45-coleccion-premium.md. Las cifras de versiones anteriores son históricas. Estudios CSS de Noir doré y La gran función pendientes de QA; no desplegar.


## Actualización 0.34.0
Meta vigente: 50 diseños, hitos 12/25/40/50; 12 pilotos, 38 pendientes, 0 aprobados. Las metas anteriores son históricas. Gate artístico vigente: seis criterios 0–5, mínimo 27/30 y ninguno inferior a 4, revisión humana y gates técnicos/licencias adicionales. Sin nueva validación Chromium/PHP ni producción.


## Actualización 0.35.0 — niveles de riqueza visual
Cada base tiene tres perfiles: minimalista, intermedio y avanzado. Meta 50 bases únicas y hasta 150 presentaciones, no 150 bases. Studio piloto: selección reversible en estado local, conserva textos, imágenes, paleta y bloques; exportación JSON incluye density y motion. Intermedio por defecto; avanzado añade capas decorativas y animaciones CSS acotadas, con apagado explícito y prefers-reduced-motion. Son prototipos compartidos, no tres direcciones artísticas finales por base. Pendientes: recursos temáticos originales por nivel, coreografía de apertura y scroll, transiciones específicas, tarjeta coherente, QA 36 variantes piloto y 150 finales, rendimiento móvil, accesibilidad y revisión humana. No desplegar.


## Actualización 0.36.0 — arte temático avanzado
Los 12 pilotos reciben motivos vectoriales propios de geometría fija y 12 entradas animadas diferenciadas por composición. Se reemplazan los glifos decorativos compartidos por SVG DOM sin markup de usuario; 16 motivos acotados en márgenes, animaciones finitas, sin red. Conserva niveles, controles de ornamento y movimiento reducido. No equivale a ilustración comercial final, apertura cinematográfica, scroll coreografiado ni validación visual. Pendiente Chromium, PHP, contraste, edición, rendimiento y revisión humana; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobados, NO-GO.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. Ver docs/46-tarjeta-apertura.md. No desplegar.


## Actualización 0.38.0 — transiciones de recorrido
Se preserva la tarjeta/apertura explícita de 0.37.0 (384209d) y su foco. Studio incorpora control independiente de transiciones, efecto de entrada al abrir en avanzado y desplazamientos breves por composición al llegar a secciones; IntersectionObserver de un uso por sección y desconexión al reconstruir. No se oculta contenido; minimalista sin scroll animado, intermedio suave, avanzado temático. Respeta apagado global y reduced-motion. 50 bases / 150 presentaciones objetivo, 12 pilotos / 36 variantes, 0 aprobados. Sin nueva ejecución Chromium/PHP ni aprobación humana; no desplegar.


## Actualización 0.39.0 — demostración botánica
Herbario de amor dispone de un estudio artístico HTML independiente en `studio/demos/herbario-de-amor.html`, enlazado desde el Studio. Tres niveles, geometría vectorial original, apertura explícita, navegación y RSVP simulado sin persistencia ni red. Prueba local de la demo en Chromium: 12 combinaciones de 390/1100 px, tres niveles y dos preferencias de movimiento; apertura, foco, reset, ausencia de overflow global y solicitudes HTTP(S). No se reejecutó el Studio integrado ni PHP. La demo no es todavía el renderer editable de producción, no incrementa el catálogo y no acredita aprobación artística ni publicación. 50 bases objetivo, 12 pilotos, 36 presentaciones piloto y 0 aprobaciones. NO-GO.


## Actualización 0.40.0 — catálogo tipográfico ampliado
Inventario Fontsource fijado por blob: 2.192 familias/IDs publicados, 2.183 paquetes estáticos y nueve sólo variables; 16 pilas locales como fallback. Selector buscable, dos fuentes independientes y controles globales de peso, cursiva, escala, tracking, interlineado y alineación; tarjeta y micrositio comparten estado. Las familias no instaladas aparecen deshabilitadas. Instalador npm opt-in por IDs o --all, versiones fijadas, sin scripts, licencias permitidas y textos conservados, CSS local bajo demanda; preview generado separado con CSP de mismo origen. No se descargaron paquetes en esta sesión por falta de red del entorno; no se acredita cobertura real ni QA Chromium/PHP. Pendientes licencia individual, instalación completa, cobertura ES/EN/PT, editor por elemento, exportación, rendimiento y revisión humana. NO-GO. Ver docs/48-tipografias.md.


## Actualización 0.41.0 — colores RGB y recientes
Selector reutilizable para todo campo de color del Studio (fondo, texto, acento y tarjetas): paleta nativa, HEX y RGB entero 0–255, validación y aplicación explícita. Historial compartido de hasta 30 colores distintos, más recientes primero, normalización HEX, sin registrar valores iniciales ni cambios de plantilla/undo. Persistencia local por navegador/origen mediante localStorage, alternativa en memoria si falla; borrar historial manualmente. No sincroniza cuentas ni incluye historial en JSON del evento. Pruebas preparadas, comprobación estática únicamente; no se acredita QA Chromium/PHP. Pendiente integración por elemento, capas artísticas y producción. NO-GO. Ver docs/49-colores-rgb.md.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Ver docs/50-fotografia-encuadre.md. No desplegar.


## Actualización 0.43.0 — rueda cromática RGB
Por pedido del usuario se reemplaza el selector nativo por rueda cromática completa (tono/saturación) y plano bidimensional de saturación/luminosidad, estilo selector gráfico de diseño, sin sliders. Clic/arrastre aplica al completar gesto; teclado, RGB y HEX siguen disponibles; cancelación restaura valor aplicado. Se conservan los 30 recientes únicos y persistencia local, sin registrar movimientos intermedios. Componente común para fondo, texto, acento y tarjetas; futuro arte por capas pendiente. Se preserva fotografía/encuadre de 0.42.0. Pruebas de navegador ampliadas, no ejecutadas; sin nuevas aprobaciones ni despliegue. Ver 49. NO-GO.


## Actualización 0.44.0 — arte botánico editable
Herbario de amor incorpora dos ilustraciones vectoriales proporcionales compartidas por portada y tarjeta, con capas independientes de follaje, flores y destellos, seis campos nuevos de estado, rueda cromática RGB/HEX y 30 recientes. Minimalista sin atlas, intermedia seis ramas/dos flores, avanzada catorce ramas/ocho flores/32 destellos si están habilitados. Animaciones finitas y movimiento reducido. Se conserva fotografía/encuadre y tipografía. El SVG sigue siendo fijo y no permite editar cada pétalo ni posición. Sintaxis JS comprobada; prueba Chromium preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 36 variantes y cero aprobaciones. No desplegar. Ver 51.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Ver docs/52-ilustraciones-vectoriales.md. NO-GO.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. Ver docs/53-coleccion-vectorial.md. NO-GO.


## Actualización 0.47.0 — inspector de objetos botánicos
Herbario: 54 objetos estables, desplazamiento X/Y, escala, rotación, opacidad, orden relativo por lado, visibilidad, movimiento y color con rueda RGB/HEX y 30 recientes. Herencia de capa, reset por objeto, undo/redo y exportación JSON; tarjeta y portada comparten estado. Se conserva íntegra la colección de doce pilotos con arte temático de 0.46.0. Sin arrastre directo ni edición de pétalos. Sintaxis y DOM simulado comprobados para el atlas; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Ver 54. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Ver docs/55-objetos-vectoriales.md. NO-GO.


## Actualización 0.49.0 — edición directa en lienzo
Herbario incorpora modo explícito Mover ornamentos, selección en el SVG y arrastre de ramas/flores/destellos visibles, indicador de selección y sincronización del inspector. Coordenadas locales por matriz inversa (incluido lado derecho reflejado), límites existentes, borrador visual y un commit de undo por gesto completado; Escape/cancelación revierte, edición no exporta selección. El modo suspende animación del atlas y no afecta apertura ni foto; se desactiva en minimalista o sin ornamento. Se conserva el inspector de 219 objetos de once láminas y 54 botánicos (273 total). Arrastre sólo botánico; tiradores de escala/rotación, teclado directo y otros estilos pendientes. Sintaxis y matemática comprobadas; nueva prueba Playwright preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, cero aprobadas. Ver 56. NO-GO.


## Actualización 0.50.0 — tiradores de transformación
Modo Mover ornamentos de Herbario: contorno de selección, tirador cuadrado de escala uniforme y circular de rotación, tamaño ajustado a pantalla, origen local SVG compartido con inspector, rotación opcional en pasos de 15° con Shift. Un gesto confirmado = un cambio en historial; Escape/cancelación conserva el estado previo. Las marcas de edición son efímeras, no se exportan ni aparecen fuera del modo. Se conservan 273 objetos por inspector y arrastre sólo de Herbario. Sintaxis JS y nueve comprobaciones matemáticas ejecutadas; prueba de navegador preparada, no ejecutada. Falta validar hit testing, tiradores recortados, escala táctil, rotación reflejada, otras láminas y QA integral. 50 bases objetivo, 12 pilotos, cero aprobadas. Ver 57. NO-GO.


## Actualización 0.51.0 — edición directa en doce pilotos
El modo Mover ornamentos se extiende a las once láminas vectoriales: selección, arrastre, escala uniforme y rotación con Shift a 15°, usando los mismos overrides del inspector. Contorno y tiradores son hermanos del objeto para no modificar su pivote CSS. Coordenadas SVG, límites de lámina ±100, historial por gesto y cancelación; tarjeta/micrositio comparten estado. Se conserva Herbario y 273 objetos editables. Sintaxis JS y seis comprobaciones matemáticas ejecutadas; prueba Playwright de once estilos preparada, no ejecutada. Pendiente hit testing, recorte de tiradores, táctil, foco, contraste, guías, agrupación y QA integral. 50 bases objetivo, 12 pilotos, cero aprobadas. Ver 58. NO-GO.


## Actualización 0.52.0 — guías magnéticas
Modo de edición de los doce pilotos con guías de alineación a bordes/centros de objetos visibles del mismo SVG y de su viewBox, tolerancia de seis píxeles CSS, proyección local y límites existentes. Guías independientes por eje, botón de activación y Alt para desplazamiento libre; Shift conserva giro de 15°. Sólo durante arrastre; candidatos congelados por gesto, un cambio de historial, limpieza al cancelar o confirmar. No cruza atlas botánicos ni alinea con texto/foto; no hay distribución o agrupación. Sintaxis y ocho casos matemáticos ejecutados; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 59. NO-GO.


## Actualización 0.53.0 — precisión de selección y movimiento accesible
Umbral de tres píxeles CSS antes de aplicar arrastre/ajuste magnético: clic sin movimiento sólo selecciona. Controles de desplazamiento por botones y teclado, pasos de 1/10 unidades, límites del inspector y sentido visual correcto en atlas derecho reflejado. Movimiento libre sin imán, historial por acción y estado común tarjeta/portada; controles no exportables. Conserva doce pilotos y 273 objetos. Sintaxis y ocho casos lógicos ejecutados; prueba Playwright preparada, no ejecutada. La demostración en línea anterior falló en el cliente de chat, no demuestra un fallo del Studio; sustitución de la vista ilustrativa independiente. Pendiente QA real de gestos, foco, táctil, selección múltiple y panel de capas. 50 bases objetivo, cero aprobadas. Ver 60. NO-GO.


## Actualización 0.54.0 — panel de capas y selección múltiple
Panel de objetos visibles en los doce pilotos, selección por casillas, seleccionar todos/limpiar, contornos de edición y movimiento conjunto por botones/flechas de 1/10 unidades. Límite común preserva desplazamiento relativo en coordenadas locales, incluso atlas derecho reflejado; un cambio de historial por acción, selección fuera del JSON. Clic directo o inspector vuelven a edición individual. No hay arrastre múltiple, agrupación persistente, orden jerárquico ni duplicación libre. Sintaxis y seis casos de movimiento conjunto comprobados; prueba Playwright preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 61. NO-GO.


## Actualización 0.55.0 — grupos y bloqueo de transformación
Panel de capas de los doce pilotos: grupos guardados por composición con IDs/nombres automáticos, selección de miembros visibles no bloqueados, desagrupación, bloqueo individual o conjunto y desbloqueo del estilo. El bloqueo impide posición, escala, rotación, orden y reset; conserva color, opacidad, visibilidad y animación. Arrastre/tiradores, inspector y flechas respetan bloqueo; grupos/locks forman parte del estado local y exportación JSON, con undo/redo. Grupos disjuntos, máximo 27 por estilo, sin jerarquía ni transformación grupal por mouse. Los grupos son selecciones reutilizables, no nodos SVG. Sintaxis y seis casos de lógica comprobados; Playwright integral preparado no ejecutado (checkout remoto no accesible desde runtime local). 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 62. NO-GO.


## Actualización 0.56.0 — arrastre de selección múltiple
Los doce pilotos permiten arrastrar un miembro marcado para mover conjuntamente objetos visibles desbloqueados, incluidos grupos recuperados. Se congelan offsets iniciales; límites comunes, espejo derecho y borrador DOM; contornos actualizados durante gesto. Escape/pointercancel restauran todos, clic sin movimiento no cambia historial; una confirmación = una entrada. Se conserva selección, color, locks y estado compartido. Arrastre múltiple sin imán, giro/escala grupal ni jerarquía. Sintaxis y simulación de traslado, límites, espejo y restauración comprobados; prueba de eventos de navegador preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 63. NO-GO.


## Actualización 0.57.0 — duplicación experimental
Copias de SVG propio con IDs y overrides independientes, desplazamiento acotado, máximo 54 copias por estilo, historial atómico y estado compartido tarjeta/micrositio. Excluye bloqueados. No clona grupos como entidad ni permite eliminar copias individualmente aún. Prueba lógica preparada; ejecución, integración y QA real pendientes. Sin nuevas plantillas ni aprobaciones. NO-GO.


## Actualización 0.58.0 — eliminación de copias
Elimina únicamente copias visibles desbloqueadas seleccionadas; conserva originales, limpia overrides y referencias a grupos, disuelve grupos de menos de dos miembros y registra una operación de historial. Sin eliminación de originales ni copias ocultas desde capas. Prueba lógica preparada; ejecución y navegador pendientes. NO-GO.


## Actualización 0.59.0 — escala grupal experimental
Botones ±10% sobre selección visible desbloqueada dentro de un único SVG. Escala uniforme y desplazamiento de pivotes alrededor de su media; se rechaza toda operación fuera de límites, con redondeo entero. Una entrada de historial. No cruza atlas, no hay tiradores grupales ni rotación grupal. Prueba lógica preparada, ejecución y QA navegador pendientes. NO-GO.


## Actualización 0.60.0 — rotación grupal experimental
Botones ±15° en una selección visible desbloqueada de un único SVG; pivote medio, inversión angular en atlas reflejado, rechazo conjunto de límites y una entrada de historial. Conserva escala, duplicación y borrado. No hay tiradores, transformación entre atlas ni imán grupal. Prueba lógica preparada; ejecución integral pendiente. NO-GO.


## Actualización 0.61.0 — alineación y distribución experimental
Alineación por pivotes X/Y y distribución equidistante de pivotes X/Y (mínimo tres miembros), en un único SVG, selección visible desbloqueada, rechazo atómico fuera de límites, historial único. No equivale a distribución por huecos entre bordes ni alineación entre atlas. Rotación y escala grupal por botones conservadas. Pruebas preparadas, no ejecutadas; sin nuevas bases ni aprobación comercial. NO-GO.


## Actualización 0.62.0 — imán grupal y runner
Arrastre conjunto con guías de bordes/centros de la unión de selección en un único SVG; excluye miembros seleccionados de candidatos, tolerancia previa de seis píxeles CSS, límites comunes, Alt libre y limpieza al cancelar. Entre atlas sigue libre. Runner separado scripts/test-studio.sh para sintaxis y seis suites lógicas; --browser ejecuta suites restantes. Preparado, no ejecutado en este entorno. Sin nuevas bases ni aprobaciones. NO-GO.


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


## Migración obligatoria a PHP 8.5 — v0.62.0
Runtime objetivo PHP 8.5.x de 64 bits para desarrollo, QA y producción. Política PhpRuntime central, check CLI y preflight coherentes; runner usa PHP_BIN (un único ejecutable, por defecto php) y aborta antes de lint/pruebas si no cumple. PHP 8.6+ requiere revisión explícita. Evidencia local PHP 8.4.24: lint de tres archivos nuevos, 10 comprobaciones de política y rechazo real exit 1. Esto NO acredita compatibilidad ni ejecución bajo 8.5. Pendientes instalación PHP 8.5, revisión de API/deprecaciones, extensiones, regresiones, SAPI/FPM, cron, MariaDB y Hostinger. DT-002/017/027 y demás bloqueantes abiertos. NO-GO.


## Estado actual y ejecución
[Estado vigente y evidencia](docs/70-estado-vigente.md) es la fuente de verdad transversal. 50/50 pilotos, 0 bases pendientes, 0 aprobados. Ejecutar `PHP_BIN=php8.5 bash scripts/test-all.sh` en laboratorio con PHP 8.5 y extensiones; no es un despliegue. Las revisiones SQL 002–010 (organizador, facturación, revisiones y acceso invitado) siguen siendo borradores en `database/drafts`, no migraciones aceptadas. Producción NO-GO.

### Organizador: laboratorio integrado

API privada y UI con RSVP, CRUD agenda/wishlist, moderación/lectura/archivo, alta y cambios de cupos y eliminación de invitaciones pendientes. CAS, CSRF separados, sesión revalidada y límites. Bootstrap PDO y ejercicio MariaDB desechable preparados; no se activó producción. 340 comprobaciones del organizador y 11 de configuración privada aprobadas en PHP 8.4.24, recorrido Chromium/loopback verificado. PHP 8.5 obligatorio; faltan DB real, envío, invitados y aceptación integral. Consulte [contrato](docs/31-panel-organizador.md) y [gates](docs/70-estado-vigente.md).

### Facturación interna experimental

Cotización versionada, checkout/cancelación PDO, claim durable, conciliación con ledger y derechos de publicación pagados y gratuitos en laboratorio. Falta dispatcher externo, webhook autenticado, administración y aceptación con Mercado Pago/SQL real. Borradores 005–007 no aplicados. Ver [pagos](docs/05-pagos.md).

### Publicación e invitados: laboratorio integrado

API owner con CSRF separado para borrador, publicación y credenciales; panel con importación/exportación JSON, Studio directo, historial/restore, PNG normalizado, CAS, publicación/retirada, emisión y revocación. La vista invitado reutiliza el arte y los estilos de Studio, valida el modelo publicado y canjea un código manual sin exponerlo en URL. Montaje sandbox explícito, entrada pública aún cerrada. RSVP familiar con cupos/CAS y mensajes/deseos con deduplicación y moderación integrados en el micrositio de laboratorio. 474 checks PHP sobre 16 suites, 1056 checks V8 con DOM simulado y recorridos Chromium aislados de ambos formularios invitados. Falta aceptación SQL/HTTP real, edición directa persistente, media, agenda/wishlist dinámicos de invitado, entrega segura y QA visual comercial. Ver [contrato](docs/13-contrato-publicacion.md) y [estado vigente](docs/70-estado-vigente.md).

### Backup offline de artefactos (DT-008 parcial)

Herramienta CLI de cifrado, autenticación y restauración a archivo nuevo: V1 hasta 16 MiB; V2 streaming hasta 1 GiB por artefacto, probado con 32 MiB + 19 bytes bajo límite de memoria de 12 MiB. 190 checks V2 y 50 V1 en PHP 8.4.24; no prueba restore de MariaDB ni aceptación 8.5. [Operación y límites](docs/71-backup-artefactos.md).


### Preferencias privadas del organizador

La meta de asistencia y la preferencia de compartir deseos aprobados se editan en el panel de laboratorio, con persistencia PDO preparada, CAS y CSRF de contenido. No conceden acceso público. Ver [contrato del organizador](docs/31-panel-organizador.md) y [evidencia vigente](docs/70-estado-vigente.md). La meta monetaria tiene contrato y adaptador de laboratorio (004); falta aceptación SQL real.


### Orquestación de notificaciones

Worker de lotes con leases, revalidación, supresión, resultados ambiguos y contenido mínimo ES/EN/PT. Sin envío real ni resolución persistente habilitados. [Contrato](docs/72-worker-outbox.md).


Grulla de papel y Estancia del sur incorporan ilustraciones SVG originales (22 y 29 objetos raíz), composiciones propias y tarjeta coordinada. [Evidencia y límites](docs/70-estado-vigente.md).

### Recuperación de proyectos Studio

Importar JSON local v1 restaura composición, textos, bloques, capas, copias, grupos, bloqueos y fotos validadas. Undo conserva la edición previa; se rechazan archivos inválidos y lecturas obsoletas. Sin autosave ni persistencia de servidor. [Contrato](docs/73-importacion-studio.md).

Transporte SMTP de TLS implícito (TLS 1.2/1.3, verificación de CA y hostname, AUTH PLAIN sólo dentro de TLS, MIME UTF-8/base64, tiempo acotado de I/O y clasificación de resultado final DATA). 55 comprobaciones ejecutadas en PHP 8.4.24 y servidor TLS sintético loopback; blobs exactos cotejados. No SMTP externo, no credenciales reales, no resolver persistente ni cron. El timeout de DNS del sistema puede exceder el plazo interno; no garantiza exactly-once. Ver [contrato](docs/72-worker-outbox.md). DT-058 abierto.


### Preferencia de avisos y SMTP

Opt-in explícito por evento, vinculado al correo verificado y con supresión de backlog. Borrador 003, adaptador PDO y panel de laboratorio opcionales; SMTP TLS probado sólo por loopback. No activar cron ni envío externo. [Contrato](docs/74-consentimiento-avisos.md).


### Worker CLI de avisos

Configuración privada validable sin red, ejecución sólo con flag explícito y enabled=true, mutex local y cuota durable previa a lease. El runbook [75](docs/75-worker-cli.md) mantiene producción y cron deshabilitados.


Metas monetarias privadas: revisiones append-only con actor/fecha, moneda fija y cálculo en unidades menores. API y panel opcionales de laboratorio 004, sin pagos. [Contrato](docs/76-metas-monetarias.md).


Gestión de eventos propios: listado, creación privada, edición y archivo de borradores mediante API y pantalla de laboratorio opcionales. Sin publicación ni cobro. [Contrato](docs/77-eventos-propios.md).

Studio: copia de recuperación local voluntaria (IndexedDB), sin sincronización ni autoguardado. Ver [73](docs/73-importacion-studio.md).

Autoguardado local voluntario, desactivado al abrir, ranura independiente de la copia manual, debounce 1,5 s después de edición/undo/redo, validación de esquema y fotos, confirmación de transacción, CAS por token, tombstone al eliminar y detención ante conflicto. No restaura automáticamente; exige recuperar/eliminar una copia de otra sesión antes de activar. Cambio/restablecimiento de plantilla e importación desactivan el autoguardado. [78](docs/78-autoguardado-studio.md).

Exportación puntual del cronograma privado del organizador: GET /organizer/{workspace}/{event}/calendar.ics sobre snapshot propietario autorizado, cuota GET y controles de sesión/origen existentes. ICS UTC, UID determinista por ámbito/actividad, CLASS:PRIVATE, escape y folding UTF-8, 500 actividades y 512 KiB máximo, descarga attachment/no-store. Incluye sólo títulos e intervalos de las actividades autorizadas; no enlace público, token, invitado, mensaje ni metadatos de cobro. No sincronización, iTIP, SEQUENCE/cancelaciones ni borrado de copias importadas. [79](docs/79-cronograma-ics.md).

Exportación local de la vista actual (tarjeta o micrositio) como HTML autónomo, desde el Studio. Conserva textos, colores, ilustraciones SVG, transformaciones y fotos locales; elimina botones, guías, IDs y metadatos de edición, fuerza movimiento desactivado, verifica el esquema y decodifica imágenes, rechaza cambios de revisión/modo durante la validación. CSP sin scripts ni red, lista positiva de elementos/atributos, CSS fijo, hasta 16 MiB; impresión desde navegador (sin formato físico certificado). No publica, no concede acceso, no ejecuta RSVP, no incluye QR ni enlaces activos; fuentes de biblioteca no embebidas, posible fallback, tamaños tipográficos explícitos se conservan desde el preview. JSON compacto ahora valida esquema y límite de 13 MiB antes de descargar. [80](docs/80-exportacion-html-local.md).

El cronograma de propietario incorpora conversor local explícito: zona IANA, fecha 2000–2100, segundos, selección primera/última ocurrencia ante hora repetida y rechazo de horas inexistentes. Enumeración de offsets de minuto en ±14h y verificación de campos mediante Intl/ICU, sin usar la zona implícita del servidor. Carga UTC existente con roundtrip, aplica ambos campos sólo si el intervalo es válido; no guarda hasta pulsar Guardar/Crear. Persiste UTC como antes: la zona elegida no queda guardada ni se reinterpreta automáticamente. No cambia esquema, router, autorización, ni el ICS. Depende de datos IANA del navegador; no certifica reglas futuras ni offsets históricos subminuto. Ver [81](docs/81-horario-local-cronograma.md).

Policy::guestMayRead para PRIVATE/INVITE_ONLY exige coincidencia exacta de policyVersion entre snapshot confiable y grant, adicional a live, eventId, scope, expiración y no revocado. Versiones enteras 1..999999999999999999; null de snapshot incompleto deniega acceso privado, incluso si ambos faltan. PUBLIC y reglas de indexación conservan contrato. Volver a una visibilidad anterior no revalida un grant de versión vieja si persistencia incrementa la versión en cada transición. [13](docs/13-contrato-publicacion.md).


## Incremento v0.62.0 — CSV privado de RSVP

Exportación privada RSVP CSV desde el panel y GET exacto `/organizer/{workspace}/{event}/rsvp.csv`: sesión, origen, cuota y snapshot autorizado del propietario reutilizados; no-store, attachment fijo, hasta 5.000 filas y 512 KiB. Columnas ASCII fijas, ID prefijado `id:`, status y conteos coherentes con RsvpSummary; sin contactos, texto libre, tokens ni versiones. CSV vacío con encabezado; errores sin attachment. PHP 8.4.24 E_ALL: 20 comprobaciones del renderer y lint de renderer/suite aprobados; pruebas de router ampliadas no ejecutadas aquí. Sin aceptación PHP 8.5, HTTP/browser, MariaDB ni acceso público. DT-057 sigue abierta.


## Incremento v0.62.0 — cuatro diseños originales

Jardín secreto (21 wrappers), Opalina (25), Huellas gigantes (25) y Trazo futuro (32): 103 objetos raíz SVG originales, paletas, composiciones y movimiento propios; edición de objetos y vistas compartidas tarjeta/micrositio. 33 pilotos, 17 por implementar, cero aprobados. Fragmento exacto e8d608f49c38cc90801d3dcfc36aa0f9b84cd578: ocho comprobaciones geométricas Chromium aislado 320/1100 px, tras corregir ancho de selección de trazos verticales. JS completo compilado en V8, 33739 aserciones de factory con DOM simulado, 730 wrappers vectoriales recontados, 3337 nodos comprobados contra la lista de atributos de exportación; 96 aserciones de importación. QA integral del Studio y gate artístico 27/30 pendientes; no son aprobaciones comerciales.


## Incremento v0.62.0 — filtros de organizador

Panel propietario: búsqueda de invitaciones por ID y filtro RSVP; búsqueda textual de mensajes insensible a mayúsculas/acentos y filtros combinables por tipo, moderación, lectura y archivo. Fecha UTC y estado visibles, contador accesible y limpieza. Sólo snapshot privado cargado; no persistencia, solicitudes adicionales ni markup de usuario. Ocultar conserva formularios sin guardar; recarga limpia la vista antes de revalidar sesión y reconstruir datos. Fragmento 9cbd83671a09059a6a4793b470b844e44cbf21f7: 18 comprobaciones Chromium aislado (incluida edición conservada, cero coincidencias y texto literal) y JS completo compilado V8. Suite HTTP/browser integrada ampliada, no ejecutada; DT-057 abierto por aceptación de DB, permisos A/B reales y flujo de invitados.


## Incremento v0.62.0 — cinco diseños originales

La casa de las rosas (20 wrappers), Ballet de nubes (21 wrappers), Tren de caramelo (31 wrappers), Nido de lino (25 wrappers), Pan y espiga (28 wrappers): 125 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 38 pilotos, 12 por implementar, cero aprobados. JS completo compilado; 40673 aserciones de factory en V8 con DOM simulado, 855 wrappers recontados en 37 láminas, 4029 nodos validados contra atributos de exportación y 106 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas cinco bases; aceptación artística y QA integral pendientes.


## Incremento v0.62.0 — inventario completo de 50 pilotos

Sueños de tinta (28 wrappers), Satín eléctrico (29 wrappers), Aurora real (25 wrappers), Cuento de liebres (22 wrappers), Pequeño sol (27 wrappers), Capilla de lino (26 wrappers), Jardín de fe (25 wrappers), Dos anillos (18 wrappers), Última página (28 wrappers), Materia (21 wrappers), Solsticio (23 wrappers), Máscara de Venecia (25 wrappers): 297 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 50 pilotos codificados, 0 por implementar como base, cero aprobados comercialmente. JS completo compilado; 52675 aserciones de factory en V8 con DOM simulado, 1152 wrappers recontados en 49 láminas, 5299 nodos validados contra atributos de exportación y 130 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas doce bases; aceptación artística y QA integral pendientes. Los tres niveles son perfiles de las bases, no 150 plantillas aprobadas.


### Corrección geométrica de Materia y Pequeño sol

Geometría aislada Chromium: Materia y Pequeño sol reprobaron inicialmente por y mínima -9 y -2,576; se corrigieron altura del bloque central y unión tronco/frondas, respectivamente. Cuatro combinaciones aprobadas (320/1100 px, 21/27 wrappers únicos, bounds finitos y sin overflow). Fragmento cotejado con Git 6cd63bef3dd452e0dbc2872283cbb63ebbc6e8b4. El recuento de objetos no cambia; los otros quince pilotos de los dos últimos lotes requieren ejecución de su prueba geométrica; no es QA integral ni aprobación artística.


## Incremento: transformación grupal directa

Tiradores grupales: cuadrado escala uniforme y círculo gira la selección de dos o más objetos desbloqueados dentro de un único SVG. Pivotes locales congelados, Shift cuantiza a 15°, límites atómicos, borrador inválido restaura todos; un gesto válido produce una entrada de historial, cancelación no escribe. Atlas derecho usa matriz local; selección entre atlas conserva botones/arrastre sin tirador común. El exportador HTML elimina los controles. 13 comprobaciones de aritmética ejecutadas en V8 sobre funciones exactas y compilación JS completa; aceptación de interacción Chromium pendiente. DT-013/014/041 siguen abiertas.


## Incremento: etiquetas de grupos y exportación limpia

Renombrado de grupos guardados desde el panel, por ID estable y sin alterar miembros ni transformaciones; botón/Enter, undo/redo mediante change, nombres de 1–48 unidades UTF-16, sin controles, bidi overrides o surrogates aislados. Importación v1 acepta nombres antiguos y personalizados, texto literal, sin HTML activo; se conservan grupos grandes importados previamente. Exportación HTML elimina tiradores grupales sin modificar DOM original. 143 comprobaciones de importación (50 bases), 34 de exportación estática simulada y compilación JS completa aprobadas en V8. Regresiones Chromium ampliadas, no ejecutadas; no cambiar estado de producción.


## Incremento: cuota independiente de cierre de sesión

Logout POST validado por origen/cookie/CSRF antes de cuota propia (120 global, 30 por IP / prefijo IPv6 /64 y 10 por digest de sesión por minuto, HMAC, namespace distinto del login). Peer proviene de IdentityPost. 429 si se agota; 503 si falla el store o revocación; no borrar cookies ni confirmar revocación en esos casos. Presupuesto separado, pero el mismo store puede saturarse o fallar; calibración y UX de reintento pendientes. AuthThrottle redacted en debug y serialización prohibida. PHP 8.4.24 E_ALL: 15 pruebas de cuota + 8 de gateway con dobles, lint de los dos componentes y hashes Git cotejados. Suite real de gateway ampliada no reejecutada; falta HTTP, DB y PHP 8.5. DT-036/043/044/048 permanecen abiertas.


## Incremento: calendario público con ubicación opcional

Calendario público: ubicación opcional aprobada de la misma revisión (texto UTF-8, máximo 300 puntos de código/1.200 bytes, sin controles); LOCATION escapado en ICS y parámetro location en enlaces Google/Outlook. Omitida por defecto. Rechaza años UTC fuera de 0001–9999, inicio/fin fraccionarios; DTSTAMP conserva precisión a segundos por RFC 5545. No concede permisos ni permite direcciones privadas. 41 comprobaciones PHP 8.4.24 E_ALL con metadata simulada, lint y hashes Git exactos cotejados; suite sharing ampliada sin ejecutar. Compatibilidad de proveedores y endpoint autorizado, cancelación, entrega real y PHP 8.5 siguen pendientes (DT-042).


## Incremento: recuperación privada de borradores

Recuperación de evento archivado privado: POST op=restore, versión CAS y sin campos adicionales, exige OWNER verificado, sesión vigente, ARCHIVED/PRIVATE/index_opt_in=0 bajo lock; restaura a DRAFT, incrementa policy_version y conserva slug/datos. Nunca publica ni concede derechos. UI con confirmación; oculta snapshot y CSRF anteriores durante recarga. Fixture, pruebas PDO/router/browser y ejercicio MariaDB ampliados; compilación JS completa aprobada. Pruebas PHP/browser integrales pendientes de ejecución; no habilitar producción.


## Incremento: CSV privado de wishlist

GET privado /organizer/{workspace}/{event}/wishlist.csv, mismo snapshot y cuota de propietario, no-store y attachment fijo. Hasta 500 ítems/3 MiB; columnas ID, título, descripción, cantidad, prioridad, estado y visibilidad. Prefijos visibles id:/text: y comillas CSV duplicadas para impedir interpretación de fórmulas al abrir el archivo; no exportar URLs, versiones ni actor. Incluye texto privado, no compartir sin autorización. 28 comprobaciones PHP 8.4.24 E_ALL con Wishlist real (blob cotejado), lint de renderer/suite y compilación JS aprobados. Router/HTTP ampliados sin ejecutar; falta aceptación 8.5/MariaDB. DT-059 abierta.


## Incremento: preauth entre pestañas

Identidad: un GET login con cookie preauth válida reutiliza el binding anónimo y renueva Max-Age=600. Cada CSRF tiene su propio TTL de 600 s; no es de un solo uso. Cookies malformadas/duplicadas y presencia de sesión siguen rechazadas; login POST genera un bearer independiente y limpia preauth. Mejora pestañas secuenciales, no resuelve primera carga simultánea sin cookie, prefetch ni replay de una pareja anónima copiada. Pruebas de formulario y HTTP ampliadas; ejecución pendiente. DT-054 sigue abierta.


## Incremento: filtros de eventos propios

Mis eventos: búsqueda por nombre/slug sin distinguir mayúsculas ni acentos, filtro de ciclo de vida combinado, contador y limpieza. Oculta tarjetas sin recrear formularios, preserva cambios sin guardar durante filtrado; no persistir filtros ni llamar a red. Revocación limpia filtros y DOM. 10 comprobaciones V8 sobre helpers exactos y compilación JS completa; prueba Chromium ampliada no ejecutada.


## Incremento: cotizaciones versionadas

Primer motor de cotización ejecutable: PriceVersion/CouponTerms/PriceQuote, términos confiables de servidor, ID de versión/evento/workspace, mercado/moneda configurados, base y adicionales en minor units enteros, cantidades acotadas, descuento fijo o puntos base, impuesto configurado sobre neto con redondeo half-up; total máximo 10^12 minor units. Cotización inmutable, orden de líneas determinista, TTL provisional 15 min limitado por vigencia de precio/cupón, total cero requiere autorización explícita. No inventa precios ni habilita mercados; verificar moneda, impuestos y rounding contractual antes de cobro. No consume cupón ni concede derecho. 36 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. Pendientes persistencia de catálogo/versiones/quotes, autorización, reserva atómica de cupón, orden, Mercado Pago, conciliación y aceptación PHP 8.5/DB; DT-007/009/020/022 abiertas.


## Incremento: conciliación de pagos

Motor puro de conciliación de pago verificado: BillingOrderState/VerifiedPayment/PaymentReconciliation. Compara referencia de orden, merchant, entorno, moneda, total minor-unit e ID ya vinculado; distingue replay, revisión antigua, conflictos de timestamp de proveedor y regresiones de devolución. Sólo pendiente válido y aprobado produce decisión GRANT_ONCE; observación repetida no concede. Devolución total/contracargo emiten decisión de revocar; parcial/desconocido, estados inconsistentes, segundo pago o aprobación tardía van a revisión. REVIEW no modifica derechos automáticamente; requiere política y operador. observedAt es revisión de proveedor, no recepción. 44 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. No existe aún consulta autenticada Mercado Pago, mapping de estados oficial, inbox, ledger SQL, ni concesión/revocación real; decisiones no son efectos. DT-007/020/022 abiertas.


## Incremento: checkout interno

Checkout interno PDO sobre borrador 005: propietario activo y verificado, sesión vigente y evento permitido bajo lock; precio y adicionales resueltos en servidor, snapshot JSON y SHA-256, idempotencia por evento y request key con fingerprint, una orden abierta por evento, reserva de cupón por contador bloqueado y CAS en la misma transacción de alta. Cero sólo con doble autorización explícita. Crea DRAFT_ORDER, nunca cobra, concede derechos ni publica; no libera reserva por simple expiración. Antes de habilitar un proveedor debe existir transición durable a PENDING, idempotencia externa y cancelación segura; no hay aún API pública ni admin writer. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; no prueba concurrencia ni SQL real. 005 permanece en database/drafts, fuera del migrador activo. DT-007/009/020/022 abiertas.


## Incremento: despacho durable de orden local

PdoBillingDispatch::claim revalida propietario, sesión, evento, merchant/entorno/moneda, cotización canónica y aritmética histórica, scope y vigencia contra columnas persistidas; CAS DRAFT_ORDER→PENDING confirmado antes de permitir primer intento. Sólo CLAIMED devuelve referencia estable de orden; PENDING exige RECONCILE, sin reenvío ciego. Cero queda reservado para flujo interno gratuito; no publica, contacta proveedor ni libera cupones. El checksum no autentica un DB comprometido. 37 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint de tres archivos y hashes cotejados; SQL real, dispatcher Mercado Pago, reconciliación posterior a crash, ledger y derechos siguen pendientes. DT-007/020/022 abiertas; 005 permanece borrador.


## Incremento: conciliación transaccional y derechos pagados

Conciliación PDO interna con observación VerifiedPayment autenticada por futuro adaptador: lock de evento/orden, snapshot canónico, binding único por merchant/entorno/pago, ledger normalizado deduplicado, CAS y derecho pagado único por orden en una transacción. Aprobación concede duración cotizada desde procesamiento local confirmado; no publica. Devolución total/contracargo revocan sólo el derecho de la orden, cercan grants incrementando policy_version (suspensión segura si agotada); estados ambiguos se registran para revisión, no sobrescriben evidencia aceptada. Reserva de cupón no se libera por timeout ni rechazo remoto sin política final. 006 y claves compuestas de 005 son borradores, no se ejecutaron. 21 comprobaciones PHP 8.4.24 E_ALL, PDO simulado y lint, hashes exactos. Pendientes motor real, autorización de proveedor, inbox, operador de revisión, derechos gratuitos/renovación, snapshot de publicación, cuotas, concurrencia y rollback operativo. DT-007/022/005 abiertas.


## Incremento: publicación gratuita auditada

PdoFreePublication::grant: orden local de total cero, sesión/propietario actuales, flag global deshabilitado por defecto, precio habilitado con free_allowed y política versionada elegida por servidor. Vigencia, cupo total y por workspace bajo lock/CAS; derecho, auditoría y estado FREE_GRANTED atómicos, sin binding ni ledger de proveedor. Replay no afirma derecho vigente; nunca publica. 007 y cambios 005/006 fuera del migrador. 22 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; se ajustó lectura de órdenes y test de cancelación, no se reejecutó checkout en este incremento. Faltan administración RBAC, revocación gratuita auditada, lectura de derechos, SQL real y aprobación de reglas comerciales. Vigencia empieza al otorgar; cupo histórico por versión no se recicla por expiración. DT-022/007/009 abiertas.


## Incremento: snapshot de publicación y derechos

Lectura transaccional de derechos con evidencia: MAX de vigencias activas, scope workspace/evento/merchant/entorno, estado APPROVED más binding aprobado sin devolución, o FREE_GRANTED más auditoría coherente. PdoPublicationSnapshot obtiene dueño activo/verificado, membresía, ciclo de vida, privacidad, policy_version, reloj DB y puntero de revisión en snapshot repeatable-read/read-only; Policy decide live/index. 008 bosqueja revisiones inmutables y puntero con FK compuesta; no existe todavía escritor/validador de proyecto ni renderer autorizado. No usar el resultado fuera de su snapshot para conceder acceso; lectura de contenido y grants debe ocurrir en la misma transacción. 25 comprobaciones PHP 8.4.24 E_ALL, PDO simulado y Policy exacta, lint y hashes cotejados. SQL real/8.5, publicación, revisión, media y credenciales invitadas pendientes. DT-005/006/007/010/022 abiertas.


Persistencia privada de revisiones sin fotos implementada en laboratorio; contrato, límites y evidencia en [73 — Importación y persistencia](docs/73-importacion-studio.md) y estado 70. Pendientes media, HTTP, DB y QA.


## Publicación explícita y retirada
PdoEventPublication: transición explícita bajo lock de evento y sesión OWNER vigente; valida revisión privada canónica, CAS de borrador y policy_version, derecho pagado/gratuito actual. Publicación actualiza puntero y política en una transacción; no-op estable, no indexación privada. Retirada elimina puntero sin exigir derecho vigente y bloquea republicación al alcanzar techo de versión; revisiones se conservan. Cualquier cambio real de revisión/visibilidad/indexación invalida grants previos mediante policy_version. 17 comprobaciones PHP 8.4.24 E_ALL con PDO simulado; lint y blobs cotejados. Sin ruta HTTP, render, SQL real ni autorización comercial.


## Incremento: credenciales de invitados persistentes

PdoGuestAccess: emisión por dueño verificado de evento live privado o sólo invitación (este último requiere invitación del mismo evento), token aleatorio de 256 bits con digest persistido, TTL máximo 30 días limitado al derecho vigente, canje atómico de un solo uso por sesión independiente de máximo 12 h, revocación por dueño y lectura en el mismo snapshot de publicación. Cambio de policy_version, pérdida de derecho, vencimiento o revocación deniegan; borrado de invitación elimina sus grants por FK compuesta. Límite provisional de 5000 filas por evento, incluye revocados; retención y reemisión operativa pendientes. No autoriza RSVP ni mutaciones de invitado, no prueba identidad del portador, no genera enlaces ni cookies ni rutas HTTP. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado y Policy/Credentials exactos, lint, hashes cotejados. 009 sigue fuera del migrador; faltan motor real, pruebas concurrentes, cuota y entrega/POST/cookie segura, proyección de contenido, auditoría/retención, OTP opcional. DT-005/006/040 abiertas.


## Incremento: proyección autorizada de revisión publicada

PdoPublishedEventReader obtiene derechos, revisión publicada, política y grant en una sola lectura repeatable-read/read-only; denegación no carga payload. Revalida SHA-256 y JSON canónico v1, proyecta sólo campos de render, bloques sin ID y arte del estilo activo (sin grupos, locks, arte de otros estilos o imágenes). No entrega borrador, credenciales, IDs de DB ni metadata privada. Texto sigue siendo literal y requiere escape contextual; no es renderer HTML ni ruta HTTP. 18 comprobaciones PHP 8.4.24 E_ALL con fixture Studio real y PDO simulado; lint y hashes cotejados. Pendientes HTML fiel a las 50 bases, transporte, SEO/media, QA real, derechos vigentes por request y no-store. DT-005/006/010/040 abiertas.


## Incremento: transporte de invitado de laboratorio

GuestEventRouter de laboratorio: GET /guest-event-lab/{workspace}/{event} devuelve proyección autorizada y POST .../redeem acepta exactamente token=hex64 (70 bytes), con HTTPS/host y Origin canónicos, Fetch Metadata, sin forwarded, query, GET de canje ni redirecciones. Respuesta 204 Set-Cookie __Host-celebritte_guest_{event}, Secure/HttpOnly/Strict/Path=/, máx. 12 h; cookies de otras invitaciones/propietario no sirven. GET JSON no-store/noindex incluso para público, 404 uniforme, sin secreto en cuerpo. Cuotas HMAC por método: GET 120 global/30 IP/15 evento-IP, POST 30/10/5 por minuto, IPv6 /64; límites provisionales, falta calibrar NAT y saturación, tamaño agregado de cookies 8 KiB y UX de eliminación/canje. 41 comprobaciones PHP 8.4.24 E_ALL con backend y cuota simulados, lint y hashes exactos; no montado en entrada pública, ni navegador/servidor HTTPS/DB real. Falta panel de emisión/revocación y renderer final, entrega, observabilidad sin tokens y pruebas integrales. DT-005/006/040/048 abiertas.


## Incremento: cierre de sesión de invitado y runtime

POST /guest-event-lab/{workspace}/{event}/leave: cuerpo vacío, origen exacto y cuota POST; revoca sólo sesión de invitado canjeada en ámbito correcto bajo lock, cookie expirada sólo tras commit confirmado (o ausencia de cookie). Repetición sin efectos adicionales. No revoca sesiones de dueño ni otras invitaciones; 429/503 conservan cookie. Runtime fijo de publicación carga declaraciones sin I/O de red/DB/secretos ni despacho. 28 comprobaciones guest_access, 47 guest_event_router y 1 carga repetida, PHP 8.4.24 E_ALL; 10 nuevas respecto de las pruebas previas. Sin SQL real, HTTPS/browser, panel, renderer o activación pública; DT-005/006/040/048 abiertas.


## Incremento — agenda y lista de deseos de invitados

Agenda y wishlist dinámicas de invitado: GET /guest-event-lab/{workspace}/{event}/details, sólo lectura, no-store, cuota GET existente y snapshot repeatable-read con derecho vigente y grant cuando la visibilidad lo exige. Se consultan únicamente filas guests del mismo evento; en evento PUBLIC son visibles a visitantes públicos. Proyección sin IDs, versiones, actores ni prioridades; máximo 500 filas por colección, fechas UTC, enlaces HTTPS sin credenciales, sin reserva ni compra. Botones de consulta en bloques agenda/gifts, texto literal, se descarta el resultado al recargar o cambiar vista. No se cambia DDL ni entrada pública. Renderer generado y 1056 comprobaciones estructurales V8 con DOM doble aprobadas; casos PDO/router nuevos aún no ejecutados en PHP. Falta MariaDB/8.5, navegador integral, traducciones y aceptación de política comercial; DT-005/006/057/059 abiertas.


## Recuperación manual de identificador de envío

El formulario emite un ID de reintento aleatorio de 128 bits antes de enviar. El invitado puede guardarlo manualmente y, con la misma credencial, volver a ingresar ese ID, tipo y texto exacto después de cerrar/reabrir. El servidor conserva la comprobación de hash e idempotencia por grant: mismo ID y contenido es replay, mismo ID y contenido distinto es conflicto si existe recibo. No guarda mensaje, hash ni código en almacenamiento local, no usa URL y no concede acceso; no es un sistema de recuperación automática. ID inválido bloquea POST, el campo queda de sólo lectura durante un envío incierto, éxito/descartar renuevan el ID. Regresión Chromium ampliada, aún no ejecutada. Renderer regenerado, compilación y 1056 checks estructurales V8 aprobados (regresión repetida, no sumar). El test aislado de agenda/wishlist se completó en Node 22 con 13 checks aprobados sobre funciones copiadas del cliente, DOM/API dobles y URL nativa; se añade al runner integral. Pendientes navegador integral, recuperación automática segura y SQL real; sin cierre de DT ni activación pública.


## Guardado directo del Studio privado

Ruta de laboratorio `/owner-studio-lab/{workspace}/{event}` con shell fijo, cookie owner presente y API de borrador existente que revalida sesión, workspace y evento. El piloto offline conserva connect-src none; únicamente el shell privado habilita same-origin y fotos locales data: para preview. Carga explícita, guardado sin fotografías de hasta 2 MiB, CSRF fresco, CAS decimal sin pérdida de precisión, sin publicación automática. Conflicto o respuesta incierta exige recargar; edición posterior a POST se conserva; no se habilita recuperación local en el shell autenticado para evitar mezcla de cuentas. En pagehide se elimina la vista y se invalida lectura; BFCache recarga. 13 comprobaciones V8 con DOM/API dobles aprobadas, compilación de ambos scripts y renderer invitado idéntico. Pruebas PHP de montaje ampliadas, aún sin ejecutar; pendiente navegador real, SQL/8.5, media y cuota/retención. DT-004/006/010/032/041 abiertas. Entrada pública 503 intacta.


## Historial y restauración de revisiones privadas

GET history devuelve hasta 100 revisiones del evento, sólo metadatos (ID, fecha UTC, bytes y marcas de borrador/publicación); POST restore exige CSRF de Studio, versión CAS y una revisión del mismo evento con hash y JSON canónico revalidados. Mueve únicamente el puntero de borrador, incrementa versión sin copiar payload y sin modificar publicación, permisos ni cuotas; no elimina revisiones. Integrado al Studio con consulta explícita, confirmación, edición local intacta y recarga obligatoria antes de guardar. 21 comprobaciones V8 (13 de transporte previas + 8 nuevas de historial) aprobadas con dobles; compilación JS y renderer invitado sin deriva. Cuatro casos PDO adicionales preparados no ejecutados. Sin migración, retención destructiva, navegador real, SQL/8.5 ni cierre de DT. Entrada pública bloqueada.


Guardado directo, historial y fotografías PNG: ver [estado vigente](docs/70-estado-vigente.md) y [contrato Studio](docs/73-importacion-studio.md). Sin aceptación integral ni despliegue.


## Configuración y worker sandbox explícitos

Declaraciones aisladas billing-runtime, configuración privada con permisos 0700/0400/0600, comprobación de identidad del archivo, claves separadas y prefijo TEST-, entorno sandbox obligatorio. CLI --check-config no conecta; --reconcile-sandbox exige PHP 8.5, cURL, DB MariaDB desechable celebritte_lab_* y columnas esperadas, batch máximo 10. No crea preferencias ni programa cron. El prefijo TEST- es una restricción deliberada de laboratorio y se debe contrastar con las credenciales de prueba de la cuenta antes de cualquier ejecución real. Regresión PHP de configuración preparada sin ejecutar. Evidencia local adicional: 49 checks de adaptador reejecutados con PriceQuote y PaymentReconciliation reales, 10 de despacho y 19 de webhook/worker con dobles de persistencia/transporte/claim/reconciliación. Coinciden SHA Git de fuentes y suites comprobadas; PDO/cURL real, montaje HTTP, UI, recuperación de preferencias ambiguas, retención y 8.5 siguen pendientes. 011/012 borradores, sin cierre de deuda ni activación comercial.

### Identidad federada y moderación (estado de laboratorio)

OIDC Google/Microsoft: configuración privada, state/browser de un uso, PKCE, nonce, validación RS256 y vinculación explícita. Alta directa sólo para correo Google autoritativo; prueba local de email Microsoft/no autoritativo pendiente. Moderación administrativa y revocación gratuita integradas en rutas/panel privados. Migraciones 016/017 no aplicadas. Evidencia final aislada: 85 dominio admin, 66 HTTP admin (37 regresiones), 43 criptografía OIDC y 26 modelo V8. Sin QA SQL, proveedor ni PHP 8.5; NO-GO.

### Avance de seguridad — 2026-12-16

Laboratorio: invitado puede montarse con cinco credenciales limitadas (sesión, lector, RSVP, buzón, detalles), sin conexión de propietario. Las variantes opcionales y la aprobación integral siguen pendientes; producción cerrada.
