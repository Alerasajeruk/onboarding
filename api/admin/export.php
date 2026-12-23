<?php
/**
 * GET /api/admin/export.php
 * Exports single property submission (?id=...) or all properties (?all=1) to UTF-8 BOM CSV for Excel.
 */

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/FormHelper.php';

$admin = Auth::requireAdminPage('../admin/login.php');
Rbac::requirePermissionPage($admin, 'registrations.export', '../admin/index.php');

$pdo = Database::getConnection();
$id = (int) ($_GET['id'] ?? 0);

$formatValue = static function ($val): string {
    if (is_array($val)) {
        if (isset($val['available'])) {
            return trim(($val['available'] ?? '') . (!empty($val['note']) ? ' - ' . $val['note'] : ''));
        }
        if (isset($val['status'])) {
            return trim(($val['status'] ?? '') . (!empty($val['note']) ? ' - ' . $val['note'] : ''));
        }
        return implode(', ', $val);
    }
    return (string) ($val ?? '');
};

header('Content-Type: text/csv; charset=utf-8');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
// UTF-8 BOM for clean Excel compatibility
fwrite($out, "\xEF\xBB\xBF");

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM registrations WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $reg = $stmt->fetch();
    if (!$reg) {
        http_response_code(404);
        exit('Data tidak ditemukan.');
    }

    $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $reg['property_name']);
    header('Content-Disposition: attachment; filename="Property_Data_' . $slug . '.csv"');

    $sections = FormHelper::getActiveFormStructure($pdo, true);
    $answers  = json_decode($reg['answers_json'] ?? '{}', true) ?: [];
    $rooms    = json_decode($reg['rooms_json'] ?? '[]', true) ?: [];
    $rates    = json_decode($reg['rates_json'] ?? '{}', true) ?: [];
    $supChk   = json_decode($reg['supervisor_checklist_json'] ?? '{}', true) ?: [];

    fputcsv($out, ['Bagian', 'Pertanyaan / Kolom', 'Jawaban / Nilai']);
    fputcsv($out, ['INFO', 'Nama Properti', $reg['property_name']]);
    fputcsv($out, ['INFO', 'Status', $reg['status']]);
    fputcsv($out, ['INFO', 'Progres', $reg['progress_percent'] . '%']);
    fputcsv($out, ['INFO', 'Tanggal Submit', $reg['submitted_at'] ?? '-']);

    foreach ($sections as $sec) {
        if ($sec['section_type'] === 'room_repeater') {
            foreach ($rooms as $rIdx => $room) {
                $prefix = $sec['code'] . ' - Kamar #' . ($rIdx + 1);
                foreach ($sec['questions'] as $q) {
                    fputcsv($out, [$prefix, $q['label'], $formatValue($room[$q['field_key']] ?? '')]);
                }
            }
            continue;
        }

        if ($sec['section_type'] === 'rate_table') {
            foreach ($rooms as $rIdx => $room) {
                $uid = $room['uid'] ?? '';
                $rt = $rates[$uid] ?? [];
                $rName = $room['room_name'] ?: ('Kamar #' . ($rIdx + 1));
                fputcsv($out, [
                    $sec['code'] . ' - Harga Kamar',
                    $rName,
                    'Harga: ' . ($rt['base_price'] ?? '-') . ' | Sarapan: ' . ($rt['breakfast'] ?? '-') . ' | Unit Dijual: ' . ($rt['allotment'] ?? '-'),
                ]);
            }
        }

        $source = $sec['section_type'] === 'supervisor_only' ? $supChk : $answers;
        foreach ($sec['questions'] as $q) {
            fputcsv($out, [$sec['code'] . '. ' . $sec['title'], $q['label'], $formatValue($source[$q['field_key']] ?? '')]);
        }
    }

    fputcsv($out, ['J', 'Catatan Tambahan Pengisi', $answers['client_additional_notes'] ?? '']);
    fputcsv($out, ['J', 'Nama Pengisi & Tanggal', ($reg['declarant_name'] ?? '-') . ' (' . ($reg['declarant_date'] ?? '-') . ')']);
    fputcsv($out, ['J', 'Nama Pemeriksa & Tanggal', ($reg['supervisor_name'] ?? '-') . ' (' . ($reg['supervisor_date'] ?? '-') . ')']);

    fclose($out);
    exit;
}

// Export all properties summary
header('Content-Disposition: attachment; filename="All_Property_Registrations_' . date('Ymd') . '.csv"');
$rows = $pdo->query('SELECT * FROM registrations ORDER BY created_at DESC')->fetchAll();

fputcsv($out, [
    'ID', 'Nama Properti', 'Nama PIC/Pemilik', 'WhatsApp', 'Email',
    'Status', 'Progres (%)', 'Jenis Akomodasi', 'Kota/Kabupaten', 'Provinsi',
    'Total Unit', 'Link Foto Google Drive', 'Tanggal Dibuat', 'Tanggal Submit', 'Tanggal Verifikasi',
]);

foreach ($rows as $r) {
    $ans = json_decode($r['answers_json'] ?? '{}', true) ?: [];
    fputcsv($out, [
        $r['id'],
        $r['property_name'],
        $r['client_name'] ?? ($ans['owner_full_name'] ?? ''),
        $r['client_whatsapp'] ?? ($ans['owner_whatsapp'] ?? ''),
        $r['client_email'] ?? ($ans['owner_email'] ?? ''),
        $r['status'],
        $r['progress_percent'],
        $ans['accommodation_type'] ?? '',
        $ans['property_city'] ?? '',
        $ans['property_province'] ?? '',
        $ans['total_units_rooms'] ?? '',
        $ans['photo_gdrive_link'] ?? '',
        $r['created_at'],
        $r['submitted_at'] ?? '',
        $r['verified_at'] ?? '',
    ]);
}

fclose($out);
exit;
