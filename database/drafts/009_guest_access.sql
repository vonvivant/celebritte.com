-- DESIGN DRAFT ONLY. Requires accepted 001, 002, 005-008 and separate grants.
-- One credential and one redeemed session per grant; no bearer stored. Deleting an invitation removes its grants.
CREATE TABLE event_guest_grants (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    id BINARY(16) NOT NULL,
    invitation_id BINARY(16) NULL,
    scope ENUM('PRIVATE','INVITE_ONLY') NOT NULL,
    policy_version BIGINT UNSIGNED NOT NULL,
    token_digest BINARY(32) NOT NULL,
    issued_at BIGINT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    redeemed_at BIGINT UNSIGNED NULL,
    session_digest BINARY(32) NULL,
    session_expires_at BIGINT UNSIGNED NULL,
    revoked_at BIGINT UNSIGNED NULL,
    PRIMARY KEY (workspace_id,event_id,id),
    UNIQUE KEY guest_token (token_digest),
    UNIQUE KEY guest_session (session_digest),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    FOREIGN KEY (workspace_id,event_id,invitation_id) REFERENCES organizer_invitations(workspace_id,event_id,id) ON DELETE CASCADE,
    CHECK ((scope='PRIVATE' AND invitation_id IS NULL) OR (scope='INVITE_ONLY' AND invitation_id IS NOT NULL)),
    CHECK (policy_version BETWEEN 1 AND 999999999999999999),
    CHECK (issued_at>0 AND expires_at>issued_at AND expires_at<=253402300799),
    CHECK ((redeemed_at IS NULL AND session_digest IS NULL AND session_expires_at IS NULL) OR
           (redeemed_at IS NOT NULL AND session_digest IS NOT NULL AND session_expires_at IS NOT NULL AND redeemed_at>=issued_at AND session_expires_at>redeemed_at AND session_expires_at<=expires_at)),
    CHECK (revoked_at IS NULL OR revoked_at BETWEEN 1 AND 253402300799)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
