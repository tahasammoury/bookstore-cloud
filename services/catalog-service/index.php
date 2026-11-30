<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/') ?: '/';

if ($method === 'GET' && $path === '/health') {
    try {
        get_pdo()->query('SELECT 1');
        json_response(['status' => 'ok', 'service' => 'catalog-service']);
    } catch (Throwable $e) {
        json_response(['status' => 'error', 'service' => 'catalog-service', 'detail' => $e->getMessage()], 500);
    }
}

// --- Products ---
if ($method === 'GET' && $path === '/products') {
    $pdo = get_pdo();
    $where = [];
    $params = [];

    if (isset($_GET['status']) && $_GET['status'] !== '') {
        $where[] = 'status = :status';
        $params[':status'] = (int)$_GET['status'];
    }
    if (isset($_GET['category_id']) && $_GET['category_id'] !== '') {
        $where[] = 'category_id = :category_id';
        $params[':category_id'] = (int)$_GET['category_id'];
    }
    if (isset($_GET['q']) && trim((string)$_GET['q']) !== '') {
        $where[] = '(name LIKE :q OR description LIKE :q)';
        $params[':q'] = '%' . trim((string)$_GET['q']) . '%';
    }

    $sql = 'SELECT * FROM products';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(['products' => $stmt->fetchAll()]);
}

if ($method === 'GET' && preg_match('#^/products/(\d+)$#', $path, $m)) {
    $id = (int)$m[1];
    $pdo = get_pdo();
    if (isset($_GET['status']) && $_GET['status'] !== '') {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id AND status = :status');
        $stmt->execute([':id' => $id, ':status' => (int)$_GET['status']]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
    $product = $stmt->fetch();
    if (!$product) {
        json_response(['error' => 'Product not found'], 404);
    }
    json_response(['product' => $product]);
}

if ($method === 'POST' && $path === '/products') {
    require_auth('admin');
    $data = !empty($_POST) ? $_POST : read_json_body();

    $name = trim((string)($data['name'] ?? ''));
    $price = (int)($data['price'] ?? 0);
    $description = trim((string)($data['description'] ?? ''));
    $categoryId = (int)($data['category_id'] ?? 0);

    if ($name === '' || $price <= 0 || $description === '' || $categoryId <= 0) {
        json_response(['error' => 'Name, positive price, description, and category_id are required'], 422);
    }

    try {
        $uploadedImage = save_uploaded_file('image', images_dir());
        $uploadedBook = save_uploaded_file('file', books_dir());
    } catch (Throwable $e) {
        json_response(['error' => $e->getMessage()], 500);
    }

    $image = $uploadedImage ?? trim((string)($data['image'] ?? ''));
    $file = $uploadedBook ?? trim((string)($data['file'] ?? ''));

    if ($image === '' || $file === '') {
        json_response(['error' => 'Product image and book file are required'], 422);
    }

    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        'INSERT INTO products (name, price, description, category_id, image, file) VALUES (:name, :price, :description, :category_id, :image, :file)'
    );
    $stmt->execute([
        ':name' => $name,
        ':price' => $price,
        ':description' => $description,
        ':category_id' => $categoryId,
        ':image' => $image,
        ':file' => $file,
    ]);

    $id = (int)$pdo->lastInsertId();
    $fetch = $pdo->prepare('SELECT * FROM products WHERE id = :id');
    $fetch->execute([':id' => $id]);
    json_response(['product' => $fetch->fetch()], 201);
}

if (in_array($method, ['PATCH', 'POST'], true) && preg_match('#^/products/(\d+)/status$#', $path, $m)) {
    require_auth('admin');
    $id = (int)$m[1];
    $pdo = get_pdo();

    $fetch = $pdo->prepare('SELECT * FROM products WHERE id = :id');
    $fetch->execute([':id' => $id]);
    $product = $fetch->fetch();
    if (!$product) {
        json_response(['error' => 'Product not found'], 404);
    }

    $data = read_json_body();
    $newStatus = isset($data['status'])
        ? ((int)$data['status'] > 0 ? 1 : 0)
        : ((int)$product['status'] > 0 ? 0 : 1);

    $update = $pdo->prepare('UPDATE products SET status = :status WHERE id = :id');
    $update->execute([':status' => $newStatus, ':id' => $id]);

    $fetch->execute([':id' => $id]);
    json_response(['product' => $fetch->fetch()]);
}

if ($method === 'DELETE' && preg_match('#^/products/(\d+)$#', $path, $m)) {
    require_auth('admin');
    $id = (int)$m[1];
    $pdo = get_pdo();

    $fetch = $pdo->prepare('SELECT * FROM products WHERE id = :id');
    $fetch->execute([':id' => $id]);
    $product = $fetch->fetch();
    if (!$product) {
        json_response(['error' => 'Product not found'], 404);
    }

    $imgPath = images_dir() . DIRECTORY_SEPARATOR . basename((string)$product['image']);
    if ($product['image'] !== '' && is_file($imgPath)) {
        @unlink($imgPath);
    }

    $del = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $del->execute([':id' => $id]);
    json_response(['deleted' => true, 'id' => $id]);
}

// --- Categories ---
if ($method === 'GET' && $path === '/categories') {
    $pdo = get_pdo();
    $sql = 'SELECT * FROM categories ORDER BY id ASC';
    if (isset($_GET['limit']) && (int)$_GET['limit'] > 0) {
        $sql .= ' LIMIT ' . (int)$_GET['limit'];
    }
    $stmt = $pdo->query($sql);
    json_response(['categories' => $stmt->fetchAll()]);
}

if ($method === 'GET' && preg_match('#^/categories/(\d+)$#', $path, $m)) {
    $id = (int)$m[1];
    $stmt = get_pdo()->prepare('SELECT * FROM categories WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $category = $stmt->fetch();
    if (!$category) {
        json_response(['error' => 'Category not found'], 404);
    }
    json_response(['category' => $category]);
}

if ($method === 'POST' && $path === '/categories') {
    require_auth('admin');
    $data = !empty($_POST) ? $_POST : read_json_body();
    $name = trim((string)($data['name'] ?? ''));
    $description = trim((string)($data['description'] ?? ''));

    if ($name === '' || $description === '') {
        json_response(['error' => 'Category name and description are required'], 422);
    }

    try {
        $uploadedImage = save_uploaded_file('image', images_dir());
    } catch (Throwable $e) {
        json_response(['error' => $e->getMessage()], 500);
    }

    $image = $uploadedImage ?? trim((string)($data['image'] ?? ''));
    if ($image === '') {
        json_response(['error' => 'Category image is required'], 422);
    }

    $pdo = get_pdo();
    $stmt = $pdo->prepare('INSERT INTO categories (name, description, image) VALUES (:name, :description, :image)');
    $stmt->execute([
        ':name' => $name,
        ':description' => $description,
        ':image' => $image,
    ]);

    $id = (int)$pdo->lastInsertId();
    $fetch = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
    $fetch->execute([':id' => $id]);
    json_response(['category' => $fetch->fetch()], 201);
}

if (in_array($method, ['PUT', 'POST'], true) && preg_match('#^/categories/(\d+)$#', $path, $m)) {
    require_auth('admin');
    $id = (int)$m[1];
    $pdo = get_pdo();

    $fetch = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
    $fetch->execute([':id' => $id]);
    $existing = $fetch->fetch();
    if (!$existing) {
        json_response(['error' => 'Category not found'], 404);
    }

    $data = !empty($_POST) ? $_POST : read_json_body();
    $name = trim((string)($data['name'] ?? ''));
    $description = trim((string)($data['description'] ?? ''));

    if ($name === '' || $description === '') {
        json_response(['error' => 'Category name and description are required'], 422);
    }

    try {
        $uploadedImage = save_uploaded_file('image', images_dir());
    } catch (Throwable $e) {
        json_response(['error' => $e->getMessage()], 500);
    }

    $newImage = $uploadedImage ?? trim((string)($data['image'] ?? ''));
    if ($newImage !== '') {
        if ($uploadedImage !== null && $existing['image'] !== '' && $existing['image'] !== $newImage) {
            $oldPath = images_dir() . DIRECTORY_SEPARATOR . basename((string)$existing['image']);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }
        $upd = $pdo->prepare('UPDATE categories SET name = :name, description = :description, image = :image WHERE id = :id');
        $upd->execute([':name' => $name, ':description' => $description, ':image' => $newImage, ':id' => $id]);
    } else {
        $upd = $pdo->prepare('UPDATE categories SET name = :name, description = :description WHERE id = :id');
        $upd->execute([':name' => $name, ':description' => $description, ':id' => $id]);
    }

    $fetch->execute([':id' => $id]);
    json_response(['category' => $fetch->fetch()]);
}

if ($method === 'DELETE' && preg_match('#^/categories/(\d+)$#', $path, $m)) {
    require_auth('admin');
    $id = (int)$m[1];
    $pdo = get_pdo();

    $fetch = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
    $fetch->execute([':id' => $id]);
    $existing = $fetch->fetch();
    if (!$existing) {
        json_response(['error' => 'Category not found'], 404);
    }

    $imgPath = images_dir() . DIRECTORY_SEPARATOR . basename((string)$existing['image']);
    if ($existing['image'] !== '' && is_file($imgPath)) {
        @unlink($imgPath);
    }

    $del = $pdo->prepare('DELETE FROM categories WHERE id = :id');
    $del->execute([':id' => $id]);
    json_response(['deleted' => true, 'id' => $id]);
}

if ($method === 'GET' && $path === '/stats') {
    require_auth('admin');
    $pdo = get_pdo();
    $productsCount = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $categoriesCount = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    json_response([
        'products_count' => $productsCount,
        'categories_count' => $categoriesCount,
    ]);
}

json_response(['error' => 'Route not found', 'path' => $path], 404);
