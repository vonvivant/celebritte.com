-- DESIGN DRAFT ONLY. Requires accepted 001, engine tests, migration ledger and dedicated grants.
-- Immutable price terms are versioned; admin writer and external payment processing are not enabled.
CREATE TABLE billing_price_versions (
    id BINARY(16) NOT NULL PRIMARY KEY,
    plan_code VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    market CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    currency CHAR(3) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    base_minor BIGINT UNSIGNED NOT NULL,
    tax_bps SMALLINT UNSIGNED NOT NULL,
    duration_days SMALLINT UNSIGNED NOT NULL,
    valid_from BIGINT UNSIGNED NOT NULL,
    valid_until BIGINT UNSIGNED NOT NULL,
    enabled BOOLEAN NOT NULL DEFAULT FALSE,
    free_allowed BOOLEAN NOT NULL DEFAULT FALSE,
    admin_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY billing_price_start (plan_code,market,currency,valid_from),
    CHECK (base_minor <= 1000000000000 AND tax_bps <= 10000 AND duration_days BETWEEN 1 AND 3650),
    CHECK (valid_from > 0 AND valid_until > valid_from AND valid_until <= 253402300799),
    CHECK (enabled IN (0,1) AND free_allowed IN (0,1) AND admin_version BETWEEN 1 AND 999999999999999999)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE billing_price_addons (
    price_version_id BINARY(16) NOT NULL,
    code VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    unit_minor BIGINT UNSIGNED NOT NULL,
    max_quantity TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (price_version_id,code),
    FOREIGN KEY (price_version_id) REFERENCES billing_price_versions(id),
    CHECK (unit_minor <= 1000000000000 AND max_quantity BETWEEN 1 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE billing_coupons (
    price_version_id BINARY(16) NOT NULL,
    id BINARY(16) NOT NULL,
    kind ENUM('fixed','percent') NOT NULL,
    discount_value BIGINT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    max_uses INT UNSIGNED NOT NULL,
    used_slots INT UNSIGNED NOT NULL DEFAULT 0,
    enabled BOOLEAN NOT NULL DEFAULT FALSE,
    admin_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (price_version_id,id),
    FOREIGN KEY (price_version_id) REFERENCES billing_price_versions(id),
    CHECK (discount_value BETWEEN 1 AND 1000000000000 AND (kind <> 'percent' OR discount_value <= 10000)),
    CHECK (expires_at BETWEEN 1 AND 253402300799 AND max_uses BETWEEN 1 AND 1000000 AND used_slots <= max_uses AND enabled IN (0,1) AND admin_version BETWEEN 1 AND 999999999999999999)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE billing_orders (
    id BINARY(16) NOT NULL PRIMARY KEY,
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    owner_user_id BINARY(16) NOT NULL,
    request_key BINARY(16) NOT NULL,
    request_hash BINARY(32) NOT NULL,
    price_version_id BINARY(16) NOT NULL,
    coupon_id BINARY(16) NULL,
    merchant VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    environment ENUM('sandbox','production') NOT NULL,
    currency CHAR(3) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    total_minor BIGINT UNSIGNED NOT NULL,
    quote_json VARBINARY(16384) NOT NULL,
    quote_hash BINARY(32) NOT NULL,
    state ENUM('DRAFT_ORDER','PENDING','APPROVED','FREE_GRANTED','REJECTED','CANCELLED','EXPIRED','REFUNDED','CHARGEBACK','REVIEW') NOT NULL DEFAULT 'DRAFT_ORDER',
    created_at BIGINT UNSIGNED NOT NULL,
    quote_expires_at BIGINT UNSIGNED NOT NULL,
    UNIQUE KEY billing_request (workspace_id,event_id,request_key),
    UNIQUE KEY billing_order_scope (workspace_id,event_id,id),
    UNIQUE KEY billing_order_provider (id,merchant,environment),
    INDEX billing_open (workspace_id,event_id,state),
    INDEX billing_coupon_usage (price_version_id,coupon_id,state),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    FOREIGN KEY (workspace_id,owner_user_id) REFERENCES memberships(workspace_id,user_id),
    FOREIGN KEY (price_version_id) REFERENCES billing_price_versions(id),
    FOREIGN KEY (price_version_id,coupon_id) REFERENCES billing_coupons(price_version_id,id),
    CHECK (total_minor <= 1000000000000 AND created_at > 0 AND quote_expires_at > created_at),
    CHECK (state <> 'FREE_GRANTED' OR total_minor=0),
    CHECK (state <> 'APPROVED' OR total_minor>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
