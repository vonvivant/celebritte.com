-- DESIGN DRAFT ONLY. Never apply to a live database.
-- Private planning rules; no delivery destinations, job queue or consent grants.
CREATE TABLE organizer_remember_rule_revisions (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    rule_id BINARY(16) NOT NULL,
    version INT UNSIGNED NOT NULL,
    actor_id BINARY(16) NOT NULL,
    rule_json VARBINARY(2048) NULL,
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (workspace_id,event_id,rule_id,version),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    FOREIGN KEY (workspace_id,actor_id) REFERENCES memberships(workspace_id,user_id),
    CHECK (version BETWEEN 1 AND 1000),
    CHECK (rule_json IS NULL OR OCTET_LENGTH(rule_json)>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
