<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    flash('warning', 'Please use the logout button to end your session.');
    redirect('/index.php');
}
logoutUser();
flash('success', 'You have been logged out.');
redirect('/index.php');
