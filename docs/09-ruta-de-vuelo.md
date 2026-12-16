# 09 — Ruta de vuelo

## 2026-12-16 — montaje privado común

Montaje privado común implementado en laboratorio; siguiente dependencia: completar factories de configuración operativa (sin credenciales amplias), aceptación SAPI/TLS y pruebas cruzadas con SQL, no sólo enrutamiento. Se mantiene alta OIDC no autoritativa/recuperación federada, autorización de fila, media y demás gates. Catálogo navegable, 0 aprobaciones artísticas.

## 2026-12-16 — entrega de identidad y activación segura

Orden restante: (1) validar activación nueva y regresión completa; terminar alta OIDC no autoritativa con prueba local, recuperación de federados y montaje privado unificado sin fallback; (2) autorización/aislamiento por fila, concurrencia, retención y seguridad media; (3) preflight de hosting, TLS/FPM/cron y restore comercial; (4) aceptación OIDC/SMTP/MP autorizada. En paralelo: UI/editor ES/EN/PT, CMS y SEO, 50 diseños con gate artístico, licencias y edición completa, F7/F8. Un PASS de laboratorio no cierra una fase. Ver [91](91-entrega-identidad.md).

## 2026-12-16 — evidencia y dependencias actuales

Dependencias actualizadas: roles owner/admin/OIDC, opciones de fecha/correo, billing y combinación completa del organizador confirmados en laboratorio 49870863798. (1) Cerrar capacidades restantes de identidad y montaje privado obligatorio, validar la entrada sin fallback c7f406d; (2) aislamiento por filas, HTTP TLS/FPM y carga; (3) recuperación comercial y conciliación de efectos; (4) proveedores/hosting autorizados. En paralelo, editor/media, 50 bases premium, ES/EN/PT, CMS/SEO y restantes F7/F8. No confundir módulos aislados con fases terminadas.

Fases por dependencias y gates, no promesas de calendario. Cada fase: documentación, comentarios útiles, migraciones, pruebas, amenazas, deuda, commit y push verificado. Rama principal sin force push; PR si requiere protección.

| Fase | Entregables | Gate |
|---|---|---|
| F0 Fundaciones | Repo, marca, licencias, ADR, Hostinger, entornos, config segura, runner local/CI, amenazas y legal | Preflight reproducible, sin secretos, plan backup |
| F1 Identidad/tenancy | Registro email + Google + Microsoft, MFA admin, verificación, recuperación, /usuario, roles, rutas reservadas, multievento | A/B aislamiento, sesión, OAuth negativo, recuperación/admin |
| F2 Studio y demo | Esquema/renderer, editor guiado/avanzado, bloques, media, preview aislada, 50 bases piloto (12 fue hito inicial) | Responsive, XSS/uploads, borradores inaccesibles, sin efectos |
| F3 Publicación/privacidad | Revisiones, permisos, tokens, perfiles, tres visibilidades, RSVP/cupos, mensajes/deseos (API/UI sandbox parcial) | Matriz, revocación, cambio privacidad/cache/noindex, concurrencia, SQL 008–010 y HTTP real, agenda/wishlist invitados, retención |
| F4 Admin/billing | Usuarios y moderación (laboratorio), precios/planes/adicionales/vigencias, campañas gratuitas, cupones y MFA administrativo (implementación de laboratorio), sandbox MP, inbox/outbox, conciliación, derechos/reembolsos | Cero bypass o doble derecho; replay/monto y precio histórico |
| F5 Integraciones y catálogo | Remember, Maps, ICS, música, LookBook, CMS/SEO, traducciones ES/EN/PT; lotes internos 25/40/50 | 50 diseños aprobados y editables, idiomas completos, licencias, pruebas integraciones |
| F6 Lanzamiento comercial | QA integral, preflight real, restauración, pagos por país habilitado, operación/rollback, SEO comercial | TODOS los gates, cero críticos/altos y cero bloqueo de lanzamiento |
| F7 Gestión y recuerdos | SeatMap, QR, álbum, juegos, encuestas, agenda, presupuesto, exportación, TimeCapsule | Concurrencia QR, privacidad fotos/menores, carga, moderación, retención |
| F8 Profesionales y expansión | Colaboradores, marca blanca, dominios, directorios, referidos, marketplace; crecer hacia 1000 páginas útiles | Aislamiento y contratos, pagos, QA SEO, límites/gasto |

La decisión explícita de 50 plantillas desde el primer día comercial reemplaza la propuesta anterior de lanzamiento con 40. Se admiten pilotos privados sin comercialización antes de 50. ES/EN/PT y los tres métodos de registro también son gate, no extras futuros. Pagos e integración legal por mercados verificados; LATAM no significa habilitar cobros en países no autorizados.

## Aceptación global
AC01 demo anónima sintética sin correo/QR real.
AC02 A crea múltiples eventos, B no accede a ninguno privado ni archivos.
AC03 edición gratuita; no publicar/compartir real sin derecho vigente adquirido o gratuito autorizado; derecho sólo evento comprado.
AC04 pago separado de privacidad; cambios invalidan acceso/cache; indexación opt-in pública.
AC05 revocación impide acceso posterior incluyendo media.
AC06 admin versiona precio; nueva quote usa nueva versión, orden/compra vigente no cambia; rol sin permiso recibe 403.
AC07 admin lista usuarios con paginación; sin contraseñas/tokens.
AC08 pago sandbox válido concede una vez; falso/pendiente/inconsistente no concede.
AC09 Remember respeta zona horaria, cancelación, consentimiento, bajas, cuotas y dedupe.
AC10 50 diseños aprobados, responsive, totalmente editables, sin código arbitrario ni IA; demos aisladas.
AC11 SEO/OG/sitemap sólo contenido autorizado; canonical y landings diferenciadas.
AC12 backup cifrado restaurado, rollback ensayado, logs redactados y alertas.
AC13 ES/EN/PT en web, editor, emails y catálogo; errores/consentimientos localizados; locale/hreflang coherente.
AC14 OAuth Google/Microsoft e email verificados; sin toma de cuenta por coincidencia de email.
AC15 administración configura duración y publicación gratuita con autorización, cupos y auditoría.

Estado 0.3.0: F0 parcial, repo inicializado, núcleo de F3 anticipado y probado localmente. Pendiente preflight Hostinger, entorno, backup, rama protegida, ADRs, identidad, DB y todas las capas web. No despliegue. Próximo bloque: entorno reproducible, migraciones e identidad/tenancy.

## Actualización 0.4.0
F0 y F1 parciales: preflight CLI, primitivas y DDL inicial; 2.063 aserciones locales. Próximo bloque: validación DDL en MariaDB aislada, configuración externa segura, repositorios PDO con consultas acotadas por workspace, alta transaccional y pruebas A/B. No cerrar F0/F1 ni gates F3/F6.

## Actualización 0.5.0
F0/F1 parciales: configuración segura local, adaptador PDO, probe CLI, inventario y comparación pura de migraciones; 41 aserciones nuevas. Se conservan gates de F0/F1 y F6. Siguiente: laboratorio MariaDB autorizado, validar DDL 001/FK/SQL mode/charset, diseñar ledger persistente con lock y procedimiento de recuperación DDL, separar cuentas DDL/DML y probar runner. Después alta transaccional y pruebas A/B. No aplicar migraciones en producción ni declarar conexión validada.

## Actualización 0.6.0
F0/F1 parciales: ejecutor de 001, adaptador PDO experimental y pruebas simuladas. DT-028 avanza sin cerrarse. Próximo gate: MariaDB aislada autorizada, lock/ledger/DDL, estructura y recuperación; no habilitar CLI antes de evidencia. En paralelo, diseñar contratos de repositorios y alta sin afirmar integración.

## Actualización 0.7.0
F1 parcial: alta interna transaccional (adaptador experimental), email normalizado y política de borrador del propietario. Se mantienen los gates F0/F1. Siguiente: verificación de email y outbox, repositorios de lectura con aislamiento SQL, login/sesiones, recuperación, limitación de intentos, OAuth y pruebas MariaDB. No exponer el alta pública hasta completar controles; no declarar multiusuario persistente ni F1 completa.

## Actualización 0.8.0
F1 parcial: emisión y consumo de token de verificación con adaptador experimental. Siguiente: outbox protegido, envío SMTP, endpoints con rate limits y confirmación POST, autenticación y sesiones; en paralelo, aceptación MariaDB real. No cerrar F0/F1 ni habilitar registro público por pruebas simuladas.

## Actualización 0.9.0
F1 parcial: login interno y sesión individual experimental. Próximo bloque: revocación global, recuperación de contraseña, limitación de intentos, inactividad y transporte HTTP seguro; en paralelo, outbox/email y QA de MariaDB. No abrir login público ni cerrar F1. OAuth Google/Microsoft y MFA administrativo siguen obligatorios.

## Actualización 0.10.0
F1 parcial: recuperación interna con revocación global asociada al reset, adaptador experimental y suite simulada. Próximo bloque: rate limiting y cuotas antes de Argon2id, outbox/SMTP, transporte HTTP seguro, inactividad y revocación de cuenta; pruebas de MariaDB siguen gate. No abrir login/registro/reset público. MFA y OAuth pendientes.

## Actualización 0.11.0
Anticipado F2/F3/F5 por requisito de usuario: núcleo de sharing, tarjetas HTML y calendario. Agregar gate comercial de metadata individual, tarjetas editables y exportables digital/física, QR escaneable, email con calendarios y entrega privada autorizada. F1 sigue abierta (rate limit, sesiones HTTP, outbox y demás). No confundir anticipación de módulos con fases completadas. Próximos: integración real de renderer/media/ICS/QR, diseño editable/PDF y grants privados; continuar seguridad F1 y MariaDB.

## Actualización 0.12.0
F1 parcial: gate centralizado AuthThrottle y store local de servidor único con evidencia de concurrencia. Pendientes integración obligatoria antes de Argon2id en todos los endpoints, IP/proxy confiable, métricas, calibración, carga y almacenamiento real Hostinger. Siguiente: transporte de sesión seguro, revocación de cuenta, outbox y autorización persistente; continuar gates de DB. Sharing permanece anticipado y parcial; no cerrar F1 ni F2/F3/F5.

## Actualización 0.13.0
F1 parcial: SessionTransport y pruebas de cookies/CSRF; falta middleware obligatorio, integración con AuthThrottle y servicios de identidad, TLS/proxy, rotación y revocación de sesiones, expiración por inactividad, pruebas de navegador. Siguiente: ciclo de cuenta/revocación y outbox, integración con endpoints y aceptación MariaDB. Mantener gates de Sharing y catálogo; no cerrar F1.

## Actualización 0.14.0
F1 parcial: gateway interno de login/logout compone controles existentes; próximo gate es adaptador HTTP real con parser estricto, bootstrap privado, formularios no-store, rate limit de todas las acciones y pruebas de navegador/DB/hosting. Revocación por estado, idle timeout, outbox, OAuth y MFA pendientes. No cerrar F1 ni gates comerciales.

## Actualización 0.15.0
F1 parcial: entrada estricta login/logout preparada, tests de parser aprobados. Siguiente: bootstrap seguro, lectura acotada y front controller no público en laboratorio, formularios y emisión de respuesta/cookies, prueba dispatch real y HTTP; luego registro/verificación/reset, idle y revocación, SMTP/outbox, OAuth y MFA. No cerrar F1 ni desplegar.

## Actualización 0.16.0
F1 parcial: lectura acotada y dispatch del parser al gateway probados de extremo a extremo en memoria con stores simulados; descriptor de respuesta segura. Siguiente: formularios GET/preauth, emisión SAPI y bootstrap privado, pruebas HTTP reales, MariaDB y Hostinger. Registro/verify/reset, idle timeout, revocación por estado, outbox, OAuth y MFA pendientes. No cerrar fases.

## Actualización 0.17.0
F1 parcial: formularios GET básicos ES/EN/PT y recorrido login/logout GET→POST probados en memoria con stores simulados. Siguiente: router/dispatcher y emisión SAPI de respuestas, configuración privada, prueba HTTP de laboratorio, registro/verify/reset y MariaDB. Mantener gates de seguridad y hosting; no cerrar F1 ni fases comerciales.

## Actualización 0.18.0
F1 parcial: router y emisor SAPI, 29 aserciones con dobles y 4 escenarios HTTP de loopback sintéticos. Próximo bloque: bootstrap privado y recorrido HTTP con los servicios reales, pruebas de infraestructura, DB y sesiones. Registro, verify/reset, SMTP, OAuth y MFA pendientes. No cerrar F1.

## Actualización 0.19.0
0.19.0: se anticipa núcleo de cálculo de goals del nuevo panel organizador y contrato de producto. F3: RSVP, bandeja, mensajes/deseos y permisos. F5: email de notificación, cronograma, goals y wishlist integrados al editor/panel. F6: aceptación del panel básico completo sin procesamiento de fondos; A/B de aislamiento, email y dedupe, conteos y edición manual, agenda y wishlist. F7 conserva gestión avanzada. F1 bootstrap privado y pruebas de servicios reales siguen como siguiente bloque técnico; no cerrar fases.

## Actualización 0.20.0
F1 parcial: cargador privado validado con 50 aserciones y factory de ensamblado escrita, sólo lint del factory. Siguiente: autoload explícito/entrypoint de laboratorio, prueba de ensamblado y recorrido HTTP completo con componentes reales, y MariaDB/PHP-FPM/Hostinger. F3/F5/F6 conservan nuevo panel básico, goals sin pagos y notificaciones. No cerrar fases.

## Actualización 0.21.0
F1 parcial: carga reproducible y composición ejecutada con router/CSRF/Argon2id/cuotas reales y sesión simulada. Próximo bloque: recorrido HTTP de laboratorio con estos componentes, entrypoint cerrado por defecto y aprovisionamiento controlado; luego pruebas de MariaDB y Hostinger. Registro/verify/reset, SMTP, OAuth y MFA pendientes. Panel 31 intacto; no cerrar fases.

## Actualización 0.22.0
F1 parcial: recorrido HTTP de loopback con bootstrap y componentes reales aprobado en 13 escenarios; TLS y sesiones persistentes siguen simulados. Próximo: aprovisionamiento offline reproducible y front controller cerrado por defecto, luego MariaDB real, FPM/TLS/Hostinger y navegador. Registro, verify/reset, SMTP, OAuth y MFA siguen pendientes. Mantener gate de panel y 310 plantillas.

## Actualización 0.23.0
F1: aprovisionamiento offline create-only implementado y probado. Recorrido HTTP local 13 escenarios reejecutado. Próximo: entrada de producción cerrada por defecto, MariaDB real, PHP-FPM/TLS/Hostinger y navegador; continuar registro/verificación/reset, SMTP, OAuth y MFA. Panel y 310 diseños siguen gate de lanzamiento.

## Actualización 0.24.0
F1: entrada pública incondicionalmente bloqueada y verificación de layout local; no activar ni desplegar. Siguiente: aceptación MariaDB y esquema 001, configuración real de servidor/raíz pública, TLS/FPM/Hostinger y revisión de gate de activación; registro/verificación/reset, outbox, OAuth y MFA siguen pendientes. Panel básico y 310 diseños mantienen gates F3/F5/F6.

## Actualización 0.25.0
F1 parcial: frontera privada previa al factory probada por contrato; se preservan entrada e inventario de 0.24.0. Próximo: conectar IdentityEntry con componentes reales en laboratorio, validar MariaDB y configuración de servidor antes de apertura. No cerrar fases; panel y catálogo conservan sus gates.

## Actualización 0.26.0
F0/F1: auditor parcial de topología 001/ledger implementado y probado con metadatos sintéticos; adaptador PDO pendiente de motor real. Próximo: contrato de columnas, CHECK, índices no únicos y ledger; pruebas MariaDB aislada, concurrencia y permisos, integración de despacho privado con factory real. Entrada pública sigue cerrada; no cerrar fases.

## Actualización 0.27.0
F0/F1: auditor de 55 columnas e índices secundarios implementado y probado con metadatos sintéticos; CLI combina topología y columnas. Siguiente: restricciones CHECK y ledger, luego laboratorio MariaDB, permisos/enforcement, integración del despacho privado y gates de servidor. Entrada bloqueada, sin cerrar fases; panel y 310 diseños intactos.

## Actualización 0.28.0
F0/F1: CHECK y ledger auditados con datos sintéticos. Próximo: auditoría de privilegios y objetos ejecutables, laboratorio MariaDB con enforcement y transacciones, integración del despacho privado y validación de infraestructura. No activar entrada pública; panel y catálogo mantienen gates.

## Actualización 0.29.0
F0/F1: auditor de objetos visibles, checks de sesión y grants directos de cuenta dedicada de login/logout implementado y probado sintéticamente. Próximo: laboratorio MariaDB aislado para verificar visibilidad, roles/privilegios efectivos, SELECT FOR UPDATE, enforcement y transacciones; integración de despacho privado y aceptación de infraestructura. No activar entrada pública; panel y catálogo mantienen gates.

## Actualización 0.30.0
F0/F1: laboratorio de migración y sesiones preparado, 80 aserciones de barreras aprobadas. Próximo gate: servidor MariaDB desechable autorizado, ejecutar prepare, aprovisionar cuentas separadas, exercise y revisar resultados; luego pruebas de concurrencia, registro/verify/reset y despacho privado. No desplegar ni repetir desarrollo de auditores sin evidencia real. Panel y catálogo intactos.

## Actualización 0.31.0
F2/F5 anticipadas por pedido de catálogo: 12 pilotos editables y probados en Chromium, primera entrega interna de render/edición básica; no alcanza gate F2 completo. Inventario: 35 familias, 310 meta, 12 pilotos, 298 por crear, 0 aprobadas comercialmente. Siguiente 28 diseños para hito 40, en paralelo extraer modelo/renderer y completar edición, validación, responsive, ES/EN/PT, fichas, licencias y QA. Gates F0/F1/MariaDB y panel intactos; no despliegue.

## Actualización 0.32.0
Por pedido del usuario, refinar calidad antes de completar hito 40. Cuatro bases existentes mejoradas, 12 pilotos totales, 298 por crear, 0 aprobadas. Gate artístico obligatorio por base; preservar F0/F1 y lanzamiento 310. Ver 44.

## Actualización 0.33.0
Reemplazar hitos de inventario anteriores por 12/25/40/50. 12 pilotos, 38 por implementar, 50 por aprobar. Priorizar arte y revisión antes de volumen. Mantener gates F0/F1.


## Actualización 0.34.0
Meta vigente: 50 diseños, hitos 12/25/40/50; 12 pilotos, 38 pendientes, 0 aprobados. Las metas anteriores son históricas. Gate artístico vigente: seis criterios 0–5, mínimo 27/30 y ninguno inferior a 4, revisión humana y gates técnicos/licencias adicionales. Sin nueva validación Chromium/PHP ni producción.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. Priorizar QA de tarjeta/micrositio y recursos finales; gates F0/F1 intactos.


## Actualización 0.38.0 — transiciones de recorrido
Se preserva la tarjeta/apertura explícita de 0.37.0 (384209d) y su foco. Studio incorpora control independiente de transiciones, efecto de entrada al abrir en avanzado y desplazamientos breves por composición al llegar a secciones; IntersectionObserver de un uso por sección y desconexión al reconstruir. No se oculta contenido; minimalista sin scroll animado, intermedio suave, avanzado temático. Respeta apagado global y reduced-motion. 50 bases / 150 presentaciones objetivo, 12 pilotos / 36 variantes, 0 aprobados. Sin nueva ejecución Chromium/PHP ni aprobación humana; no desplegar.


## Actualización 0.39.0 — demostración botánica
Herbario de amor dispone de un estudio artístico HTML independiente en `studio/demos/herbario-de-amor.html`, enlazado desde el Studio. Tres niveles, geometría vectorial original, apertura explícita, navegación y RSVP simulado sin persistencia ni red. Prueba local de la demo en Chromium: 12 combinaciones de 390/1100 px, tres niveles y dos preferencias de movimiento; apertura, foco, reset, ausencia de overflow global y solicitudes HTTP(S). No se reejecutó el Studio integrado ni PHP. La demo no es todavía el renderer editable de producción, no incrementa el catálogo y no acredita aprobación artística ni publicación. 50 bases objetivo, 12 pilotos, 36 presentaciones piloto y 0 aprobaciones. NO-GO.


## Actualización 0.41.0
Validar el componente y extenderlo a capas editables futuras. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Priorizar QA visual, fotos reales licenciadas y exportación; inventario sin cambios.


## Actualización 0.43.0
Validar rueda, tacto, teclado y accesibilidad antes de producción. Ver 49. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.44.0
Priorizar revisión artística, contraste y edición por elemento. Ver 51. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Prioridad: render real, revisión artística y recursos restantes antes de incrementar inventario.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. Prioridad: QA real de las doce bases y revisión artística antes de ampliar catálogo.


## Actualización 0.47.0
Priorizar QA del inspector, contraste y móvil. Ver 54. Sin nueva ejecución Chromium/PHP. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Priorizar validación integral del Studio, QA artístico y 38 bases restantes.


## Actualización 0.49.0
Validar arrastre, tacto, foco, cancelación y ampliar a otros estilos. Ver 56. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.50.0
Validar tiradores, tacto y accesibilidad, extender a otros estilos. Ver 57. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.51.0
Validar gestos, hit testing y táctil en doce estilos antes de ampliar catálogo. Ver 58. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.52.0
Validar gestos, precisión y rendimiento antes de ampliar catálogo. Ver 59. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.53.0
Validar teclado, foco y gesto real antes de ampliar catálogo. Ver 60. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.54.0
Validar selección múltiple, límites y foco antes de ampliar catálogo. Ver 61. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.55.0
Validar grupos, bloqueo y QA real antes de ampliar catálogo. Ver 62. Sin nueva ejecución Chromium/PHP. NO-GO.


## Actualización 0.56.0
Validar captura real, tacto y cancelación antes de ampliar catálogo. Ver 63. Sin nueva ejecución Chromium/PHP. NO-GO.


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


## Prioridades vigentes tras incremento

F0: PHP 8.5 y MariaDB reales, permisos/TLS/restore; F1: identidad/tenancy; F2: QA 29 pilotos, 21 nuevas bases y aprobación humana; F3: aceptar 002/003, ejecutar laboratorio DB, roles/grants, aceptación de gestión de eventos propios sobre 001, aceptación de metas monetarias 004 y demás preferencias, invitaciones públicas y colaboradores; CRUD privado de agenda/wishlist/bandeja/cupos y bootstrap ya implementados, UI verificada con sintéticos; meta de asistencia y preferencia de deseos integradas, nueva regresión visual preparada; F4: billing/admin; F5: worker/outbox/SMTP/Remember/integraciones/i18n; F6: aceptación integral; F7/F8: expansión posterior. No cerrar fases por dobles o arte aislado. [Estado y gates](70-estado-vigente.md).


F5: orquestador de lotes del outbox incorporado; completar resolver persistente, consentimiento, transporte SMTP y cron con pruebas reales antes de cerrar DT-058. [72](72-worker-outbox.md).

F2: importación local v1 incorporada; completar persistencia CAS, migraciones de esquema, exportación final, pruebas de UI y aceptación visual. [Contrato de importación local](73-importacion-studio.md).

F5: Transporte SMTP de TLS implícito (TLS 1.2/1.3, verificación de CA y hostname, AUTH PLAIN sólo dentro de TLS, MIME UTF-8/base64, tiempo acotado de I/O y clasificación de resultado final DATA). 55 comprobaciones ejecutadas en PHP 8.4.24 y servidor TLS sintético loopback; blobs exactos cotejados. No SMTP externo, no credenciales reales, no resolver persistente ni cron. El timeout de DNS del sistema puede exceder el plazo interno; no garantiza exactly-once. Ver [contrato](72-worker-outbox.md). DT-058 abierto.


F5: consentimiento de avisos 003 y SMTP TLS implementados para laboratorio; falta aceptación SQL, credenciales, cuotas, cron, invalidación transaccional de cambios de identidad/propiedad y entrega real. [74](74-consentimiento-avisos.md).


F5: ensamblaje y configuración privada del worker disponibles; falta aceptación de esquema/roles, proveedor real, métricas, supervisión, cron y prueba de revocación concurrente. [75](75-worker-cli.md).


F3: gestión de borradores, listado, edición y archivo en laboratorio. Aceptación DB, dispatcher, navegación multievento, roles y publicación pendientes. [77](77-eventos-propios.md).

F2: autoguardado local opt-in con CAS entre pestañas implementado; faltan aceptación real IndexedDB, proyectos múltiples, persistencia de servidor y QA completa. [78](78-autoguardado-studio.md).

F5: descarga de cronograma privado de propietario implementada; falta aceptación integral, calendario público/invitados, zonas, actualizaciones/cancelaciones y Remember. [79](79-cronograma-ics.md).

F2/F5: descarga HTML local de tarjeta/micrositio implementada; faltan aceptación real, formatos físicos/PDF/raster, QR y vinculación a publicación autorizada. [80](80-exportacion-html-local.md).

F3: conversor de horario local a UTC integrado en cronograma; aceptación UI/DB y persistencia de zona original pendientes. Ver [81](81-horario-local-cronograma.md).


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


## Incremento: cotizaciones versionadas

Primer motor de cotización ejecutable: PriceVersion/CouponTerms/PriceQuote, términos confiables de servidor, ID de versión/evento/workspace, mercado/moneda configurados, base y adicionales en minor units enteros, cantidades acotadas, descuento fijo o puntos base, impuesto configurado sobre neto con redondeo half-up; total máximo 10^12 minor units. Cotización inmutable, orden de líneas determinista, TTL provisional 15 min limitado por vigencia de precio/cupón, total cero requiere autorización explícita. No inventa precios ni habilita mercados; verificar moneda, impuestos y rounding contractual antes de cobro. No consume cupón ni concede derecho. 36 comprobaciones PHP 8.4.24 E_ALL, lint y hashes exactos aprobados. Pendientes persistencia de catálogo/versiones/quotes, autorización, reserva atómica de cupón, orden, Mercado Pago, conciliación y aceptación PHP 8.5/DB; DT-007/009/020/022 abiertas.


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


Persistencia privada de revisiones sin fotos implementada en laboratorio; contrato, límites y evidencia en [73 — Importación y persistencia](73-importacion-studio.md) y estado 70. Pendientes media, HTTP, DB y QA.


## Publicación explícita y retirada — 2026-12-13
PdoEventPublication: transición explícita bajo lock de evento y sesión OWNER vigente; valida revisión privada canónica, CAS de borrador y policy_version, derecho pagado/gratuito actual. Publicación actualiza puntero y política en una transacción; no-op estable, no indexación privada. Retirada elimina puntero sin exigir derecho vigente y bloquea republicación al alcanzar techo de versión; revisiones se conservan. Cualquier cambio real de revisión/visibilidad/indexación invalida grants previos mediante policy_version. 17 comprobaciones PHP 8.4.24 E_ALL con PDO simulado; lint y blobs cotejados. Sin ruta HTTP, render, SQL real ni autorización comercial.


## Incremento: credenciales de invitados persistentes

PdoGuestAccess: emisión por dueño verificado de evento live privado o sólo invitación (este último requiere invitación del mismo evento), token aleatorio de 256 bits con digest persistido, TTL máximo 30 días limitado al derecho vigente, canje atómico de un solo uso por sesión independiente de máximo 12 h, revocación por dueño y lectura en el mismo snapshot de publicación. Cambio de policy_version, pérdida de derecho, vencimiento o revocación deniegan; borrado de invitación elimina sus grants por FK compuesta. Límite provisional de 5000 filas por evento, incluye revocados; retención y reemisión operativa pendientes. No autoriza RSVP ni mutaciones de invitado, no prueba identidad del portador, no genera enlaces ni cookies ni rutas HTTP. 25 comprobaciones PHP 8.4.24 E_ALL con PDO simulado y Policy/Credentials exactos, lint, hashes cotejados. 009 sigue fuera del migrador; faltan motor real, pruebas concurrentes, cuota y entrega/POST/cookie segura, proyección de contenido, auditoría/retención, OTP opcional. DT-005/006/040 abiertas.


## Incremento — agenda y lista de deseos de invitados

Agenda y wishlist dinámicas de invitado: GET /guest-event-lab/{workspace}/{event}/details, sólo lectura, no-store, cuota GET existente y snapshot repeatable-read con derecho vigente y grant cuando la visibilidad lo exige. Se consultan únicamente filas guests del mismo evento; en evento PUBLIC son visibles a visitantes públicos. Proyección sin IDs, versiones, actores ni prioridades; máximo 500 filas por colección, fechas UTC, enlaces HTTPS sin credenciales, sin reserva ni compra. Botones de consulta en bloques agenda/gifts, texto literal, se descarta el resultado al recargar o cambiar vista. No se cambia DDL ni entrada pública. Renderer generado y 1056 comprobaciones estructurales V8 con DOM doble aprobadas; casos PDO/router nuevos aún no ejecutados en PHP. Falta MariaDB/8.5, navegador integral, traducciones y aceptación de política comercial; DT-005/006/057/059 abiertas.


F2/F3: guardado directo, historial/restore y fotografías PNG implementados en laboratorio; aceptación de integración, cuotas/retención, QA visual, PHP 8.5 y MariaDB siguen pendientes. No se cierra ningún gate. Ver estado 70.


## Recibo durable de preferencia y despacho

Nuevo borrador 011, tabla inmutable con referencia única por merchant/entorno/preferencia y FK a la orden. Orquestador MercadoPagoDispatch usa claim confirmado, I/O separado, persistencia del recibo y relectura con sesión/derechos actuales. Si se pierde respuesta o commit, retorna RECONCILE sin crear otra preferencia; sólo se entrega URL de recibo persistido para orden PENDING y cotización vigente. Se conserva recibo aun si se revoca dueño o llega webhook antes del commit; no otorga derechos. Se preparó regresión de orquestación de diez casos, no ejecutada aún; SQL/cURL reales, inbox durable, recuperación de preferencia ambigua, configuración y HTTP/UI siguen pendientes. 011 es borrador, no se altera el ejecutor ni public/index.php. DT-007/020 abiertas.


## Webhook e inbox durable (sin montar)

Ruta experimental estricta POST /mercadopago-webhook-lab con data.id y type=payment, firma HMAC, límite de cuerpo, cuota independiente y respuesta 200 sólo tras aceptación durable/replay idéntico. El cuerpo no acredita pago ni aporta scope. Borrador 012 guarda hash de request-id, payment ID y estado de trabajo por merchant/entorno; leases de 120 s, seis intentos, backoff y fencing por intento. Worker consulta GET autenticado y resuelve scope interno por orden; usa reconciliador existente, no crea cobros. Una caída tras conciliar es recuperable mediante ledger idempotente; replays con request-id nuevo pueden repetir lookup pero no entitlement. Casos de contrato HTTP/worker preparados sin ejecutar, SQL real y grants, recuperación de cola y retención, bootstrap/CLI, configuración, notificación de pruebas de proveedor y UI siguen pendientes. 012 no se ejecuta ni se modifica entrada pública. DT-007/020 abiertas.


## Configuración y worker sandbox explícitos

Declaraciones aisladas billing-runtime, configuración privada con permisos 0700/0400/0600, comprobación de identidad del archivo, claves separadas y prefijo TEST-, entorno sandbox obligatorio. CLI --check-config no conecta; --reconcile-sandbox exige PHP 8.5, cURL, DB MariaDB desechable celebritte_lab_* y columnas esperadas, batch máximo 10. No crea preferencias ni programa cron. El prefijo TEST- es una restricción deliberada de laboratorio y se debe contrastar con las credenciales de prueba de la cuenta antes de cualquier ejecución real. Regresión PHP de configuración preparada sin ejecutar. Evidencia local adicional: 49 checks de adaptador reejecutados con PriceQuote y PaymentReconciliation reales, 10 de despacho y 19 de webhook/worker con dobles de persistencia/transporte/claim/reconciliación. Coinciden SHA Git de fuentes y suites comprobadas; PDO/cURL real, montaje HTTP, UI, recuperación de preferencias ambiguas, retención y 8.5 siguen pendientes. 011/012 borradores, sin cierre de deuda ni activación comercial.

### Avance F1/F4

OIDC Google/Microsoft y moderación/revocación gratuita: implementación de laboratorio disponible. F1 exige aún alta Microsoft/no autoritativa por prueba local, recuperación y desvinculación, ejecución SQL/HTTP y proveedor. F4 exige aceptación SQL de moderación y revocación, permisos y conciliación real. No cerrar fases.

## Dependencias de aceptación actualizadas

F0 exige preflight PHP 8.5.x/libcurl moderno, protección de main y QA sin diagnósticos ni Python optimizado. F1 añade regresión de validación previa de OIDC; F2 cotejo manifiesto/proyectos; F3 agenda UTC estricta; F4 transporte MP actualizado. Son avances implementados, no cierres de fases. El estado operativo y bloqueos se consolidan en [70](70-estado-vigente.md).

## Dependencias: descubrimiento y tarjetas

F3/F5 incorporan generador de sitemap de eventos y QR PHP local con regresiones; se conserva gate de privacidad/SQL, HTTP, escala sitemap index, CMS y aceptación física/PDF. Los 740 cupos editoriales asignados dejan 260 por definir bajo revisión humana, no generar contenido de relleno. Ningún gate de lanzamiento se cierra.

## Dependencias: representaciones derivadas y cronograma

F3 conecta en laboratorio tarjetas/QR públicos y agenda ICS autorizada de invitados; F5 incorpora chequeo de integridad compartido entre lector y sitemap. Gates: aceptación de transacciones MariaDB y montaje HTTP, revisión/expiración concurrente, importación real de ICS, datos de fecha principal estructurados y zona, entrega por correo y exportación PDF/raster con fidelidad y prueba física. Mantener sitemap segmentado y CMS como pendientes. No cerrar fases ni activar indexación.

## Actualización de dependencias de F4/F5

Segmentación sitemap, verificación final de expiración, corrección de adjuntos del organizador y previsualización Remember están implementadas en laboratorio. Siguiente cadena Remember: fecha principal estructurada y zona → reglas durables versionadas → audiencia/consentimiento y contactos autorizados → materialización de ocurrencias y dedupe transaccional → worker con reautorización, cancelación y SMTP → pruebas reales. Para SEO, validar rangos y planes SQL, saturación de partición, montaje y robots/crawlers. Ningún gate se declara cerrado por pruebas aisladas.

## Actualización F3/F5 — fecha y Remember

Fecha principal privada, reglas versionadas, consentimiento específico de propietario y materialización de laboratorio implementados en código; 018–021 pendientes de aceptación SQL. Siguiente dependencia: resolver elegibilidad de entrega de una ocurrencia contra estado actual, definir cancelación y retención, integrar outbox/leases/SMTP con reintentos seguros y baja, luego scheduler limitado y aceptación real. Los invitados requieren un consentimiento y destinatarios propios. Ningún gate se cierra.

## F5 — dependencia de entrega Remember

En laboratorio están implementados revalidación, supresión, cola/leases/reintentos, historial y tick acotado con cursor. Siguiente cadena: aceptación DDL 018–023 y derechos/concurrencia → validación SMTP, cuotas y cron real → contactos y segmentos de invitados, baja/supresión externa, plantillas ES/EN/PT completas, retención y observabilidad → aceptación integral. Ningún gate de lanzamiento se cierra.

## Actualización F5 — baja de avisos opcionales

Código de 024/025, supresión y baja desde enlace implementados en laboratorio; pruebas de motor y montaje pendientes. Dependencias siguientes: aceptación de DDL/grants y carreras → montaje y SMTP sintético → proveedor autenticado bounce/complaint y requisitos de baja comercial → scheduler/capacidad/alertas y aceptación de audiencia. No cerrar gates de lanzamiento.

## Actualización — salida artística de tarjeta publicada

DT-041 avanza con motor compartido y postal QR. Siguiente dependencia: validar rutas PHP 8.5 y navegador completo 150 variantes → revisar visualmente 50 bases y los tres niveles → exportación PDF/raster con medidas y escaneo físicos → entrega privada/autorizada y aceptación. No liberar la rama comercial ni contar aprobación por DOM simulado.

## Dependencias vigentes — 2026-12-14

1. Aceptar PHP 8.5, runtime/SQL y montaje de rutas de arte público y privado, con regresión completa de navegador.
2. Completar presentación artística 90×50/50×90 y descarga de usuario con política de presupuesto, aislamiento y retención; el CLI de operador ya produce PDF y raster, no constituye endpoint.
3. Revisar 50 bases y tres densidades por formato, idioma, dispositivo y licencia; impresión/escaneo físico, tipografía y accesibilidad.
4. Entrega privada autorizada y aceptación comercial; preservar dependencia de identidad, publicación/pagos, correo y gates de hosting. Los demás pendientes de la ruta de vuelo y 61 DT siguen vigentes.

Ver [87](87-exportacion-arte-y-tarjeta-privada.md).

## Dependencias operativas — descarga artística

F2/F3: hojas y rutas de descarga de laboratorio implementadas; no activar adaptadores hasta verificar sandbox, límites de recursos/descendientes, spool y limpieza, PHP 8.5/MariaDB, cuotas y revocación concurrente. En paralelo, continuar revisión individual de 50 diseños y licencias. Después, entrega autorizada de invitaciones, proveedores SMTP/OAuth/pago e integraciones pendientes; F6 sólo con gates íntegros. [87](87-exportacion-arte-y-tarjeta-privada.md).

## Dependencias — invitación y calendario

F3/F5: entrega manual, correo único y agenda con proveedores implementados en laboratorio. Antes de activar: 026 en MariaDB desechable, concurrencia, autorización/CSRF, cuotas/retención, SMTP seguro y aceptación de navegador. Después integrar publicación explícita de fecha principal y correo con calendario/adjuntos autorizados; preservar requisitos comerciales y 50 diseños aprobados. [88](88-entrega-invitaciones.md).

## Actualización — calendario principal

Implementación de laboratorio de selección/retirada y exportación de fecha principal, supresión obligatoria de invitaciones. Dependencias siguientes: 018/024/026/027 y billing/revisión aceptados en MariaDB, montaje opt-in, clientes de calendario reales, consentimiento verificable y aceptación SMTP; adjuntos y entrega múltiple no implementados. No cambia los gates de arte ni expansión. [89](89-calendario-publicado.md).

## Reordenamiento de entrega de invitaciones

Implementación de laboratorio de consentimiento positivo y corrección CSRF preceden a la aceptación SQL de 024/026/028, verificación real de cuentas, prueba HTTP de revocación y transporte SMTP. Después, adjuntos y botones de calendario con autorización independiente. No iniciar envío masivo antes de cuotas distribuidas, opt-in y pruebas de recuperación. [90](90-consentimiento-destinatario.md).

## Reordenamiento por evidencia CI

Prioridad inmediata: reejecutar cuatro regresiones del run 49459471308 con runners agregados y ejecutar en paralelo el job MariaDB desechable (001, identidad, organizador y calendario publicado). Después de resolver fallos reales, ampliar cobertura de borradores, aceptación de proveedores y hosting. En paralelo conservar QA visual de 50 bases/150 variantes y licencias; la paridad estructural no aprueba el arte. No cambiar gates comerciales ni habilitar producción.

## Orden vigente tras aprobación de SQL de laboratorio

Cinco laboratorios reales pasan: 001/identidad, ciclo de cuenta, organizador, fecha publicada y Remember. Siguiente dependencia: terminar regresión CI completa de revisión vigente, extender SQL real a cobros/derechos/reconciliación, credenciales de invitados, consentimiento individual y OIDC/admin; después aceptación HTTP persistente, privilegios mínimos por subsistema, concurrencia, restore y proveedores/hosting. En paralelo continuar evaluación artística y edición completa de 50 bases/150 variantes, accesibilidad e idiomas. No aprobar F0/F1 por cinco labs ni modificar gates productivos.

## Ampliación de aceptación SQL y correcciones Studio — 2026-12-15

Ocho laboratorios SQL pasan (ver 42 y 70). Facturación, invitados y admin/OIDC básicos dejan de depender exclusivamente de dobles PDO. Priorizar regresión Chromium completa; continuar moderación/campañas, publicación y HTTP persistente, carreras reales, grants mínimos, restore; luego aceptación proveedor/hosting. Arte premium, idiomas, SEO/CMS y media mantienen gates independientes. No aprobar fases completas por laboratorios parciales.

## Dependencias tras integración SQL — 2026-12-15

Los recorridos de publicación/admin, HTTP de aplicación con DB y cinco carreras tienen evidencia positiva en 49562815650. Priorizar por dependencias: (1) permisos mínimos por subsistema y gates de schema/restore; (2) montaje HTTP real y pruebas concurrentes ampliadas; (3) integración sandbox de pago, OIDC y SMTP con credenciales autorizadas; (4) medios/editor, calidad artística y revisión comercial de 50 bases, localización y CMS/SEO; (5) Hostinger, observabilidad y gates de salida. Los trabajos independientes pueden avanzar antes de disponer de terceros. Mantener NO-GO.

## Dependencias después del restore aislado — 2026-12-15

Nueve round trips, cuarentena e integración SQL/catálogo aprobados en 49583844897; no equivalen a restore comercial. Priorizar (1) extender grants al reset, organizador, billing, admin, guest y workers (alta/verify 29/29 PASS en 49584228054), integración HTTP real con cuentas separadas; (2) recuperación coordinada DB/media/config, custodia, RPO/RTO y conciliación de efectos externos; (3) proveedores autorizados y entorno Hostinger; (4) calidad premium de las 50 bases, media/editor, ES/EN/PT y CMS/SEO. Continuar trabajos independientes de accesos externos. Sin cierre de DT ni cambio de NO-GO.

## Dependencias tras cuentas restringidas — 2026-12-15

49600333800 confirma nueve labs, 1909 SQL y nueve restores; identidad, público, correo y webhook/reconcile con cuentas limitadas. Priorizar permisos restantes owner/guest/admin/Remember, montaje HTTP obligatorio separado y TLS/FPM, recuperación comercial/conciliación, proveedores/hosting. En paralelo 50 bases premium, editor/media, i18n y CMS/SEO. Sin cierre integral ni autorización comercial.
