<?php
/**
 * CanteenQ — Create an account.
 * JavaScript (validation.js) checks the form first for instant feedback;
 * PHP checks everything again here because browser checks can be bypassed.
 */
require_once __DIR__ . '/includes/auth_layout.php';

if (is_logged_in()) redirect('index.php');

$next   = $_GET['next'] ?? $_POST['next'] ?? '';
$values = ['name' => '', 'email' => ''];
$errors = ['name' => '', 'email' => '', 'password' => '', 'confirm' => '', 'form' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $values['name']  = trim(preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')));
    $values['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password        = (string) ($_POST['password'] ?? '');
    $confirm         = (string) ($_POST['confirm'] ?? '');

    // 1. Server-side validation (same rules as the JavaScript)
    $errors['name']     = name_problem($values['name']);
    $errors['email']    = email_problem($values['email']);
    $errors['password'] = password_problem($password);
    if ($confirm === '')            $errors['confirm'] = 'Please confirm your password.';
    elseif ($confirm !== $password) $errors['confirm'] = 'Passwords do not match.';

    // 2. Email must not be registered already
    if ($errors['email'] === '') {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$values['email']]);
        if ($stmt->fetchColumn()) {
            $errors['email'] = 'An account with this email already exists. Try signing in.';
        }
    }

    // 3. All good → save the user with a hashed password
    if (!array_filter($errors)) {
        try {
            $stmt = db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([
                $values['name'],
                $values['email'],
                password_hash($password, PASSWORD_DEFAULT),   // bcrypt: salted, slow to crack
                'student',                                    // new accounts are never admins
            ]);
            $newId = (int) db()->lastInsertId();

            login_user(['id' => $newId, 'name' => $values['name'], 'email' => $values['email'], 'role' => 'student']);
            set_flash('Welcome to CanteenQ, ' . explode(' ', $values['name'])[0] . '! Your account is ready.', 'success');
            redirect(safe_next($next, 'dashboard.php'));
        } catch (PDOException $e) {
            // 23000 = duplicate key: someone registered the same email a moment ago
            if ($e->getCode() === '23000') {
                $errors['email'] = 'An account with this email already exists. Try signing in.';
            } else {
                error_log('Register failed: ' . $e->getMessage());
                $errors['form'] = 'Something went wrong on our side. Please try again.';
            }
        }
    }
}

auth_layout_start('Create account');
?>
    <h1 class="auth-title">Create your account</h1>
    <p class="auth-sub">Already have one? <a href="<?= url('login.php' . ($next ? '?next=' . urlencode($next) : '')) ?>">Sign in</a></p>

    <?php if ($errors['form']): ?>
        <div class="form-alert" role="alert"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= url('register.php') ?>" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">

        <?php
        auth_field('name', 'Full name', 'text', $values['name'], $errors['name'], 'name',
                   ['data-rule' => 'name', 'maxlength' => '100', 'required' => 'required']);
        auth_field('email', 'College email', 'email', $values['email'], $errors['email'], 'email',
                   ['data-rule' => 'email', 'maxlength' => '150', 'required' => 'required',
                    'data-domain' => COLLEGE_EMAIL_DOMAIN]);
        auth_field('password', 'Password', 'password', '', $errors['password'], 'new-password',
                   ['data-rule' => 'password', 'maxlength' => '72', 'required' => 'required']);
        ?>

        <!-- Live password checklist + strength bar (validation.js) -->
        <div class="pw-meter" data-pw-meter="f-password">
            <div class="pw-bar"><span></span></div>
            <ul class="pw-rules">
                <li data-check="length"><svg class="icon"><use href="#i-check"/></svg>8+ characters</li>
                <li data-check="letter"><svg class="icon"><use href="#i-check"/></svg>A letter</li>
                <li data-check="number"><svg class="icon"><use href="#i-check"/></svg>A number</li>
            </ul>
        </div>

        <?php
        auth_field('confirm', 'Confirm password', 'password', '', $errors['confirm'], 'new-password',
                   ['data-rule' => 'match:f-password', 'maxlength' => '72', 'required' => 'required']);
        ?>

        <button class="btn btn-primary btn-block auth-submit" type="submit">Create account</button>
        <p class="auth-fine">By continuing you agree to pay for your orders at the canteen counter.</p>
    </form>
<?php auth_layout_end(); ?>
