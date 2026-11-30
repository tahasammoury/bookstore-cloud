<?php
declare(strict_types=1);

// Router script for local PHP built-in server (`php -S 127.0.0.1:8000 -t web-ui web-ui/router.php`).
// Serves `/images/*` from `../shared/images/*` so local testing matches the Docker shared volume.

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (str_starts_with($uri, '/images/')) {
    $file = basename(rawurldecode(substr($uri, strlen('/images/'))));
    $path = dirname(__DIR__) . '/shared/images/' . $file;
    if ($file !== '' && is_file($path)) {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'application/octet-stream',
        };
        header('Content-Type: ' . $mime);
        readfile($path);
        return true;
    }
    http_response_code(404);
    echo 'Image not found';
    return true;
}

return false;
