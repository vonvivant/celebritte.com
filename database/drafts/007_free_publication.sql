-- DESIGN DRAFT ONLY. Requires 001, 005 and 006 plus accepted admin/RBAC and isolated tests.
-- One versioned policy per configured grant campaign. Disabled by default; usage is lifetime for this version.
CREATE TABLE billing_free_policies (
    id BINARY(16) NOT NULL PRIMARY KEY,
    price_version_id BINARY(16) NOT NULL,
    valid_from BIGINT UNSIGNED NOT NULL,
    valid_until BIGINT UNSIGNED NOT NULL,
    max_grants INT UNSIGNED NOT NULL,
    max_per_workspace INT UNSIGNED NOT NULL,
    used_slots INT UNSIGNED NOT NULL DEFAULT 0,
    enabled BOOLEAN NOT NULL DEFAULT FALSE,
    admin_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    INDEX billing_free_price (price_version_id,enabled,valid_from,valid_until),
    FOREIGN KEY (price_version_id) REFERENCES billing_price_versions(id),
    CHECK (valid_from > 0 AND valid_until > valid_from AND valid_until <= 253402300799),
    CHECK (max_grants BETWEEN 1 AND 1000000 AND max_per_workspace BETWEEN 1 AND max_grants AND used_slots <= max_grants AND enabled IN (0,1) AND admin_version BETWEEN 1 AND 999999999999999999)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Explicit audit distinguishes free rights from provider payment evidence. Never decrement usage on expiry.
CREATE TABLE billing_free_grants (
    order_id BINARY(16) NOT NULL PRIMARY KEY,
    policy_id BINARY(16) NOT NULL,
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    owner_user_id BINARY(16) NOT NULL,
    granted_at BIGINT UNSIGNED NOT NULL,
    INDEX billing_free_workspace (policy_id,workspace_id),
    FOREIGN KEY (policy_id) REFERENCES billing_free_policies(id),
    FOREIGN KEY (order_id) REFERENCES billing_entitlements(order_id),
    FOREIGN KEY (workspace_id,event_id,order_id) REFERENCES billing_orders(workspace_id,event_id,id),
    FOREIGN KEY (workspace_id,owner_user_id) REFERENCES memberships(workspace_id,user_id),
    CHECK (granted_at BETWEEN 1 AND 253402300799)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
