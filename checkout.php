<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

requireCustomer();

$pdo = getDb();
$items = getCartItems();
if (!$items) {
    flash('warning', 'Your cart is empty.');
    redirect('/index.php');
}

$cartReady = true;
$total = 0.0;
foreach ($items as $item) {
    if ($item['status'] !== 'active' || (int)$item['quantity'] > (int)$item['stock']) {
        $cartReady = false;
    }
    if ($item['status'] !== 'active') {
        continue;
    }
    $unitPrice = $item['discount_price'] !== null ? (float)$item['discount_price'] : (float)$item['price'];
    $total += $unitPrice * (int)$item['quantity'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        flash('danger', 'Your form expired. Please try again.');
        redirect('/checkout.php');
    }

    $shippingAddress = trim((string)($_POST['shipping_address'] ?? ''));
    $phone = trim((string)($_POST['contact_number'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));
    if ($shippingAddress === '' || $phone === '' || strlen($phone) > 30) {
        flash('danger', 'Enter a shipping address and a contact number of 30 characters or fewer.');
    } elseif (!$cartReady) {
        flash('warning', 'One or more cart items are unavailable or no longer in stock. Update your cart and try again.');
    } else {
        try {
            $pdo->beginTransaction();
            $cartStmt = $pdo->prepare('SELECT c.id FROM carts c WHERE c.user_id = :user_id FOR UPDATE');
            $cartStmt->execute(['user_id' => currentUser()['id']]);
            $cartId = (int)$cartStmt->fetchColumn();
            $cartLines = $pdo->prepare('SELECT ci.product_id, ci.quantity FROM cart_items ci WHERE ci.cart_id = :cart_id FOR UPDATE');
            $cartLines->execute(['cart_id' => $cartId]);
            $lines = $cartLines->fetchAll();
            if (!$lines) {
                throw new RuntimeException('Your cart is empty.');
            }

            $orderItems = [];
            $subtotal = 0.0;
            $productStmt = $pdo->prepare("SELECT p.product_name, p.sku, p.price, p.discount_price, p.stock, p.status,
                (SELECT image_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS image_path
                FROM products p WHERE p.id = :id FOR UPDATE");
            foreach ($lines as $line) {
                $productStmt->execute(['id' => (int)$line['product_id']]);
                $product = $productStmt->fetch();
                $quantity = (int)$line['quantity'];
                if (!$product || $product['status'] !== 'active' || $quantity < 1 || $quantity > (int)$product['stock']) {
                    throw new RuntimeException('A cart item is unavailable or has insufficient stock. Please review your cart.');
                }

                $unitPrice = $product['discount_price'] !== null ? (float)$product['discount_price'] : (float)$product['price'];
                $lineSubtotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineSubtotal;
                $orderItems[] = [
                    'product_id' => (int)$line['product_id'],
                    'product_name' => $product['product_name'],
                    'product_sku' => $product['sku'],
                    'product_image' => $product['image_path'],
                    'price' => $unitPrice,
                    'quantity' => $quantity,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $shippingFee = 0.00;
            $orderNumber = generateOrderNumber();
            $orderStmt = $pdo->prepare("INSERT INTO orders (user_id, order_number, subtotal, shipping_fee, total_amount, payment_method, payment_status, order_status, shipping_address, contact_number, notes)
                VALUES (:user_id, :order_number, :subtotal, :shipping_fee, :total_amount, 'cash_on_delivery', 'pending', 'pending', :shipping_address, :contact_number, :notes)");
            $orderStmt->execute([
                'user_id' => currentUser()['id'],
                'order_number' => $orderNumber,
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'total_amount' => $subtotal + $shippingFee,
                'shipping_address' => $shippingAddress,
                'contact_number' => $phone,
                'notes' => $notes,
            ]);
            $orderId = (int)$pdo->lastInsertId();
            $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, product_sku, product_image, price, quantity, subtotal) VALUES (:order_id, :product_id, :product_name, :product_sku, :product_image, :price, :quantity, :subtotal)');
            $stockStmt = $pdo->prepare("UPDATE products SET stock = stock - :quantity, updated_at = NOW() WHERE id = :id AND stock >= :check_quantity AND status = 'active'");
            foreach ($orderItems as $item) {
                $itemStmt->execute(['order_id' => $orderId] + $item);
                $stockStmt->execute(['quantity' => $item['quantity'], 'id' => $item['product_id'], 'check_quantity' => $item['quantity']]);
                if ($stockStmt->rowCount() !== 1) {
                    throw new RuntimeException('Stock changed while placing your order. Please try again.');
                }
            }
            $pdo->prepare('DELETE FROM cart_items WHERE cart_id = :cart_id')->execute(['cart_id' => $cartId]);
            $pdo->commit();
            flash('success', 'Order placed successfully.');
            redirect('/orders.php');
        } catch (RuntimeException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('warning', $error->getMessage());
        } catch (PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($error->getMessage());
            flash('danger', 'We could not place the order. Please try again.');
        }
    }
}

$user = currentUser();
$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container" style="padding-top: 30px;">
    <h1 class="page-title">Checkout</h1>
    <?php if (!$cartReady): ?><p class="alert alert-warning">Some cart quantities are unavailable. <a href="<?= APP_URL . '/cart.php' ?>">Review your cart</a> before checking out.</p><?php endif; ?>
    <div class="checkout-layout">
        <div class="form-card">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                <div class="form-row">
                    <label>Full Name</label>
                    <input type="text" value="<?= htmlspecialchars($user['full_name']) ?>" readonly>
                </div>
                <div class="form-row">
                    <label>Shipping Address</label>
                    <textarea name="shipping_address" required><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <label>Contact Number</label>
                    <input type="text" name="contact_number" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" required>
                </div>
                <div class="form-row">
                    <label>Payment Method</label>
                    <input type="text" value="Cash on delivery" readonly>
                </div>
                <div class="form-row">
                    <label>Notes (optional)</label>
                    <textarea name="notes"></textarea>
                </div>
                <button type="submit" class="btn" <?= !$cartReady ? 'disabled' : '' ?>>Place Order</button>
            </form>
        </div>
        <div class="summary-card">
            <h3>Order Summary</h3>
            <?php foreach ($items as $item): ?>
                <?php $unit = $item['discount_price'] !== null ? (float)$item['discount_price'] : (float)$item['price']; ?>
                <div class="summary-row">
                    <span><?= htmlspecialchars($item['product_name']) ?> × <?= (int)$item['quantity'] ?></span>
                    <span><?= $item['status'] === 'active' ? formatMoney($unit * (int)$item['quantity']) : 'Unavailable' ?></span>
                </div>
                <?php if ($item['status'] === 'deleted'): ?><p class="alert alert-warning">Removed by the store: <?= htmlspecialchars($item['removal_reason'] ?: 'No reason provided.') ?></p><?php elseif ($item['status'] !== 'active'): ?><p class="alert alert-warning">This product is currently unavailable.</p><?php endif; ?>
            <?php endforeach; ?>
            <hr>
            <div class="summary-row"><span>Subtotal</span><span><?= formatMoney($total) ?></span></div>
            <div class="summary-row"><span>Shipping</span><span>Free</span></div>
            <div class="summary-row"><strong>Total</strong><strong><?= formatMoney($total) ?></strong></div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
