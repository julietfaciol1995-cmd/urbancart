<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'UrbanCart | Home';
$query = "SELECT p.*, c.category_name, (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id AND pi.is_primary = 1 LIMIT 1) AS primary_image FROM products p INNER JOIN categories c ON c.id = p.category_id WHERE p.status = 'active' AND c.status = 'active'";

$search = trim((string)($_GET['search'] ?? ''));
$categoryId = (int)($_GET['category_id'] ?? 0);
if ($search !== '') {
    $query .= " AND p.product_name LIKE :search";
}
if ($categoryId > 0) {
    $query .= " AND p.category_id = :category_id";
}
$query .= " ORDER BY p.created_at DESC LIMIT 12";

$stmt = getDb()->prepare($query);
if ($search !== '') {
    $stmt->bindValue(':search', '%' . $search . '%');
}
if ($categoryId > 0) {
    $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
}
$stmt->execute();
$products = $stmt->fetchAll();

$featuredStmt = getDb()->prepare("SELECT p.*, c.category_name, (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id AND pi.is_primary = 1 LIMIT 1) AS primary_image FROM products p INNER JOIN categories c ON c.id = p.category_id WHERE p.status = 'active' AND c.status = 'active' AND p.featured = 1 ORDER BY p.created_at DESC LIMIT 4");
$featuredStmt->execute();
$featuredProducts = $featuredStmt->fetchAll();

$categories = getDb()->query("SELECT * FROM categories WHERE status = 'active' ORDER BY category_name")->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>
<section class="hero container">
    <div class="hero-card">
        <span class="badge success">New season collection</span>
        <h1>Elevate your everyday essentials.</h1>
        <p>Shop premium home, tech, and fashion picks curated for modern living.</p>
        <div class="hero-actions">
            <a href="#shop" class="btn">Shop now</a>
            <a href="<?= APP_URL . '/about.php' ?>" class="btn secondary">Learn more</a>
        </div>
    </div>
    <div class="hero-card">
        <img src="<?= asset('images/store-hero.svg') ?>" alt="Curated watches, audio, fashion, and home essentials" style="width:100%; border-radius:18px;">
    </div>
</section>

<section class="container section">
    <div class="section-header">
        <h2>Browse categories</h2>
    </div>
    <div class="grid product-grid">
        <?php foreach ($categories as $category): ?>
            <div class="product-card">
                <img src="<?= htmlspecialchars(imageUrl($category['image'])) ?>" alt="<?= htmlspecialchars($category['category_name']) ?>">
                <div class="product-body">
                    <h3><?= htmlspecialchars($category['category_name']) ?></h3>
                    <p class="muted"><?= htmlspecialchars($category['description'] ?? 'Explore our curated collection.') ?></p>
                    <a class="btn" href="<?= APP_URL . '/index.php?category_id=' . (int)$category['id'] ?>">Browse</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="container section" id="shop">
    <div class="section-header">
        <h2>Featured products</h2>
        <a href="<?= APP_URL . '/index.php' ?>">View all</a>
    </div>
    <div class="grid product-grid">
        <?php foreach ($featuredProducts as $product): ?>
            <?php $pImage = imageUrl($product['primary_image']); ?>
            <article class="product-card">
                <img src="<?= $pImage ?>" alt="<?= htmlspecialchars($product['product_name']) ?>">
                <div class="product-body">
                    <h3><?= htmlspecialchars($product['product_name']) ?></h3>
                    <div class="product-meta">
                        <span class="muted"><?= htmlspecialchars($product['category_name']) ?></span>
                        <span class="badge <?= (int)$product['stock'] > 0 ? 'success' : 'danger' ?>"><?= (int)$product['stock'] > 0 ? 'In stock' : 'Out of stock' ?></span>
                    </div>
                    <div class="price">
                        <?= formatMoney((float)$product['discount_price'] ?: (float)$product['price']) ?>
                        <?php if (!empty($product['discount_price'])): ?>
                            <small><?= formatMoney((float)$product['price']) ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="product-actions">
                        <a class="btn" href="<?= APP_URL . '/product.php?id=' . (int)$product['id'] ?>">Details</a>
                        <?php if (isCustomer()): ?>
                            <form method="POST" action="<?= APP_URL . '/cart.php' ?>">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                <button type="submit" <?= (int)$product['stock'] < 1 ? 'disabled' : '' ?>>Add to cart</button>
                            </form>
                        <?php elseif ((currentUser()['role'] ?? '') === 'admin'): ?>
                            <a class="btn secondary" href="<?= APP_URL . '/admin/product-form.php?id=' . (int)$product['id'] ?>">Manage</a>
                        <?php else: ?>
                            <a class="btn secondary" href="<?= APP_URL . '/login.php' ?>">Sign in to buy</a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="container section">
    <div class="section-header">
        <h2>Our collection</h2>
    </div>
    <div class="grid product-grid">
        <?php foreach ($products as $product): ?>
            <?php $pImage = imageUrl($product['primary_image']); ?>
            <article class="product-card">
                <img src="<?= $pImage ?>" alt="<?= htmlspecialchars($product['product_name']) ?>">
                <div class="product-body">
                    <h3><?= htmlspecialchars($product['product_name']) ?></h3>
                    <div class="muted"><?= htmlspecialchars($product['category_name']) ?></div>
                    <div class="price">
                        <?= formatMoney((float)$product['discount_price'] ?: (float)$product['price']) ?>
                        <?php if (!empty($product['discount_price'])): ?>
                            <small><?= formatMoney((float)$product['price']) ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="product-actions">
                        <a class="btn secondary" href="<?= APP_URL . '/product.php?id=' . (int)$product['id'] ?>">Details</a>
                        <?php if (isCustomer()): ?>
                            <form method="POST" action="<?= APP_URL . '/cart.php' ?>">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                <button type="submit" <?= (int)$product['stock'] < 1 ? 'disabled' : '' ?>>Add</button>
                            </form>
                        <?php elseif ((currentUser()['role'] ?? '') === 'admin'): ?>
                            <a class="btn secondary" href="<?= APP_URL . '/admin/product-form.php?id=' . (int)$product['id'] ?>">Manage</a>
                        <?php else: ?>
                            <a class="btn secondary" href="<?= APP_URL . '/login.php' ?>">Sign in to buy</a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
