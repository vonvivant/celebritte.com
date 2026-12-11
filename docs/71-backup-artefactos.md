# 71 — Backup cifrado de artefactos offline

## Alcance

DT-008, avance parcial: BackupEnvelope y scripts/backup-artifact.php cifran y autentican un único archivo explícito. El formato histórico V1 admite hasta 16 MiB mediante Sodium secretbox (XSalsa20-Poly1305), clave aleatoria de 32 bytes y nonce nuevo por operación. No generan dumps, no capturan una base ni un árbol, no prueban consistencia SQL y no sustituyen un respaldo integral. La versión se autentica dentro del contenido. El formato no contiene ruta ni nombre del original; la longitud aproximada sí es observable.

## Ejecución en laboratorio

Usar PHP 8.5.x de 64 bits con Sodium para aceptación. Las siguientes rutas son ejemplos, no ubicaciones reales; preparar directorios separados, privados, canónicos, modo 0700, fuera del repositorio y webroot. El artefacto de entrada debe estar cerrado, quiescente, en modo 0400 o 0600. No ejecutar con un actor que comparta credenciales o directorios con aplicaciones no confiables.

```sh
php8.5 scripts/backup-artifact.php keygen /ruta/privada/claves/backup.key
php8.5 scripts/backup-artifact.php backup /ruta/privada/claves/backup.key /ruta/privada/origen/dump.sql /ruta/privada/copias/dump.enc
php8.5 scripts/backup-artifact.php verify /ruta/privada/claves/backup.key /ruta/privada/copias/dump.enc
php8.5 scripts/backup-artifact.php restore /ruta/privada/claves/backup.key /ruta/privada/recuperacion/dump.sql
```

La restauración es a un archivo nuevo, nunca a MariaDB ni sobre el original. No reemplazar destinos. Separar clave y copias, custodiar la clave por canal independiente, registrar inventario y retención, no subir secretos ni dumps. Exit 0 y BACKUP_ARTIFACT_OK indican éxito de la operación, no un restore integral; exit 1 indica fallo, exit 2 uso incorrecto. Revisar estado antes de repetir. No borrar originales por éxito de verify.

## Controles y límites

- Rechaza rutas relativas/no canónicas, archivos no regulares, symlinks/hardlinks de entrada, permisos incorrectos, tamaños excesivos y destinos existentes.
- Coteja identidad, permisos, tamaño y tiempos de archivo abierto. Los directorios y ACL de los ancestros son frontera confiable; no protege contra otro proceso con permisos sobre ellos ni escrituras concurrentes del mismo tamaño en el mismo segundo. El origen debe estar quiescente.
- En V1 descifra y autentica antes de crear salida; el archivo se prepara exclusivamente en el directorio de destino, se vacía y fsync, se publica mediante hard link sin reemplazo y se elimina el temporal. No certifica durabilidad de directorio ante corte de energía, y una caída puede dejar temporales privados. No automatizar limpieza ni reintentos destructivos.
- V1 permanece limitado a 16 MiB en memoria; V2 procesa bloques de 64 KiB (ver abajo). Faltan presupuesto de memoria del hosting, inventario multiartefacto, metadatos de coherencia, rotación, recuperación de claves y ensayo de pérdida/corrupción de almacenamiento. No se garantiza borrado de todas las copias de plaintext en memoria.
- Falta backup consistente DB/media/configuración, copia externa, cron, retención, alertas, restore MariaDB aislado, verificación de objetos y grants, conciliación de billing/outbox, RPO/RTO y rollback. Producción NO-GO.

## Pruebas

`PHP_BIN=php8.5 python3 tests/backup_artifact.py` usa sólo archivos temporales sintéticos. La suite se integra en test-all.sh. En el laboratorio disponible PHP 8.4.24, Sodium presente: lint de ambos PHP y 50 comprobaciones CLI aprobadas, incluyendo round trip binario, nonce distinto, modo privado, clave equivocada, alteración, truncamiento, destino existente, enlaces, límite y archivo vacío. No acredita PHP 8.5, Hostinger, MariaDB ni restore de aplicación. DT-008 sigue abierta.


## Formato V2: respaldo de archivos grandes

Formato V2 streaming: Sodium secretstream XChaCha20-Poly1305, bloques de 64 KiB, registro final obligatorio incluso para múltiplos exactos, máximo 1 GiB por artefacto. Verificación sin salida, restauración privada sin publicación hasta autenticar todo y cotejar EOF/identidad. V1 y sus comandos se conservan. PHP 8.4.24: lint de los dos PHP, 190 comprobaciones V2 y 50 V1 aprobadas, incluyendo 32 MiB + 19 bytes bajo memory_limit=12M, alteración/reordenamiento/truncamiento, clave errónea, formatos cruzados, permisos y limpieza. No se probó copia de 1 GiB completa ni SQL real; DT-008 abierto.

```sh
php8.5 scripts/backup-artifact.php backup-stream /ruta/privada/claves/backup.key /ruta/privada/origen/dump.sql /ruta/privada/copias/dump.v2.enc
php8.5 scripts/backup-artifact.php verify-stream /ruta/privada/claves/backup.key /ruta/privada/copias/dump.v2.enc
php8.5 scripts/backup-artifact.php restore-stream /ruta/privada/claves/backup.key /ruta/privada/copias/dump.v2.enc /ruta/privada/recuperacion/dump.sql
```

V2 usa cabecera fija autenticada como associated data, header aleatorio Sodium y secuencia de registros autenticados de tamaño fijo salvo el final. Se rechazan tags fuera de orden, ausencia de final, datos extra y formato cruzado. El tamaño del archivo determina el framing; la verificación requiere archivo regular quiescente. Restauración crea un temporal privado que puede contener plaintext parcial antes de autenticar el final; se elimina en fallos controlados y nunca se publica incompleto. Tras kill/corte pueden quedar temporales sensibles: inspección manual, no borrado ciego. No se certifica fsync de directorio ni consistencia de un dump activo. No aumentar límite sin probar capacidad, cuota, tiempo y recuperación. Suite `PHP_BIN=php8.5 python3 tests/backup_stream.py` integrada al runner; sin aceptación 8.5.
