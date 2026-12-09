<?php
/**
 * CanteenQ — Log out.
 * Only accepts POST with a CSRF token, so another website can't log you out
 * with a hidden link or image.
 */
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
verify_csrf();

logout_user();

// Start a fresh, empty session just to carry the goodbye message.
session_start();
set_flash('You have been logged out. See you at the canteen!', 'success');
redirect('index.php');
