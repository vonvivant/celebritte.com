-- DESIGN DRAFT ONLY. Shared suppression for optional organizer and Remember mail.
-- Separate database per deployment/environment. No plaintext email or provider payload.
CREATE TABLE organizer_mail_suppression (
    email_digest BINARY(32) NOT NULL PRIMARY KEY,
    reason ENUM('unsubscribe','hard_bounce','complaint','operator') NOT NULL,
    blocked BOOLEAN NOT NULL,
    version BIGINT UNSIGNED NOT NULL,
    changed_at DATETIME(6) NOT NULL,
    CHECK (blocked IN (0,1)),
    CHECK (blocked=1 OR reason='operator'),
    CHECK (version BETWEEN 1 AND 999999999999999999)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
