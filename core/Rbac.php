<?php
/**
 * Role-Based Access Control (RBAC) & Zero-Downtime Schema Auto-Migration
 */

class Rbac
{
    public const ALL_PERMISSIONS = [
        'registrations.view'   => 'Lihat Daftar & Detail Properti',
        'registrations.create' => 'Buat Link Registrasi Baru',
        'registrations.verify' => 'Verifikasi Supervisor & Minta Revisi',
        'registrations.delete' => 'Hapus Link Registrasi Properti',
        'registrations.export' => 'Export Excel/CSV & Cetak PDF',
        'builder.manage'       => 'Kelola CMS Pertanyaan & Section',
        'users.manage'         => 'Kelola User & Role (RBAC)',
    ];

    private static bool $migrated = false;

    /**
     * Automatically ensures RBAC tables & columns exist on existing installations
     * so Hostinger deployments don't need manual SQL re-imports.
     */
    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$migrated) {
            return;
        }
        self::$migrated = true;

        $driver = Database::driver();

        if ($driver === 'sqlite') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS roles (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name TEXT NOT NULL UNIQUE,
                    description TEXT NULL,
                    permissions_json TEXT NOT NULL,
                    is_system INTEGER NOT NULL DEFAULT 0,
                    created_at TEXT NOT NULL DEFAULT (datetime('now'))
                );
                CREATE TABLE IF NOT EXISTS deletion_logs (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    registration_id INTEGER NOT NULL,
                    property_name TEXT NOT NULL,
                    token TEXT NOT NULL,
                    deleter_name TEXT NOT NULL,
                    admin_id INTEGER NOT NULL,
                    admin_username TEXT NOT NULL,
                    deleted_at TEXT NOT NULL DEFAULT (datetime('now'))
                );
            ");
            $cols = $pdo->query("PRAGMA table_info(admins)")->fetchAll();
            $colNames = array_column($cols, 'name');
            if (!in_array('role_id', $colNames, true)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN role_id INTEGER NULL");
            }
            if (!in_array('is_active', $colNames, true)) {
                $pdo->exec("ALTER TABLE admins ADD COLUMN is_active INTEGER NOT NULL DEFAULT 1");
            }
        } else {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `roles` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `name` VARCHAR(80) NOT NULL,
                    `description` VARCHAR(255) NULL,
                    `permissions_json` LONGTEXT NOT NULL,
                    `is_system` TINYINT(1) NOT NULL DEFAULT 0,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_roles_name` (`name`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `deletion_logs` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `registration_id` INT UNSIGNED NOT NULL,
                    `property_name` VARCHAR(180) NOT NULL,
                    `token` VARCHAR(64) NOT NULL,
                    `deleter_name` VARCHAR(120) NOT NULL,
                    `admin_id` INT UNSIGNED NOT NULL,
                    `admin_username` VARCHAR(60) NOT NULL,
                    `deleted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_deletion_logs_at` (`deleted_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            $cols = $pdo->query("SHOW COLUMNS FROM `admins`")->fetchAll();
            $colNames = array_column($cols, 'Field');
            if (!in_array('role_id', $colNames, true)) {
                $pdo->exec("ALTER TABLE `admins` ADD COLUMN `role_id` INT UNSIGNED NULL AFTER `full_name`");
            }
            if (!in_array('is_active', $colNames, true)) {
                $pdo->exec("ALTER TABLE `admins` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `role_id`");
            }
        }

        self::seedDefaultRoles($pdo);
    }

    public static function seedDefaultRoles(PDO $pdo): void
    {
        $defaults = [
            [
                'name'        => 'Super Admin',
                'description' => 'Akses penuh ke seluruh fitur, manajemen user, dan penghapusan data.',
                'permissions' => array_keys(self::ALL_PERMISSIONS),
                'is_system'   => 1,
            ],
            [
                'name'        => 'Supervisor',
                'description' => 'Dapat membuat link, verifikasi data properti, export, dan kelola pertanyaan.',
                'permissions' => [
                    'registrations.view',
                    'registrations.create',
                    'registrations.verify',
                    'registrations.export',
                    'builder.manage',
                ],
                'is_system'   => 0,
            ],
            [
                'name'        => 'Staff Onboarding',
                'description' => 'Dapat membuat link registrasi, melihat data properti, dan export.',
                'permissions' => [
                    'registrations.view',
                    'registrations.create',
                    'registrations.export',
                ],
                'is_system'   => 0,
            ],
        ];

        $stmtFind = $pdo->prepare('SELECT id FROM roles WHERE name = ? LIMIT 1');
        $stmtIns  = $pdo->prepare('INSERT INTO roles (name, description, permissions_json, is_system) VALUES (?, ?, ?, ?)');

        $superAdminRoleId = null;
        foreach ($defaults as $role) {
            $stmtFind->execute([$role['name']]);
            $existing = $stmtFind->fetch();
            if ($existing) {
                if ($role['name'] === 'Super Admin') {
                    $superAdminRoleId = (int) $existing['id'];
                }
            } else {
                $stmtIns->execute([
                    $role['name'],
                    $role['description'],
                    json_encode($role['permissions'], JSON_UNESCAPED_UNICODE),
                    $role['is_system'],
                ]);
                if ($role['name'] === 'Super Admin') {
                    $superAdminRoleId = (int) $pdo->lastInsertId();
                }
            }
        }

        // Assign Super Admin role to any existing admin without a role_id
        if ($superAdminRoleId !== null) {
            $stmtFix = $pdo->prepare('UPDATE admins SET role_id = ? WHERE role_id IS NULL');
            $stmtFix->execute([$superAdminRoleId]);
        }
    }

    public static function getPermissionsForAdmin(PDO $pdo, int $adminId): array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare(
            'SELECT a.role_id, r.name AS role_name, r.permissions_json
             FROM admins a
             LEFT JOIN roles r ON r.id = a.role_id
             WHERE a.id = ? LIMIT 1'
        );
        $stmt->execute([$adminId]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['role_id' => null, 'role_name' => 'Guest', 'permissions' => []];
        }
        $perms = !empty($row['permissions_json']) ? (json_decode($row['permissions_json'], true) ?: []) : [];
        return [
            'role_id'     => $row['role_id'] ? (int) $row['role_id'] : null,
            'role_name'   => $row['role_name'] ?? 'Tanpa Role',
            'permissions' => $perms,
        ];
    }

    public static function hasPermission(array $admin, string $permission): bool
    {
        $perms = $admin['permissions'] ?? [];
        return in_array($permission, $perms, true);
    }

    public static function requirePermissionApi(array $admin, string $permission): void
    {
        if (!self::hasPermission($admin, $permission)) {
            Response::jsonError('Anda tidak memiliki izin akses untuk tindakan ini (' . $permission . ').', 403);
        }
    }

    public static function requirePermissionPage(array $admin, string $permission, string $fallbackUrl = 'index.php'): void
    {
        if (!self::hasPermission($admin, $permission)) {
            header('Location: ' . $fallbackUrl);
            exit;
        }
    }
}
