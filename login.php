<?php
/**
 * CanteenQ — Sign in (students and admins use the same page).
 */
require_once __DIR__ . '/includes/auth_layout.php';

if (is_logged_in()) redirect(is_admin() ? 'admin/dashboard.php' : 'index.php');

$next  = $_GET['next'] ?? $_POST['next'] ?? '';
$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $lockedUntil = $_SESSION['login_locked_until'] ?? 0;

    if ($lockedUntil > time()) {
        // Too many wrong attempts recently — slow down guessing.
        $error = 'Too many attempts. Please wait ' . ($lockedUntil - time()) . ' seconds and try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = db()->prepare('SELECT id, name, email, password, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Always run password_verify (even for unknown emails) so the response
        // time doesn't reveal which emails have accounts.
        $hash = $user['password'] ?? '$2y$10$fZt6XWwvjLOF/lLSwwYjKu4B3qhnG4ZSgjo8MZoa.Yldfnk54QAZG';  // hash of a random string nobody knows
        $ok   = password_verify($password, $hash) && $user;

        if ($ok) {
            // Upgrade the hash automatically if PHP's default algorithm changes.
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password = ? WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            login_user($user);
            set_flash('Welcome back, ' . explode(' ', $user['name'])[0] . '!', 'success');
            redirect(safe_next($next, $user['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php'));
        }

        // Wrong email or password — same message for both, so we don't reveal which.
        $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= MAX_LOGIN_ATTEMPTS) {
            $_SESSION['login_locked_until'] = time() + LOGIN_LOCK_SECONDS;
            $_SESSION['login_fails'] = 0;
            $error = 'Too many attempts. Please wait ' . LOGIN_LOCK_SECONDS . ' seconds and try again.';
        } else {
            $error = 'Incorrect email or password.';
        }
    }
}

auth_layout_start('Sign in');
?>
    <h1 class="auth-title">Sign in</h1>
    <p class="auth-sub">New to CanteenQ? <a href="<?= url('register.php' . ($next ? '?next=' . urlencode($next) : '')) ?>">Create an account</a></p>

    <?php if ($error): ?>
        <div class="form-alert" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= url('login.php') ?>" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <?php
        auth_field('email', 'Email', 'email', $email, '', 'username',
                   ['data-rule' => 'email-basic', 'maxlength' => '150', 'required' => 'required', 'autofocus' => 'autofocus']);
        auth_field('password', 'Password', 'password', '', '', 'current-password',
                   ['data-rule' => 'required', 'maxlength' => '72', 'required' => 'required']);
        ?>
        <button class="btn btn-primary btn-block auth-submit" type="submit">Sign in</button>
    </form>

    <div class="auth-divider"><span>or</span></div>
    <a class="btn btn-ghost btn-block" href="<?= url('dashboard.php') ?>">Browse canteens without signing in</a>
<?php auth_layout_end(); ?>
