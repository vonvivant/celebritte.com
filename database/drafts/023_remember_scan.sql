-- DESIGN DRAFT ONLY. Requires 022. No automatic installation or cron.
CREATE TABLE organizer_remember_scan (
    merchant VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    environment ENUM('sandbox','production') NOT NULL,
    last_workspace_id BINARY(16) NULL,
    last_event_id BINARY(16) NULL,
    version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    updated_at DATETIME(6) NOT NULL,
    PRIMARY KEY (merchant,environment),
    CHECK ((last_workspace_id IS NULL AND last_event_id IS NULL) OR (last_workspace_id IS NOT NULL AND last_event_id IS NOT NULL)),
    CHECK (version BETWEEN 1 AND 999999999999999999)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
