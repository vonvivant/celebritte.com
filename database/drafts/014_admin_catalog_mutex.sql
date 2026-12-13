-- DESIGN DRAFT ONLY. Requires accepted 005 and 013; no prices are seeded.
-- All administrative writes of price terms/flags must lock this existing singleton first
-- after authenticating the actor. Prevents overlapping activation in empty ranges.
CREATE TABLE admin_catalog_mutex (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    CHECK (id=1)
) ENGINE=InnoDB;
INSERT INTO admin_catalog_mutex(id) VALUES(1);
