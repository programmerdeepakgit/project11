<?php
namespace App\Core;

class Auth
{
    public static function isTooManyAttempts(string $identifier): bool
    {
        $pdo = Database::pdo();
        $max = (int) app_config('security.max_login_attempts', 5);
        $mins = (int) app_config('security.lockout_minutes', 15);
        $cutoff = date('Y-m-d H:i:s', time() - ($mins * 60));

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND ip_address = ? AND attempted_at >= ?");
        $stmt->execute([$identifier, client_ip(), $cutoff]);
        return ((int) $stmt->fetchColumn()) >= $max;
    }

    public static function recordFailedAttempt(string $identifier): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("INSERT INTO login_attempts (identifier, ip_address, attempted_at) VALUES (?, ?, NOW())");
        $stmt->execute([$identifier, client_ip()]);
    }

    public static function clearAttempts(string $identifier): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE identifier = ? AND ip_address = ?");
        $stmt->execute([$identifier, client_ip()]);
    }

    public static function loginAdmin(string $loginId, string $password): array
    {
        if (self::isTooManyAttempts('admin:' . $loginId)) {
            return ['ok' => false, 'error' => 'Too many failed login attempts. Please wait 15 minutes.'];
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("SELECT a.*, r.slug AS role_slug, r.name AS role_name FROM admins a JOIN roles r ON r.id = a.role_id WHERE a.login_id = ? LIMIT 1");
        $stmt->execute([$loginId]);
        $admin = $stmt->fetch();

        if (!$admin || !$admin['is_active'] || !password_verify($password, $admin['password_hash'])) {
            self::recordFailedAttempt('admin:' . $loginId);
            return ['ok' => false, 'error' => 'Invalid Admin ID or password.'];
        }

        self::clearAttempts('admin:' . $loginId);
        session_regenerate_id(true);
        $_SESSION['auth'] = [
            'type' => 'admin',
            'id' => (int) $admin['id'],
            'role_id' => (int) $admin['role_id'],
            'role_slug' => 'admin',
            'name' => $admin['full_name'],
            'login_id' => $admin['login_id'],
            'email' => $admin['email'],
            'last_activity' => time(),
        ];

        $pdo->prepare("UPDATE admins SET last_login_at = NOW() WHERE id = ?")->execute([$admin['id']]);
        audit_log('admin', (int) $admin['id'], $admin['full_name'], 'admin_login', 'admins', (int) $admin['id'], 'Admin signed in');
        return ['ok' => true];
    }

    public static function loginStaff(string $staffCode, string $password): array
    {
        if (self::isTooManyAttempts('staff:' . $staffCode)) {
            return ['ok' => false, 'error' => 'Too many failed login attempts. Please wait 15 minutes.'];
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("SELECT s.*, r.slug AS role_slug FROM staff s JOIN roles r ON r.id = s.role_id WHERE s.staff_code = ? AND s.deleted_at IS NULL LIMIT 1");
        $stmt->execute([$staffCode]);
        $staff = $stmt->fetch();

        if (!$staff || !$staff['is_active']) {
            self::recordFailedAttempt('staff:' . $staffCode);
            return ['ok' => false, 'error' => 'Invalid or inactive Staff Code.'];
        }
        if (!$staff['is_activated'] || empty($staff['password_hash'])) {
            return ['ok' => false, 'needs_activation' => true, 'error' => 'Account not activated yet. Please complete first-time password setup using your activation secret.'];
        }
        if (!password_verify($password, $staff['password_hash'])) {
            self::recordFailedAttempt('staff:' . $staffCode);
            return ['ok' => false, 'error' => 'Invalid Staff Code or password.'];
        }

        self::clearAttempts('staff:' . $staffCode);
        session_regenerate_id(true);
        $_SESSION['auth'] = [
            'type' => 'staff',
            'id' => (int) $staff['id'],
            'role_id' => (int) $staff['role_id'],
            'role_slug' => 'operator',
            'name' => $staff['full_name'],
            'staff_code' => $staff['staff_code'],
            'designation' => $staff['designation'],
            'last_activity' => time(),
        ];

        $pdo->prepare("UPDATE staff SET last_login_at = NOW() WHERE id = ?")->execute([$staff['id']]);
        audit_log('staff', (int) $staff['id'], $staff['full_name'], 'staff_login', 'staff', (int) $staff['id'], 'Staff signed in');
        return ['ok' => true];
    }

    public static function user(): ?array
    {
        if (empty($_SESSION['auth'])) {
            return null;
        }
        $timeout = (int) app_config('security.session_lifetime', 7200);
        if (time() - ($_SESSION['auth']['last_activity'] ?? 0) > $timeout) {
            self::logout();
            return null;
        }
        $_SESSION['auth']['last_activity'] = time();
        return $_SESSION['auth'];
    }

    public static function check(string $type): bool
    {
        $u = self::user();
        return $u !== null && $u['type'] === $type;
    }

    public static function requireAdmin(): array
    {
        $u = self::user();
        if (!$u || $u['type'] !== 'admin') {
            redirect('admin/login.php');
        }
        return $u;
    }

    public static function requireStaff(): array
    {
        $u = self::user();
        if (!$u || $u['type'] !== 'staff') {
            redirect('staff/login.php');
        }
        return $u;
    }

    public static function requireAnyAuthenticated(): array
    {
        $u = self::user();
        if (!$u) {
            http_response_code(401);
            die('Unauthorized');
        }
        return $u;
    }

    public static function hasPermission(string $permissionSlug): bool
    {
        $u = self::user();
        if (!$u) {
            return false;
        }
        if ($u['type'] === 'admin') {
            return true;
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("SELECT 1 FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ? AND p.slug = ? LIMIT 1");
        $stmt->execute([$u['role_id'], $permissionSlug]);
        return (bool) $stmt->fetchColumn();
    }

    public static function requirePermission(string $permissionSlug): void
    {
        if (!self::hasPermission($permissionSlug)) {
            http_response_code(403);
            die('403 Forbidden: You do not have permission to perform this action.');
        }
    }

    public static function logout(): void
    {
        unset($_SESSION['auth']);
        session_regenerate_id(true);
    }
}
