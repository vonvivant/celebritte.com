-- DESIGN DRAFT ONLY. Requires accepted 005/006/011, SQL acceptance and separate receiver/worker grants.
-- No raw webhook body, secret, token, request header or customer data.
CREATE TABLE billing_provider_inbox (
    merchant VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    environment ENUM('sandbox','production') NOT NULL,
    receipt_key BINARY(32) NOT NULL,
    payment_id VARCHAR(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    state ENUM('PENDING','LEASED','DONE','DEAD') NOT NULL DEFAULT 'PENDING',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    received_at BIGINT UNSIGNED NOT NULL,
    available_at BIGINT UNSIGNED NULL,
    lease_until BIGINT UNSIGNED NULL,
    outcome VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NULL,
    PRIMARY KEY (merchant,environment,receipt_key),
    INDEX billing_inbox_due (merchant,environment,state,available_at,receipt_key),
    INDEX billing_inbox_expiry (merchant,environment,state,lease_until),
    CHECK (attempts BETWEEN 0 AND 6 AND received_at BETWEEN 1 AND 253402300799),
    CHECK ((state='PENDING' AND available_at IS NOT NULL AND lease_until IS NULL AND outcome IS NULL)
        OR (state='LEASED' AND available_at IS NULL AND lease_until IS NOT NULL AND outcome IS NULL)
        OR (state IN ('DONE','DEAD') AND available_at IS NULL AND lease_until IS NULL AND outcome IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
