<?php
require '../layouts/header.php';

if (!isset($_SESSION['admin_jwt'])) {
    header('Location: ' . ADMINURL . '/admins/login-admins.php');
    exit;
}

$catResp = api_request('GET', CATALOG_SERVICE_URL . '/categories', null, $_SESSION['admin_jwt']);
$allCategories = $catResp['ok'] ? ($catResp['data']['categories'] ?? []) : [];

$error = null;

if (isset($_POST['submit'])) {
    $resp = api_multipart('POST', CATALOG_SERVICE_URL . '/products', [
        'name'        => trim((string)$_POST['name']),
        'price'       => (string)(int)$_POST['price'],
        'description' => trim((string)$_POST['description']),
        'category_id' => (string)(int)$_POST['category_id'],
    ], [
        'image' => $_FILES['image'] ?? [],
        'file'  => $_FILES['file'] ?? [],
    ], $_SESSION['admin_jwt']);

    if ($resp['ok']) {
        echo "<script>alert('Product created successfully'); window.location.href='" . ADMINURL . "/products-admins/show-products.php';</script>";
        exit;
    }
    $error = $resp['data']['error'] ?? 'Failed to create product';
}
?>

<div class="row">
    <div class="col">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-5 d-inline">Create Products</h5>
                <?php if ($error) : ?>
                    <div class="alert alert-danger mt-3"><?php echo e($error); ?></div>
                <?php endif; ?>
                <form method="POST" action="create-products.php" enctype="multipart/form-data">
                    <div class="form-outline mb-4 mt-4">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" placeholder="name" required />
                    </div>
                    <div class="form-outline mb-4 mt-4">
                        <label>Price</label>
                        <input type="number" name="price" class="form-control" placeholder="price" min="1" required />
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Select Category</label>
                        <select name="category_id" class="form-control" required>
                            <option value="">--select category--</option>
                            <?php foreach ($allCategories as $cat) : ?>
                                <option value="<?php echo (int)$cat['id']; ?>"><?php echo e($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-outline mb-4 mt-4">
                        <label>Cover Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*" required />
                    </div>
                    <div class="form-outline mb-4 mt-4">
                        <label>Book File (PDF)</label>
                        <input type="file" name="file" class="form-control" accept=".pdf" required />
                    </div>
                    <button type="submit" name="submit" class="btn btn-primary mb-4">create</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require '../layouts/footer.php'; ?>
