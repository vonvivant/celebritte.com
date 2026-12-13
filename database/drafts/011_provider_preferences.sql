-- DESIGN DRAFT ONLY. Requires accepted 005/006, isolated engine tests and dedicated grants.
-- Immutable provider receipt; never a payment or entitlement. No UPDATE/DELETE grants to dispatch runtime.
CREATE TABLE billing_provider_preferences (
    order_id BINARY(16) NOT NULL PRIMARY KEY,
    merchant VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    environment ENUM('sandbox','production') NOT NULL,
    preference_id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    checkout_url VARBINARY(2048) NOT NULL,
    recorded_at BIGINT UNSIGNED NOT NULL,
    UNIQUE KEY billing_preference_provider (merchant,environment,preference_id),
    FOREIGN KEY (order_id,merchant,environment) REFERENCES billing_orders(id,merchant,environment),
    CHECK (OCTET_LENGTH(checkout_url) BETWEEN 1 AND 2048 AND recorded_at BETWEEN 1 AND 253402300799)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
