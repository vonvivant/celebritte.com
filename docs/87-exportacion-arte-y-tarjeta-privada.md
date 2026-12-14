# 87 — Exportación artística de operador y tarjeta privada de invitado

Estado: 2026-12-14, v0.62.0, laboratorio NO-GO. Complementa [86](86-tarjetas-arte-publicado.md) y [23](23-tarjetas-compartir-calendario.md). Conserva los formatos SSR y HTML autónomo de Studio. No activa public/index.php.

## Formatos y rutas públicas

GET /public-event-lab/{perfil}/{evento}/card/{representación}. Las vistas artwork, artwork-print y las cuatro hojas adicionales reutilizan PublishedArtworkCard, proyección PUBLIC minimizada, canonical exacta, cuota, no-store/noindex y CSP sin red. Los botones de impresión son distintos de las descargas HTTP. El contenido que no cabe se rechaza, no se promete ajuste automático ni ausencia universal de clipping.

| Representación fija | Preset CLI | Hoja nominal | Raster |
|---|---|---|---|
| artwork-portrait | portrait | 540 × 960 CSS px | 1080 × 1920 px |
| artwork-square | square | 540 × 540 CSS px | 1080 × 1080 px |
| artwork-print | postcard | 100 × 150 mm | aprox. 300 dpi |
| artwork-print-landscape | print-landscape | 90 × 50 mm | aprox. 300 dpi |
| artwork-print-portrait | print-portrait | 50 × 90 mm | aprox. 300 dpi |

La postal conserva QR de 30 mm; las compactas usan QR nominal de 20 mm con quiet zone incorporada y área separada (lateral o inferior). Se comprueban dimensiones, imágenes, solapamiento y desbordamiento. No equivale a sangrado, imposición, papel ni escaneo de imprenta certificados.

## Descarga HTTP opcional

Añadir /download.pdf, /download.png o /download.jpg a una de las cinco representaciones fijas. Las rutas no se montan en producción. El adaptador público se inyecta explícitamente en PublicationLabBootstrap; sin él se devuelve 404 y no se ofrecen enlaces en el SSR. El cliente no controla ejecutable, directorio, HTML, argumentos, preset arbitrario ni URL de destino. La cuota de invitados se verifica antes de leer la publicación. El router obtiene snapshot autorizado, conserva identidad de ámbito, evento, revisión y versión de política, renderiza y vuelve a consultar con autorización fresca. Si se deniega, devuelve 404; si cambian identidad o hash del documento, 409; fallos del adaptador, 503. No devuelve bytes parciales; respuesta no-store/noindex/no-referrer, MIME y nombre de adjunto fijos, máximo 16 MiB. El PDF lleva un enlace URI; PNG/JPG no son clicables.

## Invitado privado

GET /guest-event-lab/{workspace32}/{event32}/card/artwork, artwork-portrait o artwork-square requiere cookie del invitado y grant vigente en PRIVATE/INVITE_ONLY. PdoPublishedEventReader usa snapshot y stillReadable mediante GuestArtworkBackend separado, nunca fallback a lectura pública. La URL de retorno /guest-view-lab contiene IDs de ámbito, no un bearer ni permiso por sí sola. El idioma de la tarjeta se negocia con Accept-Language acotado a ES/EN/PT y fallback ES. Proyección mínima sin QR, fotos de sección ni locks/grupos; título de historial genérico, pagehide limpia arte y deshabilita impresión, BFCache revalida. Los enlaces de formatos sólo aparecen tras lectura autorizada.

Las seis descargas privadas digitales (dos hojas, tres extensiones) requieren PrivateArtworkExporter inyectado independientemente del público. Antes y después de renderizar se revalida exactamente la misma sesión y grant, se compara identidad de ámbito/evento/revisión/política y hash de HTML. Se descartan bytes si falla el segundo control. La vista de invitado sólo muestra enlaces de descarga cuando recibe privateArtworkDownloads=true tras lectura autorizada. No hay QR privado ni entrega por correo. Las copias descargadas, impresas o capturadas no pueden revocarse; el enlace de retorno sí requiere autorización posterior. La hoja privada muestra una advertencia explícita. Queda pendiente la carrera posterior a la última lectura y su aceptación operativa.

## CLI y adaptador de procesos

Con checkout exacto, Python 3, Chromium, Playwright, Pillow y pypdf, obtener como operador una respuesta de arte recién autorizada, guardarla en directorio privado y utilizar:

```sh
python3 scripts/artwork-export.py respuesta.html tarjeta.pdf --preset portrait
python3 scripts/artwork-export.py respuesta.html tarjeta.png --preset print-landscape
python3 scripts/artwork-export.py respuesta-privada.html tarjeta.jpg --preset square --private-guest
```

El origen debe corresponder al preset; print-landscape/print-portrait requieren el QR autorizado de su hoja. El modo privado exige guest:true, preset digital exacto y ruta de retorno estricta sin query. Sin --private-guest se rechaza la proyección privada; con él se rechaza la pública o física. El enlace PDF de retorno privado se normaliza al origen HTTPS fijo y no incorpora sesión. El CLI compara el shell con el release, delimita JSON, rechaza claves duplicadas, reconstruye código confiable y escapa delimitadores. No es autoridad de acceso ni certifica autenticidad criptográfica de una respuesta archivada. No aceptar fuentes de usuarios como autorizadas. Chromium offline y sandbox por defecto, sin recursos remotos, output nuevo 0600, presupuesto, verificación de geometría, tipo, tamaño y enlace PDF. No usar HTML autónomo del Studio como entrada.

ProcessArtworkExporter es un adaptador Unix de laboratorio: rutas absolutas confiables configuradas por operador, spool privado 0700 fuera del webroot y lock estable 0600 precreado, flock no bloqueante de un proceso por spool, trabajo aleatorio y limpieza en finally. proc_open con argumentos fijos, sin shell ni secretos de entorno, GNU timeout 20 s y kill-after 2 s; jamás pasa el opt-out del sandbox. El operador debe verificar identidad dedicada, padres/ACL, permisos de binarios y release, aislamiento de navegador y red, cgroup para todos los descendientes, límites CPU/RAM/disco, descriptores heredados, eliminación tras crash, FPM/proxy/timeouts y capacidad concurrente antes de habilitar. El lock local no coordina varios hosts. No montar el CLI directamente, no ejecutar con privilegios elevados. CELEBRITTE_ISOLATED_QA_NO_SANDBOX=1 únicamente para fixtures aislados, nunca HTTP.

## Evidencia y gates

945 checks artwork y 1072 de invitados en V8 con DOM/base64 simulados, incluyen regresiones; generación cotejada. Fixture reducido Chromium: 21 archivos reales (15 públicos, seis privados; siete PDF de una página con URI y dimensiones verificadas, siete PNG y siete JPG), divididos en dos ejecuciones por límite temporal, casos negativos y no sobrescritura. QR de fixture 1×1, no escaneo real ni catálogo completo. Fuentes Python cotejadas por SHA. PHP 8.4.24 E_ALL: 23 checks de proceso con hijo sintético y fuentes exactas; 28 checks de descarga pública con router/renderer cotejados y dobles; 38 de arte/descarga privada con suite y renderer cotejados, fragmento de ruta y emisor reconstruido, dobles de cuota, DB y exportador. No equivale a ejecutar el runtime completo ni el proceso Chromium desde PHP. Suites de checkout completo versionadas, no ejecutadas integralmente.

No PHP 8.5, MariaDB, QA integral, instalación de worker aislado ni hosting aceptado; clon directo bloqueado por DNS. No se cambian migraciones ni public/index.php. DT-005/006/010/014/017/018/040/041/043/044/051/052/061 avanzan o reciben criterios de aceptación adicionales, ninguno cerrado. 50 bases y 150 combinaciones, 0 aprobadas comercialmente. Faltan entrega de invitaciones autorizada, revisión visual/fuentes/licencias, impresión/escaneo, concurrencia real, límites del worker y montaje. [70](70-estado-vigente.md).

## Continuación de entrega

[88](88-entrega-invitaciones.md) agrega entrega manual y correo genérico de invitación opcional, sin adjuntar PDF/raster ni publicar fecha principal. Se mantienen los gates de descarga, arte y worker; ningún archivo previamente descargado es revocable.
