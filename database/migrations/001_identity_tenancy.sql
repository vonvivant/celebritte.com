-- Draft migration for empty isolated MariaDB only. NOT validated against a DB engine.
-- DDL may implicitly commit; do not retry a partial migration blindly.
-- Application generates cryptographically random 16-byte IDs; timestamps are UTC.
CREATE TABLE users (
    id BINARY(16) NOT NULL PRIMARY KEY,
    email_key VARBINARY(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NULL,
    email_verified_at DATETIME(6) NULL,
    state ENUM('ACTIVE','SUSPENDED','DELETED') NOT NULL DEFAULT 'ACTIVE',
    locale ENUM('es','en','pt') NOT NULL DEFAULT 'es',
    created_at DATETIME(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE identities (
    user_id BINARY(16) NOT NULL,
    issuer VARBINARY(255) NOT NULL,
    subject VARBINARY(255) NOT NULL,
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (issuer, subject),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workspaces (
    id BINARY(16) NOT NULL PRIMARY KEY,
    created_at DATETIME(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE memberships (
    workspace_id BINARY(16) NOT NULL,
    user_id BINARY(16) NOT NULL,
    role ENUM('OWNER','COLLABORATOR') NOT NULL,
    state ENUM('ACTIVE','REVOKED') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (workspace_id, user_id),
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE profiles (
    user_id BINARY(16) NOT NULL PRIMARY KEY,
    workspace_id BINARY(16) NOT NULL UNIQUE,
    slug VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    public_opt_in BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME(6) NOT NULL,
    UNIQUE KEY profile_scope (workspace_id, user_id),
    FOREIGN KEY (workspace_id, user_id) REFERENCES memberships(workspace_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE events (
    id BINARY(16) NOT NULL PRIMARY KEY,
    workspace_id BINARY(16) NOT NULL,
    owner_user_id BINARY(16) NOT NULL,
    slug VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    title VARCHAR(200) NOT NULL,
    lifecycle ENUM('DRAFT','PUBLISHED','UNPUBLISHED','ARCHIVED','SUSPENDED') NOT NULL DEFAULT 'DRAFT',
    visibility ENUM('PUBLIC','PRIVATE','INVITE_ONLY') NOT NULL DEFAULT 'PRIVATE',
    index_opt_in BOOLEAN NOT NULL DEFAULT FALSE,
    policy_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME(6) NOT NULL,
    UNIQUE KEY event_slug (workspace_id, slug),
    UNIQUE KEY event_scope (workspace_id, id),
    FOREIGN KEY (workspace_id, owner_user_id) REFERENCES memberships(workspace_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE event_members (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    user_id BINARY(16) NOT NULL,
    role ENUM('EDITOR','GUEST_MANAGER','CHECKIN') NOT NULL,
    state ENUM('ACTIVE','REVOKED') NOT NULL DEFAULT 'ACTIVE',
    PRIMARY KEY (workspace_id, event_id, user_id),
    FOREIGN KEY (workspace_id, event_id) REFERENCES events(workspace_id, id),
    FOREIGN KEY (workspace_id, user_id) REFERENCES memberships(workspace_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sessions (
    token_digest BINARY(32) NOT NULL PRIMARY KEY,
    user_id BINARY(16) NOT NULL,
    created_at DATETIME(6) NOT NULL,
    expires_at DATETIME(6) NOT NULL,
    revoked_at DATETIME(6) NULL,
    INDEX session_user (user_id, expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id),
    CHECK (expires_at > created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE identity_tokens (
    token_digest BINARY(32) NOT NULL PRIMARY KEY,
    user_id BINARY(16) NOT NULL,
    purpose ENUM('VERIFY_EMAIL','RESET_PASSWORD') NOT NULL,
    created_at DATETIME(6) NOT NULL,
    expires_at DATETIME(6) NOT NULL,
    consumed_at DATETIME(6) NULL,
    revoked_at DATETIME(6) NULL,
    INDEX identity_token_user (user_id, purpose, expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id),
    CHECK (expires_at > created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
