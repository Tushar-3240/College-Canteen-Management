<?php
/**
 * CanteenQ — database connection (PDO + MySQL).
 *
 * Usage anywhere:   $rows = db()->query('SELECT ...')->fetchAll();
 *                   $stmt = db()->prepare('SELECT ... WHERE id = ?');
 *                   $stmt->execute([$id]);
 *
 * Why PDO prepared statements? The SQL and the user's values travel to
 * MySQL separately, so a value can never change the SQL (no SQL injection).
 */
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;                 // one connection per page request
    if ($pdo !== null) return $pdo;

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // errors throw exceptions
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // rows as ['column' => value]
        PDO::ATTR_EMULATE_PREPARES   => false,                   // real prepared statements
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        // Match MySQL's clock to PHP's (Asia/Kolkata) so NOW() and date() agree.
        $pdo->exec("SET time_zone = '+05:30'");
    } catch (PDOException $e) {
        // Log the real reason for the developer; show a friendly page to the user.
        // We never print $e->getMessage() to the browser — it can reveal server details.
        error_log('CanteenQ DB connection failed: ' . $e->getMessage());
        db_unavailable_page();
    }
    return $pdo;
}

/** Friendly page shown when MySQL is not running or the database is missing. */
function db_unavailable_page(): void
{
    if (PHP_SAPI === 'cli') {   // command-line scripts (e.g. create_admin.php)
        fwrite(STDERR, "Could not connect to MySQL database '" . DB_NAME . "'.\n"
                     . "Start MySQL in XAMPP and import database/canteenq_db.sql first.\n");
        exit(1);
    }
    http_response_code(503);
    $isApi = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false;
    if ($isApi) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Database unavailable. Please try again shortly.']);
        exit;
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>CanteenQ — temporarily unavailable</title>'
       . '<style>body{font-family:system-ui,sans-serif;background:#FFF9F2;color:#292522;display:grid;place-items:center;min-height:100vh;margin:0;padding:24px}'
       . 'div{max-width:440px;text-align:center}h1{font-size:1.5rem}p{color:#6E625A}code{background:#FFEBDD;padding:2px 6px;border-radius:6px}</style></head>'
       . '<body><div><h1>We can\'t reach the kitchen right now</h1>'
       . '<p>CanteenQ couldn\'t connect to its database. If you\'re running it locally, start <b>MySQL</b> in the XAMPP Control Panel '
       . 'and make sure <code>canteenq_db</code> has been imported.</p></div></body></html>';
    exit;
}
