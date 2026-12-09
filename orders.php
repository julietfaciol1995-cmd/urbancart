<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

requireCustomer();

$rows = getDb()->prepare('SELECT * FROM orders WHERE user_id = :user_id ORDER BY created_at DESC');
$rows->execute(['user_id' => currentUser()['id']]);
$orders = $rows->fetchAll();
$pageTitle = 'My Orders';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container" style="padding-top: 30px;">
    <h1 class="page-title">My Orders</h1>
    <?php if (empty($orders)): ?>
        <div class="form-card"><p>You have no orders yet.</p></div>
    <?php else: ?>
        <div class="order-list">
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="summary-row">
                        <strong><?= htmlspecialchars($order['order_number']) ?></strong>
                        <span class="badge success"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $order['order_status']))) ?></span>
                    </div>
                    <p class="muted">Placed on <?= htmlspecialchars($order['created_at']) ?></p>
                    <p>Total: <?= formatMoney((float)$order['total_amount']) ?></p>
                    <a href="<?= APP_URL . '/order-details.php?id=' . (int)$order['id'] ?>" class="btn secondary">View details</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
