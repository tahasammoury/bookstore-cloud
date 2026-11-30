<?php
require 'layouts/header.php';

if (!isset($_SESSION['admin_jwt'], $_SESSION['adminname'])) {
    header('Location: ' . ADMINURL . '/admins/login-admins.php');
    exit;
}

// Dashboard stats from all services
$prodStats = api_request('GET', CATALOG_SERVICE_URL . '/stats', null, $_SESSION['admin_jwt']);
$adminStats = api_request('GET', USER_SERVICE_URL . '/admins/stats', null, $_SESSION['admin_jwt']);
$orderStats = api_request('GET', ORDER_SERVICE_URL . '/admin/orders/stats', null, $_SESSION['admin_jwt']);

$productsNum = $prodStats['ok'] ? (int)($prodStats['data']['products_count'] ?? 0) : '—';
$categoriesNum = $prodStats['ok'] ? (int)($prodStats['data']['categories_count'] ?? 0) : '—';
$adminsNum = $adminStats['ok'] ? (int)($adminStats['data']['admins_count'] ?? 0) : '—';
$ordersNum = $orderStats['ok'] ? (int)($orderStats['data']['stats']['total_orders'] ?? 0) : '—';
?>

<div class="row">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Products</h5>
                <p class="card-text">number of products: <?php echo $productsNum; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Categories</h5>
                <p class="card-text">number of categories: <?php echo $categoriesNum; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Admins</h5>
                <p class="card-text">number of admins: <?php echo $adminsNum; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Orders</h5>
                <p class="card-text">number of orders: <?php echo $ordersNum; ?></p>
                <a href="<?php echo ADMINURL; ?>/orders-admins/orders-statistics.php" class="btn btn-primary btn-sm mt-2">
                    <i class="fas fa-chart-line"></i> View Details
                </a>
            </div>
        </div>
    </div>
</div>

<?php require 'layouts/footer.php'; ?>
