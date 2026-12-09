<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect((currentUser()['role'] ?? '') === 'admin' ? '/admin/index.php' : '/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        flash('danger', 'Your form expired. Please try again.');
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $result = loginUser($email, $password);
        if ($result['success']) {
            flash('success', $result['message']);
            redirect(($result['user']['role'] ?? '') === 'admin' ? '/admin/index.php' : '/index.php');
        }
        flash('danger', $result['message']);
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container" style="max-width: 560px; margin-top: 40px;">
    <div class="form-card">
        <h1 class="page-title">Login</h1>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
            <div class="form-row">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-row">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn">Sign In</button>
        </form>
        <p class="muted">Need an account? <a href="<?= APP_URL . '/register.php' ?>">Register here</a></p>
        <p class="muted"></p>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
