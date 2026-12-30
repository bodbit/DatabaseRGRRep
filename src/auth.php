<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function auth_role_list(string $envName): array
{
    $raw = getenv($envName) ?: '';
    if ($raw === '') {
        return [];
    }

    $items = array_map(
        static fn(string $v): string => strtolower(trim($v)),
        explode(',', $raw)
    );

    return array_values(array_filter($items, static fn(string $v): bool => $v !== ''));
}

function resolve_user_role(string $email, ?string $dbRole = null): string
{
    $normalized = strtolower(trim($email));

    if (in_array($normalized, auth_role_list('ADMIN_EMAILS'), true)) {
        return 'admin';
    }
    if (in_array($normalized, auth_role_list('EDITOR_EMAILS'), true)) {
        return 'editor';
    }
    if ($dbRole !== null && in_array($dbRole, ['user', 'editor', 'admin'], true)) {
        return $dbRole;
    }

    return 'user';
}

function current_user(): ?array
{
    if (empty($_SESSION['auth_user']) || !is_array($_SESSION['auth_user'])) {
        return null;
    }
    return $_SESSION['auth_user'];
}

function current_role(): string
{
    $user = current_user();
    return $user['role'] ?? 'guest';
}

function has_role(string ...$allowedRoles): bool
{
    return in_array(current_role(), $allowedRoles, true);
}

function require_role(string ...$allowedRoles): void
{
    if (!has_role(...$allowedRoles)) {
        http_response_code(403);
        exit('403 — Недостатньо прав для виконання цієї дії.');
    }
}

// password_verify() проти хешу в БД
function verify_user_password(PDO $pdo, array $userRow, string $plainPassword): bool
{
    $stored = (string)($userRow['password'] ?? '');
    if ($stored === '') {
        return false;
    }

    $info = password_get_info($stored);
    if (($info['algo'] ?? null) !== null) {
        return password_verify($plainPassword, $stored);
    }

    if (hash_equals($stored, $plainPassword)) {
        $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE `User` SET `password` = :hash WHERE `id` = :id');
        $stmt->execute([
            ':hash' => $newHash,
            ':id'   => (int)$userRow['id'],
        ]);
        return true;
    }

    return false;
}

function login_user(string $email, string $plainPassword): bool
{
    $normalizedEmail = mb_strtolower(trim($email));
    if (login_rate_limit_check($normalizedEmail) !== null) {
        return false;
    }

    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT `id`, `email`, `password` FROM `User` WHERE `email` = :email LIMIT 1'
    );
    $stmt->execute([':email' => trim($email)]);
    $row = $stmt->fetch();

    if (!$row || !verify_user_password($pdo, $row, $plainPassword)) {
        login_rate_limit_record_failure($normalizedEmail);
        return false;
    }

    login_rate_limit_reset($normalizedEmail);
    regenerate_session_on_login(); // T12

    $_SESSION['auth_user'] = [
        'id'    => (int)$row['id'],
        'email' => (string)$row['email'],
        'role'  => resolve_user_role((string)$row['email']),
    ];

    return true;
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?: '',
                'secure'   => (bool)$params['secure'],
                'httponly' => (bool)$params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}