<?php
session_start();
require_once dirname(dirname(__DIR__)) . '/config/config.php';
require_once dirname(dirname(__DIR__)) . '/includes/api_client.php';

if (!isset($_SESSION['admin_jwt'])) {
    header('Location: ' . ADMINURL . '/admins/login-admins.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: ' . ADMINURL . '/categories-admins/show-categories.php');
    exit;
}

$id = (int)$_GET['id'];
api_request('DELETE', CATALOG_SERVICE_URL . '/categories/' . $id, null, $_SESSION['admin_jwt']);
header('Location: ' . ADMINURL . '/categories-admins/show-categories.php');
exit;
