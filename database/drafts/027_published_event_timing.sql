-- DESIGN DRAFT ONLY. Requires accepted 008 and 018. No production migration.
-- Explicit opt-in to exactly one immutable private timing revision under the current publication policy.
-- A withdrawal retains the monotonic sequence but clears every reference to the selected timing.
CREATE TABLE event_published_timing (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    version INT UNSIGNED NOT NULL,
    policy_version BIGINT UNSIGNED NULL,
    revision_id BINARY(16) NULL,
    timing_version INT UNSIGNED NULL,
    changed_at BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (workspace_id,event_id),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    FOREIGN KEY (workspace_id,event_id,revision_id) REFERENCES event_revisions(workspace_id,event_id,id),
    FOREIGN KEY (workspace_id,event_id,timing_version) REFERENCES organizer_event_timing_revisions(workspace_id,event_id,version),
    CHECK (version BETWEEN 1 AND 2147483647 AND changed_at BETWEEN 1 AND 253402300799),
    CHECK ((policy_version IS NULL AND revision_id IS NULL AND timing_version IS NULL)
        OR (policy_version IS NOT NULL AND revision_id IS NOT NULL AND timing_version IS NOT NULL
            AND policy_version BETWEEN 1 AND 999999999999999999 AND timing_version BETWEEN 1 AND 10000))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
