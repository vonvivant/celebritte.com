# 45 — Colección curada de 50 invitaciones

## 2026-12-16 — actualización de contrato

Se agrega navegación local del inventario ejecutable por nombre/ID/familia, con diseño activo conservado. El catálogo sigue siendo de pilotos, no una tienda pública; el cambio facilita comparar y encontrar diseños, pero no reemplaza revisión de composición, fotografía, tipografía, accesibilidad, licencias y edición completa. Contadores sin cambios: 50 pilotos, 150 variantes, 0 aprobaciones comerciales.

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Vigente desde 0.33.0; reemplaza la meta histórica de 310. 50 conceptos, 50 pilotos, 0 bases pendientes de implementación, 0 aprobados. Olivos y piedra, Crown Nocturne, Agua y paloma y Álbum de una vida agregan 81 objetos raíz; falta QA integral y gate artístico. Distribución editorial propuesta, no validada por el usuario individualmente. El inventario ejecutable es studio/catalog-plan.json. No contabilizar briefs como diseños terminados.

| Nombre | Evento | Concepto | Composición | Recurso artístico | Movimiento propuesto |
|---|---|---|---|---|---|
| Herbario de amor | Casamiento | Atlas botánico de especies nativas | Pliego de herbario con nombres verticales | Grabados de hojas y etiquetas científicas | Despliegue de hojas |
| Pétalos de seda | Quinceañera | Alta costura floral | Cascada asimétrica de flores y retrato | Pétalos de seda con transparencias | Caída lenta de pétalos |
| Noir doré | Cumpleaños adulto | Gala art déco | Portal escalonado y eje tipográfico | Líneas metálicas y abanicos geométricos | Revelado de cortinas geométricas |
| Blanco editorial | Cumpleaños adulto | Revista de diseño | Retícula editorial asimétrica | Filetes y numeración tipográfica | Paso de página |
| Postal del ayer | Aniversario | Archivo epistolar | Collage de postales superpuestas | Sellos, papel y fotografías de archivo | Deslizamiento de postales |
| La gran función | Cumpleaños adulto | Premiere cinematográfica | Cartel vertical con créditos | Marquesina y entradas troqueladas | Apertura de iris |
| Pasaporte al sí | Casamiento | Diario de viaje | Doble página de pasaporte | Sellos personalizados y mapa ilustrado | Estampado de sello |
| Luna de cristal | Quinceañera | Palacio lunar | Arco de cristal con órbita central | Prismas y constelación fantástica | Destello refractado |
| Órbita de colores | Infantil | Expedición espacial infantil | Órbitas alrededor del nombre | Planetas y cohetes ilustrados | Órbita pausada |
| Nivel siguiente | Cumpleaños adulto | Aventura arcade | Pantalla de selección de misión | Sprites originales y HUD | Carga de nivel |
| Luz de gracia | Bautismo | Luz de capilla | Nave y vitral vertical | Vitral de lirios | Luz atravesando vidrio |
| Foro horizonte | Corporativo | Congreso contemporáneo | Programa editorial modular | Diagramas de conexiones | Trazado de red |
| Jardín secreto | Casamiento | Jardín nocturno inglés | Puerta entre enredaderas | Rosas y fauna nocturna pintadas | Apertura de verja |
| Villa Limone | Casamiento | Villa italiana costera | Ventana panorámica con azulejos | Acuarela de limones y arquitectura | Apertura de postigos |
| Atelier marfil | Casamiento | Vestido de novia escultórico | Pliegues diagonales de papel | Relieve de encaje y monograma | Despliegue de pliegues |
| Carta de obsidiana | Casamiento | Romance barroco oscuro | Medallón oval en altar pictórico | Óleo de dalias oscuras y marco tallado | Aparición desde claroscuro |
| Marea de perlas | Casamiento | Costa nacarada | Horizonte acuático abierto | Acuarela marina y conchas | Ondulación de marea |
| Grulla de papel | Casamiento | Arte de plegado | Composición diagonal de origami | Papel washi y grullas | Plegado de papel |
| Olivos y piedra | Casamiento | Arquitectura rural | Patio de piedra con inscripción | Grabado de olivos y arcos | Recorrido de sombra |
| Meridiano | Casamiento | Cartografía celeste | Carta astronómica circular | Estrellas grabadas y coordenadas | Giro de planisferio |
| Estancia del sur | Casamiento | Paisaje de estancia argentina | Franja panorámica y escudo | Ilustración de pastizal y horizonte | Movimiento de pastos |
| La casa de las rosas | Casamiento | Jardín provenzal diurno | Tríptico de ventanas | Rosas antiguas y persianas | Apertura de tríptico |
| Crown Nocturne | Quinceañera | Retrato de gala | Marco de retrato elevado | Perlas, brocado y tiara original | Ascenso de telón |
| Ballet de nubes | Quinceañera | Ballet etéreo | Escenario de capas textiles | Tul y cintas ilustradas | Elevación de tul |
| Opalina | Quinceañera | Joyería opalescente | Joyero abierto con facetas | Cabujones iridiscentes | Barrido de luz |
| Sueños de tinta | Quinceañera | Libro ilustrado surrealista | Página de cuento con márgenes vivos | Mariposas y tinta lavada | Expansión de tinta |
| Satín eléctrico | Quinceañera | Pista disco couture | Escenario diagonal reflectante | Bola disco y satín ilustrado | Reflejos lentos |
| Aurora real | Quinceañera | Reino de aurora | Portal gótico luminoso | Tapiz y almenas fantásticas | Apertura de portal |
| Vinilo privado | Cumpleaños adulto | Club de jazz | Funda de disco desplegable | Surcos y cartel de club | Giro de vinilo |
| Club terracota | Cumpleaños adulto | Galería brutalista cálida | Bloques escalonados | Escultura abstracta y sombras | Desplazamiento de bloques |
| Bosque de bolsillo | Infantil | Bosque de miniaturas | Diorama por estratos | Animales de fieltro ilustrados | Aparición por capas |
| Circo de papel | Infantil | Circo artesanal | Carpa desplegable | Figuras de papel recortado | Despliegue de carpa |
| Arrecife feliz | Infantil | Exploración submarina | Mirilla submarina | Corales y peces originales | Burbujas ascendentes |
| Huellas gigantes | Infantil | Museo paleontológico | Mapa de excavación | Fósiles y dinosaurios ilustrados | Descubrimiento de fósil |
| Tren de caramelo | Infantil | Ferrocarril de juguete | Viñeta horizontal por vagones | Locomotora y paisaje de madera | Viaje de tren |
| Nido de lino | Baby shower | Textil de cuna | Nido circular tejido | Bordado de ramitas | Apertura de manta |
| Cuento de liebres | Baby shower | Álbum ilustrado infantil | Doble página con viñetas | Liebres y pradera en acuarela | Vuelta de hoja |
| Primera lluvia | Baby shower | Móvil escultórico | Composición suspendida | Gotas de cerámica ilustradas | Balanceo suave |
| Pequeño sol | Baby shower | Amanecer tropical | Horizonte semicircular | Palmas y sol en gouache | Salida del sol |
| Agua y paloma | Bautismo | Bautismo junto al agua | Cauce vertical luminoso | Paloma y ondas grabadas | Ondas concéntricas |
| Capilla de lino | Bautismo | Capilla rural | Fachada bordada | Campanario y ramitas de lino | Apertura de puerta |
| Pan y espiga | Comunión | Simbolismo de trigo | Friso horizontal sacramental | Espigas y cáliz ilustrados | Crecimiento de espigas |
| Jardín de fe | Comunión | Claustro floral | Patio cuadrangular | Mosaico y flores blancas | Recorrido de claustro |
| Dos anillos | Aniversario | Orfebrería contemporánea | Dos círculos entrelazados | Metal trabajado y grabados | Entrelazado de anillos |
| Álbum de una vida | Aniversario | Memoria familiar | Línea temporal de álbum | Marcos fotográficos y anotaciones | Despliegue de acordeón |
| Última página | Graduación | Libro de fin de etapa | Cubierta con lomo tipográfico | Ex libris y cintas | Apertura de libro |
| Trazo futuro | Graduación | Estudio de diseño | Plano técnico expandido | Trazos de proyecto y escalas | Dibujo de plano |
| Materia | Corporativo | Exposición de materiales | Muestrario de superficies | Texturas de piedra y metal | Deslizamiento de muestras |
| Solsticio | Especial | Fiesta del cambio de estación | Reloj solar de sombras | Paisaje estacional ilustrado | Avance de sombra |
| Máscara de Venecia | Especial | Baile de máscaras | Máscara en proscenio | Filigrana veneciana original | Revelación de máscara |

## Producción y revisión

Cada brief exige paleta, tipografía, assets con licencia/procedencia, portada y micrositio completo, edición de capas, estados y responsive. Evitar emojis como ornamento final. Animación opcional con alternativa estática y prefers-reduced-motion. No reutilizar una composición cambiando colores. Comparar pares por silueta, jerarquía, recursos, narrativa y movimiento; 1.225 pares posibles. Revisar capturas completas y casos editados en ES/EN/PT. Gate vigente: originalidad, composición visual, jerarquía tipográfica, recursos gráficos, responsive y accesibilidad, personalización; cada criterio 0–5, mínimo 27/30 y ninguno inferior a 4. Revisión humana y gates técnicos/licencias adicionales obligatorios. No afirmar superioridad sobre InvitArte sin evidencia directa. No hay puntuaciones reales.

## Cambio de esta revisión

Noir doré y La gran función reciben estudios CSS de composición y ritmo, no recursos artísticos finales. No se agregan pilotos, no se cierra deuda y no se publica. Pendiente render y QA visual de ambos, tipografías y recursos originales, editor avanzado, integración y pruebas completas.


## Actualización 0.34.0
Meta vigente: 50 diseños, hitos 12/25/40/50; 12 pilotos, 38 pendientes, 0 aprobados. Las metas anteriores son históricas. Gate artístico vigente: seis criterios 0–5, mínimo 27/30 y ninguno inferior a 4, revisión humana y gates técnicos/licencias adicionales. Sin nueva validación Chromium/PHP ni producción.

Postal del ayer: papel pautado y marcos epistolares. Luna de cristal: arco lunar y ritmo vertical. Estudios CSS sin render validado.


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


## Actualización 0.43.0
Los tres niveles comparten rueda cromática sin sliders y 30 recientes; se mantienen 50 bases objetivo y cero aprobaciones. Ver 49. Sin nueva prueba Chromium/PHP. NO-GO.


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


## Incremento: cuatro nuevas composiciones

Jardín secreto (21 wrappers), Opalina (25), Huellas gigantes (25) y Trazo futuro (32): 103 objetos raíz SVG originales, paletas, composiciones y movimiento propios; edición de objetos y vistas compartidas tarjeta/micrositio. 33 pilotos, 17 por implementar, cero aprobados. Fragmento exacto e8d608f49c38cc90801d3dcfc36aa0f9b84cd578: ocho comprobaciones geométricas Chromium aislado 320/1100 px, tras corregir ancho de selección de trazos verticales. JS completo compilado en V8, 33739 aserciones de factory con DOM simulado, 730 wrappers vectoriales recontados, 3337 nodos comprobados contra la lista de atributos de exportación; 96 aserciones de importación. QA integral del Studio y gate artístico 27/30 pendientes; no son aprobaciones comerciales.


## Incremento: cinco nuevas composiciones

La casa de las rosas (20 wrappers), Ballet de nubes (21 wrappers), Tren de caramelo (31 wrappers), Nido de lino (25 wrappers), Pan y espiga (28 wrappers): 125 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 38 pilotos, 12 por implementar, cero aprobados. JS completo compilado; 40673 aserciones de factory en V8 con DOM simulado, 855 wrappers recontados en 37 láminas, 4029 nodos validados contra atributos de exportación y 106 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas cinco bases; aceptación artística y QA integral pendientes.


## Incremento: hito 50 bases piloto

Sueños de tinta (28 wrappers), Satín eléctrico (29 wrappers), Aurora real (25 wrappers), Cuento de liebres (22 wrappers), Pequeño sol (27 wrappers), Capilla de lino (26 wrappers), Jardín de fe (25 wrappers), Dos anillos (18 wrappers), Última página (28 wrappers), Materia (21 wrappers), Solsticio (23 wrappers), Máscara de Venecia (25 wrappers): 297 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 50 pilotos codificados, 0 por implementar como base, cero aprobados comercialmente. JS completo compilado; 52675 aserciones de factory en V8 con DOM simulado, 1152 wrappers recontados en 49 láminas, 5299 nodos validados contra atributos de exportación y 130 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas doce bases; aceptación artística y QA integral pendientes. Los tres niveles son perfiles de las bases, no 150 plantillas aprobadas.


### Corrección geométrica de Materia y Pequeño sol

Geometría aislada Chromium: Materia y Pequeño sol reprobaron inicialmente por y mínima -9 y -2,576; se corrigieron altura del bloque central y unión tronco/frondas, respectivamente. Cuatro combinaciones aprobadas (320/1100 px, 21/27 wrappers únicos, bounds finitos y sin overflow). Fragmento cotejado con Git 6cd63bef3dd452e0dbc2872283cbb63ebbc6e8b4. El recuento de objetos no cambia; los otros quince pilotos de los dos últimos lotes requieren ejecución de su prueba geométrica; no es QA integral ni aprobación artística.

## Evidencia y corrección — 2026-12-15

Se corrigen dos duplicidades de valores demo que habían escapado a QA estructural: Última página (Graduación de Clara) y Materia (orden de secciones distinto de Foro horizonte). 50 IDs, estilos, títulos y órdenes demo distintos en la fuente. No se cambia el arte de otras familias ni se concede aprobación artística. 50 pilotos/150 variantes/0 aprobadas.

## Resultado de regresión Studio — 2026-12-15

Run 49546556781 / 152549256882 (eced8c7): 124/124 PHP, 42/43 Studio, 41/42 QA. Se confirman espigas (28 wrappers, 320/1100 px), scroll progresivo bajo CSP y unicidad de 50 pilotos (recorrido alcanzó el editor de color). Único fallo: selector histórico `Fondo`, ya sustituido en UI por `Fondo HEX` y aplicación explícita. 06af905 actualiza la prueba a Enter, espera el resultado del rechazo SVG e incorpora job Chromium smoke independiente; aún no acredita aceptación completa.

## Revalidación del smoke — 2026-12-15

Run 49549004616: smoke no iniciado por apt 403 en repositorio Microsoft del runner. 89932a5 usa librerías de sistema del Ubuntu hospedado y descarga sólo Chromium en smoke; no desactiva firmas ni comprobaciones. Run 49549269990, job 152558773728, Chromium 143: PASS de los 50 pilotos distintos, 100 previews, edición (HEX con Enter), reordenamiento/duplicado/eliminación, undo/redo, restricciones imagen, JSON, aislamiento y viewport 320 px. Las 43 suites Studio disponen de evidencia positiva combinando 42/43 del run 49546556781 y smoke de la revisión corregida. No equivale a un run integral 43/43 sobre la misma revisión. Job SQL del run 49549269990 también PASS. Regresión completa de la última revisión pendiente al cierre.
