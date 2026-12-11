# 72 — Worker de notificaciones al organizador

Estado: orquestación funcional con dobles; no envío activo. DT-058 sigue abierto.

## Contrato

- OrganizerOutboxStore: claim confirmado, eligible, complete con fencing y quarantineExpired. PdoOrganizerOutbox implementa el contrato de la tabla borrador 002; no se altera DDL.
- OrganizerRecipientResolver: debe resolver destino actual verificado y consentimiento/supresión para el propietario y ámbito exactos; null deniega. No usar dirección de invitado ni de la intención. Implementación persistente pendiente.
- OrganizerMailTransport: contrato explícito; accepted significa aceptación por el servidor de correo, no entrega final. transient_failure exige evidencia de no aceptación; permanent_failure es rechazo definitivo conocido; uncertain ante cualquier aceptación incierta. Excepción del transporte o resultado fuera del contrato se convierte en uncertain. No hay transporte SMTP implementado ni cron habilitado.

run(limit=20), rango 1–100, procesa lote acotado; cuarentena de leases expirados antes de reclamar. Reconstruye clave de deduplicación, valida IDs y fence, chequea elegibilidad, resuelve destino y consentimiento, valida correo ASCII y revalida elegibilidad antes de enviar. Falla previa al transporte reintenta según política; supresión o dirección inválida no envían. Si completion no se confirma o devuelve false, aborta el lote sin repetir el envío. Un proceso muerto puede dejar lease que se debe poner en cuarentena, no reintentar a ciegas. Métricas devueltas son contadores, no PII; accepted no equivale a recepción en bandeja.

Los mensajes de texto plano ES/EN/PT cubren RSVP confirmado/cambiado, mensaje y deseo. No contienen identificadores, texto de invitado, nombre, token ni URL privada; sólo enlazan al dominio canónico. No se implementa aún MIME/SMTP ni verificación de entrega.

## Límites y aceptación

El resolver y transporte deben operar bajo presupuesto temporal inferior a lease y validar identidad/consentimiento en el último punto posible. Entre el último eligible y el efecto externo persiste una carrera inevitable; no se garantiza atomicidad DB/SMTP ni exactly-once. Faltan DB real, preferencias, revocación concurrente, timeout/clock, credenciales privadas, SMTP/TLS, cron, cuota, supervisión, tratamiento de ambigüedad y alertas. No arrancar desde HTTP ni montar rutas. No confundir esta interfaz con consentimiento persistente.

## Evidencia

81 comprobaciones locales con dobles PHP 8.4.24; sintaxis de los dos archivos nuevos y coincidencia de blobs. Se verifican los 12 pares idioma/tipo, orden de operaciones, destino inválido, supresión, revalidación negativa, outcomes, excepciones, pérdida de lease y límite. Suite incluida en scripts/test.sh. No aceptación PHP 8.5, MariaDB ni SMTP. Producción NO-GO.
