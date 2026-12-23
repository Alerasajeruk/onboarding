<?php
/**
 * GET / POST /api/admin/settings.php
 * Manages portal branding, theme colors, WhatsApp floating support, logo upload, and self password change.
 */

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Settings.php';

$admin = Auth::requireAdminApi();
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();
    $baseUrl = Database::getBaseUrl();

    if ($method === 'GET') {
        Response::jsonSuccess([
            'settings' => Settings::getAll($pdo),
            'me'       => $admin,
        ]);
    }

    if ($method === 'POST') {
        // Handle multipart brand logo upload
        if (!empty($_FILES['logo_file'])) {
            Rbac::requirePermissionApi($admin, 'settings.manage');
            $file = $_FILES['logo_file'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                Response::jsonError('Gagal mengupload file logo.', 400);
            }
            if ($file['size'] > 3 * 1024 * 1024) {
                Response::jsonError('Ukuran logo maksimal 3 MB.', 400);
            }
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'svg'], true)) {
                Response::jsonError('Format logo harus PNG, JPG, WEBP, atau SVG.', 400);
            }
            $dir = __DIR__ . '/../../uploads/branding';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'logo_' . bin2hex(random_bytes(5)) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
                Response::jsonError('Gagal menyimpan file logo.', 500);
            }
            $logoUrl = $baseUrl . '/uploads/branding/' . $filename;
            Settings::saveMany($pdo, ['brand_logo_url' => $logoUrl]);
            Response::jsonSuccess(['brand_logo_url' => $logoUrl], 'Logo berhasil diupload.');
        }

        $input  = Response::getJsonInput();
        $action = $input['action'] ?? 'save_branding';

        // Self password change (allowed for any logged-in admin)
        if ($action === 'change_password') {
            $currentPass = (string) ($input['current_password'] ?? '');
            $newPass     = (string) ($input['new_password'] ?? '');

            if (strlen($newPass) < 6) {
                Response::jsonError('Password baru minimal 6 karakter.', 400);
            }
            $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ? LIMIT 1');
            $stmt->execute([$admin['id']]);
            $row = $stmt->fetch();
            if (!$row || !password_verify($currentPass, $row['password_hash'])) {
                Response::jsonError('Password lama Anda tidak sesuai.', 403);
            }

            $stmtUpd = $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
            $stmtUpd->execute([password_hash($newPass, PASSWORD_DEFAULT), $admin['id']]);
            Response::jsonSuccess(null, 'Password akun Anda berhasil diperbarui.');
        }

        // Save portal branding & UI settings
        Rbac::requirePermissionApi($admin, 'settings.manage');
        Settings::saveMany($pdo, is_array($input['settings'] ?? null) ? $input['settings'] : []);
        Response::jsonSuccess(['settings' => Settings::getAll($pdo)], 'Pengaturan branding & tampilan berhasil disimpan.');
    }

    Response::jsonError('Method not allowed.', 405);
} catch (Throwable $e) {
    Response::jsonError('Kesalahan server: ' . $e->getMessage(), 500);
}
