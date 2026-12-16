# 43 — Studio piloto e inventario histórico

## 2026-12-16 — montaje privado común

CI 49891965034 / 153755065052 confirmó la navegación y el smoke de 50 diseños / 100 vistas, edición, historial, imágenes y viewport de 320 px. No se modifica el número de plantillas ni el gate de revisión artística.

## 2026-12-16 — actualización de contrato

La selección de 50 pilotos permite buscar sin tildes y filtrar por familia, con estado de resultados accesible y limpieza. No hay solicitudes externas ni cambios en el schema de proyecto. Una revisión importada fuera del filtro conserva su selección. La búsqueda no muta ni exporta datos. Pruebas agregadas a studio_pilot.py; aceptación del commit 27c1ce2 pendiente al registrar.

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado histórico 0.31.0 — 2026-12-08. Primer hito interno: 12 diseños piloto con edición funcional de laboratorio. No son 12 diseños comercialmente aprobados ni un editor completo. No desplegar.

## Inventario histórico 0.31.0

studio/catalog-plan.json es el inventario de metas por familia; sus 35 filas suman 310 diseños base. Distinguir objetivo, piloto implementado y aprobado. Estado: 12 pilotos, 298 por crear, 0 aprobados comercialmente (310 pendientes de aprobación). Hitos acumulativos 12/40/100/210/310. No contar variantes de color, idiomas, tarjetas, bloques o copias como diseños base.

| ID | Diseño | Familia | Evento sintético |
|---|---|---|---|
| herbario-de-amor | Herbario de amor | Botánicas y naturales | Casamiento |
| petalos-de-seda | Pétalos de seda | Florales y románticas | Quince años |
| noir-dore | Noir doré | Lujo y elegancia | Gala |
| blanco-editorial | Blanco editorial | Minimalistas y modernas | Cumpleaños |
| postal-del-ayer | Postal del ayer | Vintage y retro | Aniversario |
| la-gran-funcion | La gran función | Cinematográficas | Cumpleaños |
| pasaporte-al-si | Pasaporte al sí | Viajes y aventuras | Casamiento |
| luna-de-cristal | Luna de cristal | Fantasía y cuentos | Quince años |
| orbita-de-colores | Órbita de colores | Infantiles | Cumpleaños infantil |
| nivel-siguiente | Nivel siguiente | Gaming y tecnología | Cumpleaños |
| luz-de-gracia | Luz de gracia | Religiosas | Bautismo |
| foro-horizonte | Foro horizonte | Corporativas | Conferencia |

Cada piloto tiene dirección visual CSS, portada, paleta, nombre, copy ficticio y secuencia propia de ocho secciones. El diseño base puede cambiar de composición, no se considera una nueva plantilla por hacerlo. Faltan 11 bases diferenciadas para llegar a 40, respetando cupos de familias y sin contar variaciones cosméticas.

## Uso local

Abrir studio/pilot.html con un navegador local moderno. HTML/CSS/JS autocontenido, sin build, cuenta o conexión. El selector de plantilla descarta cambios anteriores, como indica la interfaz. Estado temporal en memoria, 16 pasos de undo y máximo 16 bloques. Cambios de controles confirmados al salir del campo. Exportar JSON genera un archivo local que contiene schemaVersion 1, ID de plantilla, tema, texto, bloques e imágenes si fueron agregadas. No existe importación ni almacenamiento de borradores. No usar datos personales reales; el archivo exportado puede incluir texto e imágenes elegidos por el usuario.

Controles: título, antetítulo, introducción, fecha y lugar visibles, adorno textual, composición, fuentes del sistema para título/cuerpo, cuatro colores, espaciado y radio, imagen local de portada y sección, título y contenido de bloque, agregar, duplicar, eliminar y reordenar, undo/redo, reset, vistas móvil/escritorio. La fecha/lugar de la portada y el texto del bloque de datos son editables de manera independiente en este prototipo. Los bloques disponibles son datos, cuenta regresiva (texto, no temporizador), agenda (texto, no cronograma estructurado), galería (una imagen por bloque), dress code, RSVP, deseos, regalos y texto adicional. RSVP y deseos sólo muestran aviso de demo, no recopilan respuestas. No hay enlaces externos, geolocalización, calendario, música, animaciones ni pagos.

## Límites y seguridad

Prototipo separado de public/ y del runtime PHP. Usa textContent para texto y controles fijos para estilos; CSP local con inline únicamente por diseño autocontenido, connect-src/form-action none y img-src data. Imágenes seleccionadas localmente mediante FileReader, MIME JPG/PNG/WebP y máximo 512 KiB por archivo; no es un validador de contenido/decodificación ni de EXIF y no debe reutilizarse como servicio de upload. No SVG, no URLs remotas, no llamadas a APIs, no RSVP/correo real, no persistencia en servidor o localStorage. No importar archivos JSON arbitrarios en una futura versión sin validación y límites. No exponer el piloto como producto.

Faltan esquema declarativo validado en cliente/servidor, extracción de modelo/renderer y arquitectura React/TS + SSR prevista, edición de capas y posiciones, drag/drop accesible, tipografías licenciadas, animaciones, colores con contraste validado, alt editable, bindings, visibilidad, bloques completos e integraciones, gestión de recursos y licencias, permisos y revisiones persistentes, importación validada, preview/publicación separadas y cuotas. Los 12 diseños son simples bases iniciales; faltan ilustraciones/recursos curados, revisión artística y diferenciación completa. No afirmar 310 terminadas o edición completa. ES actual; EN/PT, traducción revisada, fichas SEO, snapshots visuales y QA multi-navegador pendientes.

## Evidencia

Ejecutar desde raíz:

```sh
python3 tests/studio_catalog_plan.py
CHROMIUM_PATH=/usr/bin/chromium python3 tests/studio_pilot.py
```

Requiere Python, Playwright y Chromium para el segundo comando. Suite de inventario aprobada: 35 familias únicas, suma 310, hitos, límites y 12 IDs/familias coincidentes con piloto. Smoke Playwright/Chromium 144.0.7559.96 aprobado: 12 composiciones, títulos y órdenes distintos, 8 secciones cada una, 24 vistas móvil/escritorio sin overflow interno; edición de texto literal y color, reordenamiento, agregar/duplicar/eliminar, undo/redo, reset, RSVP sin efecto, imagen local aceptada/eliminada, rechazo SVG, export JSON, viewport 320px, sin errores JS ni solicitudes HTTP externas. Carga del HTML en memoria mediante set_content por bloqueo de file:// en entorno de pruebas; no prueba apertura directa en ese entorno. Revisión visual puntual del primer diseño, no de los 12 completos. Cotejo de hashes Git de cuatro archivos nuevos. No se reejecutaron 6.390 aserciones PHP históricas; no sumar pruebas Studio a ese contador.

## Ruta y gates

DT-010/013/014 avanzan, siguen abiertos; DT-012/015/018/032 y panel DT-057/058/059 pendientes. Sin cambios a 001 ni front controller, MariaDB y hosting sin validar. Siguiente hito: 40 bases, evolucionar modelo y renderer a componentes reutilizables y ampliar edición y controles de seguridad. Antes de lanzamiento: 310 aprobadas (edición completa, diferenciación real, licencias, SEO, ES/EN/PT, responsive 320–1440, accesibilidad, pruebas de seguridad y publicación). Estado producción NO-GO.

## Actualización 0.32.0
0.32.0: se refinaron cuatro bases existentes, con SVG original y visible/oculta en botánica/floral. El inventario no cambia: 12 pilotos, 298 por crear, 0 aprobados comercialmente. Nuevo estándar de calidad 44 y prueba studio_art_direction.py aprobada, 24 vistas. No se alcanzó hito 40, por prioridad explícita de calidad visual.

## Actualización 0.33.0
El inventario vigente es v2: 50 briefs, 12 pilotos, 38 pendientes, 0 aprobados. Los números de 0.31/0.32 son históricos. Noir doré y La gran función reciben estudios CSS sin nuevos pilotos; QA de navegador pendiente. Ver 45.


## Actualización 0.35.0 — niveles de riqueza visual
Cada base tiene tres perfiles: minimalista, intermedio y avanzado. Meta 50 bases únicas y hasta 150 presentaciones, no 150 bases. Studio piloto: selección reversible en estado local, conserva textos, imágenes, paleta y bloques; exportación JSON incluye density y motion. Intermedio por defecto; avanzado añade capas decorativas y animaciones CSS acotadas, con apagado explícito y prefers-reduced-motion. Son prototipos compartidos, no tres direcciones artísticas finales por base. Pendientes: recursos temáticos originales por nivel, coreografía de apertura y scroll, transiciones específicas, tarjeta coherente, QA 36 variantes piloto y 150 finales, rendimiento móvil, accesibilidad y revisión humana. No desplegar.


## Actualización 0.36.0 — arte temático avanzado
Los 12 pilotos reciben motivos vectoriales propios de geometría fija y 12 entradas animadas diferenciadas por composición. Se reemplazan los glifos decorativos compartidos por SVG DOM sin markup de usuario; 16 motivos acotados en márgenes, animaciones finitas, sin red. Conserva niveles, controles de ornamento y movimiento reducido. No equivale a ilustración comercial final, apertura cinematográfica, scroll coreografiado ni validación visual. Pendiente Chromium, PHP, contraste, edición, rendimiento y revisión humana; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobados, NO-GO.

## Actualización 0.37.0
Vista previa de tarjeta con 12 composiciones, tres niveles de detalle, motivos SVG fijos y apertura explícita. Comparte texto y tokens con micrositio; no incluye foto ni QR. Sintaxis JS comprobada; QA Chromium y aprobación artística pendientes. Inventario 12/50, 0 aprobados. Ver 46.


## Actualización 0.38.0 — transiciones de recorrido
Se preserva la tarjeta/apertura explícita de 0.37.0 (384209d) y su foco. Studio incorpora control independiente de transiciones, efecto de entrada al abrir en avanzado y desplazamientos breves por composición al llegar a secciones; IntersectionObserver de un uso por sección y desconexión al reconstruir. No se oculta contenido; minimalista sin scroll animado, intermedio suave, avanzado temático. Respeta apagado global y reduced-motion. 50 bases / 150 presentaciones objetivo, 12 pilotos / 36 variantes, 0 aprobados. Sin nueva ejecución Chromium/PHP ni aprobación humana; no desplegar.


## Actualización 0.39.0 — demostración botánica
Herbario de amor dispone de un estudio artístico HTML independiente en `studio/demos/herbario-de-amor.html`, enlazado desde el Studio. Tres niveles, geometría vectorial original, apertura explícita, navegación y RSVP simulado sin persistencia ni red. Prueba local de la demo en Chromium: 12 combinaciones de 390/1100 px, tres niveles y dos preferencias de movimiento; apertura, foco, reset, ausencia de overflow global y solicitudes HTTP(S). No se reejecutó el Studio integrado ni PHP. La demo no es todavía el renderer editable de producción, no incrementa el catálogo y no acredita aprobación artística ni publicación. 50 bases objetivo, 12 pilotos, 36 presentaciones piloto y 0 aprobaciones. NO-GO.


## Actualización 0.40.0 — catálogo tipográfico ampliado
Inventario Fontsource fijado por blob: 2.192 familias/IDs publicados, 2.183 paquetes estáticos y nueve sólo variables; 16 pilas locales como fallback. Selector buscable, dos fuentes independientes y controles globales de peso, cursiva, escala, tracking, interlineado y alineación; tarjeta y micrositio comparten estado. Las familias no instaladas aparecen deshabilitadas. Instalador npm opt-in por IDs o --all, versiones fijadas, sin scripts, licencias permitidas y textos conservados, CSS local bajo demanda; preview generado separado con CSP de mismo origen. No se descargaron paquetes en esta sesión por falta de red del entorno; no se acredita cobertura real ni QA Chromium/PHP. Pendientes licencia individual, instalación completa, cobertura ES/EN/PT, editor por elemento, exportación, rendimiento y revisión humana. NO-GO. Ver docs/48-tipografias.md.


## Actualización 0.41.0 — colores RGB y recientes
Selector reutilizable para todo campo de color del Studio (fondo, texto, acento y tarjetas): paleta nativa, HEX y RGB entero 0–255, validación y aplicación explícita. Historial compartido de hasta 30 colores distintos, más recientes primero, normalización HEX, sin registrar valores iniciales ni cambios de plantilla/undo. Persistencia local por navegador/origen mediante localStorage, alternativa en memoria si falla; borrar historial manualmente. No sincroniza cuentas ni incluye historial en JSON del evento. Pruebas preparadas, comprobación estática únicamente; no se acredita QA Chromium/PHP. Pendiente integración por elemento, capas artísticas y producción. NO-GO. Ver docs/49-colores-rgb.md.

## Actualización 0.42.0
Foto de portada compartida con tarjeta, visibilidad independiente, encuadre en dos ejes y marco automático o explícito. No incrementa catálogo ni acredita acabado comercial. QA de navegador pendiente. Ver 50.


## Actualización 0.43.0 — rueda cromática RGB
Por pedido del usuario se reemplaza el selector nativo por rueda cromática completa (tono/saturación) y plano bidimensional de saturación/luminosidad, estilo selector gráfico de diseño, sin sliders. Clic/arrastre aplica al completar gesto; teclado, RGB y HEX siguen disponibles; cancelación restaura valor aplicado. Se conservan los 30 recientes únicos y persistencia local, sin registrar movimientos intermedios. Componente común para fondo, texto, acento y tarjetas; futuro arte por capas pendiente. Se preserva fotografía/encuadre de 0.42.0. Pruebas de navegador ampliadas, no ejecutadas; sin nuevas aprobaciones ni despliegue. Ver 49. NO-GO.


## Actualización 0.44.0 — arte botánico editable
Herbario de amor incorpora dos ilustraciones vectoriales proporcionales compartidas por portada y tarjeta, con capas independientes de follaje, flores y destellos, seis campos nuevos de estado, rueda cromática RGB/HEX y 30 recientes. Minimalista sin atlas, intermedia seis ramas/dos flores, avanzada catorce ramas/ocho flores/32 destellos si están habilitados. Animaciones finitas y movimiento reducido. Se conserva fotografía/encuadre y tipografía. El SVG sigue siendo fijo y no permite editar cada pétalo ni posición. Sintaxis JS comprobada; prueba Chromium preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 36 variantes y cero aprobaciones. No desplegar. Ver 51.

## Actualización 0.45.0
Cuatro pilotos incorporan láminas originales de rosas, abanico art déco, luna/cristales y atlas. Comparten geometría entre tarjeta y portada; escala/opacidad y visibilidad editables. DOM simulado comprobado; navegador y evaluación artística pendientes. Inventario intacto. Ver 52.

## Actualización 0.46.0
Siete nuevas escenas SVG: folio editorial, postales, cine, cohete, arcade, vitral y skyline. Once estilos con láminas compartidas entre tarjeta y portada, más atlas botánico independiente. DOM simulado comprobado, navegador y evaluación artística pendientes. 12/50 pilotos, 0 aprobados. Ver 53.


## Actualización 0.47.0 — inspector de objetos botánicos
Herbario: 54 objetos estables, desplazamiento X/Y, escala, rotación, opacidad, orden relativo por lado, visibilidad, movimiento y color con rueda RGB/HEX y 30 recientes. Herencia de capa, reset por objeto, undo/redo y exportación JSON; tarjeta y portada comparten estado. Se conserva íntegra la colección de doce pilotos con arte temático de 0.46.0. Sin arrastre directo ni edición de pétalos. Sintaxis y DOM simulado comprobados para el atlas; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Ver 54. NO-GO.

## Actualización 0.48.0
Once láminas disponen de inspector de 219 objetos raíz editables, compartidos entre tarjeta y portada. Se preserva Herbario. DOM simulado y componente aislado Chromium comprobados; integración completa y evaluación artística pendientes. 12/50 pilotos, 0 aprobados. Ver 55.


## Actualización 0.49.0 — edición directa en lienzo
Herbario incorpora modo explícito Mover ornamentos, selección en el SVG y arrastre de ramas/flores/destellos visibles, indicador de selección y sincronización del inspector. Coordenadas locales por matriz inversa (incluido lado derecho reflejado), límites existentes, borrador visual y un commit de undo por gesto completado; Escape/cancelación revierte, edición no exporta selección. El modo suspende animación del atlas y no afecta apertura ni foto; se desactiva en minimalista o sin ornamento. Se conserva el inspector de 219 objetos de once láminas y 54 botánicos (273 total). Arrastre sólo botánico; tiradores de escala/rotación, teclado directo y otros estilos pendientes. Sintaxis y matemática comprobadas; nueva prueba Playwright preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, cero aprobadas. Ver 56. NO-GO.


## Actualización 0.50.0 — tiradores de transformación
Modo Mover ornamentos de Herbario: contorno de selección, tirador cuadrado de escala uniforme y circular de rotación, tamaño ajustado a pantalla, origen local SVG compartido con inspector, rotación opcional en pasos de 15° con Shift. Un gesto confirmado = un cambio en historial; Escape/cancelación conserva el estado previo. Las marcas de edición son efímeras, no se exportan ni aparecen fuera del modo. Se conservan 273 objetos por inspector y arrastre sólo de Herbario. Sintaxis JS y nueve comprobaciones matemáticas ejecutadas; prueba de navegador preparada, no ejecutada. Falta validar hit testing, tiradores recortados, escala táctil, rotación reflejada, otras láminas y QA integral. 50 bases objetivo, 12 pilotos, cero aprobadas. Ver 57. NO-GO.


## Actualización 0.51.0 — edición directa en doce pilotos
El modo Mover ornamentos se extiende a las once láminas vectoriales: selección, arrastre, escala uniforme y rotación con Shift a 15°, usando los mismos overrides del inspector. Contorno y tiradores son hermanos del objeto para no modificar su pivote CSS. Coordenadas SVG, límites de lámina ±100, historial por gesto y cancelación; tarjeta/micrositio comparten estado. Se conserva Herbario y 273 objetos editables. Sintaxis JS y seis comprobaciones matemáticas ejecutadas; prueba Playwright de once estilos preparada, no ejecutada. Pendiente hit testing, recorte de tiradores, táctil, foco, contraste, guías, agrupación y QA integral. 50 bases objetivo, 12 pilotos, cero aprobadas. Ver 58. NO-GO.


## Actualización 0.52.0 — guías magnéticas
Modo de edición de los doce pilotos con guías de alineación a bordes/centros de objetos visibles del mismo SVG y de su viewBox, tolerancia de seis píxeles CSS, proyección local y límites existentes. Guías independientes por eje, botón de activación y Alt para desplazamiento libre; Shift conserva giro de 15°. Sólo durante arrastre; candidatos congelados por gesto, un cambio de historial, limpieza al cancelar o confirmar. No cruza atlas botánicos ni alinea con texto/foto; no hay distribución o agrupación. Sintaxis y ocho casos matemáticos ejecutados; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 59. NO-GO.


## Actualización 0.53.0 — precisión de selección y movimiento accesible
Umbral de tres píxeles CSS antes de aplicar arrastre/ajuste magnético: clic sin movimiento sólo selecciona. Controles de desplazamiento por botones y teclado, pasos de 1/10 unidades, límites del inspector y sentido visual correcto en atlas derecho reflejado. Movimiento libre sin imán, historial por acción y estado común tarjeta/portada; controles no exportables. Conserva doce pilotos y 273 objetos. Sintaxis y ocho casos lógicos ejecutados; prueba Playwright preparada, no ejecutada. La demostración en línea anterior falló en el cliente de chat, no demuestra un fallo del Studio; sustitución de la vista ilustrativa independiente. Pendiente QA real de gestos, foco, táctil, selección múltiple y panel de capas. 50 bases objetivo, cero aprobadas. Ver 60. NO-GO.


## Actualización 0.54.0 — panel de capas y selección múltiple
Panel de objetos visibles en los doce pilotos, selección por casillas, seleccionar todos/limpiar, contornos de edición y movimiento conjunto por botones/flechas de 1/10 unidades. Límite común preserva desplazamiento relativo en coordenadas locales, incluso atlas derecho reflejado; un cambio de historial por acción, selección fuera del JSON. Clic directo o inspector vuelven a edición individual. No hay arrastre múltiple, agrupación persistente, orden jerárquico ni duplicación libre. Sintaxis y seis casos de movimiento conjunto comprobados; prueba Playwright preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 61. NO-GO.


## Actualización 0.55.0 — grupos y bloqueo de transformación
Panel de capas de los doce pilotos: grupos guardados por composición con IDs/nombres automáticos, selección de miembros visibles no bloqueados, desagrupación, bloqueo individual o conjunto y desbloqueo del estilo. El bloqueo impide posición, escala, rotación, orden y reset; conserva color, opacidad, visibilidad y animación. Arrastre/tiradores, inspector y flechas respetan bloqueo; grupos/locks forman parte del estado local y exportación JSON, con undo/redo. Grupos disjuntos, máximo 27 por estilo, sin jerarquía ni transformación grupal por mouse. Los grupos son selecciones reutilizables, no nodos SVG. Sintaxis y seis casos de lógica comprobados; Playwright integral preparado no ejecutado (checkout remoto no accesible desde runtime local). 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 62. NO-GO.


## Actualización 0.56.0 — arrastre de selección múltiple
Los doce pilotos permiten arrastrar un miembro marcado para mover conjuntamente objetos visibles desbloqueados, incluidos grupos recuperados. Se congelan offsets iniciales; límites comunes, espejo derecho y borrador DOM; contornos actualizados durante gesto. Escape/pointercancel restauran todos, clic sin movimiento no cambia historial; una confirmación = una entrada. Se conserva selección, color, locks y estado compartido. Arrastre múltiple sin imán, giro/escala grupal ni jerarquía. Sintaxis y simulación de traslado, límites, espejo y restauración comprobados; prueba de eventos de navegador preparada no ejecutada. 50 bases objetivo, 12 pilotos, 273 objetos, cero aprobadas. Ver 63. NO-GO.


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


## Incremento histórico
18 pilotos de 50: Carta de obsidiana y Meridiano se suman a los 16 anteriores; 32 pendientes, cero aprobados. El JSON y [70](70-estado-vigente.md) prevalecen. Pruebas aisladas de arte y factory, no QA integral.

## Inventario vigente
29 pilotos de 50; 21 pendientes; cero aprobados. Ver JSON y [70](70-estado-vigente.md).
