<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
$slug = trim((string)($_GET['slug'] ?? ''));
if (!$id && $slug === '') {
    redirect('/index.php');
}

$lookup = $id > 0 ? 'p.id = :id' : 'p.slug = :slug';
$stmt = getDb()->prepare('SELECT p.*, c.category_name, c.status AS category_status FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE ' . $lookup . ' LIMIT 1');
$stmt->execute($id > 0 ? ['id' => $id] : ['slug' => $slug]);
$product = $stmt->fetch();
if (!$product || ($product['status'] !== 'deleted' && ($product['status'] !== 'active' || $product['category_status'] !== 'active'))) {
    redirect('/index.php');
}
$id = (int)$product['id'];
if ($product['status'] === 'deleted') {
    $pageTitle = 'Product Unavailable';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="container" style="padding-top: 30px;">
        <div class="form-card">
            <h1 class="page-title"><?= htmlspecialchars($product['product_name']) ?></h1>
            <p class="alert alert-warning">This product has been removed from the store.</p>
            <p><strong>Reason:</strong> <?= htmlspecialchars($product['removal_reason'] ?: 'The store has not provided a reason.') ?></p>
            <a href="<?= APP_URL . '/index.php' ?>" class="btn secondary">Continue shopping</a>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$imagesStmt = getDb()->prepare('SELECT * FROM product_images WHERE product_id = :product_id ORDER BY is_primary DESC, id ASC');
$imagesStmt->execute(['product_id' => $id]);
$images = $imagesStmt->fetchAll();

$reviewsStmt = getDb()->prepare('SELECT r.*, u.full_name FROM reviews r INNER JOIN users u ON u.id = r.user_id WHERE r.product_id = :product_id ORDER BY r.created_at DESC LIMIT 10');
$reviewsStmt->execute(['product_id' => $id]);
$reviews = $reviewsStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        flash('danger', 'Your form expired. Please try again.');
        redirect('/product.php?id=' . $id);
    }

    $action = (string)($_POST['action'] ?? '');
    if ($action === 'add_wishlist') {
        requireCustomer();
        $stmt = getDb()->prepare('INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (:user_id, :product_id)');
        $stmt->execute(['user_id' => currentUser()['id'], 'product_id' => $id]);
        flash('success', 'Product saved to your wishlist.');
        redirect('/wishlist.php');
    }
    if ($action === 'review') {
        requireCustomer();
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim((string)($_POST['comment'] ?? ''));
        $purchase = getDb()->prepare("SELECT 1 FROM orders o JOIN order_items oi ON oi.order_id = o.id WHERE o.user_id = :user_id AND oi.product_id = :product_id AND o.order_status = 'delivered' LIMIT 1");
        $purchase->execute(['user_id' => currentUser()['id'], 'product_id' => $id]);
        if ($rating < 1 || $rating > 5 || $comment === '' || !$purchase->fetchColumn()) {
            flash('warning', 'A review requires a delivered purchase, a 1–5 rating, and a comment.');
        } else {
            $review = getDb()->prepare('INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (:user_id, :product_id, :rating, :comment) ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), updated_at = NOW()');
            $review->execute(['user_id' => currentUser()['id'], 'product_id' => $id, 'rating' => $rating, 'comment' => $comment]);
            flash('success', 'Your review was saved.');
        }
        redirect('/product.php?id=' . $id);
    }
}

$pageTitle = htmlspecialchars($product['product_name']);
require_once __DIR__ . '/includes/header.php';
?>
<div class="container" style="padding-top: 30px;">
    <div class="grid" style="grid-template-columns: 1.2fr 0.8fr; gap: 24px; align-items: start;">
        <div class="form-card">
            <?php $primary = $images[0]['image_path'] ?? ''; ?>
            <img src="<?= htmlspecialchars(imageUrl($primary)) ?>" alt="<?= htmlspecialchars($product['product_name']) ?>" style="width:100%; max-height: 520px; object-fit: cover; border-radius: 18px;">
            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(120px,1fr)); margin-top: 12px; gap:12px;">
                <?php foreach ($images as $image): ?>
                    <img src="<?= htmlspecialchars(imageUrl($image['image_path'])) ?>" alt="Product image" style="height: 120px; object-fit: cover; border-radius: 10px;">
                <?php endforeach; ?>
            </div>
        </div>
        <div class="form-card">
            <span class="badge success"><?= htmlspecialchars($product['status']) ?></span>
            <h1 class="page-title"><?= htmlspecialchars($product['product_name']) ?></h1>
            <p class="muted"><?= htmlspecialchars($product['category_name']) ?></p>
            <div class="price">
                <?= formatMoney((float)$product['discount_price'] ?: (float)$product['price']) ?>
                <?php if (!empty($product['discount_price'])): ?><small><?= formatMoney((float)$product['price']) ?></small><?php endif; ?>
            </div>
            <p><?= htmlspecialchars($product['description']) ?></p>
            <div class="summary-row"><span>Stock</span><strong><?= (int)$product['stock'] ?></strong></div>
            <div class="summary-row"><span>SKU</span><strong><?= htmlspecialchars($product['sku']) ?></strong></div>
            <?php if (isCustomer()): ?>
                <form method="POST" action="<?= APP_URL . '/cart.php' ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <div class="form-row" style="max-width: 160px;">
                        <label>Quantity</label>
                        <input type="number" name="quantity" value="1" min="1" max="<?= (int)$product['stock'] ?>">
                    </div>
                    <button type="submit" class="btn" <?= (int)$product['stock'] < 1 ? 'disabled' : '' ?>>Add to cart</button>
                </form>
                <form method="POST" style="margin-top: 10px;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                    <input type="hidden" name="action" value="add_wishlist">
                    <button class="btn secondary" type="submit">Save to wishlist</button>
                </form>
            <?php elseif (isLoggedIn() && (currentUser()['role'] ?? '') === 'admin'): ?>
                <p class="alert alert-warning">Admin preview: purchases are disabled for administrator accounts.</p>
                <a class="btn" href="<?= APP_URL . '/admin/product-form.php?id=' . (int)$product['id'] ?>">Manage this product</a>
            <?php else: ?>
                <a class="btn" href="<?= APP_URL . '/login.php' ?>">Sign in to buy</a>
            <?php endif; ?>
            <div class="product-actions" style="margin-top: 14px;">
                <a href="<?= APP_URL . '/index.php' ?>" class="btn secondary">Continue shopping</a>
            </div>
        </div>
    </div>

    <section class="section">
        <h2>Customer reviews</h2>
        <?php if (empty($reviews)): ?>
            <p class="muted">No reviews yet for this product.</p>
        <?php else: foreach ($reviews as $review): ?>
            <div class="order-card" style="margin-bottom: 12px;">
                <strong><?= htmlspecialchars($review['full_name']) ?></strong>
                <div class="muted">Rating: <?= (int)$review['rating'] ?>/5</div>
                <p><?= htmlspecialchars($review['comment']) ?></p>
            </div>
        <?php endforeach; endif; ?>
        <?php if (isCustomer()): ?>
            <div class="form-card" style="margin-top: 16px;">
                <h3>Write a review</h3>
                <p class="muted">Reviews are available after your order is delivered.</p>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                    <input type="hidden" name="action" value="review">
                    <div class="form-row"><label>Rating</label><select name="rating" required><option value="">Choose rating</option><?php for ($rating = 5; $rating >= 1; $rating--): ?><option value="<?= $rating ?>"><?= $rating ?> / 5</option><?php endfor; ?></select></div>
                    <div class="form-row"><label>Comment</label><textarea name="comment" required></textarea></div>
                    <button class="btn" type="submit">Save review</button>
                </form>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
