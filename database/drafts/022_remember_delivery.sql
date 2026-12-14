-- DESIGN DRAFT ONLY. Requires accepted 002 and 021. Never apply to a live database.
-- All supported schedule updates invalidate old anchor evidence, including same-date edits.
ALTER TABLE organizer_schedule
    ADD COLUMN remember_changed_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6);
-- Queue is explicit; existing planning ledger rows are not automatically authorized or enqueued.
CREATE TABLE organizer_remember_delivery (
    occurrence_id BINARY(16) NOT NULL PRIMARY KEY,
    dedupe_key BINARY(32) NOT NULL UNIQUE,
    merchant VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    environment ENUM('sandbox','production') NOT NULL,
    locale ENUM('es','en','pt') NOT NULL,
    state ENUM('PENDING','LEASED','SENT','FAILED','AMBIGUOUS','SUPPRESSED') NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    lease_generation BIGINT UNSIGNED NOT NULL DEFAULT 0,
    available_at DATETIME(6) NULL,
    lease_until DATETIME(6) NULL,
    created_at DATETIME(6) NOT NULL,
    INDEX remember_delivery_due (merchant,environment,state,available_at),
    INDEX remember_delivery_expired (merchant,environment,state,lease_until),
    FOREIGN KEY (occurrence_id) REFERENCES organizer_remember_occurrences(occurrence_id),
    CHECK (attempts<=6),
    CHECK ((state='LEASED' AND lease_until IS NOT NULL) OR (state<>'LEASED' AND lease_until IS NULL)),
    CHECK ((state='PENDING' AND available_at IS NOT NULL) OR (state<>'PENDING' AND available_at IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
