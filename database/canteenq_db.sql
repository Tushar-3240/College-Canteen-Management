-- =====================================================================
--  CanteenQ — database schema + starter data
--  Database: canteenq_db   (MySQL 5.7+ / MariaDB 10.4+ as in XAMPP)
--
--  HOW TO IMPORT (XAMPP):
--    phpMyAdmin → Import → choose this file → Go.
--    It creates the database by itself; you don't need to make it first.
--
--  WARNING: importing again DROPS the tables and starts fresh
--           (all users and orders are deleted).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS canteenq_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE canteenq_db;

SET NAMES utf8mb4;
SET time_zone = '+05:30';

-- Drop in reverse order of dependency (children before parents).
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS menu_items;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS canteens;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS token_counters;
DROP TABLE IF EXISTS site_visits;
DROP TABLE IF EXISTS page_hits;

-- ---------------------------------------------------------------------
-- users: students and administrators
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    password    VARCHAR(255) NOT NULL,                 -- password_hash() output, never plain text
    role        ENUM('student','admin') NOT NULL DEFAULT 'student',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)                  -- one account per email
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- canteens: the three campus canteens
--   capacity         = orders the kitchen handles comfortably at once
--   avg_prep_minutes = normal preparation time when it's not busy
--   (both feed the crowd meter — see README)
-- ---------------------------------------------------------------------
CREATE TABLE canteens (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name              VARCHAR(80)  NOT NULL,
    slug              VARCHAR(80)  NOT NULL,
    tagline           VARCHAR(120) NOT NULL DEFAULT '',
    description       VARCHAR(500) NOT NULL DEFAULT '',
    image             VARCHAR(255) DEFAULT NULL,
    opening_hours     VARCHAR(60)  NOT NULL DEFAULT '',
    capacity          SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    avg_prep_minutes  TINYINT UNSIGNED NOT NULL DEFAULT 8,
    is_open           TINYINT(1) NOT NULL DEFAULT 1,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_canteens_name (name),
    UNIQUE KEY uq_canteens_slug (slug),
    CONSTRAINT chk_canteens_capacity CHECK (capacity BETWEEN 1 AND 500),
    CONSTRAINT chk_canteens_prep     CHECK (avg_prep_minutes BETWEEN 1 AND 120)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- categories: each canteen has its own menu sections
--   icon = name of the illustration in assets/images/food/ used when an
--          item has no photo of its own
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    canteen_id     INT UNSIGNED NOT NULL,
    category_name  VARCHAR(60) NOT NULL,
    icon           VARCHAR(40) NOT NULL DEFAULT 'meals',
    sort_order     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_category_per_canteen (canteen_id, category_name),
    UNIQUE KEY uq_category_id_canteen (id, canteen_id),   -- lets menu_items check the pair below
    CONSTRAINT fk_categories_canteen FOREIGN KEY (canteen_id)
        REFERENCES canteens (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- menu_items: food on each canteen's menu
--   The composite foreign key (category_id, canteen_id) guarantees an
--   item's category belongs to the SAME canteen as the item.
-- ---------------------------------------------------------------------
CREATE TABLE menu_items (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    canteen_id     INT UNSIGNED NOT NULL,
    category_id    INT UNSIGNED NOT NULL,
    item_name      VARCHAR(100) NOT NULL,
    description    VARCHAR(255) NOT NULL DEFAULT '',
    price          DECIMAL(8,2) NOT NULL,
    image          VARCHAR(255) DEFAULT NULL,             -- file in assets/images/food/, or NULL
    is_veg         TINYINT(1) NOT NULL DEFAULT 1,
    is_bestseller  TINYINT(1) NOT NULL DEFAULT 0,
    is_available   TINYINT(1) NOT NULL DEFAULT 1,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_menu_canteen_available (canteen_id, is_available),
    CONSTRAINT chk_menu_price CHECK (price > 0),
    CONSTRAINT fk_menu_canteen FOREIGN KEY (canteen_id)
        REFERENCES canteens (id) ON DELETE CASCADE,
    CONSTRAINT fk_menu_category FOREIGN KEY (category_id, canteen_id)
        REFERENCES categories (id, canteen_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- orders: one row per order
--   token_id is unique, e.g. CQ-20261209-001 (generated in PHP, Stage 5)
--   Orders are never deleted when a menu item or canteen changes:
--   RESTRICT stops a canteen/user with orders from being removed.
-- ---------------------------------------------------------------------
CREATE TABLE orders (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    canteen_id      INT UNSIGNED NOT NULL,
    token_id        VARCHAR(20) NOT NULL,
    total_amount    DECIMAL(10,2) NOT NULL,
    status          ENUM('Placed','Accepted','Preparing','Ready for Pickup','Completed','Cancelled')
                    NOT NULL DEFAULT 'Placed',
    payment_method  VARCHAR(30) NOT NULL DEFAULT 'Pay at Counter',
    notes           VARCHAR(150) DEFAULT NULL,                -- optional "note for the kitchen"
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_token (token_id),
    KEY idx_orders_canteen_status (canteen_id, status),    -- crowd meter
    KEY idx_orders_user_created (user_id, created_at),     -- My Orders page
    CONSTRAINT chk_orders_total CHECK (total_amount >= 0),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_orders_canteen FOREIGN KEY (canteen_id)
        REFERENCES canteens (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- order_items: the lines of each order
--   item_name and price are SNAPSHOTS taken when ordering, so changing
--   a menu price later does not change old bills.
-- ---------------------------------------------------------------------
CREATE TABLE order_items (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id      INT UNSIGNED NOT NULL,
    menu_item_id  INT UNSIGNED DEFAULT NULL,
    item_name     VARCHAR(100) NOT NULL,
    quantity      SMALLINT UNSIGNED NOT NULL,
    price         DECIMAL(8,2) NOT NULL,
    subtotal      DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    CONSTRAINT chk_order_items_qty CHECK (quantity BETWEEN 1 AND 20),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
        REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_menu FOREIGN KEY (menu_item_id)
        REFERENCES menu_items (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- token_counters: one row per day, holds the last token number issued.
-- Incremented atomically when an order is placed (Stage 5).
-- ---------------------------------------------------------------------
CREATE TABLE token_counters (
    order_date   DATE NOT NULL,
    last_number  INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (order_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- site_visits: Experiment 5 — PHP visitor counter (one row per visit)
-- ---------------------------------------------------------------------
CREATE TABLE site_visits (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    visited_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ip_hash     CHAR(64) NOT NULL,                        -- SHA-256 of the IP, not the IP itself
    PRIMARY KEY (id),
    KEY idx_visits_date (visited_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- page_hits: Experiment 5 demo page — counts EVERY load of a page
-- (site_visits above counts one visit per browser session)
-- ---------------------------------------------------------------------
CREATE TABLE page_hits (
    page  VARCHAR(60) NOT NULL,
    hits  INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (page)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
--  STARTER DATA  (prices are placeholders — edit them freely)
-- =====================================================================

INSERT INTO canteens (id, name, slug, tagline, description, image, opening_hours, capacity, avg_prep_minutes) VALUES
(1, 'Food Court',    'food-court',    'Meals, snacks & beverages',
    'The big hall for full meals — South & North Indian plates, quick snacks and cold drinks.',
    'food-court.jpg',    '8:00 AM – 5:00 PM', 20, 10),
(2, 'Bake n Bites',  'bake-n-bites',  'Cakes, pastries & sandwiches',
    'Fresh bakes from the glass counter — pastries, cakes, puffs and grilled sandwiches.',
    'bake-n-bites.jpg',  '9:00 AM – 6:00 PM', 12, 7),
(3, 'Kaapi Kuteera', 'kaapi-kuteera', 'Filter coffee, chai & quick bites',
    'The open-air café for filter kaapi, chai and something quick between classes.',
    'kaapi-kuteera.jpg', '7:30 AM – 6:30 PM', 15, 4);

INSERT INTO categories (id, canteen_id, category_name, icon, sort_order) VALUES
-- Food Court
(1,  1, 'Meals',        'meals',        1),
(2,  1, 'South Indian', 'south-indian', 2),
(3,  1, 'North Indian', 'north-indian', 3),
(4,  1, 'Snacks',       'snacks',       4),
(5,  1, 'Beverages',    'beverages',    5),
-- Bake n Bites
(6,  2, 'Cakes',        'cake',         1),
(7,  2, 'Pastries',     'pastry',       2),
(8,  2, 'Sandwiches',   'sandwich',     3),
(9,  2, 'Bakery Items', 'bakery',       4),
(10, 2, 'Beverages',    'beverages',    5),
-- Kaapi Kuteera
(11, 3, 'Coffee',       'coffee',       1),
(12, 3, 'Tea',          'tea',          2),
(13, 3, 'Snacks',       'snacks',       3),
(14, 3, 'Sandwiches',   'sandwich',     4),
(15, 3, 'Quick Bites',  'quick-bites',  5);

-- Columns: canteen, category, name, description, price, is_veg, is_bestseller, is_available
INSERT INTO menu_items (canteen_id, category_id, item_name, description, price, is_veg, is_bestseller, is_available) VALUES
-- ---------- Food Court ----------
(1, 1, 'South Indian Meals',      'Rice, sambar, rasam, palya, curd, pickle and papad.',      80.00, 1, 1, 1),
(1, 1, 'North Indian Thali',      '2 rotis, dal, paneer curry, jeera rice, salad and sweet.', 100.00, 1, 0, 1),
(1, 1, 'Veg Biryani',             'Fragrant basmati with vegetables, served with raita.',      90.00, 1, 0, 1),
(1, 1, 'Chicken Biryani',         'Dum-style biryani with tender chicken and raita.',         130.00, 0, 1, 1),
(1, 1, 'Curd Rice',               'Cool curd rice tempered with mustard and curry leaves.',     50.00, 1, 0, 1),
(1, 2, 'Masala Dosa',             'Crisp dosa, potato palya, coconut chutney and sambar.',     60.00, 1, 1, 1),
(1, 2, 'Plain Dosa',              'Golden, crisp and served with chutney and sambar.',         45.00, 1, 0, 1),
(1, 2, 'Idli Vada',               'Two soft idlis and one crispy vada with sambar.',           45.00, 1, 0, 1),
(1, 2, 'Set Dosa',                'Three spongy dosas with sagu and chutney.',                 55.00, 1, 0, 1),
(1, 2, 'Rava Idli',               'Semolina idli with cashews, served with chutney.',          45.00, 1, 0, 0),
(1, 3, 'Chole Bhature',           'Spicy chickpea curry with two fluffy bhature.',             80.00, 1, 0, 1),
(1, 3, 'Paneer Butter Masala',    'Creamy paneer curry with two butter rotis.',               110.00, 1, 1, 1),
(1, 3, 'Veg Fried Rice',          'Wok-tossed rice with vegetables and spring onion.',          80.00, 1, 0, 1),
(1, 3, 'Chicken Fried Rice',      'Wok-tossed rice with chicken, egg and spring onion.',       100.00, 0, 0, 1),
(1, 4, 'Gobi Manchurian',         'Crispy cauliflower tossed in a tangy Indo-Chinese sauce.',   70.00, 1, 1, 1),
(1, 4, 'Pani Puri',               'Six puris with spiced water, potato and tamarind.',          40.00, 1, 0, 1),
(1, 4, 'Masala Puri',             'Crushed puris in hot peas masala with onion and sev.',      40.00, 1, 0, 1),
(1, 4, 'Bhel Puri',               'Puffed rice, sev, onion, tomato and chutneys.',              40.00, 1, 0, 1),
(1, 5, 'Fresh Lime Soda',         'Sweet, salted or mixed — your choice at the counter.',      30.00, 1, 0, 1),
(1, 5, 'Buttermilk',              'Spiced majjige with ginger and coriander.',                  20.00, 1, 0, 1),
(1, 5, 'Mango Juice',             'Thick mango juice, served chilled.',                         50.00, 1, 0, 1),

-- ---------- Bake n Bites ----------
(2, 6,  'Chocolate Truffle Slice', 'Rich chocolate sponge layered with truffle ganache.',      60.00, 1, 1, 1),
(2, 6,  'Black Forest Slice',      'Chocolate sponge, whipped cream and cherries.',            55.00, 1, 0, 1),
(2, 6,  'Red Velvet Slice',        'Velvety red sponge with cream-cheese frosting.',           70.00, 1, 0, 0),
(2, 6,  'Pineapple Slice',         'Light vanilla sponge with pineapple cream.',               45.00, 1, 0, 1),
(2, 7,  'Chocolate Pastry',        'Moist chocolate sponge layered with ganache.',             55.00, 1, 1, 1),
(2, 7,  'Butterscotch Pastry',     'Butterscotch cream with crunchy praline bits.',            50.00, 1, 0, 1),
(2, 7,  'Vanilla Cupcake',         'Soft vanilla cupcake with a swirl of frosting.',           40.00, 1, 0, 1),
(2, 7,  'Cream Roll',              'Flaky pastry cone filled with sweet cream.',               25.00, 1, 0, 1),
(2, 7,  'Chocolate Donut',         'Fluffy donut dipped in chocolate glaze.',                  45.00, 1, 0, 1),
(2, 8,  'Veg Grilled Sandwich',    'Cheese, veggies and mint chutney, grilled golden.',        70.00, 1, 1, 1),
(2, 8,  'Cheese Corn Sandwich',    'Sweet corn and melted cheese in toasted bread.',           75.00, 1, 0, 1),
(2, 8,  'Paneer Tikka Sandwich',   'Smoky paneer tikka with onions and mint mayo.',            90.00, 1, 0, 1),
(2, 8,  'Egg Mayo Sandwich',       'Chopped egg in creamy mayo with lettuce.',                 70.00, 0, 0, 1),
(2, 8,  'Chicken Club Sandwich',   'Triple-decker with chicken, egg, lettuce and tomato.',    110.00, 0, 0, 1),
(2, 9,  'Veg Puff',                'Flaky puff pastry with spiced vegetable filling.',         25.00, 1, 1, 1),
(2, 9,  'Egg Puff',                'Flaky puff with half a boiled egg in onion masala.',       30.00, 0, 0, 1),
(2, 9,  'Chicken Puff',            'Flaky puff filled with spicy chicken masala.',             40.00, 0, 0, 1),
(2, 9,  'Garlic Bread',            'Toasted bread with garlic butter and herbs.',              60.00, 1, 0, 1),
(2, 9,  'Butter Croissant',        'Buttery, flaky, baked fresh every morning.',               60.00, 1, 0, 1),
(2, 10, 'Cold Coffee',             'Chilled coffee blended with milk and ice cream.',          60.00, 1, 0, 1),
(2, 10, 'Chocolate Shake',         'Thick chocolate milkshake.',                               70.00, 1, 0, 1),
(2, 10, 'Hot Chocolate',           'Creamy hot chocolate for a rainy afternoon.',              60.00, 1, 0, 1),
(2, 10, 'Lemon Iced Tea',          'Chilled black tea with lemon.',                            40.00, 1, 0, 1),

-- ---------- Kaapi Kuteera ----------
(3, 11, 'Filter Coffee',           'Strong South Indian decoction with frothy milk.',          20.00, 1, 1, 1),
(3, 11, 'Jaggery Filter Coffee',   'Our filter coffee, sweetened with jaggery.',               25.00, 1, 0, 1),
(3, 11, 'Instant Coffee',          'Classic milky instant coffee.',                            15.00, 1, 0, 1),
(3, 11, 'Black Coffee',            'Strong and unsweetened.',                                  15.00, 1, 0, 1),
(3, 12, 'Masala Chai',             'Ginger-cardamom chai, brewed strong.',                     15.00, 1, 1, 1),
(3, 12, 'Ginger Tea',              'Milky tea with fresh ginger.',                             15.00, 1, 0, 1),
(3, 12, 'Lemon Tea',               'Light black tea with lemon and a hint of honey.',          15.00, 1, 0, 1),
(3, 12, 'Green Tea',               'Hot green tea, no milk or sugar.',                         20.00, 1, 0, 0),
(3, 13, 'Samosa (2 pcs)',          'Crunchy samosas with green chutney.',                      30.00, 1, 1, 1),
(3, 13, 'Onion Pakoda',            'Crispy onion fritters, perfect with chai.',                30.00, 1, 0, 1),
(3, 13, 'Mirchi Bajji',            'Batter-fried green chillies with onion topping.',          30.00, 1, 0, 1),
(3, 13, 'Maddur Vada',             'Crisp Karnataka-style vada with onion and semolina.',      25.00, 1, 0, 1),
(3, 14, 'Bread Butter Jam',        'Toasted bread with butter and mixed-fruit jam.',           30.00, 1, 0, 1),
(3, 14, 'Veg Sandwich',            'Cucumber, tomato, onion and green chutney.',               40.00, 1, 0, 1),
(3, 14, 'Cheese Toast',            'Bread topped with melted cheese and pepper.',              45.00, 1, 0, 1),
(3, 14, 'Masala Toast',            'Toasted sandwich with spicy potato filling.',              45.00, 1, 1, 1),
(3, 15, 'Masala Maggi',            'Hot Maggi noodles with veggies and masala.',               40.00, 1, 1, 1),
(3, 15, 'Cheese Maggi',            'Maggi noodles loaded with melted cheese.',                 50.00, 1, 0, 1),
(3, 15, 'Bun Maska',               'Soft bun with a generous layer of butter.',                25.00, 1, 0, 1),
(3, 15, 'Poha',                    'Flattened rice with peanuts, onion and lemon.',            30.00, 1, 0, 1),
(3, 15, 'Egg Bhurji Pav',          'Spiced scrambled eggs with two buttered pavs.',            50.00, 0, 0, 1);

-- The administrator account is NOT created here (no passwords in SQL files).
-- After importing, run database/create_admin.php from the command line (Stage 3).
