-- DESIGN DRAFT ONLY. Never apply to a live database.
-- Private event timing revisions; independent of published Studio revision and delivery rules.
CREATE TABLE organizer_event_timing_revisions (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    version INT UNSIGNED NOT NULL,
    actor_id BINARY(16) NOT NULL,
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    time_zone VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NULL,
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (workspace_id,event_id,version),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    FOREIGN KEY (workspace_id,actor_id) REFERENCES memberships(workspace_id,user_id),
    CHECK (version BETWEEN 1 AND 10000),
    CHECK ((starts_at IS NULL AND ends_at IS NULL AND time_zone IS NULL)
        OR (starts_at IS NOT NULL AND ends_at IS NOT NULL AND time_zone IS NOT NULL
            AND CHAR_LENGTH(time_zone)>0 AND ends_at>starts_at
            AND starts_at>='2000-01-01 00:00:00' AND ends_at<'2101-01-01 00:00:00'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
