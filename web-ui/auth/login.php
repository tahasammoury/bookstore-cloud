<?php
session_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/api_client.php';

if (isset($_SESSION['username'], $_SESSION['jwt'])) {
    header('Location: ' . APPURL);
    exit;
}

$error = null;
if (isset($_POST['submit'])) {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'One or more inputs are empty';
    } else {
        $resp = api_request('POST', USER_SERVICE_URL . '/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);

        if ($resp['ok'] && !empty($resp['data']['token'])) {
            $user = $resp['data']['user'];
            $_SESSION['jwt'] = $resp['data']['token'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_email'] = $user['email'];
            header('Location: ' . APPURL);
            exit;
        }
        $error = $resp['data']['error'] ?? 'Password or email is wrong';
    }
}

require '../includes/header.php';
?>
<?php if ($error !== null) : ?>
    <div class="alert alert-danger mt-4"><?php echo e($error); ?></div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <form class="form-control mt-5" method="POST" action="login.php">
            <h4 class="text-center mt-3">Login</h4>

            <div class="">
                <label for="staticEmail" class="col-sm-2 col-form-label">Email</label>
                <div class="">
                    <input type="email" name="email" class="form-control" value="<?php echo e($_POST['email'] ?? ''); ?>">
                </div>
            </div>
            <div class="">
                <label for="inputPassword" class="col-sm-2 col-form-label">Password</label>
                <div class="">
                    <input type="password" name="password" class="form-control" id="inputPassword">
                </div>
            </div>
            <button class="w-100 btn btn-lg btn-primary mt-4 mb-4" name="submit" type="submit">login</button>
            <a href="<?php echo ADMINURL; ?>/admins/login-admins.php" class="text-center mt-4">Login as Admin</a>
        </form>
    </div>
</div>

<?php require '../includes/footer.php'; ?>
