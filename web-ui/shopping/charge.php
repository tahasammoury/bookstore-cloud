<?php
session_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/api_client.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    http_response_code(403);
    header('Location: ' . APPURL);
    exit;
}

if (empty($_SESSION['jwt'])) {
    header('Location: ' . APPURL . '/auth/login.php');
    exit;
}

$required = ['email', 'username', 'fname', 'lname', 'address', 'city', 'zip_code'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        echo "<script>alert('One or more fields are empty'); window.history.back();</script>";
        exit;
    }
}

$payload = [
    'email'     => trim((string)$_POST['email']),
    'username'  => trim((string)$_POST['username']),
    'fname'     => trim((string)$_POST['fname']),
    'lname'     => trim((string)$_POST['lname']),
    'address'   => trim((string)$_POST['address']),
    'city'      => trim((string)$_POST['city']),
    'zip_code'  => trim((string)$_POST['zip_code']),
];

if (!empty($_POST['card_token'])) {
    $payload['card_token'] = trim((string)$_POST['card_token']);
}

$resp = api_request('POST', ORDER_SERVICE_URL . '/orders/checkout', $payload, $_SESSION['jwt']);

if (!$resp['ok']) {
    $msg = addslashes($resp['data']['error'] ?? 'Checkout failed — please try again.');
    echo "<script>alert('{$msg}'); window.location.href='" . APPURL . "/shopping/checkout.php';</script>";
    exit;
}

$_SESSION['last_order'] = $resp['data']['order'] ?? null;
$_SESSION['last_purchased_items'] = $resp['data']['items'] ?? [];
unset($_SESSION['price']);

header('Location: ' . APPURL . '/success.php');
exit;
