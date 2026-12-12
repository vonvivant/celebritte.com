# 78 — Autoguardado local del Studio

Estado: laboratorio, funcionalidad local opt-in. 21 comprobaciones de controlador y CAS ejecutadas en V8 con IndexedDB serializado simulado; JavaScript completo compilado. Prueba multi-pestaña con IndexedDB real preparada, no ejecutada. Sin persistencia servidor ni certificación comercial.

## Uso

Activar el autoguardado desde el panel. La ranura automática es independiente de Guardar/recuperar copia manual. Al abrir una pestaña siempre está desactivado. Si existe una copia automática de otra sesión, recuperarla o eliminarla explícitamente antes de habilitar. Recuperar utiliza el importador v1 con undo; borrar no modifica la edición abierta. Cambiar/restablecer plantilla o iniciar importación desactiva el autoguardado. No restaura ni guarda en segundo plano con página cerrada.

Autoguardado local voluntario, desactivado al abrir, ranura independiente de la copia manual, debounce 1,5 s después de edición/undo/redo, validación de esquema y fotos, confirmación de transacción, CAS por token, tombstone al eliminar y detención ante conflicto. No restaura automáticamente; exige recuperar/eliminar una copia de otra sesión antes de activar. Cambio/restablecimiento de plantilla e importación desactivan el autoguardado.

## Contrato de almacenamiento

DB existente celebritte.studio.recovery.v1, store drafts; clave autosave. Registro {token,raw}, token hexadecimal aleatorio de 128 bits y raw JSON v1 o null. Ausencia inicial equivale a token null. Lectura, comparación y put comparten una transacción readwrite; se informa éxito exclusivamente en oncomplete. Al eliminar se escribe tombstone con token nuevo para evitar ABA. Error, abort o conflicto detienen el proceso sin reintento automático. La copia manual conserva su comportamiento anterior y no tiene CAS.

El debounce espera 1,5 s; edición durante validación invalida el snapshot. Una transacción ya iniciada puede confirmar una copia anterior; el controlador programa la nueva revisión si sigue habilitado. No se promete durabilidad tras cierre brusco ni ejecución de temporizadores en pestañas suspendidas. La activación no persiste entre recargas. No hay múltiples proyectos, merge, sincronización, cifrado ni seguridad frente a código con acceso al mismo origen. El usuario puede exportar JSON independientemente.

## QA

`python3 tests/studio_autosave.py` ejecuta casos con adaptador simulado; `python3 tests/studio_autosave_browser.py` requiere Playwright, Chromium y HTTP loopback para probar dos páginas, conflictos reales, recarga y aislamiento de copia manual. Gate pendiente: aceptación IndexedDB real, suspensión/recarga/cierre, cuota y dispositivos objetivo. DT-010/041 abiertos.

Historial undo/redo: máximo 16 estados y presupuesto estimado de 32 MiB de payload UTF-16 serializado por pila (hasta 64 MiB entre ambas; no es límite de heap). Cada snapshot se clona y su tamaño se cachea mientras permanece inmutable. Se descartan los más antiguos; un estado individual que excede el presupuesto vacía la pila destino para no conservar una secuencia discontinua. Al restaurar se invalida el tamaño cacheado. No afecta la copia manual ni el autoguardado. 12 comprobaciones V8 de límites, evicción, independencia y undo/redo; JS completo compilado. Integración de navegador pendiente. Ver [73](73-importacion-studio.md).
