<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/') ?: '/';
$jwtSecret = env_val('JWT_SECRET', 'bookstore-cloud-dev-jwt-secret-change-me');

if ($method === 'GET' && $path === '/health') {
    try {
        get_pdo()->query('SELECT 1');
        json_response(['status' => 'ok', 'service' => 'user-service']);
    } catch (Throwable $e) {
        json_response(['status' => 'error', 'service' => 'user-service', 'detail' => $e->getMessage()], 500);
    }
}

if ($method === 'POST' && $path === '/auth/register') {
    $data = read_json_body();
    $username = trim((string)($data['username'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $password = (string)($data['password'] ?? '');

    if ($username === '' || $email === '' || $password === '') {
        json_response(['error' => 'Username, email, and password are required'], 422);
    }

    $pdo = get_pdo();
    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
    $check->execute([':email' => $email]);
    if ($check->fetch()) {
        json_response(['error' => 'Email already taken'], 409);
    }

    $stmt = $pdo->prepare('INSERT INTO users (username, email, mypassword) VALUES (:username, :email, :mypassword)');
    $stmt->execute([
        ':username' => $username,
        ':email' => $email,
        ':mypassword' => password_hash($password, PASSWORD_DEFAULT),
    ]);

    json_response([
        'user' => [
            'id' => (int)$pdo->lastInsertId(),
            'username' => $username,
            'email' => $email,
            'role' => 'user',
        ],
    ], 201);
}

if ($method === 'POST' && $path === '/auth/login') {
    $data = read_json_body();
    $email = trim((string)($data['email'] ?? ''));
    $password = (string)($data['password'] ?? '');

    if ($email === '' || $password === '') {
        json_response(['error' => 'Email and password are required'], 422);
    }

    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT id, username, email, mypassword FROM users WHERE email = :email');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['mypassword'])) {
        json_response(['error' => 'Password or email is wrong'], 401);
    }

    $token = jwt_encode([
        'sub' => (int)$user['id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'role' => 'user',
    ], $jwtSecret);

    json_response([
        'token' => $token,
        'user' => [
            'id' => (int)$user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => 'user',
        ],
    ]);
}

if ($method === 'POST' && $path === '/auth/logout') {
    json_response(['message' => 'Logged out']);
}

if ($method === 'POST' && $path === '/admin/login') {
    $data = read_json_body();
    $email = trim((string)($data['email'] ?? ''));
    $password = (string)($data['password'] ?? '');

    if ($email === '' || $password === '') {
        json_response(['error' => 'Email and password are required'], 422);
    }

    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT id, adminname, email, mypassword FROM admins WHERE email = :email');
    $stmt->execute([':email' => $email]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['mypassword'])) {
        json_response(['error' => 'Password or email is wrong'], 401);
    }

    $token = jwt_encode([
        'sub' => (int)$admin['id'],
        'adminname' => $admin['adminname'],
        'email' => $admin['email'],
        'role' => 'admin',
    ], $jwtSecret);

    json_response([
        'token' => $token,
        'admin' => [
            'id' => (int)$admin['id'],
            'adminname' => $admin['adminname'],
            'email' => $admin['email'],
            'role' => 'admin',
        ],
    ]);
}

if ($method === 'GET' && $path === '/me') {
    $claims = require_auth();
    json_response(['user' => $claims]);
}

if ($method === 'GET' && $path === '/admins') {
    require_auth('admin');
    $stmt = get_pdo()->query('SELECT id, adminname, email, created_at FROM admins ORDER BY id ASC');
    json_response(['admins' => $stmt->fetchAll()]);
}

if ($method === 'POST' && $path === '/admins') {
    require_auth('admin');
    $data = read_json_body();
    $adminname = trim((string)($data['adminname'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $password = (string)($data['password'] ?? '');

    if ($adminname === '' || $email === '' || $password === '') {
        json_response(['error' => 'Admin name, email, and password are required'], 422);
    }

    $pdo = get_pdo();
    $check = $pdo->prepare('SELECT id FROM admins WHERE email = :email');
    $check->execute([':email' => $email]);
    if ($check->fetch()) {
        json_response(['error' => 'Admin email already exists'], 409);
    }

    $stmt = $pdo->prepare('INSERT INTO admins (adminname, email, mypassword) VALUES (:adminname, :email, :mypassword)');
    $stmt->execute([
        ':adminname' => $adminname,
        ':email' => $email,
        ':mypassword' => password_hash($password, PASSWORD_DEFAULT),
    ]);

    json_response([
        'admin' => [
            'id' => (int)$pdo->lastInsertId(),
            'adminname' => $adminname,
            'email' => $email,
        ],
    ], 201);
}

if ($method === 'GET' && $path === '/admins/stats') {
    require_auth('admin');
    $count = (int)get_pdo()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    json_response(['admins_count' => $count]);
}

json_response(['error' => 'Route not found', 'path' => $path], 404);
