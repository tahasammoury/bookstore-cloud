<?php
session_start();
require_once dirname(dirname(__DIR__)) . '/config/config.php';
require_once dirname(dirname(__DIR__)) . '/includes/api_client.php';

if (isset($_SESSION['admin_jwt'], $_SESSION['adminname'])) {
    header('Location: ' . ADMINURL);
    exit;
}

$error = null;
if (isset($_POST['submit'])) {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'One or more inputs are empty';
    } else {
        $resp = api_request('POST', USER_SERVICE_URL . '/admin/login', [
            'email' => $email,
            'password' => $password,
        ]);

        if ($resp['ok'] && !empty($resp['data']['token'])) {
            $admin = $resp['data']['admin'];
            $_SESSION['admin_jwt'] = $resp['data']['token'];
            $_SESSION['adminname'] = $admin['adminname'];
            $_SESSION['admin_id'] = (int)$admin['id'];
            header('Location: ' . ADMINURL);
            exit;
        }
        $error = $resp['data']['error'] ?? 'Password or email is wrong';
    }
}

require '../layouts/header.php';
?>
<?php if ($error !== null) : ?>
    <div class="alert alert-danger mt-4"><?php echo e($error); ?></div>
<?php endif; ?>

<div class="login-container">
    <div class="card">
        <div class="card-body">
            <h2 class="text-center mb-4" style="color: var(--primary-color); font-weight: bold;">Admin Login</h2>
            <form method="POST" action="login-admins.php">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control"
                           placeholder="admin@example.com"
                           value="<?php echo e($_POST['email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Your Password">
                </div>
                <button type="submit" name="submit" class="btn btn-primary w-100 mt-4">Login to Dashboard</button>
            </form>
        </div>
    </div>
</div>

<?php require '../layouts/footer.php'; ?>
