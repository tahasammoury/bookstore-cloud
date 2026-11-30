<?php
declare(strict_types=1);

/**
 * Load .env from bookstore-cloud root when running locally outside Docker.
 */
(function (): void {
    $envFile = dirname(__DIR__, 2) . '/.env';
    if (!is_file($envFile)) {
        return;
    }
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        if (getenv($key) === false) {
            putenv("$key=$val");
            $_ENV[$key] = $val;
        }
    }
})();

function ui_env(string $key, string $default = ''): string
{
    $val = getenv($key);
    return $val === false ? $default : $val;
}

if (!defined('USER_SERVICE_URL')) {
    define('USER_SERVICE_URL', rtrim(ui_env('USER_SERVICE_URL', 'http://127.0.0.1:' . ui_env('USER_SERVICE_PORT', '8001')), '/'));
}
if (!defined('CATALOG_SERVICE_URL')) {
    define('CATALOG_SERVICE_URL', rtrim(ui_env('CATALOG_SERVICE_URL', 'http://127.0.0.1:' . ui_env('CATALOG_SERVICE_PORT', '8002')), '/'));
}
if (!defined('CART_SERVICE_URL')) {
    define('CART_SERVICE_URL', rtrim(ui_env('CART_SERVICE_URL', 'http://127.0.0.1:' . ui_env('CART_SERVICE_PORT', '8003')), '/'));
}
if (!defined('ORDER_SERVICE_URL')) {
    define('ORDER_SERVICE_URL', rtrim(ui_env('ORDER_SERVICE_URL', 'http://127.0.0.1:' . ui_env('ORDER_SERVICE_PORT', '8004')), '/'));
}
if (!defined('NOTIFY_SERVICE_URL')) {
    define('NOTIFY_SERVICE_URL', rtrim(ui_env('NOTIFY_SERVICE_URL', 'http://127.0.0.1:' . ui_env('NOTIFY_SERVICE_PORT', '8005')), '/'));
}

if (!defined('APPURL')) {
    $configured = ui_env('APP_URL', '');
    if ($configured !== '') {
        define('APPURL', rtrim($configured, '/'));
    } else {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? ('127.0.0.1:' . ui_env('WEB_PORT', '8000'));
        define('APPURL', $scheme . '://' . $host);
    }
}
if (!defined('ADMINURL')) {
    define('ADMINURL', APPURL . '/admin-panel');
}
if (!defined('IMGURL')) {
    define('IMGURL', APPURL . '/images');
}
if (!defined('BOOKS_DIR')) {
    define('BOOKS_DIR', rtrim(ui_env('BOOKS_DIR', dirname(__DIR__, 2) . '/shared/books'), '/\\'));
}
if (!defined('PAYMENT_MODE')) {
    define('PAYMENT_MODE', strtolower(ui_env('PAYMENT_MODE', 'mock')));
}
