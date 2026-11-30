<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/') ?: '/';

if ($method === 'GET' && $path === '/health') {
    json_response(['status' => 'ok', 'service' => 'notification-service']);
}

if ($method === 'POST' && $path === '/notify/contact') {
    $data = read_json_body();
    $name = trim((string)($data['name'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $subject = trim((string)($data['subject'] ?? ''));
    $message = trim((string)($data['message'] ?? ''));

    if ($name === '' || $email === '' || $subject === '' || $message === '') {
        json_response(['error' => 'name, email, subject, and message are required'], 422);
    }

    $adminEmail = env_val('ADMIN_NOTIFY_EMAIL', 'admin@bookstore.local');
    $html = sprintf(
        'Name: %s <br> Email: %s <br> Message: %s',
        htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
        htmlspecialchars($email, ENT_QUOTES, 'UTF-8'),
        nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'))
    );

    try {
        $result = send_email($adminEmail, 'Admin', $subject, $html, $email, $name);
        json_response(['status' => 'processed', 'result' => $result]);
    } catch (Throwable $e) {
        json_response(['error' => 'Mailer Error: ' . $e->getMessage()], 500);
    }
}

if ($method === 'POST' && $path === '/notify/order') {
    $data = read_json_body();
    $email = trim((string)($data['email'] ?? ''));
    $username = trim((string)($data['username'] ?? 'Customer'));
    $orderId = (int)($data['order_id'] ?? 0);
    $totalPrice = (string)($data['total_price'] ?? '0.00');
    $items = is_array($data['items'] ?? null) ? $data['items'] : [];

    if ($email === '' || $orderId <= 0) {
        json_response(['error' => 'email and order_id are required'], 422);
    }

    $itemsHtml = '';
    foreach ($items as $item) {
        $itemsHtml .= sprintf(
            '<li>%s (Qty: %d) - $%s</li>',
            htmlspecialchars((string)($item['pro_name'] ?? 'Book'), ENT_QUOTES, 'UTF-8'),
            (int)($item['pro_amount'] ?? 1),
            htmlspecialchars((string)($item['pro_price'] ?? '0'), ENT_QUOTES, 'UTF-8')
        );
    }

    $html = sprintf(
        '<h3>Order #%d Confirmed</h3><p>Hi %s, thank you for your purchase of <strong>$%s</strong>.</p><ul>%s</ul>',
        $orderId,
        htmlspecialchars($username, ENT_QUOTES, 'UTF-8'),
        htmlspecialchars($totalPrice, ENT_QUOTES, 'UTF-8'),
        $itemsHtml
    );

    try {
        $result = send_email($email, $username, "Bookstore Order #$orderId Confirmation", $html);
        json_response(['status' => 'processed', 'result' => $result]);
    } catch (Throwable $e) {
        json_response(['error' => 'Mailer Error: ' . $e->getMessage()], 500);
    }
}

json_response(['error' => 'Route not found', 'path' => $path], 404);
