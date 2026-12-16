# 72 — Worker de notificaciones al organizador

## 2026-12-16 — actualización de contrato

La cola de identidad 029 es independiente de organizer/Remember: TTL del código, AAD ligado a usuario/purpose/email/locale, lease 120 s, tres intentos máximo, 60/300 s para fallo transitorio conocido, AMBIGUOUS sin reenvío automático. Terminales eliminan sobre. La cuota de claim precede a lease y el worker no puede mutar identidad_tokens. No se promete exactly-once SMTP. Ver [91](91-entrega-identidad.md).

Estado: orquestación funcional con dobles; no envío activo. DT-058 sigue abierto.

## Contrato

- OrganizerOutboxStore: claim confirmado, eligible, complete con fencing y quarantineExpired. PdoOrganizerOutbox implementa el contrato de la tabla borrador 002; no se altera DDL.
- OrganizerRecipientResolver: debe resolver destino actual verificado y consentimiento/supresión para el propietario y ámbito exactos; null deniega. No usar dirección de invitado ni de la intención. Adaptador PDO de borrador 003 disponible; el contrato recibe lease completo (generation/attempt incluidos).
- OrganizerMailTransport: contrato explícito; accepted significa aceptación por el servidor de correo, no entrega final. transient_failure exige evidencia de no aceptación; permanent_failure es rechazo definitivo conocido; uncertain ante cualquier aceptación incierta. Excepción del transporte o resultado fuera del contrato se convierte en uncertain. Existe un adaptador de TLS implícito probado en loopback; ensamblaje CLI disponible, sin credenciales reales ni cron.

run(limit=20), rango 1–100, procesa lote acotado; cuarentena de leases expirados antes de reclamar. Reconstruye clave de deduplicación, valida IDs y fence, chequea elegibilidad dos veces y resuelve destino, consentimiento y fence antes de la comprobación de supresión y el transporte. Falla previa al transporte reintenta según política; supresión o dirección inválida no envían. Si completion no se confirma o devuelve false, aborta el lote sin repetir el envío. Un proceso muerto puede dejar lease que se debe poner en cuarentena, no reintentar a ciegas. Métricas devueltas son contadores, no PII; accepted no equivale a recepción en bandeja.

Los mensajes de texto plano ES/EN/PT cubren RSVP confirmado/cambiado, mensaje y deseo. Los mensajes base no contienen identificadores, texto de invitado, nombre, token ni URL privada; sólo enlazan al dominio canónico. MIME/SMTP de TLS implícito implementados; falta verificación de entrega real.

## Límites y aceptación

El resolver y transporte deben operar bajo presupuesto temporal inferior a lease y validar identidad/consentimiento en el último punto posible. Entre la última resolución y el efecto externo persiste una carrera inevitable; no se garantiza atomicidad DB/SMTP ni exactly-once. Faltan DB real y aceptación de preferencias, revocación concurrente, presupuesto temporal extremo a extremo, credenciales/proveedor reales, cron, aceptación de cuota, supervisión, tratamiento de ambigüedad y alertas. No arrancar desde HTTP ni montar rutas. La implementación persistente es opcional hasta aceptar 003.

## Evidencia

Evidencia histórica: 81 comprobaciones locales con dobles PHP 8.4.24; sintaxis de los dos archivos nuevos y coincidencia de blobs. Se verifican los 12 pares idioma/tipo, orden de operaciones, destino inválido, supresión, revalidación negativa, outcomes, excepciones, pérdida de lease y límite. Suite incluida en scripts/test.sh. No aceptación PHP 8.5, MariaDB ni SMTP. Producción NO-GO.


## Transporte de laboratorio

Transporte SMTP de TLS implícito (TLS 1.2/1.3, verificación de CA y hostname, AUTH PLAIN sólo dentro de TLS, MIME UTF-8/base64, tiempo acotado de I/O y clasificación de resultado final DATA). 55 comprobaciones ejecutadas en PHP 8.4.24 y servidor TLS sintético loopback; blobs exactos cotejados. No SMTP externo, no credenciales reales, no resolver persistente ni cron. El timeout de DNS del sistema puede exceder el plazo interno; no garantiza exactly-once. No habilitar envío. Un código 250 tras DATA significa aceptación del servidor, no llegada al buzón. Sólo una negativa explícita 4xx/5xx después de DATA permite clasificar fracaso; interrupción o respuesta incoherente queda ambigua. Se restringen buzones a un subconjunto ASCII sin quoting, no SMTPUTF8; no STARTTLS ni fallback. La CA opcional debe ser una raíz confiable elegida por el operador. El adaptador no obtiene configuración de HTTP. Credenciales y contenido no deben aparecer en logs.


## Consentimiento persistente

Ver [74](74-consentimiento-avisos.md). 35 comprobaciones de consentimiento y resolución con PDO simulado; 93 del worker actualizado y 55 del transporte TLS (reejecutadas) en PHP 8.4.24. Blobs de esas suites cotejados, sintaxis JS del panel compilada. Regresiones de router/read store/dashboard y laboratorio MariaDB ampliadas, no ejecutadas. Sin aceptación PHP 8.5, motor, concurrencia, SMTP externo o cron.


CLI y cuota global durable: [75](75-worker-cli.md).

## Worker Remember — categoría y almacén distintos

OrganizerOutboxWorker exige rememberOnly=true para remember.due y lo rechaza en modo ordinario. PdoRememberDelivery usa cola 022, no organizer_outbox, y revalida consentimiento específico/entitlement/ocurrencia antes de SMTP. Lease 120 s, margen 50 s; retry conocido sólo dentro de ventana y cuarentena incierta. Un mismo directorio privado de worker comparte lock y cuotas entre categorías. Barrido 023 no equivale a cron instalado. [84](84-remember-entrega.md).

## Incremento — supresión transversal y enlace de baja

Los CLI de entrega requieren 024, usan SuppressedOrganizerRecipient y activan predicado de corte de backlog en el resolver. El transporte decorado de laboratorio puede devolver suppressed sólo antes de SMTP; el worker conserva incertidumbre después de invocar transporte real. El mensaje base no lleva tokens; modo explícito con enlace agrega capacidad de baja de 025, no credencial de cuenta. [85](85-correo-supresion-baja.md).

## Recuperación de copia antigua

Un outbox restaurado puede anteceder a una aceptación SMTP o una baja posterior al snapshot. La cuarentena de acceso de 49584228054 conserva intenciones y supresión sin reenviar ni reescribir estados comerciales; no es un bloqueo técnico global de arranque de workers. Mantenerlos deshabilitados operativamente, comparar registros de entrega y supresión actuales, resolver incertidumbres y autorizar un procedimiento de conciliación antes de ejecutar cualquier lote. No considerar un lease vencido o estado PENDING restaurado prueba de no entrega.

## Ejecución persistente restringida — 2026-12-15

49600333800: 54 aserciones SQL de worker con cuenta limitada y transporte sintético. Se ejecuta claim/eligible/resolve/complete real: aceptación, PENDING con backoff, AMBIGUOUS sin reenvío, cuarentena de lease vencido, SUPPRESSED sin transporte. Emisor separado de enlaces de baja, digest/TTL 90 días y supresión previa al transporte. La cuenta no cambia consentimiento, destinatario, preferencias ni cuerpo de inbox. No SMTP real ni certificación de entrega; no autoriza cron ni recuperación de efectos externos.
