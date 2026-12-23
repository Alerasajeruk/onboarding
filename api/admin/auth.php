<?php
/**
 * POST /api/admin/auth.php
 * Handles Admin login and logout with RBAC role loading.
 */

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::jsonError('Method not allowed.', 405);
}

$input  = Response::getJsonInput();
$action = $input['action'] ?? 'login';

if ($action === 'logout') {
    Auth::logout();
    Response::jsonSuccess(null, 'Berhasil logout.');
}

$username = trim((string) ($input['username'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($username === '' || $password === '') {
    Response::jsonError('Username dan password wajib diisi.', 400);
}

try {
    $pdo = Database::getConnection();
    Rbac::ensureSchema($pdo);

    $stmt = $pdo->prepare('SELECT id, username, password_hash, full_name, is_active FROM admins WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        Response::jsonError('Username atau password salah.', 401);
    }

    if (isset($admin['is_active']) && (int) $admin['is_active'] !== 1) {
        Response::jsonError('Akun Anda sedang dinonaktifkan. Hubungi Super Admin.', 403);
    }

    Auth::login($admin);

    Response::jsonSuccess([
        'admin' => Auth::currentAdmin(),
    ], 'Login berhasil.');
} catch (Throwable $e) {
    Response::jsonError('Gagal memproses login: ' . $e->getMessage(), 500);
}
