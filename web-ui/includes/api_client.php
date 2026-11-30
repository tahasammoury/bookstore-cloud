<?php
declare(strict_types=1);

function api_request(string $method, string $url, ?array $body = null, ?string $jwt = null): array
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];

    if ($jwt !== null && $jwt !== '') {
        $headers[] = 'Authorization: Bearer ' . $jwt;
    }
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }

    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 15,
    ]);

    $resp = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        return [
            'ok' => false,
            'status' => 502,
            'data' => ['error' => 'Service unreachable: ' . $err],
        ];
    }

    $decoded = json_decode($resp, true);
    $data = is_array($decoded) ? $decoded : ['raw' => $resp];
    return [
        'ok' => $status >= 200 && $status < 300,
        'status' => $status,
        'data' => $data,
    ];
}

function api_multipart(string $method, string $url, array $fields, array $files, ?string $jwt = null): array
{
    $payload = $fields;
    foreach ($files as $fieldName => $fileInfo) {
        if (!empty($fileInfo['tmp_name']) && is_uploaded_file($fileInfo['tmp_name'])) {
            $payload[$fieldName] = new CURLFile(
                $fileInfo['tmp_name'],
                $fileInfo['type'] ?? 'application/octet-stream',
                basename((string)($fileInfo['name'] ?? 'upload.bin'))
            );
        }
    }

    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($jwt !== null && $jwt !== '') {
        $headers[] = 'Authorization: Bearer ' . $jwt;
    }

    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
    ]);

    $resp = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        return [
            'ok' => false,
            'status' => 502,
            'data' => ['error' => 'Service unreachable: ' . $err],
        ];
    }

    $decoded = json_decode($resp, true);
    $data = is_array($decoded) ? $decoded : ['raw' => $resp];
    return [
        'ok' => $status >= 200 && $status < 300,
        'status' => $status,
        'data' => $data,
    ];
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
