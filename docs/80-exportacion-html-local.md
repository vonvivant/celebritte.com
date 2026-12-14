# 80 — Exportación local de tarjeta y micrositio

Estado: laboratorio, no publicación. DT-010/041 abiertos.

## Uso

Elegir tarjeta o micrositio y pulsar Descargar HTML de la vista. Se genera un archivo HTML local con extensión -tarjeta.html o -invitacion.html; abrirlo en un navegador e imprimir si se desea. Los textos y fotografías permanecen en el archivo, sin cifrado. No utilizar como mecanismo de acceso a una invitación privada. No envía ni registra RSVP o deseos. La exportación JSON sigue siendo el formato editable; HTML no es importable.

Exportación local de la vista actual (tarjeta o micrositio) como HTML autónomo, desde el Studio. Conserva textos, colores, ilustraciones SVG, transformaciones y fotos locales; elimina botones, guías, IDs y metadatos de edición, fuerza movimiento desactivado, verifica el esquema y decodifica imágenes, rechaza cambios de revisión/modo durante la validación. CSP sin scripts ni red, lista positiva de elementos/atributos, CSS fijo, hasta 16 MiB; impresión desde navegador (sin formato físico certificado). No publica, no concede acceso, no ejecuta RSVP, no incluye QR ni enlaces activos; fuentes de biblioteca no embebidas, posible fallback, tamaños tipográficos explícitos se conservan desde el preview. JSON compacto ahora valida esquema y límite de 13 MiB antes de descargar.

## Implementación y seguridad

Clona la vista renderizada una vez verificado el proyecto y cancelados los gestos no comprometidos. No muta el estado, historial ni persistencia. Quita controles, overlays, guías y clases de selección; conserva únicamente data-type para estilos de sección. Rechaza etiquetas/atributos fuera de lista, valores de atributos activos y fotos externas. Usa exclusivamente CSS inline de autor y un bloque de impresión fijo, no CSS suministrado por el usuario. Construye documento mediante DOM e importa nodos; no concatena texto de usuario como HTML. Meta CSP prohíbe scripts, conexiones, formularios, objetos, frames, fuentes externas y recursos no expresamente admitidos. No se incrustan fuentes con licencias pendientes. No garantiza que un destinatario no copie contenido o cambie manualmente el archivo.

## QA

32 aserciones V8 del límite de contenido con DOM simulado, inventario de atributos de 2.435 nodos SVG de las 24 láminas, 25 aserciones Chromium sobre fragmento exacto (hash Git e147d3f8d84014653901b77b32f98d6fa0e8aec7), DOM/validador de foto/CSS sintéticos: texto literal, foto PNG, transformación, exclusión de controles, CSP, 320/1100 px, impresión CSS. JS completo compilado. Suite integral card/site para las 25 bases preparada, no ejecutada.

`python3 tests/studio_static_export_logic.py` y `python3 tests/studio_static_export.py`. Gates restantes: todas las plantillas/densidades con fotos reales, descarga real, compatibilidad navegadores, tipografías y responsive, impresión nominal/bleed, raster/PDF y QR, vínculo público/privado con autorización. Producción NO-GO.

Ampliación del catálogo a 29: los atributos de 28 láminas fueron revalidados contra la lista positiva del exportador. La suite integral recorre el selector dinámico; todavía no ejecutada.


## Incremento: cuatro nuevas composiciones

Jardín secreto (21 wrappers), Opalina (25), Huellas gigantes (25) y Trazo futuro (32): 103 objetos raíz SVG originales, paletas, composiciones y movimiento propios; edición de objetos y vistas compartidas tarjeta/micrositio. 33 pilotos, 17 por implementar, cero aprobados. Fragmento exacto e8d608f49c38cc90801d3dcfc36aa0f9b84cd578: ocho comprobaciones geométricas Chromium aislado 320/1100 px, tras corregir ancho de selección de trazos verticales. JS completo compilado en V8, 33739 aserciones de factory con DOM simulado, 730 wrappers vectoriales recontados, 3337 nodos comprobados contra la lista de atributos de exportación; 96 aserciones de importación. QA integral del Studio y gate artístico 27/30 pendientes; no son aprobaciones comerciales.


## Incremento: cinco nuevas composiciones

La casa de las rosas (20 wrappers), Ballet de nubes (21 wrappers), Tren de caramelo (31 wrappers), Nido de lino (25 wrappers), Pan y espiga (28 wrappers): 125 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 38 pilotos, 12 por implementar, cero aprobados. JS completo compilado; 40673 aserciones de factory en V8 con DOM simulado, 855 wrappers recontados en 37 láminas, 4029 nodos validados contra atributos de exportación y 106 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas cinco bases; aceptación artística y QA integral pendientes.


## Incremento: hito 50 bases piloto

Sueños de tinta (28 wrappers), Satín eléctrico (29 wrappers), Aurora real (25 wrappers), Cuento de liebres (22 wrappers), Pequeño sol (27 wrappers), Capilla de lino (26 wrappers), Jardín de fe (25 wrappers), Dos anillos (18 wrappers), Última página (28 wrappers), Materia (21 wrappers), Solsticio (23 wrappers), Máscara de Venecia (25 wrappers): 297 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 50 pilotos codificados, 0 por implementar como base, cero aprobados comercialmente. JS completo compilado; 52675 aserciones de factory en V8 con DOM simulado, 1152 wrappers recontados en 49 láminas, 5299 nodos validados contra atributos de exportación y 130 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas doce bases; aceptación artística y QA integral pendientes. Los tres niveles son perfiles de las bases, no 150 plantillas aprobadas.


## Incremento: transformación grupal directa

Tiradores grupales: cuadrado escala uniforme y círculo gira la selección de dos o más objetos desbloqueados dentro de un único SVG. Pivotes locales congelados, Shift cuantiza a 15°, límites atómicos, borrador inválido restaura todos; un gesto válido produce una entrada de historial, cancelación no escribe. Atlas derecho usa matriz local; selección entre atlas conserva botones/arrastre sin tirador común. El exportador HTML elimina los controles. 13 comprobaciones de aritmética ejecutadas en V8 sobre funciones exactas y compilación JS completa; aceptación de interacción Chromium pendiente. DT-013/014/041 siguen abiertas.

## Distinción de la vista artística publicada

El HTML local autónomo sigue siendo una copia privada sin QR, scripts ni enlaces activos. Las nuevas vistas artwork/artwork-print son respuestas de laboratorio de una publicación PUBLIC autorizada, con renderer compartido, CSP sin red y enlace/QR canónicos. La postal puede abrir la vista de impresión si cabe; no es el exportador local ni un PDF certificado. [86](86-tarjetas-arte-publicado.md).

## Exportador de operador distinto del HTML local

scripts/artwork-export.py convierte una respuesta artística pública del release exacto a PDF, PNG o JPG sin red, y admite tarjeta privada digital sólo con --private-guest y proyección exacta. No acepta HTML descargado del Studio ni fuentes desconocidas. La opción no sustituye autorización; las rutas HTTP revalidan después del render. Mantener el HTML del Studio como función independiente. Los PDF de laboratorio incluyen el enlace canónico; el raster digital requiere compartir el enlace por separado. [87](87-exportacion-arte-y-tarjeta-privada.md).
