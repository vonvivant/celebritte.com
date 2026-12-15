# 82 — Remember: cálculo y previsualización privada

Estado: previsualización privada de laboratorio, no envío ni persistencia desde esta ruta. Activar sólo mediante el argumento rememberPreview de OrganizerBootstrap::assemble; producción y valor por defecto false. El índice público permanece bloqueado.

## Contrato

GET /organizer/{workspace}/{event} incluye rememberCsrf cuando habilitado. POST /organizer/{workspace}/{event}/remember-preview, cuerpo application/x-www-form-urlencoded hasta 2048 bytes. Campos comunes: csrf, mode, zone, fold, quietStart, quietEnd. mode=absolute requiere local (AAAA-MM-DDTHH:MM:SS), frequency (once/daily/weekly/monthly/yearly), interval, count. mode=relative requiere anchorId (actividad de snapshot autorizado o event, fecha principal privada con su zona guardada), offset firmado y unit (days/hours). Horario silencioso: ambos campos vacíos o HH:MM distintos. fold=reject/earlier/later. Rechazar campos faltantes, duplicados, extras, destinatarios y anclas ajenas. Máximo 366 ocurrencias, intervalo por frecuencia, año civil y UTC resuelto 2000–2100, relativo ±366 días/±8784 horas. POST/origen/cookie/CSRF/cuota y nueva autorización de dashboard obligatorios.

Respuesta 200: previewOnly=true, zone, occurrences: ordinal, local, utc (o null), status (planned, quiet-hours, invalid-month-day, nonexistent, ambiguous). No-store, noindex. Errores sin payload: 400 inválido, 403 sesión/CSRF/origen, 404 deshabilitado/ámbito/ancla, 405 método, 411/413 longitud, 415 MIME, 429 cuota, 503 fallo. UI usa texto, no HTML de respuesta; no guarda datos en browser storage, limpia privados ante denegación.

## Semántica temporal

Recurrencia civil preserva hora local en zona IANA, no usa desplazamiento fijo. Mes sin día solicitado se omite (no se ajusta al último día). DST: omitir hora inexistente; para repetida elegir explícitamente primera/última u omitir. Días relativos conservan hora civil, horas relativas son transcurridas; ancla offset cero conserva instante original. Quiet hours incluyen inicio y excluyen fin, admiten cruce de medianoche; no posponen. Count incluye ocurrencias omitidas. Fecha principal de evento no se deduce de texto del Studio.

## Evidencia y pendientes

76 checks de cálculo, 27 router focalizado con dobles, 11 UI V8 con dobles; ver [10](10-qa-operaciones.md). No se ejecutó DB/navegador completo. La evidencia anterior es histórica. Antes de envío: contactos y consentimiento por audiencia, baja y supresión, revalidación/cancelación, worker y SMTP, timezone data operativa y pruebas end-to-end. Fecha principal, reglas, consentimiento de propietario y dedupe materializado cuentan con implementación de laboratorio separada. La previsualización no constituye una orden de envío.

## Estado actualizado

La previsualización sigue siendo de sólo lectura y no autoriza entrega. anchorId=event resuelve inicio de fecha principal privada actual, exige la misma zona guardada; las anclas de actividad conservan autorización de snapshot. Fecha y reglas ahora pueden guardarse mediante rutas distintas de contenido; consentimiento y materialización se mantienen independientes. Ver [83](83-remember-persistencia.md).

## Límites del ledger UTC

El planificador valida tanto el año civil como el año UTC resuelto (2000–2100, inclusive), antes de aplicar horas silenciosas. Un cruce fuera del rango se rechaza; no se desplaza ni se materializa. Las reglas absolutas antiguas fuera del rango deben corregirse o archivarse antes del barrido; las relativas con ancla fuera de rango se bloquean según el contrato del materializador.

## Rango UTC y reparación

La excepción tipada distingue un instante fuera de 2000–2100 de una regla malformada. Preview y creación conservan validación estricta; la comprobación de compatibilidad sólo valida recurrencia anterior sin retornar instantes. No habilita nuevas reglas fuera de rango ni SMTP. 17 checks locales de límites, incluido el caso de que la recurrencia contenga también un año civil inválido. [83](83-remember-persistencia.md).
