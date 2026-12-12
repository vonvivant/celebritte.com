# 44 — Dirección artística y gate de calidad del catálogo

> **Estado transversal vigente:** [inventario, evidencia y gates de lanzamiento](70-estado-vigente.md). PHP 8.5.x de 64 bits es obligatorio. Los estados por versión de este documento son históricos; sus contratos funcionales siguen vigentes salvo decisión posterior documentada.


Estado 0.32.0, 2026-12-09. Por pedido explícito del usuario, la calidad visual prevalece sobre la velocidad de producir 310 bases. Objetivo: igualar o superar el acabado de las referencias comerciales originales; no copiar sus recursos, marcas, textos, layouts exactos o código.

## Benchmark

Referencias aportadas por el usuario: InvitArte Greenery Premium (https://invitarteonline.com.ar/greenerypremium), Salvia, Esencia, Pasaporte y Magnolia. Catálogo público: https://tienda.invitarteonline.com.ar/invitaciones-boda. Se pudo recuperar información comercial y funcional de las fichas; la demo Greenery Premium no devolvió contenido visual renderizado en esta intervención. Falta comparación visual directa de las cinco demos en móvil y escritorio. No afirmar paridad o superioridad hasta realizarla. Las capturas conceptuales previas de Celebritte son referencias internas, no producto implementado.

## Criterio obligatorio (vigente: 50; texto histórico 0.32.0)

Cada base debe tener dirección artística propia: concepto, composición de portada, tipografía, proporciones, ritmo de secciones, ilustraciones o fotografías, iconografía, microinteracciones y diseño de cierre. No contar cambios de colores, textos, idioma, duplicados ni simple reordenamiento como bases nuevas. No mezclar panel del editor con la invitación de invitados. Diseñar móvil primero y adaptar de verdad a desktop. No repetir una cuadrícula de tarjetas genéricas en todas las familias. Crear recursos originales o con licencia verificable y registrar procedencia; no reutilizar assets de competidores. Control de edición sobre todos los elementos relevantes, incluidos ornamentos, imágenes, fondos, escalas, tipografías, posiciones, colores y visibilidad; no aplanar la invitación en una sola imagen. Animaciones opcionales con prefers-reduced-motion, contraste WCAG AA y navegación por teclado; música opcional con control explícito. Cronograma, mapa, cuenta regresiva, RSVP, deseos, wishlist y calendario deben funcionar cuando se habiliten; objetivos privados informativos, sin cobros.

## Gate propuesto de aprobación

Revisar cada base contra seis dimensiones (0–5): originalidad, composición/ritmo, jerarquía tipográfica, recursos visuales, responsive/accesibilidad y editabilidad. Umbral propuesto: 27/30, ningún criterio inferior a 4. Es un criterio interno provisional, no una certificación ni puntuación obtenida. Exigir capturas completas a 320/390/768/1440 px, casos de texto largo ES/EN/PT, con/sin foto, variaciones editadas, contraste y comportamiento real de bloques. Exigir revisión humana del acabado comparado con referencias comerciales. Ningún piloto obtiene estado aprobado sólo por pasar pruebas DOM. Mantener inventario de aprobado separado de piloto.

## Implementación 0.32.0

Se refinaron Herbario de amor, Pétalos de seda, Blanco editorial y Pasaporte al sí: portadas más amplias, líneas y geometrías propias, ritmos de secciones diferenciados, CTA RSVP visualmente integrado. En botánico y floral se incorporaron ilustraciones vectoriales propias mediante DOM SVG fijo (no markup de usuario), ligadas a colores del tema y control Visible/Oculta con undo/redo y estado exportable. Se añadieron nombres accesibles explícitos a los campos. No se implementó edición de nodos SVG, fotografía curada, animaciones, módulos funcionales completos ni nuevos diseños en esta revisión. Mantener separados los 12 pilotos actuales de 298 bases por crear, 0 aprobadas comercialmente. No se alcanzó el hito de 40: se priorizó calidad por instrucción del usuario.

## Evidencia

python3 tests/studio_art_direction.py: aprobado en Chromium local mediante carga HTML en memoria; 12 pilotos y 24 comprobaciones de preview móvil/escritorio, título editable y undo, SVG visible/oculto y undo, pétalos vectoriales, ausencia de ornamentos en viaje, viewport 320px, sin errores JS ni solicitudes HTTP externas. Se generaron capturas de portada de las cuatro bases refinadas; no una revisión visual de todas las páginas completas ni certificación de accesibilidad. El primer intento de localizar el selector por nombre accesible falló; se corrigió con aria-label explícito y la prueba pasó. No se reejecutaron suite completa previa de Studio ni 6.390 aserciones PHP históricas. Cotejar hashes de HTML y prueba antes de publicar. Prototipo fuera de public/, sin backend ni despliegue. DT-010/013/014 permanecen abiertas; 61 tareas existentes, sin alta redundante.

## Ruta

Refinar las 12 bases hasta obtener evidencia artística y funcional suficiente antes de acelerar lotes de 40/100/210/310. Reutilizar componentes técnicos sin repetir dirección artística. Faltan recursos licenciados/originales de alta calidad, editor avanzado, i18n, persistencia, seguridad, QA multi-navegador y revisión visual humana. Mantener gates de identidad/MariaDB/hosting y requisitos del panel. Producción NO-GO.

## Actualización 0.33.0
Meta vigente 50, 12 pilotos, 38 por crear, 0 aprobados. El objetivo histórico 310 queda sustituido; ver 45 para los 50 briefs y gate 95/100 propuesto. Los estudios CSS de Noir doré y La gran función no acreditan calidad comercial ni pruebas nuevas de navegador. Producción NO-GO.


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


## Revisión del incremento
Villa Limone y Atelier marfil: ilustraciones originales verificadas aisladamente a 320/1100px. No afirmar superioridad comercial, 27/30, contraste o equivalencia con referencias sin revisión humana y micrositio completo. Inventario de aquel incremento: 14 pilotos, 36 por crear, 0 aprobaciones.


Grulla de papel: composición diagonal, grullas de geometría plegada, sol y tiras de papel; Estancia del sur: paisaje pampeano, galería rural, ombúes y pastos grabados. Estilos, fuentes locales alternativas y paletas distintos; ilustraciones originales verificadas aisladamente, no equivalencia comercial ni gate 27/30. Inventario de aquel incremento: 16 pilotos, 34 pendientes, 0 aprobados.

Carta de obsidiana: marco oval grabado, dalias y volutas, fondo oscuro y composición simétrica. Meridiano: planisferio, constelaciones estilizadas, fases lunares y secciones alternadas. 18 pilotos, 32 pendientes, cero aprobados; falta evaluación humana.

Marea de perlas: horizontes acuosos, nácar, conchas y ondas. Vinilo privado: funda de disco, trompeta, surcos y tickets. Bosque de bolsillo: diorama de fieltro con conejo, zorro y búho. Primera lluvia: móvil cerámico suspendido con gotas y cuentas. Perfiles de composición y entrada diferenciados, no gate artístico aprobado.


Club terracota: galería de arquitectura escalonada, arco, relieves y tonos cálidos. Circo de papel: carpa, banderines, focas malabaristas y boleto recortado. Dos composiciones diferenciadas, 24 pilotos, 26 restantes, cero aprobados.

Arrecife feliz: mirilla submarina, banco de peces, corales, conchas y burbujas; 23 wrappers editables, composición, paleta y movimiento propios. 25 pilotos, 25 restantes, cero aprobados.

Olivos y piedra (20 wrappers), Crown Nocturne (30), Agua y paloma (17) y Álbum de una vida (14): 81 objetos nuevos, composiciones, paletas y perfiles de movimiento propios compartidos entre tarjeta y micrositio. 29 pilotos, 21 restantes, cero aprobados.
