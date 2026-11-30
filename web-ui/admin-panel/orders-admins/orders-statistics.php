<?php
require '../layouts/header.php';

if (!isset($_SESSION['admin_jwt'])) {
    header('Location: ' . ADMINURL . '/admins/login-admins.php');
    exit;
}

$resp = api_request('GET', ORDER_SERVICE_URL . '/admin/orders/stats', null, $_SESSION['admin_jwt']);
$stats = $resp['ok'] ? ($resp['data']['stats'] ?? []) : [];
$allOrders = $resp['ok'] ? ($resp['data']['orders'] ?? []) : [];
$labels = $resp['ok'] ? ($resp['data']['chart']['labels'] ?? []) : [];
$counts = $resp['ok'] ? ($resp['data']['chart']['counts'] ?? []) : [];
$revenues = $resp['ok'] ? ($resp['data']['chart']['revenues'] ?? []) : [];
?>

<div class="row">
    <div class="col-md-3">
        <div class="card"><div class="card-body">
            <h5 class="card-title">Total Orders</h5>
            <p class="card-text"><?php echo (int)($stats['total_orders'] ?? 0); ?></p>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card"><div class="card-body">
            <h5 class="card-title">Total Customers</h5>
            <p class="card-text"><?php echo (int)($stats['total_customers'] ?? 0); ?></p>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card"><div class="card-body">
            <h5 class="card-title">Total Revenue</h5>
            <p class="card-text">$<?php echo number_format((float)($stats['total_revenue'] ?? 0), 2); ?></p>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card"><div class="card-body">
            <h5 class="card-title">Avg Order Value</h5>
            <p class="card-text">$<?php echo number_format((float)($stats['avg_order_value'] ?? 0), 2); ?></p>
        </div></div>
    </div>
</div>

<div class="row">
    <div class="col">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4">Orders Overview</h5>
                <canvas id="ordersChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4">All Orders</h5>
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Name</th>
                            <th>Address</th>
                            <th>City</th>
                            <th>Zip</th>
                            <th>Price</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($allOrders as $order) : ?>
                        <tr>
                            <th><?php echo (int)$order['id']; ?></th>
                            <td><?php echo e($order['user_username'] ?? $order['username'] ?? ''); ?></td>
                            <td><?php echo e($order['user_email'] ?? $order['email'] ?? ''); ?></td>
                            <td><?php echo e($order['fname'] . ' ' . $order['lname']); ?></td>
                            <td><?php echo e($order['address']); ?></td>
                            <td><?php echo e($order['city']); ?></td>
                            <td><?php echo e($order['zip_code']); ?></td>
                            <td>$<?php echo number_format((float)$order['price'], 2); ?></td>
                            <td><?php echo e(date('M d, Y', strtotime((string)$order['create_at']))); ?></td>
                            <td><span class="btn btn-success btn-sm">Completed</span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
const ctx = document.getElementById('ordersChart');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($labels); ?>,
        datasets: [
            {
                label: 'Number of Orders',
                data: <?php echo json_encode($counts); ?>,
                backgroundColor: '#e65100',
                yAxisID: 'y',
            },
            {
                label: 'Revenue ($)',
                data: <?php echo json_encode($revenues); ?>,
                backgroundColor: '#388e3c',
                yAxisID: 'y1',
            }
        ]
    },
    options: {
        scales: {
            y: { beginAtZero: true, position: 'left', title: { display: true, text: 'Orders' } },
            y1: { beginAtZero: true, position: 'right', title: { display: true, text: 'Revenue ($)' }, grid: { drawOnChartArea: false } }
        }
    }
});
</script>

<?php require '../layouts/footer.php'; ?>
