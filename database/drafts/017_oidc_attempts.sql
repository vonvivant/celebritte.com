-- DESIGN DRAFT ONLY. Requires accepted 001; no external identities or credentials seeded.
-- Short-lived single-use browser-bound OIDC attempts. Delete expired rows via dedicated bounded maintenance.
CREATE TABLE oidc_attempts (
    state_digest BINARY(32) NOT NULL PRIMARY KEY,
    browser_digest BINARY(32) NOT NULL,
    provider ENUM('google','microsoft') NOT NULL,
    client_scope BINARY(32) NOT NULL,
    secret_envelope BINARY(126) NOT NULL,
    mode ENUM('login','signup','link') NOT NULL,
    slug VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NULL,
    locale ENUM('es','en','pt') NOT NULL,
    base_digest BINARY(32) NULL,
    created_at BIGINT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    INDEX oidc_expiry (expires_at),
    CHECK ((mode='signup' AND slug IS NOT NULL) OR (mode<>'signup' AND slug IS NULL)),
    CHECK ((mode='link' AND base_digest IS NOT NULL) OR (mode<>'link' AND base_digest IS NULL)),
    CHECK (created_at>0 AND expires_at=created_at+600 AND expires_at<=253402300799)
) ENGINE=InnoDB;
