# 81 — Conversor de horario local del cronograma

Estado: laboratorio, sin cambiar autorización ni persistencia UTC.

El cronograma de propietario incorpora conversor local explícito: zona IANA, fecha 2000–2100, segundos, selección primera/última ocurrencia ante hora repetida y rechazo de horas inexistentes. Enumeración de offsets de minuto en ±14h y verificación de campos mediante Intl/ICU, sin usar la zona implícita del servidor. Carga UTC existente con roundtrip, aplica ambos campos sólo si el intervalo es válido; no guarda hasta pulsar Guardar/Crear. Persiste UTC como antes: la zona elegida no queda guardada ni se reinterpreta automáticamente. No cambia esquema, router, autorización, ni el ICS. Depende de datos IANA del navegador; no certifica reglas futuras ni offsets históricos subminuto.

## Uso

En una actividad existente o nueva, abrir Convertir horario local. Seleccionar zona IANA (sugerencias del navegador, por defecto la zona del dispositivo o UTC). Cargar campos UTC en zona local recupera la representación de las dos fechas, incluyendo elección de primera/última ocurrencia si corresponde. Cambiar la zona reinterpreta las horas locales visibles. Aplicar horario local a UTC valida ambas fechas y reemplaza los dos campos UTC juntos; un error no reemplaza ninguno. Guardar/Crear sigue siendo la única mutación del servidor. No se almacenan campos adicionales ni se transmite la zona.

## Límites

Años 2000–2100 para conversión local, fechas gregorianas, precisión de segundos, offsets modernos de minuto entre -14h y +14h; el contrato UTC existente no cambia. El navegador aporta sus reglas de zona. Una hora inexistente se rechaza; una hora repetida exige una elección explícita si el usuario no cargó un instante UTC ya inequívoco. No inferir zona del evento ni prometer persistencia de zona o reglas futuras. Para casos fuera del intervalo, usar los campos UTC existentes.

## Evidencia

30 aserciones V8 con Intl real: Argentina, UTC, Nepal, extremos de zona, DST gaps/folds, Lord Howe, orden de intervalo, formatos, zonas inválidas y roundtrip. JavaScript completo compilado. Regresión HTTP/browser ampliada, no ejecutada. Aceptación PHP 8.5/MariaDB y navegadores objetivo pendiente.

`python3 tests/organizer_timezone.py` y `python3 tests/organizer_http.py` en el runner integral. DT-059/042 siguen abiertos: persistencia de zona/fecha de evento, cambios de reglas, flujo de invitados, compatibilidad de calendario y aceptación real.

## Fecha principal estructurada: contrato separado

El editor de fecha principal utiliza el conversor local para UTC, pero conserva también la zona IANA explícita en el borrador 018. Las actividades conservan su contrato anterior, sin nueva zona persistente. Guardar/limpiar fecha exige CAS y no modifica el diseño publicado. Ver [83](83-remember-persistencia.md).

## Fecha principal: conversión bidireccional y horas repetidas

La fecha principal tiene selectores independientes Inicio principal repetido y Fin principal repetido. Cargar fecha principal UTC en zona local recupera ambos extremos y folds; permite un intervalo que cruza el retroceso DST aunque la hora civil del fin sea anterior. Conversión de ambos extremos es atómica en el formulario; rechaza años UTC fuera de 2000–2100 antes de modificar campos, mantiene rango civil y orden de instantes. Guardar/limpiar siguen siendo las únicas mutaciones CAS. Actividades conservan conversor y contrato UTC anterior. 38/38 comprobaciones Intl V8 (8 nuevas), fuente y suite exactas; nuevo smoke Chromium de formulario preparado, sin aceptación SQL aún.
