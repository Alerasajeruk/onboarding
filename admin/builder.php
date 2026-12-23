<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';

if (!Database::isInstalled()) {
    header('Location: ../install.php');
    exit;
}

$admin = Auth::requireAdminPage('login.php');
Rbac::requirePermissionPage($admin, 'builder.manage', 'index.php');
$csrfToken = Auth::getCsrfToken();
$baseUrl = Database::getBaseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CMS Pertanyaan Form — Admin CMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(Database::assetUrl('assets/css/app.css')) ?>">
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <script>
        window.CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
        window.ADMIN_API = <?= json_encode($baseUrl . '/api/admin') ?>;
    </script>
    <script src="<?= htmlspecialchars(Database::assetUrl('assets/js/admin-app.js')) ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen" x-data="adminBuilderApp()" x-init="init()">

    <!-- Admin Top Navigation -->
    <header class="sticky top-0 z-30 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <a href="index.php" class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-[#003580] text-white font-bold flex items-center justify-center text-sm shadow-sm">PR</div>
                    <div class="hidden sm:block">
                        <div class="font-bold text-slate-900 text-sm leading-tight">Property Reg CMS</div>
                        <div class="text-[11px] text-slate-500">Admin Panel</div>
                    </div>
                </a>
                <nav class="flex items-center gap-1">
                    <a href="index.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">
                        Daftar Properti
                    </a>
                    <a href="builder.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-blue-50 text-[#003580]">
                        CMS Pertanyaan
                    </a>
                    <?php if (Rbac::hasPermission($admin, 'users.manage')): ?>
                        <a href="users.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">
                            User &amp; Role
                        </a>
                    <?php endif; ?>
                    <a href="settings.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">
                        Branding &amp; Akun
                    </a>
                </nav>
            </div>

            <div class="flex items-center gap-3">
                <a href="<?= htmlspecialchars($baseUrl) ?>/form.php?token=__preview__" target="_blank"
                   class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition">
                    👁 Preview Form Live ↗
                </a>
                <span class="hidden md:inline text-xs text-slate-500">Halo, <strong class="text-slate-800"><?= htmlspecialchars($admin['full_name']) ?></strong></span>
                <button type="button" onclick="adminLogout()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-rose-50 hover:text-rose-700 text-slate-700 text-xs font-semibold transition cursor-pointer">
                    Logout
                </button>
            </div>
        </div>
    </header>

    <!-- Toast -->
    <div x-show="toastMsg" x-cloak x-transition
         class="fixed bottom-5 right-5 z-50 bg-slate-900 text-white text-xs font-semibold px-4 py-3 rounded-xl shadow-lg">
        <span x-text="toastMsg"></span>
    </div>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">CMS Pengelola Pertanyaan &amp; Section</h1>
            <p class="text-xs text-slate-500 mt-1">Tambah, edit, nonaktifkan, hapus, atau geser urutan (Drag &amp; Drop) pertanyaan form. Perubahan langsung aktif pada form klien.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- LEFT PANEL: Sections -->
            <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Daftar Section</span>
                    <button type="button" @click="openAddSection()"
                            class="px-3 py-1.5 rounded-lg bg-[#003580] hover:bg-blue-900 text-white text-xs font-semibold cursor-pointer">
                        + Section
                    </button>
                </div>

                <div class="divide-y divide-slate-100">
                    <template x-for="sec in sections" :key="sec.id">
                        <div @click="selectSection(sec)"
                             class="px-4 py-3.5 flex items-center justify-between gap-2 cursor-pointer transition"
                             :class="selectedSection?.id === sec.id ? 'bg-blue-50/80 border-l-4 border-[#003580]' : 'hover:bg-slate-50'">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-200 text-slate-700" x-text="sec.code"></span>
                                    <span class="text-xs font-bold text-slate-900 truncate" x-text="sec.title"></span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-2">
                                    <span x-text="sec.question_count + ' pertanyaan'"></span>
                                    <span x-show="!sec.is_active" class="text-rose-600 font-semibold">(Nonaktif)</span>
                                </div>
                            </div>
                            <button type="button" @click.stop="openEditSection(sec)"
                                    class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-semibold text-slate-600 shrink-0 cursor-pointer">
                                Edit
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            <!-- RIGHT PANEL: Questions in Selected Section -->
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Pertanyaan pada Section</div>
                        <h2 class="text-base font-bold text-slate-900" x-text="selectedSection ? (selectedSection.code + '. ' + selectedSection.title) : 'Pilih Section'"></h2>
                    </div>
                    <button type="button" x-show="selectedSection" @click="openAddQuestion()"
                            class="px-4 py-2 rounded-xl bg-[#003580] hover:bg-blue-900 text-white text-xs font-semibold shadow-sm cursor-pointer shrink-0">
                        + Tambah Pertanyaan
                    </button>
                </div>

                <div x-show="selectedSection?.section_type === 'supervisor_only'" x-cloak
                     class="mx-5 mt-4 px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                    <strong>Info:</strong> Section ini bertipe <code>supervisor_only</code> (khusus Panel Verifikasi Internal Admin), sehingga tidak ditampilkan di form pengisian properti klien. Untuk menambah pertanyaan yang tampil di form klien, pilih Section A–I atau buat Section baru.
                </div>

                <div id="questions-sortable-list" class="divide-y divide-slate-100">
                    <template x-if="questions.length === 0">
                        <div class="p-10 text-center text-xs text-slate-400">Belum ada pertanyaan pada section ini.</div>
                    </template>
                    <template x-for="q in questions" :key="q.id">
                        <div :data-qid="q.id" class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition"
                             :class="!q.is_active ? 'opacity-60 bg-slate-50' : ''">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="drag-handle cursor-grab active:cursor-grabbing text-slate-400 hover:text-slate-700 select-none text-base px-1" title="Geser untuk ubah urutan">⋮⋮</span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-900 flex items-center gap-2 flex-wrap">
                                        <span x-text="q.label"></span>
                                        <span x-show="q.is_required" class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-600 text-[10px] font-bold">Wajib</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-medium" x-text="q.field_type"></span>
                                        <span x-show="q.group_label" x-text="'Grup: ' + q.group_label"></span>
                                        <span class="text-slate-400" x-text="'key: ' + q.field_key"></span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" @click="toggleQuestionFlag(q, 'is_required')"
                                        class="px-2 py-1 rounded-lg text-[11px] font-semibold border cursor-pointer"
                                        :class="q.is_required ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-white text-slate-500 border-slate-200'"
                                        title="Toggle Wajib Diisi">
                                    Wajib
                                </button>
                                <button type="button" @click="toggleQuestionFlag(q, 'is_active')"
                                        class="px-2 py-1 rounded-lg text-[11px] font-semibold border cursor-pointer"
                                        :class="q.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200'"
                                        x-text="q.is_active ? 'Aktif' : 'Nonaktif'">
                                </button>
                                <button type="button" @click="openEditQuestion(q)"
                                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" @click="deleteQuestion(q)"
                                        class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </main>

    <!-- MODAL: Section Editor -->
    <div x-show="showSectionModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm" x-text="editingSectionId ? 'Edit Section' : 'Tambah Section Baru'"></h3>
                <button type="button" @click="showSectionModal = false" class="text-slate-400 font-bold cursor-pointer">✕</button>
            </div>
            <form @submit.prevent="saveSection()" class="p-6 space-y-4">
                <div class="grid grid-cols-4 gap-3">
                    <div class="col-span-1">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode *</label>
                        <input type="text" x-model="secForm.code" required maxlength="10" placeholder="K" class="form-input">
                    </div>
                    <div class="col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Section *</label>
                        <input type="text" x-model="secForm.title" required placeholder="Contoh: Informasi Tambahan" class="form-input">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi / Instruksi</label>
                    <textarea rows="2" x-model="secForm.description" class="form-input"></textarea>
                </div>
                <div class="flex items-center justify-between" x-show="editingSectionId">
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="secForm.is_active" class="w-4 h-4 rounded">
                        <span>Section Aktif (Tampil di Form)</span>
                    </label>
                    <button type="button" @click="deleteSection(selectedSection); showSectionModal = false"
                            class="text-xs text-rose-600 hover:underline font-semibold cursor-pointer">Hapus Section</button>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showSectionModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" :disabled="savingSection" class="px-5 py-2 rounded-xl bg-[#003580] text-white text-xs font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: Question Editor -->
    <div x-show="showQuestionModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-xl overflow-hidden my-8">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm" x-text="editingQuestionId ? 'Edit Pertanyaan' : 'Tambah Pertanyaan Baru'"></h3>
                <button type="button" @click="showQuestionModal = false" class="text-slate-400 font-bold cursor-pointer">✕</button>
            </div>
            <form @submit.prevent="saveQuestion()" class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Label Pertanyaan <span class="text-rose-600">*</span></label>
                    <input type="text" x-model="qForm.label" required placeholder="Contoh: Link Instagram Properti" class="form-input">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Input</label>
                        <select x-model="qForm.field_type" class="form-input">
                            <template x-for="ft in fieldTypes" :key="ft.value">
                                <option :value="ft.value" x-text="ft.label"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Lebar Kolom (Grid 12)</label>
                        <select x-model.number="qForm.column_span" class="form-input">
                            <option value="12">Penuh (12/12)</option>
                            <option value="8">2/3 Lebar (8/12)</option>
                            <option value="6">Setengah (6/12)</option>
                            <option value="4">Sepertiga (4/12)</option>
                            <option value="3">Seperempat (3/12)</option>
                        </select>
                    </div>
                </div>

                <div x-show="needsOptions(qForm.field_type)">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Daftar Pilihan Opsi (pisahkan dengan koma atau baris baru)</label>
                    <textarea rows="2" x-model="qForm.options_text" class="form-input" placeholder="Opsi 1, Opsi 2, Opsi 3"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Sub-Group Header (Opsional)</label>
                        <input type="text" x-model="qForm.group_label" placeholder="Contoh: Media Sosial" class="form-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Placeholder (Opsional)</label>
                        <input type="text" x-model="qForm.placeholder" placeholder="Contoh: https://instagram.com/..." class="form-input">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Teks Bantuan / Keterangan Kecil (Opsional)</label>
                    <input type="text" x-model="qForm.help_text" class="form-input" placeholder="Petunjuk pengisian di bawah kolom">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 p-3 rounded-xl border border-slate-200">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kondisi Tampil: Field Key (Opsional)</label>
                        <input type="text" x-model="qForm.cond_field_key" placeholder="Contoh: uses_channel_manager" class="form-input !py-1.5 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Harus Bernilai:</label>
                        <input type="text" x-model="qForm.cond_value" placeholder="Contoh: Ya" class="form-input !py-1.5 text-xs">
                    </div>
                </div>

                <div class="flex items-center gap-6">
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="qForm.is_required" class="w-4 h-4 rounded">
                        <span>Wajib Diisi</span>
                    </label>
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="qForm.is_active" class="w-4 h-4 rounded">
                        <span>Aktif (Tampil di Form)</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showQuestionModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" :disabled="savingQuestion" class="px-5 py-2 rounded-xl bg-[#003580] text-white text-xs font-semibold cursor-pointer">
                        <span x-show="!savingQuestion">Simpan Pertanyaan</span>
                        <span x-show="savingQuestion">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
