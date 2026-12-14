<?php
declare(strict_types=1);
$forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
$isSecureRequest = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (getenv('VERCEL') === '1' && $forwardedProto === 'https');
if (getenv('APP_FORCE_HTTPS') === '1' && !$isSecureRequest) {
    $canonical = parse_url((string)getenv('APP_URL'));
    if (($canonical['scheme'] ?? '') === 'https' && !empty($canonical['host'])) {
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        if (!str_starts_with($uri, '/') || str_contains($uri, "\r") || str_contains($uri, "\n")) $uri = '/';
        header('Location: https://' . $canonical['host'] . (isset($canonical['port']) ? ':' . $canonical['port'] : '') . $uri, true, 308);
        exit;
    }
}
date_default_timezone_set('Asia/Ho_Chi_Minh');
define('ROOT', dirname(__DIR__));
define('APP_BASE', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/'));
if (is_file(ROOT . '/vendor/autoload.php')) require_once ROOT . '/vendor/autoload.php';
spl_autoload_register(function(string $class): void { foreach (['app/controllers/','app/models/','app/core/'] as $dir) { $f=ROOT.'/'.$dir.$class.'.php'; if (is_file($f)) require $f; } });
require ROOT.'/app/core/helpers.php';
Database::configure(require (is_file(ROOT.'/config/database.php')?ROOT.'/config/database.php':ROOT.'/config/database.example.php'));
if (session_status() !== PHP_SESSION_ACTIVE) {
    $sessionPath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') ?: '/';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $sessionPath,
        'secure' => $isSecureRequest,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_set_save_handler(new DatabaseSessionHandler(), true);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
