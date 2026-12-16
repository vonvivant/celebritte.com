-- DESIGN DRAFT ONLY. Requires 001; never apply to a live database.
-- The token digest is the sole durable identity. Terminal rows retain no encrypted bearer.
CREATE TABLE identity_mail_outbox (
    token_digest BINARY(32) NOT NULL PRIMARY KEY,
    email_digest BINARY(32) NOT NULL,
    locale ENUM('es','en','pt') NOT NULL,
    envelope VARBINARY(72) NULL,
    state ENUM('PENDING','LEASED','SENT','FAILED','AMBIGUOUS','SUPPRESSED') NOT NULL DEFAULT 'PENDING',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    available_at DATETIME(6) NULL,
    lease_until DATETIME(6) NULL,
    created_at DATETIME(6) NOT NULL,
    INDEX identity_mail_due (state,available_at,token_digest),
    INDEX identity_mail_expired (state,lease_until,token_digest),
    FOREIGN KEY (token_digest) REFERENCES identity_tokens(token_digest),
    CHECK (attempts<=3),
    CHECK ((state='PENDING' AND available_at IS NOT NULL) OR (state<>'PENDING' AND available_at IS NULL)),
    CHECK ((state='LEASED' AND lease_until IS NOT NULL AND attempts>0) OR (state<>'LEASED' AND lease_until IS NULL)),
    CHECK ((state IN ('PENDING','LEASED') AND envelope IS NOT NULL AND OCTET_LENGTH(envelope)=72) OR (state NOT IN ('PENDING','LEASED') AND envelope IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
