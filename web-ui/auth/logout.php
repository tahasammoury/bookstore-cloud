<?php
session_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/api_client.php';

if (!empty($_SESSION['jwt'])) {
    api_request('POST', USER_SERVICE_URL . '/auth/logout', [], $_SESSION['jwt']);
}

unset($_SESSION['jwt'], $_SESSION['user_id'], $_SESSION['username'], $_SESSION['user_email'], $_SESSION['last_order'], $_SESSION['last_purchased_items']);
header('Location: ' . APPURL);
exit;
