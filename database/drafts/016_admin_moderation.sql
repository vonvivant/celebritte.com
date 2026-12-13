-- DESIGN DRAFT ONLY. Requires 001, 008, 009, 013. No changes to base migration.
-- User moderation CAS is independent of password/session versions and event policy.
CREATE TABLE admin_user_versions (
    user_id BINARY(16) NOT NULL PRIMARY KEY,
    version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id),
    CHECK (version BETWEEN 1 AND 999999999999999999)
) ENGINE=InnoDB;
