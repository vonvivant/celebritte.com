# 70 — Estado vigente de Celebritte y gates de lanzamiento

## 2026-12-16 — corte comprobado de la intervención

CI 49892929161, job 153758461468, revisión cf7439e: nueve laboratorios SQL y nueve restore/cuarentena PASS. 1649 aserciones funcionales contadas en logs, 759 de restauración, 207 de cuarentena: 2615 en total; cinco DDL 029 por separado. 78 de identidad correo y 57 OIDC incluidos en funcionales. 378 grants sintéticos, 57 vault, 26 configuración y 40 despacho común por separado. Studio smoke PASS. Última integral confirmada 4f785ec (125 PHP/43 Studio/43 QA); integral 49890183502 en curso e integral de cf7439e pendiente al registrar. Documentación posterior no modifica código. No declarar integral final aprobada.

Inventario remoto: diez ramas sin truncamiento; 619 blobs y 95 Markdown en 4bc03e0. Se han revisado árboles completos, archivos afectados y contratos dependientes, no todo el contenido semántico ni todos los comentarios. 61 DT abiertas; 50 pilotos, 150 variantes, 0 aprobaciones comerciales. Producción NO-GO. No se desplegó, no se promovió DDL 029 ni se enviaron correos reales.

## 2026-12-16 — montaje privado común

CI 49891965034 (27c1ce2): SQL y Studio smoke aprobados. CI 49892719565 (8c63906): SQL, 32 checks dispatcher y smoke PASS. Las integrales de ambas revisiones fueron canceladas antes de completar; no inferir PASS. cf7439e amplía casos de webhook/sitemap/baja; CI 49892929161: SQL y smoke PASS, 40 checks de despacho; integral pendiente. 61 DT abiertas, NO-GO.

## 2026-12-16 — evidencia de activación y catálogo

CI 49891101052 sobre ff53b67: SQL y smoke PASS, 78 aserciones de correo, 57 OIDC, 378 grants, vault 57, config 26, identidad 155. Integral de esta revisión cancelada al avanzar. Studio 27c1ce2 agrega búsqueda/filtro de 50 pilotos sin alterar proyecto; CI 49891965034 en curso al registrar. 61 DT, NO-GO.

## 2026-12-16 — entrega de identidad y activación segura

CI 49872027133 (4f785ec): integral 125 PHP / 43 Studio / 43 QA y SQL/smoke PASS. CI 49890183502 (add2f89), job 153748773286: 9/9 SQL, 1644 aserciones funcionales con contador, 759 restore, 207 cuarentena (2610 total), 5 del borrador 029 por separado y 373 comprobaciones sintéticas de grants. OIDC 57 y correo 73 están incluidos en funcionales. Smoke PASS. Revisión ff53b67 añade activación sin contraseña previa, reserva de ruta y pruebas focalizadas; run 49891101052 pendiente al registrar. No inferir integral de commits nuevos. Inventariadas 10 ramas sin truncamiento; add2f89 contiene 613 blobs y 93 Markdown. 61 DT abiertas; 50 pilotos, 150 variantes, 0 aprobaciones comerciales. NO-GO. Ver [91](91-entrega-identidad.md).

## 2026-12-16 — desvinculación federada

CI 49872027133 de 4f785ec aprobó 125 PHP, 43 Studio, 43 QA, 9 laboratorios SQL, 68 aserciones de identidad restringida y 352 del auditor. Se añade desvinculación opcional de todas las identidades del issuer elegido, con contraseña local vigente, sesión reciente, CSRF específico, cuota y revocación de sesiones en transacción. Cuenta `oidc_unlink` separada, sin lectura de subject ni inserción de identidades. No habilita alta no autoritativa ni recuperación de cuentas sin contraseña. Pendiente CI de esta revisión; NO-GO.

## 2026-12-16 — consolidación de capacidades restringidas

CI 49870863798 / 153680391989 sobre 0caaafc: 9/9 laboratorios MariaDB, 2499 aserciones cuantificadas (1537 funcionales, 757 restauración, 205 cuarentena), 346 del auditor sintético de grants y Studio smoke PASS. Se cuentan sólo líneas de evidencia con contador explícito. Regresión integral 49868034604 / 153670436853 sobre 02c9b1e: 125 PHP, 43 Studio, 43 QA, cero fallos. La integral de la revisión 0caaafc aún no está confirmada al registrar esta evidencia. La revisión posterior c7f406d incorpora dos entradas restringidas sin fallback, con 16 nuevos checks HTTP (CI 49871460176 pendiente al registrar).

OIDC (36 SQL), admin (70), owner (51), fecha/calendario y correo/consentimiento (87), billing y prueba de servidor (69), organizador combinado (43): 356 aserciones en seis ejercicios nuevos o ampliados, sin sumar reejecuciones. 600 blobs y 93 Markdown en c7f406d. Los contratos exactos por columnas no son RLS; las rutas públicas siguen bloqueadas.

Persisten 61 DT (60 P0, 1 P1): separación final login y montaje privado obligatorio de todos los servicios, autorización por fila, alta OIDC no autoritativa/unlink, validación TLS/FPM y carga, recuperación comercial DB/media/config y reconciliación, credenciales reales OIDC/SMTP/MP, hosting, calidad comercial de 50 diseños, ES/EN/PT, CMS/SEO y F7/F8. No cerrar registros por aprobación parcial ni promover borradores SQL. Producción NO-GO.

Los apartados anteriores por revisión conservan su valor histórico; el estado operativo es este bloque.


## 2026-12-16 — opciones restringidas de publicación

CI 49868715570: OIDC 36, admin 70 y owner 51 aserciones restringidas, 282 de auditor, nueve labs y smoke PASS. Opciones timing y mail separadas; Aceptación SQL de opciones confirmada posteriormente en 49869337341. NO-GO.

## 2026-12-16 — separación del propietario

OIDC 02c9b1e: 36 aserciones restringidas y 247 checks de grants, 9/9 SQL y smoke PASS en 49868034604. Montajes admin y owner confirmados posteriormente en 49868314877 y 49868715570. NO-GO.

## 2026-12-16 — separación administrativa

Separación administrativa de cuatro cuentas y endurecimiento de alta OIDC confirmados en 49868314877. Última integral confirmada a19b953. NO-GO.

## 2026-12-16 — separación de OIDC

CI 49838529270 integral PASS 125/43/43, más SQL y smoke ya registrados. OIDC restringido implementado con tres cuentas; aceptación SQL confirmada en 49868034604. NO-GO, 61 DT.

## 2026-12-16 — evidencia y dependencias actuales

CI 49838529270/153565458818 confirma 9/9 laboratorios MariaDB, 2126 aserciones SQL cuantificadas (1194 funcionales, 728 restore, 204 cuarentena) y 232 comprobaciones sintéticas de grants; smoke 153565457507 PASS. Los nuevos ejercicios suman 37 materialización, 45 entrega/cursor, 66 organizador y 65 invitados (213), más 4 del preflight del borrador 025. Integral anterior 49835816096/153555816623 PASS: 125 PHP, 43 Studio, 43 QA. La integral de a19b953 fue confirmada posteriormente (125/43/43). El árbol a19b953 tiene 594 blobs y 93 Markdown; se inventariaron los árboles de diez ramas, sin auditoría semántica exhaustiva. 61 DT abiertas. Prioridades y límites en [09](09-ruta-de-vuelo.md) y [12](12-deuda-tecnica.md). 50 diseños piloto, 150 variantes, 0 aprobaciones comerciales. NO-GO.

## 2026-12-16 — separación del organizador

CI 49836495996/153558220695 confirma materializador restringido 37, cola/cursor/links 45, nueve laboratorios PASS y 174 checks de seguridad sintética; smoke PASS 153558220786. El siguiente cambio añade lector, RSVP, editor de contenido y gestor de eventos separados, con montaje auditado y pruebas de cuatro cuentas; aceptación SQL confirmada posteriormente en 49837568763. Producción NO-GO, 61 DT abiertas.

## 2026-12-16 — permisos del materializador Remember

CI 49835816096, revisión 670a573: paso de laboratorios SQL y job Studio smoke aprobados; regresión integral confirmada posteriormente (125/43/43). Se añaden cinco perfiles de cola (cuatro variantes de entrega y cursor), tres conexiones obligatorias en el barrido y un laboratorio de cola con correo sintético y enlaces de baja. SQL y smoke de la segunda revisión confirmados en 49836495996; 61 DT abiertas, no se declara aceptación comercial, RLS ni SMTP real.

**2026-12-15 — v0.62.0, rama de laboratorio. Producción NO-GO.** Esta página es el estado actual; los apartados por versión de los demás documentos son históricos. Requisitos y aceptación se conservan en sus contratos específicos. No declarar una fase cerrada por pruebas aisladas.

## Intervención vigente — cuentas de servicio, webhook y vigencia OIDC

- Baseline 4081b9a: CI 49584228054/152683655418 confirma 124/124 PHP, 43/43 Studio y 43/43 QA, SQL y smoke. Inventario inicial 587 archivos textuales, 26 marcadores literales en docs/scanner/fixtures, 93 Markdown y diez ramas; API indica protección false. No auditoría semántica exhaustiva. Árbol funcional 732d4cf: 590 blobs.
- fa85e0c/95b63d9: reset restringido invalida sólo sesiones propias, deniega INSERT de campos de verificación/opt-in sin depender de SELECT. Auditor exacto de grants SELECT/INSERT/UPDATE por columnas, USAGE, sin roles/delegación. 55 aserciones SQL (26 nuevas) y 133 sintéticas. No RLS ni restricción SQL por propósito de identity_tokens.
- 700e28f/128848e/5b0a973: worker organizador con cuenta limitada, transporte sintético, SENT/retry/AMBIGUOUS/SUPPRESSED y lease vencido; cuenta separada de emisión de enlaces sin mutar supresión ni purge. CLI audita antes de iniciar. 54 SQL; no SMTP real. Decorador probado con dirección sintética explícita.
- 8475fc8: permitsLink exige autocommit y reconsulta hash/sesión tras Argon2id; authenticate comprueba prueba ID-token después de mutaciones y sesión de enlace antes de revocarla; rollback sin token si vence. Admin/OIDC 88 SQL (6 nuevas), 11 pruebas PDO guionado de expiración durante escritura. Sin proveedores ni carrera temporal real.
- 2eaba3a/daaf25d/1e1d620/732d4cf: roles mp_webhook y mp_reconcile; CLI reconcilia con audit previo; factory webhook independiente opcional, no inicia checkout, PDO diferido hasta firma/cuerpo/cuota. 49599608056/49599897624 fallaron recepción; 49600100690 diagnosticó 1143 en INSERT ON DUPLICATE KEY UPDATE. Se elimina UPDATE de identidad; INSERT simple, sólo 1062 tolerado y lectura bloqueada. 49600333800 confirma 56 SQL (firma, cuotas, replay/conflicto, GET sintético, grant/reembolso/replay, denegaciones). No POST a proveedor, no RLS por merchant/entorno.
- CI 49600333800/152741564336: 9/9 SQL, 1909 aserciones (977 funcionales + 728 restore + 204 cuarentena), 394 backup, focalizadas billing/guest/publicación 201, identidad 195/77, seguridad 133, montaje 70, OIDC 11; smoke 152741564915 PASS. Integral 152741564736 pendiente al cierre; runner incluye suite OIDC adicional. Ningún borrador promovido. Pendientes mínimos privilegios de otros subsistemas, HTTP real TLS/FPM y montaje obligatorio separado, restore comercial/conciliación, hosting, proveedores, 50 diseños comerciales, localización/CMS/SEO. 61 DT (60 P0/1 P1), 50 pilotos/150 variantes, 0 aprobación comercial. NO-GO.

## Intervención anterior — recuperación y separación de conexiones

- Baseline a5e8005, CI 49563612122/152609737951: 124/124 PHP, 43/43 Studio, 42/42 QA. SQL y smoke del mismo run también PASS. Inventario de fuente 582 archivos textuales y 26 marcadores literales en docs/scanner/fixtures, ninguno constituye tarea accionable por sí solo. Diez ramas remotas sin protección indicada, 93 Markdown al inicio; no se fusionan ramas históricas ni se declara inspección semántica exhaustiva.
- 13efd35 incorpora ensayo de los nueve esquemas independientes: mariadb-dump con single-transaction y orden por PK, V2 cifrado, autenticación, restore a archivo nuevo e importación no-root a esquema distinto, redump idéntico y validación de ledger 001, orfandad FK incluidas compuestas, publicación y derechos recuperados. 728 aserciones en 49581537192 y sucesivos.
- ca6749a y 6a1c826 implementan sets con manifiesto V1 autenticado, miembros V2, inventario exacto, hash/tamaño de ciphertext, máximo 32 roles y 1 GiB por miembro, preflight y marcador final. Prueban sustitución entre sets, corrupción, faltantes, sobrantes y manifiestos malformados aun autenticados. Corrigen runner que etiquetaba incorrectamente una repetición de backup_stream; control de cierre, identidad y unlink de temporal. 154/154 set, 50 V1, 190 V2 en 49583844897. RECOVERY_SET_SQL_CATALOG_OK integra dump y manifiesto Studio real.
- 0f6b57c/c4277fc: cuarentena transaccional sólo en copia desechable y offline, verifica InnoDB y ledger, revoca sesiones y tokens pendientes, grants de invitados/admin, deshabilita admin, retira publicaciones/opt-in y borra intentos OIDC efímeros. Preserva revisiones y datos comerciales; no reconciliación externa. Prueba CHECK inducido después de revocar sesión, rollback confirmado y segunda ejecución sin cambios. 204 aserciones en nueve clones; nuevo dump del origen idéntico. No habilitar servicios/cron después del fence por inferencia.
- c4277fc/5189d5e: auditoría de SHOW GRANTS del lector público exacta por columnas, sin roles/escrituras/delegación; montaje público independiente, PDO/grant audit diferidos hasta pasar cuota, rechazo sin fallback al escritor. 37 aserciones del lector, 109 auditoría con dobles y 70 montaje. No RLS ni fecha principal en cuenta restringida.
- bf9ff47 exige autocommit para alta/verificación, añade lock dedicado al laboratorio, 39 aserciones de identidad (8 nuevas), 195 registro y 77 verificación con dobles; comentarios de adaptadores y migrador actualizados sin modificar 001.
- CI 49583844897/152682274985: nueve labs, 1738 aserciones SQL cuantificadas (806 funcionales + 728 restore + 204 cuarentena), 394 backups CLI, pruebas focalizadas de billing/guest/publicación y seguridad PASS. 4081b9a usa defaults 001 para alta y agrega cuentas separadas signup/verify de columnas restringidas; CI 49584228054/152683655278: cuenta signup/verify 29/29; nueve labs y nueve restore/cuarentena, 1767 aserciones SQL (835 funcionales + 728 restore + 204 cuarentena), 394 backup, focalizadas y smoke PASS. 49581537192/152674005700 confirmó integral 124 PHP/43 Studio/42 QA en 13efd35. Integral de 4081b9a confirmado posteriormente en 49584228054. Gates externos: restore comercial coordinado DB/media/config y conciliación de pagos/avisos, cuentas mínimas restantes, hosting, OIDC/SMTP/MP, catálogo comercial, i18n/CMS/SEO. 61 DT abiertas, 50 pilotos/150 variantes, 0 aprobadas. NO-GO.

## Intervención anterior — publicación, administración, carreras SQL y autorización final

- CI 49549269990, job 152558773495, código 89932a5: 42/42 QA, 43/43 Studio, 124/124 PHP. Cierra la regresión previa de presentación en esa revisión. Smoke y SQL del mismo run aprobados.
- CI 49562815650, job 152606882786, código 2790b3e: 9/9 laboratorios SQL; ciclo identidad 31, Remember 139, billing 121, invitados 166, admin/OIDC 82, publicación/admin 214 (753 aserciones cuantificadas; tres labs adicionales sin contador). Smoke aprobado; integral de esa revisión aún no confirmado. 201 checks focalizados (32 RSVP, 30 buzón, 21 publicación, 52 checkout, 40 despacho, 26 grant gratuito); 17 adicionales de esta intervención.
- Publicación/admin: DDL borrador 002/005–009/013–016 sólo en esquema desechable, proyecto de fábrica Studio real, revisiones, restauración, CAS, permisos públicos/privados, moderación, revocación, suspensión/reactivación, precios/cupones, solapamiento y switch de gratuidad. Veinte aserciones adicionales recorren montaje HTTP real de aplicación/PDO, CSRF, canje, cookies, caché, QR y arte con metadatos HTTP sintéticos; no es un servidor TLS real.
- Cinco carreras con pares de procesos PHP/PDO independientes: canje, RSVP, buzón, cupón y último cupo global de campaña. Los dos primeros runs de la nueva carrera de cupón fallaron sin identificar excepción concreta. READ COMMITTED sólo para transacciones de checkout, conservando locks de evento/identidad/orden/precio/cupón/campaña y unicidad, permitió el resultado correcto. Diagnóstico de delta de deadlocks agregado; no afirmar que el fallo anterior fuera inequívocamente un deadlock. No hay reintentos ciegos.
- Publicación, creación/replay/cancelación de orden, despacho y grant: nuevas barreras de autorización final; comprobación de plazo donde corresponde, rollback atómico si vence y rechazo de reloj regresivo. No habilitar proveedor ni publicar comercialmente.
- a5e8005 añade ejercicio separado con usuario de lectura por columnas, diez tablas necesarias, sin permisos de escritura, contraseña, sesión, cotización, borrador o grant invitado. La cuenta puede leer revisiones por SQL directo; el filtrado por puntero y política es responsabilidad de aplicación, no seguridad a nivel de fila. CI 49563612122, job 152609738625: lector 25/25, publicación/admin 222, nueve labs PASS (786 aserciones cuantificadas más tres recorridos sin contador); 201 checks focalizados y smoke PASS. CI 49561187621/152601018463 también confirmó 42/42 QA y 43/43 Studio en c025f34. Integral de a5e8005 confirmado posteriormente en 49563612122.
- Inventario inicial: diez ramas, 578 archivos y 93 Markdown; main y ramas históricas sin cambios, protección no confirmada (API informa false). 61 DT abiertas, 50 pilotos/150 variantes, 0 aprobaciones artísticas comerciales. Faltan permisos de otros subsistemas, restore, hosting/proveedores, HTTP real sobre TLS y QA de carga y concurrencia ampliada. No se agotó revisión semántica ni desarrollo ejecutable.

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

Run 49547890769, job 152553925416: PHP 8.5.13, MariaDB 11.4.14 desechable, 8/8 laboratorios PASS. Nuevos: billing 121, invitados 158 y admin/OIDC 82 aserciones (361 nuevas); identidad ciclo 31 y Remember 139 reejecutadas. No SMTP, llamadas de proveedor ni datos reales.

Runs 49462508319 y 49461789648 completaron 124/124 suites PHP, 41/42 pasos y 40/43 Studio: tres fallos (geometría de espigas, defaults duplicados y espera Playwright incompatible con CSP). eced8c7 corrige el arte dentro del lienzo, diferencia título y orden de secciones, regenera ambas vistas con el generador oficial, y reemplaza la espera eval por locator. Se conservan los controles de unicidad, límites y CSP; validación Chromium final pendiente.

RSVP y buzón de invitados vuelven a consultar reloj SQL inmediatamente antes de retornar datos protegidos o confirmar la transacción; límite mínimo entre derecho, concesión y sesión. Si vence, rollback incluso después de escrituras de RSVP/outbox o mensaje/recibo/outbox; si retrocede reloj, error cerrado. Ocho casos adicionales con PDO guionado; job SQL incluye ambas suites focalizadas. El recorrido SQL normal de invitados pasa en b5dd1b3; no prueba simultaneidad real durante expiración.

Inventario del run 49462508319: 575 archivos rastreados; 22 coincidencias literales en documentación, scanner y fixtures, no pendientes accionables por sí solos. No equivale a revisión semántica de cada archivo/comentario. Continúan 61 DT (60 P0/1 P1). Siguiente gate: regresión completa, HTTP persistente, permisos mínimos por subsistema, concurrencia real, restore, proveedores y hosting. Catálogo artístico y traducciones pendientes; publicación comercial bloqueada.


CI 49548274326 (be1d407), job 152555284235: 8/8 SQL PASS de nuevo y 32/32 RSVP + 30/30 buzón PASS, incluidas las ocho nuevas regresiones de expiración y reloj. Esta evidencia ya cubre la revisión del endurecimiento temporal, no acredita carreras simultáneas en MariaDB.


Run 49546556781 / 152549256882 (eced8c7): 124/124 PHP, 42/43 Studio, 41/42 QA. Se confirman espigas (28 wrappers, 320/1100 px), scroll progresivo bajo CSP y unicidad de 50 pilotos (recorrido alcanzó el editor de color). Único fallo: selector histórico `Fondo`, ya sustituido en UI por `Fondo HEX` y aplicación explícita. 06af905 actualiza la prueba a Enter, espera el resultado del rechazo SVG e incorpora job Chromium smoke independiente; aún no acredita aceptación completa.

Inventario remoto: 10 ramas. main y las siete ramas Studio históricas son ancestros de la activa; migration/php85-strict-qa diverge por un commit histórico de gate PHP 8.5; la activa contiene política equivalente PhpRuntime y tests/php_runtime.php (10 checks). No fusionar ciegamente archivos obsoletos. Las ramas aparecen sin protección en la API; DT-001 sigue abierto, no se cambian reglas de repo. 578 archivos y 93 Markdown en árbol acc15ef; sin truncamiento. No auditoría semántica exhaustiva.


Run 49549004616: smoke no iniciado por apt 403 en repositorio Microsoft del runner. 89932a5 usa librerías de sistema del Ubuntu hospedado y descarga sólo Chromium en smoke; no desactiva firmas ni comprobaciones. Run 49549269990, job 152558773728, Chromium 143: PASS de los 50 pilotos distintos, 100 previews, edición (HEX con Enter), reordenamiento/duplicado/eliminación, undo/redo, restricciones imagen, JSON, aislamiento y viewport 320 px. Las 43 suites Studio disponen de evidencia positiva combinando 42/43 del run 49546556781 y smoke de la revisión corregida. No equivale a un run integral 43/43 sobre la misma revisión. Job SQL del run 49549269990 también PASS. Regresión completa de la última revisión pendiente al cierre.

Pendientes de cobertura SQL adicional: publicación desde proyecto real validado, moderación y revocación administrativa (016), ofertas/campañas y switch global (015), HTTP con DB y grants específicos; siguen sin autorización de lanzamiento. Avisos del runner Node 20 y url.parse provienen de herramientas externas; revisar actualizaciones fijadas en QA.

## Intervención anterior — SQL real y recuperación segura de Remember

- CI 49462508319 (3f5b5d8), job 152262800750: PHP 8.5.13 y MariaDB 11.4.14; cinco laboratorios reales aprobados en esquemas sintéticos independientes. Identidad básica, ciclo de cuenta (31 aserciones), organizador, fecha publicada y Remember (139 aserciones, sin SMTP). La imagen se fija al digest sha256:221c31c85c2243416cd7067326bc803694243bcf1d1edd3e655bee3e3124a476 observado en la primera ejecución positiva 49460898895. 001 se aplica sólo en esquemas desechables; los borradores siguen fuera del ledger productivo. No acredita hosting, grants completos, proveedores, restauración ni lanzamiento.
- Run 49460898895, job 152257508738, revisión 61b4e2e: 37 guardas QA, 124/124 suites PHP, cuotas 8/8 concurrentes, 9 no-op, fecha principal Chromium, privacidad de ambos paneles, publicación a 320 px, 150 variantes artísticas y 300 combinaciones tarjeta/micrositio aprobadas. El job se canceló al recibir un nuevo commit antes de terminar Studio; no hay aprobación global derivable de ese run. La separación de concurrencia por job conserva ejecuciones iniciadas y permite SQL independiente; GitHub puede sustituir un run en cola.
- Una regla absoluta canónica anterior a la validación UTC puede permanecer editable/archivable aunque su recurrencia resuelva fuera de 2000–2100. RememberRule::decodeForRepair valida campos, bytes, canonicalización y toda la recurrencia civil; no devuelve instantes ni autoriza entrega. Alta, actualización y planificación usan validación estricta; la excepción tipada RememberUtcRangeException separa ese caso del almacenamiento corrupto. Materialización cuenta la regla como bloqueada y continúa con las demás; resolución de entrega devuelve null sólo si se confirma el payload canónico recuperable. Otros errores conservan rechazo cerrado. CAS, límites, consentimiento y autorización no se relajan. 17 checks del planificador y 10 checks focalizados de regla aprobados en PHP 8.4.24, fuente exacta cotejada; 139 aserciones del lab SQL 49462508319 incluyen recuperación y supresión.
- Inventario Git recursivo: 575 archivos rastreados al commit 3f5b5d8, 90 documentos numerados. Nuevo script source-inventory.py clasifica texto/binario/otros, lista paths y posición de TODO/FIXME/XXX/HACK sin volcar contenido; fixture local aprobado y cotejado por blob. Paso de CI de inventario aprobado en run 49462508319. Los marcadores literales pueden ser ejemplos o cadenas de prueba; no sustituyen revisión semántica, no equivalen a tareas ni prueban ausencia de pendientes.
- 61 DT abiertas; 50 pilotos/150 variantes, 0 aprobaciones comerciales. Entrada pública bloqueada. Ningún envío SMTP, despliegue o cambio de schema comercial. CI integral de la última revisión pendiente de conclusión.

## Intervención anterior — regresiones, SQL desechable y fecha principal

- CI 49459471308 (2e9bae8) completó 37/41 pasos; 24 QA guards, owner events Chromium y ciclo de página privado en ambos paneles aprobados. Fallos: cuota concurrente (timeout, y eliminación prematura del fixture tras fallo), desbordamiento móvil del panel publicación, comparación innerText de títulos con CSS text-transform en tarjeta publicada y Studio. Las causas de presentación se abordan sin ocultar overflow ni suprimir pruebas; confirmación CI pendiente.
- Cuota: evita fsync si la transición completa no cambia estado; se conserva high-water del reloj, carga parcial, lock de 1 s y rechazo cerrado. Test de estrés reintenta exclusivamente adquisición fallida antes de cargar (sólo fixture) y recoge todos los hijos antes de borrar. 9/9 no-op y 9/9 contención con PHP 8.4.24 local, fuentes principales y suite no-op cotejadas por blob; no prueba carga FPM.
- Fecha principal: fold independiente por extremo, carga desde UTC, rechazo fuera del año UTC 2000–2100. 38/38 checks Intl V8 sobre fuente/suite exactas, 8 nuevos, JS completo compilado. Smoke Chromium nuevo, no confirmado. No cambia schema/contrato de mutación.
- Runners PHP (124 pasos tras gates) y Studio recopilan errores independientes; runner global 42 pasos. Pruebas de guardas añadidas. Job disposable-mariadb monta un contenedor MariaDB 11.4 loopback efímero en runner hospedado, crea tres esquemas aislados y ejecuta scripts existentes de identidad, organizador y fecha publicada. Sin secretos ni conexión a hosting. Tag de imagen no inmutable; registra ID y versión. No confirma SQL todavía.
- 61 DT abiertas, 50 pilotos/150 presentaciones/0 aprobaciones comerciales, sin cambio del índice público ni aplicación de migraciones en producción. NO-GO.

## Intervención anterior — QA 8.5 y ciclo de página privada

- CI 49457866826 (código e059ae4): PHP 8.5.13, preflight 0 faltantes, 335 archivos con lint correcto, suite PHP completada; 91 cuotas (8 aprobadas/8 denegadas concurrentes), 9 contención, 13 límites Remember. Un skip explícito del test de ausencia del driver porque PDO MySQL está instalado. 124 QR, 50 defaults de Studio aceptados por servidor, pruebas HTTP sintéticas y organizador Chromium aprobadas. No acredita MariaDB real, FPM ni proveedores. Fallo posterior: selector de Archivado ambiguo entre filtro y tarjeta en owner_events_browser.py.
- Corregido el selector sin relajar aserciones; Mis eventos y Organizador limpian DOM, CSRF y estado privado al pagehide, ignoran respuestas de épocas antiguas y recargan al pageshow persistido. Nuevas pruebas Chromium con fetch controlado y eventos de ciclo de página sintéticos, pendientes de ejecución confirmada.
- Runner test-all.sh conserva gates previos y recopila estados de 41 suites/pasos independientes, devuelve error si cualquiera falla; 5 checks locales sintéticos aprobados sobre runner exacto por blob. El runner PHP y Studio interno aún pueden detenerse dentro de sus suites. Ver [10](10-qa-operaciones.md).
- Mantener 61 DT abiertas, 50 pilotos/0 aprobaciones comerciales y entrada pública bloqueada. No se declara CI integral verde.

## Intervención anterior — límites de Remember y contención de cuotas

- RememberPlanner valida el año UTC resuelto además del civil (2000–2100), antes de quiet hours. Reproducción previa del fallo y 13/13 regresiones nuevas en PHP 8.4.24 local, fuente y prueba cotejadas por blob. [82](82-remember-preview.md), [83](83-remember-persistencia.md).
- FileRateLimitStore usa un plazo monotónico de 1 s frente a los 100 ms nominales anteriores. Se conservan cuotas y rechazo cerrado, sin mutar estado si no se adquiere el lock. Reproducción local de contención de 300 ms y 9/9 comprobaciones con procesos/FS reales, fuente cotejada y puerto reducido. Prueba y diagnóstico de hijos incorporados al runner; [24](24-rate-limiting.md).
- CI previo en PHP 8.5 instala dependencias y ejecuta parte de las suites, pero falla en la aserción 62 de concurrencia de cuotas (runs 49378711249 y 49457512784); causa del hijo no registrada. El cambio no certifica resolución de ese fallo hasta nueva ejecución confirmada. [10](10-qa-operaciones.md).
- Inventario de diez ramas: migración/php85-strict-qa diverge por un commit exclusivo que tiene sustitución funcional en la rama avanzada; no se fusionan ni sobrescriben ramas. Catálogo remoto contiene 50 registros pilot, cero aprobaciones comerciales. Mantener 61 DT abiertas, entrada pública 503 y borradores SQL sin aplicar; auditoría y pendientes ejecutables no agotados.

## Intervención anterior — consentimiento positivo e integración CSRF

- Consentimiento individual positivo en laboratorio: cuenta activa con correo verificado, código de invitación vigente sin canjear, selección explícita por evento, política, expiración y CAS; retirada sin código. 028 es un borrador no aplicado. SMTP de invitación exige este control y la supresión global 024 después de la reserva 026. Sin autoenvío ni consentimiento inferido; ver [90](90-consentimiento-destinatario.md).
- Reparación de ámbitos CSRF ausentes en entrega individual, recuperación de reserva incierta y fecha principal. Nuevo ámbito de elección del destinatario, sin reutilizar tokens de propietario.
- Evidencia focalizada: 949 comprobaciones de transporte CSRF PHP 8.4.24, 34 de envío con dobles, 21 de persistencia con PDO simulado y validadores auxiliares reducidos; 2091 comprobaciones V8 con dobles DOM/API (1072 invitado, 945 arte, 27 enlace privado, 23 fecha principal, 10 consentimiento y 14 correo). Total 3095, incluye regresiones; suites PHP focalizadas cotejadas con blobs Git. HTML invitado regenerado, HTML artístico idéntico. Nuevas pruebas de ruta y montaje versionadas; ejecución integral PHP 8.5/MariaDB/SMTP pendiente.
- No aplicada 028; sin envío real ni cambio del montaje público. Se mantienen 61 DT abiertas, 50 bases/150 variantes/0 aprobadas y NO-GO.

## Intervención anterior — calendario principal y supresión de invitaciones

- Supresión global 024 obligatoria también para correo individual de invitación: última lectura independiente tras reserva y reautorización, sin motivo expuesto, sin handoff ante bloqueo/error o presupuesto agotado. No equivale a consentimiento verificable.
- Fecha principal compartible explícitamente por propietario mediante selección CAS de revisión horaria inmutable, revisión publicada y versión de política. Lectura pública/privada autorizada, ICS con UID estable/SEQUENCE y acciones Google/Outlook/Microsoft con confirmación. Cambios privados no se publican automáticamente; retirada conserva secuencia. 027 borrador, feature flag desactivado por defecto.
- Evidencia focalizada: 2104 checks V8 con DOM/API/URL/base64 simulados (1072 invitado, 945 arte, 27 enlace privado, 10 correo, 30 detalles, 20 nuevo UI); 29 PHP de envío con store/transporte/política dobles y puerto reducido, 32 ICS con dependencias reales, 17 persistencia con PDO simulado y dos validadores de billing reducidos. Fuentes/suites PHP seleccionadas cotejadas por SHA. Total 2182 checks de esta intervención, incluye regresiones; no SQL, SMTP, proveedores, recorrido HTTP completo ni PHP 8.5. Rutas y casos de integración versionados pero no ejecutados integralmente.
- 61 DT abiertas, 50 bases/150 variantes/0 aprobación comercial; índice público y migraciones activas intactos. NO-GO. Pendientes ejecutables y auditoría exhaustiva no agotados.

[Contrato y pruebas](89-calendario-publicado.md).

## Complemento de QA — calendario principal

Runner `scripts/published-timing-db-lab.php` publicado con preflight de seis blobs, aislamiento de esquema, dos conexiones y casos de CAS/lock/FK/CHECK/retirada. Verificados hash y orden de DDL, lint y dos guardas de uso. SQL no ejecutado. Se mantienen 2182 comprobaciones funcionales focalizadas y NO-GO.

## Intervención anterior — entrega de invitaciones y calendario

- Entrega manual por enlace de fragmento con canje POST explícito y opción de código separado; reloj final para emisión/canje; acciones Google Calendar/Outlook/Microsoft 365 sobre agenda compartida y descarga ICS. Envío único de invitación privada por correo opcional: propietario, CSRF propio, consentimiento declarado, doble autorización, reserva persistente y fencing, cuotas específicas, historial sin dirección/bearer y sin retry automático. 026 sólo borrador; SMTP, SQL y montaje reales pendientes. No adjunta tarjetas ni publica el horario principal privado. NO-GO.
- 945 artwork + 1072 guest en V8 con DOM/base64 simulados; 27 controles del parser de fragmentos, 30 controles de detalles con dobles DOM/API/URL y 13 comprobaciones adicionales de enlaces y confirmación (incluyen cobertura superpuesta); 10 de UI de correo con dobles. PHP 8.4.24 E_ALL: 10 controles focalizados del reloj y 14 del store con blobs exactos y PDO/snapshot simulados; 24 de servicio con fuente y suite exactas, transporte y store dobles, declaración de puerto reducida. No checkout completo, PHP 8.5, SMTP real, SQL real, navegador de recorrido integral ni CI.
- Se mantienen 61 DT abiertas y 50 bases/150 combinaciones/0 aprobadas. Diez ramas comparadas; la rama PHP 8.5 divergente tiene gates equivalentes ya integrados. Pendientes ejecutables y auditoría integral no agotados. [88](88-entrega-invitaciones.md).

## Intervención anterior — formatos físicos y descargas autorizadas

- Cinco hojas artísticas públicas y CLI PDF/PNG/JPG; dos compactas físicas 90×50/50×90 mm con QR de 20 mm. Descarga HTTP pública opcional, nueva autorización tras render y comparación de identidad/revisión/política/hash. Dos hojas digitales privadas y seis descargas con opt-in independiente y grant vigente, sin QR ni bearer en retorno, advertencia de copia no revocable; idioma de tarjeta ES/EN/PT.
- Evidencia final: 945 artwork + 1072 guest V8 con DOM/base64 simulados; 21 archivos de fixture reducido Chromium en dos ejecuciones (15 públicos/6 privados); 23 checks de proceso PHP con hijo sintético, 28 de descarga pública y 38 de arte/descarga privada en harness reducido con dobles y fragmentos cotejados. No runtime completo, QR real, impresión, PHP 8.5, MariaDB ni hosting. [87](87-exportacion-arte-y-tarjeta-privada.md).
- 61 DT abiertas, 50 bases/150 combinaciones, 0 aprobadas; índice público y migraciones activos intactos. Sigue entrega autorizada de invitaciones, revisión visual/licencias, instalación y QA del worker, concurrencia y gates restantes. No agotados los pendientes ejecutables. NO-GO.

## Intervención anterior — exportación artística y tarjeta privada

- Formatos artísticos 9:16 y 1:1 con control de desbordamiento; exportación de operador PDF/PNG/JPG desde HTML público obtenido con autorización; tarjeta privada web con sesión y concesión vigentes. No hay descarga raster/PDF integrada para el usuario, exportación privada ni entrega. NO-GO.
- Evidencia final: 942 checks de artwork y 1069 de invitados en V8 con DOM simulado y base64 mediante dobles (incluyen regresiones); dos generaciones HTML cotejadas. Fixture reducido Chromium: nueve archivos reales (tres PDF de una página con dimensiones y enlace URI verificados, tres PNG y tres JPG), formatos y casos negativos. Otros 27 checks de Chromium reducido sobre geometría y PDF, no catálogo completo. Suites PHP y navegador del checkout completo preparadas, no ejecutadas. No PHP 8.5, MariaDB ni hosting.
- Catálogo: 50 bases, 150 combinaciones de densidad, cero aprobaciones comerciales; 61 DT abiertas. No nuevas bases, migraciones, cambio de índice público ni despliegue. Continuar formatos físicos 90×50/50×90, descarga de usuario, entrega privada autorizada, revisión visual, tipografías y gates externos. Versión 0.62.0 conservada; detalle [87](87-exportacion-arte-y-tarjeta-privada.md).

## Intervención anterior — tarjetas artísticas y postal QR

- Dos representaciones artísticas públicas de laboratorio, /card/artwork y /card/artwork-print, reutilizan el motor de las 50 bases de Studio (tres densidades), tipografía local/fallback, capas, copias, transformaciones, ornamentos y foto de tarjeta. Mantienen autorización fresca de publicación pública y no indexable; no exponen borradores, IDs de ámbito, secciones de micrositio ni fotos de sección. La postal propone 100 × 150 mm con QR local de URL canónica, margen blanco y control de desbordamiento. No es PDF certificado ni diseño comercial aprobado. La vista de invitados generada permanece idéntica. Se reserva el slug mail-preferences-lab.
- 926 comprobaciones JS sobre el renderer generado exacto y suite versionada con DOM simulado en V8 (incluyen 150 variantes, fotos, traducciones, URL y geometría simulada; base64 mediante dobles). 26 comprobaciones PHP 8.4.24 E_ALL del renderer y proyección con fuentes cotejadas por SHA de blob (PublishedArtworkCard antes del ajuste exclusivo de comentario, StudioPng, PublicEventUrl, ProfileSlug); documento contenedor, metadatos y QR simulados. Nueve aserciones de Chromium real sobre maqueta reducida de CSS y función de geometría, no sobre las 150 composiciones completas. Total 961 checks focalizados. Compilación JS y verificación de generación sin drift; suites PHP de ruta/mount y navegador completo incorporadas al runner, no ejecutadas íntegramente. Git directo y descarga raw bloqueados; PHP 8.5/PDO MySQL/MariaDB ausentes; no CI ni aceptación de hosting. No se verificó impresión física ni escaneo de esta postal.
- 61 DT abiertos, 50 pilotos/0 aprobados, índice público bloqueado y migraciones activas intactas. No agotados los pendientes ejecutables. Producción NO-GO. Contrato [86](86-tarjetas-arte-publicado.md).

## Intervención anterior — supresión y baja externa de correo opcional

- Supresión global de avisos opcionales de organizador y Remember por dirección canónica, sin almacenar dirección en claro en el registro. Bloqueos por baja, rebote duro, queja y operador; liberación sólo de bloqueo operativo con CAS y corte de backlog. Los tres CLI de entrega requieren 024 y verifican la supresión; modo explícito de laboratorio con enlace de baja, 025, capacidad aleatoria de 256 bits, TTL 90 días, GET inerte, POST confirmado, cuota separada y respuesta uniforme. Panel propietario muestra bloqueo global independiente del consentimiento de evento. Purga de capacidades expiradas y CLI operador de laboratorio. No hay montaje público, SMTP real ni migración aplicada.
- 75 comprobaciones PHP 8.4.24 E_ALL (32 supresión y 43 baja/retención/transporte/mount); 14 UI V8 con fuentes remotas y dobles de DOM/FS, JavaScript completo del panel compilado. Total 89 comprobaciones focalizadas. Stores, decoradores, router, entrada de laboratorio y suites PHP nuevos cotejados por SHA de blob; harness local con métodos Credentials/OwnerEvents e interfaces extraídos y GuestEventResponse parcial exacto en los métodos ejercitados. PDO y transporte simulados. Ampliadas suites de consentimiento ordinario, cola Remember, worker, dashboard y read store, aún no ejecutadas íntegramente. Ejercicio MariaDB de dos conexiones ampliado, no ejecutado. No hay PHP 8.5, PDO MySQL, MariaDB, checkout directo, CI, navegador integral ni SMTP real.
- Los 61 DT continúan abiertos, 50 pilotos/0 aprobados. 503 público intacto; no cambios en migraciones activas. No se agotaron todos los pendientes ejecutables. Producción NO-GO. [85](85-correo-supresion-baja.md).

## Intervención anterior — entrega Remember y barrido de laboratorio

- Remember incorpora una cola separada de entrega al propietario, encolado explícito por comercio/ambiente, leases con fencing, revalidación de publicación/derecho, consentimiento y regla vigentes, ancla actual y antigüedad, supresión y cuarentena de resultados inciertos. El panel privado muestra hasta 100 ocurrencias con estado SMTP_ACCEPTED (no recepción). CLI de laboratorio de un evento y barrido acotado de hasta 20 eventos con cursor persistente y cuota global compartida. 022–023 son borradores SQL sin aplicar; producción, cron y correo real no habilitados ni ejecutados.
- 398 comprobaciones PHP 8.4.24 E_ALL: 21 política de entrega, 103 worker (incluye regresión de avisos), 42 cola PDO, 24 historial, 12 scan, 35 materialización, 76 planificador, 58 reglas y 27 consentimiento. 17 checks UI ejecutados en V8 sobre HTML remoto exacto con DOM/FS dobles y compilación JS completa. Total 415 comprobaciones focalizadas, no pruebas independientes nuevas en su totalidad. Fuentes principales y suites PHP cotejadas por SHA de blob; cola/scan con PDO simulado y clases reales de snapshot/derechos, métodos identifier/opaque de billing extraídos para el harness local. No se ejecutó runner integral, CLI de envío, SQL real, SMTP, cron, navegador completo, PHP 8.5 ni Hostinger. PHP disponible 8.4.24 sin drivers PDO; clon directo bloqueado.
- Se mantienen 61 DT abiertos, 50 pilotos/0 aprobados, 503 público intacto y migraciones activas sin cambios. Aún no se agotaron todos los pendientes ejecutables. Producción NO-GO. Contrato [84](84-remember-entrega.md).

## Intervención anterior — fecha principal y Remember persistente

- Fecha principal privada con inicio/fin UTC canónicos y zona IANA explícita (2000–2100), revisiones y borrado lógico. Remember admite ancla de evento o actividad, reglas persistentes versionadas y eliminación irreversible del ID. Consentimiento independiente vinculado al propietario activo y correo verificado; no recibe direcciones del cliente. Materialización manual de ocurrencias debidas en ventana de 900 s, con identidad estable por regla/ordinal, transacción y dedupe. Exportación privada de fecha principal ICS con UID separado y SEQUENCE de fecha. Cuatro borradores SQL 018–021 sin aplicar; flags de laboratorio independientes y desactivados por defecto. No se conecta la materialización al outbox de entrega, no se programa cron ni se envía correo.
- PHP CLI 8.4.24 E_ALL: 63 fecha principal/almacén, 58 reglas/almacén, 31 ICS principal, 31 preview HTTP, 47 mutaciones HTTP y consentimiento, 76 planificador, 35 materialización, 27 consentimiento/almacén (368 comprobaciones). Python/servidor PHP loopback: 65 checks de emisión de adjuntos sintéticos; total 433, incluidas regresiones. Fuentes de dominio, stores y suites cotejadas por SHA de blob; harness HTTP reducido con interfaces y dobles PDO/backend/cuota, secciones de route/preview, parsers y values cotejadas por longitud/FNV sin comentarios y whitespace; descriptor y emisor cotejados exactos. JavaScript completo de organizer.html compilado en V8, sin prueba de navegador integral. No se ejecuta runner completo ni SQL real, PHP 8.5, proveedores, cron, SMTP, clientes de calendario o hosting.
- Los 61 DT siguen abiertos; 50 pilotos/0 aprobados comercialmente. Los pendientes ejecutables no están agotados. Producción NO-GO, índice 503 y migraciones activas sin cambios. Contrato [83](83-remember-persistencia.md).

## Intervención anterior — segmentación SEO, reloj final, adjuntos y Remember

- Índice fijo de 256 particiones y router XML con cuota separada, sin montaje. 500 candidatos/32 MiB por shard, fail-closed. Conserva render acotado anterior. No certifica volumen real.
- Reloj final DB en lector público por ID/slug, detalles invitado JSON/ICS y sitemap. Rechazo al vencer o retroceder; concurrencia real pendiente.
- Corregido emisor privado: ICS/CSV asistencia/CSV regalos, pareja MIME/nombre, sin duplicados. Fixture de regalos corregido.
- RememberPlanner y preview privada de laboratorio con flag desactivado por defecto, fecha civil explícita, recurrencia o ancla autorizada del cronograma, zona IANA, política DST y horario silencioso. Sin reglas guardadas ni entrega.
- 1517 comprobaciones focalizadas: 1326 sitemap, 20 reloj, 57 SAPI adjuntos, 76 planner, 27 router preview, 11 UI V8. Incluye regresiones y dobles, sin runner integral. Detalle de fuentes y alcance en [10](10-qa-operaciones.md).
- SQL real, concurrencia, montaje, PHP 8.5, navegador, proveedores, fidelidad artística y todos los demás gates siguen abiertos. 61 DT abiertos, 50 pilotos/0 aprobados. No se modifica índice 503 ni migraciones activas. No se agotaron todos los pendientes ejecutables.

## Intervención anterior — integración de tarjetas, revisión y agenda invitada

- Cinco formatos de tarjeta HTML y QR PNG accesibles en rutas públicas de laboratorio, con autorización por solicitud y metadata/URL exacta. Paleta y datos publicados validados; advertencia de destino canónico aún no montado, incluso en impresión. Falta arte vectorial completo, edición, PDF/raster, dispositivos e impresión real.
- PdoPublishedRevision compartido por lector público y sitemap: ámbito, esquema, tamaño, SHA-256 y contrato Studio; 2 MiB por revisión y 32 MiB acumulados en sitemap (500 candidatos), fallo cerrado, sin emisión parcial. Sigue sin ruta sitemap pública.
- Agenda ICS invitada: permiso actual y snapshot compartido con details, consulta sólo actividades guests, UID derivado, UTC, folding UTF-8, límite 500 filas/512 KiB, attachment y no-store/noindex. Vista regenerada y descarga explícita, sin feed ni fecha principal inferida.
- Evidencia focalizada actual: 136 tarjetas/rutas, 517 sitemap/URL, 25 store sitemap, 1545 sharing, 124 QR independientes, 75 agenda/router, 9 casos store agenda y 25 UI. Total 2456 comprobaciones incluidas regresiones, PHP 8.4.24/Node/Python. Extracciones de routers, grant y billing y harness reducido; PDO/DOM/API dobles. No ejecución integral de runtime, montaje, MariaDB, PHP 8.5, navegador, impresión o importación comercial. Detalle en [10](10-qa-operaciones.md).
- Los 61 DT continúan abiertos. No se modifican migraciones activas ni el índice público 503. Catálogo 50 pilotos, 0 aprobados. Pendientes técnicos ejecutables y externos no agotados.

## Intervención anterior — sitemap y QR local

Desde el HEAD anterior se implementó `PublicEventUrl` y el sitemap XML de eventos (render y adapter PDO), condicionado a la política, propietario activo, derecho vigente y revisión publicada. Sandbox y política global apagada devuelven vacío sin consulta. Máximo 500 candidatos, error/duplicado/exceso sin documento parcial; no se monta ruta pública. `LocalQrEncoder` ahora genera QR PNG Model 2 ECC M (3–8) con PHP/zlib, sin GD/Endroid/Composer ni API externa; integrado al puerto de tarjetas. Nuevas regresiones y runner, pines directos de herramientas QR de QA. Plan SEO corregido: 740 cupos asignados y 260 por asignar de meta 1.000.

Evidencia focalizada: 517 checks puros sitemap/URL, 18 store con PDO simulado (snapshot/derechos cotejados; dos métodos de validación de billing extraídos), 1545 sharing real y 115 QR matriz/escaneo independiente; total 2195 comprobaciones, no contar como cobertura íntegramente nueva. SHA exactos de código QR, suites sharing/sitemap/QR y fixtures cotejados. PHP 8.4.24 E_ALL, Python con advertencias de deprecación tratadas como error en scanner. No SQL real, montaje HTTP, PHP 8.5, impresión física ni runner completo. 456 archivos versionados, 84 Markdown, 146 bajo src/ en árbol recursivo sin truncar. Los 61 DT siguen abiertos; 50 pilotos sin aprobación comercial; entrada pública 503 intacta.

## Última intervención — compatibilidad y regresiones focalizadas

Inventario Git recursivo sin truncar en la rama acumulativa: 448 archivos versionados, 84 Markdown y 143 bajo src/. Diez ramas identificadas; main permanece en v0.54.0, con protección deshabilitada (protected=false), y migration/php85-strict-qa conserva un commit divergente. No se fusionan ni promueven ramas de laboratorio sin aceptación.

Cambios efectivos: transporte OIDC/MP compatible con el contrato cURL moderno; validación previa a consumir state o intercambiar código; preflight con libcurl >= 7.85.0; runners resistentes a Python optimizado y a argumentos desconocidos; manifiesto con cotejo catálogo/proyectos/estilos antes de escribir; agenda invitada UTC estricta y vista regenerada.

Evidencia focalizada: 35 checks OIDC con firma RSA real y dobles de almacén/transporte, 24 checks estáticos cURL (modo completo bloqueado por extensión ausente), 19 checks Python de guards con fixture Node, 22 checks Node de agenda con DOM/API simulados, 1067 checks del renderer invitado y 84 checks de panel en V8 con dobles. El manifiesto generado desde fuentes reales coincide byte a byte: 50 proyectos y 1206 objetos raíz, no aprobación artística. Las pruebas de agenda reproducen el fallo anterior y verifican su corrección; las de OIDC reproducen ambos defectos corregidos. No se suman reejecuciones.

Entorno disponible PHP 8.4.24, sin PDO MySQL, mbstring, intl ni cURL; preflight falla en seis requisitos (incluida política de versión y capacidad HTTPS de libcurl). No hay clon completo por DNS de GitHub, pero el conector permite leer y publicar archivos. No se ejecutaron las suites integrales, SQL, proveedores, SMTP ni hosting. La lectura de rutas no equivale a auditoría semántica exhaustiva. Los 61 DT conservan su estado abierto. Producción NO-GO.

## Inventario y entrega

- Catálogo: 50 conceptos, 50 pilotos codificados, 0 bases por implementar, 0 aprobaciones comerciales. 150 presentaciones objetivo (tres niveles por base). 1206 objetos raíz recontados desde el manifiesto generado. Doce nuevas ilustraciones con comprobación estructural; geometría real y aceptación integral pendientes.
- Villa Limone (32 objetos): grabado costero, postigos, villas, cítricos y mayólica. Atelier marfil (23): pliegues de seda, encaje, medallón y ornamento de cinta; no edición de nodos internos ni iniciales textuales personalizadas. Dos perfiles de CSS, tipografía, tarjeta/micrositio y movimiento, con ocho bloques demo cada uno. Sin licencia externa añadida. Revisión humana, contraste, integración, recursos finales y gate 27/30 pendientes.
- Studio: duplicación aplica traslación común ±8 o máximo legal menor, reflejo visual correcto, sin deformar selección por clamping individual. Puede coincidir un eje si no existe desplazamiento común. Rechaza bloqueados/offset inválido. Copias, borrado, escala, giro, alineación y guías experimentales; importación JSON local v1 implementada; tiradores grupales implementados con QA de interacción pendiente; persistencia privada con PNG normalizado en laboratorio, API owner y panel de revisión JSON disponibles en laboratorio. Guardado directo desde Studio con conversión de fotografías a PNG implementado en laboratorio; aceptación integral, jerarquía, media y exportación final pendientes.
- Organizador: CRUD privado de agenda/wishlist, moderación de bandeja, invitaciones/cupos y RSVP, con sesión revalidada, lock, CAS y CSRF separado; UI de laboratorio integrada. Bootstrap PDO preparado; ejercicio DB aislado sin ejecutar. Outbox con fencing, cuarentena y orquestador de lotes; resolver PDO de consentimiento y transporte SMTP TLS de laboratorio; CLI explícito con cuota global y lock, sin aceptación 003, credenciales externas ni cron. [Contrato API](31-panel-organizador.md). 002/003/004 siguen borradores, 001 intacto, índice público cerrado. Gestión de eventos propios incluye restauración privada, búsqueda/filtros; exportación wishlist CSV protegida. Metas monetarias y preferencias tienen contratos/adaptadores de laboratorio, sin aceptación SQL real.
- Billing/publicación: cotización, checkout/cancelación local, claim durable, conciliación transaccional con ledger, derechos pagados y gratuitos, snapshot y transición explícita de publicación/retirada implementados en adaptadores PDO de laboratorio. 005–015 son borradores de billing/publicación no aplicados; 016 corresponde a moderación y 017 a OIDC, tampoco aplicados. Adaptador clásico Mercado Pago AR/ARS, despacho con recibo, inbox firmado, worker y configuración sandbox implementados sin montaje público; sin conexión real al proveedor ni aceptación SQL.
- Administración: roles globales, elevación password/TOTP, custodia cifrada, sesión Strict separada, cuotas, CLI de enrolamiento/rotación, panel de versiones de precio y adicionales, cupones, campañas y switch global gratuito implementados en laboratorio. Checkout cero y grant explícito revalidan campaña/cupos; no revoca derechos anteriores. Moderación de cuentas/eventos e índice de auditoría integrados en laboratorio. Pendientes SQL real, búsqueda por filtros, auditoría detallada, revocación gratuita implementada en laboratorio (aceptación pendiente), recuperación MFA y aceptación integral.
- Publicación e invitados: inventario owner de credenciales sin tokens ni hashes, emisión/revocación, panel privado con CAS y confirmación, enlace de invitado sin secreto, vista de tarjeta/micrositio generada desde Studio, canje manual y cierre de sesión. Montaje sandbox con guardia antes de conexión y rutas exactas; entrada pública intacta. RSVP familiar por sesión, cupo y CAS; mensajes/deseos con recibo idempotente, outbox atómico, paginación y moderación explícita, formularios invitados integrados. Agenda/wishlist dinámicos implementados en laboratorio mediante consulta autorizada independiente. Pendientes entrega segura, aceptación real de DB/HTTP, retención, SSR/media y revisión visual.
- Runtime: PHP 8.5.x 64 bits obligatorio en runner, preflight y DatabaseConfig::connect. Configuración con ruta canónica, modo 0400/0600, nlink=1 y cotejo de identidad. Sólo PHP 8.4.24 disponible; sin PDO MySQL/MariaDB ni DNS GitHub directo; conector Git operativo.

## Evidencia ejecutada y límites

Última intervención del 2026-12-13: 474 comprobaciones PHP E_ALL en 16 suites disponibles de la copia local (348 de regresión + RSVP almacén 28, router 35, inbox almacén 26, router 37), lint de 44 PHP, 1056 comprobaciones V8 estructurales del renderer generado (50 bases × 3 densidades) y recorridos Chromium aislados a 320 px de ambos formularios de invitado con API simulada. Los hashes de fuentes PHP y fragmentos UI probados se cotejaron. No equivale a prueba integral de navegador, HTTPS real, PHP 8.5 ni MariaDB. 010 es borrador; no se modifica el migrador ni el índice público. Sin cierre de DT.

Intervención anterior del 2026-12-13: 348 comprobaciones PHP E_ALL en 12 suites (dispatch 37, conciliación 21, publicación 17, gratis 22, credenciales 38, router invitado 47, runtime 1, snapshot 25, lector publicado 18, borradores 52, router owner 48, montaje 22), 1056 comprobaciones V8 del renderer invitado con DOM simulado en 50 bases × 3 densidades y recorrido Chromium de panel owner a 320 px con API simulada. No equivalen a SQL/MariaDB real, PHP 8.5, HTTP/TLS real ni aceptación artística. No se suman repeticiones históricas.

Evidencia anterior del 2026-12-13: regresión local de seis suites sobre blobs cotejados, 230 checks PHP E_ALL (owner 58, wishlist CSV 28, preauth 19, cotización 36, conciliación 44, checkout/cancelación 45) y lint de 15 archivos; 10 comprobaciones V8 de filtros de eventos con DOM simulado en ejecución separada. No sumar repeticiones ni declarar aceptación PHP 8.5, SQL, HTTP integral o Chromium integral. No se modificó el catálogo.

PHP CLI 8.4.24, E_ALL y rechazo de diagnósticos: 14 suites del organizador reejecutadas, 340 comprobaciones aprobadas (acceso 18, router contenido 40, escritor contenido 45, dashboard 27, outbox 28, lectura 18, router RSVP 45, escritor RSVP 19, política outbox 18, agenda 14, wishlist 20, bandeja 18, resumen RSVP 15, intención 15). Configuración privada: 11 comprobaciones adicionales. Chromium sin red con puente HTTP a PHP loopback: CRUD de agenda y wishlist, moderación, lectura, cupos, RSVP, versión >2^53, conflicto, revocación, texto literal y 320px. Sin servidor MariaDB ni TLS real; el ejercicio desechable de DB pasó lint y rechazo de argumentos incorrectos, no ejecución SQL. No aceptación PHP 8.5 ni release integral.

Studio (evidencia anterior): compilación en V8, 49 comprobaciones de funciones extraídas, 13 láminas estáticas y siete checks shell del runner.

Evidencia previa separada: dos nuevos pilotos, 32/23 wrappers SVG, cuatro combinaciones Chromium aislado a 320/1100 px; rechazo real PHP 8.4 por gate, lint y política de runtime. No se certificó PHP 8.5, MariaDB, Hostinger ni SMTP.

## Pendientes por fase (sin cierre)

| Frente | Próxima evidencia obligatoria |
|---|---|
| F0 infraestructura y marca | PHP 8.5 CLI/FPM/cron, extensiones, MariaDB aislada, permisos, TLS/DNS, registro de marca/dominio, rama protegida, backup y restore real (cifrado offline parcial, ver [71](71-backup-artefactos.md)) |
| F1 identidad | Alta/verify/reset y sesiones persistentes, revocación, MFA, Google/Microsoft OIDC, permisos y pruebas A/B/concurrencia |
| F2 Studio | 50 aprobadas por revisión humana; QA 50 pilotos, editor completo, import/export, assets y licencias, responsive/i18n |
| F3 publicación y organizador | Revisar 002, auditor de schema/grants, SQL real, ejercicio DB preparado no ejecutado, aceptación de gestión de eventos propios, metas monetarias 004 y preferencias restantes; aceptar 008–010, API/panel owner y vista invitado con RSVP/mensajes sobre DB/HTTP real, entrega segura, agenda/wishlist invitados, retención e aceptación de recuperación manual y eventual recuperación automática tras cierre de pestaña, permisos colaboradores, pruebas A/B, carga y concurrencia; UI/API verificadas sólo con sintéticos |
| F4 billing/admin | Cotización, checkout, claim, conciliación y derechos internos parciales; aceptar 005–008 y concurrencia SQL, admin/RBAC, dispatcher externo, sandbox Mercado Pago, inbox autenticado, aceptación ledger/derechos/expiración/reembolso, auditoría y revocación gratuita |
| F5 integraciones | Validación SQL real de leases y fencing del outbox, worker, consentimiento 003 y transporte SMTP de proveedor, Remember, calendario/QR/PDF, mapas, música/LookBook, CMS/SEO, ES/EN/PT |
| F6 lanzamiento | Todos los gates, QA integral, restore, rollback, seguridad y 50 aprobadas |
| F7/F8 expansión | Álbum, SeatMap, gestión avanzada, profesionales, referidos y marketplace; posteriores a gates de lanzamiento |

El registro completo de deuda es [12-deuda-tecnica.md](12-deuda-tecnica.md). Ninguno de los 61 ítems se cierra en esta intervención. Barrido de comentarios realizado; revisión semántica exhaustiva e inline pendiente. Mantener public/index.php cerrado. No activar rutas, envío, cobro ni migraciones por esta evidencia.

## Alcance de inventario y auditoría

Inventario anterior: un repositorio relevante identificado (celebritte.com), diez ramas comparadas: la rama acumulativa contiene los ancestros históricos, salvo el commit divergente migration/php85-strict-qa, cuyo requisito de diagnóstico estricto y constante Pdo\\Mysql se incorporó sin duplicar políticas. No se fusionó main ni se eliminaron ramas. Inventario: 244 archivos antes de esta revisión, 73 Markdown inspeccionados por encabezados, estado vigente y referencias; 169 archivos de src/scripts/public/database/studio/tests barridos por comentarios iniciales de línea, docstrings y TODO/FIXME/HACK/XXX, más .gitignore y .gitattributes. Sin marcadores detectados en ese barrido. Se corrigieron comentarios desactualizados de integración y pruebas del Studio. No equivale a lectura semántica exhaustiva de todo párrafo ni comentario inline. Se actualizan contratos afectados, no se añade relleno a documentos intactos.

## Incremento: backup offline de artefactos

DT-008: herramienta CLI V1 con Sodium y límite de 16 MiB, verificación y restore sin reemplazo, 50 comprobaciones sintéticas aprobadas bajo PHP 8.4.24, lint de dos PHP. Runner integral actualizado; no ejecutado en PHP 8.5. No captura DB, no aplica SQL, no sustituye restore completo. [Runbook y límites](71-backup-artefactos.md). Los 61 ítems de deuda siguen abiertos.


## Incremento: preferencias privadas del organizador

GET devuelve `settings` con `guestTarget` (null o entero 1–1000000), `shareWishes` (booleano) y `version` decimal como cadena; sin fila, null/false/"0". POST `/organizer/{workspace}/{event}/settings/{event}` exige el mismo ID de evento en ambos segmentos, `csrf` de contenido, `op=create|update`, `version` decimal (0 para crear, positiva para actualizar, máximo reservado), `guestTarget` vacío o entero positivo, `shareWishes=0|1`. No admite delete. Revalida sesión y membresía OWNER dentro de transacción, serializa mediante lock de evento y CAS; 409 ante conflicto. La preferencia de compartir deseos aprobados no concede acceso a invitados ni publica contenido.

PHP 8.4.24: 191 comprobaciones ejecutadas sobre los blobs exactos de las cinco suites afectadas (settings 41, lectura 23, router contenido 50, dashboard 31, escritor contenido 46); 50 adicionales del backup offline, total 241 de esta intervención. No sumar a las 340 históricas como una única corrida. Sintaxis JS del panel verificada en V8; regresión Chromium ampliada y casos MariaDB preparados, no ejecutados. Sin aceptación PHP 8.5 ni SQL real. La suite de laboratorio DB incorpora los nuevos casos sin ejecutar DDL. En aquel incremento, catálogo sin cambios: 14/50 pilotos, 36 pendientes, cero aprobados. Los 61 ítems de deuda siguen abiertos. Producción NO-GO.

## Incremento: orquestación del outbox

OrganizerOutboxWorker integra el contrato de leases de PdoOrganizerOutbox con resolución de destinatario/consentimiento y transporte explícitos. Lote 1–100, cuarentena previa, doble control de elegibilidad, cuatro resultados de transporte, supresión, detención ante completion incierto y contadores sin PII. Mensajes mínimos ES/EN/PT para cuatro tipos. 81 comprobaciones ejecutadas en PHP 8.4.24 con dobles y blobs cotejados; sin SMTP, resolver persistente, cron, MariaDB ni aceptación 8.5. No activar envío; DT-058 abierto. [Contrato](72-worker-outbox.md).


## Incremento: Grulla de papel y Estancia del sur

Grulla de papel (22 wrappers SVG) y Estancia del sur (29): fragmentos exactos cotejados, Chromium aislado a 320/1100 px, límites geométricos y unicidad de IDs. Factory real de 15 láminas ejecutada en V8 con DOM simulado: 7076 aserciones de estructura/atributos/transformación/determinismo, 325 wrappers vectoriales recontados; 54 botánicos son evidencia histórica (379 total estimado). JavaScript completo compilado; inventario de 50 conceptos, 16 estilos/perfiles y órdenes de ocho bloques únicos, 34 pendientes y 0 aprobados. Regresiones de navegador ampliadas por inventario compartido, no ejecutadas integralmente. Sin gate artístico, contraste integral ni aprobación comercial.

DT-010/013/014/041 siguen abiertos. Producción NO-GO.


## Incremento: backup streaming V2

Formato V2 streaming: Sodium secretstream XChaCha20-Poly1305, bloques de 64 KiB, registro final obligatorio incluso para múltiplos exactos, máximo 1 GiB por artefacto. Verificación sin salida, restauración privada sin publicación hasta autenticar todo y cotejar EOF/identidad. V1 y sus comandos se conservan. PHP 8.4.24: lint de los dos PHP, 190 comprobaciones V2 y 50 V1 aprobadas, incluyendo 32 MiB + 19 bytes bajo memory_limit=12M, alteración/reordenamiento/truncamiento, clave errónea, formatos cruzados, permisos y limpieza. No se probó copia de 1 GiB completa ni SQL real; DT-008 abierto. Los 61 ítems de deuda permanecen abiertos; no aplicar SQL ni habilitar producción.

## Incremento: importación local Studio

62 comprobaciones del esquema ejecutadas en V8 con factories reales y DOM simulado (16 round-trips base, capas y rechazos); 12 comprobaciones de imágenes y ocho de transacción asíncrona en Chromium aislado con adaptador simulado para la UI. JavaScript completo compilado. Regresión de navegador integral preparada, no ejecutada. No aceptación del esquema de servidor ni persistencia. La recuperación no escribe servidor; undo/redo y contador de IDs conservan continuidad. Fotos locales limitadas y verificadas. [Contrato de importación local](73-importacion-studio.md). DT-010/041 abiertos. Los 61 ítems siguen abiertos; NO-GO.


## Incremento: transporte SMTP TLS

Transporte SMTP de TLS implícito (TLS 1.2/1.3, verificación de CA y hostname, AUTH PLAIN sólo dentro de TLS, MIME UTF-8/base64, tiempo acotado de I/O y clasificación de resultado final DATA). 55 comprobaciones ejecutadas en PHP 8.4.24 y servidor TLS sintético loopback; blobs exactos cotejados. No SMTP externo, no credenciales reales, no resolver persistente ni cron. El timeout de DNS del sistema puede exceder el plazo interno; no garantiza exactly-once. DT-058 sigue abierto.


## Incremento: consentimiento de avisos

Borrador 003 separado, opt-in explícito vinculado a propietario/correo verificado, sin backlog; CAS, lectura en snapshot autorizado, API y panel opcionales; resolución final con fence y margen de lease. 35 comprobaciones de consentimiento y resolución con PDO simulado; 93 del worker actualizado y 55 del transporte TLS (reejecutadas) en PHP 8.4.24. Blobs de esas suites cotejados, sintaxis JS del panel compilada. Regresiones de router/read store/dashboard y laboratorio MariaDB ampliadas, no ejecutadas. Sin aceptación PHP 8.5, motor, concurrencia, SMTP externo o cron. DT-058 abierto. [74](74-consentimiento-avisos.md).


## Incremento: ensamblaje CLI del worker

51 comprobaciones PHP 8.4.24 de configuración, permisos/enlaces, exclusión mutua, redacción, cuota previa a claim y persistencia de presupuesto en archivos reales; blobs nuevos y dependencias FixedWindow/FileRateLimitStore cotejados. Lint de los tres PHP y rechazo CLI sin argumentos exit 2. No ejecución del worker contra DB o SMTP externo, ni aceptación 8.5. DT-058 abierto. [75](75-worker-cli.md).

## Incremento: Studio

Carta de obsidiana (20 wrappers) y Meridiano (43) incorporan arte original, perfiles, paletas, composición y movimientos propios, compartidos por tarjeta/micrositio. Los fragmentos exactos se verificaron en Chromium aislado a 320/1100 px (cuatro casos); la factory de 17 láminas pasó 10.115 aserciones estructurales en V8 con DOM simulado, 388 wrappers recontados. JavaScript completo compilado. 18 pilotos, 32 por implementar, cero aprobados. Gate artístico, contraste, licencias y QA integral pendientes.

Duplicar una sección ahora revalida el presupuesto agregado de imágenes antes de modificar historial, IDs o estado. Ocho casos en V8 con cabeceras PNG sintéticas (límite, referencia extraña, sección sin imagen, datos inválidos y ausencia de mutación). Regresión Chromium con PNG reales preparada, no ejecutada en esta intervención.

Producción NO-GO. Inventario exhaustivo semántico y aceptación integral todavía pendientes.


## Incremento: metas monetarias privadas

Borrador 004, revisiones append-only, cálculo exacto, CAS y UI opcional. 65 comprobaciones PHP 8.4.24 con E_ALL y PDO simulado, blobs de código/prueba y dependencia GoalProgress cotejados; 14 aserciones V8 de conversión exacta de importes y compilación JS completa. Pruebas de router, lectura, dashboard, navegador loopback y laboratorio MariaDB extendidas, no ejecutadas. No aceptación PHP 8.5 ni motor. DT-059 abierto. [76](76-metas-monetarias.md).


## Incremento: gestión de eventos propios

Backend PDO sobre 001, API con CSRF separado, pantalla responsive de laboratorio; alta/listado/edición/archivo, CAS y aislamiento. 48 comprobaciones PHP de dominio/PDO simulado y 27 de router real con backend sintético, PHP 8.4.24 E_ALL, hashes Git de código, suites y dependencias cotejados. Smoke Chromium sobre HTML exacto y fetch simulado: crear, editar, conflicto, archivo confirmado, texto literal, móvil 320px y revocación. Regresiones de identidad/CSRF, PHP loopback con navegador y ejercicio SQL ampliadas, no ejecutadas todavía; sin aceptación PHP 8.5/MariaDB. DT-025/032/057/061 abiertos. [77](77-eventos-propios.md).

## Incremento: cuatro composiciones

Marea de perlas (28), Vinilo privado (27), Bosque de bolsillo (22) y Primera lluvia (18): cuatro composiciones, paletas y perfiles de movimiento propios con 95 nuevos wrappers originales. Fragmentos SVG exactos verificados en Chromium aislado a 320/1100 px (ocho casos); 12.257 aserciones de factory V8 con DOM simulado sobre 21 láminas, 483 wrappers recontados; JavaScript completo compilado. 22 pilotos, 28 por implementar, cero aprobados. No acredita QA integral ni aprobación artística.

Copia de recuperación local explícita de una sola ranura mediante IndexedDB, con guardar/reemplazar, recuperar y eliminar. No autoguardado, sincronización, cifrado ni recuperación automática; no se modifica edición al borrar. Revalida esquema y presupuesto de imágenes, espera confirmación de transacción y protege contra restauración obsoleta. 12 escenarios aislados en Chromium con IndexedDB/editor/importador simulados; JS completo compilado. Prueba integral con almacenamiento real preparada pero no ejecutada: navegación HTTP/file bloqueada en este entorno. No equivale a persistencia de servidor.

## Incremento: autoguardado local

Autoguardado local voluntario, desactivado al abrir, ranura independiente de la copia manual, debounce 1,5 s después de edición/undo/redo, validación de esquema y fotos, confirmación de transacción, CAS por token, tombstone al eliminar y detención ante conflicto. No restaura automáticamente; exige recuperar/eliminar una copia de otra sesión antes de activar. Cambio/restablecimiento de plantilla e importación desactivan el autoguardado. 21 comprobaciones de controlador y CAS ejecutadas en V8 con IndexedDB serializado simulado; JavaScript completo compilado. Prueba multi-pestaña con IndexedDB real preparada, no ejecutada. Sin persistencia servidor ni certificación comercial. DT-010/041 abiertos. [78](78-autoguardado-studio.md).

## Incremento: cronograma ICS privado

Exportación puntual del cronograma privado del organizador: GET /organizer/{workspace}/{event}/calendar.ics sobre snapshot propietario autorizado, cuota GET y controles de sesión/origen existentes. ICS UTC, UID determinista por ámbito/actividad, CLASS:PRIVATE, escape y folding UTF-8, 500 actividades y 512 KiB máximo, descarga attachment/no-store. Incluye sólo títulos e intervalos de las actividades autorizadas; no enlace público, token, invitado, mensaje ni metadatos de cobro. No sincronización, iTIP, SEQUENCE/cancelaciones ni borrado de copias importadas. 51 comprobaciones PHP 8.4.24 E_ALL del generador privado, lint y blobs cotejados (incluida dependencia EventSchedule); JS del panel compilado. Regresión de router ampliada, no ejecutada. Sin aceptación de runtime 8.5, MariaDB, SAPI ni clientes de calendario reales. DT-015/042 abiertos. [79](79-cronograma-ics.md).


## Incremento: Club terracota y Circo de papel

Club terracota (22 wrappers) y Circo de papel (18) añaden composiciones originales, arte editable, perfiles de movimiento y estilos compartidos entre tarjeta y micrositio. Factory V8 con DOM simulado: 13.062 aserciones de estructura/atributos/determinismo/transformación sobre 23 láminas, 523 wrappers recontados. Esquema de importación: 78 aserciones sobre 24 bases y rechazos. JS completo compilado; regresión Chromium ampliada, no ejecutada. Sin aceptación artística ni visual integral. DT-010/013/014/041 abiertos. NO-GO.

Historial undo/redo: máximo 16 estados y presupuesto estimado de 32 MiB de payload UTF-16 serializado por pila (hasta 64 MiB entre ambas; no es límite de heap). Cada snapshot se clona y su tamaño se cachea mientras permanece inmutable. Se descartan los más antiguos; un estado individual que excede el presupuesto vacía la pila destino para no conservar una secuencia discontinua. Al restaurar se invalida el tamaño cacheado. No afecta la copia manual ni el autoguardado. 12 comprobaciones V8 de límites, evicción, independencia y undo/redo; JS completo compilado. Integración de navegador pendiente. Ver [73](73-importacion-studio.md).


## Incremento: hito 25 y membresía de grupos

Arrecife feliz: mirilla submarina, banco de peces, corales, conchas y burbujas; 23 wrappers editables, composición, paleta y movimiento propios. 25 pilotos, 25 restantes, cero aprobados. 13.740 aserciones de factory V8 con DOM simulado sobre 24 láminas, 546 wrappers recontados; 80 aserciones del importador sobre 25 bases y rechazos. JavaScript completo compilado. Prueba geométrica Chromium ampliada, no ejecutada; gate artístico y QA integral pendientes.

Grupos guardados: añadir/quitar selección de un grupo existente, sin robar miembros ajenos, truncar ni aplicar parcialmente; sólo objetos visibles y no bloqueados para las operaciones de membresía. Máximo 54 miembros al crear/ampliar y 27 grupos; al quedar menos de dos, se disuelve sin borrar objetos ni modificar locks. Un cambio de historial por operación, formato v1 sin cambios. Se conservan grupos grandes previamente importados, que pueden reducirse. 18 comprobaciones V8 del planificador; regresión browser ampliada, no ejecutada. DT-010/013/014/041 abiertos; NO-GO.

## Incremento: exportación HTML autónoma

Exportación local de la vista actual (tarjeta o micrositio) como HTML autónomo, desde el Studio. Conserva textos, colores, ilustraciones SVG, transformaciones y fotos locales; elimina botones, guías, IDs y metadatos de edición, fuerza movimiento desactivado, verifica el esquema y decodifica imágenes, rechaza cambios de revisión/modo durante la validación. CSP sin scripts ni red, lista positiva de elementos/atributos, CSS fijo, hasta 16 MiB; impresión desde navegador (sin formato físico certificado). No publica, no concede acceso, no ejecuta RSVP, no incluye QR ni enlaces activos; fuentes de biblioteca no embebidas, posible fallback, tamaños tipográficos explícitos se conservan desde el preview. JSON compacto ahora valida esquema y límite de 13 MiB antes de descargar.

32 aserciones V8 del límite de contenido con DOM simulado, inventario de atributos de 2.435 nodos SVG de las 24 láminas, 25 aserciones Chromium sobre fragmento exacto (hash Git e147d3f8d84014653901b77b32f98d6fa0e8aec7), DOM/validador de foto/CSS sintéticos: texto literal, foto PNG, transformación, exclusión de controles, CSP, 320/1100 px, impresión CSS. JS completo compilado. Suite integral card/site para las 25 bases preparada, no ejecutada. [80](80-exportacion-html-local.md).


## Incremento: cuatro composiciones adicionales

Olivos y piedra (20 wrappers), Crown Nocturne (30), Agua y paloma (17) y Álbum de una vida (14): 81 objetos nuevos, composiciones, paletas y perfiles de movimiento propios compartidos entre tarjeta y micrositio. 29 pilotos, 21 restantes, cero aprobados. 15.859 aserciones estructurales de factory V8 con DOM simulado y compatibilidad de atributos de exportación sobre 28 láminas, 627 wrappers recontados; 88 aserciones de importación para 29 bases y rechazos. Ocho casos de fragmentos SVG exactos en Chromium aislado 320/1100px; se corrigió un recorte de ramas de olivo y se reejecutaron los ocho (hash fragmento final 7bff246478f8cac2cead6be1a4eeaf1a113a4b46). JS completo compilado. Sin aceptación del Studio integral ni aprobación artística. DT-010/013/014/041 abiertos. NO-GO.

## Incremento: conversor horario local

El cronograma de propietario incorpora conversor local explícito: zona IANA, fecha 2000–2100, segundos, selección primera/última ocurrencia ante hora repetida y rechazo de horas inexistentes. Enumeración de offsets de minuto en ±14h y verificación de campos mediante Intl/ICU, sin usar la zona implícita del servidor. Carga UTC existente con roundtrip, aplica ambos campos sólo si el intervalo es válido; no guarda hasta pulsar Guardar/Crear. Persiste UTC como antes: la zona elegida no queda guardada ni se reinterpreta automáticamente. No cambia esquema, router, autorización, ni el ICS. Depende de datos IANA del navegador; no certifica reglas futuras ni offsets históricos subminuto.

30 aserciones V8 con Intl real: Argentina, UTC, Nepal, extremos de zona, DST gaps/folds, Lord Howe, orden de intervalo, formatos, zonas inválidas y roundtrip. JavaScript completo compilado. Regresión HTTP/browser ampliada, no ejecutada. Aceptación PHP 8.5/MariaDB y navegadores objetivo pendiente. DT-059/042 abiertos. [81](81-horario-local-cronograma.md).

## Incremento: política de acceso por versión

Policy::guestMayRead para PRIVATE/INVITE_ONLY exige coincidencia exacta de policyVersion entre snapshot confiable y grant, adicional a live, eventId, scope, expiración y no revocado. Versiones enteras 1..999999999999999999; null de snapshot incompleto deniega acceso privado, incluso si ambos faltan. PUBLIC y reglas de indexación conservan contrato. Volver a una visibilidad anterior no revalida un grant de versión vieja si persistencia incrementa la versión en cada transición. 2.653 aserciones de política pura ejecutadas en PHP 8.4.24 E_ALL: matriz 240 × 11 + 13 casos de versiones, cambios ida/vuelta, ausencia y extremos. Lint y blobs exactos cotejados. Falta resolver versiones/derechos/revisiones/grants mediante persistencia transaccional, emisión/canje/TTL/revocación y autorización HTTP; no se habilitan rutas ni se aplica SQL. DT-005/006/032 abiertos. [13](13-contrato-publicacion.md).


## Incremento: CSV privado de asistencia

Exportación privada RSVP CSV desde el panel y GET exacto `/organizer/{workspace}/{event}/rsvp.csv`: sesión, origen, cuota y snapshot autorizado del propietario reutilizados; no-store, attachment fijo, hasta 5.000 filas y 512 KiB. Columnas ASCII fijas, ID prefijado `id:`, status y conteos coherentes con RsvpSummary; sin contactos, texto libre, tokens ni versiones. CSV vacío con encabezado; errores sin attachment. PHP 8.4.24 E_ALL: 20 comprobaciones del renderer y lint de renderer/suite aprobados; pruebas de router ampliadas no ejecutadas aquí. Sin aceptación PHP 8.5, HTTP/browser, MariaDB ni acceso público. DT-057 sigue abierta.


## Incremento: cuatro nuevas composiciones

Jardín secreto (21 wrappers), Opalina (25), Huellas gigantes (25) y Trazo futuro (32): 103 objetos raíz SVG originales, paletas, composiciones y movimiento propios; edición de objetos y vistas compartidas tarjeta/micrositio. 33 pilotos, 17 por implementar, cero aprobados. Fragmento exacto e8d608f49c38cc90801d3dcfc36aa0f9b84cd578: ocho comprobaciones geométricas Chromium aislado 320/1100 px, tras corregir ancho de selección de trazos verticales. JS completo compilado en V8, 33739 aserciones de factory con DOM simulado, 730 wrappers vectoriales recontados, 3337 nodos comprobados contra la lista de atributos de exportación; 96 aserciones de importación. QA integral del Studio y gate artístico 27/30 pendientes; no son aprobaciones comerciales.


## Incremento: búsqueda y filtros de asistencia/bandeja

Panel propietario: búsqueda de invitaciones por ID y filtro RSVP; búsqueda textual de mensajes insensible a mayúsculas/acentos y filtros combinables por tipo, moderación, lectura y archivo. Fecha UTC y estado visibles, contador accesible y limpieza. Sólo snapshot privado cargado; no persistencia, solicitudes adicionales ni markup de usuario. Ocultar conserva formularios sin guardar; recarga limpia la vista antes de revalidar sesión y reconstruir datos. Fragmento 9cbd83671a09059a6a4793b470b844e44cbf21f7: 18 comprobaciones Chromium aislado (incluida edición conservada, cero coincidencias y texto literal) y JS completo compilado V8. Suite HTTP/browser integrada ampliada, no ejecutada; DT-057 abierto por aceptación de DB, permisos A/B reales y flujo de invitados.


## Incremento: cinco nuevas composiciones

La casa de las rosas (20 wrappers), Ballet de nubes (21 wrappers), Tren de caramelo (31 wrappers), Nido de lino (25 wrappers), Pan y espiga (28 wrappers): 125 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 38 pilotos, 12 por implementar, cero aprobados. JS completo compilado; 40673 aserciones de factory en V8 con DOM simulado, 855 wrappers recontados en 37 láminas, 4029 nodos validados contra atributos de exportación y 106 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas cinco bases; aceptación artística y QA integral pendientes.


## Incremento: hito 50 bases piloto

Sueños de tinta (28 wrappers), Satín eléctrico (29 wrappers), Aurora real (25 wrappers), Cuento de liebres (22 wrappers), Pequeño sol (27 wrappers), Capilla de lino (26 wrappers), Jardín de fe (25 wrappers), Dos anillos (18 wrappers), Última página (28 wrappers), Materia (21 wrappers), Solsticio (23 wrappers), Máscara de Venecia (25 wrappers): 297 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 50 pilotos codificados, 0 por implementar como base, cero aprobados comercialmente. JS completo compilado; 52675 aserciones de factory en V8 con DOM simulado, 1152 wrappers recontados en 49 láminas, 5299 nodos validados contra atributos de exportación y 130 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas doce bases; aceptación artística y QA integral pendientes. Los tres niveles son perfiles de las bases, no 150 plantillas aprobadas.


### Corrección geométrica de Materia y Pequeño sol

Geometría aislada Chromium: Materia y Pequeño sol reprobaron inicialmente por y mínima -9 y -2,576; se corrigieron altura del bloque central y unión tronco/frondas, respectivamente. Cuatro combinaciones aprobadas (320/1100 px, 21/27 wrappers únicos, bounds finitos y sin overflow). Fragmento cotejado con Git 6cd63bef3dd452e0dbc2872283cbb63ebbc6e8b4. El recuento de objetos no cambia; los otros quince pilotos de los dos últimos lotes requieren ejecución de su prueba geométrica; no es QA integral ni aprobación artística.


## Incremento: transformación grupal directa

Tiradores grupales: cuadrado escala uniforme y círculo gira la selección de dos o más objetos desbloqueados dentro de un único SVG. Pivotes locales congelados, Shift cuantiza a 15°, límites atómicos, borrador inválido restaura todos; un gesto válido produce una entrada de historial, cancelación no escribe. Atlas derecho usa matriz local; selección entre atlas conserva botones/arrastre sin tirador común. El exportador HTML elimina los controles. 13 comprobaciones de aritmética ejecutadas en V8 sobre funciones exactas y compilación JS completa; aceptación de interacción Chromium pendiente. DT-013/014/041 siguen abiertas.


## Incremento: etiquetas de grupos y exportación limpia

Renombrado de grupos guardados desde el panel, por ID estable y sin alterar miembros ni transformaciones; botón/Enter, undo/redo mediante change, nombres de 1–48 unidades UTF-16, sin controles, bidi overrides o surrogates aislados. Importación v1 acepta nombres antiguos y personalizados, texto literal, sin HTML activo; se conservan grupos grandes importados previamente. Exportación HTML elimina tiradores grupales sin modificar DOM original. 143 comprobaciones de importación (50 bases), 34 de exportación estática simulada y compilación JS completa aprobadas en V8. Regresiones Chromium ampliadas, no ejecutadas; no cambiar estado de producción.


## Incremento: cuota independiente de cierre de sesión

Logout POST validado por origen/cookie/CSRF antes de cuota propia (120 global, 30 por IP / prefijo IPv6 /64 y 10 por digest de sesión por minuto, HMAC, namespace distinto del login). Peer proviene de IdentityPost. 429 si se agota; 503 si falla el store o revocación; no borrar cookies ni confirmar revocación en esos casos. Presupuesto separado, pero el mismo store puede saturarse o fallar; calibración y UX de reintento pendientes. AuthThrottle redacted en debug y serialización prohibida. PHP 8.4.24 E_ALL: 15 pruebas de cuota + 8 de gateway con dobles, lint de los dos componentes y hashes Git cotejados. Suite real de gateway ampliada no reejecutada; falta HTTP, DB y PHP 8.5. DT-036/043/044/048 permanecen abiertas.


Regresión de integración ajustada: identity_http exige cuota antes de revocación, prueba 429/503 sin revocar; identity_bootstrap verifica bucket HMAC de sesión en el store local. Se corrigió una aserción de botón deshabilitado en prueba Chromium de grupos. Estas suites integrales quedan preparadas, no ejecutadas aquí.


Regresión adicional de tiradores: 12 comprobaciones V8 del ciclo borrador/restauración/commit, rechazo de selección alterada, lock y revisión obsoleta. Se exige la selección exacta congelada para confirmar. Suite Chromium de los 50 pilotos preparada (escala, giro, cancelación, límite, undo/redo); no ejecutada, no acredita hit-testing real.


## Incremento: calendario público con ubicación opcional

Calendario público: ubicación opcional aprobada de la misma revisión (texto UTF-8, máximo 300 puntos de código/1.200 bytes, sin controles); LOCATION escapado en ICS y parámetro location en enlaces Google/Outlook. Omitida por defecto. Rechaza años UTC fuera de 0001–9999, inicio/fin fraccionarios; DTSTAMP conserva precisión a segundos por RFC 5545. No concede permisos ni permite direcciones privadas. 41 comprobaciones PHP 8.4.24 E_ALL con metadata simulada, lint y hashes Git exactos cotejados; suite sharing ampliada sin ejecutar. Compatibilidad de proveedores y endpoint autorizado, cancelación, entrega real y PHP 8.5 siguen pendientes (DT-042).


## Incremento: recuperación privada de borradores

Recuperación de evento archivado privado: POST op=restore, versión CAS y sin campos adicionales, exige OWNER verificado, sesión vigente, ARCHIVED/PRIVATE/index_opt_in=0 bajo lock; restaura a DRAFT, incrementa policy_version y conserva slug/datos. Nunca publica ni concede derechos. UI con confirmación; oculta snapshot y CSRF anteriores durante recarga. Fixture, pruebas PDO/router/browser y ejercicio MariaDB ampliados; compilación JS completa aprobada. Pruebas PHP/browser integrales pendientes de ejecución; no habilitar producción.


## Incremento: CSV privado de wishlist

GET privado /organizer/{workspace}/{event}/wishlist.csv, mismo snapshot y cuota de propietario, no-store y attachment fijo. Hasta 500 ítems/3 MiB; columnas ID, título, descripción, cantidad, prioridad, estado y visibilidad. Prefijos visibles id:/text: y comillas CSV duplicadas para impedir interpretación de fórmulas al abrir el archivo; no exportar URLs, versiones ni actor. Incluye texto privado, no compartir sin autorización. 28 comprobaciones PHP 8.4.24 E_ALL con Wishlist real (blob cotejado), lint de renderer/suite y compilación JS aprobados. Router/HTTP ampliados sin ejecutar; falta aceptación 8.5/MariaDB. DT-059 abierta.


Evidencia posterior: suite owner_events.php ejecutada localmente sobre las clases exactas verificadas por hashes 10f7dc9057861675a869010c9930750fd16c8c89 y d3e2a8399b0568660ae4a5d225b8686f1649db6b. La primera ejecución detectó un fixture de ausencia que esperaba DRAFT en vez de ARCHIVED; se corrigió, se reejecutó con PHP 8.4.24 E_ALL y pasaron 58 comprobaciones, más lint. PDO simulado, no motor real, HTTP ni navegador. Suite corregida a6010e0d8da9880c5c1823fabb5260a517cd3126.


## Incremento: preauth entre pestañas

Identidad: un GET login con cookie preauth válida reutiliza el binding anónimo y renueva Max-Age=600. Cada CSRF tiene su propio TTL de 600 s; no es de un solo uso. Cookies malformadas/duplicadas y presencia de sesión siguen rechazadas; login POST genera un bearer independiente y limpia preauth. Mejora pestañas secuenciales, no resuelve primera carga simultánea sin cookie, prefetch ni replay de una pareja anónima copiada. Pruebas de formulario y HTTP ampliadas; ejecución pendiente. DT-054 sigue abierta.


## Incremento: filtros de eventos propios

Mis eventos: búsqueda por nombre/slug sin distinguir mayúsculas ni acentos, filtro de ciclo de vida combinado, contador y limpieza. Oculta tarjetas sin recrear formularios, preserva cambios sin guardar durante filtrado; no persistir filtros ni llamar a red. Revocación limpia filtros y DOM. 10 comprobaciones V8 sobre helpers exactos y compilación JS completa; prueba Chromium ampliada no ejecutada.


Evidencia adicional: 19 comprobaciones PHP 8.4.24 E_ALL de pestañas preauth con IdentityForm y SessionTransport reales, hashes e5827af5a2dc7297383452c5a450c0de82f4b62f y 3d5e9c3f674f1e25a0865ce551dfcad21137c471, lint aprobado. Prueba preauth_tabs.php integrada en test.sh; owner_events_filters.py en test-all.sh. No es aceptación del POST real, navegador o 8.5.


## Incremento: cotizaciones versionadas

Primer motor de cotización ejecutable: PriceVersion/CouponTerms/PriceQuote, términos confiables de servidor, ID de versión/evento/workspace, mercado/moneda configurados, base y adicionales en minor units enteros, cantidades acotadas, descuento fijo o puntos base, impuesto configurado sobre neto con redondeo half-up; total máximo 10^12 minor units. Cotización inmutable, orden de líneas determinista, TTL provisional 15 min limitado por vigencia de precio/cupón, total cero requiere autorización explícita. No inventa precios ni habilita mercados; verificar moneda, impuestos y rounding contractual antes de cobro. No consume cupón ni concede derecho. 36 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. Pendientes persistencia de catálogo/versiones/quotes, autorización, reserva atómica de cupón, orden, Mercado Pago, conciliación y aceptación PHP 8.5/DB; DT-007/009/020/022 abiertas.


## Incremento: conciliación de pagos

Motor puro de conciliación de pago verificado: BillingOrderState/VerifiedPayment/PaymentReconciliation. Compara referencia de orden, merchant, entorno, moneda, total minor-unit e ID ya vinculado; distingue replay, revisión antigua, conflictos de timestamp de proveedor y regresiones de devolución. Sólo pendiente válido y aprobado produce decisión GRANT_ONCE; observación repetida no concede. Devolución total/contracargo emiten decisión de revocar; parcial/desconocido, estados inconsistentes, segundo pago o aprobación tardía van a revisión. REVIEW no modifica derechos automáticamente; requiere política y operador. observedAt es revisión de proveedor, no recepción. 44 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. No existe aún consulta autenticada Mercado Pago, mapping de estados oficial, inbox, ledger SQL, ni concesión/revocación real; decisiones no son efectos. DT-007/020/022 abiertas.


## Incremento: checkout interno

Checkout interno PDO sobre borrador 005: propietario activo y verificado, sesión vigente y evento permitido bajo lock; precio y adicionales resueltos en servidor, snapshot JSON y SHA-256, idempotencia por evento y request key con fingerprint, una orden abierta por evento, reserva de cupón por contador bloqueado y CAS en la misma transacción de alta. Cero sólo con doble autorización explícita. Crea DRAFT_ORDER, nunca cobra, concede derechos ni publica; no libera reserva por simple expiración. Antes de habilitar un proveedor debe existir transición durable a PENDING, idempotencia externa y cancelación segura; no hay aún API pública ni admin writer. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; no prueba concurrencia ni SQL real. 005 permanece en database/drafts, fuera del migrador activo. DT-007/009/020/022 abiertas.


## Incremento: cancelación local de orden

Cancelación interna DRAFT_ORDER por propietario vigente (también evento archivado), scope de workspace/evento/merchant/entorno/moneda, lock y CAS, liberación atómica del cupón y replay sin doble decremento. PENDING/REVIEW y otros estados no permiten cancelación local. Invariante obligatorio futuro: confirmar PENDING durable antes de cualquier despacho remoto. 45 comprobaciones de checkout (25 previas + 20 nuevas), PHP 8.4.24 E_ALL y lint, PDO simulado; falta prueba SQL real, concurrencia y exposición HTTP. No activa cobros ni derechos.


## Incremento: despacho durable de orden local

PdoBillingDispatch::claim revalida propietario, sesión, evento, merchant/entorno/moneda, cotización canónica y aritmética histórica, scope y vigencia contra columnas persistidas; CAS DRAFT_ORDER→PENDING confirmado antes de permitir primer intento. Sólo CLAIMED devuelve referencia estable de orden; PENDING exige RECONCILE, sin reenvío ciego. Cero queda reservado para flujo interno gratuito; no publica, contacta proveedor ni libera cupones. El checksum no autentica un DB comprometido. 37 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint de tres archivos y hashes cotejados; SQL real, dispatcher Mercado Pago, reconciliación posterior a crash, ledger y derechos siguen pendientes. DT-007/020/022 abiertas; 005 permanece borrador.


## Incremento: conciliación transaccional y derechos pagados

Conciliación PDO interna con observación VerifiedPayment autenticada por futuro adaptador: lock de evento/orden, snapshot canónico, binding único por merchant/entorno/pago, ledger normalizado deduplicado, CAS y derecho pagado único por orden en una transacción. Aprobación concede duración cotizada desde procesamiento local confirmado; no publica. Devolución total/contracargo revocan sólo el derecho de la orden, cercan grants incrementando policy_version (suspensión segura si agotada); estados ambiguos se registran para revisión, no sobrescriben evidencia aceptada. Reserva de cupón no se libera por timeout ni rechazo remoto sin política final. 006 y claves compuestas de 005 son borradores, no se ejecutaron. 21 comprobaciones PHP 8.4.24 E_ALL, PDO simulado y lint, hashes exactos. Pendientes motor real, autorización de proveedor, inbox, operador de revisión, derechos gratuitos/renovación, snapshot de publicación, cuotas, concurrencia y rollback operativo. DT-007/022/005 abiertas.


## Incremento: publicación gratuita auditada

PdoFreePublication::grant: orden local de total cero, sesión/propietario actuales, flag global deshabilitado por defecto, precio habilitado con free_allowed y política versionada elegida por servidor. Vigencia, cupo total y por workspace bajo lock/CAS; derecho, auditoría y estado FREE_GRANTED atómicos, sin binding ni ledger de proveedor. Replay no afirma derecho vigente; nunca publica. 007 y cambios 005/006 fuera del migrador. 22 comprobaciones PHP 8.4.24 E_ALL con PDO simulado, lint y hashes exactos; se ajustó lectura de órdenes y test de cancelación, no se reejecutó checkout en este incremento. Faltan administración RBAC, revocación gratuita auditada, lectura de derechos, SQL real y aprobación de reglas comerciales. Vigencia empieza al otorgar; cupo histórico por versión no se recicla por expiración. DT-022/007/009 abiertas.


## Incremento: snapshot de publicación y derechos

Lectura transaccional de derechos con evidencia: MAX de vigencias activas, scope workspace/evento/merchant/entorno, estado APPROVED más binding aprobado sin devolución, o FREE_GRANTED más auditoría coherente. PdoPublicationSnapshot obtiene dueño activo/verificado, membresía, ciclo de vida, privacidad, policy_version, reloj DB y puntero de revisión en snapshot repeatable-read/read-only; Policy decide live/index. 008 bosqueja revisiones inmutables y puntero con FK compuesta; no existe todavía escritor/validador de proyecto ni renderer autorizado. No usar el resultado fuera de su snapshot para conceder acceso; lectura de contenido y grants debe ocurrir en la misma transacción. 25 comprobaciones PHP 8.4.24 E_ALL, PDO simulado y Policy exacta, lint y hashes cotejados. SQL real/8.5, publicación, revisión, media y credenciales invitadas pendientes. DT-005/006/007/010/022 abiertas.


## Incremento: persistencia privada del Studio sin fotos

Persistencia privada Studio sin fotos: validador PHP v1 generado a partir de manifiesto real (50 diseños, 2.208 fuentes/identificadores tipográficos, 1.206 originales), normalización JSON y límites 2 MiB/140.000 tokens estructurales, referencias de objetos/copias/grupos/locks y límites UTF-16. PdoStudioDraftStore: dueño/sesión actuales, revisión inmutable SHA-256, puntero CAS separado de publicación, carga read-only revalidada, no-op de mismo contenido, máximo provisional 100 revisiones/64 MiB por evento sin borrado automático. 52 comprobaciones PHP 8.4.24 E_ALL con PDO simulado y dos proyectos reales de fixture; lint y hashes exactos. Manifiesto generado en V8 desde las factories; paridad PHP de 50 bases preparada en test-all, no ejecutada. Fotos, integración HTTP/editor, cuota global/retención, SQL real y aprobación artística pendientes. DT-010/014/032/041 abiertas.


## Publicación explícita y retirada — 2026-12-13
PdoEventPublication: transición explícita bajo lock de evento y sesión OWNER vigente; valida revisión privada canónica, CAS de borrador y policy_version, derecho pagado/gratuito actual. Publicación actualiza puntero y política en una transacción; no-op estable, no indexación privada. Retirada elimina puntero sin exigir derecho vigente y bloquea republicación al alcanzar techo de versión; revisiones se conservan. Cualquier cambio real de revisión/visibilidad/indexación invalida grants previos mediante policy_version. 17 comprobaciones PHP 8.4.24 E_ALL con PDO simulado; lint y blobs cotejados. Sin ruta HTTP, render, SQL real ni autorización comercial.


## Runner Studio — 2026-12-13
Runner Studio: 13 suites Python entregan el JS generado a Node por stdin UTF-8, no mediante un argumento -e sujeto a MAX_ARG_STRLEN; ajustado argv de inventario de láminas. Se reprodujo E2BIG con 200.000 bytes y la variante stdin completó conservando el argumento de inventario. Prueba del transporte, no ejecución integral de las 13 suites.


## Incremento: credenciales de invitados persistentes

PdoGuestAccess: emisión por dueño verificado de evento live privado o sólo invitación (este último requiere invitación del mismo evento), token aleatorio de 256 bits con digest persistido, TTL máximo 30 días limitado al derecho vigente, canje atómico de un solo uso por sesión independiente de máximo 12 h, revocación por dueño y lectura en el mismo snapshot de publicación. Cambio de policy_version, pérdida de derecho, vencimiento o revocación deniegan; borrado de invitación elimina sus grants por FK compuesta. Límite provisional de 5000 filas por evento, incluye revocados; retención y reemisión operativa pendientes. No autoriza RSVP ni mutaciones de invitado, no prueba identidad del portador, no genera enlaces ni cookies ni rutas HTTP. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado y Policy/Credentials exactos, lint, hashes cotejados. 009 sigue fuera del migrador; faltan motor real, pruebas concurrentes, cuota y entrega/POST/cookie segura, proyección de contenido, auditoría/retención, OTP opcional. DT-005/006/040 abiertas.


## Incremento: proyección autorizada de revisión publicada

PdoPublishedEventReader obtiene derechos, revisión publicada, política y grant en una sola lectura repeatable-read/read-only; denegación no carga payload. Revalida SHA-256 y JSON canónico v1, proyecta sólo campos de render, bloques sin ID y arte del estilo activo (sin grupos, locks, arte de otros estilos o imágenes). No entrega borrador, credenciales, IDs de DB ni metadata privada. Texto sigue siendo literal y requiere escape contextual; no es renderer HTML ni ruta HTTP. 18 comprobaciones PHP 8.4.24 E_ALL con fixture Studio real y PDO simulado; lint y hashes cotejados. Pendientes HTML fiel a las 50 bases, transporte, SEO/media, QA real, derechos vigentes por request y no-store. DT-005/006/010/040 abiertas.


## Incremento: transporte de invitado de laboratorio

GuestEventRouter de laboratorio: GET /guest-event-lab/{workspace}/{event} devuelve proyección autorizada y POST .../redeem acepta exactamente token=hex64 (70 bytes), con HTTPS/host y Origin canónicos, Fetch Metadata, sin forwarded, query, GET de canje ni redirecciones. Respuesta 204 Set-Cookie __Host-celebritte_guest_{event}, Secure/HttpOnly/Strict/Path=/, máx. 12 h; cookies de otras invitaciones/propietario no sirven. GET JSON no-store/noindex incluso para público, 404 uniforme, sin secreto en cuerpo. Cuotas HMAC por método: GET 120 global/30 IP/15 evento-IP, POST 30/10/5 por minuto, IPv6 /64; límites provisionales, falta calibrar NAT y saturación, tamaño agregado de cookies 8 KiB y UX de eliminación/canje. 41 comprobaciones PHP 8.4.24 E_ALL con backend y cuota simulados, lint y hashes exactos; no montado en entrada pública, ni navegador/servidor HTTPS/DB real. Falta panel de emisión/revocación y renderer final, entrega, observabilidad sin tokens y pruebas integrales. DT-005/006/040/048 abiertas.


## Incremento: cierre de sesión de invitado y runtime

POST /guest-event-lab/{workspace}/{event}/leave: cuerpo vacío, origen exacto y cuota POST; revoca sólo sesión de invitado canjeada en ámbito correcto bajo lock, cookie expirada sólo tras commit confirmado (o ausencia de cookie). Repetición sin efectos adicionales. No revoca sesiones de dueño ni otras invitaciones; 429/503 conservan cookie. Runtime fijo de publicación carga declaraciones sin I/O de red/DB/secretos ni despacho. 28 comprobaciones guest_access, 47 guest_event_router y 1 carga repetida, PHP 8.4.24 E_ALL; 10 nuevas respecto de las pruebas previas. Sin SQL real, HTTPS/browser, panel, renderer o activación pública; DT-005/006/040/048 abiertas.


Inventario owner de credenciales implementado; [contrato y evidencia](13-contrato-publicacion.md). DT-005/006/040 abiertas.


API owner de publicación, borrador y credenciales implementada; [contrato y evidencia](13-contrato-publicacion.md). Sin activación pública.


Panel owner de publicación e invitados disponible como laboratorio; [alcance y evidencia](13-contrato-publicacion.md). Entrada pública bloqueada.


Vista de invitado generada desde Studio implementada en laboratorio; [contrato y evidencia](13-contrato-publicacion.md). QA visual y montaje pendientes.


Montaje privado de publicación sandbox implementado; [contrato y pruebas](13-contrato-publicacion.md). No se cambia el gate público.


## Incremento — agenda y lista de deseos de invitados

Agenda y wishlist dinámicas de invitado: GET /guest-event-lab/{workspace}/{event}/details, sólo lectura, no-store, cuota GET existente y snapshot repeatable-read con derecho vigente y grant cuando la visibilidad lo exige. Se consultan únicamente filas guests del mismo evento; en evento PUBLIC son visibles a visitantes públicos. Proyección sin IDs, versiones, actores ni prioridades; máximo 500 filas por colección, fechas UTC, enlaces HTTPS sin credenciales, sin reserva ni compra. Botones de consulta en bloques agenda/gifts, texto literal, se descarta el resultado al recargar o cambiar vista. No se cambia DDL ni entrada pública. Renderer generado y 1056 comprobaciones estructurales V8 con DOM doble aprobadas; casos PDO/router nuevos aún no ejecutados en PHP. Falta MariaDB/8.5, navegador integral, traducciones y aceptación de política comercial; DT-005/006/057/059 abiertas.


### Verificación de agenda y wishlist

PHP 8.4.24 E_ALL: 19 comprobaciones de proyección pura aprobadas y lint de EventSchedule, Wishlist y PdoGuestDetails sobre blobs cotejados con Git. Suite incorporada al runner (sólo cambia la ruta relativa de require respecto de la copia local). Compilación JS del panel organizador aprobada; se agregó advertencia de visibilidad: los elementos compartidos en un evento público se exponen a sus visitantes. Pruebas PDO/router/montaje nuevas no reejecutadas; prueba aislada adicional del cliente no completada por ausencia de API URL en el entorno V8 del conector; navegador real y MariaDB pendientes. Sin cierre de DT ni activación pública.


## Recuperación manual de identificador de envío

El formulario emite un ID de reintento aleatorio de 128 bits antes de enviar. El invitado puede guardarlo manualmente y, con la misma credencial, volver a ingresar ese ID, tipo y texto exacto después de cerrar/reabrir. El servidor conserva la comprobación de hash e idempotencia por grant: mismo ID y contenido es replay, mismo ID y contenido distinto es conflicto si existe recibo. No guarda mensaje, hash ni código en almacenamiento local, no usa URL y no concede acceso; no es un sistema de recuperación automática. ID inválido bloquea POST, el campo queda de sólo lectura durante un envío incierto, éxito/descartar renuevan el ID. Regresión Chromium ampliada, aún no ejecutada. Renderer regenerado, compilación y 1056 checks estructurales V8 aprobados (regresión repetida, no sumar). El test aislado de agenda/wishlist se completó en Node 22 con 13 checks aprobados sobre funciones copiadas del cliente, DOM/API dobles y URL nativa; se añade al runner integral. Pendientes navegador integral, recuperación automática segura y SQL real; sin cierre de DT ni activación pública.


## Guardado directo del Studio privado

Ruta de laboratorio `/owner-studio-lab/{workspace}/{event}` con shell fijo, cookie owner presente y API de borrador existente que revalida sesión, workspace y evento. El piloto offline conserva connect-src none; únicamente el shell privado habilita same-origin y fotos locales data: para preview. Carga explícita, guardado sin fotografías de hasta 2 MiB, CSRF fresco, CAS decimal sin pérdida de precisión, sin publicación automática. Conflicto o respuesta incierta exige recargar; edición posterior a POST se conserva; no se habilita recuperación local en el shell autenticado para evitar mezcla de cuentas. En pagehide se elimina la vista y se invalida lectura; BFCache recarga. 13 comprobaciones V8 con DOM/API dobles aprobadas, compilación de ambos scripts y renderer invitado idéntico. Pruebas PHP de montaje ampliadas, aún sin ejecutar; pendiente navegador real, SQL/8.5, media y cuota/retención. DT-004/006/010/032/041 abiertas. Entrada pública 503 intacta.


## Historial y restauración de revisiones privadas

GET history devuelve hasta 100 revisiones del evento, sólo metadatos (ID, fecha UTC, bytes y marcas de borrador/publicación); POST restore exige CSRF de Studio, versión CAS y una revisión del mismo evento con hash y JSON canónico revalidados. Mueve únicamente el puntero de borrador, incrementa versión sin copiar payload y sin modificar publicación, permisos ni cuotas; no elimina revisiones. Integrado al Studio con consulta explícita, confirmación, edición local intacta y recarga obligatoria antes de guardar. 21 comprobaciones V8 (13 de transporte previas + 8 nuevas de historial) aprobadas con dobles; compilación JS y renderer invitado sin deriva. Cuatro casos PDO adicionales preparados no ejecutados. Sin migración, retención destructiva, navegador real, SQL/8.5 ni cierre de DT. Entrada pública bloqueada.


## Ingesta PNG acotada para Studio

StudioPng valida PNG RGB/RGBA estático de 8 bits, sin entrelazado, dimensiones máximas 2048 y 1.048.576 píxeles, 512 KiB comprimidos, CRC y longitud de cada chunk, flujo zlib completo sin cola, tamaño descomprimido y filtros. Normaliza a IHDR/IDAT/IEND y elimina chunks auxiliares; no admite animación ni transparencia por color tRNS. No depende de GD. 25 comprobaciones PHP 8.4.24 E_ALL aprobadas y lint del componente; SHA de blob local 93182e818add87ff0d85bf35fd46f295e1cc3513. Aún no conectado al guardado en este commit; aceptación de integración, navegador, cuotas, 8.5 y SQL siguen abiertas. Entrada pública 503 intacta.


## Fotografías persistidas y publicadas (laboratorio)

Studio convierte una copia de las fotos locales a PNG RGB/RGBA mediante canvas, limita resolución y tamaño y conserva la edición original. El servidor normaliza PNG al guardar, elimina metadatos, valida hasta 4.194.304 píxeles agregados y 2 MiB de JSON; la lectura revalida el formato canónico sin recomprimir. El modelo invitado incluye media únicamente desde la revisión publicada y autorizada, no desde el borrador, con encuadre de portada y fotos de secciones. CSP permite sólo data: para imágenes del editor y vista invitado. JPEG/WebP se convierten en el editor; el API no acepta directamente esos formatos, ni animación, URLs o SVG aportado. La apariencia de color/resolución puede cambiar; no hay galería externa ni almacenamiento independiente. Las 25 pruebas PHP del codec previo fueron ejecutadas; casos PHP de integración preparados sin ejecutar. Regresión V8 21 checks Studio y 1056 renderer sin fotos aprobados, no prueban la conversión real con canvas ni el render con fotos. Pendientes pruebas integrales, carga, retención, cuarentena, 8.5/SQL y aceptación artística. DT-010/032/041 abiertas. Sin activación pública.


### Evidencia adicional del flujo de fotografías

Chromium real aislado: 12 comprobaciones de conversión JPEG/WebP/PNG con canvas, copia no destructiva, límites y decodificación del resultado. Tres PNG de ese navegador normalizados y revalidados por PHP 8.4.24; se cotejaron longitud y huella FNV-1a de las funciones copiadas con el remoto, y SHA Git del codec. Renderer V8: 1067 comprobaciones, incluidas 11 nuevas de media, encuadre, ocultación de foto en tarjeta y rechazo de formatos/URLs/shape no admitidos, con DOM doble. La regresión detectó y corrigió la ausencia de invitationPhoto en el generador. Test de conversión incorporado al runner integral; regresión PHP de router historial preparada, sin ejecutar. No equivale a integración SQL/HTTP real, carga, aprobación artística ni aceptación PHP 8.5. Sin cierre de DT.


## SSR público por slug (laboratorio)

GET /public-event-lab/{perfil}/{evento} resuelve slugs, propietario activo/verificado, derecho vigente, visibilidad PUBLIC, puntero y payload dentro del mismo snapshot. Perfil público opt-in sigue independiente de la visibilidad del evento; privados/no live devuelven 404 y no se resuelve cookie. Cuota por IP/global y hash de ruta antes de SQL. HTML semántico sin JavaScript, paleta validada, texto escapado y PNG normalizado; enlace a vista interactiva con arte completo y RSVP. Metadata ShareMetadata con canonical de contrato /perfil/evento, título/description OG/Twitter, sin imagen social hasta contar con asset aprobado. Sandbox siempre noindex/no-store, CSP sin scripts, canonical definitivo todavía no montado. 12 comprobaciones PHP 8.4.24 E_ALL del renderer con doble de metadata aprobadas y lint; SHA Git local 9aed67e9013d2b7fce9fc65656a00c942d3ca595. Suite real de metadata/SSR y rutas SQL nuevas preparadas, sin ejecutar. Pendiente fidelidad artística SSR, aceptación MariaDB/HTTP, rutas definitivas, sitemap y CMS. No se activa producción ni se cierra deuda.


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


### Panel y semántica HTTP

27 comprobaciones V8 de validación del modelo del panel admin, incluyendo versiones decimales mayores de 2^53, rangos, estados, campañas y cupones. El response compartido elimina Content-Length y Content-Type en 204 (elevación/logout/canje), preservando Set-Cookie y cabeceras de seguridad. Regresión HTTP ampliada y reejecutada: 37/37 PASS en PHP 8.4.24 E_ALL con respuesta extraída y backend/cuotas dobles; lint de respuesta PASS. No se suma como cobertura nueva. Sin aceptación FPM ni cierre de DT-051.


## Moderación administrativa y auditoría (laboratorio)

Persistencia de listados cursor de usuarios/eventos sin contenido ni secretos; SUPPORT lectura de metadata mínima, SUPERADMIN mutaciones con step-up y CAS, SECURITY_AUDITOR índice de auditoría sin motivo ni JSON. Suspender retira publicaciones propias, elimina puntero público, revoca concesiones de invitado de esos eventos, sesiones y tokens de identidad en la misma transacción; reactivar no republica ni restaura credenciales. No modifica órdenes, derechos adquiridos ni borradores. Principales administrativos incluso deshabilitados se excluyen de moderación web. Borrador 016 agrega versión de moderación sin modificar 001. Pendientes rutas/panel, pruebas y aceptación de locks/carga SQL; sin cierre DT.


### Moderación: permisos de lectura y reactivación

Las vistas de SUPPORT/auditoría no reciben CSRF de mutación ni botones de escritura. La reactivación retira también publicaciones heredadas que pudieran permanecer activas desde una suspensión externa. 63 checks PHP 8.4.24 de política/roles con SHA de fuentes cotejados y 13 checks V8 de proyección del panel aprobados; no prueban transacciones SQL ni navegación. 016 es borrador. DT-003/006/009/037 siguen abiertas.


Regresión HTTP de administración ampliada: 56/56 PASS (37 existentes + 19 nuevos) en PHP 8.4.24 con fuentes router/entry/SessionTransport cotejadas, respuesta extraída y backend/cuotas dobles. Comprueba cursor, CSRF aislado, proyección de sólo lectura, acciones y errores de moderación. No prueba el motor SQL ni el arranque completo.


## Revocación gratuita administrativa

SUPERADMIN con step-up puede revocar un derecho gratuito sandbox ARS específico, no pagos. FINANCE y SUPERADMIN consultan derechos por evento, sin datos del invitado. Bajo lock de evento y orden se actualiza sólo revoked_at del entitlement, preservando orden FREE_GRANTED histórica, auditoría y cuota consumida. Revoca credenciales de invitado y avanza política; retira publicación si no queda derecho vigente del mismo comercio/entorno o si alcanzó techo de versión. Reintento histórico ALREADY_REVOKED no restaura acceso. Panel owner distingue derecho revocado/vencido de orden históricamente concedida. Rutas privadas y UI compiladas en V8; pendientes pruebas PHP/SQL, concurrencia, paginación real y revisión de merchant config. No cambia migraciones ni producción.


### Ventana de elevación y panel de derechos

La sesión administrativa y la sesión base tienen vencimientos efectivos; AdminWindow comprueba el límite exacto de MFA y sesión, y freshNow revalida reloj antes de auditar mutaciones comerciales/moderación, tras esperas de locks. Si venció se revierte la transacción y responde 403. 13 checks V8 de modelo de derechos aprobados; se añadieron regresiones PHP de ventanas y permisos, 85/85 en la suite de dominio final. No certifica SQL. DT-003/007/009/022 siguen abiertas.


Evidencia de esta intervención: suite de dominio final 85/85 PASS (63 iniciales + 22 de derechos/ventana MFA) y suite HTTP final 66/66 PASS (37 previas + 29 nuevas), PHP 8.4.24 E_ALL. SHA cotejados de AdminSecurity, AdminModeration, suite de dominio, AdminLabRouter, AdminLabEntry y SessionTransport. HTTP usa backend/cuota dobles y clase de respuesta extraída, no arranque completo; las transacciones PDO nuevas no están ejecutadas. Panel: 13 checks de moderación y 13 de derechos V8, compilación admin/billing aprobada. No se suman reejecuciones intermedias. Sin migraciones, sin cierre de DT y sin lanzamiento.


## OIDC: flujo durable y cuentas

Cliente cURL HTTPS sin redirects/proxy, sin persistir access/refresh tokens, respuesta acotada y JWKS fijo. Borrador 017: state y cookie browser por digest, nonce/PKCE cifrados y ligados a proveedor/cliente/intent, TTL 600 s, consumo DELETE atómico antes de intercambio. Store de cuentas usa issuer+subject y revalida usuario bajo lock, no enlaza por email, link exige sesión de menos de cinco minutos y revoca sesiones; cuentas con principal admin excluidas. Alta Google sólo con email Gmail/Workspace autoritativo, slug explícito, workspace/perfil/membresía e identidad atómicos; Microsoft y otros emails requieren prueba local antes de alta, pendiente flujo de entrega. Aún sin montaje HTTP/config/validación de proveedores ni aceptación SQL. 017 no aplicado, DT-019 abierta.


## Transporte HTTP OIDC de laboratorio

Rutas exactas /oidc-lab, begin POST con CSRF y cuota, callback GET con cookie __Host-celebritte_oidc Lax de 600 s y state único; no reemplaza sesión existente, vinculaciones requieren sesión reciente y contraseña al inicio más revalidación de sesión al callback. Respuesta 303 a resultados fijos, no refleja código/token, cookies separadas, no-store/no-referrer. Formularios ES/EN/PT. Altas no autoritativas devuelven EMAIL_PROOF_REQUIRED sin crear usuario. Requiere configuración privada, montaje restringido, redacción de query en logs, pruebas de navegador/proveedor/SQL. No modifica índice público.


### Configuración y montaje OIDC

Config privada sandbox disjunta, claves cifrado/cuota distintas de identidad, permisos/cotejo de archivos, 1–2 proveedores, factory limitado a MariaDB celebritte_lab_* y cURL. Entrada deshabilitada antes de construir router; emisor terminal preserva cookies y 303. Se conserva intento ante callback inválido/estado ajeno y sólo se consume cancelación con state/browser válidos. Purga acotada de intentos vencidos antes de crear. CSP de formularios permite redirección hacia las dos autoridades fijas. Falta aceptación real, pruebas y alta por email local. No se modifica public/index.php.


### Evidencia criptográfica OIDC

42 checks PHP 8.4.24 E_ALL con RSA 2048 generado por OpenSSL; SHA de Provider/Jwt cotejados antes del cambio de expiración; EmailKey extraída sin alterar su contrato. Suite retiene firmas válidas/alteradas, issuer/aud/azp/nonce, tiempos, hashes, clave/tenant Microsoft, autoridad de correo y PKCE. Se conserva exp validado en identidad y store vuelve a comprobar reloj DB antes de mutar/iniciar sesión; regresión adicional de exp ejecutada: 43/43 PASS en PHP 8.4.24 E_ALL, SHA d262adf22a70787b46dc773d2a314ec00ff58bf9 cotejado. No prueba cURL, proveedor, SQL ni montaje real. Alta Microsoft sin email local todavía bloqueada. DT-019 abierta.

### Consolidación final de la intervención

OIDC tiene implementación de laboratorio de transporte/configuración, alta Google autoritativa, login de identidades vinculadas y link con password y sesión reciente. Pendientes alta no autoritativa con prueba local, unlink/recuperación segura, flujos HTTP integrales y proveedores reales. Moderación y revocación gratuita disponibles en laboratorio, no certificadas SQL. 194 checks PHP finales (85+66+43; 37 regresiones previas) y 26 V8. No se contabilizan reejecuciones intermedias. Ningún DT cerrado; 016/017 no aplicados; producción bloqueada.

### Avance de seguridad — 2026-12-16

16/12/2026: MariaDB y Studio smoke aprobados en 615616f (run 49837568763): Remember 37+45, organizador restringido 66 y auditor 207. Se añade montaje restringido de invitados, SQL y smoke confirmados en 49838529270; integral pendiente. Consentimiento de correo, calendario principal publicado, propietario, administración y OIDC aún requieren sus propios montajes restringidos. Producción NO-GO.
