<?php
session_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/api_client.php';

if (!isset($_GET['id'])) {
    header('Location: ' . APPURL . '/404.php');
    exit;
}
$id = (int)$_GET['id'];
$resp = api_request('GET', CATALOG_SERVICE_URL . '/products?status=1&category_id=' . $id);
$allRows = $resp['ok'] ? ($resp['data']['products'] ?? []) : [];

require '../includes/header.php';
?>
<div class="row mt-5">
    <?php foreach ($allRows as $product) : ?>
        <div class="col-lg-4 col-md-6 col-sm-10 offset-md-0 offset-sm-1">
            <div class="card">
                <img height="213px" class="card-img-top" src="<?php echo IMGURL; ?>/<?php echo e($product['image']); ?>">
                <div class="card-body">
                    <h5 class="d-inline"><b><?php echo e($product['name']); ?></b></h5>
                    <h5 class="d-inline"><div class="text-muted d-inline">($<?php echo e((string)$product['price']); ?>/item)</div></h5>
                    <p><?php echo e(substr((string)$product['description'], 0, 120)); ?></p>
                    <a href="<?php echo APPURL; ?>/shopping/single.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-primary w-100 rounded my-2"> More <i class="fas fa-arrow-right"></i> </a>
                </div>
            </div>
            <br>
        </div>
    <?php endforeach; ?>
</div>
<?php require '../includes/footer.php'; ?>
