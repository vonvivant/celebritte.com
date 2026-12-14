# 74 — Consentimiento y resolución de avisos del organizador

Estado: implementación opcional de laboratorio, no migración aceptada ni envío habilitado. DT-058 abierto.

## Contrato
- `database/drafts/003_organizer_notification_consent.sql` añade una fila por evento, FK de evento y membresía, versión positiva, destinatario, SHA-256 binario del email_key y timestamp de verificación. No es una migración aprobada ni contiene direcciones de envío adicionales. 001 y 002 intactos.
- Sin fila: desactivado, versión "0". Con fila, la proyección effective enabled exige propietario y vínculo vigente del correo verificado; versión decimal como cadena, nunca devuelve email, digest ni timestamp.
- POST privado `/organizer/{workspace}/{event}/notifications/{event}`, op=create|update, version y enabled=0|1; requiere el mismo ID de evento, token de sesión, CSRF de contenido, cuota, lock de evento/usuario/membresía/sesión y CAS. No acepta direcciones ni delete. Guardar enabled=true inicia una nueva ventana, incluso si ya estaba activo.
- `OrganizerBootstrap::assemble(..., true)` sólo para entorno preparado con 003. Ensamblaje existente usa false; no activa nueva tabla ni UI por defecto. El panel muestra selector únicamente con proyección. No publicar index.

## Entrega
El worker revalida dos veces elegibilidad y pasa la intención completa con generation y attempt al resolver antes de la consulta adicional de supresión. `PdoOrganizerNotificationConsent::resolve` exige ámbito, dedupe, tipo, locale, fence, lease vigente con margen de 50 segundos, propietario activo, membresía OWNER, email verificado, consentimiento actual y ocurrencia posterior (estrictamente) al enabled_at. Falta de autorización devuelve null, no entrega ni reenvío de backlog. Error de consulta no revela dirección ni SQL. SMTP TLS de laboratorio en [72](72-worker-outbox.md).

## Riesgos y gates
Entre consulta y SMTP persiste una carrera. Cambios futuros de propietario, revocación/reactivación de cuenta o membresía y cambio de correo deben invalidar el consentimiento bajo lock, aun si vuelven al mismo estado; la comparación del timestamp de verificación no sustituye esa invalidación. SHA-256 de dirección es dato personal pseudonimizado, no anonimización; conservar acceso mínimo y retención. El margen es conservador y no garantiza deadline de DNS/TLS; no hay entrega exactly-once. Configuración privada, cuota global y ensamblaje CLI implementados, ver [75](75-worker-cli.md); falta aceptación real, supervisión, manejo de ambiguos, grants, concurrencia, pruebas de identidad/correo y cron.

## Evidencia
35 comprobaciones de consentimiento y resolución con PDO simulado; 93 del worker actualizado y 55 del transporte TLS (reejecutadas) en PHP 8.4.24. Blobs de esas suites cotejados, sintaxis JS del panel compilada. Regresiones de router/read store/dashboard y laboratorio MariaDB ampliadas, no ejecutadas. Sin aceptación PHP 8.5, motor, concurrencia, SMTP externo o cron.

El ejercicio `organizer-db-lab.php --disposable` verifica blobs de 002 y 003 y prepara casos de SQL en base descartable. No se ha ejecutado DDL ni SQL real. No usar en hosting compartido ni producción.

## Supresión global separada

El consentimiento de evento no levanta la supresión de dirección. En CLI de envío se exige 024 y el resolver excluye registros bloqueados o modificados desde la creación de la ocurrencia; reconsulta después. El panel distingue consentimiento y bloqueo global. La baja externa, desde modo explícito de laboratorio, revoca avisos opcionales de ambos workers. [85](85-correo-supresion-baja.md).
