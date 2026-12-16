# 06 — Studio, catálogo y experiencia

## 2026-12-16 — actualización de contrato

Studio incorpora búsqueda local por nombre/ID/familia, normalización de tildes, filtro por familia y contador de coincidencias. Mantiene visible el diseño activo aunque quede fuera del filtro; buscar o limpiar no altera el proyecto, historial ni autoguardado. Elegir otra plantilla conserva el contrato explícito de reemplazo. El smoke verifica navegación, cero resultados y preservación de edición. No es un nuevo diseño ni aprobación artística. 50 pilotos y 150 variantes; 0 aprobadas comercialmente.

## Motor de plantillas
JSON declarativo versionado validado cliente/servidor: template_id, schema_version, theme y typography tokens, assets licenciados, sections[], layouts por breakpoint, bindings, animations, accessibility, visibility y defaults. Bloques con ID estable, tipo registrado, propiedades tipadas, constraints, children y acciones permitidas. Nada de ejecución arbitraria. Migraciones reproducibles, conservar revisiones y preview; no actualizar publicado sin consentimiento. Separar datos de evento de diseño. Exportar/importar sólo esquema validado y recursos autorizados; nunca secretos o guest list.

Modo guiado y avanzado: drag/drop accesible, agregar/eliminar/duplicar/reordenar, propiedades, undo/redo, autosave CAS, historial/restauración, duplicar y desde cero, móvil/tablet/escritorio, preview fiel al renderer. Editar texto, fuentes/peso/espaciado/tamaño, posición/márgenes, color, fondos/degradados/texturas, foto/video/crop, marcos/iconos/capas, botones, animación, sobre/sello, música y secciones. Ajustes por breakpoint con límites; contraste, teclado, reduced-motion y audio tras gesto con pausa/volumen. Sin HTML/JS/CSS arbitrario ni IA.

Bloques: portada, sobre, monograma, texto, foto, galería, video, fecha, countdown, mapa, agenda, dress code, LookBook, música, playlist, RSVP, regalos, FAQs, compartir, mensajes, QR, mesa, menú, encuesta, trivia, álbum, agradecimiento, cápsula del tiempo. Preview simulado separado de operaciones reales. Colaboración con permisos/revisiones/conflictos; inicialmente CAS y aviso de conflicto o editor activo.

## Catálogo obligatorio al lanzamiento: 50 diseños base
| Familia | Cantidad |
|---|---:|
| Botánicas y naturales | 3 |
| Florales y románticas | 1 |
| Lujo y elegancia | 2 |
| Minimalistas y modernas | 2 |
| Vintage y retro | 2 |
| Cinematográficas | 1 |
| Viajes y aventuras | 1 |
| Fantasía y cuentos | 2 |
| Infantiles | 5 |
| Gaming y tecnología | 1 |
| Religiosas | 5 |
| Corporativas | 2 |
| Mediterránea | 2 |
| Editorial de alta costura | 3 |
| Rococó y barroco | 2 |
| Acuarelas artísticas | 3 |
| Japonesa y oriental | 1 |
| Astrología y zodíaco | 1 |
| Argentina y tradiciones regionales | 1 |
| Provenza francesa | 1 |
| Old Money | 1 |
| Disco y años 80 | 1 |
| Medieval y reinos | 1 |
| Rock, jazz y blues | 1 |
| Arquitectura y geometría | 2 |
| Circo y carnaval | 1 |
| Tropical y caribeña | 1 |
| Estacionales y festivas | 1 |
| **Total** | **50** |

Entregas internas acumulativas 12/25/40/50. NO lanzamiento comercial hasta 50 aprobadas, incluso si editor y pagos ya funcionan. No contar variantes de color ni traducciones como diseños base. Cada uno con nombre original, layout/animación/estética propia, demo sintética, ficha SEO, preview móvil/escritorio, accesibilidad, render tests, inventario/licencias. No copiar marcas, ilustraciones o contenidos de referencias. Objetivos adicionales 250+ familias tipográficas licenciadas, 150+ paletas, 60+ entradas, 100+ transiciones, 500+ fondos/texturas, 1.000+ iconos/adornos, 100+ sobres; cargar sólo fuentes/recursos necesarios.

## Definition of done
- Esquema válido, IDs y assets únicos/referenciados, responsive 320–1440px, teclado, contraste, reducción de movimiento.
- Todos los elementos editables mediante controles soportados, sin codificar nombres/fechas de clientes.
- Comparación visual, rendimiento, XSS, enlaces, derechos de fuentes/audio/media.
- Demo sin efectos reales; preview auténtico separado de publicación.
- Ficha original con title, description, canonical, OG, contenido diferencial y CTA; traducciones ES/EN/PT revisadas; no duplicados por color.
- Contador de catálogo cuenta sólo diseños aprobados con evidencia. Estado 0.3.0: cero plantillas funcionales.

## Actualización 0.4.0
Se conserva el gate de 310 diseños distintos, totalmente editables, ES/EN/PT. Este avance es de identidad/tenancy; catálogo sigue en cero diseños implementados y sin editor. No confundir perfiles o registros de evento con plantillas.

## Actualización 0.5.0
Incremento de infraestructura sin cambios en Studio o catálogo: 310 diseños totalmente editables desde primer lanzamiento comercial, ES/EN/PT, sin IA. Catálogo funcional sigue en cero; no se agregaron plantillas.

## Actualización 0.6.0
Sin cambio en catálogo/editor. Cero diseños funcionales; 310 plantillas editables, licencias y traducciones ES/EN/PT permanecen como gate de lanzamiento.

## Actualización 0.7.0
La cuenta interna será base para persistir borradores; OwnerDraftAccess es política pura inicial y no un editor ni repositorio. Demo anónima continúa prevista y separada. Cero diseños implementados; 310 editables y tres idiomas siguen gate.

## Actualización 0.8.0
Verificación interna acerca el flujo de dueño verificado para borradores, pero aún no hay editor, rutas ni catálogo operativo. Demo anónima independiente; 310 diseños desde lanzamiento.

## Actualización 0.9.0
Sesiones internas preparan acceso al futuro editor autenticado, pero no implementan borradores persistidos ni catálogo. Demo anónima separada; 310 diseños y tres idiomas permanecen gate.

## Actualización 0.10.0
Reset protege la identidad futura del dueño de borradores; no crea editor, plantillas ni publicación. Sin cambios al gate de 310 diseños totalmente editables y ES/EN/PT.

## Actualización 0.11.0
Agregar a Studio: panel Vista previa al compartir (metadatos independientes por perfil y evento) y Crear tarjeta (tipografía, colores, fondos, fotos, distribución, nombre y fecha; reutilizar diseño del evento). HTML inicial con estilo fijo y dos ratios digitales, tres formatos físicos nominales y QR embebido; falta sistema de bloques editable, PDF clicable/impresión, exportación PNG acompañada de link, márgenes, sangrado y QA. Los 310 diseños de invitación web siguen obligatorios; tarjetas no cuentan como diseños adicionales del catálogo. Ver 23.

## Actualización 0.12.0
Sin cambios al Studio o las tarjetas. El gate de identidad no sustituye cuotas de uploads, exportación QR/PDF, render, demo o catálogo, que deberán diseñarse por separado. Se mantienen 310 plantillas editables y prestaciones base de compartir.

## Actualización 0.13.0
Editor aún no conectado. Para guardar borradores, exportar tarjetas o editar meta tags deberán añadirse acciones CSRF explícitas y verificar permisos persistentes en cada mutación. No usar token de logout o preauth para estas operaciones. Sin cambios al catálogo.

## Actualización 0.14.0
El gateway prepara el futuro acceso autenticado al editor; no abre Studio ni cambia plantillas, tarjetas o exportación. Autorización y permisos por evento siguen pendientes.

## Actualización 0.15.0
Sin cambio visual ni de catálogo. El adaptador prepara autenticación de acceso; no autoriza editor, perfiles, tarjetas o exportaciones. Mantener gates de 310 plantillas.

## Actualización 0.16.0
Sin cambios a Studio, plantillas o tarjetas. El nuevo adaptador sólo prepara autenticación de cliente; acceder al editor exige autorización vigente por workspace/evento y rutas todavía pendientes.

## Actualización 0.17.0
HTML inicial de login/logout sin diseño definitivo ni acceso a Studio. No contabilizar formularios como plantillas del catálogo. Editor, tarjetas, exportación, imágenes sociales y 310 diseños siguen en su ruta de vuelo.

## Actualización 0.18.0
Router de identidad no implementa Studio ni editor. Mantener 310 diseños editables y separación de autorización por recurso; ninguna plantilla nueva en este incremento.

## Actualización 0.19.0
Agregar bloques opcionales Cronograma y Wishlist a la invitación (visibilidad explícita, datos aprobados y publicados). Panel privado gestiona contenido; el editor define estilo y composición; distinguir mensajes privados de deseos públicos aprobados. No publicar automáticamente goals económicos, lista de invitados o estados de lectura. Catálogo 310 diseños intacto.

## Actualización 0.20.0
Bootstrap de identidad no implementa Studio, panel del organizador, tarjetas o catálogo. Conserva las 310 plantillas y los bloques de agenda/wishlist previstos.

## Actualización 0.21.0
Identidad ensamblada internamente, sin acceso a Studio o editor. Los 310 diseños, agenda, wishlist y tarjetas mantienen alcance; no hay plantillas nuevas.

## Actualización 0.22.0
Sin cambios al editor, tarjetas, catálogo o bloques de agenda/wishlist. Autenticación de laboratorio no otorga autorización de recursos; siguen pendientes Studio y 310 diseños.

## Actualización 0.23.0
Sin cambios a Studio, tarjetas, editor o catálogo de 310 diseños. Aprovisionamiento de identidad no concede acceso ni habilita publicación.

## Actualización 0.24.0
No se habilitó Studio, demo, media ni catálogo. El inventario cerrado de dos archivos sólo corresponde a esta versión bloqueada; los futuros assets requieren contrato de release revisado. 310 diseños intactos.

## Actualización 0.25.0
Sin cambios a Studio, tarjetas ni catálogo de 310 diseños; despacho exclusivo de identidad aún no público.

## Actualización 0.26.0
Sin cambios a Studio, tarjetas, catálogo o panel. La auditoría cubre identidad/tenancy inicial, no revisiones o assets de plantillas.

## Actualización 0.27.0
Sin cambios de Studio, tarjetas o catálogo. Los contratos de columnas auditados no incluyen assets, revisiones, editor o wishlist persistente.

## Actualización 0.28.0
Sin cambios de Studio, diseños o tarjetas. El auditor sólo cubre esquema 001 y ledger; no acredita almacenamiento de revisiones o assets.

## Actualización 0.29.0
Sin cambios a Studio, assets o plantillas. La cuenta de login/logout no dispone de grants para editor o panel; diseñar credenciales y permisos propios cuando se integren.

## Actualización 0.30.0
Sin cambios al editor, assets o 310 diseños. El laboratorio sólo cubre fundaciones de identidad, no Studio o catálogo.

## Actualización 0.31.0
Primer lote interno de 12 pilotos renderizados con 12 composiciones/estéticas y orden de secciones distintos, 8 bloques iniciales cada uno, edición de textos, composición, 4 colores, fuentes del sistema, espaciado/radio, imágenes locales, reordenar/agregar/duplicar/eliminar, undo/redo y export JSON. 35 familias/310 objetivo, 298 por crear, 0 diseños comercialmente aprobados. No se cuenta variante de color como base. Cuenta regresiva, cronograma, galería y wishlist son bloques visuales simples; RSVP/deseos simulados. Falta editor completo (capas, drag/drop, animaciones, música, media y bindings/visibilidad, importación validada, persistencia), ES/EN/PT, fichas SEO, revisión a11y/licencias/visual. Ver 43.

## Actualización 0.32.0
Priorizar dirección artística de alta calidad y originalidad, referencias InvitArte como piso, no copia. Cuatro pilotos refinados, ilustraciones vectoriales propias botánica/floral con control visible/oculta; no contar como nuevos diseños. Nuevo gate de revisión visual, tipografía, ritmo, recursos, responsive, edición y licencias, ver 44. 12/310 pilotos, 0 aprobados.

## Actualización 0.33.0
Meta 50, hitos 12/25/40/50 de pilotos, 0 aprobados. Cada brief tiene composición, arte y movimiento distintos; edición completa sigue pendiente. Ver 45.


## Actualización 0.34.0
Meta vigente: 50 diseños, hitos 12/25/40/50; 12 pilotos, 38 pendientes, 0 aprobados. Las metas anteriores son históricas. Gate artístico vigente: seis criterios 0–5, mínimo 27/30 y ninguno inferior a 4, revisión humana y gates técnicos/licencias adicionales. Sin nueva validación Chromium/PHP ni producción.


## Actualización 0.35.0 — niveles de riqueza visual
Cada base tiene tres perfiles: minimalista, intermedio y avanzado. Meta 50 bases únicas y hasta 150 presentaciones, no 150 bases. Studio piloto: selección reversible en estado local, conserva textos, imágenes, paleta y bloques; exportación JSON incluye density y motion. Intermedio por defecto; avanzado añade capas decorativas y animaciones CSS acotadas, con apagado explícito y prefers-reduced-motion. Son prototipos compartidos, no tres direcciones artísticas finales por base. Pendientes: recursos temáticos originales por nivel, coreografía de apertura y scroll, transiciones específicas, tarjeta coherente, QA 36 variantes piloto y 150 finales, rendimiento móvil, accesibilidad y revisión humana. No desplegar.


## Actualización 0.36.0 — arte temático avanzado
Los 12 pilotos reciben motivos vectoriales propios de geometría fija y 12 entradas animadas diferenciadas por composición. Se reemplazan los glifos decorativos compartidos por SVG DOM sin markup de usuario; 16 motivos acotados en márgenes, animaciones finitas, sin red. Conserva niveles, controles de ornamento y movimiento reducido. No equivale a ilustración comercial final, apertura cinematográfica, scroll coreografiado ni validación visual. Pendiente Chromium, PHP, contraste, edición, rendimiento y revisión humana; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobados, NO-GO.

## Actualización 0.37.0
0.37.0: vista previa de tarjeta y apertura explícita en los 12 pilotos, con contenido y tema compartidos; 50 bases objetivo, 38 pendientes, 0 aprobadas. Sin publicación ni nuevas pruebas de navegador. Tarjeta diferenciada por composición y nivel de detalle; comparte título, introducción, fecha, lugar, paleta y tipografía. No incluye foto ni QR aún.


## Actualización 0.38.0 — transiciones de recorrido
Se preserva la tarjeta/apertura explícita de 0.37.0 (384209d) y su foco. Studio incorpora control independiente de transiciones, efecto de entrada al abrir en avanzado y desplazamientos breves por composición al llegar a secciones; IntersectionObserver de un uso por sección y desconexión al reconstruir. No se oculta contenido; minimalista sin scroll animado, intermedio suave, avanzado temático. Respeta apagado global y reduced-motion. 50 bases / 150 presentaciones objetivo, 12 pilotos / 36 variantes, 0 aprobados. Sin nueva ejecución Chromium/PHP ni aprobación humana; no desplegar.


## Actualización 0.39.0 — demostración botánica
Herbario de amor dispone de un estudio artístico HTML independiente en `studio/demos/herbario-de-amor.html`, enlazado desde el Studio. Tres niveles, geometría vectorial original, apertura explícita, navegación y RSVP simulado sin persistencia ni red. Prueba local de la demo en Chromium: 12 combinaciones de 390/1100 px, tres niveles y dos preferencias de movimiento; apertura, foco, reset, ausencia de overflow global y solicitudes HTTP(S). No se reejecutó el Studio integrado ni PHP. La demo no es todavía el renderer editable de producción, no incrementa el catálogo y no acredita aprobación artística ni publicación. 50 bases objetivo, 12 pilotos, 36 presentaciones piloto y 0 aprobaciones. NO-GO.


## Actualización 0.40.0 — catálogo tipográfico ampliado
Inventario Fontsource fijado por blob: 2.192 familias/IDs publicados, 2.183 paquetes estáticos y nueve sólo variables; 16 pilas locales como fallback. Selector buscable, dos fuentes independientes y controles globales de peso, cursiva, escala, tracking, interlineado y alineación; tarjeta y micrositio comparten estado. Las familias no instaladas aparecen deshabilitadas. Instalador npm opt-in por IDs o --all, versiones fijadas, sin scripts, licencias permitidas y textos conservados, CSS local bajo demanda; preview generado separado con CSP de mismo origen. No se descargaron paquetes en esta sesión por falta de red del entorno; no se acredita cobertura real ni QA Chromium/PHP. Pendientes licencia individual, instalación completa, cobertura ES/EN/PT, editor por elemento, exportación, rendimiento y revisión humana. NO-GO. Ver docs/48-tipografias.md.


## Actualización 0.41.0 — colores RGB y recientes
Selector reutilizable para todo campo de color del Studio (fondo, texto, acento y tarjetas): paleta nativa, HEX y RGB entero 0–255, validación y aplicación explícita. Historial compartido de hasta 30 colores distintos, más recientes primero, normalización HEX, sin registrar valores iniciales ni cambios de plantilla/undo. Persistencia local por navegador/origen mediante localStorage, alternativa en memoria si falla; borrar historial manualmente. No sincroniza cuentas ni incluye historial en JSON del evento. Pruebas preparadas, comprobación estática únicamente; no se acredita QA Chromium/PHP. Pendiente integración por elemento, capas artísticas y producción. NO-GO. Ver docs/49-colores-rgb.md.

## Actualización 0.42.0
Studio local: fotografía compartida y encuadre editable; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Marco automático por composición o arco, óvalo, rectangular, circular; ajuste cover/contain y posición en dos ejes. La tarjeta permite ocultar la foto sin eliminarla del micrositio. Estado editable y undo previsto.


## Actualización 0.43.0 — rueda cromática RGB
Por pedido del usuario se reemplaza el selector nativo por rueda cromática completa (tono/saturación) y plano bidimensional de saturación/luminosidad, estilo selector gráfico de diseño, sin sliders. Clic/arrastre aplica al completar gesto; teclado, RGB y HEX siguen disponibles; cancelación restaura valor aplicado. Se conservan los 30 recientes únicos y persistencia local, sin registrar movimientos intermedios. Componente común para fondo, texto, acento y tarjetas; futuro arte por capas pendiente. Se preserva fotografía/encuadre de 0.42.0. Pruebas de navegador ampliadas, no ejecutadas; sin nuevas aprobaciones ni despliegue. Ver 49. NO-GO.


## Actualización 0.44.0 — arte botánico editable
Herbario de amor incorpora dos ilustraciones vectoriales proporcionales compartidas por portada y tarjeta, con capas independientes de follaje, flores y destellos, seis campos nuevos de estado, rueda cromática RGB/HEX y 30 recientes. Minimalista sin atlas, intermedia seis ramas/dos flores, avanzada catorce ramas/ocho flores/32 destellos si están habilitados. Animaciones finitas y movimiento reducido. Se conserva fotografía/encuadre y tipografía. El SVG sigue siendo fijo y no permite editar cada pétalo ni posición. Sintaxis JS comprobada; prueba Chromium preparada, no ejecutada. 50 bases objetivo, 12 pilotos, 36 variantes y cero aprobaciones. No desplegar. Ver 51.

## Actualización 0.45.0
Studio local: cuatro láminas temáticas originales adicionales; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Cuatro composiciones con lámina SVG propia en tarjeta y portada; escala y opacidad editables, niveles intermedio/avanzado, ocultable. Herbario conserva sus capas independientes.

## Actualización 0.46.0
Studio local: doce pilotos con arte temático, 50 bases objetivo, 38 pendientes y 0 aprobadas. Siete láminas adicionales en tarjeta y portada: editorial, postal, cine, cohete, arcade, vitral y arquitectura. Escala y opacidad existentes visibles en once estilos; Herbario mantiene sus capas RGB independientes.


## Actualización 0.47.0 — inspector de objetos botánicos
Herbario: 54 objetos estables, desplazamiento X/Y, escala, rotación, opacidad, orden relativo por lado, visibilidad, movimiento y color con rueda RGB/HEX y 30 recientes. Herencia de capa, reset por objeto, undo/redo y exportación JSON; tarjeta y portada comparten estado. Se conserva íntegra la colección de doce pilotos con arte temático de 0.46.0. Sin arrastre directo ni edición de pétalos. Sintaxis y DOM simulado comprobados para el atlas; prueba Chromium preparada no ejecutada. 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Ver 54. NO-GO.

## Actualización 0.48.0
Studio local: 219 objetos vectoriales adicionales y 54 botánicos previos; 50 bases objetivo, 12 pilotos, 38 pendientes, 0 aprobadas. Inspector de once láminas: posición, rotación, escala, opacidad, orden, color, visibilidad, herencia y reset. Herbario conserva inspector anterior. Los grupos raíz son unidades; no editor de cada nodo interno.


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


## Actualización 0.57.0 — duplicación experimental
Copias de SVG propio con IDs y overrides independientes, desplazamiento acotado, máximo 54 copias por estilo, historial atómico y estado compartido tarjeta/micrositio. Excluye bloqueados. No clona grupos como entidad ni permite eliminar copias individualmente aún. Prueba lógica preparada; ejecución, integración y QA real pendientes. Sin nuevas plantillas ni aprobaciones. NO-GO.


## Actualización 0.58.0 — eliminación de copias
Elimina únicamente copias visibles desbloqueadas seleccionadas; conserva originales, limpia overrides y referencias a grupos, disuelve grupos de menos de dos miembros y registra una operación de historial. Sin eliminación de originales ni copias ocultas desde capas. Prueba lógica preparada; ejecución y navegador pendientes. NO-GO.


## Actualización 0.59.0 — escala grupal experimental
Botones ±10% sobre selección visible desbloqueada dentro de un único SVG. Escala uniforme y desplazamiento de pivotes alrededor de su media; se rechaza toda operación fuera de límites, con redondeo entero. Una entrada de historial. No cruza atlas, no hay tiradores grupales ni rotación grupal. Prueba lógica preparada, ejecución y QA navegador pendientes. NO-GO.


## Actualización 0.60.0 — rotación grupal experimental
Botones ±15° en una selección visible desbloqueada de un único SVG; pivote medio, inversión angular en atlas reflejado, rechazo conjunto de límites y una entrada de historial. Conserva escala, duplicación y borrado. No hay tiradores, transformación entre atlas ni imán grupal. Prueba lógica preparada; ejecución integral pendiente. NO-GO.


## Actualización 0.61.0 — alineación y distribución experimental
Alineación por pivotes X/Y y distribución equidistante de pivotes X/Y (mínimo tres miembros), en un único SVG, selección visible desbloqueada, rechazo atómico fuera de límites, historial único. No equivale a distribución por huecos entre bordes ni alineación entre atlas. Rotación y escala grupal por botones conservadas. Pruebas preparadas, no ejecutadas; sin nuevas bases ni aprobación comercial. NO-GO.


## Actualización 0.62.0 — imán grupal y runner
Arrastre conjunto con guías de bordes/centros de la unión de selección en un único SVG; excluye miembros seleccionados de candidatos, tolerancia previa de seis píxeles CSS, límites comunes, Alt libre y limpieza al cancelar. Entre atlas sigue libre. Runner separado scripts/test-studio.sh para sintaxis y seis suites lógicas; --browser ejecuta suites restantes. Preparado, no ejecutado en este entorno. Sin nuevas bases ni aprobaciones. NO-GO.


## Estado del organizador — v0.62.0 (QA)
RSVP, cronograma y wishlist: núcleos PHP aislados, 49 comprobaciones aprobadas con PHP 8.4.24 y blobs cotejados. Ver [31-panel-organizador.md](31-panel-organizador.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No se modifica el contrato de este documento ni se habilita publicación, persistencia, autorización o correo. Gates pendientes; NO-GO.


## Estado vigente del organizador — v0.62.0
Autorización de propietario y composición interna del dashboard; 120 comprobaciones PHP aisladas aprobadas. Consultar el estado vigente y sus límites en [31-panel-organizador.md](31-panel-organizador.md), [10-qa-operaciones.md](10-qa-operaciones.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). Los contratos de este documento se conservan. No se habilitan rutas, DB ni SMTP. NO-GO.


## Requisito transversal vigente — PHP 8.5
PHP 8.5.x de 64 bits es obligatorio en desarrollo, QA y producción. Runner y preflight lo exigen; 10 pruebas de política aprobadas en PHP 8.4.24, evidencia histórica, no certificación 8.5. Ver [10-qa-operaciones.md](10-qa-operaciones.md), [14-hostinger.md](14-hostinger.md) y [12-deuda-tecnica.md](12-deuda-tecnica.md). No cambia el contrato funcional ni acredita despliegue. NO-GO.


## Inventario histórico — 14 pilotos
Villa Limone (Mediterránea, 32 wrappers SVG) y Atelier marfil (Editorial alta costura, 23) agregados a studio/catalog-plan.json y studio/pilot.html. 14/50 pilotos, 36 por crear, 42 variantes piloto codificadas, 328 objetos raíz estimados por inventario previo+55 nuevos, cero aprobadas. Tarjeta y micrositio comparten cada arte; tres niveles, paletas y animación diferenciados. QA aislado de arte a 320/1100 px; integración completa y revisión artística pendientes. Duplicación usa traslación visual común; 15 checks de lógica. [Inventario y gates vigentes](70-estado-vigente.md).


## Incremento anterior — 16 pilotos

Grulla de papel (22 wrappers SVG) y Estancia del sur (29): fragmentos exactos cotejados, Chromium aislado a 320/1100 px, límites geométricos y unicidad de IDs. Factory real de 15 láminas ejecutada en V8 con DOM simulado: 7076 aserciones de estructura/atributos/transformación/determinismo, 325 wrappers vectoriales recontados; 54 botánicos son evidencia histórica (379 total estimado). JavaScript completo compilado; inventario de 50 conceptos, 16 estilos/perfiles y órdenes de ocho bloques únicos, 34 pendientes y 0 aprobados. Regresiones de navegador ampliadas por inventario compartido, no ejecutadas integralmente. Sin gate artístico, contraste integral ni aprobación comercial. [Colección](45-coleccion-premium.md) y [gates](70-estado-vigente.md).

## Importación y recuperación local

Recuperación v1 de exportaciones actuales mediante selector JSON. Se conserva el estado previo en historial de undo y se revalida el catálogo, referencias y fotos antes de reemplazar. [Contrato de importación local](73-importacion-studio.md). Persistencia, migración de versiones anteriores, exportación final y aceptación completa pendientes.

## Incremento histórico — 18 pilotos

Carta de obsidiana (20 wrappers) y Meridiano (43) incorporan arte original, perfiles, paletas, composición y movimientos propios, compartidos por tarjeta/micrositio. Los fragmentos exactos se verificaron en Chromium aislado a 320/1100 px (cuatro casos); la factory de 17 láminas pasó 10.115 aserciones estructurales en V8 con DOM simulado, 388 wrappers recontados. JavaScript completo compilado. 18 pilotos, 32 por implementar, cero aprobados. Gate artístico, contraste, licencias y QA integral pendientes.

Duplicar una sección ahora revalida el presupuesto agregado de imágenes antes de modificar historial, IDs o estado. Ocho casos en V8 con cabeceras PNG sintéticas (límite, referencia extraña, sección sin imagen, datos inválidos y ausencia de mutación). Regresión Chromium con PNG reales preparada, no ejecutada en esta intervención.

## Incremento anterior — 22 pilotos

Marea de perlas (28), Vinilo privado (27), Bosque de bolsillo (22) y Primera lluvia (18): cuatro composiciones, paletas y perfiles de movimiento propios con 95 nuevos wrappers originales. Fragmentos SVG exactos verificados en Chromium aislado a 320/1100 px (ocho casos); 12.257 aserciones de factory V8 con DOM simulado sobre 21 láminas, 483 wrappers recontados; JavaScript completo compilado. 22 pilotos, 28 por implementar, cero aprobados. No acredita QA integral ni aprobación artística.

Copia de recuperación local explícita de una sola ranura mediante IndexedDB, con guardar/reemplazar, recuperar y eliminar. No autoguardado, sincronización, cifrado ni recuperación automática; no se modifica edición al borrar. Revalida esquema y presupuesto de imágenes, espera confirmación de transacción y protege contra restauración obsoleta. 12 escenarios aislados en Chromium con IndexedDB/editor/importador simulados; JS completo compilado. Prueba integral con almacenamiento real preparada pero no ejecutada: navegación HTTP/file bloqueada en este entorno. No equivale a persistencia de servidor.

Autoguardado local voluntario, desactivado al abrir, ranura independiente de la copia manual, debounce 1,5 s después de edición/undo/redo, validación de esquema y fotos, confirmación de transacción, CAS por token, tombstone al eliminar y detención ante conflicto. No restaura automáticamente; exige recuperar/eliminar una copia de otra sesión antes de activar. Cambio/restablecimiento de plantilla e importación desactivan el autoguardado. [78](78-autoguardado-studio.md).


## Incremento anterior — 24 pilotos

Club terracota (22 wrappers) y Circo de papel (18) añaden composiciones originales, arte editable, perfiles de movimiento y estilos compartidos entre tarjeta y micrositio. Factory V8 con DOM simulado: 13.062 aserciones de estructura/atributos/determinismo/transformación sobre 23 láminas, 523 wrappers recontados. Esquema de importación: 78 aserciones sobre 24 bases y rechazos. JS completo compilado; regresión Chromium ampliada, no ejecutada. Sin aceptación artística ni visual integral.

Historial undo/redo: máximo 16 estados y presupuesto estimado de 32 MiB de payload UTF-16 serializado por pila (hasta 64 MiB entre ambas; no es límite de heap). Cada snapshot se clona y su tamaño se cachea mientras permanece inmutable. Se descartan los más antiguos; un estado individual que excede el presupuesto vacía la pila destino para no conservar una secuencia discontinua. Al restaurar se invalida el tamaño cacheado. No afecta la copia manual ni el autoguardado. 12 comprobaciones V8 de límites, evicción, independencia y undo/redo; JS completo compilado. Integración de navegador pendiente. Ver [73](73-importacion-studio.md).


## Incremento anterior — 25 pilotos

Arrecife feliz: mirilla submarina, banco de peces, corales, conchas y burbujas; 23 wrappers editables, composición, paleta y movimiento propios. 25 pilotos, 25 restantes, cero aprobados. 13.740 aserciones de factory V8 con DOM simulado sobre 24 láminas, 546 wrappers recontados; 80 aserciones del importador sobre 25 bases y rechazos. JavaScript completo compilado. Prueba geométrica Chromium ampliada, no ejecutada; gate artístico y QA integral pendientes.

Grupos guardados: añadir/quitar selección de un grupo existente, sin robar miembros ajenos, truncar ni aplicar parcialmente; sólo objetos visibles y no bloqueados para las operaciones de membresía. Máximo 54 miembros al crear/ampliar y 27 grupos; al quedar menos de dos, se disuelve sin borrar objetos ni modificar locks. Un cambio de historial por operación, formato v1 sin cambios. Se conservan grupos grandes previamente importados, que pueden reducirse. 18 comprobaciones V8 del planificador; regresión browser ampliada, no ejecutada.

Exportación local de la vista actual (tarjeta o micrositio) como HTML autónomo, desde el Studio. Conserva textos, colores, ilustraciones SVG, transformaciones y fotos locales; elimina botones, guías, IDs y metadatos de edición, fuerza movimiento desactivado, verifica el esquema y decodifica imágenes, rechaza cambios de revisión/modo durante la validación. CSP sin scripts ni red, lista positiva de elementos/atributos, CSS fijo, hasta 16 MiB; impresión desde navegador (sin formato físico certificado). No publica, no concede acceso, no ejecuta RSVP, no incluye QR ni enlaces activos; fuentes de biblioteca no embebidas, posible fallback, tamaños tipográficos explícitos se conservan desde el preview. JSON compacto ahora valida esquema y límite de 13 MiB antes de descargar. [80](80-exportacion-html-local.md).


## Incremento anterior — 29 pilotos

Olivos y piedra (20 wrappers), Crown Nocturne (30), Agua y paloma (17) y Álbum de una vida (14): 81 objetos nuevos, composiciones, paletas y perfiles de movimiento propios compartidos entre tarjeta y micrositio. 29 pilotos, 21 restantes, cero aprobados. 15.859 aserciones estructurales de factory V8 con DOM simulado y compatibilidad de atributos de exportación sobre 28 láminas, 627 wrappers recontados; 88 aserciones de importación para 29 bases y rechazos. Ocho casos de fragmentos SVG exactos en Chromium aislado 320/1100px; se corrigió un recorte de ramas de olivo y se reejecutaron los ocho (hash fragmento final 7bff246478f8cac2cead6be1a4eeaf1a113a4b46). JS completo compilado. Sin aceptación del Studio integral ni aprobación artística.


## Incremento: cuatro nuevas composiciones

Jardín secreto (21 wrappers), Opalina (25), Huellas gigantes (25) y Trazo futuro (32): 103 objetos raíz SVG originales, paletas, composiciones y movimiento propios; edición de objetos y vistas compartidas tarjeta/micrositio. 33 pilotos, 17 por implementar, cero aprobados. Fragmento exacto e8d608f49c38cc90801d3dcfc36aa0f9b84cd578: ocho comprobaciones geométricas Chromium aislado 320/1100 px, tras corregir ancho de selección de trazos verticales. JS completo compilado en V8, 33739 aserciones de factory con DOM simulado, 730 wrappers vectoriales recontados, 3337 nodos comprobados contra la lista de atributos de exportación; 96 aserciones de importación. QA integral del Studio y gate artístico 27/30 pendientes; no son aprobaciones comerciales.


## Incremento: cinco nuevas composiciones

La casa de las rosas (20 wrappers), Ballet de nubes (21 wrappers), Tren de caramelo (31 wrappers), Nido de lino (25 wrappers), Pan y espiga (28 wrappers): 125 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 38 pilotos, 12 por implementar, cero aprobados. JS completo compilado; 40673 aserciones de factory en V8 con DOM simulado, 855 wrappers recontados en 37 láminas, 4029 nodos validados contra atributos de exportación y 106 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas cinco bases; aceptación artística y QA integral pendientes.


## Incremento: hito 50 bases piloto

Sueños de tinta (28 wrappers), Satín eléctrico (29 wrappers), Aurora real (25 wrappers), Cuento de liebres (22 wrappers), Pequeño sol (27 wrappers), Capilla de lino (26 wrappers), Jardín de fe (25 wrappers), Dos anillos (18 wrappers), Última página (28 wrappers), Materia (21 wrappers), Solsticio (23 wrappers), Máscara de Venecia (25 wrappers): 297 objetos raíz SVG originales, composiciones, paletas y perfiles de movimiento propios. 50 pilotos codificados, 0 por implementar como base, cero aprobados comercialmente. JS completo compilado; 52675 aserciones de factory en V8 con DOM simulado, 1152 wrappers recontados en 49 láminas, 5299 nodos validados contra atributos de exportación y 130 aserciones de importación. Se amplió la prueba geométrica Chromium, no ejecutada para estas doce bases; aceptación artística y QA integral pendientes. Los tres niveles son perfiles de las bases, no 150 plantillas aprobadas.


### Corrección geométrica de Materia y Pequeño sol

Geometría aislada Chromium: Materia y Pequeño sol reprobaron inicialmente por y mínima -9 y -2,576; se corrigieron altura del bloque central y unión tronco/frondas, respectivamente. Cuatro combinaciones aprobadas (320/1100 px, 21/27 wrappers únicos, bounds finitos y sin overflow). Fragmento cotejado con Git 6cd63bef3dd452e0dbc2872283cbb63ebbc6e8b4. El recuento de objetos no cambia; los otros quince pilotos de los dos últimos lotes requieren ejecución de su prueba geométrica; no es QA integral ni aprobación artística.


## Incremento: transformación grupal directa

Tiradores grupales: cuadrado escala uniforme y círculo gira la selección de dos o más objetos desbloqueados dentro de un único SVG. Pivotes locales congelados, Shift cuantiza a 15°, límites atómicos, borrador inválido restaura todos; un gesto válido produce una entrada de historial, cancelación no escribe. Atlas derecho usa matriz local; selección entre atlas conserva botones/arrastre sin tirador común. El exportador HTML elimina los controles. 13 comprobaciones de aritmética ejecutadas en V8 sobre funciones exactas y compilación JS completa; aceptación de interacción Chromium pendiente. DT-013/014/041 siguen abiertas.


Persistencia privada de revisiones sin fotos implementada en laboratorio; contrato, límites y evidencia en [73 — Importación y persistencia](73-importacion-studio.md) y estado 70. Pendientes media, HTTP, DB y QA.


Vista de invitado generada desde Studio implementada en laboratorio; [contrato y evidencia](13-contrato-publicacion.md). QA visual y montaje pendientes.

## Invariantes del manifiesto servidor

`scripts/studio-manifest.py` rechaza inconsistencias mediante excepciones explícitas, no assert desactivables. Coteja schema/target, IDs y estados del catálogo, metadata de cada piloto, correspondencia exacta de proyectos y estilos únicos, antes de escribir. Recuento desde fuente real: 50 proyectos, 50 estilos, 1206 objetos raíz, salida idéntica al manifiesto versionado. 19 pruebas de guards con fixture, no aprobación visual. Conserva requisitos de edición, geometría, accesibilidad, interacción y aprobación comercial.

## Tarjetas derivadas del tema publicado

PublishedCardTheme valida bg/ink/accent/paper como colores hex y mark/kicker/date/place como texto UTF-8 acotado; PublicCardDocument usa la revisión publicada, título y descripción autorizados en cinco formatos de laboratorio. No incorpora todavía las capas vectoriales, fuentes completas, fotos/encuadres ni edición independiente de tarjeta en la exportación. No se considera aprobación artística ni prueba de dimensiones físicas. El objetivo vigente es 50 diseños base; las referencias antiguas a 310 son históricas.

## Incremento — coherencia artística del publicado

La tarjeta artística pública reutiliza geometría, overrides, copias, colores, densidad, tipografía/fallback y foto del renderer de Studio. Las 50 bases codificadas y sus 150 variantes existentes se ejercitan con DOM simulado; no se añaden nuevas bases ni se aprueba calidad por conteo. Postal QR separada con formato nominal 100 × 150 mm y control de desbordamiento. El PDF final, impresión real y fidelidad visual frente a referencias permanecen pendientes. [86](86-tarjetas-arte-publicado.md).

## Hojas artísticas y exportación de operador

El catálogo permanece en 50 bases y 150 combinaciones. Hojas públicas 9:16/1:1 comparten la geometría del renderer; CLI produce PDF/PNG/JPG de hojas nominales, no una nueva plantilla ni aprobación visual. Conservar revisión individual, fuente final y fidelidad entre Studio, web e impresión.

Ver [87](87-exportacion-arte-y-tarjeta-privada.md).

Las cinco hojas públicas y dos privadas digitales no son nuevas bases. El exportador comparte el renderer de release y rechaza contenido que desborda; las compactas requieren aprobación de legibilidad/QR y papel por separado. No se certifican fuentes, DPI físico ni apariencia por las pruebas sintéticas.
