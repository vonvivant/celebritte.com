# 75 — Worker CLI y control operativo de avisos

## 2026-12-16 — actualización de contrato

CLI de identidad: `scripts/identity-mail-worker.php --check-config DB_CONFIG KEY_DIR PRIVATE_SMTP_DIR WEB_ROOT` valida archivos, sin envío ni claim. El modo `--send-authorized-lab` sólo admite laboratorio y allowlist privada de destinatarios; exige auditoría exacta de cuenta, cuota persistida y SMTP explícito. No instalar cron, no utilizar direcciones de clientes ni credenciales reales sin autorización. Configuración, límites y recuperación en [91](91-entrega-identidad.md).

## 2026-12-16 — separación de servicios Remember

Las operaciones Remember mantienen CLI explícitos de laboratorio; el barrido exige `... MAX_EVENTS --activities-only|--with-main-date MATERIALIZER_DB_CONFIG SCAN_DB_CONFIG`, con la primera configuración SQL de entrega y las otras dos independientes. Los tres archivos se mantienen fuera de webroot y app root. El chequeo de configuración no abre SQL ni autoriza envío; la ejecución audita grants antes de tocar datos.

Estado: ensamblaje funcional preparado, sin activación ni cron. NO-GO.

## Configuración

Usar PHP 8.5.x 64 bits, PDO MySQL, OpenSSL, MariaDB local y cuenta dedicada. Requiere aceptación previa de 001/002/003/024, auditoría de grants y operador autorizado. El directorio privado debe ser canónico, 0700, separado de app y webroot en ambos sentidos, con ancestros/ACL confiables. Preaprovisionar archivos 0600, de un solo enlace y del mismo propietario:

- smtp.json: objeto JSON con campos exactos enabled (booleano), host (DNS), port (entero), sender, username, password, timeoutSeconds (1–45), batchLimit (1–20), perMinute (1–20), perQuarterHour (perMinute–120). Mantener enabled=false hasta aceptar. TLS implícito, CA del sistema, no fallback ni CA controlada por usuario. Elegir cuotas según proveedor.
- worker.lock: archivo vacío, estable, no reemplazar.
- quotas/ (0700): quota.lock vacío y quota.json inicial con {"last":0,"buckets":[]}. No reinicializar para saltar cuotas, ni compartir con otro namespace o aplicación.
- Configuración DB separada, fuera de app/webroot, según DatabaseConfig. Sin contraseñas en argumentos, código, commits ni logs.

## Comandos

```sh
php8.5 scripts/organizer-worker.php --check-config /ruta/privada/db.json /ruta/privada/worker /ruta/webroot
```

Sólo verifica forma y archivos, no DB/SMTP ni estado de cuotas. No modifica ni conecta. Exit 0: WORKER_CONFIG_OK. Para ejecución autorizada, una vez aceptados gates, la misma CLI acepta --send-authorized y exige enabled=true en configuración. No ejecutar en datos reales antes de aprobación. No hay cron instalado ni instrucciones de activación automática.

El proceso toma mutex no bloqueante en worker.lock; verifica DB seleccionada, MariaDB y presencia de columnas necesarias con SELECT LIMIT 0 (no sustituye auditor de schema). Ensambla store, resolver, transporte y cuota. Antes de cada claim se consume presupuesto global de ventanas fijas 60 y 900 segundos, con estado atómico en archivo. Cargar un presupuesto aunque no haya intención es conservador; denegar cuota no consume lease/attempt. Cuarentena de leases expirados es previa al lote y no envía. Devuelve contadores y quotaLimited; ningún ID, correo o contenido. Exit 1 resultado no confirmado; inspeccionar estado privado, no reenviar a ciegas. Exit 2 uso incorrecto.

## Privilegios candidatos, no GRANT ejecutado

SELECT de columnas de events, memberships, users (sólo id/email_key/email_verified_at/state), organizer_notification_consent, organizer_outbox; UPDATE de columnas state, attempts, lease_generation, available_at, lease_until del outbox. Sin DDL, acceso a hashes de contraseña, sesiones, contenido de invitados, billing ni otras tablas. Verificar grants efectivos en laboratorio antes de conectar a datos reales.

## Límites

Un único host y directorio compartido por los procesos del mismo worker; otro directorio o host elude el presupuesto. Ventanas fijas, no garantía sliding window; cuota y mutex dependen de reloj/FS/ACL confiables. El flag enabled se lee al iniciar; desactivar no cancela una entrega ya iniciada. Antes de cambiar archivos/credenciales detener procesos, confirmar que no hay batch activo; no reemplazar lock ni borrar estado de cuota. DNS y TLS pueden exceder presupuesto; falta timeout de proceso supervisado, alertas, conciliación de ambiguos, cron, pruebas de kill/corte de energía, grants y proveedor externo. No garantiza entrega exactly-once.

## Evidencia

51 comprobaciones PHP 8.4.24 de configuración, permisos/enlaces, exclusión mutua, redacción, cuota previa a claim y persistencia de presupuesto en archivos reales; blobs nuevos y dependencias FixedWindow/FileRateLimitStore cotejados. Lint de los tres PHP y rechazo CLI sin argumentos exit 2. No ejecución del worker contra DB o SMTP externo, ni aceptación 8.5. Suite `tests/smtp_worker_config.php` incorporada al runner estricto. DT-058 sigue abierto.

## CLI Remember

remember-delivery-lab.php admite --check-config, --enqueue-lab y --send-authorized-lab para un evento. remember-tick-lab.php admite --check-config, --plan-lab y --send-authorized-lab para hasta 20 eventos, cursor durable por merchant/environment, lock MariaDB y directorio privado compartido. Plan puede materializar, encolar y recuperar estados, no envía. Send de tick también planifica explícitamente; send de un evento no encola. No instalar en webroot ni automatizar antes de aceptación. Sintaxis y límites en [84](84-remember-entrega.md).

## Requisitos adicionales 024–025

Todo envío mediante CLI requiere 024 y verificación de schema previa; check-config sigue sin conectar. Modo --send-authorized-with-unsubscribe-lab sólo sobre DB desechable, requiere 025 y afirmación operativa de montaje verificado; no activar en producción. CLI separado de bloqueo/liberación/estado y emisión/purga de capacidad, sin direcciones en argumentos. Ver [85](85-correo-supresion-baja.md).

## Restauración y autorización de ejecución

Después de restore, no copiar automáticamente enabled=true, cuotas, locks o cron al entorno recuperado. Mantener disabled hasta reconciliar supresión, consentimiento, leases y aceptación previa de transporte con fuentes posteriores al snapshot. El fence de acceso de laboratorio no autoriza ni impide por sí solo arrancar esta CLI; preservar aislamiento operativo y credenciales separadas. 49584228054 valida restauración de datos y cuarentena sin enviar mensajes, no recuperación del servicio SMTP.

## Auditoría previa al lote — 2026-12-15

--send-authorized exige organizer_mail y --send-authorized-with-unsubscribe-lab exige organizer_mail_links. Antes de claim/transporte, verifica SHOW GRANTS exacto por columna, sesión, cuenta/rol y ausencia de delegación. Variante links añade sólo SELECT/INSERT de token_digest/email_digest/issued_at/expires_at de organizer_mail_unsubscribe_tokens, sin UPDATE/DELETE ni modificación de supresión. --check-config sigue sin DB ni envío. CI 49600333800: 54 SQL sobre adaptadores/worker y emisor, no CLI con SMTP real. Los permisos candidatos anteriores quedan acotados por SchemaSecurity::columnGrants. No activar cron ni usar cuenta migradora.
