<?php
declare(strict_types=1);

// Помилки йдуть в журнал, а не на сторінку
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Захисні HTTP-заголовки
if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; form-action 'self'");
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// Безпечні cookie сесії до session_start()
if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/db.php';

// Екранування виводу в HTML
function h(string|int|float|null $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// CSRF-токен і перевірка з кодом 403
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';

    if (!is_string($sent) || $expected === '' || !hash_equals($expected, $sent)) {
        http_response_code(403);
        exit('403 - Недійсний CSRF-токен.');
    }
}

// Захист від фіксації сесії
function regenerate_session_on_login(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

function login_rate_limit_check(string $email): ?int
{
    $bucket = $_SESSION['login_attempts'][$email] ?? null;
    if (!is_array($bucket)) {
        return null;
    }

    $blockedUntil = (int)($bucket['blocked_until'] ?? 0);
    if ($blockedUntil > time()) {
        return $blockedUntil - time();
    }

    return null;
}

function login_rate_limit_record_failure(string $email): void
{
    $now = time();
    $bucket = $_SESSION['login_attempts'][$email] ?? ['count' => 0, 'blocked_until' => 0];
    $bucket['count'] = (int)$bucket['count'] + 1;

    if ($bucket['count'] >= 5) {
        $bucket['blocked_until'] = $now + 300;
        $bucket['count'] = 0;
    }

    $_SESSION['login_attempts'][$email] = $bucket;
}

function login_rate_limit_reset(string $email): void
{
    unset($_SESSION['login_attempts'][$email]);
}

// Валідація білим списком
function v_search(string $s, int $maxLen = 50): ?string
{
    $s = trim($s);
    if ($s === '') {
        return '';
    }
    if (mb_strlen($s) > $maxLen) {
        return null;
    }
    return preg_match('/^[\p{L}\p{N}\s\-_.@]+$/u', $s) ? $s : null;
}

function like_escape(string $s): string
{
    return addcslashes($s, '\\%_');
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function take_flash(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}