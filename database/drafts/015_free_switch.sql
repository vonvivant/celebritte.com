-- DESIGN DRAFT ONLY. Requires accepted 007 and 013/014. Disabled by default.
CREATE TABLE billing_free_switch (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    enabled BOOLEAN NOT NULL DEFAULT FALSE,
    admin_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
    CHECK (id=1 AND enabled IN (0,1) AND admin_version BETWEEN 1 AND 999999999999999999)
) ENGINE=InnoDB;
INSERT INTO billing_free_switch(id) VALUES(1);
