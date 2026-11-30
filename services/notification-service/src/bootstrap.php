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

function send_email(string $toEmail, string $toName, string $subject, string $htmlBody, ?string $replyToEmail = null, ?string $replyToName = null): array
{
    $mode = strtolower(env_val('MAIL_MODE', 'log'));
    $fromEmail = env_val('SMTP_FROM_EMAIL', 'noreply@bookstore.local');
    $fromName = env_val('SMTP_FROM_NAME', 'Bookstore');
    $smtpUser = env_val('SMTP_USER', '');
    $smtpPass = env_val('SMTP_PASS', '');

    if ($mode === 'smtp' && $smtpUser !== '' && $smtpPass !== '') {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = env_val('SMTP_HOST', 'smtp.gmail.com');
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUser;
        $mail->Password = $smtpPass;
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int)env_val('SMTP_PORT', '587');

        $mail->setFrom($fromEmail !== '' ? $fromEmail : $smtpUser, $fromName);
        $mail->addAddress($toEmail, $toName);
        if ($replyToEmail !== null && $replyToEmail !== '') {
            $mail->addReplyTo($replyToEmail, $replyToName ?? $replyToEmail);
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->send();

        return ['mode' => 'smtp', 'sent' => true];
    }

    $entry = sprintf(
        "[%s] TO=%s <%s> SUBJECT=%s BODY=%s\n",
        date('c'),
        $toName,
        $toEmail,
        $subject,
        strip_tags($htmlBody)
    );
    @file_put_contents('php://stderr', $entry);
    @file_put_contents(dirname(__DIR__) . '/notifications.log', $entry, FILE_APPEND);

    return ['mode' => 'log', 'sent' => true];
}
