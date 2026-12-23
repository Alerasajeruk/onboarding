<?php
/**
 * POST / DELETE /api/form_upload.php
 * Handles legal document uploads (PDF/JPG/PNG/WEBP) per registration token & field_key.
 */

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/FormHelper.php';
require_once __DIR__ . '/../core/Uploader.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();

    if ($method === 'POST') {
        $token    = trim((string) ($_POST['token'] ?? ''));
        $fieldKey = trim((string) ($_POST['field_key'] ?? ''));

        if ($token === '' || $fieldKey === '') {
            Response::jsonError('Parameter token dan field_key wajib disertakan.', 400);
        }

        $reg = FormHelper::getRegistrationByToken($pdo, $token);
        if (!$reg) {
            Response::jsonError('Registrasi tidak ditemukan.', 404);
        }
        if ((int) $reg['is_locked'] === 1) {
            Response::jsonError('Formulir sudah dikunci dan tidak dapat mengupload file baru.', 423);
        }

        if (empty($_FILES['file'])) {
            Response::jsonError('File upload tidak ditemukan.', 400);
        }

        $saved = Uploader::handleUpload($_FILES['file'], (int) $reg['id'], $fieldKey);
        $now = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare(
            'INSERT INTO registration_files
             (registration_id, field_key, original_name, stored_name, relative_path, mime_type, file_size, uploaded_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $reg['id'],
            $fieldKey,
            $saved['original_name'],
            $saved['stored_name'],
            $saved['relative_path'],
            $saved['mime_type'],
            $saved['file_size'],
            $now,
        ]);

        $fileId = (int) $pdo->lastInsertId();

        Response::jsonSuccess([
            'id'            => $fileId,
            'field_key'     => $fieldKey,
            'original_name' => $saved['original_name'],
            'relative_path' => $saved['relative_path'],
            'mime_type'     => $saved['mime_type'],
            'file_size'     => $saved['file_size'],
            'uploaded_at'   => $now,
        ], 'Dokumen berhasil diupload.');
    }

    if ($method === 'DELETE') {
        $input  = Response::getJsonInput();
        $token  = trim((string) ($input['token'] ?? ''));
        $fileId = (int) ($input['file_id'] ?? 0);

        if ($token === '' || $fileId <= 0) {
            Response::jsonError('Token dan file_id wajib diisi.', 400);
        }

        $reg = FormHelper::getRegistrationByToken($pdo, $token);
        if (!$reg) {
            Response::jsonError('Registrasi tidak ditemukan.', 404);
        }
        if ((int) $reg['is_locked'] === 1) {
            Response::jsonError('Formulir sudah dikunci, dokumen tidak dapat dihapus.', 423);
        }

        $stmtFind = $pdo->prepare(
            'SELECT * FROM registration_files WHERE id = ? AND registration_id = ? LIMIT 1'
        );
        $stmtFind->execute([$fileId, (int) $reg['id']]);
        $fileRow = $stmtFind->fetch();

        if (!$fileRow) {
            Response::jsonError('File tidak ditemukan.', 404);
        }

        Uploader::deletePhysicalFile($fileRow['relative_path']);
        $stmtDel = $pdo->prepare('DELETE FROM registration_files WHERE id = ?');
        $stmtDel->execute([$fileId]);

        Response::jsonSuccess(['deleted_id' => $fileId], 'Dokumen berhasil dihapus.');
    }

    Response::jsonError('Method not allowed.', 405);
} catch (Throwable $e) {
    Response::jsonError($e->getMessage(), 400);
}
