-- DESIGN DRAFT ONLY. Not in database/migrations; do not execute on a live database.
-- Requires reviewed 001, engine acceptance, migration runner and separate grants.
-- All event-owned rows carry a composite FK; cross-event references must fail.
CREATE TABLE organizer_settings (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    guest_target INT UNSIGNED NULL,
    share_wishes BOOLEAN NOT NULL DEFAULT FALSE,
    version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (workspace_id,event_id),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    CHECK (guest_target IS NULL OR guest_target BETWEEN 1 AND 1000000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE organizer_invitations (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    id BINARY(16) NOT NULL,
    capacity INT UNSIGNED NOT NULL,
    confirmed INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('pending','confirmed','declined') NOT NULL DEFAULT 'pending',
    version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (workspace_id,event_id,id),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    CHECK (capacity BETWEEN 1 AND 1000000),
    CHECK (confirmed <= capacity),
    CHECK ((status='confirmed' AND confirmed>0) OR (status<>'confirmed' AND confirmed=0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE organizer_schedule (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    id BINARY(16) NOT NULL,
    title VARCHAR(400) NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    visibility ENUM('private','guests') NOT NULL DEFAULT 'private',
    version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (workspace_id,event_id,id),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    CHECK (ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE organizer_wishlist (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    id BINARY(16) NOT NULL,
    title VARCHAR(400) NOT NULL,
    description TEXT NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    priority TINYINT UNSIGNED NOT NULL,
    status ENUM('desired','reserved','received') NOT NULL DEFAULT 'desired',
    visibility ENUM('private','guests') NOT NULL DEFAULT 'private',
    link VARCHAR(2048) NULL,
    version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (workspace_id,event_id,id),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    CHECK (quantity BETWEEN 1 AND 10000),
    CHECK (priority BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE organizer_inbox (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    id BINARY(16) NOT NULL,
    kind ENUM('message','wish') NOT NULL,
    body TEXT NOT NULL,
    moderation ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    archived BOOLEAN NOT NULL DEFAULT FALSE,
    created_at BIGINT UNSIGNED NOT NULL,
    version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (workspace_id,event_id,id),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    CHECK (is_read IN (0,1) AND archived IN (0,1)),
    CHECK (created_at <= 253402300799)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Intents contain no email address, message body, token or SMTP credential.
-- Lease generation is a fencing value; a stale worker cannot complete a newer attempt.
CREATE TABLE organizer_outbox (
    dedupe_key BINARY(32) NOT NULL PRIMARY KEY,
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    occurrence_id BINARY(16) NOT NULL,
    recipient_id BINARY(16) NOT NULL,
    kind ENUM('rsvp.confirmed','rsvp.changed','message.received','wish.received') NOT NULL,
    locale ENUM('es','en','pt') NOT NULL,
    state ENUM('PENDING','LEASED','SENT','FAILED','AMBIGUOUS','SUPPRESSED') NOT NULL DEFAULT 'PENDING',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    lease_generation BIGINT UNSIGNED NOT NULL DEFAULT 0,
    available_at DATETIME(6) NULL,
    lease_until DATETIME(6) NULL,
    created_at DATETIME(6) NOT NULL,
    UNIQUE KEY organizer_intent_scope (workspace_id,event_id,occurrence_id,recipient_id,kind),
    INDEX organizer_due (state,available_at),
    INDEX organizer_expired_lease (state,lease_until),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    FOREIGN KEY (workspace_id,recipient_id) REFERENCES memberships(workspace_id,user_id),
    CHECK (attempts <= 6),
    CHECK ((state='LEASED' AND lease_until IS NOT NULL) OR (state<>'LEASED' AND lease_until IS NULL)),
    CHECK ((state='PENDING' AND available_at IS NOT NULL) OR (state<>'PENDING' AND available_at IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
