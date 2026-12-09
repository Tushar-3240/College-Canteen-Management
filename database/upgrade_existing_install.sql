-- =====================================================================
--  CanteenQ — upgrade an EXISTING canteenq_db (keeps users and orders)
--
--  Only needed if you imported canteenq_db.sql before Stage 4.
--  phpMyAdmin → click canteenq_db on the left → Import → this file → Go.
--  (A fresh import of canteenq_db.sql already includes these changes.)
-- =====================================================================
USE canteenq_db;

-- Stage 4: optional note for the kitchen at checkout
ALTER TABLE orders ADD COLUMN IF NOT EXISTS notes VARCHAR(150) DEFAULT NULL AFTER payment_method;

-- Stage 8: page hit counter for the Experiment 5 demo
CREATE TABLE IF NOT EXISTS page_hits (
    page  VARCHAR(60) NOT NULL,
    hits  INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (page)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
