<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

requireCustomer();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove') {
    if (!verifyCsrfToken()) {
        flash('danger', 'Your form expired. Please try again.');
        redirect('/wishlist.php');
    }
    $productId = (int)($_POST['product_id'] ?? 0);
    $stmt = getDb()->prepare('DELETE FROM wishlists WHERE user_id = :user_id AND product_id = :product_id');
    $stmt->execute(['user_id' => currentUser()['id'], 'product_id' => $productId]);
    flash('success', 'Removed from wishlist.');
    redirect('/wishlist.php');
}

$stmt = getDb()->prepare('SELECT w.*, p.product_name, p.price, p.discount_price, p.slug, p.status, p.removal_reason, (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS image_path FROM wishlists w JOIN products p ON p.id = w.product_id WHERE w.user_id = :user_id ORDER BY w.created_at DESC');
$stmt->execute(['user_id' => currentUser()['id']]);
$items = $stmt->fetchAll();
$pageTitle = 'Wishlist';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container" style="padding-top: 30px;">
    <h1 class="page-title">Wishlist</h1>
    <?php if (empty($items)): ?>
        <div class="form-card"><p>Your wishlist is empty.</p></div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($items as $item): ?>
                <div class="product-card">
                    <img src="<?= htmlspecialchars(imageUrl($item['image_path'])) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>">
                    <div class="product-body">
                        <h3><?= htmlspecialchars($item['product_name']) ?></h3>
                        <?php if ($item['status'] === 'deleted'): ?>
                            <p class="alert alert-warning">Removed by the store: <?= htmlspecialchars($item['removal_reason'] ?: 'No reason provided.') ?></p>
                        <?php elseif ($item['status'] !== 'active'): ?>
                            <p class="alert alert-warning">This product is currently unavailable.</p>
                        <?php endif; ?>
                        <div class="price-row">
                            <span><?= formatMoney((float)($item['discount_price'] ?: $item['price'])) ?></span>
                        </div>
                        <div class="card-actions">
                            <a class="btn" href="product.php?slug=<?= urlencode($item['slug']) ?>">View</a>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                                <button class="btn secondary" type="submit">Remove</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
