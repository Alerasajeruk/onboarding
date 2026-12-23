<?php
/**
 * POST /api/form_submit.php
 * Validates required fields, saves declarant e-signature, and locks registration.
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
        Response::jsonError('Formulir ini sudah dikirim sebelumnya.', 423);
    }

    $answers = is_array($input['answers'] ?? null) ? $input['answers'] : [];
    $rooms   = is_array($input['rooms'] ?? null) ? array_values($input['rooms']) : [];
    $rates   = is_array($input['rates'] ?? null) ? $input['rates'] : [];

    $declarantName      = trim((string) ($input['declarant_name'] ?? ''));
    $declarantDate      = trim((string) ($input['declarant_date'] ?? date('Y-m-d')));
    $declarantSignature = trim((string) ($input['declarant_signature'] ?? ''));

    $sections     = FormHelper::getActiveFormStructure($pdo, false);
    $filesByField = FormHelper::getFilesForRegistration($pdo, (int) $reg['id']);

    $errors = FormHelper::validateForSubmit(
        $sections,
        $answers,
        $rooms,
        $filesByField,
        $declarantName,
        $declarantSignature
    );

    if (!empty($errors)) {
        Response::jsonError(
            'Terdapat ' . count($errors) . ' kolom wajib yang belum dilengkapi.',
            422,
            $errors
        );
    }

    $propertyName = $reg['property_name'];
    if (!empty($answers['property_display_name']) && trim((string) $answers['property_display_name']) !== '') {
        $propertyName = mb_substr(trim((string) $answers['property_display_name']), 0, 180);
    }

    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare(
        'UPDATE registrations
         SET property_name = ?, status = ?, is_locked = 1, progress_percent = 100,
             answers_json = ?, rooms_json = ?, rates_json = ?,
             declarant_name = ?, declarant_date = ?, declarant_signature = ?,
             submitted_at = ?, last_autosave_at = ?, updated_at = ?
         WHERE id = ?'
    );
    $stmt->execute([
        $propertyName,
        'submitted',
        json_encode($answers, JSON_UNESCAPED_UNICODE),
        json_encode($rooms, JSON_UNESCAPED_UNICODE),
        json_encode($rates, JSON_UNESCAPED_UNICODE),
        $declarantName,
        $declarantDate,
        $declarantSignature,
        $now,
        $now,
        $now,
        (int) $reg['id'],
    ]);

    Response::jsonSuccess([
        'status'       => 'submitted',
        'is_locked'    => true,
        'submitted_at' => $now,
    ], 'Formulir registrasi properti berhasil dikirim!');
} catch (Throwable $e) {
    Response::jsonError('Gagal mengirim formulir: ' . $e->getMessage(), 500);
}
