-- DESIGN DRAFT ONLY. Requires 001, 019 and 020; optional 018 for the main event anchor.
-- No worker reads this ledger for delivery. A row means materialized planning only.
CREATE TABLE organizer_remember_occurrences (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    rule_id BINARY(16) NOT NULL,
    ordinal SMALLINT UNSIGNED NOT NULL,
    occurrence_id BINARY(16) NOT NULL,
    rule_version INT UNSIGNED NOT NULL,
    recipient_id BINARY(16) NOT NULL,
    consent_version BIGINT UNSIGNED NOT NULL,
    planned_at DATETIME(6) NOT NULL,
    anchor_at DATETIME NULL,
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (workspace_id,event_id,rule_id,ordinal),
    UNIQUE KEY remember_occurrence_id (occurrence_id),
    INDEX remember_occurrence_time (planned_at,occurrence_id),
    FOREIGN KEY (workspace_id,event_id,rule_id,rule_version) REFERENCES organizer_remember_rule_revisions(workspace_id,event_id,rule_id,version),
    FOREIGN KEY (workspace_id,recipient_id) REFERENCES memberships(workspace_id,user_id),
    CHECK (ordinal<366),
    CHECK (rule_version BETWEEN 1 AND 999),
    CHECK (consent_version BETWEEN 1 AND 999999999999999999),
    CHECK (planned_at<=created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
