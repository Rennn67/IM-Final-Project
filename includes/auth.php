<?php
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function role_home(string $role): string
{
    return match ($role) {
        'admin'  => '../admin/dashboard.php',
        'owner'  => '../owner/dashboard.php',
        default  => '../vendor/dashboard.php',
    };
}

function owner_profile_complete(int $userId): bool
{
    if ($userId < 1) {
        return false;
    }

    $stmt = db()->prepare(
        "SELECT 1
           FROM stall_owners
          WHERE user_id = ?
            AND TRIM(owner_name) <> ''
            AND contact_no IS NOT NULL AND TRIM(contact_no) <> ''
          LIMIT 1"
    );
    $stmt->execute([$userId]);
    return $stmt->fetchColumn() !== false;
}

function vendor_profile_complete(int $userId): bool
{
    if ($userId < 1) {
        return false;
    }

    $stmt = db()->prepare(
        "SELECT 1
           FROM vendors
          WHERE user_id = ?
            AND TRIM(business_name) <> ''
            AND contact_no IS NOT NULL AND TRIM(contact_no) <> ''
            AND business_category IS NOT NULL AND TRIM(business_category) <> ''
          LIMIT 1"
    );
    $stmt->execute([$userId]);
    return $stmt->fetchColumn() !== false;
}

function authenticated_home(array $user): string
{
    $role = (string) ($user['role'] ?? 'vendor');
    $userId = (int) ($user['user_id'] ?? $user['id'] ?? 0);

    if ($role === 'vendor' && !vendor_profile_complete($userId)) {
        return '../vendor/profile.php?setup=1';
    }
    if ($role === 'owner' && !owner_profile_complete($userId)) {
        return '../owner/profile.php?setup=1';
    }

    return role_home($role);
}

function current_user(): ?array { return $_SESSION['user'] ?? null; }

function attempt_login(string $email, string $password): array|string
{
    $generic = 'Invalid email or password.';
    $stmt = db()->prepare(
        'SELECT u.user_id, u.first_name, u.last_name, u.email, u.password_hash, u.role, u.is_active,
                v.status AS vendor_status
           FROM users u LEFT JOIN vendors v ON v.user_id = u.user_id
          WHERE u.email = ? LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Always run password_verify so timing doesn't reveal whether the email exists.
    $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsaltandhashingxxxxxxxxxxxxxxxxxxxxx';
    $ok = password_verify($password, $hash);

    if (!$user || !$ok)  return $generic;
    if (!$user['is_active']) return 'This account has been deactivated. Please contact support.';
    if ($user['role'] === 'vendor' && $user['vendor_status'] === 'suspended')
        return 'This vendor account is suspended. Please contact support.';

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
    }
    return $user;
}

function first_char(string $s): string { return preg_match('/^./u', $s, $m) ? $m[0] : ''; }

function start_user_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'       => (int) $user['user_id'],
        'role'     => $user['role'],
        'email'    => $user['email'],
        'name'     => $user['first_name'] . ' ' . $user['last_name'],
        'initials' => strtoupper(first_char($user['first_name']) . first_char($user['last_name'])),
    ];
}

function require_role(string $role): array
{
    $user = current_user();
    if (!$user) { header('Location: ../auth/login.php'); exit; }
    if ($user['role'] !== $role) { header('Location: ' . role_home($user['role'])); exit; }
    if ($role === 'vendor') {
        $stmt = db()->prepare(
            'SELECT u.is_active, v.status
               FROM users u
               LEFT JOIN vendors v ON v.user_id = u.user_id
              WHERE u.user_id = ?
              LIMIT 1'
        );
        $stmt->execute([(int) $user['id']]);
        $account = $stmt->fetch();
        if (!$account || !(bool) $account['is_active'] || $account['status'] === 'suspended') {
            logout_user();
            header('Location: ../auth/login.php?account=inactive');
            exit;
        }
    }
    if ($role === 'owner') {
        $stmt = db()->prepare(
            "SELECT is_active
               FROM users
              WHERE user_id = ? AND role = 'owner'
              LIMIT 1"
        );
        $stmt->execute([(int) $user['id']]);
        $account = $stmt->fetch();
        if (!$account || !(bool) $account['is_active']) {
            logout_user();
            header('Location: ../auth/login.php?account=inactive');
            exit;
        }
    }
    if (
        $role === 'vendor' &&
        basename(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''))) !== 'profile.php' &&
        !vendor_profile_complete((int) $user['id'])
    ) {
        header('Location: ../vendor/profile.php?setup=1');
        exit;
    }
    if (
        $role === 'owner' &&
        basename(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''))) !== 'profile.php' &&
        !owner_profile_complete((int) $user['id'])
    ) {
        header('Location: ../owner/profile.php?setup=1');
        exit;
    }
    return $user;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_valid(?string $token): bool
{
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}