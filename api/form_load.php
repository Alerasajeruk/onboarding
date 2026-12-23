<?php
/**
 * GET /api/form_load.php?token=...
 * Loads active form structure, saved draft answers, rooms, rates, and uploaded files.
 */

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/FormHelper.php';
require_once __DIR__ . '/../core/Settings.php';
require_once __DIR__ . '/../core/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::jsonError('Method not allowed.', 405);
}

$token = trim((string) ($_GET['token'] ?? ''));
if ($token === '') {
    Response::jsonError('Token registrasi tidak ditemukan.', 400);
}

try {
    $pdo = Database::getConnection();
    $portalSettings = Settings::getAll($pdo);

    // Live Admin Preview Mode (__preview__)
    if ($token === '__preview__') {
        if (!Auth::isLoggedIn()) {
            Response::jsonError('Preview hanya dapat diakses oleh Admin yang sedang login.', 403);
        }
        $sections = FormHelper::getActiveFormStructure($pdo, false);
        Response::jsonSuccess([
            'registration' => [
                'id'                  => 0,
                'token'               => '__preview__',
                'property_name'       => 'Villa Contoh Preview (Mode Simulasi Admin)',
                'client_name'         => 'Bapak/Ibu Pemilik Properti',
                'admin_note'          => 'Ini adalah mode preview langsung dari CMS. Perubahan tidak disimpan ke database.',
                'status'              => 'draft',
                'is_locked'           => false,
                'is_preview'          => true,
                'progress_percent'    => 35,
                'revision_note'       => null,
                'declarant_name'      => '',
                'declarant_date'      => date('Y-m-d'),
                'declarant_signature' => '',
                'submitted_at'        => null,
                'last_autosave_at'    => null,
            ],
            'settings' => $portalSettings,
            'sections' => $sections,
            'answers'  => new stdClass(),
            'rooms'    => [['uid' => 'room_preview1', 'room_name' => 'Deluxe Pool Villa']],
            'rates'    => new stdClass(),
            'files'    => new stdClass(),
        ]);
    }

    $reg = FormHelper::getRegistrationByToken($pdo, $token);

    if (!$reg) {
        Response::jsonError('Link registrasi tidak valid atau sudah dihapus.', 404);
    }

    // Track first opened & move status from 'invited' -> 'draft'
    $now = date('Y-m-d H:i:s');
    if (empty($reg['first_opened_at'])) {
        $newStatus = $reg['status'] === 'invited' ? 'draft' : $reg['status'];
        $stmtUpd = $pdo->prepare(
            'UPDATE registrations SET first_opened_at = ?, status = ?, updated_at = ? WHERE id = ?'
        );
        $stmtUpd->execute([$now, $newStatus, $now, (int) $reg['id']]);
        $reg['first_opened_at'] = $now;
        $reg['status'] = $newStatus;
    }

    $sections = FormHelper::getActiveFormStructure($pdo, false);
    $filesByField = FormHelper::getFilesForRegistration($pdo, (int) $reg['id']);

    $answers = !empty($reg['answers_json']) ? (json_decode($reg['answers_json'], true) ?: []) : [];
    $rooms   = !empty($reg['rooms_json']) ? (json_decode($reg['rooms_json'], true) ?: []) : [];
    $rates   = !empty($reg['rates_json']) ? (json_decode($reg['rates_json'], true) ?: []) : [];

    // Ensure at least 1 default room block on fresh form
    if (empty($rooms)) {
        $rooms = [[
            'uid' => 'room_' . bin2hex(random_bytes(4)),
            'room_name' => '',
        ]];
    }

    Response::jsonSuccess([
        'registration' => [
            'id'                  => (int) $reg['id'],
            'token'               => $reg['token'],
            'property_name'       => $reg['property_name'],
            'client_name'         => $reg['client_name'],
            'admin_note'          => $reg['admin_note'],
            'status'              => $reg['status'],
            'is_locked'           => (int) $reg['is_locked'] === 1,
            'progress_percent'    => (int) $reg['progress_percent'],
            'revision_note'       => $reg['revision_note'],
            'declarant_name'      => $reg['declarant_name'],
            'declarant_date'      => $reg['declarant_date'] ?: date('Y-m-d'),
            'declarant_signature' => $reg['declarant_signature'],
            'submitted_at'        => $reg['submitted_at'],
            'last_autosave_at'    => $reg['last_autosave_at'],
        ],
        'settings' => $portalSettings,
        'sections' => $sections,
        'answers'  => (object) $answers,
        'rooms'    => $rooms,
        'rates'    => (object) $rates,
        'files'    => (object) $filesByField,
    ]);
} catch (Throwable $e) {
    Response::jsonError('Gagal memuat data formulir: ' . $e->getMessage(), 500);
}
