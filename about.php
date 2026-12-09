<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'About UrbanCart';
require_once __DIR__ . '/includes/header.php';
?>
<section class="container form-card">
    <h1 class="page-title">About UrbanCart</h1>
    <p>UrbanCart is a simple demo shop for browsing products, managing a cart, and placing cash-on-delivery orders.</p>
    <p>Product availability and order updates are managed by the store administrator.</p>
    <a class="btn" href="<?= APP_URL . '/index.php#shop' ?>">Browse products</a>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
