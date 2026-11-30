<?php
session_start();
require_once dirname(dirname(__DIR__)) . '/config/config.php';
require_once dirname(dirname(__DIR__)) . '/includes/api_client.php';

if (!empty($_SESSION['admin_jwt'])) {
    api_request('POST', USER_SERVICE_URL . '/auth/logout', [], $_SESSION['admin_jwt']);
}

unset($_SESSION['admin_jwt'], $_SESSION['adminname'], $_SESSION['admin_id']);
header('Location: ' . ADMINURL . '/admins/login-admins.php');
exit;
