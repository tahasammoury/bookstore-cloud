<?php require 'includes/header.php'; ?>
<?php
$prodResp = api_request('GET', CATALOG_SERVICE_URL . '/products?status=1');
$allRows = $prodResp['ok'] ? ($prodResp['data']['products'] ?? []) : [];

$catResp = api_request('GET', CATALOG_SERVICE_URL . '/categories?limit=3');
$allCategories = $catResp['ok'] ? ($catResp['data']['categories'] ?? []) : [];
?>

<?php if (!$prodResp['ok']) : ?>
    <div class="alert alert-warning mt-4">
        Catalog service is temporarily unavailable. Please try again shortly.
    </div>
<?php endif; ?>

<div class="row mt-5">
    <?php foreach ($allRows as $product) : ?>
    <div class="col-lg-4 col-md-6 col-sm-10 offset-md-0 offset-sm-1">
        <div class="card">
            <img height="213px" class="card-img-top" src="<?php echo IMGURL; ?>/<?php echo e($product['image']); ?>">
            <div class="card-body">
                <h5 class="d-inline"><b><?php echo e($product['name']); ?></b></h5>
                <h5 class="d-inline"><div class="text-muted d-inline">(<?php echo e((string)$product['price']); ?>/item)</div></h5>
                <p><?php echo e(substr((string)$product['description'], 0, 120)); ?></p>
                <a href="<?php echo APPURL; ?>/shopping/single.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-primary w-100 rounded my-2"> More <i class="fas fa-arrow-right"></i> </a>
            </div>
        </div>
        <br>
    </div>
    <?php endforeach; ?>
</div>

<div class="container-fluid bg-dark text-white py-5 mt-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <h3 class="text-center mb-5 font-weight-bold" style="color: var(--primary-color);">Explore Our Collections</h3>
            </div>

            <?php foreach ($allCategories as $category) : ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 border-0 shadow-lg" style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2);">
                    <img src="<?php echo IMGURL; ?>/<?php echo e($category['image']); ?>" class="card-img-top" alt="<?php echo e($category['name']); ?>" style="height: 200px; object-fit: cover; opacity: 0.8;">
                    <div class="card-body text-center d-flex flex-column justify-content-center">
                        <h4 class="card-title" style="color: var(--primary-color); font-weight: 600;"><?php echo e($category['name']); ?></h4>
                        <a href="<?php echo APPURL; ?>/categories/single-category.php?id=<?php echo (int)$category['id']; ?>" class="btn btn-outline-light mt-3 custom-hover">Discover</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
