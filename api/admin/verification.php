<?php
/**
 * POST /api/admin/verification.php
 * Saves Supervisor internal checklist (Section J), signature, and updates status to verified or revision_needed.
 */

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/Auth.php';

$admin = Auth::requireAdminApi();
Rbac::requirePermissionApi($admin, 'registrations.verify');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::jsonError('Method not allowed.', 405);
}

$input  = Response::getJsonInput();
$id     = (int) ($input['id'] ?? 0);
$action = (string) ($input['action'] ?? 'verify'); // 'verify' | 'revision'

if ($id <= 0) {
    Response::jsonError('ID registrasi tidak valid.', 400);
}

try {
    $pdo = Database::getConnection();
    $stmtFind = $pdo->prepare('SELECT id FROM registrations WHERE id = ? LIMIT 1');
    $stmtFind->execute([$id]);
    if (!$stmtFind->fetch()) {
        Response::jsonError('Data registrasi tidak ditemukan.', 404);
    }

    $supervisorName = trim((string) ($input['supervisor_name'] ?? ''));
    $supervisorDate = trim((string) ($input['supervisor_date'] ?? date('Y-m-d')));
    $supervisorSig  = trim((string) ($input['supervisor_signature'] ?? ''));
    $checklist      = is_array($input['checklist'] ?? null) ? $input['checklist'] : [];
    $revisionNote   = trim((string) ($input['revision_note'] ?? ''));

    $now = date('Y-m-d H:i:s');

    if ($action === 'verify') {
        if ($supervisorName === '') {
            Response::jsonError('Nama pemeriksa / supervisor wajib diisi sebelum verifikasi.', 400);
        }
        $stmt = $pdo->prepare(
            'UPDATE registrations
             SET status = ?, is_locked = 1,
                 supervisor_name = ?, supervisor_date = ?,
                 supervisor_checklist_json = ?, supervisor_signature = ?,
                 verified_at = ?, updated_at = ?
             WHERE id = ?'
        );
        $stmt->execute([
            'verified',
            $supervisorName,
            $supervisorDate !== '' ? $supervisorDate : date('Y-m-d'),
            json_encode($checklist, JSON_UNESCAPED_UNICODE),
            $supervisorSig !== '' ? $supervisorSig : null,
            $now,
            $now,
            $id,
        ]);
        Response::jsonSuccess(['status' => 'verified', 'verified_at' => $now], 'Properti berhasil ditandai Terverifikasi!');
    }

    if ($action === 'revision') {
        $stmt = $pdo->prepare(
            'UPDATE registrations
             SET status = ?, is_locked = 0, revision_note = ?,
                 supervisor_name = ?, supervisor_date = ?,
                 supervisor_checklist_json = ?, updated_at = ?
             WHERE id = ?'
        );
        $stmt->execute([
            'revision_needed',
            $revisionNote !== '' ? $revisionNote : ($checklist['missing_data_notes'] ?? 'Mohon lengkapi data yang masih kurang.'),
            $supervisorName !== '' ? $supervisorName : null,
            $supervisorDate !== '' ? $supervisorDate : null,
            json_encode($checklist, JSON_UNESCAPED_UNICODE),
            $now,
            $id,
        ]);
        Response::jsonSuccess(['status' => 'revision_needed'], 'Status dikembalikan ke Perlu Revisi.');
    }

    Response::jsonError('Aksi tidak dikenali.', 400);
} catch (Throwable $e) {
    Response::jsonError('Gagal menyimpan verifikasi: ' . $e->getMessage(), 500);
}
