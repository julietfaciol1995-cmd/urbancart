<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (!isLoggedIn()) {
    redirect('/login.php');
}

$user = currentUser();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        flash('danger', 'Your form expired. Please try again.');
    } else {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        if ($fullName === '' || strlen($fullName) > 120) {
            flash('danger', 'Enter a name of 120 characters or fewer.');
        } else {
            $stmt = getDb()->prepare('UPDATE users SET full_name = :full_name, phone = :phone, address = :address, updated_at = NOW() WHERE id = :id');
            $stmt->execute(['full_name' => $fullName, 'phone' => $phone, 'address' => $address, 'id' => $user['id']]);
            $_SESSION['user']['full_name'] = $fullName;
            $_SESSION['user']['phone'] = $phone;
            $_SESSION['user']['address'] = $address;
            flash('success', 'Profile updated.');
            redirect('/profile.php');
        }
    }
}

$pageTitle = 'My Profile';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container" style="max-width: 700px; padding-top: 30px;">
    <div class="form-card">
        <h1 class="page-title">My Profile</h1>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
            <div class="form-row">
                <label>Full Name</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
            </div>
            <div class="form-row">
                <label>Email</label>
                <input type="email" value="<?= htmlspecialchars($user['email']) ?>" readonly>
            </div>
            <div class="form-row">
                <label>Phone</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
            </div>
            <div class="form-row">
                <label>Address</label>
                <textarea name="address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn">Save profile</button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
