<?php
/**
 * POST /api/form_autosave.php
 * Auto-saves draft answers, room repeater blocks, rate plans, and calculates progress.
 */

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/FormHelper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::jsonError('Method not allowed.', 405);
}

$input = Response::getJsonInput();
$token = trim((string) ($input['token'] ?? ''));

if ($token === '') {
    Response::jsonError('Token registrasi wajib disertakan.', 400);
}

try {
    $pdo = Database::getConnection();
    $reg = FormHelper::getRegistrationByToken($pdo, $token);

    if (!$reg) {
        Response::jsonError('Link registrasi tidak ditemukan.', 404);
    }
    if ((int) $reg['is_locked'] === 1) {
        Response::jsonError('Formulir sudah dikunci setelah dikirim dan tidak dapat diubah.', 423);
    }

    $answers = is_array($input['answers'] ?? null) ? $input['answers'] : [];
    $rooms   = is_array($input['rooms'] ?? null) ? array_values($input['rooms']) : [];
    $rates   = is_array($input['rates'] ?? null) ? $input['rates'] : [];

    $declarantName = isset($input['declarant_name']) ? trim((string) $input['declarant_name']) : $reg['declarant_name'];
    $declarantDate = isset($input['declarant_date']) && trim((string) $input['declarant_date']) !== ''
        ? trim((string) $input['declarant_date'])
        : $reg['declarant_date'];

    // Update property_name automatically if property_display_name is filled
    $propertyName = $reg['property_name'];
    if (!empty($answers['property_display_name']) && trim((string) $answers['property_display_name']) !== '') {
        $propertyName = mb_substr(trim((string) $answers['property_display_name']), 0, 180);
    }

    $sections = FormHelper::getActiveFormStructure($pdo, false);
    $filesByField = FormHelper::getFilesForRegistration($pdo, (int) $reg['id']);
    $progress = FormHelper::calculateProgress($sections, $answers, $rooms, $filesByField);

    $now = date('Y-m-d H:i:s');
    $newStatus = $reg['status'] === 'invited' ? 'draft' : $reg['status'];

    $stmt = $pdo->prepare(
        'UPDATE registrations
         SET property_name = ?, status = ?, progress_percent = ?,
             answers_json = ?, rooms_json = ?, rates_json = ?,
             declarant_name = ?, declarant_date = ?,
             last_autosave_at = ?, updated_at = ?
         WHERE id = ?'
    );
    $stmt->execute([
        $propertyName,
        $newStatus,
        $progress,
        json_encode($answers, JSON_UNESCAPED_UNICODE),
        json_encode($rooms, JSON_UNESCAPED_UNICODE),
        json_encode($rates, JSON_UNESCAPED_UNICODE),
        $declarantName,
        $declarantDate,
        $now,
        $now,
        (int) $reg['id'],
    ]);

    Response::jsonSuccess([
        'property_name'    => $propertyName,
        'status'           => $newStatus,
        'progress_percent' => $progress,
        'last_autosave_at' => $now,
    ], 'Draft tersimpan otomatis.');
} catch (Throwable $e) {
    Response::jsonError('Gagal menyimpan draft: ' . $e->getMessage(), 500);
}
