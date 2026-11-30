<?php
/**
 * web-ui/api/cart.php  — Server-side proxy for cart-service.
 *
 * The browser sends AJAX here (same origin, no CORS needed).
 * This script forwards the request to the internal cart-service and
 * pipes the response back to the browser.
 *
 * URL patterns handled:
 *   POST   /api/cart.php?path=/cart
 *   PUT    /api/cart.php?path=/cart/{pro_id}
 *   DELETE /api/cart.php?path=/cart/{pro_id}
 *   DELETE /api/cart.php?path=/cart
 *   POST   /api/cart.php?path=/wishlist
 *   DELETE /api/cart.php?path=/wishlist/{id}
 *
 * Authentication: the browser must pass   Authorization: Bearer <jwt>
 */
declare(strict_types=1);

session_start();
require_once dirname(__DIR__) . '/config/config.php';

// ---- helpers ----
function proxy_respond(int $status, string $body, string $ct = 'application/json'): never
{
    http_response_code($status);
    header('Content-Type: ' . $ct);
    echo $body;
    exit;
}

// ---- read incoming request ----
$method  = strtoupper($_SERVER['REQUEST_METHOD']);
$path    = '/' . ltrim($_GET['path'] ?? '', '/'); // e.g. /cart  or /cart/5

// Allowed paths (whitelist to prevent open proxy)
$allowed = [
    '#^/(cart|wishlist)$#',
    '#^/(cart|wishlist)/\d+$#',
];
$ok = false;
foreach ($allowed as $pattern) {
    if (preg_match($pattern, $path)) {
        $ok = true;
        break;
    }
}
if (!$ok) {
    proxy_respond(400, json_encode(['error' => 'Invalid proxy path']));
}

// ---- build upstream URL ----
$upstream = rtrim(CART_SERVICE_URL, '/') . $path;

// ---- forward auth header ----
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if ($authHeader === '') {
    // Fall back to session JWT (server-side calls don't need this, but just in case)
    $jwt = $_SESSION['jwt'] ?? '';
    if ($jwt !== '') {
        $authHeader = 'Bearer ' . $jwt;
    }
}

// ---- read request body ----
$body = file_get_contents('php://input');

// ---- execute upstream request via cURL ----
$ch = curl_init($upstream);
curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST  => $method,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_HTTPHEADER     => array_filter([
        'Content-Type: application/json',
        $authHeader !== '' ? 'Authorization: ' . $authHeader : null,
    ]),
]);
if (in_array($method, ['POST', 'PUT', 'PATCH']) && $body !== false && $body !== '') {
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
}
$resp     = curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err      = curl_error($ch);
curl_close($ch);

if ($err !== '') {
    proxy_respond(502, json_encode(['error' => 'Cart service unreachable: ' . $err]));
}

proxy_respond($httpCode, $resp !== false ? $resp : '');
