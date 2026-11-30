<?php require '../includes/header.php'; ?>
<?php
$resp = api_request('GET', CATALOG_SERVICE_URL . '/categories');
$categories = $resp['ok'] ? ($resp['data']['categories'] ?? []) : [];
?>
<div class="row mt-5">
    <?php foreach ($categories as $category) : ?>
    <div class="col-lg-4 col-md-6 col-sm-10 offset-md-0 offset-sm-1">
        <div class="card">
            <img height="213px" class="card-img-top" src="<?php echo IMGURL; ?>/<?php echo e($category['image']); ?>">
            <div class="card-body">
                <h5><b><?php echo e($category['name']); ?></b></h5>
                <div class="d-flex flex-row my-2">
                    <div class="text-muted"><?php echo e($category['description']); ?></div>
                </div>
                <a href="single-category.php?id=<?php echo (int)$category['id']; ?>" class="btn btn-primary w-100 rounded my-2">Discover Products</a>
            </div>
        </div>
        <br>
    </div>
    <?php endforeach; ?>
</div>
<?php require '../includes/footer.php'; ?>
