<?php
require '../layouts/header.php';

if (!isset($_SESSION['admin_jwt'])) {
    header('Location: ' . ADMINURL . '/admins/login-admins.php');
    exit;
}

$resp = api_request('GET', USER_SERVICE_URL . '/admins', null, $_SESSION['admin_jwt']);
$admins = $resp['ok'] ? ($resp['data']['admins'] ?? []) : [];
?>
<div class="row">
    <div class="col">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4 d-inline">Admins</h5>
                <a href="create-admins.php" class="btn btn-primary mb-4 text-center float-right">Create Admins</a>
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Admin name</th>
                            <th>Email</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($admins as $admin) : ?>
                        <tr>
                            <th><?php echo (int)$admin['id']; ?></th>
                            <td><?php echo e($admin['adminname']); ?></td>
                            <td><?php echo e($admin['email']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require '../layouts/footer.php'; ?>
