<?php
require '../layouts/header.php';

if (!isset($_SESSION['admin_jwt'])) {
    header('Location: ' . ADMINURL . '/admins/login-admins.php');
    exit;
}

$error = null;

if (isset($_POST['submit'])) {
    $resp = api_multipart('POST', CATALOG_SERVICE_URL . '/categories', [
        'name'        => trim((string)$_POST['name']),
        'description' => trim((string)$_POST['description']),
    ], [
        'image' => $_FILES['image'] ?? [],
    ], $_SESSION['admin_jwt']);

    if ($resp['ok']) {
        header('Location: ' . ADMINURL . '/categories-admins/show-categories.php');
        exit;
    }
    $error = $resp['data']['error'] ?? 'Failed to create category';
}
?>

<div class="row">
    <div class="col">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-5 d-inline">Create Category</h5>
                <?php if ($error) : ?>
                    <div class="alert alert-danger mt-3"><?php echo e($error); ?></div>
                <?php endif; ?>
                <form method="POST" action="create-category.php" enctype="multipart/form-data">
                    <div class="form-outline mb-4 mt-4">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" placeholder="name" required />
                    </div>
                    <div class="form-group mb-4 mt-4">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="form-outline mb-4 mt-4">
                        <label>Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*" required />
                    </div>
                    <button type="submit" name="submit" class="btn btn-primary mb-4">create</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require '../layouts/footer.php'; ?>
