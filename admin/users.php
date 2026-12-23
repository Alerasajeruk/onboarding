<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';

if (!Database::isInstalled()) {
    header('Location: ../install.php');
    exit;
}

$admin = Auth::requireAdminPage('login.php');
Rbac::requirePermissionPage($admin, 'users.manage', 'index.php');

$csrfToken = Auth::getCsrfToken();
$baseUrl = Database::getBaseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User &amp; Role (RBAC) — Admin CMS</title>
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
<body class="bg-slate-50 text-slate-800 min-h-screen" x-data="adminUsersApp()" x-init="init()">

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
                    <?php if (Rbac::hasPermission($admin, 'builder.manage')): ?>
                        <a href="builder.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">
                            CMS Pertanyaan
                        </a>
                    <?php endif; ?>
                    <a href="users.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-blue-50 text-[#003580]">
                        User &amp; Role
                    </a>
                    <a href="settings.php" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">
                        Branding &amp; Akun
                    </a>
                </nav>
            </div>

            <div class="flex items-center gap-3">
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

    <!-- Toast -->
    <div x-show="toastMsg" x-cloak x-transition
         class="fixed bottom-5 right-5 z-50 bg-slate-900 text-white text-xs font-semibold px-4 py-3 rounded-xl shadow-lg">
        <span x-text="toastMsg"></span>
    </div>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Manajemen User &amp; Role (RBAC)</h1>
                <p class="text-xs text-slate-500 mt-1">Tambah akun admin/staf baru, atur hak akses per role, dan pantau log penghapusan link.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" x-show="activeTab === 'users'" @click="openAddUser()"
                        class="px-4 py-2.5 rounded-xl bg-[#003580] hover:bg-blue-900 text-white text-xs font-semibold shadow-sm cursor-pointer">
                    + Tambah User Baru
                </button>
                <button type="button" x-show="activeTab === 'roles'" @click="openAddRole()"
                        class="px-4 py-2.5 rounded-xl bg-[#003580] hover:bg-blue-900 text-white text-xs font-semibold shadow-sm cursor-pointer">
                    + Tambah Role Baru
                </button>
            </div>
        </div>

        <!-- Tabs -->
        <div class="flex gap-2 border-b border-slate-200">
            <button type="button" @click="activeTab = 'users'"
                    class="px-4 py-2.5 text-xs font-bold border-b-2 transition cursor-pointer"
                    :class="activeTab === 'users' ? 'border-[#003580] text-[#003580]' : 'border-transparent text-slate-500 hover:text-slate-700'">
                Daftar User (<span x-text="users.length"></span>)
            </button>
            <button type="button" @click="activeTab = 'roles'"
                    class="px-4 py-2.5 text-xs font-bold border-b-2 transition cursor-pointer"
                    :class="activeTab === 'roles' ? 'border-[#003580] text-[#003580]' : 'border-transparent text-slate-500 hover:text-slate-700'">
                Role &amp; Hak Akses (<span x-text="roles.length"></span>)
            </button>
            <button type="button" @click="activeTab = 'logs'"
                    class="px-4 py-2.5 text-xs font-bold border-b-2 transition cursor-pointer"
                    :class="activeTab === 'logs' ? 'border-[#003580] text-[#003580]' : 'border-transparent text-slate-500 hover:text-slate-700'">
                Log Penghapusan Link (<span x-text="deletionLogs.length"></span>)
            </button>
        </div>

        <!-- TAB 1: USERS -->
        <div x-show="activeTab === 'users'" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px]">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">Nama Lengkap</th>
                            <th class="px-5 py-3.5 font-bold">Username</th>
                            <th class="px-5 py-3.5 font-bold">Role</th>
                            <th class="px-5 py-3.5 font-bold">Status</th>
                            <th class="px-5 py-3.5 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="u in users" :key="u.id">
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-bold text-slate-900" x-text="u.full_name"></td>
                                <td class="px-5 py-3.5 text-slate-600 font-mono" x-text="u.username"></td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full bg-blue-50 text-[#003580] border border-blue-200 font-semibold text-[11px]"
                                          x-text="u.role_name || 'Tanpa Role'"></span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold"
                                          :class="u.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                          x-text="u.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                </td>
                                <td class="px-5 py-3.5 text-right space-x-1.5">
                                    <button type="button" @click="openEditUser(u)"
                                            class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button" x-show="u.id !== <?= (int) $admin['id'] ?>" @click="deleteUser(u)"
                                            class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: ROLES -->
        <div x-show="activeTab === 'roles'" x-cloak class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <template x-for="r in roles" :key="r.id">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="font-bold text-slate-900 text-base" x-text="r.name"></h3>
                                <p class="text-xs text-slate-500 mt-1" x-text="r.description || 'Tidak ada deskripsi'"></p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold shrink-0"
                                  x-text="r.user_count + ' user'"></span>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 space-y-1.5">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Hak Akses:</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="p in r.permissions" :key="p">
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-medium"
                                          x-text="allPermissions[p] || p"></span>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div class="mt-5 pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" @click="openEditRole(r)"
                                class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer">
                            Edit Hak Akses
                        </button>
                        <button type="button" x-show="!r.is_system" @click="deleteRole(r)"
                                class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer">
                            Hapus
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <!-- TAB 3: DELETION AUDIT LOGS -->
        <div x-show="activeTab === 'logs'" x-cloak class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px]">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">Waktu Hapus</th>
                            <th class="px-5 py-3.5 font-bold">Nama Properti</th>
                            <th class="px-5 py-3.5 font-bold">Token</th>
                            <th class="px-5 py-3.5 font-bold">Nama Penghapus (Input)</th>
                            <th class="px-5 py-3.5 font-bold">Akun Login</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="deletionLogs.length === 0">
                            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada riwayat penghapusan link registrasi.</td></tr>
                        </template>
                        <template x-for="log in deletionLogs" :key="log.id">
                            <tr>
                                <td class="px-5 py-3.5 text-slate-600" x-text="log.deleted_at"></td>
                                <td class="px-5 py-3.5 font-bold text-slate-900" x-text="log.property_name"></td>
                                <td class="px-5 py-3.5 font-mono text-slate-500" x-text="log.token"></td>
                                <td class="px-5 py-3.5 font-semibold text-rose-700" x-text="log.deleter_name"></td>
                                <td class="px-5 py-3.5 text-slate-600" x-text="log.admin_username"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- MODAL: User Editor -->
    <div x-show="showUserModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm" x-text="editingUserId ? 'Edit User' : 'Tambah User Baru'"></h3>
                <button type="button" @click="showUserModal = false" class="text-slate-400 font-bold cursor-pointer">✕</button>
            </div>
            <form @submit.prevent="saveUser()" class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" x-model="userForm.full_name" required class="form-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Username *</label>
                    <input type="text" x-model="userForm.username" :disabled="!!editingUserId" required class="form-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Role *</label>
                    <select x-model="userForm.role_id" required class="form-input">
                        <template x-for="r in roles" :key="r.id">
                            <option :value="r.id" x-text="r.name"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        <span x-text="editingUserId ? 'Password Baru (kosongkan jika tidak diubah)' : 'Password (min 6 karakter) *'"></span>
                    </label>
                    <input type="password" x-model="userForm.password" :required="!editingUserId" minlength="6" class="form-input">
                </div>
                <div x-show="editingUserId">
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="userForm.is_active" class="w-4 h-4 rounded">
                        <span>Akun Aktif (Dapat Login)</span>
                    </label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showUserModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" :disabled="savingUser" class="px-5 py-2 rounded-xl bg-[#003580] text-white text-xs font-semibold cursor-pointer">Simpan User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: Role Editor -->
    <div x-show="showRoleModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm" x-text="editingRoleId ? 'Edit Role & Hak Akses' : 'Tambah Role Baru'"></h3>
                <button type="button" @click="showRoleModal = false" class="text-slate-400 font-bold cursor-pointer">✕</button>
            </div>
            <form @submit.prevent="saveRole()" class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Role *</label>
                    <input type="text" x-model="roleForm.name" required placeholder="Contoh: Tim Marketing / Auditor" class="form-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Singkat</label>
                    <input type="text" x-model="roleForm.description" class="form-input" placeholder="Tugas & batasan role ini">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-2">Pilih Hak Akses (Permissions):</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <template x-for="(label, key) in allPermissions" :key="key">
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition text-xs"
                                   :class="roleForm.permissions.includes(key) ? 'bg-blue-50 border-blue-300 text-[#003580] font-semibold' : 'bg-white border-slate-200 text-slate-700'">
                                <input type="checkbox" :checked="roleForm.permissions.includes(key)" @change="toggleRolePerm(key)" class="w-4 h-4 rounded">
                                <span x-text="label"></span>
                            </label>
                        </template>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showRoleModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" :disabled="savingRole" class="px-5 py-2 rounded-xl bg-[#003580] text-white text-xs font-semibold cursor-pointer">Simpan Role</button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
