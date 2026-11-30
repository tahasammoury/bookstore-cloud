<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/') ?: '/';

$catalogUrl = rtrim(env_val('CATALOG_SERVICE_URL', 'http://127.0.0.1:' . env_val('CATALOG_SERVICE_PORT', '8002')), '/');
$cartUrl = rtrim(env_val('CART_SERVICE_URL', 'http://127.0.0.1:' . env_val('CART_SERVICE_PORT', '8003')), '/');
$notifyUrl = rtrim(env_val('NOTIFY_SERVICE_URL', 'http://127.0.0.1:' . env_val('NOTIFY_SERVICE_PORT', '8005')), '/');

if ($method === 'GET' && $path === '/health') {
    try {
        get_pdo()->query('SELECT 1');
        json_response(['status' => 'ok', 'service' => 'order-service']);
    } catch (Throwable $e) {
        json_response(['status' => 'error', 'service' => 'order-service', 'detail' => $e->getMessage()], 500);
    }
}

if ($method === 'POST' && $path === '/orders/checkout') {
    $claims = require_auth();
    $token = get_bearer_token();
    $userId = (int)$claims['sub'];
    $data = read_json_body();

    $required = ['email', 'username', 'fname', 'lname', 'address', 'city', 'zip_code'];
    foreach ($required as $field) {
        if (trim((string)($data[$field] ?? '')) === '') {
            json_response(['error' => 'One or more shipping fields are empty'], 422);
        }
    }

    // 1. Load cart from cart-service
    $cartResp = service_request('GET', "$cartUrl/cart", null, $token);
    if ($cartResp['status'] >= 400) {
        json_response(['error' => 'Failed to load cart from cart-service', 'detail' => $cartResp['data']], 502);
    }
    $cartItems = $cartResp['data']['items'] ?? [];
    if (empty($cartItems)) {
        json_response(['error' => 'Cart is empty'], 400);
    }

    // 2. Re-read authoritative prices and product info from catalog-service
    $totalCents = 0;
    $verifiedItems = [];
    foreach ($cartItems as $item) {
        $proId = (int)$item['pro_id'];
        $qty = max(1, (int)$item['pro_amount']);
        $catResp = service_request('GET', "$catalogUrl/products/$proId");
        if ($catResp['status'] !== 200 || empty($catResp['data']['product'])) {
            json_response(['error' => "Product #$proId is no longer available in catalog"], 400);
        }
        $product = $catResp['data']['product'];
        $unitPrice = (float)$product['price'];
        $lineCents = (int)round($unitPrice * 100) * $qty;
        $totalCents += $lineCents;

        $verifiedItems[] = [
            'pro_id' => $proId,
            'pro_name' => $product['name'],
            'pro_price' => $unitPrice,
            'pro_amount' => $qty,
            'pro_file' => $product['file'],
        ];
    }

    if ($totalCents <= 0) {
        json_response(['error' => 'Computed order total must be positive'], 400);
    }

    $totalPriceFormatted = number_format($totalCents / 100, 2, '.', '');

    // 3. Process payment (Stripe SDK or mock mode). Failure stops before DB insert & cart clear.
    $paymentMode = strtolower(env_val('PAYMENT_MODE', 'mock'));
    $stripeKey = env_val('STRIPE_SECRET_KEY', '');
    $cardToken = (string)($data['card_token'] ?? 'pm_card_visa');

    if ($paymentMode === 'stripe' && $stripeKey !== '') {
        try {
            $stripe = new \Stripe\StripeClient($stripeKey);
            $intent = $stripe->paymentIntents->create([
                'amount' => $totalCents,
                'currency' => 'usd',
                'payment_method' => $cardToken,
                'confirm' => true,
                'automatic_payment_methods' => [
                    'enabled' => true,
                    'allow_redirects' => 'never',
                ],
                'description' => "Bookstore order for user #$userId",
            ]);
            if (!in_array($intent->status, ['succeeded', 'requires_capture'], true)) {
                json_response(['error' => 'Payment did not succeed: ' . $intent->status], 402);
            }
        } catch (Throwable $e) {
            json_response(['error' => 'Stripe payment failed: ' . $e->getMessage()], 402);
        }
    } else {
        if ($cardToken === 'fail' || !empty($data['simulate_fail'])) {
            json_response(['error' => 'Payment declined (simulated failure)'], 402);
        }
    }

    // 4. Insert order into order_db
    $pdo = get_pdo();
    $insert = $pdo->prepare(
        'INSERT INTO orders (email, username, fname, lname, address, city, zip_code, price, user_id)
         VALUES (:email, :username, :fname, :lname, :address, :city, :zip_code, :price, :user_id)'
    );
    $insert->execute([
        ':email' => trim((string)$data['email']),
        ':username' => trim((string)$data['username']),
        ':fname' => trim((string)$data['fname']),
        ':lname' => trim((string)$data['lname']),
        ':address' => trim((string)$data['address']),
        ':city' => trim((string)$data['city']),
        ':zip_code' => trim((string)$data['zip_code']),
        ':price' => $totalPriceFormatted,
        ':user_id' => $userId,
    ]);
    $orderId = (int)$pdo->lastInsertId();

    // 5. Notify via notification-service (best-effort after charge & order record)
    $notifyResp = service_request('POST', "$notifyUrl/notify/order", [
        'email' => trim((string)$data['email']),
        'username' => trim((string)$data['username']),
        'order_id' => $orderId,
        'total_price' => $totalPriceFormatted,
        'items' => $verifiedItems,
    ]);
    $notificationSent = $notifyResp['status'] >= 200 && $notifyResp['status'] < 300;

    // 6. Clear cart in cart-service
    service_request('DELETE', "$cartUrl/cart", null, $token);

    $fetch = $pdo->prepare('SELECT * FROM orders WHERE id = :id');
    $fetch->execute([':id' => $orderId]);

    json_response([
        'order' => $fetch->fetch(),
        'items' => $verifiedItems,
        'total_price' => $totalPriceFormatted,
        'notification_sent' => $notificationSent,
    ], 201);
}

if ($method === 'GET' && $path === '/orders') {
    $claims = require_auth();
    $userId = (int)$claims['sub'];
    $stmt = get_pdo()->prepare('SELECT * FROM orders WHERE user_id = :user_id ORDER BY create_at DESC, id DESC');
    $stmt->execute([':user_id' => $userId]);
    json_response(['orders' => $stmt->fetchAll()]);
}

if ($method === 'GET' && $path === '/admin/orders/stats') {
    require_auth('admin');
    $pdo = get_pdo();

    $stats = $pdo->query(
        'SELECT
            COUNT(*) AS total_orders,
            COUNT(DISTINCT user_id) AS total_customers,
            COALESCE(SUM(CAST(price AS DECIMAL(10,2))), 0) AS total_revenue,
            COALESCE(AVG(CAST(price AS DECIMAL(10,2))), 0) AS avg_order_value
         FROM orders'
    )->fetch();

    $orders = $pdo->query(
        'SELECT *, username AS user_username, email AS user_email FROM orders ORDER BY create_at DESC, id DESC'
    )->fetchAll();

    $chartData = [];
    foreach ($orders as $order) {
        $date = date('M d', strtotime((string)$order['create_at']));
        if (!isset($chartData[$date])) {
            $chartData[$date] = ['count' => 0, 'revenue' => 0.0];
        }
        $chartData[$date]['count']++;
        $chartData[$date]['revenue'] += (float)$order['price'];
    }

    json_response([
        'stats' => [
            'total_orders' => (int)($stats['total_orders'] ?? 0),
            'total_customers' => (int)($stats['total_customers'] ?? 0),
            'total_revenue' => (float)($stats['total_revenue'] ?? 0),
            'avg_order_value' => (float)($stats['avg_order_value'] ?? 0),
        ],
        'orders' => $orders,
        'chart' => [
            'labels' => array_keys($chartData),
            'counts' => array_column($chartData, 'count'),
            'revenues' => array_column($chartData, 'revenue'),
        ],
    ]);
}

json_response(['error' => 'Route not found', 'path' => $path], 404);
