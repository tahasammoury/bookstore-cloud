<?php
declare(strict_types=1);

function load_local_env(string $envFile): void
{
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
}

load_local_env(dirname(__DIR__, 3) . '/.env');

$localVendor = dirname(__DIR__) . '/vendor/autoload.php';
$monolithVendor = dirname(__DIR__, 4) . '/bookstore/vendor/autoload.php';
if (is_file($localVendor)) {
    require_once $localVendor;
} elseif (is_file($monolithVendor)) {
    require_once $monolithVendor;
}

function env_val(string $key, string $default = ''): string
{
    $val = getenv($key);
    return $val === false ? $default : $val;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function b64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function b64url_decode(string $data): string|false
{
    $remainder = strlen($data) % 4;
    if ($remainder !== 0) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/'), true);
}

function jwt_decode(string $token, string $secret): array
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        throw new RuntimeException('Malformed token');
    }
    [$headerB64, $bodyB64, $sigB64] = $parts;
    $expected = b64url_encode(hash_hmac('sha256', "$headerB64.$bodyB64", $secret, true));
    if (!hash_equals($expected, $sigB64)) {
        throw new RuntimeException('Invalid token signature');
    }
    $payloadJson = b64url_decode($bodyB64);
    if ($payloadJson === false) {
        throw new RuntimeException('Invalid token encoding');
    }
    $payload = json_decode($payloadJson, true);
    if (!is_array($payload)) {
        throw new RuntimeException('Invalid token payload');
    }
    if (isset($payload['exp']) && time() > (int)$payload['exp']) {
        throw new RuntimeException('Token expired');
    }
    return $payload;
}

function get_bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? null;

    if ($header === null && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        foreach ($headers as $k => $v) {
            if (strtolower((string)$k) === 'authorization') {
                $header = $v;
                break;
            }
        }
    }

    if (is_string($header) && preg_match('/^Bearer\s+(.+)$/i', trim($header), $m)) {
        return trim($m[1]);
    }
    return null;
}

function require_auth(?string $requiredRole = null): array
{
    $token = get_bearer_token();
    if ($token === null) {
        json_response(['error' => 'Missing Authorization Bearer token'], 401);
    }
    try {
        $claims = jwt_decode($token, env_val('JWT_SECRET', 'bookstore-cloud-dev-jwt-secret-change-me'));
    } catch (Throwable $e) {
        json_response(['error' => 'Unauthorized: ' . $e->getMessage()], 401);
    }
    if ($requiredRole !== null && ($claims['role'] ?? '') !== $requiredRole) {
        json_response(['error' => 'Forbidden: requires role ' . $requiredRole], 403);
    }
    return $claims;
}

function get_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $host = env_val('DB_HOST', '127.0.0.1');
    $port = env_val('DB_PORT', '3306');
    $db = env_val('DB_NAME', 'order_db');
    $user = env_val('DB_USER', 'root');
    $pass = env_val('DB_PASS', '');

    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function service_request(string $method, string $url, ?array $body = null, ?string $bearerToken = null): array
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($bearerToken !== null) {
        $headers[] = 'Authorization: Bearer ' . $bearerToken;
    }
    if ($body !== null) {
        $payload = json_encode($body);
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    }

    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 10,
    ]);

    $resp = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        return ['status' => 502, 'data' => ['error' => 'Upstream call failed: ' . $err]];
    }
    $decoded = json_decode($resp, true);
    return [
        'status' => $status,
        'data' => is_array($decoded) ? $decoded : ['raw' => $resp],
    ];
}
