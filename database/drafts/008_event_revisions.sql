-- DESIGN DRAFT ONLY. Server-side Studio validation and owner revision writer required before use.
-- Immutable revision bytes, never executable HTML. No UPDATE/DELETE grants to the publication runtime.
CREATE TABLE event_revisions (
    id BINARY(16) NOT NULL PRIMARY KEY,
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    author_user_id BINARY(16) NOT NULL,
    schema_version SMALLINT UNSIGNED NOT NULL,
    payload_json MEDIUMBLOB NOT NULL,
    payload_hash BINARY(32) NOT NULL,
    created_at BIGINT UNSIGNED NOT NULL,
    UNIQUE KEY event_revision_scope (workspace_id,event_id,id),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    FOREIGN KEY (workspace_id,author_user_id) REFERENCES memberships(workspace_id,user_id),
    CHECK (schema_version=1 AND OCTET_LENGTH(payload_json) BETWEEN 2 AND 13631488),
    CHECK (created_at BETWEEN 1 AND 253402300799)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Current published pointer only. Mutate under event lock, with rights and owner authorization.
CREATE TABLE event_publications (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    revision_id BINARY(16) NOT NULL,
    published_at BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (workspace_id,event_id),
    FOREIGN KEY (workspace_id,event_id,revision_id) REFERENCES event_revisions(workspace_id,event_id,id),
    CHECK (published_at BETWEEN 1 AND 253402300799)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
