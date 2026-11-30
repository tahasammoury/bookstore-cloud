<?php
require '../layouts/header.php';

if (!isset($_SESSION['admin_jwt'])) {
    header('Location: ' . ADMINURL . '/admins/login-admins.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: ' . ADMINURL . '/categories-admins/show-categories.php');
    exit;
}

$id = (int)$_GET['id'];
$catResp = api_request('GET', CATALOG_SERVICE_URL . '/categories/' . $id, null, $_SESSION['admin_jwt']);
if (!$catResp['ok']) {
    header('Location: ' . ADMINURL . '/categories-admins/show-categories.php');
    exit;
}
$category = $catResp['data']['category'];

$error = null;

if (isset($_POST['submit'])) {
    $resp = api_multipart('PUT', CATALOG_SERVICE_URL . '/categories/' . $id, [
        'name'        => trim((string)$_POST['name']),
        'description' => trim((string)$_POST['description']),
    ], [
        'image' => $_FILES['image'] ?? [],
    ], $_SESSION['admin_jwt']);

    if ($resp['ok']) {
        header('Location: ' . ADMINURL . '/categories-admins/show-categories.php');
        exit;
    }
    $error = $resp['data']['error'] ?? 'Failed to update category';
}
?>

<div class="row">
    <div class="col">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-5 d-inline">Update Category</h5>
                <?php if ($error) : ?>
                    <div class="alert alert-danger mt-3"><?php echo e($error); ?></div>
                <?php endif; ?>
                <form method="POST" action="update-category.php?id=<?php echo $id; ?>" enctype="multipart/form-data">
                    <div class="form-outline mb-4 mt-4">
                        <input type="text" name="name" value="<?php echo e($category['name']); ?>" class="form-control" required />
                    </div>
                    <div class="form-group mb-4 mt-4">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3" required><?php echo e($category['description']); ?></textarea>
                    </div>
                    <div class="form-outline mb-4 mt-4">
                        <label>Image (leave blank to keep current)</label>
                        <div><img src="<?php echo IMGURL; ?>/<?php echo e($category['image']); ?>" width="100" height="100"></div>
                        <input type="file" name="image" class="form-control" accept="image/*" />
                    </div>
                    <button type="submit" name="submit" class="btn btn-primary mb-4">update</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require '../layouts/footer.php'; ?>
