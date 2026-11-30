<?php
session_start();
require_once dirname(dirname(__DIR__)) . '/config/config.php';
require_once dirname(dirname(__DIR__)) . '/includes/api_client.php';

if (!isset($_SESSION['admin_jwt'])) {
    header('Location: ' . ADMINURL . '/admins/login-admins.php');
    exit;
}

if (!isset($_GET['id'], $_GET['status'])) {
    header('Location: ' . ADMINURL . '/products-admins/show-products.php');
    exit;
}

$id = (int)$_GET['id'];
$currentStatus = (int)$_GET['status'];
$newStatus = $currentStatus > 0 ? 0 : 1;

api_request('PATCH', CATALOG_SERVICE_URL . '/products/' . $id . '/status', ['status' => $newStatus], $_SESSION['admin_jwt']);
header('Location: ' . ADMINURL . '/products-admins/show-products.php');
exit;
