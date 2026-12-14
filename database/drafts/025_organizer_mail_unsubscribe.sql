-- DESIGN DRAFT ONLY. Requires 024. Bearer values and addresses are never persisted here.
CREATE TABLE organizer_mail_unsubscribe_tokens (
    token_digest BINARY(32) NOT NULL PRIMARY KEY,
    email_digest BINARY(32) NOT NULL,
    issued_at DATETIME(6) NOT NULL,
    expires_at DATETIME(6) NOT NULL,
    INDEX organizer_unsubscribe_expiry (expires_at,token_digest),
    CHECK (expires_at>issued_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
