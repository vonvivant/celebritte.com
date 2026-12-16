# 92 — Montaje privado común de laboratorio

No es un front controller público. `public/index.php` conserva 503 y no carga este runtime. El caller debe ser código privado confiable y decidir enablement sin entradas HTTP, cookies o variables aportadas por clientes.

## Capacidades

| Clave | Superficie |
|---|---|
| identity | /auth/login, /auth/logout |
| identity_mail | /identity-mail-lab/... |
| oidc | /oidc-lab/... |
| organizer | /organizer/..., /owner-events/... |
| admin | /admin-lab/..., /admin-panel-lab |
| billing_owner | /owner-billing-lab/..., /owner-billing-panel-lab/... |
| billing_webhook | /mercadopago-webhook-lab con query validada |
| publication_public | /public-event-lab/... |
| publication_guest | /guest-event-lab/..., /guest-view-lab/... |
| publication_owner | /owner-publication-lab/..., /owner-publication-panel-lab/..., /owner-studio-lab/... |
| sitemap | /sitemap.xml, /sitemap-events-xx.xml |
| unsubscribe | /mail-preferences-lab |

Cargar `src/private-lab-runtime.php` desde el caller privado, construir `PrivateLabDispatcher` con closures request-locales y sólo las claves autorizadas. Las closures deben usar los bootstraps restringidos y sus configuraciones privadas, no adaptadores de fixtures. Webhook requiere además verificador, sitemap/baja requieren cuota propia. El constructor no ejecuta las closures. Una capacidad ausente no intenta otra. El switch por raíz literal no reemplaza la validación exacta de cada router.

`dispatch` devuelve descriptor tipado, no emite. El caller debe ejecutar una vez `PrivateLabEmitter::emit` y terminar la solicitud; no repetir mutaciones si la respuesta se pierde. No incluir salida previa, compresión o buffer incompatible. No registrar cuerpos/cookies, factories o credenciales. Identity/OIDC/organizer conservan emisores propios; guest y sitemap validan allowlist, Content-Length y tratamiento de 204.

OrganizerLabEntry verifica host/HTTPS/forwarding/peer/stream/reloj, ruta, método, cookie y origen antes de invocar su factory. La autorización fina de ruta, cuota, contenido, CSRF y ownership siguen dentro del router. Los paneles privados sin datos pueden devolver shell, con API que exige autorización. El dispatcher no concede permisos por existir una cookie.

## Evidencia

8c63906 / CI 49892719565: 32 pruebas de selección y separación de factories, SQL y smoke PASS. cf7439e añade casos de cuota negada, webhook con firma inválida/válida, baja GET sin factory y POST sólo a su capacidad, y llamada directa inválida de OrganizerLabEntry. CI 49892929161: SQL y smoke PASS, 40 checks de despacho; integral pendiente.

Pendientes: configurar factories completas en un caller privado desplegable con cuentas exactas y cuotas/secretos autorizados; prueba integrada SAPI/FPM/TLS y host/proxy confiable; verificación de framing binario/headers en servidor real; pruebas cruzadas DB/HTTP y carga, rollback y gates de lanzamiento. No habilitar la entrada pública ni montar el dispatcher como prueba de producción. 61 DT abiertas.
