<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

requireCustomer();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        flash('danger', 'Your form expired. Please try again.');
        redirect('/cart.php');
    }

    $action = $_POST['action'] ?? '';
    $cartId = getOrCreateCart();
    if ($action === 'add') {
        $productId = (int)($_POST['product_id'] ?? 0);
        if ($productId > 0) {
            $productStmt = getDb()->prepare("SELECT stock FROM products WHERE id = :id AND status = 'active'");
            $productStmt->execute(['id' => $productId]);
            $product = $productStmt->fetch();
            if (!$product || (int)$product['stock'] < 1) {
                flash('warning', 'This product is unavailable or out of stock.');
                redirect('/cart.php');
            }
            $exists = getDb()->prepare('SELECT id, quantity FROM cart_items WHERE cart_id = :cart_id AND product_id = :product_id LIMIT 1');
            $exists->execute(['cart_id' => $cartId, 'product_id' => $productId]);
            $row = $exists->fetch();
            $addQty = max(1, (int)($_POST['quantity'] ?? 1));
            if ((int)($row['quantity'] ?? 0) + $addQty > (int)$product['stock']) {
                flash('warning', 'There is not enough stock for that quantity.');
            } elseif ($row) {
                $newQty = (int)$row['quantity'] + $addQty;
                getDb()->prepare('UPDATE cart_items SET quantity = :quantity, updated_at = NOW() WHERE id = :id')->execute(['quantity' => $newQty, 'id' => $row['id']]);
                flash('success', 'Product added to cart.');
            } else {
                getDb()->prepare('INSERT INTO cart_items (cart_id, product_id, quantity, created_at, updated_at) VALUES (:cart_id, :product_id, :quantity, NOW(), NOW())')->execute(['cart_id' => $cartId, 'product_id' => $productId, 'quantity' => $addQty]);
                flash('success', 'Product added to cart.');
            }
        }
    }
    if ($action === 'update') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $qty = (int)($_POST['quantity'] ?? 0);
        if ($itemId) {
            $stmt = getDb()->prepare("SELECT ci.id, p.stock FROM cart_items ci JOIN products p ON p.id = ci.product_id WHERE ci.id = :id AND ci.cart_id = :cart_id AND p.status = 'active'");
            $stmt->execute(['id' => $itemId, 'cart_id' => $cartId]);
            $line = $stmt->fetch();
            if ($line && $qty > 0 && $qty <= (int)$line['stock']) {
                getDb()->prepare('UPDATE cart_items SET quantity = :quantity, updated_at = NOW() WHERE id = :id AND cart_id = :cart_id')->execute(['quantity' => $qty, 'id' => $itemId, 'cart_id' => $cartId]);
                flash('success', 'Cart updated.');
            } else {
                flash('warning', 'Choose a quantity that is available in stock.');
            }
        }
    }
    if ($action === 'remove') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        if ($itemId) {
            getDb()->prepare('DELETE FROM cart_items WHERE id = :id AND cart_id = :cart_id')->execute(['id' => $itemId, 'cart_id' => $cartId]);
            flash('success', 'Item removed.');
        }
    }
    redirect('/cart.php');
}

$items = getCartItems();
$total = 0.0;
$cartReady = true;
foreach ($items as &$item) {
    if ($item['status'] !== 'active' || (int)$item['quantity'] > (int)$item['stock']) {
        $cartReady = false;
        $item['line_total'] = 0.0;
        continue;
    }

    $unit = !empty($item['discount_price']) ? (float)$item['discount_price'] : (float)$item['price'];
    $item['line_total'] = $unit * (int)$item['quantity'];
    $total += $item['line_total'];
}
unset($item);

$pageTitle = 'Cart';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container" style="padding-top: 30px;">
    <h1 class="page-title">Shopping Cart</h1>
    <?php if (empty($items)): ?>
        <div class="form-card"><p>Your cart is empty.</p><a href="<?= APP_URL . '/index.php' ?>" class="btn">Continue shopping</a></div>
    <?php else: ?>
        <div class="checkout-layout">
            <div class="form-card">
                <table class="cart-table">
                    <thead>
                        <tr><th>Product</th><th>Price</th><th>Qty</th><th>Subtotal</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <?php $image = imageUrl($item['image_path']); ?>
                            <tr>
                                <td>
                                    <img class="thumb" src="<?= $image ?>" alt="<?= htmlspecialchars($item['product_name']) ?>"> <?= htmlspecialchars($item['product_name']) ?>
                                    <?php if ($item['status'] === 'deleted'): ?>
                                        <p class="alert alert-warning">Removed by the store: <?= htmlspecialchars($item['removal_reason'] ?: 'No reason provided.') ?></p>
                                    <?php elseif ($item['status'] !== 'active'): ?>
                                        <p class="alert alert-warning">This product is currently unavailable.</p>
                                    <?php endif; ?>
                                </td>
                                <td><?= $item['status'] === 'active' ? formatMoney((float)($item['discount_price'] ?: $item['price'])) : 'Unavailable' ?></td>
                                <td>
                                    <?php if ($item['status'] === 'active'): ?>
                                        <form method="POST" style="display:flex; gap:8px; align-items:center;">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                            <input type="number" name="quantity" value="<?= (int)$item['quantity'] ?>" min="1" max="<?= (int)$item['stock'] ?>" style="max-width: 80px;">
                                            <button type="submit" class="btn" style="padding: 8px 10px;">Update</button>
                                        </form>
                                    <?php else: ?>Unavailable<?php endif; ?>
                                </td>
                                <td><?= $item['status'] === 'active' ? formatMoney((float)$item['line_total']) : 'Unavailable' ?></td>
                                <td>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                        <button type="submit" class="btn secondary" style="padding: 8px 10px;">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="summary-card">
                <h3>Order Summary</h3>
                <div class="summary-row"><span>Subtotal</span><span><?= formatMoney($total) ?></span></div>
                <div class="summary-row"><span>Shipping</span><span>Free</span></div>
                <div class="summary-row"><strong>Total</strong><strong><?= formatMoney($total) ?></strong></div>
                <?php if ($cartReady): ?>
                    <a href="<?= APP_URL . '/checkout.php' ?>" class="btn" style="display:block; text-align:center; margin-top: 16px;">Proceed to Checkout</a>
                <?php else: ?>
                    <p class="alert alert-warning">Remove unavailable items or update quantities before checkout.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
