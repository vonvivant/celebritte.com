-- DESIGN DRAFT ONLY. Never apply to a live database.
-- Append-only manual estimates; no order, payment, balance or guest liability.
CREATE TABLE organizer_money_goal_revisions (
    workspace_id BINARY(16) NOT NULL,
    event_id BINARY(16) NOT NULL,
    version INT UNSIGNED NOT NULL,
    actor_id BINARY(16) NOT NULL,
    currency ENUM('ARS','BRL','CLP','COP','MXN','PEN','PYG','USD','UYU') NOT NULL,
    fund_target BIGINT UNSIGNED NULL,
    fund_declared BIGINT UNSIGNED NOT NULL,
    card_unit BIGINT UNSIGNED NOT NULL,
    card_quantity INT UNSIGNED NOT NULL,
    card_declared BIGINT UNSIGNED NOT NULL,
    card_basis ENUM('person','card','family') NOT NULL,
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (workspace_id,event_id,version),
    FOREIGN KEY (workspace_id,event_id) REFERENCES events(workspace_id,id),
    FOREIGN KEY (workspace_id,actor_id) REFERENCES memberships(workspace_id,user_id),
    CHECK (version BETWEEN 1 AND 10000),
    CHECK (fund_target IS NULL OR fund_target BETWEEN 1 AND 1000000000000),
    CHECK (fund_declared <= 1000000000000 AND card_declared <= 1000000000000),
    CHECK (card_unit <= 1000000000000 AND card_quantity <= 1000000),
    CHECK (card_unit * card_quantity <= 1000000000000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
