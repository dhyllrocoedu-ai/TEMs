<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/permissions.php';

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        redirect('/index.php');
    }
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        logout();
        session_start();
        flash('warning', 'Session expired. Please log in again.');
        redirect('/index.php');
    }
    $_SESSION['last_activity'] = time();
}

function hasPermission(string $permission): bool
{
    if (!isLoggedIn()) return false;
    $sessionPerms = $_SESSION['permissions'] ?? [];
    $role = $_SESSION['role'] ?? '';
    $roleDefaults = ROLE_PERMISSIONS[$role] ?? [];
    $perms = array_values(array_unique(array_merge($sessionPerms, $roleDefaults)));
    if (in_array('all', $perms, true)) return true;
    return in_array($permission, $perms, true);
}

function requirePermission(string $permission): void
{
    requireLogin();
    if (!hasPermission($permission)) {
        flash('danger', 'You do not have permission to access this page.');
        redirect(homePathForRole($_SESSION['role'] ?? ''));
    }
}

function safeAuditLog(string $action, string $module, ?int $recordId = null, ?array $old = null, ?array $new = null): void
{
    try {
        auditLog($action, $module, $recordId, $old, $new);
    } catch (Throwable $e) {
        // Never block login or core flows if audit table is missing
    }
}

function login(string $username, string $password): array
{
    try {
        $db = getDB();
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Cannot connect to database. Start MySQL in XAMPP and run the installer.'];
    }

    $stmt = $db->prepare('
        SELECT u.*, r.name AS role_name, r.permissions
        FROM users u
        JOIN roles r ON u.role_id = r.id
        WHERE (u.username = ? OR u.email = ?)
    ');
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        safeAuditLog('login_failed', 'auth', null, null, ['username' => $username]);
        return ['success' => false, 'message' => 'Invalid username or password.'];
    }

    $acStatus = $user['account_status'] ?? 'approved';
    if ($acStatus === 'pending') {
        return ['success' => false, 'message' => 'Your account is pending approval by an administrator.'];
    }
    if ($acStatus === 'rejected') {
        return ['success' => false, 'message' => 'Your account has been rejected. Contact your administrator.'];
    }
    if (!$user['is_active']) {
        return ['success' => false, 'message' => 'Your account has been deactivated.'];
    }

    session_regenerate_id(true);

    $_SESSION['user_id']        = (int) $user['id'];
    $_SESSION['username']       = $user['username'];
    $_SESSION['full_name']      = $user['full_name'];
    $_SESSION['email']          = $user['email'];
    $_SESSION['role_id']        = (int) $user['role_id'];
    $_SESSION['role']           = $user['role_name'];
    $_SESSION['permissions']    = json_decode($user['permissions'], true) ?: [];
    $_SESSION['last_activity']  = time();

    try {
        $db->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);
        safeAuditLog('login', 'auth', (int) $user['id']);
    } catch (Throwable $e) {
        // Login still succeeds
    }

    return ['success' => true, 'role' => $user['role_name']];
}

function logout(): void
{
    if (isset($_SESSION['user_id'])) {
        safeAuditLog('logout', 'auth', (int) $_SESSION['user_id']);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function getCurrentUser(): ?array
{
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function getOfficerId(int $userId): ?int
{
    $db = getDB();
    $stmt = $db->prepare('SELECT id FROM officers WHERE user_id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ? (int) $row['id'] : null;
}

/**
 * Reset all demo account passwords (used by installer / fix-passwords)
 */
function homePathForRole(string $role): string
{
    return match ($role) {
        'front_desk'       => '/modules/frontdesk/index.php',
        'cashier'          => '/modules/payments/index.php',
        'traffic_enforcer' => '/modules/violations/index.php',
        default            => '/dashboard.php',
    };
}

function resetDemoPasswords(PDO $db): void
{
    $passwords = [
        'admin@tems.local'      => 'admin123',
        'enforcer@tems.local'   => 'enforcer123',
        'cashier@tems.local'    => 'cashier123',
        'supervisor@tems.local' => 'super123',
        'frontdesk@tems.local'  => 'frontdesk123',
    ];
    $stmt = $db->prepare('UPDATE users SET password = ? WHERE email = ?');
    foreach ($passwords as $email => $pass) {
        $stmt->execute([password_hash($pass, PASSWORD_DEFAULT), $email]);
    }
}
