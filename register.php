<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $phone = trim((string)($_POST['phone'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    if (!verifyCsrfToken()) {
        flash('danger', 'Your form expired. Please try again.');
    } elseif ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || strlen($password) > 72) {
        flash('danger', 'Enter your name, a valid email address, and a password with at least 8 characters.');
    } elseif (strlen($fullName) > 120 || strlen($email) > 180) {
        flash('danger', 'Please fill in required fields.');
    } else {
        $result = registerUser($fullName, $email, $password, $phone, $address);
        if ($result['success']) {
            flash('success', $result['message']);
            redirect('/index.php');
        }
        flash('danger', $result['message']);
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container" style="max-width: 680px; margin-top: 40px;">
    <div class="form-card">
        <h1 class="page-title">Create Account</h1>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
            <div class="form-grid">
                <div class="form-row">
                    <label>Full Name</label>
                    <input type="text" name="full_name" required>
                </div>
                <div class="form-row">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-row">
                    <label>Password</label>
                    <input type="password" name="password" minlength="8" maxlength="72" required>
                </div>
                <div class="form-row">
                    <label>Phone</label>
                    <input type="text" name="phone">
                </div>
                <div class="form-row" style="grid-column: 1 / -1;">
                    <label>Address</label>
                    <textarea name="address"></textarea>
                </div>
            </div>
            <button type="submit" class="btn">Register</button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
