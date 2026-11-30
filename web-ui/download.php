<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/config.php';

if (empty($_SESSION['jwt'])) {
    header('Location: ' . APPURL . '/auth/login.php');
    exit;
}

$items = $_SESSION['last_purchased_items'] ?? [];
if (empty($items)) {
    header('Location: ' . APPURL . '/users/orders.php');
    exit;
}

/**
 * Pure-PHP uncompressed ZIP builder fallback when ext-zip is unavailable locally.
 */
function build_store_zip(array $entries): string
{
    $data = '';
    $central = '';
    $offset = 0;

    foreach ($entries as [$name, $content]) {
        $crc = crc32($content);
        $len = strlen($content);
        $nameLen = strlen($name);

        $localHeader = pack(
            'VvvvvvVVVvv',
            0x04034b50, // local file header signature
            20,         // version needed
            0,          // flags
            0,          // compression method (0 = store)
            0,          // mod time
            0,          // mod date
            $crc,       // crc32
            $len,       // compressed size
            $len,       // uncompressed size
            $nameLen,   // filename length
            0           // extra field length
        ) . $name . $content;

        $central .= pack(
            'VvvvvvvVVVvvvvvVV',
            0x02014b50, // central file header signature
            20,         // version made by
            20,         // version needed
            0,          // flags
            0,          // compression method
            0,          // mod time
            0,          // mod date
            $crc,       // crc32
            $len,       // compressed size
            $len,       // uncompressed size
            $nameLen,   // filename length
            0,          // extra field length
            0,          // comment length
            0,          // disk number
            0,          // internal attrs
            0,          // external attrs
            $offset     // local header offset
        ) . $name;

        $data .= $localHeader;
        $offset += strlen($localHeader);
    }

    $count = count($entries);
    $endRecord = pack(
        'VvvvvVVv',
        0x06054b50,
        0,
        0,
        $count,
        $count,
        strlen($central),
        strlen($data),
        0
    );

    return $data . $central . $endRecord;
}

$entries = [];
foreach ($items as $item) {
    $file = basename((string)($item['pro_file'] ?? ''));
    $fullPath = BOOKS_DIR . DIRECTORY_SEPARATOR . $file;
    if ($file === '' || !is_file($fullPath)) {
        continue;
    }
    $qty = max(1, (int)($item['pro_amount'] ?? 1));
    $info = pathinfo($file);
    $ext = isset($info['extension']) ? '.' . $info['extension'] : '';
    for ($i = 1; $i <= $qty; $i++) {
        $entryName = $info['filename'] . '_' . $i . $ext;
        $entries[] = [$entryName, file_get_contents($fullPath)];
    }
}

if (empty($entries)) {
    http_response_code(404);
    echo 'No downloadable book files found for this order.';
    exit;
}

$zipname = 'books.zip';
if (class_exists('ZipArchive')) {
    $tmpZip = tempnam(sys_get_temp_dir(), 'books_') . '.zip';
    $zip = new ZipArchive();
    if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        foreach ($entries as [$entryName, $content]) {
            $zip->addFromString($entryName, $content);
        }
        $zip->close();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename=' . $zipname);
        header('Content-Length: ' . filesize($tmpZip));
        readfile($tmpZip);
        @unlink($tmpZip);
        exit;
    }
}

$zipBinary = build_store_zip($entries);
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename=' . $zipname);
header('Content-Length: ' . strlen($zipBinary));
echo $zipBinary;
exit;
