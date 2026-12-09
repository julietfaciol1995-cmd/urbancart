<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (!isLoggedIn()) {
    redirect('/login.php');
}

$id = (int)($_GET['id'] ?? 0);
if ((currentUser()['role'] ?? '') === 'admin') {
    $orderStmt = getDb()->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
    $orderStmt->execute(['id' => $id]);
} else {
    $orderStmt = getDb()->prepare('SELECT * FROM orders WHERE id = :id AND user_id = :user_id LIMIT 1');
    $orderStmt->execute(['id' => $id, 'user_id' => currentUser()['id']]);
}
$order = $orderStmt->fetch();
if (!$order) {
    redirect('/orders.php');
}

$itemsStmt = getDb()->prepare('SELECT oi.*, p.status AS current_product_status, p.removal_reason FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = :order_id');
$itemsStmt->execute(['order_id' => $id]);
$items = $itemsStmt->fetchAll();
$pageTitle = 'Order Details';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container" style="padding-top: 30px;">
    <h1 class="page-title">Order Details</h1>
    <div class="summary-card">
        <div class="summary-row"><span>Order Number</span><strong><?= htmlspecialchars($order['order_number']) ?></strong></div>
        <div class="summary-row"><span>Status</span><span class="badge success"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $order['order_status']))) ?></span></div>
        <div class="summary-row"><span>Payment</span><span><?= htmlspecialchars(ucwords(str_replace('_', ' ', $order['payment_method']))) ?> (<?= htmlspecialchars($order['payment_status']) ?>)</span></div>
        <div class="summary-row"><span>Total</span><strong><?= formatMoney((float)$order['total_amount']) ?></strong></div>
        <div class="summary-row"><span>Shipping Address</span><span><?= htmlspecialchars($order['shipping_address']) ?></span></div>
        <div class="summary-row"><span>Contact Number</span><span><?= htmlspecialchars($order['contact_number']) ?></span></div>
        <?php if (!empty($order['notes'])): ?><div class="summary-row"><span>Notes</span><span><?= htmlspecialchars($order['notes']) ?></span></div><?php endif; ?>
    </div>
    <div class="section">
        <h3>Items</h3>
        <?php foreach ($items as $item): ?>
            <div class="order-card" style="margin-bottom: 12px;">
                <div class="summary-row">
                    <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                    <span><?= formatMoney((float)$item['price']) ?> × <?= (int)$item['quantity'] ?></span>
                </div>
                <?php if (($item['current_product_status'] ?? '') === 'deleted'): ?>
                    <p class="alert alert-warning">This product was removed by the store: <?= htmlspecialchars($item['removal_reason'] ?: 'No reason provided.') ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
