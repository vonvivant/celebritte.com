# 73 — Importación local de proyectos Studio (v1)

Estado: código funcional de laboratorio. Sin aceptación comercial, API ni persistencia.

## Uso

1. Editar cualquier piloto y seleccionar Exportar JSON. Conservar el archivo en un sitio privado.
2. Seleccionar Importar JSON y elegir el archivo. Sólo se admite el esquema v1 actual: no se migran versiones previas ni documentos arbitrarios.
3. Si pasa todas las comprobaciones, se restaura el diseño y se puede deshacer para recuperar la edición anterior. Un archivo inválido no reemplaza el proyecto. La lectura se invalida si se edita o se inicia otra importación antes de terminar.

La selección temporal, modo tarjeta y gestos no forman parte del documento. El contador de bloques avanza más allá de los IDs importados. Las fuentes del catálogo no instaladas usan fallback local; su apariencia puede diferir. Cambiar de plantilla mediante el selector conserva el comportamiento anterior (descarta la edición); guardar/exportar antes. El JSON no tiene cifrado, puede incluir fotos y textos privados.

## Contrato y límites

- Objeto plano con campos conocidos, versión 1, identidad/nombre/familia de catálogo y estilos permitidos. Colores HEX, tipografía y opciones enumeradas; texto literal, nunca HTML/JS/CSS ejecutable.
- Hasta 16 bloques con IDs únicos y tipos conocidos; posición, opacidad, escala, giro y orden acotados. Copias referencian originales autorizados; máximo 54 por estilo. Grupos disjuntos de dos o más referencias conocidas, máximo 27. Locks y overrides no huérfanos; no se crea SVG arbitrario.
- Hasta 13 MiB por archivo JSON UTF-8. PNG/JPEG/WebP estáticos embebidos como data URL Base64 canónica, 512 KiB por imagen, lado máximo 4096 px, 16 MP por imagen y 32 MP por proyecto. Se cotejan cabeceras y dimensiones con la decodificación del navegador. El selector de foto aplica los mismos límites. No se solicita ninguna URL externa desde el importador. Los formatos anteriores con fotos incompatibles pueden ser rechazados.
- Validación previa al reemplazo, historial de hasta 16 estados por pila sujeto al presupuesto de payload, revisión local/ticket para no aplicar lecturas viejas, rollback de estado si falla el render. La importación por sí sola no es autosave, merge ni CAS distribuido; no se garantiza recuperación tras cierre o fallo del proceso. No se sanitiza EXIF ni se recodifica la foto para producción; no es una barrera de seguridad de servidor.

## Evidencia

62 comprobaciones del esquema ejecutadas en V8 con factories reales y DOM simulado (16 round-trips base, capas y rechazos); 12 comprobaciones de imágenes y ocho de transacción asíncrona en Chromium aislado con adaptador simulado para la UI. JavaScript completo compilado. Regresión de navegador integral preparada, no ejecutada. No aceptación del esquema de servidor ni persistencia.

Ejecutar lógica con `python3 tests/studio_import.py`, navegador aislado con `python3 tests/studio_import_isolated.py` (Pillow y Playwright) e integración con `python3 tests/studio_import_browser.py`. Runner `bash scripts/test-studio.sh --browser`. Usar Chrome/Chromium local. Gates restantes en [70](70-estado-vigente.md); deuda [12](12-deuda-tecnica.md).

## Duplicación de bloques

Duplicar una sección ahora revalida el presupuesto agregado de imágenes antes de modificar historial, IDs o estado. Ocho casos en V8 con cabeceras PNG sintéticas (límite, referencia extraña, sección sin imagen, datos inválidos y ausencia de mutación). Regresión Chromium con PNG reales preparada, no ejecutada en esta intervención.

## Copia de recuperación local

Copia de recuperación local explícita de una sola ranura mediante IndexedDB, con guardar/reemplazar, recuperar y eliminar. La copia manual no es autoguardado; no tiene sincronización, cifrado ni recuperación automática; no se modifica edición al borrar. Revalida esquema y presupuesto de imágenes, espera confirmación de transacción y protege contra restauración obsoleta. 12 escenarios aislados en Chromium con IndexedDB/editor/importador simulados; JS completo compilado. Prueba integral con almacenamiento real preparada pero no ejecutada: navegación HTTP/file bloqueada en este entorno. No equivale a persistencia de servidor.

Un único registro por origen/navegador; guardar reemplaza la copia anterior y recuperar utiliza importación v1 con deshacer. No usar en dispositivos compartidos; eliminar al terminar. El navegador puede denegar almacenamiento o borrarlo, incluso en modo privado. Varias pestañas comparten la ranura (última escritura confirmada gana); no hay CAS entre pestañas. Exportación JSON sigue disponible. Ejecutar `python3 tests/studio_recovery_isolated.py` y `python3 tests/studio_recovery_browser.py`.


## Autoguardado separado

Autoguardado local voluntario, desactivado al abrir, ranura independiente de la copia manual, debounce 1,5 s después de edición/undo/redo, validación de esquema y fotos, confirmación de transacción, CAS por token, tombstone al eliminar y detención ante conflicto. No restaura automáticamente; exige recuperar/eliminar una copia de otra sesión antes de activar. Cambio/restablecimiento de plantilla e importación desactivan el autoguardado. [78](78-autoguardado-studio.md).


## Presupuesto de historial

Historial undo/redo: máximo 16 estados y presupuesto estimado de 32 MiB de payload UTF-16 serializado por pila (hasta 64 MiB entre ambas; no es límite de heap). Cada snapshot se clona y su tamaño se cachea mientras permanece inmutable. Se descartan los más antiguos; un estado individual que excede el presupuesto vacía la pila destino para no conservar una secuencia discontinua. Al restaurar se invalida el tamaño cacheado. No afecta la copia manual ni el autoguardado. 12 comprobaciones V8 de límites, evicción, independencia y undo/redo; JS completo compilado. Integración de navegador pendiente.

## Membresía de grupos

Grupos guardados: añadir/quitar selección de un grupo existente, sin robar miembros ajenos, truncar ni aplicar parcialmente; sólo objetos visibles y no bloqueados para las operaciones de membresía. Máximo 54 miembros al crear/ampliar y 27 grupos; al quedar menos de dos, se disuelve sin borrar objetos ni modificar locks. Un cambio de historial por operación, formato v1 sin cambios. Se conservan grupos grandes previamente importados, que pueden reducirse. 18 comprobaciones V8 del planificador; regresión browser ampliada, no ejecutada.

Exportación local de la vista actual (tarjeta o micrositio) como HTML autónomo, desde el Studio. Conserva textos, colores, ilustraciones SVG, transformaciones y fotos locales; elimina botones, guías, IDs y metadatos de edición, fuerza movimiento desactivado, verifica el esquema y decodifica imágenes, rechaza cambios de revisión/modo durante la validación. CSP sin scripts ni red, lista positiva de elementos/atributos, CSS fijo, hasta 16 MiB; impresión desde navegador (sin formato físico certificado). No publica, no concede acceso, no ejecuta RSVP, no incluye QR ni enlaces activos; fuentes de biblioteca no embebidas, posible fallback, tamaños tipográficos explícitos se conservan desde el preview. JSON compacto ahora valida esquema y límite de 13 MiB antes de descargar. [80](80-exportacion-html-local.md).


## Incremento: etiquetas de grupos y exportación limpia

Renombrado de grupos guardados desde el panel, por ID estable y sin alterar miembros ni transformaciones; botón/Enter, undo/redo mediante change, nombres de 1–48 unidades UTF-16, sin controles, bidi overrides o surrogates aislados. Importación v1 acepta nombres antiguos y personalizados, texto literal, sin HTML activo; se conservan grupos grandes importados previamente. Exportación HTML elimina tiradores grupales sin modificar DOM original. 143 comprobaciones de importación (50 bases), 34 de exportación estática simulada y compilación JS completa aprobadas en V8. Regresiones Chromium ampliadas, no ejecutadas; no cambiar estado de producción.


## Incremento: persistencia privada del Studio sin fotos

Persistencia privada Studio sin fotos: validador PHP v1 generado a partir de manifiesto real (50 diseños, 2.208 fuentes/identificadores tipográficos, 1.206 originales), normalización JSON y límites 2 MiB/140.000 tokens estructurales, referencias de objetos/copias/grupos/locks y límites UTF-16. PdoStudioDraftStore: dueño/sesión actuales, revisión inmutable SHA-256, puntero CAS separado de publicación, carga read-only revalidada, no-op de mismo contenido, máximo provisional 100 revisiones/64 MiB por evento sin borrado automático. 52 comprobaciones PHP 8.4.24 E_ALL con PDO simulado y dos proyectos reales de fixture; lint y hashes exactos. Manifiesto generado en V8 desde las factories; paridad PHP de 50 bases preparada en test-all, no ejecutada. Fotos, integración HTTP/editor, cuota global/retención, SQL real y aprobación artística pendientes. DT-010/014/032/041 abiertas.


## Incremento: proyección autorizada de revisión publicada

PdoPublishedEventReader obtiene derechos, revisión publicada, política y grant en una sola lectura repeatable-read/read-only; denegación no carga payload. Revalida SHA-256 y JSON canónico v1, proyecta sólo campos de render, bloques sin ID y arte del estilo activo (sin grupos, locks, arte de otros estilos o imágenes). No entrega borrador, credenciales, IDs de DB ni metadata privada. Texto sigue siendo literal y requiere escape contextual; no es renderer HTML ni ruta HTTP. 18 comprobaciones PHP 8.4.24 E_ALL con fixture Studio real y PDO simulado; lint y hashes cotejados. Pendientes HTML fiel a las 50 bases, transporte, SEO/media, QA real, derechos vigentes por request y no-store. DT-005/006/010/040 abiertas.


API owner de publicación, borrador y credenciales implementada; [contrato y evidencia](13-contrato-publicacion.md). Sin activación pública.


## Guardado directo del Studio privado

Ruta de laboratorio `/owner-studio-lab/{workspace}/{event}` con shell fijo, cookie owner presente y API de borrador existente que revalida sesión, workspace y evento. El piloto offline conserva connect-src none; únicamente el shell privado habilita same-origin y fotos locales data: para preview. Carga explícita, guardado sin fotografías de hasta 2 MiB, CSRF fresco, CAS decimal sin pérdida de precisión, sin publicación automática. Conflicto o respuesta incierta exige recargar; edición posterior a POST se conserva; no se habilita recuperación local en el shell autenticado para evitar mezcla de cuentas. En pagehide se elimina la vista y se invalida lectura; BFCache recarga. 13 comprobaciones V8 con DOM/API dobles aprobadas, compilación de ambos scripts y renderer invitado idéntico. Pruebas PHP de montaje ampliadas, aún sin ejecutar; pendiente navegador real, SQL/8.5, media y cuota/retención. DT-004/006/010/032/041 abiertas. Entrada pública 503 intacta.


## Historial y restauración de revisiones privadas

GET history devuelve hasta 100 revisiones del evento, sólo metadatos (ID, fecha UTC, bytes y marcas de borrador/publicación); POST restore exige CSRF de Studio, versión CAS y una revisión del mismo evento con hash y JSON canónico revalidados. Mueve únicamente el puntero de borrador, incrementa versión sin copiar payload y sin modificar publicación, permisos ni cuotas; no elimina revisiones. Integrado al Studio con consulta explícita, confirmación, edición local intacta y recarga obligatoria antes de guardar. 21 comprobaciones V8 (13 de transporte previas + 8 nuevas de historial) aprobadas con dobles; compilación JS y renderer invitado sin deriva. Cuatro casos PDO adicionales preparados no ejecutados. Sin migración, retención destructiva, navegador real, SQL/8.5 ni cierre de DT. Entrada pública bloqueada.


## Fotografías persistidas y publicadas (laboratorio)

Studio convierte una copia de las fotos locales a PNG RGB/RGBA mediante canvas, limita resolución y tamaño y conserva la edición original. El servidor normaliza PNG al guardar, elimina metadatos, valida hasta 4.194.304 píxeles agregados y 2 MiB de JSON; la lectura revalida el formato canónico sin recomprimir. El modelo invitado incluye media únicamente desde la revisión publicada y autorizada, no desde el borrador, con encuadre de portada y fotos de secciones. CSP permite sólo data: para imágenes del editor y vista invitado. JPEG/WebP se convierten en el editor; el API no acepta directamente esos formatos, ni animación, URLs o SVG aportado. La apariencia de color/resolución puede cambiar; no hay galería externa ni almacenamiento independiente. Las 25 pruebas PHP del codec previo fueron ejecutadas; casos PHP de integración preparados sin ejecutar. Regresión V8 21 checks Studio y 1056 renderer sin fotos aprobados, no prueban la conversión real con canvas ni el render con fotos. Pendientes pruebas integrales, carga, retención, cuarentena, 8.5/SQL y aceptación artística. DT-010/032/041 abiertas. Sin activación pública.
