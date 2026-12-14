-- DESIGN DRAFT ONLY. Requires accepted publication and guest access schema.
-- One reserved SMTP attempt per grant. No recipient address, token, subject or body is stored.
-- Preserve the attempt when a grant/invitation is deleted; this also preserves the event budget.
CREATE TABLE guest_invitation_mail_attempts (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    grant_id BINARY(16) NOT NULL,
    claim_id BINARY(16) NOT NULL,
    reserved_at BIGINT UNSIGNED NOT NULL,
    finished_at BIGINT UNSIGNED NULL,
    status ENUM('RESERVED','SMTP_ACCEPTED','TRANSIENT_FAILURE','PERMANENT_FAILURE','UNCERTAIN','SUPPRESSED') NOT NULL,
    PRIMARY KEY (workspace_id,event_id,grant_id),
    KEY guest_mail_budget (workspace_id,event_id,reserved_at),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    CHECK (reserved_at BETWEEN 1 AND 253402300799),
    CHECK ((status='RESERVED' AND finished_at IS NULL) OR
           (status<>'RESERVED' AND finished_at IS NOT NULL AND finished_at>=reserved_at AND finished_at<=253402300799))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
