<?php
/**
 * GET / POST / PUT / DELETE /api/admin/users.php
 * Manages Admin CMS users, roles, activation, password resets, and deletion audit logs.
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
        $users = $pdo->query(
            'SELECT a.id, a.username, a.full_name, a.role_id, a.is_active, a.created_at, r.name AS role_name
             FROM admins a
             LEFT JOIN roles r ON r.id = a.role_id
             ORDER BY a.id ASC'
        )->fetchAll();
        foreach ($users as &$u) {
            $u['id'] = (int) $u['id'];
            $u['role_id'] = $u['role_id'] ? (int) $u['role_id'] : null;
            $u['is_active'] = (int) ($u['is_active'] ?? 1) === 1;
        }
        unset($u);

        $logs = $pdo->query(
            'SELECT * FROM deletion_logs ORDER BY deleted_at DESC, id DESC LIMIT 100'
        )->fetchAll();

        Response::jsonSuccess([
            'users'         => $users,
            'deletion_logs' => $logs,
        ]);
    }

    if ($method === 'POST') {
        $input    = Response::getJsonInput();
        $username = trim((string) ($input['username'] ?? ''));
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $roleId   = (int) ($input['role_id'] ?? 0);

        if ($username === '' || $fullName === '' || strlen($password) < 6 || $roleId <= 0) {
            Response::jsonError('Username, nama lengkap, role, dan password (min 6 karakter) wajib diisi.', 400);
        }

        $stmtCheck = $pdo->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
        $stmtCheck->execute([$username]);
        if ($stmtCheck->fetch()) {
            Response::jsonError('Username sudah digunakan. Pilih username lain.', 409);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO admins (username, password_hash, full_name, role_id, is_active, created_at)
             VALUES (?, ?, ?, ?, 1, ?)'
        );
        $stmt->execute([
            $username,
            password_hash($password, PASSWORD_DEFAULT),
            $fullName,
            $roleId,
            date('Y-m-d H:i:s'),
        ]);

        Response::jsonSuccess(['id' => (int) $pdo->lastInsertId()], 'User baru berhasil ditambahkan.', 201);
    }

    if ($method === 'PUT') {
        $input    = Response::getJsonInput();
        $id       = (int) ($input['id'] ?? 0);
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $roleId   = (int) ($input['role_id'] ?? 0);
        $isActive = !empty($input['is_active']) ? 1 : 0;
        $password = (string) ($input['password'] ?? '');

        if ($id <= 0 || $fullName === '' || $roleId <= 0) {
            Response::jsonError('Data user tidak valid.', 400);
        }

        if ($id === $admin['id'] && $isActive === 0) {
            Response::jsonError('Anda tidak dapat menonaktifkan akun Anda sendiri.', 400);
        }

        if ($password !== '') {
            if (strlen($password) < 6) {
                Response::jsonError('Password baru minimal 6 karakter.', 400);
            }
            $stmt = $pdo->prepare(
                'UPDATE admins SET full_name = ?, role_id = ?, is_active = ?, password_hash = ? WHERE id = ?'
            );
            $stmt->execute([$fullName, $roleId, $isActive, password_hash($password, PASSWORD_DEFAULT), $id]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE admins SET full_name = ?, role_id = ?, is_active = ? WHERE id = ?'
            );
            $stmt->execute([$fullName, $roleId, $isActive, $id]);
        }

        Response::jsonSuccess(null, 'Data user berhasil diperbarui.');
    }

    if ($method === 'DELETE') {
        $input = Response::getJsonInput();
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            Response::jsonError('ID user tidak valid.', 400);
        }
        if ($id === $admin['id']) {
            Response::jsonError('Anda tidak dapat menghapus akun Anda sendiri yang sedang login.', 400);
        }

        $stmt = $pdo->prepare('DELETE FROM admins WHERE id = ?');
        $stmt->execute([$id]);
        Response::jsonSuccess(null, 'User berhasil dihapus.');
    }

    Response::jsonError('Method not allowed.', 405);
} catch (Throwable $e) {
    Response::jsonError('Kesalahan server: ' . $e->getMessage(), 500);
}
