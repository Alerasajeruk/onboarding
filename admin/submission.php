<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/FormHelper.php';

if (!Database::isInstalled()) {
    header('Location: ../install.php');
    exit;
}

$admin = Auth::requireAdminPage('login.php');
Rbac::requirePermissionPage($admin, 'registrations.view', 'index.php');
$csrfToken = Auth::getCsrfToken();
$baseUrl = Database::getBaseUrl();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$pdo = Database::getConnection();
$stmt = $pdo->prepare('SELECT * FROM registrations WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$reg = $stmt->fetch();

if (!$reg) {
    header('Location: index.php');
    exit;
}

$sections     = FormHelper::getActiveFormStructure($pdo, true);
$filesByField = FormHelper::getFilesForRegistration($pdo, (int) $reg['id']);
$answers      = json_decode($reg['answers_json'] ?? '{}', true) ?: [];
$rooms        = json_decode($reg['rooms_json'] ?? '[]', true) ?: [];
$rates        = json_decode($reg['rates_json'] ?? '{}', true) ?: [];
$supChecklist = json_decode($reg['supervisor_checklist_json'] ?? '{}', true) ?: [];

$supervisorSec = null;
$clientSections = [];
foreach ($sections as $sec) {
    if ($sec['section_type'] === 'supervisor_only') {
        $supervisorSec = $sec;
    } else {
        $clientSections[] = $sec;
    }
}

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Properti: <?= htmlspecialchars($reg['property_name']) ?> — Admin CMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(Database::assetUrl('assets/css/app.css')) ?>">
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.2.0/dist/signature_pad.umd.min.js"></script>
    <script>
        function submissionViewerApp() {
            return {
                toast: '',
                supName: <?= json_encode($reg['supervisor_name'] ?: $admin['full_name']) ?>,
                supDate: <?= json_encode($reg['supervisor_date'] ?: date('Y-m-d')) ?>,
                supSig: <?= json_encode($reg['supervisor_signature'] ?: '') ?>,
                checklist: <?= json_encode((object) $supChecklist) ?>,
                revisionNote: <?= json_encode($reg['revision_note'] ?: '') ?>,
                saving: false,
                sigPad: null,
                init() {
                    const canvas = document.getElementById('sup-sig-canvas');
                    if (canvas && window.SignaturePad) {
                        const ratio = Math.max(window.devicePixelRatio || 1, 1);
                        canvas.width = canvas.offsetWidth * ratio;
                        canvas.height = canvas.offsetHeight * ratio;
                        canvas.getContext('2d').scale(ratio, ratio);
                        this.sigPad = new window.SignaturePad(canvas, {
                            backgroundColor: 'rgba(255,255,255,0)',
                            penColor: '#0f172a'
                        });
                        if (this.supSig && this.supSig.startsWith('data:image/')) {
                            this.sigPad.fromDataURL(this.supSig);
                        }
                        this.sigPad.addEventListener('endStroke', () => {
                            this.supSig = this.sigPad.toDataURL('image/png');
                        });
                    }
                },
                clearSig() {
                    if (this.sigPad) {
                        this.sigPad.clear();
                        this.supSig = '';
                    }
                },
                copyText(val) {
                    if (!val || val === '-') return;
                    navigator.clipboard.writeText(val).then(() => {
                        this.toast = 'Disalin: ' + val.slice(0, 35);
                        setTimeout(() => this.toast = '', 2000);
                    });
                },
                async submitVerification(action) {
                    if (this.saving) return;
                    if (this.sigPad && !this.sigPad.isEmpty()) {
                        this.supSig = this.sigPad.toDataURL('image/png');
                    }
                    this.saving = true;
                    try {
                        const res = await fetch(<?= json_encode($baseUrl . '/api/admin/verification.php') ?>, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-Token': <?= json_encode($csrfToken) ?>
                            },
                            body: JSON.stringify({
                                id: <?= (int) $reg['id'] ?>,
                                action,
                                supervisor_name: this.supName,
                                supervisor_date: this.supDate,
                                supervisor_signature: this.supSig,
                                checklist: this.checklist,
                                revision_note: this.revisionNote
                            })
                        });
                        const json = await res.json();
                        if (!res.ok || !json.success) {
                            alert(json.message || 'Gagal menyimpan verifikasi.');
                            return;
                        }
                        alert(json.message);
                        window.location.reload();
                    } finally {
                        this.saving = false;
                    }
                }
            };
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen" x-data="submissionViewerApp()" x-init="init()">

    <!-- Header -->
    <header class="sticky top-0 z-30 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="index.php" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                    ← Kembali
                </a>
                <div>
                    <div class="font-bold text-slate-900 text-sm"><?= htmlspecialchars($reg['property_name']) ?></div>
                    <div class="text-[11px] text-slate-500">Status: <strong class="uppercase"><?= htmlspecialchars($reg['status']) ?></strong> · Progres <?= (int) $reg['progress_percent'] ?>%</div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="<?= htmlspecialchars($baseUrl . '/r/' . $reg['token']) ?>" target="_blank"
                   class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                    Buka Form ↗
                </a>
                <a href="<?= htmlspecialchars($baseUrl) ?>/api/admin/export.php?id=<?= (int) $reg['id'] ?>"
                   class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold">
                    ⬇ Export Excel/CSV
                </a>
                <a href="print.php?id=<?= (int) $reg['id'] ?>" target="_blank"
                   class="px-4 py-2 rounded-xl bg-[#003580] hover:bg-blue-900 text-white text-xs font-semibold">
                    🖨 Cetak / Save PDF
                </a>
            </div>
        </div>
    </header>

    <div x-show="toast" x-cloak class="fixed bottom-5 right-5 z-50 bg-slate-900 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-lg" x-text="toast"></div>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- LEFT 8 COLS: Client Answers A - I + Declarant -->
        <div class="lg:col-span-8 space-y-6">
            <?php foreach ($clientSections as $sec): ?>
                <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center gap-3">
                        <span class="w-8 h-8 rounded-lg bg-[#003580] text-white font-bold text-xs flex items-center justify-center"><?= htmlspecialchars($sec['code']) ?></span>
                        <h2 class="font-bold text-slate-900 text-sm"><?= htmlspecialchars($sec['title']) ?></h2>
                    </div>

                    <div class="p-6">
                        <?php if ($sec['section_type'] === 'room_repeater'): ?>
                            <?php if (empty($rooms)): ?>
                                <p class="text-xs text-slate-400">Belum ada tipe kamar yang diisi.</p>
                            <?php else: ?>
                                <div class="space-y-4">
                                    <?php foreach ($rooms as $rIdx => $room): ?>
                                        <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/40">
                                            <div class="font-bold text-xs text-[#003580] mb-3 pb-2 border-b border-slate-200">
                                                Tipe Kamar #<?= $rIdx + 1 ?> <?= !empty($room['room_name']) ? '— ' . htmlspecialchars($room['room_name']) : '' ?>
                                            </div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                                <?php foreach ($sec['questions'] as $q): ?>
                                                    <?php $val = $formatAnswer($room[$q['field_key']] ?? ''); ?>
                                                    <div>
                                                        <div class="text-slate-500 text-[11px]"><?= htmlspecialchars($q['label']) ?></div>
                                                        <div class="font-semibold text-slate-800 mt-0.5 flex items-center justify-between gap-2">
                                                            <span><?= htmlspecialchars($val) ?></span>
                                                            <?php if ($val !== '-'): ?>
                                                                <button type="button" @click="copyText(<?= htmlspecialchars(json_encode($val)) ?>)" class="text-[10px] text-blue-600 hover:underline cursor-pointer">Copy</button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($sec['section_type'] === 'rate_table' && !empty($rooms)): ?>
                                <div class="mb-5 rounded-xl border border-slate-200 overflow-hidden">
                                    <table class="w-full text-left text-xs">
                                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500">
                                            <tr>
                                                <th class="px-4 py-2.5">Tipe Kamar</th>
                                                <th class="px-4 py-2.5">Harga Dasar / Malam</th>
                                                <th class="px-4 py-2.5">Sarapan</th>
                                                <th class="px-4 py-2.5">Unit Dijual</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <?php foreach ($rooms as $rIdx => $room): ?>
                                                <?php
                                                $uid = $room['uid'] ?? '';
                                                $rt = $rates[$uid] ?? [];
                                                $price = !empty($rt['base_price']) ? number_format((float) $rt['base_price'], 0, ',', '.') : '-';
                                                ?>
                                                <tr>
                                                    <td class="px-4 py-2.5 font-semibold"><?= htmlspecialchars($room['room_name'] ?: 'Kamar #' . ($rIdx + 1)) ?></td>
                                                    <td class="px-4 py-2.5 font-bold text-[#003580]"><?= htmlspecialchars(($answers['main_currency'] ?? 'IDR') . ' ' . $price) ?></td>
                                                    <td class="px-4 py-2.5"><?= htmlspecialchars($rt['breakfast'] ?? '-') ?></td>
                                                    <td class="px-4 py-2.5"><?= htmlspecialchars($rt['allotment'] ?? '-') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                                <?php foreach ($sec['questions'] as $q): ?>
                                    <?php
                                    $key = $q['field_key'];
                                    $rawVal = $answers[$key] ?? '';
                                    $val = $formatAnswer($rawVal);
                                    $docFiles = $filesByField[$key] ?? [];
                                    ?>
                                    <div class="<?= (int) $q['column_span'] >= 12 ? 'sm:col-span-2' : '' ?> pb-2 border-b border-slate-100">
                                        <div class="text-slate-500 text-[11px]"><?= htmlspecialchars($q['label']) ?></div>
                                        <div class="font-semibold text-slate-900 mt-0.5 flex items-start justify-between gap-2">
                                            <?php if ($q['field_type'] === 'url' && $val !== '-'): ?>
                                                <a href="<?= htmlspecialchars($val) ?>" target="_blank" class="text-blue-600 hover:underline break-all"><?= htmlspecialchars($val) ?></a>
                                            <?php else: ?>
                                                <span class="whitespace-pre-line break-words"><?= htmlspecialchars($val) ?></span>
                                            <?php endif; ?>
                                            <?php if ($val !== '-'): ?>
                                                <button type="button" @click="copyText(<?= htmlspecialchars(json_encode($val)) ?>)" class="text-[10px] text-blue-600 hover:underline shrink-0 cursor-pointer">Copy</button>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($docFiles)): ?>
                                            <div class="mt-1.5 space-y-1">
                                                <?php foreach ($docFiles as $df): ?>
                                                    <a href="<?= htmlspecialchars($baseUrl . '/' . $df['relative_path']) ?>" target="_blank"
                                                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-semibold hover:bg-emerald-100">
                                                        📄 <?= htmlspecialchars($df['original_name']) ?>
                                                    </a>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endforeach; ?>

            <!-- Declarant Statement & Signature -->
            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-3 text-xs">
                <h2 class="font-bold text-slate-900 text-sm">Catatan Tambahan &amp; Tanda Tangan Pengisi</h2>
                <div>
                    <div class="text-slate-500">Catatan Tambahan:</div>
                    <div class="font-medium text-slate-800 mt-0.5 whitespace-pre-line"><?= htmlspecialchars($answers['client_additional_notes'] ?? '-') ?></div>
                </div>
                <div class="grid grid-cols-2 gap-4 pt-2">
                    <div>
                        <div class="text-slate-500">Nama Pengisi:</div>
                        <div class="font-bold text-slate-900"><?= htmlspecialchars($reg['declarant_name'] ?: '-') ?></div>
                    </div>
                    <div>
                        <div class="text-slate-500">Tanggal Pengisian:</div>
                        <div class="font-bold text-slate-900"><?= htmlspecialchars($reg['declarant_date'] ?: '-') ?></div>
                    </div>
                </div>
                <?php if (!empty($reg['declarant_signature'])): ?>
                    <div class="pt-2">
                        <div class="text-slate-500 mb-1">Tanda Tangan Digital Pengisi:</div>
                        <img src="<?= htmlspecialchars($reg['declarant_signature']) ?>" alt="Tanda Tangan Pengisi" class="h-24 border border-slate-200 rounded-xl bg-slate-50 p-2">
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <!-- RIGHT 4 COLS: Supervisor Internal Verification (Section J) -->
        <aside class="lg:col-span-4 sticky top-24">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 bg-[#003580] text-white">
                    <div class="text-[11px] uppercase tracking-wider text-blue-200 font-semibold">Bagian J — Internal</div>
                    <h2 class="font-bold text-base">Verifikasi Supervisor</h2>
                </div>

                <div class="p-5 space-y-4 text-xs">
                    <?php if ($supervisorSec): ?>
                        <?php foreach ($supervisorSec['questions'] as $sq): ?>
                            <?php $sKey = $sq['field_key']; ?>
                            <?php if ($sq['field_type'] === 'radio_cards'): ?>
                                <div class="flex items-center justify-between gap-2 py-1.5 border-b border-slate-100">
                                    <span class="font-medium text-slate-700"><?= htmlspecialchars($sq['label']) ?></span>
                                    <div class="inline-flex rounded-lg border border-slate-200 overflow-hidden shrink-0">
                                        <button type="button" @click="checklist['<?= $sKey ?>'] = 'Lengkap'"
                                                class="px-2.5 py-1 text-[11px] font-bold cursor-pointer"
                                                :class="checklist['<?= $sKey ?>'] === 'Lengkap' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-500'">Lengkap</button>
                                        <button type="button" @click="checklist['<?= $sKey ?>'] = 'Belum'"
                                                class="px-2.5 py-1 text-[11px] font-bold border-l border-slate-200 cursor-pointer"
                                                :class="checklist['<?= $sKey ?>'] === 'Belum' ? 'bg-rose-600 text-white' : 'bg-white text-slate-500'">Belum</button>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1"><?= htmlspecialchars($sq['label']) ?></label>
                                    <textarea rows="2" class="form-input text-xs" x-model="checklist['<?= $sKey ?>']"></textarea>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <div class="grid grid-cols-2 gap-3 pt-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nama Pemeriksa</label>
                            <input type="text" class="form-input text-xs" x-model="supName">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Tanggal Periksa</label>
                            <input type="date" class="form-input text-xs" x-model="supDate">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="font-semibold text-slate-700">Tanda Tangan Pemeriksa</label>
                            <button type="button" @click="clearSig()" class="text-rose-600 hover:underline font-semibold cursor-pointer">Ulangi</button>
                        </div>
                        <div class="rounded-xl border border-slate-300 bg-white overflow-hidden">
                            <canvas id="sup-sig-canvas" class="w-full h-32 signature-canvas"></canvas>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Catatan Revisi (jika dikembalikan ke klien)</label>
                        <textarea rows="2" class="form-input text-xs" x-model="revisionNote" placeholder="Opsional: jelaskan bagian yang perlu diperbaiki klien..."></textarea>
                    </div>

                    <?php if (Rbac::hasPermission($admin, 'registrations.verify')): ?>
                        <div class="space-y-2 pt-2">
                            <button type="button" @click="submitVerification('verify')" :disabled="saving"
                                    class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition cursor-pointer">
                                ✓ Tandai Terverifikasi (Verified)
                            </button>
                            <button type="button" @click="submitVerification('revision')" :disabled="saving"
                                    class="w-full py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 font-bold text-xs transition cursor-pointer">
                                ↺ Buka Kunci &amp; Minta Revisi Klien
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="p-3 rounded-xl bg-slate-100 text-slate-600 text-[11px] font-medium text-center">
                            Role Anda hanya memiliki akses lihat (tanpa izin verifikasi).
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </aside>

    </main>
</body>
</html>
