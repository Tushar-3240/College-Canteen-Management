<?php
/**
 * CanteenQ — central configuration.
 *
 * This file is blocked from direct browser access by includes/.htaccess.
 * Change the database values here if your XAMPP MySQL uses a password.
 */

// ---- Site ----
define('SITE_NAME', 'CanteenQ');
define('SITE_TAGLINE', 'Your Campus Cravings, Just a Tap Away.');
define('COLLEGE_NAME', 'BMSIT&M, Yelahanka');

// Leave as null to auto-detect (works for http://localhost/CanteenQ/).
// Set to e.g. '/CanteenQ' only if links ever break on your machine.
define('BASE_URL_OVERRIDE', null);

// ---- Database (used from Stage 2) ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'canteenq_db');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: empty password

// ---- Accounts ----
// Leave '' to accept any email. Set to e.g. 'bmsit.in' to allow only college emails.
define('COLLEGE_EMAIL_DOMAIN', '');

// ---- Business rules ----
define('CANCEL_WINDOW_MINUTES', 5);   // students may cancel within 5 minutes of placing
define('MAX_QTY_PER_ITEM', 20);       // most of one item in a single order
define('MAX_ACTIVE_ORDERS', 3);       // unfinished orders a student may have at once
define('CROWD_POLL_SECONDS', 15);     // crowd meter refresh interval
define('ORDER_POLL_SECONDS', 10);     // order status refresh interval

date_default_timezone_set('Asia/Kolkata');
