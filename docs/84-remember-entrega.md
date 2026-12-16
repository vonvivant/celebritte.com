# 84 — Entrega y recorrido Remember

## 2026-12-16 — evidencia y dependencias actuales

La separación de materializador, entrega y cursor reejecutó 37+45 aserciones en 49838529270; aprobado SQL. Continúan pendientes credenciales reales, instalación cron, límites de carga, montajes comerciales y pruebas de recuperación coordinada.

## 2026-12-16 — evidencia de Remember

CI 49836495996/153558220695 confirma las dos ampliaciones SQL restringidas de Remember (37 y 45 aserciones), incluidos cursor, cola y transporte sintético con enlace de baja; smoke PASS. No acredita SMTP, cron ni montaje de hosting.

## 2026-12-16 — separación de servicios Remember

`remember-delivery-lab.php` usa `remember_delivery` o sus variantes `_timing`, `_links`, `_timing_links`, según los flags. `--enqueue-lab` no construye el transporte. `remember-tick-lab.php` ahora exige dos argumentos adicionales al final: `MATERIALIZER_DB_CONFIG SCAN_DB_CONFIG`. La configuración original corresponde a entrega; las tres deben apuntar al mismo esquema/host/puerto y superar la auditoría de roles exactos antes del barrido. `--plan-lab` no construye SMTP. No hay migración ni cron automático. Nuevo laboratorio SQL sintético aprobado en 49836495996.

Estado: laboratorio NO-GO. 022 y 023 son borradores SQL sin aplicar. No se ejecutó SMTP real ni se instaló cron. Se conserva [83](83-remember-persistencia.md) como contrato de planificación, no como permiso de envío.

## Cola y alcance

PdoRememberDelivery opera sobre un evento exacto, comercio y ambiente. 022 crea organizer_remember_delivery con PK/FK occurrence_id y dedupe_key única, merchant/environment, locale, estado, intentos, generación, available_at y lease_until. No se autoriza por insertar en ledger 021; enqueue explícito exige evento publicado, derecho actual con margen, consentimiento exacto y ocurrencia posterior a publicación actual y reciente. Máximo 100 nuevas filas por operación; un ordinal no se reencola tras supresión, edición o cambio de ambiente. Separar DB sandbox/producción. No hay envío en borrador.

Estados PENDING, LEASED, SENT (sólo accepted por SMTP), FAILED, AMBIGUOUS, SUPPRESSED. Lease 120 s y fence generación/intento. Complete CAS exacto y sólo lease vigente. OutboxPolicy admite hasta seis intentos de fallos conocidos, con delays y ventana de 850 s antes de iniciar transporte; en la práctica la ventana puede agotar retries antes. Expirados en espera se suprimen, lease vencido se pone en cuarentena ambigua. Recuperación acotada a 100 por categoría; revocación de consentimiento, propietario o publicación y nueva revisión de regla suprimen pendientes obsoletos. No se cambia un lease activo a suprimido de forma anticipada; puede haber cruzado frontera SMTP.

## Autorización final

Resolver bajo lock de evento, en la misma conexión, con snapshot de derecho y comprobación de propietario activo/verificado, membresía OWNER, destino ligado al consentimiento propio de Remember y versión idéntica al ledger, regla más reciente no eliminada, publicación actual anterior al instante debido, merchant/environment y lease exactos. Recalcular ocurrencia y comprobar ordinal/identidad, instante previsto, ventana, consentimiento y creación de regla. Para ancla principal, fecha actual y zona guardada y created_at de revisión; para actividad, remember_changed_at UTC de 022, que invalida cambios posteriores al vencimiento, incluso retorno a fecha previa. Datos existentes reciben timestamp de preparación de borrador. No se demuestra historia completa de mutaciones anteriores a la preparación. Se reserva margen de 50 s para lease, derecho y ventana de 900 s; resolver verifica al final de cálculo. El commit termina antes de SMTP; no elimina revocaciones posteriores al commit ni garantiza entrega exactamente una vez. No hacer reenvíos ciegos ante resultado ambiguo.

El worker ordinario rechaza remember.due; el worker Remember exige esa categoría. Mensajes fijos ES/EN/PT sin direcciones libres, nombres de eventos, IDs ni tokens. Enlace sólo a portada, aviso de gestión de preferencias en panel. La baja externa y supresión cuentan con código de laboratorio separado (85); falta ingesta automática autenticada de bounce/queja, aceptación de baja comercial, contactos de invitados y plantillas editables.

## Historial privado

Flag rememberHistory de OrganizerBootstrap::assemble, false por defecto. Dashboard autoriza propietario y devuelve rememberHistory con items y hasMore, últimos 100 por planned_at/occurrence_id descendente. Filtra recipient_id del propietario actual. Cada item contiene label de revisión histórica, plannedAt UTC, ordinal, ruleVersion string, state y attempts. No expone direcciones, claves, payload de regla, tokens o IDs de ámbito. SENT se proyecta SMTP_ACCEPTED. MATERIALIZED no implica cola. Se rechazan filas mezcladas, duplicadas, corruptas o estados imposibles.

## CLI explícitas

Ambas requieren PHP 8.5, MariaDB local de nombre celebritte_lab_*, configuración DB privada, directorio de worker privado con enabled=true para mutaciones y mismo lock/quotas que worker ordinario. No usar datos reales en QA. Check-config no conecta. No aplicar SQL automáticamente ni montar HTTP.

~~~text
php scripts/remember-delivery-lab.php --check-config DB_CONFIG PRIVATE_WORKER_DIRECTORY WEB_ROOT SANDBOX_MERCHANT WORKSPACE_ID EVENT_ID --with-main-date
php scripts/remember-delivery-lab.php --enqueue-lab DB_CONFIG PRIVATE_WORKER_DIRECTORY WEB_ROOT SANDBOX_MERCHANT WORKSPACE_ID EVENT_ID --with-main-date
php scripts/remember-delivery-lab.php --send-authorized-lab DB_CONFIG PRIVATE_WORKER_DIRECTORY WEB_ROOT SANDBOX_MERCHANT WORKSPACE_ID EVENT_ID --with-main-date
php scripts/remember-tick-lab.php --check-config DB_CONFIG PRIVATE_WORKER_DIRECTORY WEB_ROOT SANDBOX_MERCHANT 10 --with-main-date
php scripts/remember-tick-lab.php --plan-lab DB_CONFIG PRIVATE_WORKER_DIRECTORY WEB_ROOT SANDBOX_MERCHANT 10 --with-main-date
php scripts/remember-tick-lab.php --send-authorized-lab DB_CONFIG PRIVATE_WORKER_DIRECTORY WEB_ROOT SANDBOX_MERCHANT 10 --with-main-date
~~~

Alternativa --activities-only. En un evento, materializar primero con remember-materialize-lab.php; send no materializa ni encola. Tick plan materializa, encola y recupera estados, no envía; tick send hace eso y permite enviar explícitamente. 023 guarda cursor compuesto y versión por merchant/environment; lock GET_LOCK no bloqueante por comercio/ambiente, CAS en autocommit tras evento confirmado. Escanea opt-in publicado y eventos con trabajo pendiente/leased para recuperación. 1–20 eventos por llamada, una entrega máxima por evento/pasada, límite global configurado, 30 s de presupuesto blando comprobado entre eventos (una operación puede excederlo). Cursor compartido entre plan/send; al finalizar página sin más candidatos vuelve a inicio. Cuota o fin de presupuesto pausan; error incierto aborta sin avanzar evento fallido, requiere inspección y puede bloquear recorrido hasta resolver. No hay cron automático, SLA, garantía de visita de todos los eventos dentro de 850 s ni certificación multi-host. Medir escala, EXPLAIN, tiempos y recuperación antes de configurar cron.

## Evidencia y pendientes

398 comprobaciones PHP 8.4.24 E_ALL: 21 política de entrega, 103 worker (incluye regresión de avisos), 42 cola PDO, 24 historial, 12 scan, 35 materialización, 76 planificador, 58 reglas y 27 consentimiento. 17 checks UI ejecutados en V8 sobre HTML remoto exacto con DOM/FS dobles y compilación JS completa. Total 415 comprobaciones focalizadas, no pruebas independientes nuevas en su totalidad. Fuentes principales y suites PHP cotejadas por SHA de blob; cola/scan con PDO simulado y clases reales de snapshot/derechos, métodos identifier/opaque de billing extraídos para el harness local. No se ejecutó runner integral, CLI de envío, SQL real, SMTP, cron, navegador completo, PHP 8.5 ni Hostinger. PHP disponible 8.4.24 sin drivers PDO; clon directo bloqueado.

Pendientes: SQL y grants mínimos, 018–023 y 001 aceptados, concurrencia/lock, prueba de revocación y SMTP real, retención y aceptación de baja/supresión externa, invitados y segmentos, plantillas personalizadas, capacidad de barrido/alertas/cron y QA integral de panel y hosting. No se cierra DT ni habilita producción.

## Incremento — baja y supresión de destinatario

024 obligatorio en los CLI, filtro de bloqueo y cutoff de ocurrencias anteriores al cambio, consulta de supresión después del resolver. 025 y modo --send-authorized-with-unsubscribe-lab agregan enlace de baja explícitamente; el tick conserva límites y cuotas compartidos. Historial sigue mostrando SUPPRESSED sin prometer envío. [85](85-correo-supresion-baja.md).

## Evidencia SQL y reglas antiguas

Una regla absoluta canónica anterior a la validación UTC puede permanecer editable/archivable aunque su recurrencia resuelva fuera de 2000–2100. RememberRule::decodeForRepair valida campos, bytes, canonicalización y toda la recurrencia civil; no devuelve instantes ni autoriza entrega. Alta, actualización y planificación usan validación estricta; la excepción tipada RememberUtcRangeException separa ese caso del almacenamiento corrupto. Materialización cuenta la regla como bloqueada y continúa con las demás; resolución de entrega devuelve null sólo si se confirma el payload canónico recuperable. Otros errores conservan rechazo cerrado. CAS, límites, consentimiento y autorización no se relajan. 17 checks del planificador y 10 checks focalizados de regla aprobados en PHP 8.4.24, fuente exacta cotejada; 139 aserciones del lab SQL 49462508319 incluyen recuperación y supresión.

El lab 139 comprueba enqueue idempotente, lease/generación, resolución del destinatario sintético, rechazo de fence anterior, supresión global y expiración de lease con estado AMBIGUOUS; se simulan resultados de cola, no handoff SMTP ni recepción. Sweep de cursor real probado. 022/023/024 sólo aplicados en esquema desechable, no migraciones comerciales. Ver [42](42-laboratorio-mariadb.md).
