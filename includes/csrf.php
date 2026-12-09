<?php
/**
 * CanteenQ — CSRF protection.
 *
 * CSRF = another website tricking your browser into submitting a form to
 * CanteenQ while you're logged in. To stop it, every POST form carries a
 * secret random token stored in the user's session. A forged request from
 * another site can't know the token, so we reject it.
 *
 *   In a form:   <?= csrf_field() ?>
 *   In fetch():  headers: { 'X-CSRF-Token': CQ.csrf }
 *   On POST:     verify_csrf();   (stops the request if the token is wrong)
 */

/** The current session's token (created once per session). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));   // 64 random hex characters
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to put inside every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

/** Check the token sent with a POST request. Stops with 403 if it's missing or wrong. */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    // hash_equals compares in constant time (doesn't leak how many characters matched).
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        $isJson = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
               || strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false;
        if ($isJson) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'error' => 'Your session expired. Please refresh the page and try again.']);
        } else {
            echo 'Your session expired or the form was submitted from another site. '
               . '<a href="javascript:history.back()">Go back</a>, refresh the page and try again.';
        }
        exit;
    }
}
