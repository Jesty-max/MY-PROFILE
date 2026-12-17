<?php
declare(strict_types=1);

/**
 * Application bootstrap: loads config, configures safe error handling,
 * starts hardened sessions, and provides shared security helpers.
 */

$appConfigPath = dirname(__DIR__) . '/config/app.php';
if (!is_file($appConfigPath)) {
    $appConfigPath = dirname(__DIR__) . '/config/app.example.php';
}
$appConfig = require $appConfigPath;

$dbConfigPath = dirname(__DIR__) . '/config/database.php';
if (!is_file($dbConfigPath)) {
    $dbConfigPath = dirname(__DIR__) . '/config/database.example.php';
}
$dbConfig = require $dbConfigPath;

$isProduction = ($appConfig['env'] ?? 'production') === 'production';
ini_set('display_errors', $isProduction ? '0' : '1');
ini_set('log_errors', '1');

$logDir = dirname(__DIR__) . '/storage';
if (is_dir($logDir) && is_writable($logDir)) {
    ini_set('error_log', $logDir . '/app.log');
}

function app_log(string $level, string $message, array $context = []): void
{
    $logFile = dirname(__DIR__) . '/storage/app.log';
    $dir = dirname($logFile);
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }

    $entry = sprintf(
        "[%s] %s: %s %s\n",
        gmdate('c'),
        strtoupper($level),
        $message,
        $context ? json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : ''
    );

    @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}

function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    return $forwardedProto === 'https';
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header('X-XSS-Protection: 0');
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => is_https_request(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            session_set_cookie_params(0, '/; samesite=Lax', '', is_https_request(), true);
        }
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_only_cookies', '1');
    }

    session_start();
}

function get_csrf_token(): string
{
    start_secure_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(string $token): bool
{
    start_secure_session();
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    return $token !== '' && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function rotate_csrf_token(): string
{
    start_secure_session();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function escape_html(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function get_client_ip_hash(string $appKey): ?string
{
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    if ($ip === '') {
        return null;
    }
    return hash_hmac('sha256', $ip, $appKey);
}
