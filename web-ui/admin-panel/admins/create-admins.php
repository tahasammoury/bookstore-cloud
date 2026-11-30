<?php
require '../layouts/header.php';

if (!isset($_SESSION['admin_jwt'])) {
    header('Location: ' . ADMINURL . '/admins/login-admins.php');
    exit;
}

$error = null;
$success = null;

if (isset($_POST['submit'])) {
    $resp = api_request('POST', USER_SERVICE_URL . '/admins', [
        'adminname' => trim((string)$_POST['adminname']),
        'email'     => trim((string)$_POST['email']),
        'password'  => (string)$_POST['password'],
    ], $_SESSION['admin_jwt']);

    if ($resp['ok']) {
        header('Location: ' . ADMINURL);
        exit;
    }
    $error = $resp['data']['error'] ?? 'Failed to create admin';
}
?>

<div class="row">
    <div class="col">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-5 d-inline">Create Admins</h5>
                <?php if ($error) : ?>
                    <div class="alert alert-danger mt-3"><?php echo e($error); ?></div>
                <?php endif; ?>
                <form method="POST" action="create-admins.php">
                    <div class="form-outline mb-4 mt-4">
                        <input type="email" name="email" class="form-control" placeholder="email" required />
                    </div>
                    <div class="form-outline mb-4">
                        <input type="text" name="adminname" class="form-control" placeholder="username" required />
                    </div>
                    <div class="form-outline mb-4">
                        <input type="password" name="password" class="form-control" placeholder="password" required />
                    </div>
                    <button type="submit" name="submit" class="btn btn-primary mb-4">create</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require '../layouts/footer.php'; ?>
