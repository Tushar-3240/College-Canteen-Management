<?php
/**
 * CanteenQ — create (or promote) an administrator account.
 *
 * Runs ONLY from the command line, never from a browser, so nobody on the
 * website can create an admin. The password is typed by you and stored only
 * as a hash — it is never written into any file.
 *
 * Windows (XAMPP) — open Command Prompt and run:
 *     C:\xampp\php\php.exe C:\xampp\htdocs\CanteenQ\database\create_admin.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/auth.php';   // db() + the same validation rules as register.php

/** Ask a question and return the typed answer. */
function ask(string $question): string
{
    echo $question;
    $line = fgets(STDIN);
    return $line === false ? '' : trim($line);
}

/** Ask for a password without showing it (hidden on Linux/macOS; Windows shows it). */
function ask_password(string $question): string
{
    echo $question;
    $hidden = false;
    if (DIRECTORY_SEPARATOR === '/' && function_exists('exec')) {
        exec('stty -echo 2>/dev/null', $out, $code);    // turn off echo in a real terminal
        $hidden = ($code === 0);
    }
    $line = fgets(STDIN);
    if ($hidden) { exec('stty echo 2>/dev/null'); echo PHP_EOL; }
    return $line === false ? '' : rtrim($line, "\r\n");
}

echo PHP_EOL . "=== CanteenQ — create an administrator ===" . PHP_EOL . PHP_EOL;

// ---- Name ----
do {
    $name = trim(preg_replace('/\s+/', ' ', ask('Full name: ')));
    $problem = name_problem($name);
    if ($problem) echo "  [!] $problem" . PHP_EOL;
} while ($problem);

// ---- Email ----
do {
    $email = strtolower(ask('Email: '));
    $problem = email_problem($email);
    if ($problem) echo "  [!] $problem" . PHP_EOL;
} while ($problem);

// ---- Password (typed twice) ----
while (true) {
    $password = ask_password('Password (8+ characters, a letter and a number): ');
    if ($problem = password_problem($password)) { echo "  [!] $problem" . PHP_EOL; continue; }
    if (ask_password('Type the password again: ') !== $password) { echo "  [!] Passwords do not match." . PHP_EOL; continue; }
    break;
}

$hash = password_hash($password, PASSWORD_DEFAULT);

// ---- Create, or promote an existing account ----
$stmt = db()->prepare('SELECT id, role FROM users WHERE email = ?');
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing) {
    $answer = strtolower(ask("An account with $email already exists ({$existing['role']}). Make it an admin and set this password? [y/N]: "));
    if ($answer !== 'y' && $answer !== 'yes') {
        echo "Nothing changed." . PHP_EOL;
        exit(0);
    }
    db()->prepare("UPDATE users SET name = ?, password = ?, role = 'admin' WHERE id = ?")
        ->execute([$name, $hash, $existing['id']]);
    echo PHP_EOL . "[OK] $email is now an administrator." . PHP_EOL;
} else {
    db()->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')")
        ->execute([$name, $email, $hash]);
    echo PHP_EOL . "[OK] Administrator account created for $email." . PHP_EOL;
}

echo "Sign in at http://localhost" . '/CanteenQ/login.php' . PHP_EOL . PHP_EOL;
