<?php
session_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/api_client.php';

if (empty($_SESSION['jwt'])) {
    header('Location: ' . APPURL . '/auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['price'])) {
    $_SESSION['price'] = (float)$_POST['price'];
}
if (empty($_SESSION['price'])) {
    header('Location: ' . APPURL . '/shopping/cart.php');
    exit;
}

require '../includes/header.php';
?>

<h2 class="my-5 h2 text-center">Checkout</h2>

<div class="row d-flex justify-content-center align-items-center h-100 mt-5">
  <div class="col-md-12 mb-4">
    <div class="card">
      <form class="card-body" id="payment-form" method="POST" action="charge.php">
        <div class="row">
          <div class="col-md-6 mb-2">
            <div class="md-form">
              <label>First name</label>
              <input type="text" name="fname" class="form-control" required>
            </div>
          </div>
          <div class="col-md-6 mb-2">
            <div class="md-form">
              <label>Last name</label>
              <input type="text" name="lname" class="form-control" required>
            </div>
          </div>
        </div>

        <div class="md-form mb-5">
          <label>Username</label>
          <input type="text" name="username" class="form-control"
                 value="<?php echo e($_SESSION['username'] ?? ''); ?>" required>
        </div>

        <div class="md-form mb-5">
          <label>Email</label>
          <input type="email" name="email" class="form-control"
                 value="<?php echo e($_SESSION['user_email'] ?? ''); ?>" required>
        </div>

        <div class="md-form mb-5">
          <label>Address</label>
          <input type="text" name="address" class="form-control" placeholder="1234 Main St" required>
        </div>

        <div class="row">
          <div class="col-lg-4 col-md-6 mb-4">
            <input type="text" name="city" placeholder="City" class="form-control" required>
          </div>
          <div class="col-lg-4 col-md-6">
            <input type="text" placeholder="Zip Code" name="zip_code" class="form-control" required>
          </div>
        </div>

        <div class="mb-3">
          <strong>Total: $<?php echo number_format((float)$_SESSION['price'], 2); ?></strong>
        </div>

        <?php if (PAYMENT_MODE === 'stripe') : ?>
        <div class="md-form mb-4">
          <label>Stripe Payment Method Token</label>
          <input type="text" name="card_token" class="form-control"
                 placeholder="pm_card_visa (test token)" value="pm_card_visa">
          <small class="text-muted">Use Stripe test payment method IDs only.</small>
        </div>
        <?php else : ?>
        <div class="alert alert-info">
          Payment is in <strong>mock mode</strong> — no real charge. Any name passes.
        </div>
        <?php endif; ?>

        <hr class="mb-4">
        <button id="submit" name="submit" type="submit" class="btn btn-primary text-uppercase mr-2 px-4">Pay now</button>
      </form>
    </div>
  </div>
</div>

<?php require '../includes/footer.php'; ?>
