<?php require 'includes/header.php'; ?>
<?php
if (isset($_POST['submit']) || isset($_GET['q'])) {
    $search = trim((string)($_POST['search'] ?? $_GET['q'] ?? ''));
    $resp = api_request('GET', CATALOG_SERVICE_URL . '/products?status=1&q=' . urlencode($search));
    $allRows = $resp['ok'] ? ($resp['data']['products'] ?? []) : [];
} else {
    header('Location: ' . APPURL);
    exit;
}
?>

<div class="container mt-5 mb-5 align-center">
    <h3 class="text-center mb-5">Search Results for "<?php echo e($search); ?>"</h3>

    <?php if (count($allRows) > 0) : ?>
        <div class="row">
            <?php foreach ($allRows as $product) : ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 border-0 shadow-sm">
                    <img height="213px" class="card-img-top" src="<?php echo IMGURL; ?>/<?php echo e($product['image']); ?>" style="object-fit: cover;">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><b><?php echo e($product['name']); ?></b></h5>
                        <div class="text-muted mb-2">$<?php echo e((string)$product['price']); ?></div>
                        <p class="card-text flex-grow-1"><?php echo e(substr((string)$product['description'], 0, 80)); ?>...</p>
                        <a href="<?php echo APPURL; ?>/shopping/single.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-primary w-100 rounded mt-auto"> View Details <i class="fas fa-arrow-right"></i> </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <div class="alert alert-warning text-center">
            No books found matching your criteria. <a href="<?php echo APPURL; ?>">Browse all books</a>.
        </div>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
