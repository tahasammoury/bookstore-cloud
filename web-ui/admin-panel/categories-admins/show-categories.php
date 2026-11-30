<?php
require '../layouts/header.php';

if (!isset($_SESSION['admin_jwt'])) {
    header('Location: ' . ADMINURL . '/admins/login-admins.php');
    exit;
}

$resp = api_request('GET', CATALOG_SERVICE_URL . '/categories', null, $_SESSION['admin_jwt']);
$categories = $resp['ok'] ? ($resp['data']['categories'] ?? []) : [];
?>

<div class="row">
    <div class="col">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4 d-inline">Categories</h5>
                <a href="create-category.php" class="btn btn-primary mb-4 text-center float-right">Create Categories</a>
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Update</th>
                            <th>Delete</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $cat) : ?>
                        <tr>
                            <th><?php echo (int)$cat['id']; ?></th>
                            <td><?php echo e($cat['name']); ?></td>
                            <td><a href="update-category.php?id=<?php echo (int)$cat['id']; ?>" class="btn btn-warning text-white">Update</a></td>
                            <td><a href="delete-category.php?id=<?php echo (int)$cat['id']; ?>" class="btn btn-danger">Delete</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require '../layouts/footer.php'; ?>
