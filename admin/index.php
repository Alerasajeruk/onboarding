<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';

if (!Database::isInstalled()) {
    header('Location: ../install.php');
    exit;
}

$admin = Auth::requireAdminPage('login.php');
$csrfToken = Auth::getCsrfToken();
$baseUrl = Database::getBaseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Properti — Admin CMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(Database::assetUrl('assets/css/app.css')) ?>">
    <script>
        window.CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
        window.ADMIN_API = <?= json_encode($baseUrl . '/api/admin') ?>;
        window.ADMIN_IS_SUPER = <?= json_encode(!empty($admin['is_super'])) ?>;
        window.ADMIN_PERMISSIONS = <?= json_encode($admin['permissions'] ?? []) ?>;
        window.ADMIN_FULL_NAME = <?= json_encode($admin['full_name'] ?? '') ?>;
    </script>
    <script src="<?= htmlspecialchars(Database::assetUrl('assets/js/admin-app.js')) ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen" x-data="adminDashboardApp()" x-init="init()">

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
                    <a href="index.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-blue-50 text-[#003580]">
                        Daftar Properti
                    </a>
                    <?php if (Rbac::hasPermission($admin, 'builder.manage')): ?>
                        <a href="builder.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">
                            CMS Pertanyaan
                        </a>
                    <?php endif; ?>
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

            <div class="flex items-center gap-2.5">
                <a href="<?= htmlspecialchars($baseUrl) ?>/form.php?token=__preview__" target="_blank"
                   class="hidden lg:inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    👁 Preview Form
                </a>
                <span class="hidden md:inline text-xs text-slate-500">
                    Halo, <strong class="text-slate-800"><?= htmlspecialchars($admin['full_name']) ?></strong>
                    <span class="ml-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold"><?= htmlspecialchars($admin['role_name'] ?? 'Admin') ?></span>
                </span>
                <button type="button" onclick="adminLogout()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-rose-50 hover:text-rose-700 text-slate-700 text-xs font-semibold transition cursor-pointer">
                    Logout
                </button>
            </div>
        </div>
    </header>

    <!-- Toast Notification -->
    <div x-show="toastMsg" x-cloak x-transition
         class="fixed bottom-5 right-5 z-50 bg-slate-900 text-white text-xs font-semibold px-4 py-3 rounded-xl shadow-lg">
        <span x-text="toastMsg"></span>
    </div>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">

        <!-- Page Header & Create Button -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Registrasi Properti</h1>
                <p class="text-xs text-slate-500 mt-1">Buat link registrasi unik untuk setiap properti, bagikan ke pemilik, dan pantau hasil inputannya.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <?php if (Rbac::hasPermission($admin, 'registrations.export')): ?>
                    <a href="<?= htmlspecialchars($baseUrl) ?>/api/admin/export.php?all=1"
                       class="px-4 py-2.5 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-sm transition">
                        ⬇ Export Semua (Excel/CSV)
                    </a>
                <?php endif; ?>
                <?php if (Rbac::hasPermission($admin, 'registrations.create')): ?>
                    <button type="button" @click="openCreateModal()"
                            class="px-5 py-2.5 rounded-xl bg-[#003580] hover:bg-blue-900 text-white text-xs font-semibold shadow-sm transition cursor-pointer">
                        + Buat Link Registrasi Baru
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Summary Stat Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold text-slate-500">Total Properti</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1" x-text="counts.total">0</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold text-blue-600">Sedang Diisi (Draft)</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1" x-text="counts.draft + counts.invited + counts.revision_needed">0</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold text-amber-600">Menunggu Verifikasi</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1" x-text="counts.submitted">0</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-semibold text-emerald-600">Terverifikasi</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1" x-text="counts.verified">0</div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col sm:flex-row gap-3 items-center justify-between">
            <div class="w-full sm:w-80">
                <input type="text" x-model="searchQuery" @input="onSearchInput()"
                       placeholder="Cari nama properti, pemilik, atau token..."
                       class="form-input !py-2 text-xs">
            </div>
            <div class="flex flex-wrap gap-1.5 w-full sm:w-auto">
                <template x-for="tab in [
                    {id: 'all', label: 'Semua'},
                    {id: 'invited', label: 'Belum Dibuka'},
                    {id: 'draft', label: 'Draft'},
                    {id: 'submitted', label: 'Submitted'},
                    {id: 'revision_needed', label: 'Revisi'},
                    {id: 'verified', label: 'Verified'}
                ]" :key="tab.id">
                    <button type="button" @click="statusFilter = tab.id; fetchRegistrations()"
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer"
                            :class="statusFilter === tab.id ? 'bg-[#003580] text-white border-[#003580]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                            x-text="tab.label"></button>
                </template>
            </div>
        </div>

        <!-- Registrations Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">Properti &amp; Pemilik</th>
                            <th class="px-5 py-3.5 font-bold">Status</th>
                            <th class="px-5 py-3.5 font-bold">Progres</th>
                            <th class="px-5 py-3.5 font-bold">Link Pendaftaran</th>
                            <th class="px-5 py-3.5 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="loading">
                            <tr><td colspan="5" class="px-5 py-12 text-center text-slate-400">Memuat data...</td></tr>
                        </template>
                        <template x-if="!loading && items.length === 0">
                            <tr><td colspan="5" class="px-5 py-12 text-center text-slate-400">Belum ada data registrasi properti. Klik "+ Buat Link Registrasi Baru" untuk memulai.</td></tr>
                        </template>
                        <template x-for="item in items" :key="item.id">
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-4">
                                    <div class="font-bold text-slate-900 text-sm" x-text="item.property_name"></div>
                                    <div class="text-slate-500 mt-0.5">
                                        <span x-text="item.client_name || 'PIC belum diisi'"></span>
                                        <span x-show="item.client_whatsapp" x-text="' · ' + item.client_whatsapp"></span>
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-1 flex flex-wrap gap-2">
                                        <span x-show="item.last_autosave_at" x-text="'Update: ' + item.last_autosave_at"></span>
                                        <span x-show="!item.last_autosave_at" x-text="'Dibuat: ' + item.created_at"></span>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold border"
                                          :class="statusBadge(item.status).cls"
                                          x-text="statusBadge(item.status).label"></span>
                                </td>
                                <td class="px-5 py-4 w-40">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-2 bg-slate-200 rounded-full overflow-hidden">
                                            <div class="h-full bg-[#003580] rounded-full" :style="`width: ${item.progress_percent}%`"></div>
                                        </div>
                                        <span class="font-bold text-slate-700 w-9 text-right" x-text="item.progress_percent + '%'"></span>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="copyLink(item.share_url)"
                                                class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer">
                                            📋 Copy Link
                                        </button>
                                        <a :href="getWhatsAppShareUrl(item)" target="_blank"
                                           class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-semibold"
                                           x-text="item.status === 'draft' ? 'Follow-up WA' : 'WhatsApp'">
                                        </a>
                                        <a :href="item.share_url" target="_blank"
                                           class="px-2 py-1.5 rounded-lg text-slate-500 hover:text-[#003580]" title="Buka Form">
                                            ↗
                                        </a>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap space-x-1.5">
                                    <a :href="`submission.php?id=${item.id}`"
                                       class="inline-block px-3 py-1.5 rounded-lg bg-[#003580] hover:bg-blue-900 text-white font-semibold">
                                        Lihat Data
                                    </a>
                                    <?php if (Rbac::hasPermission($admin, 'registrations.create')): ?>
                                        <button type="button" @click="openEditModal(item)"
                                                class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer"
                                                title="Edit Nama Properti / Kontak PIC">
                                            Edit
                                        </button>
                                    <?php endif; ?>
                                    <?php if (Rbac::hasPermission($admin, 'registrations.verify')): ?>
                                        <button type="button" x-show="item.is_locked" @click="openRevisionModal(item)"
                                                class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-semibold cursor-pointer">
                                            Revisi
                                        </button>
                                    <?php endif; ?>
                                    <?php if (Rbac::hasPermission($admin, 'registrations.delete')): ?>
                                        <button type="button" @click="openDeleteModal(item)"
                                                class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold cursor-pointer">
                                            Hapus
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- MODAL: Create New Registration Link -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg overflow-hidden" @click.away="showCreateModal = false">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-base">Buat Link Registrasi Properti Baru</h3>
                <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
            </div>

            <div class="p-6" x-show="!createdLinkResult">
                <form @submit.prevent="createRegistrationLink()" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Properti <span class="text-rose-600">*</span></label>
                        <input type="text" x-model="createForm.property_name" required class="form-input" placeholder="Contoh: Villa Sinar Canggu">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pemilik / PIC</label>
                            <input type="text" x-model="createForm.client_name" class="form-input" placeholder="Contoh: Pak Budi">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp PIC</label>
                            <input type="text" x-model="createForm.client_whatsapp" class="form-input" placeholder="081234567890">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email PIC (Opsional)</label>
                        <input type="email" x-model="createForm.client_email" class="form-input" placeholder="owner@villa.com">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Pengantar untuk Klien (Opsional)</label>
                        <textarea rows="2" x-model="createForm.admin_note" class="form-input" placeholder="Misal: Mohon dilengkapi sebelum hari Jumat beserta link foto Google Drive."></textarea>
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="showCreateModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="creating" class="px-5 py-2.5 rounded-xl bg-[#003580] hover:bg-blue-900 text-white text-xs font-semibold cursor-pointer">
                            <span x-show="!creating">Generate Link Registrasi →</span>
                            <span x-show="creating">Membuat...</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Created Link Result -->
            <div class="p-6 space-y-4" x-show="createdLinkResult">
                <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 text-center">
                    <div class="text-sm font-bold text-emerald-900">Link Registrasi Siap Dibagikan!</div>
                    <div class="text-xs text-emerald-700 mt-1" x-text="createdLinkResult?.property_name"></div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">URL Unik Klien:</label>
                    <div class="flex gap-2">
                        <input type="text" readonly :value="createdLinkResult?.share_url" class="form-input text-xs bg-slate-50">
                        <button type="button" @click="copyLink(createdLinkResult?.share_url)"
                                class="px-4 py-2 rounded-xl bg-[#003580] text-white text-xs font-semibold shrink-0 cursor-pointer">
                            Copy
                        </button>
                    </div>
                </div>
                <div class="flex justify-between items-center pt-2">
                    <a :href="getWhatsAppShareUrl(createdLinkResult || {})" target="_blank"
                       class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                        Kirim Langsung via WhatsApp →
                    </a>
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                        Selesai
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: Unlock & Request Revision -->
    <div x-show="showRevisionModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 bg-amber-50 border-b border-amber-200 flex items-center justify-between">
                <h3 class="font-bold text-amber-900 text-sm">Buka Kunci &amp; Minta Revisi Klien</h3>
                <button type="button" @click="showRevisionModal = false" class="text-amber-700 font-bold cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-4">
                <p class="text-xs text-slate-600">
                    Formulir untuk <strong x-text="revisionTarget?.property_name"></strong> akan dibuka kembali agar pemilik properti dapat memperbaiki datanya.
                </p>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Revisi (akan tampil di atas form klien)</label>
                    <textarea rows="3" x-model="revisionNote" class="form-input" placeholder="Contoh: Mohon lengkapi link Google Drive foto kamar mandi dan nomor NPWP."></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showRevisionModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="button" @click="submitRevisionRequest()" :disabled="savingRevision"
                            class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold cursor-pointer">
                        Buka Kunci &amp; Simpan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: Edit Property / PIC Info -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm">Edit Informasi Properti &amp; Kontak PIC</h3>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">✕</button>
            </div>
            <form @submit.prevent="submitEditInfo()" class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Properti *</label>
                    <input type="text" x-model="editForm.property_name" required class="form-input">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pemilik / PIC</label>
                        <input type="text" x-model="editForm.client_name" class="form-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp PIC</label>
                        <input type="text" x-model="editForm.client_whatsapp" class="form-input">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email PIC</label>
                    <input type="email" x-model="editForm.client_email" class="form-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Pengantar untuk Klien</label>
                    <textarea rows="2" x-model="editForm.admin_note" class="form-input"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" :disabled="savingEdit" class="px-5 py-2 rounded-xl bg-[#003580] text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: Password-Protected Delete Confirmation -->
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl border border-rose-200 shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 bg-rose-50 border-b border-rose-200 flex items-center justify-between">
                <h3 class="font-bold text-rose-900 text-sm">Konfirmasi Hapus Link Registrasi</h3>
                <button type="button" @click="showDeleteModal = false" class="text-rose-700 font-bold cursor-pointer">✕</button>
            </div>
            <form @submit.prevent="submitDeleteRegistration()" class="p-6 space-y-4">
                <p class="text-xs text-slate-600 leading-relaxed">
                    Anda akan menghapus permanen data &amp; link properti <strong class="text-slate-900" x-text="deleteTarget?.property_name"></strong> beserta seluruh dokumen legalitasnya. Aksi ini akan dicatat dalam log audit.
                </p>

                <div x-show="deleteError" class="bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold px-3 py-2.5 rounded-xl" x-text="deleteError"></div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Anda (Yang Menghapus) <span class="text-rose-600">*</span></label>
                    <input type="text" x-model="deleteForm.deleter_name" required class="form-input" placeholder="Masukkan nama lengkap Anda">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Password Akun Login Anda <span class="text-rose-600">*</span></label>
                    <input type="password" x-model="deleteForm.password" required class="form-input" placeholder="Masukkan password untuk konfirmasi">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showDeleteModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" :disabled="deleting"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white text-xs font-semibold cursor-pointer">
                        <span x-show="!deleting">Hapus Permanen</span>
                        <span x-show="deleting">Memverifikasi...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
