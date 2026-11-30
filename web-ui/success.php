<?php require 'includes/header.php'; ?>
<?php
if (empty($_SESSION['jwt'])) {
    header('Location: ' . APPURL);
    exit;
}
$order = $_SESSION['last_order'] ?? null;
$items = $_SESSION['last_purchased_items'] ?? [];
?>

<div class="d-flex align-items-center justify-content-center" style="min-height: 60vh;">
    <div class="text-center">
        <h1 class="display-4 fw-bold text-success">Payment Success</h1>
        <p class="lead">
            Your payment has succeeded<?php echo $order ? ' (Order #' . (int)$order['id'] . ' - $' . e((string)$order['price']) . ')' : ''; ?>.
            An order confirmation email has been triggered.
        </p>
        <div class="d-flex justify-content-center gap-2 mt-4">
            <?php if (!empty($items)) : ?>
                <a href="<?php echo APPURL; ?>/download.php" class="btn btn-success me-2">
                    <i class="fas fa-download"></i> Download Books (ZIP)
                </a>
            <?php endif; ?>
            <a href="<?php echo APPURL; ?>/users/orders.php" class="btn btn-outline-primary me-2">View My Orders</a>
            <a href="<?php echo APPURL; ?>" class="btn btn-primary">Go Home</a>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
