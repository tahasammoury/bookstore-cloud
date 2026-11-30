<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/') ?: '/';

if ($method === 'GET' && $path === '/health') {
    try {
        get_pdo()->query('SELECT 1');
        json_response(['status' => 'ok', 'service' => 'cart-service']);
    } catch (Throwable $e) {
        json_response(['status' => 'error', 'service' => 'cart-service', 'detail' => $e->getMessage()], 500);
    }
}

// --- Cart ---
if ($method === 'GET' && $path === '/cart') {
    $claims = require_auth();
    $userId = (int)$claims['sub'];
    $stmt = get_pdo()->prepare('SELECT * FROM cart WHERE user_id = :user_id ORDER BY id ASC');
    $stmt->execute([':user_id' => $userId]);
    $items = $stmt->fetchAll();
    json_response(['items' => $items, 'count' => count($items)]);
}

if ($method === 'GET' && preg_match('#^/cart/check/(\d+)$#', $path, $m)) {
    $claims = require_auth();
    $userId = (int)$claims['sub'];
    $proId = (int)$m[1];
    $stmt = get_pdo()->prepare('SELECT id FROM cart WHERE pro_id = :pro_id AND user_id = :user_id LIMIT 1');
    $stmt->execute([':pro_id' => $proId, ':user_id' => $userId]);
    json_response(['in_cart' => (bool)$stmt->fetch()]);
}

if ($method === 'POST' && $path === '/cart') {
    $claims = require_auth();
    $userId = (int)$claims['sub'];
    $data = read_json_body();

    $proId = (int)($data['pro_id'] ?? 0);
    $proName = trim((string)($data['pro_name'] ?? ''));
    $proImage = trim((string)($data['pro_image'] ?? ''));
    $proPrice = (int)($data['pro_price'] ?? 0);
    $proAmount = max(1, (int)($data['pro_amount'] ?? 1));
    $proFile = trim((string)($data['pro_file'] ?? ''));

    if ($proId <= 0 || $proName === '') {
        json_response(['error' => 'pro_id and pro_name are required'], 422);
    }

    $pdo = get_pdo();
    $exists = $pdo->prepare('SELECT * FROM cart WHERE pro_id = :pro_id AND user_id = :user_id LIMIT 1');
    $exists->execute([':pro_id' => $proId, ':user_id' => $userId]);
    if ($row = $exists->fetch()) {
        json_response(['item' => $row, 'already_in_cart' => true], 200);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO cart (pro_id, pro_name, pro_image, pro_price, pro_amount, pro_file, user_id)
         VALUES (:pro_id, :pro_name, :pro_image, :pro_price, :pro_amount, :pro_file, :user_id)'
    );
    $stmt->execute([
        ':pro_id' => $proId,
        ':pro_name' => $proName,
        ':pro_image' => $proImage,
        ':pro_price' => $proPrice,
        ':pro_amount' => $proAmount,
        ':pro_file' => $proFile,
        ':user_id' => $userId,
    ]);

    $id = (int)$pdo->lastInsertId();
    $fetch = $pdo->prepare('SELECT * FROM cart WHERE id = :id');
    $fetch->execute([':id' => $id]);
    json_response(['item' => $fetch->fetch()], 201);
}

if ($method === 'PUT' && preg_match('#^/cart/(\d+)$#', $path, $m)) {
    $claims = require_auth();
    $userId = (int)$claims['sub'];
    $proId = (int)$m[1];
    $data = read_json_body();
    $proAmount = (int)($data['pro_amount'] ?? 0);

    if ($proAmount < 1) {
        json_response(['error' => 'pro_amount must be at least 1'], 422);
    }

    $stmt = get_pdo()->prepare(
        'UPDATE cart SET pro_amount = :pro_amount WHERE pro_id = :pro_id AND user_id = :user_id'
    );
    $stmt->execute([
        ':pro_amount' => $proAmount,
        ':pro_id' => $proId,
        ':user_id' => $userId,
    ]);

    json_response(['updated' => $stmt->rowCount() > 0, 'pro_id' => $proId, 'pro_amount' => $proAmount]);
}

if ($method === 'DELETE' && preg_match('#^/cart/(\d+)$#', $path, $m)) {
    $claims = require_auth();
    $userId = (int)$claims['sub'];
    $proId = (int)$m[1];

    $stmt = get_pdo()->prepare('DELETE FROM cart WHERE pro_id = :pro_id AND user_id = :user_id');
    $stmt->execute([':pro_id' => $proId, ':user_id' => $userId]);
    json_response(['deleted' => $stmt->rowCount() > 0, 'pro_id' => $proId]);
}

if ($method === 'DELETE' && $path === '/cart') {
    $claims = require_auth();
    $userId = (int)$claims['sub'];

    $stmt = get_pdo()->prepare('DELETE FROM cart WHERE user_id = :user_id');
    $stmt->execute([':user_id' => $userId]);
    json_response(['cleared' => true, 'deleted_count' => $stmt->rowCount()]);
}

// --- Wishlist ---
if ($method === 'GET' && $path === '/wishlist') {
    $claims = require_auth();
    $userId = (int)$claims['sub'];
    $stmt = get_pdo()->prepare('SELECT * FROM wishlist WHERE user_id = :user_id ORDER BY id ASC');
    $stmt->execute([':user_id' => $userId]);
    json_response(['items' => $stmt->fetchAll()]);
}

if ($method === 'GET' && preg_match('#^/wishlist/check/(\d+)$#', $path, $m)) {
    $claims = require_auth();
    $userId = (int)$claims['sub'];
    $proId = (int)$m[1];
    $stmt = get_pdo()->prepare('SELECT id FROM wishlist WHERE pro_id = :pro_id AND user_id = :user_id LIMIT 1');
    $stmt->execute([':pro_id' => $proId, ':user_id' => $userId]);
    json_response(['in_wishlist' => (bool)$stmt->fetch()]);
}

if ($method === 'POST' && $path === '/wishlist') {
    $claims = require_auth();
    $userId = (int)$claims['sub'];
    $data = read_json_body();

    $proId = (int)($data['pro_id'] ?? 0);
    $proName = trim((string)($data['pro_name'] ?? ''));
    $proImage = trim((string)($data['pro_image'] ?? ''));
    $proPrice = (int)($data['pro_price'] ?? 0);

    if ($proId <= 0 || $proName === '') {
        json_response(['error' => 'pro_id and pro_name are required'], 422);
    }

    $pdo = get_pdo();
    $exists = $pdo->prepare('SELECT * FROM wishlist WHERE pro_id = :pro_id AND user_id = :user_id LIMIT 1');
    $exists->execute([':pro_id' => $proId, ':user_id' => $userId]);
    if ($row = $exists->fetch()) {
        json_response(['item' => $row, 'already_in_wishlist' => true], 200);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO wishlist (pro_id, pro_name, pro_image, pro_price, user_id)
         VALUES (:pro_id, :pro_name, :pro_image, :pro_price, :user_id)'
    );
    $stmt->execute([
        ':pro_id' => $proId,
        ':pro_name' => $proName,
        ':pro_image' => $proImage,
        ':pro_price' => $proPrice,
        ':user_id' => $userId,
    ]);

    $id = (int)$pdo->lastInsertId();
    $fetch = $pdo->prepare('SELECT * FROM wishlist WHERE id = :id');
    $fetch->execute([':id' => $id]);
    json_response(['item' => $fetch->fetch()], 201);
}

if ($method === 'DELETE' && preg_match('#^/wishlist/(\d+)$#', $path, $m)) {
    $claims = require_auth();
    $userId = (int)$claims['sub'];
    $id = (int)$m[1];

    $stmt = get_pdo()->prepare('DELETE FROM wishlist WHERE id = :id AND user_id = :user_id');
    $stmt->execute([':id' => $id, ':user_id' => $userId]);
    json_response(['deleted' => $stmt->rowCount() > 0, 'id' => $id]);
}

json_response(['error' => 'Route not found', 'path' => $path], 404);
