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
    $username = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $email === '' || $password === '') {
        $error = 'One or more inputs are empty';
    } else {
        $resp = api_request('POST', USER_SERVICE_URL . '/auth/register', [
            'username' => $username,
            'email' => $email,
            'password' => $password,
        ]);

        if ($resp['ok']) {
            header('Location: ' . APPURL . '/auth/login.php');
            exit;
        }
        $error = $resp['data']['error'] ?? 'Registration failed';
    }
}

require '../includes/header.php';
?>
<?php if ($error !== null) : ?>
    <div class="alert alert-danger mt-4"><?php echo e($error); ?></div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <form class="form-control mt-5" method="POST" action="register.php">
            <h4 class="text-center mt-3">Register</h4>
            <div class="">
                <label class="col-sm-2 col-form-label">Username</label>
                <div class="">
                    <input type="text" name="username" class="form-control" value="<?php echo e($_POST['username'] ?? ''); ?>">
                </div>
            </div>
            <div class="">
                <label for="staticEmail" class="col-sm-2 col-form-label">Email</label>
                <div class="">
                    <input type="email" name="email" class="form-control" value="<?php echo e($_POST['email'] ?? ''); ?>">
                </div>
            </div>
            <div class="">
                <label for="inputPassword" class="col-sm-2 col-form-label">Password</label>
                <div class="">
                    <input type="password" name="password" class="form-control">
                </div>
            </div>
            <button name="submit" class="w-100 btn btn-lg btn-primary mt-4 mb-4" type="submit">register</button>
        </form>
    </div>
</div>

<?php require '../includes/footer.php'; ?>
