-- DESIGN DRAFT ONLY. No seeded administrator, no public role assignment.
-- Offline enrollment must confirm a TOTP and reset all admin sessions atomically.
CREATE TABLE admin_principals (
    user_id BINARY(16) NOT NULL PRIMARY KEY,
    role ENUM('SUPERADMIN','FINANCE','CATALOG_EDITOR','SEO_EDITOR','SUPPORT','SECURITY_AUDITOR','OPS') NOT NULL,
    enabled BOOLEAN NOT NULL DEFAULT FALSE,
    seed_envelope BINARY(60) NOT NULL,
    last_counter BIGINT NOT NULL DEFAULT -1,
    generation BIGINT UNSIGNED NOT NULL DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id),
    CHECK (enabled IN (0,1) AND last_counter BETWEEN -1 AND 8446743359 AND generation BETWEEN 1 AND 999999999999999999)
) ENGINE=InnoDB;
CREATE TABLE admin_sessions (
    token_digest BINARY(32) NOT NULL PRIMARY KEY,
    user_id BINARY(16) NOT NULL,
    base_digest BINARY(32) NOT NULL,
    generation BIGINT UNSIGNED NOT NULL,
    issued_at BIGINT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    mfa_at BIGINT UNSIGNED NOT NULL,
    revoked_at BIGINT UNSIGNED NULL,
    INDEX admin_session_user (user_id,expires_at),
    FOREIGN KEY (user_id) REFERENCES admin_principals(user_id),
    FOREIGN KEY (base_digest) REFERENCES sessions(token_digest),
    CHECK (generation BETWEEN 1 AND 999999999999999999 AND issued_at > 0 AND expires_at>issued_at AND expires_at<=issued_at+900 AND mfa_at>=issued_at AND mfa_at<expires_at)
) ENGINE=InnoDB;
CREATE TABLE admin_audit (
    id BINARY(16) NOT NULL PRIMARY KEY,
    actor_id BINARY(16) NOT NULL,
    operation VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    subject_id BINARY(16) NOT NULL,
    reason VARCHAR(240) NOT NULL,
    detail_json VARBINARY(16384) NOT NULL,
    created_at BIGINT UNSIGNED NOT NULL,
    INDEX admin_audit_actor (actor_id,created_at),
    FOREIGN KEY (actor_id) REFERENCES admin_principals(user_id),
    CHECK (created_at BETWEEN 1 AND 253402300799)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Separate operator audit: CLI authority is not falsely attributed to the target user's web session.
CREATE TABLE admin_provision_audit (
    id BINARY(16) NOT NULL PRIMARY KEY,
    user_id BINARY(16) NOT NULL,
    operator_uid BIGINT UNSIGNED NOT NULL,
    operation ENUM('ENROLL','ROTATE','DISABLE') NOT NULL,
    generation BIGINT UNSIGNED NOT NULL,
    reason VARCHAR(240) NOT NULL,
    created_at BIGINT UNSIGNED NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    CHECK (generation BETWEEN 1 AND 999999999999999999 AND created_at BETWEEN 1 AND 253402300799)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
