# 50 — Fotografía y encuadre

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Versión 0.42.0. Los 12 pilotos reutilizan la misma foto local de portada en micrositio y tarjeta. Se puede ocultar exclusivamente en tarjeta, elegir marco automático por composición, arco, óvalo, rectangular o circular, ajuste recortar/completa y posición horizontal y vertical en cinco pasos por eje. Los cinco campos nuevos forman parte del estado local y exportación JSON existente; el historial de edición conserva estos valores. No se cambia el esquema de producción ni se implementa importación.

## Seguridad y alcance

Se reutiliza entrada local JPG/PNG/WebP de hasta 512 KiB y data URL; no se incorpora URL remota, SVG de usuario ni CSS arbitrario. La validación real de bytes, dimensiones, decodificación, metadatos, límites globales y almacenamiento seguro sigue pendiente. No se publica ni envía nada. Marcos automáticos y posiciones discretas son decisiones experimentales. No hay editor de recorte libre, rotación, fotografía curada ni exportación gráfica de tarjeta.

## Evidencia

Compilación sintáctica del script JS con Function aprobada sin ejecución del DOM. tests/studio_photo.py prepara 24 combinaciones (12 bases × 2 tamaños de vista), paridad de fuente, marco, encuadre, ajuste, visibilidad, undo y aislamiento. No se ejecutó Chromium ni PHP. Pendiente comprobar render, estilos calculados, contraste, fotos reales y textos extensos, accesibilidad y comparación con referencias. 50 bases, 12 pilotos, 38 pendientes, 0 aprobadas; gate artístico 27/30 sin criterio menor de 4 más revisión humana y gates técnicos. NO-GO.


## Actualización 0.43.0 — rueda cromática RGB
Por pedido del usuario se reemplaza el selector nativo por rueda cromática completa (tono/saturación) y plano bidimensional de saturación/luminosidad, estilo selector gráfico de diseño, sin sliders. Clic/arrastre aplica al completar gesto; teclado, RGB y HEX siguen disponibles; cancelación restaura valor aplicado. Se conservan los 30 recientes únicos y persistencia local, sin registrar movimientos intermedios. Componente común para fondo, texto, acento y tarjetas; futuro arte por capas pendiente. Se preserva fotografía/encuadre de 0.42.0. Pruebas de navegador ampliadas, no ejecutadas; sin nuevas aprobaciones ni despliegue. Ver 49. NO-GO.


## Actualización 0.44.0 — arte botánico editable
Herbario de amor incorpora dos ilustraciones vectoriales proporcionales compartidas por portada y tarjeta, con capas independientes de follaje, flores y destellos, seis campos nuevos de estado, rueda cromática RGB/HEX y 30 recientes. Minimalista sin atlas, intermedia seis ramas/dos flores, avanzada catorce ramas/ocho flores/32 destellos si están habilitados. Animaciones finitas y movimiento reducido. Se conserva fotografía/encuadre y tipografía. El SVG sigue siendo fijo y no permite editar cada pétalo ni posición. Sintaxis JS comprobada; prueba Chromium preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 36 variantes y cero aprobaciones. No desplegar. Ver 51.

## Actualización 0.45.0
Sin cambios funcionales en este módulo; nuevo arte vectorial en el Studio principal. Ver 52.

## Actualización 0.46.0
Sin cambios funcionales en este módulo; ampliación de arte del Studio principal. Ver 53.


## Actualización 0.47.0
Se preservan foto y encuadre; los objetos botánicos no cambian los datos de fotografía. Ver 54. Sin nueva prueba Chromium/PHP. NO-GO.

## Actualización 0.48.0
Sin cambios funcionales en este módulo; ampliación del inspector vectorial del Studio principal. Ver 55.


## Actualización 0.49.0
Sin cambio funcional en este subsistema; edición directa limitada al Studio local. Se mantienen bloqueantes y evidencias previas. Ver 56. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.50.0
Se conserva el comportamiento previo de este subsistema; los tiradores se limitan al modo de edición de Herbario. Ver 57. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.51.0
Se conserva el comportamiento previo; se amplía el modo de edición directa a las otras once láminas. Ver 58. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.52.0
Se conserva el comportamiento previo; guías limitadas a objetos vectoriales, sin ajuste a texto o fotografía. Ver 59. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.53.0
Se conserva el comportamiento anterior; los controles de desplazamiento sólo operan en el modo de edición directa. Ver 60. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.54.0
Se conserva comportamiento anterior; el nuevo panel sólo lista objetos vectoriales visibles y no modifica los demás controles. Ver 61. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.55.0
Se conserva el comportamiento previo; grupos y bloqueo geométrico sólo afectan el editor de objetos vectoriales. Ver 62. Sin nueva prueba Chromium/PHP. NO-GO.


## Actualización 0.56.0
Se conserva el comportamiento previo; arrastre conjunto limitado a objetos vectoriales visibles y desbloqueados. Ver 63. Sin nueva prueba Chromium/PHP. NO-GO.


## Estado transversal 0.58.0
Duplicación y eliminación experimental de copias de ornamentos; ver [64](64-duplicacion-objetos.md) y [65](65-eliminacion-copias.md). Sin cambios en este contrato ni nueva validación de producción. NO-GO.


## Estado transversal 0.62.0
Studio experimental: transformaciones, distribución de pivotes, imán grupal y runner; ver 66–69. Sin cambios en el contrato de este documento; QA integral, 38 bases, aprobación artística y gates de lanzamiento pendientes. NO-GO.


## Estado del organizador — v0.62.0 (QA)
RSVP, cronograma y wishlist: núcleos PHP aislados, 49 comprobaciones aprobadas con PHP 8.4.24 y blobs cotejados. Ver [31-panel-organizador.md](31-panel-organizador.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No se modifica el contrato de este documento ni se habilita publicación, persistencia, autorización o correo. Gates pendientes; NO-GO.


## Estado vigente del organizador — v0.62.0
Autorización de propietario y composición interna del dashboard; 120 comprobaciones PHP aisladas aprobadas. Consultar el estado vigente y sus límites en [31-panel-organizador.md](31-panel-organizador.md), [10-qa-operaciones.md](10-qa-operaciones.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). Los contratos de este documento se conservan. No se habilitan rutas, DB ni SMTP. NO-GO.


## Requisito transversal vigente — PHP 8.5
PHP 8.5.x de 64 bits es obligatorio en desarrollo, QA y producción. Runner y preflight lo exigen; 10 pruebas de política aprobadas en PHP 8.4.24, evidencia histórica, no certificación 8.5. Ver [10-qa-operaciones.md](10-qa-operaciones.md), [14-hostinger.md](14-hostinger.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No cambia el contrato funcional ni acredita despliegue. NO-GO.


## Ingesta PNG acotada para Studio

StudioPng valida PNG RGB/RGBA estático de 8 bits, sin entrelazado, dimensiones máximas 2048 y 1.048.576 píxeles, 512 KiB comprimidos, CRC y longitud de cada chunk, flujo zlib completo sin cola, tamaño descomprimido y filtros. Normaliza a IHDR/IDAT/IEND y elimina chunks auxiliares; no admite animación ni transparencia por color tRNS. No depende de GD. 25 comprobaciones PHP 8.4.24 E_ALL aprobadas y lint del componente; SHA de blob local 93182e818add87ff0d85bf35fd46f295e1cc3513. Aún no conectado al guardado en este commit; aceptación de integración, navegador, cuotas, 8.5 y SQL siguen abiertas. Entrada pública 503 intacta.


## Fotografías persistidas y publicadas (laboratorio)

Studio convierte una copia de las fotos locales a PNG RGB/RGBA mediante canvas, limita resolución y tamaño y conserva la edición original. El servidor normaliza PNG al guardar, elimina metadatos, valida hasta 4.194.304 píxeles agregados y 2 MiB de JSON; la lectura revalida el formato canónico sin recomprimir. El modelo invitado incluye media únicamente desde la revisión publicada y autorizada, no desde el borrador, con encuadre de portada y fotos de secciones. CSP permite sólo data: para imágenes del editor y vista invitado. JPEG/WebP se convierten en el editor; el API no acepta directamente esos formatos, ni animación, URLs o SVG aportado. La apariencia de color/resolución puede cambiar; no hay galería externa ni almacenamiento independiente. Las 25 pruebas PHP del codec previo fueron ejecutadas; casos PHP de integración preparados sin ejecutar. Regresión V8 21 checks Studio y 1056 renderer sin fotos aprobados, no prueban la conversión real con canvas ni el render con fotos. Pendientes pruebas integrales, carga, retención, cuarentena, 8.5/SQL y aceptación artística. DT-010/032/041 abiertas. Sin activación pública.


### Evidencia adicional del flujo de fotografías

Chromium real aislado: 12 comprobaciones de conversión JPEG/WebP/PNG con canvas, copia no destructiva, límites y decodificación del resultado. Tres PNG de ese navegador normalizados y revalidados por PHP 8.4.24; se cotejaron longitud y huella FNV-1a de las funciones copiadas con el remoto, y SHA Git del codec. Renderer V8: 1067 comprobaciones, incluidas 11 nuevas de media, encuadre, ocultación de foto en tarjeta y rechazo de formatos/URLs/shape no admitidos, con DOM doble. La regresión detectó y corrigió la ausencia de invitationPhoto en el generador. Test de conversión incorporado al runner integral; regresión PHP de router historial preparada, sin ejecutar. No equivale a integración SQL/HTTP real, carga, aprobación artística ni aceptación PHP 8.5. Sin cierre de DT.
