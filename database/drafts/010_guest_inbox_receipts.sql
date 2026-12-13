-- DESIGN DRAFT ONLY. Requires accepted 002 and 009. Not a live migration.
-- Retry identity is scoped to a redeemed grant. Retention must preserve receipts while a grant is usable.
CREATE TABLE guest_inbox_receipts (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    grant_id BINARY(16) NOT NULL,
    request_id BINARY(16) NOT NULL,
    message_id BINARY(16) NOT NULL,
    payload_hash BINARY(32) NOT NULL,
    PRIMARY KEY (workspace_id,event_id,grant_id,request_id),
    UNIQUE KEY guest_inbox_message (workspace_id,event_id,message_id),
    FOREIGN KEY (workspace_id,event_id,grant_id) REFERENCES event_guest_grants(workspace_id,event_id,id) ON DELETE CASCADE,
    FOREIGN KEY (workspace_id,event_id,message_id) REFERENCES organizer_inbox(workspace_id,event_id,id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
