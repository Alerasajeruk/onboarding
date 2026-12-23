<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/FormHelper.php';

if (!Database::isInstalled()) {
    header('Location: ../install.php');
    exit;
}

Auth::requireAdminPage('login.php');
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    exit('ID tidak valid.');
}

$pdo = Database::getConnection();
$stmt = $pdo->prepare('SELECT * FROM registrations WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$reg = $stmt->fetch();
if (!$reg) {
    exit('Data registrasi tidak ditemukan.');
}

$sections     = FormHelper::getActiveFormStructure($pdo, true);
$filesByField = FormHelper::getFilesForRegistration($pdo, (int) $reg['id']);
$answers      = json_decode($reg['answers_json'] ?? '{}', true) ?: [];
$rooms        = json_decode($reg['rooms_json'] ?? '[]', true) ?: [];
$rates        = json_decode($reg['rates_json'] ?? '{}', true) ?: [];
$supChecklist = json_decode($reg['supervisor_checklist_json'] ?? '{}', true) ?: [];

$formatAnswer = static function ($val): string {
    if (is_array($val)) {
        if (isset($val['available'])) {
            return trim(($val['available'] ?: '-') . (!empty($val['note']) ? ' — ' . $val['note'] : ''));
        }
        if (isset($val['status'])) {
            return trim(($val['status'] ?: '-') . (!empty($val['note']) ? ' — ' . $val['note'] : ''));
        }
        return count($val) > 0 ? implode(', ', $val) : '-';
    }
    $str = trim((string) ($val ?? ''));
    return $str !== '' ? $str : '-';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Print Dossier — <?= htmlspecialchars($reg['property_name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page { size: A4; margin: 14mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="bg-white p-4 sm:p-8 max-w-4xl mx-auto">

    <div class="no-print mb-6 flex items-center justify-between bg-slate-100 px-4 py-3 rounded-xl border border-slate-200">
        <span class="text-xs text-slate-600">Gunakan <strong>Save as PDF</strong> pada dialog print browser untuk menyimpan sebagai file PDF.</span>
        <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-[#003580] text-white text-xs font-bold cursor-pointer">
            🖨 Print / Save as PDF
        </button>
    </div>

    <div class="border-b-2 border-[#003580] pb-4 mb-6 flex items-start justify-between">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-[#003580]">BOOKING.COM PROPERTY DATA REQUIREMENT</div>
            <h1 class="text-xl font-bold mt-1"><?= htmlspecialchars($reg['property_name']) ?></h1>
            <div class="text-xs text-slate-500 mt-0.5">
                Status: <?= strtoupper(htmlspecialchars($reg['status'])) ?> | Token: <?= htmlspecialchars($reg['token']) ?>
            </div>
        </div>
        <div class="text-right text-xs text-slate-500">
            <div>Dicetak: <?= date('d M Y H:i') ?></div>
            <?php if (!empty($reg['submitted_at'])): ?>
                <div>Disubmit: <?= htmlspecialchars($reg['submitted_at']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <?php foreach ($sections as $sec): ?>
        <div class="mb-6 break-inside-avoid">
            <h2 class="bg-slate-100 border-l-4 border-[#003580] px-3 py-1.5 font-bold text-sm mb-2">
                <?= htmlspecialchars($sec['code'] . '. ' . $sec['title']) ?>
            </h2>

            <?php if ($sec['section_type'] === 'room_repeater'): ?>
                <?php foreach ($rooms as $rIdx => $room): ?>
                    <div class="mb-3 border border-slate-300 rounded p-3">
                        <div class="font-bold text-xs mb-1.5">Tipe Kamar / Unit #<?= $rIdx + 1 ?></div>
                        <table class="w-full text-xs border-collapse">
                            <?php foreach ($sec['questions'] as $q): ?>
                                <tr class="border-t border-slate-200">
                                    <td class="py-1 pr-3 text-slate-600 w-5/12"><?= htmlspecialchars($q['label']) ?></td>
                                    <td class="py-1 font-medium"><?= htmlspecialchars($formatAnswer($room[$q['field_key']] ?? '')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <?php if ($sec['section_type'] === 'rate_table' && !empty($rooms)): ?>
                    <table class="w-full text-xs border border-slate-300 mb-3">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="border border-slate-300 px-2 py-1 text-left">Tipe Kamar</th>
                                <th class="border border-slate-300 px-2 py-1 text-left">Harga Dasar</th>
                                <th class="border border-slate-300 px-2 py-1 text-left">Sarapan</th>
                                <th class="border border-slate-300 px-2 py-1 text-left">Unit Dijual</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $rIdx => $room): ?>
                                <?php $rt = $rates[$room['uid'] ?? ''] ?? []; ?>
                                <tr>
                                    <td class="border border-slate-300 px-2 py-1"><?= htmlspecialchars($room['room_name'] ?: 'Kamar #' . ($rIdx + 1)) ?></td>
                                    <td class="border border-slate-300 px-2 py-1"><?= htmlspecialchars(($answers['main_currency'] ?? 'IDR') . ' ' . (!empty($rt['base_price']) ? number_format((float) $rt['base_price'], 0, ',', '.') : '-')) ?></td>
                                    <td class="border border-slate-300 px-2 py-1"><?= htmlspecialchars($rt['breakfast'] ?? '-') ?></td>
                                    <td class="border border-slate-300 px-2 py-1"><?= htmlspecialchars($rt['allotment'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <?php $src = $sec['section_type'] === 'supervisor_only' ? $supChecklist : $answers; ?>
                <table class="w-full text-xs border-collapse">
                    <?php foreach ($sec['questions'] as $q): ?>
                        <?php $docList = $filesByField[$q['field_key']] ?? []; ?>
                        <tr class="border-b border-slate-200">
                            <td class="py-1.5 pr-3 text-slate-600 w-5/12 align-top"><?= htmlspecialchars($q['label']) ?></td>
                            <td class="py-1.5 font-medium align-top">
                                <?= nl2br(htmlspecialchars($formatAnswer($src[$q['field_key']] ?? ''))) ?>
                                <?php if (!empty($docList)): ?>
                                    <div class="text-[10px] text-emerald-700 mt-0.5">
                                        File terlampir: <?= htmlspecialchars(implode(', ', array_column($docList, 'original_name'))) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <!-- Pernyataan & Tanda Tangan -->
    <div class="mt-8 border border-slate-300 rounded p-4 break-inside-avoid">
        <div class="text-xs font-bold mb-1">PERNYATAAN</div>
        <p class="text-[11px] text-slate-700 mb-4">
            Saya menyatakan bahwa informasi yang diisi dalam formulir ini benar sesuai kondisi dan dokumen yang tersedia. Saya memahami bahwa Booking.com dapat meminta informasi atau dokumen tambahan untuk verifikasi dan aktivasi properti.
        </p>
        <div class="grid grid-cols-2 gap-8 text-xs">
            <div>
                <div class="font-bold mb-1">Pengisi Formulir</div>
                <?php if (!empty($reg['declarant_signature'])): ?>
                    <img src="<?= htmlspecialchars($reg['declarant_signature']) ?>" class="h-20 mb-1">
                <?php else: ?>
                    <div class="h-20 border-b border-dashed border-slate-300 mb-1"></div>
                <?php endif; ?>
                <div>Nama: <strong><?= htmlspecialchars($reg['declarant_name'] ?: '-') ?></strong></div>
                <div>Tanggal: <?= htmlspecialchars($reg['declarant_date'] ?: '-') ?></div>
            </div>
            <div>
                <div class="font-bold mb-1">Pemeriksa / Supervisor</div>
                <?php if (!empty($reg['supervisor_signature'])): ?>
                    <img src="<?= htmlspecialchars($reg['supervisor_signature']) ?>" class="h-20 mb-1">
                <?php else: ?>
                    <div class="h-20 border-b border-dashed border-slate-300 mb-1"></div>
                <?php endif; ?>
                <div>Nama: <strong><?= htmlspecialchars($reg['supervisor_name'] ?: '-') ?></strong></div>
                <div>Tanggal: <?= htmlspecialchars($reg['supervisor_date'] ?: '-') ?></div>
            </div>
        </div>
    </div>

</body>
</html>
