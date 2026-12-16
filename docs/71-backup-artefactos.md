# 71 — Backup cifrado de artefactos offline

## 2026-12-16 — actualización de contrato

La restauración de lifecycle ahora incorpora identity_mail_outbox. La cuarentena de la copia cambia PENDING/LEASED a SUPPRESSED y elimina sobres; revoca tokens en la misma transacción. Reejecutar no resucita correo. No restaurar una cola comercial para reanudarla sin reconciliación de efectos, claves y destinatarios. La evidencia se limita a clones y no certifica RPO/RTO comercial. Ver [91](91-entrega-identidad.md).

## Alcance

DT-008, avance parcial: BackupEnvelope y scripts/backup-artifact.php cifran y autentican artefactos explícitos, individualmente o en conjuntos (ver actualización vigente al final). El formato histórico V1 admite hasta 16 MiB mediante Sodium secretbox (XSalsa20-Poly1305), clave aleatoria de 32 bytes y nonce nuevo por operación. No generan dumps, no capturan una base ni un árbol, no prueban consistencia SQL y no sustituyen un respaldo integral. La versión se autentica dentro del contenido. El formato no contiene ruta ni nombre del original; la longitud aproximada sí es observable.

## Ejecución en laboratorio

Usar PHP 8.5.x de 64 bits con Sodium para aceptación. Las siguientes rutas son ejemplos, no ubicaciones reales; preparar directorios separados, privados, canónicos, modo 0700, fuera del repositorio y webroot. El artefacto de entrada debe estar cerrado, quiescente, en modo 0400 o 0600. No ejecutar con un actor que comparta credenciales o directorios con aplicaciones no confiables.

```sh
php8.5 scripts/backup-artifact.php keygen /ruta/privada/claves/backup.key
php8.5 scripts/backup-artifact.php backup /ruta/privada/claves/backup.key /ruta/privada/origen/dump.sql /ruta/privada/copias/dump.enc
php8.5 scripts/backup-artifact.php verify /ruta/privada/claves/backup.key /ruta/privada/copias/dump.enc
php8.5 scripts/backup-artifact.php restore /ruta/privada/claves/backup.key /ruta/privada/copias/dump.enc /ruta/privada/recuperacion/dump.sql
```

El CLI de artefactos restaura a archivo nuevo, no importa MariaDB ni sobrescribe el original. El launcher CI separado ensaya importación desechable. No reemplazar destinos. Separar clave y copias, custodiar la clave por canal independiente, registrar inventario y retención, no subir secretos ni dumps. Exit 0 y BACKUP_ARTIFACT_OK indican éxito de la operación, no un restore integral; exit 1 indica fallo, exit 2 uso incorrecto. Revisar estado antes de repetir. No borrar originales por éxito de verify.

## Controles y límites

- Rechaza rutas relativas/no canónicas, archivos no regulares, symlinks/hardlinks de entrada, permisos incorrectos, tamaños excesivos y destinos existentes.
- Coteja identidad, permisos, tamaño y tiempos de archivo abierto. Los directorios y ACL de los ancestros son frontera confiable; no protege contra otro proceso con permisos sobre ellos ni escrituras concurrentes del mismo tamaño en el mismo segundo. El origen debe estar quiescente.
- En V1 descifra y autentica antes de crear salida; el archivo se prepara exclusivamente en el directorio de destino, se vacía y fsync, se publica mediante hard link sin reemplazo y se elimina el temporal. No certifica durabilidad de directorio ante corte de energía, y una caída puede dejar temporales privados. No automatizar limpieza ni reintentos destructivos.
- V1 permanece limitado a 16 MiB en memoria; V2 procesa bloques de 64 KiB (ver abajo). Faltan presupuesto de memoria del hosting, metadatos de coherencia comercial, rotación, recuperación de claves y ensayo de pérdida/corrupción de almacenamiento. No se garantiza borrado de todas las copias de plaintext en memoria.
- Falta backup consistente DB/media/configuración, copia externa, cron, retención, alertas, aceptación de restore MariaDB en hosting, grants completos, conciliación de billing/outbox, RPO/RTO y rollback. Producción NO-GO.

## Pruebas

`PHP_BIN=php8.5 python3 tests/backup_artifact.py` usa sólo archivos temporales sintéticos. La suite se integra en test-all.sh. En el laboratorio disponible PHP 8.4.24, Sodium presente: lint de ambos PHP y 50 comprobaciones CLI aprobadas, incluyendo round trip binario, nonce distinto, modo privado, clave equivocada, alteración, truncamiento, destino existente, enlaces, límite y archivo vacío. No acredita PHP 8.5, Hostinger, MariaDB ni restore de aplicación. DT-008 sigue abierta.


## Formato V2: respaldo de archivos grandes

Formato V2 streaming: Sodium secretstream XChaCha20-Poly1305, bloques de 64 KiB, registro final obligatorio incluso para múltiplos exactos, máximo 1 GiB por artefacto. Verificación sin salida, restauración privada sin publicación hasta autenticar todo y cotejar EOF/identidad. V1 y sus comandos se conservan. PHP 8.4.24: lint de los dos PHP, 190 comprobaciones V2 y 50 V1 aprobadas, incluyendo 32 MiB + 19 bytes bajo memory_limit=12M, alteración/reordenamiento/truncamiento, clave errónea, formatos cruzados, permisos y limpieza. No se probó copia de 1 GiB completa ni SQL real; DT-008 abierto.

```sh
php8.5 scripts/backup-artifact.php backup-stream /ruta/privada/claves/backup.key /ruta/privada/origen/dump.sql /ruta/privada/copias/dump.v2.enc
php8.5 scripts/backup-artifact.php verify-stream /ruta/privada/claves/backup.key /ruta/privada/copias/dump.v2.enc
php8.5 scripts/backup-artifact.php restore-stream /ruta/privada/claves/backup.key /ruta/privada/copias/dump.v2.enc /ruta/privada/recuperacion/dump.sql
```

V2 usa cabecera fija autenticada como associated data, header aleatorio Sodium y secuencia de registros autenticados de tamaño fijo salvo el final. Se rechazan tags fuera de orden, ausencia de final, datos extra y formato cruzado. El tamaño del archivo determina el framing; la verificación requiere archivo regular quiescente. Restauración crea un temporal privado que puede contener plaintext parcial antes de autenticar el final; se elimina en fallos controlados y nunca se publica incompleto. Tras kill/corte pueden quedar temporales sensibles: inspección manual, no borrado ciego. No se certifica fsync de directorio ni consistencia de un dump activo. No aumentar límite sin probar capacidad, cuota, tiempo y recuperación. Suite `PHP_BIN=php8.5 python3 tests/backup_stream.py` integrada al runner; aceptación 8.5 posterior confirmada abajo.

## Conjuntos autenticados y restauración de laboratorio — 2026-12-15

Preparar tres directorios canónicos privados (0700) independientes: claves, set vacío y destino vacío; entradas explícitas quiescentes 0400/0600. Ejemplo ilustrativo:
```sh
php8.5 scripts/backup-artifact.php backup-set /ruta/privada/claves/backup.key /ruta/privada/set database=/ruta/privada/origen/dump.sql media=/ruta/privada/origen/media.bin
php8.5 scripts/backup-artifact.php verify-set /ruta/privada/claves/backup.key /ruta/privada/set
php8.5 scripts/backup-artifact.php restore-set /ruta/privada/claves/backup.key /ruta/privada/set /ruta/privada/recuperacion
```
El set acepta 1–32 roles ASCII minúsculos (a-z inicial, después a-z/0-9/guion, hasta 32 chars, sin manifest/restore-complete); no rutas como roles, no fuentes duplicadas ni clave como artefacto. Miembros V2 de hasta 1 GiB individual; manifest.enc V1 autentica versión, roles ordenados, tamaño y SHA-256 del ciphertext de cada miembro. Rechaza inventario extra/faltante, enlaces, corrupción, sustitución entre sets, JSON no canónico o esquema desconocido. No incluye nombre/ruta original ni garantiza frescura de un set antiguo íntegro. Verifica todos antes de restaurar, vuelve a verificar cada ciphertext durante el recorrido y escribe ROLE.bin y restore-complete.json al finalizar. Este último es marcador informativo privado, no prueba criptográfica autónoma de plaintext posterior. No sobrescribe, no importa SQL automáticamente, no reanuda un set parcial. Fallo/corte puede dejar archivos privados parciales; no usarlos ni limpiar a ciegas. La clave debe custodiarse aparte, no subir dumps ni claves. Se comprueba cierre, identidad y único enlace del archivo publicado; fallo tras link es ambiguo. Durabilidad de directorio y volumen total no certificados.

CI 49583844897: PHP 8.5.13, 50 V1 + 190 V2 + 154 set PASS. Nueve dumps reales MariaDB 11.4.14 de fixtures quiescentes cifrados y restaurados a nuevos esquemas con cuenta separada, redumps idénticos, 728 controles post-restore y 204 de cuarentena; un set incluye el manifiesto real del catálogo. Sólo el launcher GitHub-hosted descartable importa SQL; no usarlo en hosting. El fence de recuperación revoca credenciales, retira publicación, deshabilita admin y elimina intentos OIDC en la copia tras cotejo, prueba rollback e idempotencia; el origen queda intacto. No autoriza activar workers ni reconciliar automáticamente efectos externos. Falta consistencia coordinada DB/media/config en producción, rotación y custodia real, copia externa, retención, alertas, capacidad, RPO/RTO, reconciliación de billing/outbox y aprobación de restauración de servicio. DT-008 sigue abierta.
