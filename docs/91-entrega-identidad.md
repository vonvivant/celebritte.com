# 91 — Entrega de identidad y activación segura (laboratorio)

## 2026-12-16 — evidencia de activación y catálogo

Actualización de evidencia: CI 49891101052 / 153752038019 sobre ff53b67 aprobó los nueve laboratorios, 78 aserciones de correo, 5 de DDL, 57 de OIDC, 378 de grants, 155 de identidad, 57 de vault y 26 de configuración. Smoke PASS; integral cancelada por nueva revisión. Sin producción.

Estado 2026-12-16: implementado en rama de laboratorio, sin autorización de producción. Este contrato sustituye el alta HTTP experimental con contraseña previa; conserva los adaptadores internos históricos sólo para pruebas.

## Flujo y fronteras

| Ruta bajo /identity-mail-lab | POST |
|---|---|
| register | email, slug; alta sin password, identidad/tenancy + token + outbox en transacción |
| verify-request | email; reenvío de prueba de buzón elegible |
| verify | token, password; consumo y elección de contraseña en transacción |
| reset-request | email; sólo usuario activo verificado con contraseña local |
| reset | token, password; cambio y revocación de sesiones |

Cada POST exige csrf, binding preauth, origen exacto y cuotas. GET muestra formulario sin efecto de negocio. No se admite query, cuerpo GET, campo duplicado, formato ajeno ni proxy no confiable. Respuesta uniforme para éxito de negocio/no elegible/conflicto confirmado; errores HTTP de formato y disponibilidad siguen diferenciados. No se afirma uniformidad temporal. No se devuelve bearer ni se concede sesión. ES/EN/PT; textos todavía requieren QA editorial y FPM/TLS real.

La activación usa `PdoIdentityMailActivation` y sólo permite token VERIFY_EMAIL ligado al email_digest de su outbox. Bloquea cuenta, revalida estado, consume token vigente y escribe password_hash y email_verified_at en la misma transacción. El alta no puede insertar password_hash. Un iniciador que conozca la dirección de otra persona no puede dejar una contraseña elegida que sobreviva a la activación. Queda resolver expiración/reciclado de registros pendientes y slugs, y revisar cambios de correo antes de habilitarlos. No migrar ni reciclar cuentas reales de forma automática.

## Datos y privilegios

Borrador `database/drafts/029_identity_mail_outbox.sql`, no promovido al ledger. Cada sobre usa XChaCha20-Poly1305, clave de 32 bytes independiente, nonce aleatorio y AAD con digest del token, cuenta, purpose, digest de email y locale. No persistir texto plano ni registrar códigos, cuerpos, credenciales o claves. El token dura 24 h para VERIFY_EMAIL y 30 min para RESET_PASSWORD; reenvío usa cooldown de 60 s bajo lock de usuario.

Roles exactos: identity_mail_signup (sólo inserts sin password), identity_mail_request (consulta de elegibilidad/rotación/emisión), identity_mail_activate (consumo de verify, digest del buzón y actualización de password/fecha), reset (consumo reset y revocación) e identity_mail_worker (lease/outbox, lectura de elegibilidad). No son RLS ni sustituyen verificación de filas. El worker no puede consumir/revocar tokens ni modificar usuarios.

## Entrega

El worker revalida TTL, revocación, consumo, usuario activo, propósito y dirección antes de entregar. Lease de 120 s; hasta 3 intentos, reintentos 60/300 s sólo para fallo transitorio conocido. Resultado incierto/lease vencido pasa a AMBIGUOUS; no reenviar automáticamente. Terminales SENT/FAILED/AMBIGUOUS/SUPPRESSED eliminan ciphertext. SENT significa aceptación del transporte, no entrega al buzón. La frontera SMTP no es una transacción SQL; una revocación inmediatamente posterior a la revalidación puede coexistir con un mensaje enviado, pero el token no recupera validez. Cuotas por minuto/cuarto de hora; batch máximo 20.

## Configuración privada

Fuera de app root y web root: directorio 0700, `identity-mail.hex` archivo regular único 0600 con 64 hex minúsculas y newline, clave distinta de CSRF/cuotas; `lab-recipients.json` 0600 con lista de 1–10 destinatarios canónicos explícitos. Sin wildcard. Directorio SMTP separado con el contrato de [75](75-worker-cli.md). DB de laboratorio desechable, nunca producción.

```sh
bash scripts/php-strict.sh scripts/identity-mail-worker.php --check-config DB_CONFIG KEY_DIR PRIVATE_SMTP_DIR WEB_ROOT
```

`--check-config` no envía ni reclama. El modo `--send-authorized-lab` sólo se habilita conscientemente con autorización de destinatarios y credenciales de prueba; no ejecutar contra clientes reales. No instalar cron por este documento. El montaje HTTP requiere factory privada de `IdentityMailLabBootstrap`, no modificar index público ni habilitar a partir de variables de usuario.

## Recuperación

En los clones desechables, PdoRestoredAccessFence invalida tokens y limpia sobres PENDING/LEASED con estado SUPPRESSED en transacción. Los workers quedan detenidos. No reenviar correo antiguo ni confundir restauración de datos con autorización de efectos. Falta rotación/versionado de claves, política de retención/purga, reconciliación externa y restore comercial coordinado.

## Evidencia y aceptación pendiente

CI 49889573318: 70 aserciones de correo y cinco de DDL. CI 49889950782 y 49890183502: ampliación de cooldown/cuotas, nueve laboratorios y Studio smoke aprobados; 73 aserciones de correo en 49890183502, 57 OIDC, 373 grants. Activación endurecida en ff53b67, con CI 49891101052 pendiente al registrar. Pruebas nuevas de vault/config incorporadas a la suite y al job SQL focalizado. Última integral confirmada 4f785ec (125/43/43). No extrapolar esos resultados a revisión posterior.

Bloqueantes: aceptación de activación y carreras adicionales, alta OIDC no autoritativa, recuperación federada sin password, montaje obligatorio privado completo, host/proxy/TLS/FPM/SMTP reales autorizados, límites y observabilidad, retención y privacidad, claves/restore comercial, pruebas de antienumeración temporal, accesibilidad/editorial de los formularios. No cerrar DT por contrato ni por transporte sintético.
