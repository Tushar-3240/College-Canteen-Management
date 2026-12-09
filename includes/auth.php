<?php
/**
 * CanteenQ — sessions and authentication.
 *
 * Include this FIRST on every page (before any HTML is printed), because it
 * starts the session and sends security headers.
 *
 *   require_login();   → students and admins only (others go to login.php)
 *   require_admin();   → admins only
 *   current_user();    → ['id', 'name', 'email', 'role'] or null
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';

define('SESSION_IDLE_MINUTES', 120);   // log out after 2 hours of no activity
define('MAX_LOGIN_ATTEMPTS', 5);       // wrong passwords allowed…
define('LOGIN_LOCK_SECONDS', 60);      // …before a 1-minute pause

/* ---------- Security headers (sent with every page) ---------- */
if (!headers_sent()) {
    header('X-Frame-Options: DENY');                  // page can't be put inside another site's iframe
    header('X-Content-Type-Options: nosniff');        // browser must trust our content types
    header('Referrer-Policy: same-origin');
}

/* ---------- Start a secure session ---------- */
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');          // refuse session IDs we didn't create
    ini_set('session.use_only_cookies', '1');         // never put the session ID in the URL
    session_name('CANTEENQ_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,                              // cookie ends when the browser closes
        'path'     => (base_url() ?: '') . '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,                           // JavaScript can't read the cookie
        'samesite' => 'Lax',                          // not sent on cross-site POSTs
    ]);
    session_start();

    // Idle timeout: if the user has been away too long, end the session.
    if (isset($_SESSION['user']) && isset($_SESSION['last_seen'])
        && time() - $_SESSION['last_seen'] > SESSION_IDLE_MINUTES * 60) {
        $_SESSION = [];
        session_regenerate_id(true);
        set_flash('Your session timed out. Please sign in again.', 'warning');
    }
    $_SESSION['last_seen'] = time();
}

/* ---------- Who is logged in? ---------- */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

/** Save the user in the session after a successful login or registration. */
function login_user(array $user): void
{
    // New session ID on login stops "session fixation" attacks.
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];
    $_SESSION['last_seen'] = time();
    unset($_SESSION['login_fails'], $_SESSION['login_locked_until']);
}

/** End the session completely (data, cookie and ID). */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---------- Page guards ---------- */

/** Send visitors who aren't logged in to the login page, then bring them back here. */
function require_login(): void
{
    if (is_logged_in()) return;
    set_flash('Please sign in to continue.', 'info');
    redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? url('index.php')));
}

/**
 * Admins only. The role is re-checked in the database (not just the session),
 * so an account that loses admin rights is blocked immediately.
 */
function require_admin(): void
{
    require_login();
    $stmt = db()->prepare('SELECT role FROM users WHERE id = ?');
    $stmt->execute([current_user()['id']]);
    if ($stmt->fetchColumn() !== 'admin') {
        http_response_code(403);
        set_flash('That page is for canteen administrators only.', 'error');
        redirect('index.php');
    }
}

/* ---------- Redirects ---------- */

/** Go to another page inside the project and stop. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Where to go after login. Only accepts paths on THIS site
 * (stops "open redirect" tricks like ?next=https://evil.example).
 */
function safe_next(?string $next, string $default = 'index.php'): string
{
    $base = base_url() . '/';
    if (is_string($next) && $next !== ''
        && strpos($next, $base) === 0              // starts with our folder, e.g. /CanteenQ/
        && strpos($next, '//') === false           // no protocol-relative tricks
        && strpos($next, '\\') === false
        && strpos($next, 'login.php') === false
        && strpos($next, 'register.php') === false) {
        return substr($next, strlen($base));       // relative path for redirect()
    }
    return $default;
}

/* ---------- Flash messages (shown once, on the next page, as a toast) ---------- */
function set_flash(string $message, string $type = 'info'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/* ---------- Validation shared by register.php and create_admin.php ---------- */

/** Returns an error message, or '' if the password is acceptable. */
function password_problem(string $password): string
{
    if (strlen($password) < 8)                 return 'Password must be at least 8 characters.';
    if (strlen($password) > 72)                return 'Password must be 72 characters or fewer.';  // bcrypt limit
    if (!preg_match('/[A-Za-z]/', $password))  return 'Password must contain at least one letter.';
    if (!preg_match('/\d/', $password))        return 'Password must contain at least one number.';
    return '';
}

/** Returns an error message, or '' if the email is acceptable. */
function email_problem(string $email): string
{
    if ($email === '')                                   return 'Please enter your college email.';
    if (strlen($email) > 150)                            return 'Email is too long.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))      return 'Please enter a valid email address.';
    if (COLLEGE_EMAIL_DOMAIN !== '') {
        $domain = strtolower(substr(strrchr($email, '@'), 1));
        if ($domain !== strtolower(COLLEGE_EMAIL_DOMAIN)) return 'Please use your @' . COLLEGE_EMAIL_DOMAIN . ' college email.';
    }
    return '';
}

/** Returns an error message, or '' if the name is acceptable. */
function name_problem(string $name): string
{
    if ($name === '')                                     return 'Please enter your full name.';
    if (mb_strlen($name) < 2)                             return 'Name is too short.';
    if (mb_strlen($name) > 100)                           return 'Name must be 100 characters or fewer.';
    if (!preg_match("/^[\p{L} .'-]+$/u", $name))          return 'Name can only contain letters, spaces, dots, hyphens and apostrophes.';
    return '';
}
