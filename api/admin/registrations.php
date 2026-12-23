<?php
/**
 * GET / POST / PUT / DELETE /api/admin/registrations.php
 * Manages property registration links, status filters, lock/revision requests, and deletions.
 */

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Uploader.php';

$admin = Auth::requireAdminApi();
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();
    $baseUrl = Database::getBaseUrl();

    if ($method === 'GET') {
        Rbac::requirePermissionApi($admin, 'registrations.view');
        $status = trim((string) ($_GET['status'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));

        $where = [];
        $params = [];

        if ($status !== '' && $status !== 'all') {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $where[] = '(property_name LIKE ? OR client_name LIKE ? OR token LIKE ? OR client_whatsapp LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $sql = 'SELECT id, token, property_name, client_name, client_whatsapp, client_email,
                       admin_note, status, is_locked, progress_percent, revision_note,
                       first_opened_at, last_autosave_at, submitted_at, verified_at, created_at
                FROM registrations';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY created_at DESC, id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['is_locked'] = (int) $r['is_locked'] === 1;
            $r['progress_percent'] = (int) $r['progress_percent'];
            $r['share_url'] = $baseUrl . '/r/' . $r['token'];
            $r['fallback_url'] = $baseUrl . '/form.php?token=' . $r['token'];
        }
        unset($r);

        // Summary counts across all registrations
        $statsRows = $pdo->query('SELECT status, COUNT(*) AS cnt FROM registrations GROUP BY status')->fetchAll();
        $counts = [
            'total'           => 0,
            'invited'         => 0,
            'draft'           => 0,
            'submitted'       => 0,
            'revision_needed' => 0,
            'verified'        => 0,
        ];
        foreach ($statsRows as $sr) {
            $cnt = (int) $sr['cnt'];
            $counts['total'] += $cnt;
            if (isset($counts[$sr['status']])) {
                $counts[$sr['status']] = $cnt;
            }
        }

        Response::jsonSuccess([
            'items'  => $rows,
            'counts' => $counts,
        ]);
    }

    if ($method === 'POST') {
        Rbac::requirePermissionApi($admin, 'registrations.create');
        $input = Response::getJsonInput();
        $propertyName = trim((string) ($input['property_name'] ?? ''));

        if ($propertyName === '') {
            Response::jsonError('Nama properti wajib diisi.', 400);
        }

        $clientName     = trim((string) ($input['client_name'] ?? ''));
        $clientWhatsapp = trim((string) ($input['client_whatsapp'] ?? ''));
        $clientEmail    = trim((string) ($input['client_email'] ?? ''));
        $adminNote      = trim((string) ($input['admin_note'] ?? ''));

        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $propertyName));
        $slug = trim($slug, '-');
        if ($slug === '') {
            $slug = 'properti';
        }
        $slug = substr($slug, 0, 32);
        $token = $slug . '-' . bin2hex(random_bytes(6));

        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            'INSERT INTO registrations
             (token, property_name, client_name, client_whatsapp, client_email, admin_note, status, is_locked, progress_percent, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?)'
        );
        $stmt->execute([
            $token,
            $propertyName,
            $clientName !== '' ? $clientName : null,
            $clientWhatsapp !== '' ? $clientWhatsapp : null,
            $clientEmail !== '' ? $clientEmail : null,
            $adminNote !== '' ? $adminNote : null,
            'invited',
            $now,
            $now,
        ]);

        $id = (int) $pdo->lastInsertId();

        Response::jsonSuccess([
            'id'           => $id,
            'token'        => $token,
            'property_name'=> $propertyName,
            'share_url'    => $baseUrl . '/r/' . $token,
            'fallback_url' => $baseUrl . '/form.php?token=' . $token,
        ], 'Link registrasi properti berhasil dibuat.', 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $input  = Response::getJsonInput();
        $id     = (int) ($input['id'] ?? 0);
        $action = $input['action'] ?? '';

        if ($id <= 0) {
            Response::jsonError('ID registrasi tidak valid.', 400);
        }

        $now = date('Y-m-d H:i:s');

        if ($action === 'edit_info') {
            Rbac::requirePermissionApi($admin, 'registrations.create');
            $propName = trim((string) ($input['property_name'] ?? ''));
            if ($propName === '') {
                Response::jsonError('Nama properti tidak boleh kosong.', 400);
            }
            $stmt = $pdo->prepare(
                'UPDATE registrations
                 SET property_name = ?, client_name = ?, client_whatsapp = ?, client_email = ?, admin_note = ?, updated_at = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $propName,
                trim((string) ($input['client_name'] ?? '')) ?: null,
                trim((string) ($input['client_whatsapp'] ?? '')) ?: null,
                trim((string) ($input['client_email'] ?? '')) ?: null,
                trim((string) ($input['admin_note'] ?? '')) ?: null,
                $now,
                $id,
            ]);
            Response::jsonSuccess(null, 'Informasi properti & kontak PIC berhasil diperbarui.');
        }

        Rbac::requirePermissionApi($admin, 'registrations.verify');
        if ($action === 'request_revision') {
            $note = trim((string) ($input['revision_note'] ?? ''));
            $stmt = $pdo->prepare(
                'UPDATE registrations SET status = ?, is_locked = 0, revision_note = ?, updated_at = ? WHERE id = ?'
            );
            $stmt->execute(['revision_needed', $note !== '' ? $note : null, $now, $id]);
            Response::jsonSuccess(null, 'Formulir dibuka kembali untuk revisi klien.');
        }

        if ($action === 'lock') {
            $stmt = $pdo->prepare('UPDATE registrations SET is_locked = 1, updated_at = ? WHERE id = ?');
            $stmt->execute([$now, $id]);
            Response::jsonSuccess(null, 'Formulir dikunci.');
        }

        Response::jsonError('Aksi tidak dikenali.', 400);
    }

    if ($method === 'DELETE') {
        Rbac::requirePermissionApi($admin, 'registrations.delete');
        $input       = Response::getJsonInput();
        $id          = (int) ($input['id'] ?? ($_GET['id'] ?? 0));
        $deleterName = trim((string) ($input['deleter_name'] ?? ''));
        $password    = (string) ($input['password'] ?? '');

        if ($id <= 0) {
            Response::jsonError('ID registrasi tidak valid.', 400);
        }
        if ($deleterName === '' || $password === '') {
            Response::jsonError('Nama penghapus dan password akun Anda wajib diisi untuk menghapus link.', 400);
        }

        // Verify current logged-in admin's password
        $stmtAdmin = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE id = ? LIMIT 1');
        $stmtAdmin->execute([$admin['id']]);
        $adminRow = $stmtAdmin->fetch();
        if (!$adminRow || !password_verify($password, $adminRow['password_hash'])) {
            Response::jsonError('Password akun Anda salah. Penghapusan dibatalkan.', 403);
        }

        // Fetch target registration for audit log
        $stmtReg = $pdo->prepare('SELECT id, property_name, token FROM registrations WHERE id = ? LIMIT 1');
        $stmtReg->execute([$id]);
        $regRow = $stmtReg->fetch();
        if (!$regRow) {
            Response::jsonError('Data registrasi tidak ditemukan.', 404);
        }

        // Record deletion audit log
        $stmtLog = $pdo->prepare(
            'INSERT INTO deletion_logs (registration_id, property_name, token, deleter_name, admin_id, admin_username, deleted_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtLog->execute([
            (int) $regRow['id'],
            $regRow['property_name'],
            $regRow['token'],
            $deleterName,
            (int) $adminRow['id'],
            $adminRow['username'],
            date('Y-m-d H:i:s'),
        ]);

        // Delete physical uploaded files first
        $stmtFiles = $pdo->prepare('SELECT relative_path FROM registration_files WHERE registration_id = ?');
        $stmtFiles->execute([$id]);
        foreach ($stmtFiles->fetchAll() as $f) {
            Uploader::deletePhysicalFile($f['relative_path']);
        }

        $stmtDel = $pdo->prepare('DELETE FROM registrations WHERE id = ?');
        $stmtDel->execute([$id]);

        Response::jsonSuccess(null, 'Data registrasi properti berhasil dihapus dan dicatat dalam log audit.');
    }

    Response::jsonError('Method not allowed.', 405);
} catch (Throwable $e) {
    Response::jsonError('Terjadi kesalahan server: ' . $e->getMessage(), 500);
}
