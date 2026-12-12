# 76 — Metas monetarias privadas del organizador

Estado: laboratorio, DT-059 abierto. No billing, pago, checkout, verificación de aportes ni deuda del invitado.

## Datos y contrato
- Monedas candidatas: ARS, BRL, COP, MXN, PEN, USD, UYU con dos decimales; CLP y PYG sin decimales. Es una selección interna de reporting, no habilitación comercial por país. Una vez creada la primera revisión, no se admite cambio de moneda sin un futuro flujo explícito.
- fundTarget: null o entero positivo; fundDeclared, cardUnit, cardDeclared: enteros no negativos. Máximo 10^12 unidades menores. cardQuantity: 0–1.000.000; cardUnit × cardQuantity <= 10^12; cardBasis: person/card/family. No se mezclan las dos metas. Cantidad o valor cero deshabilita objetivo de tarjetas.
- GET proyecta version decimal, fields y resultados fundraising/cards calculados en servidor. Sin registro: version "0", fields/fundraising/cards null. Los resultados son privados y no verifican dinero recibido.
- POST /organizer/{workspace}/{event}/money-goals/{event}: CSRF de contenido, op=create|update, version 0 para crear o versión positiva para editar, campos exactos. Los importes del formulario HTTP son enteros decimales canónicos; fundTarget admite vacío. El panel convierte importes con coma o punto mediante BigInt, no float. No acepta actor, timestamp, resultado calculado ni parámetros de pago.
- Versión incorrecta o cambio de moneda: 409; ID de recurso diferente de evento: 404; valores inválidos: 400; fallo de persistencia: 503 sin detalles. No reintentar a ciegas. Máximo 10.000 revisiones por evento.

## Persistencia y autorización
Borrador 004 fuera de migrations, sin tocar 001–003. PK compuesta workspace/event/version y FK de evento/membresía. El escritor revalida sesión, propietario, cuenta, membresía y ciclo de vida bajo lock; el INSERT único es la revisión y el estado. Fecha UTC del motor y actor del servidor. El lector sólo consulta dentro del snapshot autorizado, ordena versión descendente. La proyección recalcula importes. No se admite borrar/editar revisiones mediante la API. Aceptación de permisos SELECT/INSERT mínimos y proceso legal de retención pendientes.

Los flags moneyGoals y notifications son independientes, false por defecto. Sólo un ensamblaje explícito del laboratorio con 004 preparado activa este módulo. El índice público sigue cerrado.

## Evidencia y pendientes
65 comprobaciones PHP 8.4.24 con E_ALL y PDO simulado, blobs de código/prueba y dependencia GoalProgress cotejados; 14 aserciones V8 de conversión exacta de importes y compilación JS completa. Pruebas de router, lectura, dashboard, navegador loopback y laboratorio MariaDB extendidas, no ejecutadas. No aceptación PHP 8.5 ni motor.

La consulta paginada del historial, exportación, retención, presupuesto de impresión física, colaboradores, aceptación SQL, concurrencia y pruebas completas de navegador siguen pendientes. No aprobar producción por esta implementación.
