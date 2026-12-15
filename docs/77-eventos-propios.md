# 77 — Gestión de eventos propios

Estado: capacidad opcional de laboratorio, sin publicación. 001 intacto.

## Operaciones privadas

- GET /owner-events/{workspace}: lista los eventos cuyo owner_user_id es el usuario verificado, con id, slug, title, lifecycle, visibility y version decimal de policy_version; eventCsrf independiente. Sin dirección de email, token, metadata de invitados ni derechos.
- POST /owner-events/{workspace}: csrf, op=create, version=0, slug y title; ID aleatorio de 16 bytes, DRAFT/PRIVATE, index_opt_in=0, policy_version=1. Hasta 500 eventos por workspace incluyendo archivados; slug único por workspace. Respuesta 200 con result=CREATED/id/version.
- POST /owner-events/{workspace}/{event}: csrf, op=update, version positiva y slug/title; o op=archive y version sin otros campos. Sólo DRAFT, PRIVATE e index_opt_in=0. CAS incrementa policy_version. No borrar datos ni liberar slug por archivo. Respuesta 200 UPDATED/ARCHIVED.
- Slug ASCII 1–80, minúsculas/dígitos y guiones simples; título UTF-8 de 1–200 caracteres visibles, sin controles/formato Unicode. No se acepta actor, lifecycle, derechos, publicación o visibilidad.
- GET sin cuerpo. POST form-urlencoded máximo 4096 bytes, campos exactos, CSRF de sesión owner_event_mutation, Origin canónico, cuotas de organizador. 404 para ámbito denegado/inactivo y ruta no habilitada, 400 formato inválido, 409 conflicto/límite, 429 cuota, 503 resultado incierto. No reintentar a ciegas.

## Autorización y ensamblaje

PdoOwnerEvents resuelve sesión vigente, usuario ACTIVE verificado, OWNER activo y workspace. Listado en snapshot read-only; mutación bajo lock de workspace/usuario/membresía/sesión y del evento cuando existe. Todo creador soportado debe respetar ese lock. Casos concurrentes, deadlocks, grants mínimos y paginación requieren aceptación real. Listado falla si excede 500, sin truncar silenciosamente.

OrganizerBootstrap::assemble(..., ownerEvents: true) habilita la capacidad, false por defecto. Studio/owner-events.html necesita contexto explícito data-lab-path con /owner-events-lab/{workspace}; sólo fixture loopback lo monta. No se monta en public/index.php. Se reservan organizer, organizer-lab, owner-events y owner-events-lab para altas de perfiles; auditar colisiones preexistentes. No se concede acceso a invitados, publicación, cobros ni colaboradores. Cambio de privacidad/publicación y revisiones tendrán contrato independiente.

## Evidencia y aceptación

48 comprobaciones PHP de dominio/PDO simulado y 27 de router real con backend sintético, PHP 8.4.24 E_ALL, hashes Git de código, suites y dependencias cotejados. Smoke Chromium sobre HTML exacto y fetch simulado: crear, editar, conflicto, archivo confirmado, texto literal, móvil 320px y revocación. Regresiones de identidad/CSRF, PHP loopback con navegador y ejercicio SQL ampliadas, no ejecutadas todavía; sin aceptación PHP 8.5/MariaDB.

El lab SQL prepara un segundo evento sintético, duplicate slug, aislamiento A/B, CAS y archivo. No ejecutar en producción. Faltan aceptación 8.5/MariaDB, acceso/navegación real, integración del editor persistente, permisos colaboradores, paginación, auditoría ampliada, retención y publicación. NO-GO.


## Incremento: recuperación privada de borradores

Recuperación de evento archivado privado: POST op=restore, versión CAS y sin campos adicionales, exige OWNER verificado, sesión vigente, ARCHIVED/PRIVATE/index_opt_in=0 bajo lock; restaura a DRAFT, incrementa policy_version y conserva slug/datos. Nunca publica ni concede derechos. UI con confirmación; oculta snapshot y CSRF anteriores durante recarga. Fixture, pruebas PDO/router/browser y ejercicio MariaDB ampliados; compilación JS completa aprobada. Pruebas PHP/browser integrales pendientes de ejecución; no habilitar producción.


Evidencia posterior: suite owner_events.php ejecutada localmente sobre las clases exactas verificadas por hashes 10f7dc9057861675a869010c9930750fd16c8c89 y d3e2a8399b0568660ae4a5d225b8686f1649db6b. La primera ejecución detectó un fixture de ausencia que esperaba DRAFT en vez de ARCHIVED; se corrigió, se reejecutó con PHP 8.4.24 E_ALL y pasaron 58 comprobaciones, más lint. PDO simulado, no motor real, HTTP ni navegador. Suite corregida a6010e0d8da9880c5c1823fabb5260a517cd3126.


## Incremento: filtros de eventos propios

Mis eventos: búsqueda por nombre/slug sin distinguir mayúsculas ni acentos, filtro de ciclo de vida combinado, contador y limpieza. Oculta tarjetas sin recrear formularios, preserva cambios sin guardar durante filtrado; no persistir filtros ni llamar a red. Revocación limpia filtros y DOM. 10 comprobaciones V8 sobre helpers exactos y compilación JS completa; prueba Chromium ampliada no ejecutada.


Panel owner de publicación e invitados disponible como laboratorio; [alcance y evidencia](13-contrato-publicacion.md). Entrada pública bloqueada.

## Ciclo de página y snapshot privado

Mis eventos invalida una época de solicitudes al pagehide, limpia CSRF, filtros, formularios, tarjetas y mensaje de estado. Comprueba época tras fetch y tras JSON, también en catch/finally y antes de recargar después de una mutación. Una respuesta vieja no restaura datos ni provoca otro GET. En pageshow persistido se consulta nuevamente el endpoint con las credenciales actuales; si deniega, permanece vacío. Una mutación iniciada antes de salir puede confirmarse en servidor; no se promete cancelación ni rollback y no se reenvía automáticamente. Test Chromium de eventos de ciclo sintéticos y respuestas controladas añadido; falta evidencia de BFCache real y autorización en hosting.
