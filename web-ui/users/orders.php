<?php
session_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/api_client.php';

if (!isset($_SESSION['username'], $_SESSION['jwt'])) {
    header('Location: ' . APPURL);
    exit;
}

$resp = api_request('GET', ORDER_SERVICE_URL . '/orders', null, $_SESSION['jwt']);
$orders = $resp['ok'] ? ($resp['data']['orders'] ?? []) : [];

require '../includes/header.php';
?>
<div class="row mt-5" style="margin-bottom: 220px">
    <div class="col">
        <?php if (!$resp['ok']) : ?>
            <div class="alert alert-warning">Unable to load orders right now.</div>
        <?php elseif (count($orders) > 0) : ?>
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4 d-inline">Orders</h5>
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">username</th>
                            <th scope="col">email</th>
                            <th scope="col">first name</th>
                            <th scope="col">last name</th>
                            <th scope="col">price</th>
                            <th scope="col">status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $order) : ?>
                        <tr>
                            <td><?php echo (int)$order['id']; ?></td>
                            <td><?php echo e($order['username']); ?></td>
                            <td><?php echo e($order['email']); ?></td>
                            <td><?php echo e($order['fname']); ?></td>
                            <td><?php echo e($order['lname']); ?></td>
                            <td>$<?php echo e((string)$order['price']); ?></td>
                            <td>completed</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php else : ?>
            <div class="alert alert-success text-white bg-success">there are no orders for now</div>
        <?php endif; ?>
    </div>
</div>
<?php require '../includes/footer.php'; ?>
