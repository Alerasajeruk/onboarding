<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Settings.php';

if (!Database::isInstalled()) {
    header('Location: ../install.php');
    exit;
}

$admin = Auth::requireAdminPage('login.php');
$canManageSettings = Rbac::hasPermission($admin, 'settings.manage');
$csrfToken = Auth::getCsrfToken();
$baseUrl = Database::getBaseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan &amp; Branding — Admin CMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(Database::assetUrl('assets/css/app.css')) ?>">
    <script>
        window.CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
        window.ADMIN_API = <?= json_encode($baseUrl . '/api/admin') ?>;
    </script>
    <script src="<?= htmlspecialchars(Database::assetUrl('assets/js/admin-app.js')) ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen" x-data="adminSettingsApp()" x-init="init()">

    <!-- Admin Top Navigation -->
    <header class="sticky top-0 z-30 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6 overflow-x-auto">
                <a href="index.php" class="flex items-center gap-2.5 shrink-0">
                    <div class="w-9 h-9 rounded-xl bg-[#003580] text-white font-bold flex items-center justify-center text-sm shadow-sm">PR</div>
                    <div class="hidden sm:block">
                        <div class="font-bold text-slate-900 text-sm leading-tight">Property Reg CMS</div>
                        <div class="text-[11px] text-slate-500">Admin Panel</div>
                    </div>
                </a>
                <nav class="flex items-center gap-1 shrink-0">
                    <a href="index.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">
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
                    <a href="settings.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-blue-50 text-[#003580]">
                        Branding &amp; Akun
                    </a>
                </nav>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <a href="<?= htmlspecialchars($baseUrl) ?>/form.php?token=__preview__" target="_blank"
                   class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    👁 Preview Form
                </a>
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

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- LEFT 8 COLS: White-Label Branding & Form Customization -->
        <div class="lg:col-span-8 space-y-6">
            <?php if ($canManageSettings): ?>
                <form @submit.prevent="saveBranding()" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <div>
                            <h1 class="font-bold text-slate-900 text-base">Branding &amp; Kustomisasi Tampilan Form Klien</h1>
                            <p class="text-xs text-slate-500">Percantik tampilan form pendaftaran dengan logo, warna brand, dan tombol bantuan WhatsApp.</p>
                        </div>
                        <a href="<?= htmlspecialchars($baseUrl) ?>/form.php?token=__preview__" target="_blank"
                           class="px-3 py-1.5 rounded-xl bg-blue-50 text-[#003580] text-xs font-bold hover:bg-blue-100 shrink-0">
                            👁 Lihat Live Preview ↗
                        </a>
                    </div>

                    <div class="p-6 space-y-5">
                        <!-- Logo Upload & Brand Name -->
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center bg-slate-50 p-4 rounded-xl border border-slate-200">
                            <div class="sm:col-span-3 flex justify-center">
                                <template x-if="settings.brand_logo_url">
                                    <img :src="settings.brand_logo_url" alt="Logo" class="h-14 w-auto object-contain rounded-lg bg-white p-1.5 border border-slate-200">
                                </template>
                                <template x-if="!settings.brand_logo_url">
                                    <div class="w-14 h-14 rounded-2xl text-white font-bold flex items-center justify-center text-lg shadow-sm"
                                         :style="`background-color: ${settings.primary_color || '#003580'}`">
                                        PR
                                    </div>
                                </template>
                            </div>
                            <div class="sm:col-span-9 space-y-2">
                                <div class="text-xs font-bold text-slate-800">Logo Brand / Perusahaan</div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <label class="px-3.5 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-100 text-xs font-semibold cursor-pointer">
                                        <span x-show="!uploadingLogo">📤 Upload Logo (PNG/JPG/SVG)</span>
                                        <span x-show="uploadingLogo">Mengupload...</span>
                                        <input type="file" class="hidden" accept=".png,.jpg,.jpeg,.webp,.svg" @change="uploadLogo($event)">
                                    </label>
                                    <button type="button" x-show="settings.brand_logo_url" @click="settings.brand_logo_url = ''"
                                            class="px-3 py-2 rounded-xl text-xs text-rose-600 hover:bg-rose-50 font-semibold cursor-pointer">
                                        Hapus Logo
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Brand / Portal</label>
                                <input type="text" x-model="settings.brand_name" class="form-input" placeholder="Contoh: Sinar Inovasi Hospitality">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Sub-Judul / Tagline Header</label>
                                <input type="text" x-model="settings.brand_tagline" class="form-input" placeholder="Booking.com Onboarding Partner">
                            </div>
                        </div>

                        <!-- Theme Color Picker + Presets -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-2">Warna Utama Tema Form (Accent Color)</label>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <template x-for="preset in colorPresets" :key="preset.hex">
                                    <button type="button" @click="settings.primary_color = preset.hex"
                                            class="flex items-center gap-2 px-3 py-2 rounded-xl border text-xs font-semibold transition cursor-pointer"
                                            :class="settings.primary_color === preset.hex ? 'border-slate-900 ring-2 ring-slate-900/10 bg-slate-50' : 'border-slate-200 bg-white hover:bg-slate-50'">
                                        <span class="w-4 h-4 rounded-full" :style="`background-color: ${preset.hex}`"></span>
                                        <span x-text="preset.name"></span>
                                    </button>
                                </template>
                                <div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white">
                                    <input type="color" x-model="settings.primary_color" class="w-6 h-6 border-0 cursor-pointer">
                                    <span class="text-xs font-mono text-slate-600" x-text="settings.primary_color"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Floating WhatsApp Help Widget -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-xl bg-emerald-50/50 border border-emerald-200">
                            <div>
                                <label class="block text-xs font-semibold text-emerald-900 mb-1">No. WhatsApp Bantuan (Floating Button di Form)</label>
                                <input type="text" x-model="settings.support_whatsapp" class="form-input" placeholder="Contoh: 6281234567890 (kosongkan jika nonaktif)">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-emerald-900 mb-1">Label Tombol Bantuan</label>
                                <input type="text" x-model="settings.support_label" class="form-input" placeholder="Butuh Bantuan Mengisi?">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Banner Sambutan Form</label>
                            <input type="text" x-model="settings.welcome_headline" class="form-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Teks Pengantar Sambutan</label>
                            <textarea rows="2" x-model="settings.welcome_subtext" class="form-input"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pesan Sukses Setelah Klien Submit</label>
                            <textarea rows="2" x-model="settings.thankyou_message" class="form-input"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex justify-end">
                            <button type="submit" :disabled="saving"
                                    class="px-6 py-2.5 rounded-xl bg-[#003580] hover:bg-blue-900 text-white text-xs font-bold shadow-sm cursor-pointer">
                                <span x-show="!saving">Simpan Pengaturan Branding</span>
                                <span x-show="saving">Menyimpan...</span>
                            </button>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div class="bg-white rounded-2xl border border-slate-200 p-6 text-xs text-slate-500">
                    Anda hanya dapat mengelola password akun pribadi Anda pada halaman ini. Pengaturan branding dikelola oleh Super Admin.
                </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT 4 COLS: Change Own Password -->
        <div class="lg:col-span-4 space-y-6">
            <form @submit.prevent="changeMyPassword()" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 bg-slate-50 border-b border-slate-200">
                    <h2 class="font-bold text-slate-900 text-sm">Keamanan Akun Saya</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Login sebagai <strong><?= htmlspecialchars($admin['username']) ?></strong> (<?= htmlspecialchars($admin['role_name']) ?>)</p>
                </div>
                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Password Saat Ini *</label>
                        <input type="password" x-model="pwForm.current_password" required class="form-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Password Baru (min 6 karakter) *</label>
                        <input type="password" x-model="pwForm.new_password" required minlength="6" class="form-input">
                    </div>
                    <button type="submit" :disabled="savingPw"
                            class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                        <span x-show="!savingPw">Perbarui Password Saya</span>
                        <span x-show="savingPw">Memproses...</span>
                    </button>
                </div>
            </form>
        </div>

    </main>
</body>
</html>
