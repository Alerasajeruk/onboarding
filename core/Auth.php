<?php
/**
 * Session Authentication & CSRF Protection Helper for Admin CMS
 */

require_once __DIR__ . '/Rbac.php';

class Auth
{
    public static function startSession(): void
    {
        Database::sendNoCacheHeaders();
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_name('PROPREG_SESS');
        session_start();
    }

    public static function isLoggedIn(): bool
    {
        self::startSession();
        return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
    }

    public static function currentAdmin(): ?array
    {
        if (!self::isLoggedIn()) {
            return null;
        }
        $id = (int) $_SESSION['admin_id'];
        try {
            $pdo = Database::getConnection();
            Rbac::ensureSchema($pdo);
            $stmt = $pdo->prepare('SELECT id, username, full_name, is_active FROM admins WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row || (int) ($row['is_active'] ?? 1) !== 1) {
                self::logout();
                return null;
            }
            $rbac = Rbac::getPermissionsForAdmin($pdo, $id);
            return [
                'id'          => $id,
                'username'    => $row['username'],
                'full_name'   => $row['full_name'] ?? $row['username'],
                'role_id'     => $rbac['role_id'],
                'role_name'   => $rbac['role_name'],
                'is_super'    => $rbac['is_super'],
                'permissions' => $rbac['permissions'],
            ];
        } catch (Throwable $e) {
            return [
                'id'          => $id,
                'username'    => $_SESSION['admin_username'],
                'full_name'   => $_SESSION['admin_full_name'] ?? $_SESSION['admin_username'],
                'role_id'     => null,
                'role_name'   => 'Super Admin',
                'permissions' => array_keys(Rbac::ALL_PERMISSIONS),
            ];
        }
    }

    public static function login(array $admin): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_full_name'] = $admin['full_name'] ?? $admin['username'];
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    public static function getCsrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(?string $token = null): bool
    {
        self::startSession();
        $expected = $_SESSION['csrf_token'] ?? '';
        if ($expected === '') {
            return false;
        }
        $provided = $token ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
        return is_string($provided) && hash_equals($expected, $provided);
    }

    public static function requireAdminApi(bool $checkCsrf = true): array
    {
        if (!self::isLoggedIn()) {
            Response::jsonError('Sesi admin telah berakhir. Silakan login kembali.', 401);
        }

        if ($checkCsrf && $_SERVER['REQUEST_METHOD'] !== 'GET') {
            if (!self::verifyCsrf()) {
                Response::jsonError('Token keamanan (CSRF) tidak valid. Muat ulang halaman.', 403);
            }
        }

        return self::currentAdmin();
    }

    public static function requireAdminPage(string $loginUrl = 'login.php'): array
    {
        if (!self::isLoggedIn()) {
            header('Location: ' . $loginUrl);
            exit;
        }
        return self::currentAdmin();
    }
}
