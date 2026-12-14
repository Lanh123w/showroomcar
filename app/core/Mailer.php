<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

final class Mailer
{
    private static function config(): array
    {
        $localPath = ROOT . '/config/mail.local.php';
        $config = require (is_file($localPath) ? $localPath : ROOT . '/config/mail.example.php');
        foreach ([
            'host' => 'MAIL_HOST',
            'port' => 'MAIL_PORT',
            'encryption' => 'MAIL_ENCRYPTION',
            'username' => 'MAIL_USERNAME',
            'password' => 'MAIL_PASSWORD',
            'from_email' => 'MAIL_FROM',
            'from_name' => 'MAIL_FROM_NAME',
            'timeout' => 'MAIL_TIMEOUT',
        ] as $key => $environmentKey) {
            $value = getenv($environmentKey);
            if ($value !== false && $value !== '') {
                $config[$key] = in_array($key, ['port', 'timeout'], true) ? (int)$value : $value;
            }
        }

        return $config;
    }

    public static function send(string $recipient, string $subject, string $body, ?string $htmlBody = null, array $embeddedImages = []): void
    {
        if (!class_exists(PHPMailer::class)) {
            throw new RuntimeException('PHPMailer is not installed; run composer install.');
        }

        $config = self::config();
        $host = trim((string)($config['host'] ?? ''));
        $username = trim((string)($config['username'] ?? ''));
        // Google displays App Passwords in groups; spaces are not part of the password.
        $password = preg_replace('/\s+/', '', (string)($config['password'] ?? ''));
        $from = trim((string)($config['from_email'] ?? '')) ?: $username;
        $encryption = strtolower(trim((string)($config['encryption'] ?? 'tls')));
        if ($host === '' || $username === '' || $password === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('SMTP is not configured. Set MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD and MAIL_FROM.');
        }
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email recipient.');
        }
        if (!in_array($encryption, ['tls', 'ssl'], true)) {
            throw new RuntimeException('MAIL_ENCRYPTION must be tls or ssl.');
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->SMTPSecure = $encryption === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int)($config['port'] ?? ($encryption === 'ssl' ? 465 : 587));
        $mail->Timeout = max(5, min(60, (int)($config['timeout'] ?? 15)));
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom($from, (string)($config['from_name'] ?? 'Showroom XE'));
        $mail->addAddress($recipient);
        $mail->Subject = $subject;
        foreach ($embeddedImages as $image) {
            $path = (string)($image['path'] ?? '');
            $cid = (string)($image['cid'] ?? '');
            if ($path !== '' && $cid !== '' && is_file($path)) {
                $mail->addEmbeddedImage($path, $cid, (string)($image['name'] ?? basename($path)));
            }
        }
        if ($htmlBody !== null) {
            $mail->isHTML(true);
            $mail->Body = $htmlBody;
            $mail->AltBody = $body;
        } else {
            $mail->isHTML(false);
            $mail->Body = $body;
        }
        $mail->send();
    }
}
