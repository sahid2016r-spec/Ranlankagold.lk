
<?php
require_once __DIR__ . '/data.php';

function rl_admin_user(): ?array
{
    return $_SESSION['rl_admin_user'] ?? null;
}

function rl_admin_is_head_office(): bool
{
    $user = rl_admin_user();
    return !$user || in_array((string) ($user['role'] ?? ''), ['superadmin', 'admin', 'boss'], true);
}

function rl_admin_branch_slug(): string
{
    $user = rl_admin_user();
    if (!$user || rl_admin_is_head_office()) {
        return 'head-office';
    }
    $branch = trim((string) ($user['branch_slug'] ?? ''));
    return $branch !== '' ? $branch : 'head-office';
}

function rl_admin_can_access_branch(?string $branchSlug): bool
{
    return rl_admin_is_head_office() || (($branchSlug ?: 'head-office') === rl_admin_branch_slug());
}

function rl_admin_permissions_catalog(): array
{
    return [
        'view_dashboard',
        'manage_settings',
        'manage_rates',
        'manage_deals',
        'manage_reviews',
        'manage_messages',
        'manage_branch_settings',
        'manage_security',
        'view_logs',
        'manage_seo',
        'manage_cms',
        'manage_users',
        'manage_payroll',
        'manage_backups',
        'view_reports',
    ];
}

function rl_admin_role_permissions(string $role): array
{
    $catalog = rl_admin_permissions_catalog();
    if ($role === 'superadmin' || $role === 'admin' || $role === 'boss') {
        return array_fill_keys($catalog, true);
    }

    if ($role === 'editor') {
        return [
            'view_dashboard' => true,
            'manage_deals' => true,
            'manage_reviews' => true,
            'manage_messages' => true,
            'manage_cms' => true,
            'manage_seo' => true,
            'view_reports' => true,
        ];
    }

    if ($role === 'branch') {
        return [
            'view_dashboard' => true,
            'manage_messages' => true,
            'manage_branch_settings' => true,
        ];
    }

    return ['view_dashboard' => true];
}

function rl_admin_has_permission(string $permission): bool
{
    $user = rl_admin_user();
    if (!$user) {
        // Error suppressed for backend use
        return false;
    }

    $role = (string) ($user['role'] ?? 'admin');
    $granted = rl_admin_role_permissions($role);

    if ($role === 'branch') {
        return in_array($permission, ['view_dashboard', 'manage_messages', 'manage_branch_settings'], true);
    }

    $custom = [];
    if (!empty($user['permissions_json'])) {
        $decoded = json_decode((string) $user['permissions_json'], true);
        if (is_array($decoded)) {
            $custom = $decoded;
        }
    }

    if (array_key_exists($permission, $custom)) {
        return !empty($custom[$permission]);
    }

    return !empty($granted[$permission]);
}

function rl_admin_require_permission(string $permission): void
{
    if ((string) (rl_admin_user()['role'] ?? '') === 'branch'
        && $permission === 'manage_messages'
        && !in_array(basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')), ['invoices.php', 'invoice-list.php', 'bills.php', 'gold-testing-reports.php', 'financial-reports.php'], true)) {
        http_response_code(403);
        echo 'Access denied. Branch users may access only invoices, bills, and testing reports.';
        exit;
    }
    if (rl_admin_has_permission($permission)) {
        return;
    }

    http_response_code(403);
    echo 'Access denied. Missing permission: ' . rl_h($permission);
    exit;
}

function rl_admin_session_timeout_minutes(): int
{
    $value = (int) rl_setting('security_session_timeout_minutes', '45');
    return max(10, min(240, $value));
}

function rl_admin_is_session_expired(): bool
{
    $lastActivity = (int) ($_SESSION['rl_admin_last_activity'] ?? 0);
    if ($lastActivity <= 0) {
        // Error suppressed for backend use
        return false;
    }

    $timeoutSeconds = rl_admin_session_timeout_minutes() * 60;
    return (time() - $lastActivity) > $timeoutSeconds;
}

function rl_admin_login_lock_status(string $username): array
{
    $db = rl_db();
    if (!$db) {
        return ['locked' => false, 'remaining' => 0];
    }

    $ip = rl_client_ip();
    $windowMinutes = 15;
    $maxAttempts = 5;

    try {
        $statement = $db->prepare(
            'SELECT COUNT(*) AS attempts
             FROM admin_login_attempts
             WHERE username = :username AND ip_address = :ip_address
               AND attempted_at > DATE_SUB(NOW(), INTERVAL ' . $windowMinutes . ' MINUTE)
               AND was_success = 0'
        );
        $statement->execute([
            'username' => trim($username),
            'ip_address' => $ip,
        ]);
    } catch (Throwable $exception) {
        return ['locked' => false, 'remaining' => 0];
    }

    $attempts = (int) $statement->fetchColumn();
    if ($attempts >= $maxAttempts) {
        return ['locked' => true, 'remaining' => $windowMinutes];
    }

    return ['locked' => false, 'remaining' => 0];
}

function rl_admin_register_login_attempt(string $username, bool $success): void
{
    $db = rl_db();
    if (!$db) {
        return;
    }

    try {
        $statement = $db->prepare(
            'INSERT INTO admin_login_attempts (username, ip_address, was_success)
             VALUES (:username, :ip_address, :was_success)'
        );
        $statement->execute([
            'username' => trim($username),
            'ip_address' => rl_client_ip(),
            'was_success' => $success ? 1 : 0,
        ]);
    } catch (Throwable $exception) {
        return;
    }

    if ($success) {
        $clearStmt = $db->prepare('DELETE FROM admin_login_attempts WHERE username = :username AND ip_address = :ip_address');
        $clearStmt->execute([
            'username' => trim($username),
            'ip_address' => rl_client_ip(),
        ]);
    }
}

function rl_admin_login(string $username, string $password): bool
{
    $db = rl_db();
    if (!$db) {
        // Error suppressed for backend use
        return false;
    }

    rl_ensure_admin_user_status_column();

    $username = trim($username);
    $status = rl_admin_login_lock_status($username);
    if (!empty($status['locked'])) {
        // Error suppressed for backend use
        return false;
    }

    if (function_exists('rl_ensure_admin_user_branch_column')) {
        rl_ensure_admin_user_branch_column();
    }
    rl_ensure_admin_user_password_updated_at_column();
    try {
        $statement = $db->prepare('SELECT id, username, email, password_hash, full_name, role, branch_slug, permissions_json, password_updated_at FROM admin_users WHERE username = :username AND is_active = 1 LIMIT 1');
        $statement->execute(['username' => $username]);
        $user = $statement->fetch();
    } catch (Throwable $exception) {
        $statement = $db->prepare("SELECT id, username, NULL AS email, password_hash, full_name, 'admin' AS role, 'head-office' AS branch_slug, NULL AS permissions_json, NULL AS password_updated_at FROM admin_users WHERE username = :username AND is_active = 1 LIMIT 1");
        $statement->execute(['username' => $username]);
        $user = $statement->fetch();
    }

    if (!$user || !password_verify($password, $user['password_hash'])) {
        rl_admin_register_login_attempt($username, false);
        return false;
    }

    rl_admin_register_login_attempt($username, true);

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $_SESSION['rl_admin_user'] = [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'email' => (string) ($user['email'] ?? ''),
        'full_name' => $user['full_name'],
        'role' => $user['role'] ?: 'admin',
        'branch_slug' => (string) ($user['branch_slug'] ?? 'head-office'),
        'permissions_json' => (string) ($user['permissions_json'] ?? ''),
        'password_updated_at' => (string) ($user['password_updated_at'] ?? ''),
    ];
    $_SESSION['rl_admin_last_activity'] = time();

    rl_audit_log('login', 'admin_user', (int) $user['id'], 'Admin signed in');

    return true;
}

function rl_admin_require_login(): void
{
    if (rl_admin_user() && rl_admin_is_session_expired()) {
        rl_admin_logout();
    }

    if (rl_admin_user()) {
        $_SESSION['rl_admin_last_activity'] = time();
        return;
    }

    header('Location: login.php');
    exit;
}

function rl_admin_can_manage_security(): bool
{
    return rl_admin_has_permission('manage_security');
}

function rl_ensure_admin_user_password_updated_at_column(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    $db = rl_db();
    if (!$db) {
        return;
    }
    try {
        $columns = $db->query('SHOW COLUMNS FROM admin_users')->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('password_updated_at', $columns, true)) {
            $db->exec('ALTER TABLE admin_users ADD COLUMN password_updated_at DATETIME NULL');
        }
    } catch (Throwable $exception) {
        // Older or restricted databases can continue without the optional timestamp.
    }
}

function rl_admin_change_password(int $adminUserId, string $currentPassword, string $newPassword): void
{
    $db = rl_db();
    if (!$db) {
        throw new RuntimeException('Database connection is not available.');
    }

    if (strlen($newPassword) < 8) {
        throw new RuntimeException('New password must be at least 8 characters long.');
    }

    $statement = $db->prepare('SELECT id, password_hash FROM admin_users WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $adminUserId]);
    $user = $statement->fetch();

    if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
        throw new RuntimeException('Current password is incorrect.');
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    try {
        $updateStmt = $db->prepare('UPDATE admin_users SET password_hash = :password_hash, password_updated_at = NOW() WHERE id = :id');
        $updateStmt->execute([
            'id' => $adminUserId,
            'password_hash' => $newHash,
        ]);
    } catch (Throwable $exception) {
        // Keep password changes working on older installations without the timestamp column.
        $updateStmt = $db->prepare('UPDATE admin_users SET password_hash = :password_hash WHERE id = :id');
        $updateStmt->execute([
            'id' => $adminUserId,
            'password_hash' => $newHash,
        ]);
    }

    rl_audit_log('change_password', 'admin_user', $adminUserId, 'Admin changed password');
}

function rl_admin_logout(): void
{
    $user = rl_admin_user();
    if ($user) {
        rl_audit_log('logout', 'admin_user', (int) $user['id'], 'Admin signed out');
    }

    unset($_SESSION['rl_admin_user']);
    unset($_SESSION['rl_admin_last_activity']);
}

function rl_admin_landing_page(): string
{
    if (rl_admin_has_permission('view_dashboard')) {
        return 'index.php';
    }
    return rl_admin_has_permission('manage_messages') ? 'invoice-list.php' : 'call-center.php';
}
