-- DESIGN DRAFT ONLY. Requires accepted identity, event publication and guest-access schemas.
-- A verified recipient's explicit choice for one event and policy version, not the host's assertion.
CREATE TABLE guest_invitation_recipient_consent (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    recipient_id BINARY(16) NOT NULL,
    version INT UNSIGNED NOT NULL,
    enabled BOOLEAN NOT NULL,
    email_digest BINARY(32) NULL,
    verified_at DATETIME(6) NULL,
    policy_version BIGINT UNSIGNED NULL,
    expires_at BIGINT UNSIGNED NULL,
    changed_at BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (workspace_id,event_id,recipient_id),
    KEY invitation_consent_mail (workspace_id,event_id,email_digest,enabled),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    FOREIGN KEY (recipient_id) REFERENCES users(id),
    CHECK (version BETWEEN 1 AND 2147483647),
    CHECK (changed_at BETWEEN 1 AND 253402300799),
    CHECK ((enabled=0 AND email_digest IS NULL AND verified_at IS NULL AND policy_version IS NULL AND expires_at IS NULL)
        OR (enabled=1 AND email_digest IS NOT NULL AND verified_at IS NOT NULL AND policy_version IS NOT NULL
            AND policy_version BETWEEN 1 AND 999999999999999999 AND expires_at IS NOT NULL AND expires_at>changed_at AND expires_at<=253402300799))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
