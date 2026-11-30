<?php
require '../layouts/header.php';

if (!isset($_SESSION['admin_jwt'])) {
    header('Location: ' . ADMINURL . '/admins/login-admins.php');
    exit;
}

$resp = api_request('GET', CATALOG_SERVICE_URL . '/products', null, $_SESSION['admin_jwt']);
$products = $resp['ok'] ? ($resp['data']['products'] ?? []) : [];
?>
<div class="row">
    <div class="col">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4 d-inline">Products</h5>
                <a href="create-products.php" class="btn btn-primary mb-4 text-center float-right">Create Products</a>
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Price $$</th>
                            <th>Status</th>
                            <th>Delete</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($products as $product) : ?>
                        <tr>
                            <th><?php echo (int)$product['id']; ?></th>
                            <td><?php echo e($product['name']); ?></td>
                            <td><?php echo e((string)$product['price']); ?></td>
                            <td>
                                <?php if ($product['status'] == 1) : ?>
                                    <a href="status.php?id=<?php echo (int)$product['id']; ?>&status=<?php echo (int)$product['status']; ?>" class="btn btn-success text-center">
                                        <i class="fas fa-check-circle"></i> Verified
                                    </a>
                                <?php else : ?>
                                    <a href="status.php?id=<?php echo (int)$product['id']; ?>&status=<?php echo (int)$product['status']; ?>" class="btn btn-danger text-center">
                                        <i class="fas fa-times-circle"></i> Unverified
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="delete-products.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-danger">delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require '../layouts/footer.php'; ?>
