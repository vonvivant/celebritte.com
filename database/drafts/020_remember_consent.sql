-- DESIGN DRAFT ONLY. Requires 001 and 019; never apply to a live database.
-- Separate Remember choice per event, bound to owner and the current verified email generation.
CREATE TABLE organizer_remember_consent (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    recipient_id BINARY(16) NOT NULL,
    email_digest BINARY(32) NOT NULL,
    verified_at DATETIME(6) NOT NULL,
    enabled BOOLEAN NOT NULL DEFAULT FALSE,
    enabled_at DATETIME(6) NULL,
    version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (workspace_id,event_id),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    FOREIGN KEY (workspace_id,recipient_id) REFERENCES memberships(workspace_id,user_id),
    CHECK (enabled IN (0,1)),
    CHECK ((enabled=1 AND enabled_at IS NOT NULL) OR (enabled=0 AND enabled_at IS NULL)),
    CHECK (version BETWEEN 1 AND 999999999999999999)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
