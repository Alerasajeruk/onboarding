<?php
/**
 * GET / POST / PUT / DELETE /api/admin/roles.php
 * Manages RBAC roles and their permission sets.
 */

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/Auth.php';

$admin = Auth::requireAdminApi();
Rbac::requirePermissionApi($admin, 'users.manage');

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();
    Rbac::ensureSchema($pdo);

    if ($method === 'GET') {
        $roles = $pdo->query(
            'SELECT r.*, COUNT(a.id) AS user_count
             FROM roles r
             LEFT JOIN admins a ON a.role_id = r.id
             GROUP BY r.id
             ORDER BY r.id ASC'
        )->fetchAll();

        foreach ($roles as &$r) {
            $r['id'] = (int) $r['id'];
            $r['is_system'] = (int) $r['is_system'] === 1;
            $r['user_count'] = (int) $r['user_count'];
            $r['permissions'] = json_decode($r['permissions_json'] ?? '[]', true) ?: [];
            unset($r['permissions_json']);
        }
        unset($r);

        Response::jsonSuccess([
            'roles'           => $roles,
            'all_permissions' => Rbac::ALL_PERMISSIONS,
        ]);
    }

    if ($method === 'POST') {
        $input = Response::getJsonInput();
        $name  = trim((string) ($input['name'] ?? ''));
        $desc  = trim((string) ($input['description'] ?? ''));
        $perms = is_array($input['permissions'] ?? null) ? $input['permissions'] : [];

        if ($name === '') {
            Response::jsonError('Nama role wajib diisi.', 400);
        }

        $validPerms = array_values(array_intersect($perms, array_keys(Rbac::ALL_PERMISSIONS)));

        $stmtCheck = $pdo->prepare('SELECT id FROM roles WHERE name = ? LIMIT 1');
        $stmtCheck->execute([$name]);
        if ($stmtCheck->fetch()) {
            Response::jsonError('Nama role sudah ada.', 409);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO roles (name, description, permissions_json, is_system) VALUES (?, ?, ?, 0)'
        );
        $stmt->execute([
            $name,
            $desc !== '' ? $desc : null,
            json_encode($validPerms, JSON_UNESCAPED_UNICODE),
        ]);

        Response::jsonSuccess(['id' => (int) $pdo->lastInsertId()], 'Role baru berhasil ditambahkan.', 201);
    }

    if ($method === 'PUT') {
        $input = Response::getJsonInput();
        $id    = (int) ($input['id'] ?? 0);
        $name  = trim((string) ($input['name'] ?? ''));
        $desc  = trim((string) ($input['description'] ?? ''));
        $perms = is_array($input['permissions'] ?? null) ? $input['permissions'] : [];

        if ($id <= 0 || $name === '') {
            Response::jsonError('ID dan nama role wajib valid.', 400);
        }

        $validPerms = array_values(array_intersect($perms, array_keys(Rbac::ALL_PERMISSIONS)));

        $stmt = $pdo->prepare('UPDATE roles SET name = ?, description = ?, permissions_json = ? WHERE id = ?');
        $stmt->execute([
            $name,
            $desc !== '' ? $desc : null,
            json_encode($validPerms, JSON_UNESCAPED_UNICODE),
            $id,
        ]);

        Response::jsonSuccess(null, 'Role berhasil diperbarui.');
    }

    if ($method === 'DELETE') {
        $input = Response::getJsonInput();
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::jsonError('ID role tidak valid.', 400);
        }

        $stmtChk = $pdo->prepare('SELECT is_system FROM roles WHERE id = ? LIMIT 1');
        $stmtChk->execute([$id]);
        $row = $stmtChk->fetch();
        if (!$row) {
            Response::jsonError('Role tidak ditemukan.', 404);
        }
        if ((int) $row['is_system'] === 1) {
            Response::jsonError('Role bawaan Super Admin tidak dapat dihapus.', 400);
        }

        $stmtUsers = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE role_id = ?');
        $stmtUsers->execute([$id]);
        if ((int) $stmtUsers->fetchColumn() > 0) {
            Response::jsonError('Role masih digunakan oleh user. Pindahkan user ke role lain terlebih dahulu.', 409);
        }

        $stmt = $pdo->prepare('DELETE FROM roles WHERE id = ?');
        $stmt->execute([$id]);
        Response::jsonSuccess(null, 'Role berhasil dihapus.');
    }

    Response::jsonError('Method not allowed.', 405);
} catch (Throwable $e) {
    Response::jsonError('Kesalahan server: ' . $e->getMessage(), 500);
}
