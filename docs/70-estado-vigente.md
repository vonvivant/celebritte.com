# 70 — Estado vigente de Celebritte y gates de lanzamiento

**2026-12-10 — v0.62.0, rama de laboratorio. Producción NO-GO.** Esta página es el estado actual; los apartados por versión de los demás documentos son históricos. Requisitos y aceptación se conservan en sus contratos específicos. No declarar una fase cerrada por pruebas aisladas.

## Inventario y entrega

- Catálogo: 50 conceptos, 14 pilotos codificados, 36 por implementar, 0 aprobaciones comerciales. 42 presentaciones objetivo de piloto (tres niveles por base, no 42 bases). 328 objetos raíz originales seleccionables: 54 botánicos y 274 vectoriales; las 55 unidades nuevas se contaron en Chromium aislado. El total restante de 273 es evidencia de inventario anterior, no recontado en este incremento.
- Villa Limone (32 objetos): grabado costero, postigos, villas, cítricos y mayólica. Atelier marfil (23): pliegues de seda, encaje, medallón y ornamento de cinta; no edición de nodos internos ni iniciales textuales personalizadas. Dos perfiles de CSS, tipografía, tarjeta/micrositio y movimiento, con ocho bloques demo cada uno. Sin licencia externa añadida. Revisión humana, contraste, integración, recursos finales y gate 27/30 pendientes.
- Studio: duplicación aplica traslación común ±8 o máximo legal menor, reflejo visual correcto, sin deformar selección por clamping individual. Puede coincidir un eje si no existe desplazamiento común. Rechaza bloqueados/offset inválido. Copias, borrado, escala, giro, alineación y guías experimentales; tiradores grupales, jerarquía, importación/persistencia, exportación y QA integral pendientes.
- Organizador: modelos GoalProgress, RsvpSummary, EventSchedule, Wishlist, GuestInbox, NotificationIntent, OrganizerAccess, OrganizerDashboard; nuevo OutboxPolicy, PdoOrganizerReadStore, PdoOrganizerRsvpWriter y PdoOrganizerOutbox (incorporado concurrentemente). Sólo adaptadores experimentales, no endpoints ni UI, actor de sesión confiable obligatorio. El SQL de seis tablas está en database/drafts/002_organizer.sql, no es migración activa. El runner 001 permanece intacto. No se aplicó DDL.
- Runtime: PHP 8.5.x de 64 bits obligatorio. Un único PHP_BIN para runner, preflight, suites PHP y servidores HTTP de loopback. scripts/test-all.sh coordina PHP, HTTP y Studio completo. La máquina de trabajo tiene PHP 8.4.24, sin php8.5 ni PDO MySQL; git directo no resuelve github.com. No se certificó 8.5 ni MariaDB.

## Evidencia de este incremento

| Componente | Evidencia ejecutada | Límite |
|---|---|---|
| OutboxPolicy | 18 checks PHP y lint | No SMTP/lease persistente |
| PdoOrganizerReadStore | 15 checks PHP y lint | PDO simulado; no SQL real |
| PdoOrganizerRsvpWriter | 17 checks PHP y lint | PDO simulado; no transacciones reales |
| Duplicación grupal | 15 checks Node sobre extractos | No editor completo |
| Arte Villa Limone / Atelier | 4 combinaciones Chromium aisladas 320/1100 px; 32/23 wrappers, geometría, IDs, sin red ni errores | No captura/QA integral ni aprobación artística |
| test-all.sh | bash -n y rechazo real PHP 8.4 (exit 1) | No ejecución completa; falta 8.5 |

Hashes Git de las nuevas suites PHP/JS/arte cotejados con remoto; los seis PHP nuevos de implementación/pruebas pasaron lint. El test de arte usa las ramas exactas con fábrica aislada; los 15 checks de copias usan extractos exactos. Se ajustaron las suites de catálogo/placas y se corrigió la extracción de dependencias del test estático; no se ejecutaron esas suites completas. No sumar evidencia histórica como corrida actual. No se verificó el repositorio completo bajo PHP 8.5, Chromium ni MariaDB.

## Pendientes por fase (sin cierre)

| Frente | Próxima evidencia obligatoria |
|---|---|
| F0 infraestructura y marca | PHP 8.5 CLI/FPM/cron, extensiones, MariaDB aislada, permisos, TLS/DNS, registro de marca/dominio, rama protegida, restore real |
| F1 identidad | Alta/verify/reset y sesiones persistentes, revocación, MFA, Google/Microsoft OIDC, permisos y pruebas A/B/concurrencia |
| F2 Studio | 36 bases restantes; 50 aprobadas por revisión humana; QA 14 pilotos, editor completo, import/export, assets y licencias, responsive/i18n |
| F3 publicación y organizador | Revisar 002, auditor de schema/grants, SQL real, escritura de agenda/wishlist/bandeja, sesión/CSRF/rutas, grants invitados, revocación, RSVP idempotente y UI |
| F4 billing/admin | Sandbox Mercado Pago, precios/versiones, derechos gratuitos, expiración, conciliación, reembolso, roles y auditoría |
| F5 integraciones | Validación SQL real de leases y fencing del outbox, SMTP, Remember, calendario/QR/PDF, mapas, música/LookBook, CMS/SEO, ES/EN/PT |
| F6 lanzamiento | Todos los gates, QA integral, restore, rollback, seguridad y 50 aprobadas |
| F7/F8 expansión | Álbum, SeatMap, gestión avanzada, profesionales, referidos y marketplace; posteriores a gates de lanzamiento |

El registro completo de deuda es [12-deuda-tecnica.md](12-deuda-tecnica.md). Ninguno de los 61 ítems se cierra en esta intervención. La revisión de todos los comentarios históricos sigue pendiente; se documentaron las invariantes del código añadido y modificado, sin introducir comentarios ficticios. Mantener public/index.php cerrado. No activar rutas, envío, cobro ni migraciones por esta evidencia.

### Cierre de sincronización — 2026-12-10

Se preservaron los tres commits concurrentes posteriores a `0c1e89f`: runner PHP estricto (E_ALL y rechazo de diagnósticos), constante de driver `Pdo\\Mysql`, adaptador experimental de outbox con lease/generación, confirmación y cuarentena, y revalidación de sesión activa dentro de las transacciones de lectura y RSVP. El borrador 002 sigue fuera de migraciones activas. Las pruebas anteriores de lectura/RSVP corresponden a las versiones previas a estos cambios; las nuevas revisiones requieren reejecución. No se certificó PHP 8.5 ni MariaDB ni envío SMTP. NO-GO.


### Barrido de comentarios y referencias

Se recuperaron los 148 archivos de código y scripts del árbol `0c1e89f` (PHP, Python, shell, HTML, SQL y .htaccess) y se revisaron los 12 archivos cambiados en los tres commits concurrentes hasta `bcdb24e`. Cobertura del inventario: 152 archivos distintos vigentes. Búsqueda textual de TODO/FIXME/XXX/HACK, PHP 8.4, PHP_VERSION_ID y referencias obsoletas a 12 pilotos, 11 láminas, 310 diseños y 38 pendientes. Tres coincidencias legítimas de PHP_VERSION_ID en preflight, PhpRuntime y su test; ninguna coincidencia nueva en los 12 archivos. No constituye una revisión semántica manual de cada comentario ni una prueba funcional. Mantener los 61 ítems de deuda abiertos hasta evidencia de cierre.

