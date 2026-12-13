-- DESIGN DRAFT ONLY. Requires accepted 001 and 005, isolated engine tests and dedicated grants.
-- One accepted payment binding per order, one order per provider payment in the same environment.
CREATE TABLE billing_payment_bindings (
    order_id BINARY(16) NOT NULL PRIMARY KEY,
    merchant VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    environment ENUM('sandbox','production') NOT NULL,
    payment_id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    observed_at BIGINT UNSIGNED NOT NULL,
    observed_status ENUM('pending','approved','rejected','cancelled','refunded','chargeback') NOT NULL,
    refunded_minor BIGINT UNSIGNED NOT NULL,
    UNIQUE KEY billing_provider_payment (merchant,environment,payment_id),
    FOREIGN KEY (order_id,merchant,environment) REFERENCES billing_orders(id,merchant,environment),
    CHECK (observed_at BETWEEN 1 AND 253402300799 AND refunded_minor <= 1000000000000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Durable normalized observations only, no provider payload, credentials or customer contact data.
CREATE TABLE billing_payment_ledger (
    order_id BINARY(16) NOT NULL,
    observation_hash BINARY(32) NOT NULL,
    payment_id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    observed_at BIGINT UNSIGNED NOT NULL,
    observed_status ENUM('pending','approved','rejected','cancelled','refunded','partial_refund','chargeback','unknown') NOT NULL,
    total_minor BIGINT UNSIGNED NOT NULL,
    refunded_minor BIGINT UNSIGNED NOT NULL,
    decision VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    received_at BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (order_id,observation_hash),
    INDEX billing_review (decision,received_at),
    FOREIGN KEY (order_id) REFERENCES billing_orders(id),
    CHECK (total_minor BETWEEN 1 AND 1000000000000 AND refunded_minor <= total_minor),
    CHECK (observed_at BETWEEN 1 AND 253402300799 AND received_at BETWEEN 1 AND 253402300799)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One paid entitlement per order; free grants require a separate audited flow.
CREATE TABLE billing_entitlements (
    order_id BINARY(16) NOT NULL PRIMARY KEY,
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    granted_at BIGINT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    revoked_at BIGINT UNSIGNED NULL,
    INDEX billing_live_right (workspace_id,event_id,revoked_at,expires_at),
    FOREIGN KEY (workspace_id,event_id,order_id) REFERENCES billing_orders(workspace_id,event_id,id),
    CHECK (granted_at > 0 AND expires_at > granted_at AND expires_at <= 253402300799),
    CHECK (revoked_at IS NULL OR revoked_at BETWEEN 1 AND 253402300799)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
