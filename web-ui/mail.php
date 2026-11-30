<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/api_client.php';

if (isset($_POST['name'], $_POST['email'], $_POST['subject'], $_POST['message'])) {
    $resp = api_request('POST', NOTIFY_SERVICE_URL . '/notify/contact', [
        'name' => trim((string)$_POST['name']),
        'email' => trim((string)$_POST['email']),
        'subject' => trim((string)$_POST['subject']),
        'message' => trim((string)$_POST['message']),
    ]);

    if ($resp['ok']) {
        echo "<script>alert('Message has been sent');window.location.href='contact.php';</script>";
        exit;
    }

    $msg = e($resp['data']['error'] ?? 'Could not send message');
    echo "<script>alert('Error: {$msg}');window.location.href='contact.php';</script>";
    exit;
}

header('Location: contact.php');
exit;
