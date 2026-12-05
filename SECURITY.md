# Seguridad

Estado: prototipo de dominio, no aplicación desplegable. No publicar este código como sitio web.
Repositorio público: no incorporar secretos, datos de invitados, credenciales, dumps ni respaldos.
La política de publicación es pura y no verifica identidad, tokens ni pagos. Persistencia futura debe resolver concesiones vigentes y revocación para cada acceso; no hidratar snapshots desde HTTP.
Objetivo OWASP ASVS 5 nivel 2 y controles adicionales críticos; no constituye certificación.
Canal privado de reporte, responsables, política de incidentes y divulgación coordinada pendientes. No abrir issues públicos con secretos ni vulnerabilidades explotables.
Ver [modelo de amenazas](docs/03-seguridad.md), [deuda](docs/12-deuda-tecnica.md) y [operaciones](docs/10-qa-operaciones.md).

## Actualización 0.4.0
Nuevas primitivas: Argon2id con memoria inicial 64 MiB, 3 pasadas, 1 hilo (calibrar bajo concurrencia real); tokens aleatorios 256 bits, digest binario, SensitiveParameter. No implementan autenticación ni consumo atómico. Límites/rate limit, control de intentos, anti-enumeración, MFA y pruebas DB siguen siendo bloqueantes.
