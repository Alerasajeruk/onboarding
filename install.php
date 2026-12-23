<?php
/**
 * 1-Click Web Installer & Database Seeder for Hostinger
 * Automatically locks itself via config/installed.lock upon completion.
 */

require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Seeder.php';

$isInstalled = Database::isInstalled();
$errorMsg = null;
$successData = null;

// Environment diagnostics
$checks = [
    'php_version' => [
        'label' => 'PHP Version (>= 8.0)',
        'ok'    => version_compare(PHP_VERSION, '8.0.0', '>='),
        'val'   => PHP_VERSION,
    ],
    'pdo_mysql' => [
        'label' => 'Ekstensi PDO MySQL',
        'ok'    => extension_loaded('pdo_mysql'),
        'val'   => extension_loaded('pdo_mysql') ? 'Aktif' : 'Tidak Aktif',
    ],
    'fileinfo' => [
        'label' => 'Ekstensi Fileinfo (Validasi Upload)',
        'ok'    => extension_loaded('fileinfo'),
        'val'   => extension_loaded('fileinfo') ? 'Aktif' : 'Tidak Aktif',
    ],
    'config_writable' => [
        'label' => 'Folder config/ Dapat Ditulis',
        'ok'    => is_writable(__DIR__ . '/config'),
        'val'   => is_writable(__DIR__ . '/config') ? 'Writable' : 'Read-Only',
    ],
    'uploads_writable' => [
        'label' => 'Folder uploads/ Dapat Ditulis',
        'ok'    => is_writable(__DIR__ . '/uploads'),
        'val'   => is_writable(__DIR__ . '/uploads') ? 'Writable' : 'Read-Only',
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isInstalled) {
    $driver     = ($_POST['db_driver'] ?? 'mysql') === 'sqlite' ? 'sqlite' : 'mysql';
    $dbHost     = trim($_POST['db_host'] ?? 'localhost');
    $dbPort     = trim($_POST['db_port'] ?? '3306');
    $dbName     = trim($_POST['db_name'] ?? '');
    $dbUser     = trim($_POST['db_user'] ?? '');
    $dbPass     = (string) ($_POST['db_pass'] ?? '');
    $appUrl     = rtrim(trim($_POST['app_url'] ?? ''), '/');

    $adminName  = trim($_POST['admin_name'] ?? 'Administrator');
    $adminUser  = trim($_POST['admin_user'] ?? 'admin');
    $adminPass  = (string) ($_POST['admin_pass'] ?? '');

    if ($driver === 'mysql' && ($dbName === '' || $dbUser === '')) {
        $errorMsg = 'Nama Database dan Username MySQL wajib diisi.';
    } elseif ($adminUser === '' || strlen($adminPass) < 6) {
        $errorMsg = 'Username Admin wajib diisi dan Password minimal 6 karakter.';
    } else {
        try {
            $dbCfg = [
                'driver'      => $driver,
                'host'        => $dbHost,
                'port'        => $dbPort,
                'database'    => $dbName,
                'username'    => $dbUser,
                'password'    => $dbPass,
                'charset'     => 'utf8mb4',
                'sqlite_path' => __DIR__ . '/database/local_dev.sqlite',
            ];

            $pdo = Database::getConnection($dbCfg);
            Database::initSchema($pdo, $driver);
            $seedStats = Seeder::run($pdo, [
                'username'  => $adminUser,
                'password'  => $adminPass,
                'full_name' => $adminName,
            ]);

            $configArray = [
                'app_name' => 'Property Registration Portal',
                'app_url'  => $appUrl,
                'timezone' => 'Asia/Makassar',
                'db'       => $dbCfg,
                'upload'   => [
                    'max_size_bytes' => 10 * 1024 * 1024,
                    'allowed_ext'    => ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
                    'allowed_mime'   => [
                        'application/pdf',
                        'image/jpeg',
                        'image/png',
                        'image/webp',
                    ],
                ],
            ];

            $configPhp = "<?php\nreturn " . var_export($configArray, true) . ";\n";
            if (file_put_contents(__DIR__ . '/config/config.php', $configPhp) === false) {
                throw new RuntimeException('Gagal menulis file config/config.php. Periksa permission folder config/.');
            }

            $lockContent = "Installed at: " . date('c') . "\nDriver: {$driver}\n";
            file_put_contents(__DIR__ . '/config/installed.lock', $lockContent);

            $isInstalled = true;
            $successData = [
                'stats'      => $seedStats,
                'admin_user' => $adminUser,
            ];
        } catch (Throwable $e) {
            $errorMsg = 'Instalasi gagal: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installer — Property Registration Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen py-10 px-4">
    <div class="max-w-2xl mx-auto">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-[#003580] text-white font-bold text-xl shadow-lg mb-4">
                PR
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Property Registration &amp; CMS Installer</h1>
            <p class="text-slate-500 text-sm mt-1">Setup otomatis database MySQL &amp; seluruh form Bagian A–J untuk Hostinger</p>
        </div>

        <?php if ($isInstalled && $successData): ?>
            <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-8 text-center">
                <div class="w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-4 text-2xl font-bold">
                    ✓
                </div>
                <h2 class="text-xl font-bold text-slate-900">Instalasi Berhasil!</h2>
                <p class="text-slate-600 text-sm mt-2">
                    Tabel database telah dibuat dan <strong><?= (int) $successData['stats']['sections_created'] ?></strong> section serta
                    <strong><?= (int) $successData['stats']['questions_created'] ?></strong> pertanyaan berhasil di-seed.
                </p>
                <div class="bg-slate-50 rounded-xl p-4 mt-5 text-left text-sm border border-slate-200">
                    <div><span class="text-slate-500">Username Admin:</span> <strong><?= htmlspecialchars($successData['admin_user']) ?></strong></div>
                    <div class="text-slate-500 text-xs mt-1">File <code>config/installed.lock</code> telah dibuat sehingga installer terkunci otomatis.</div>
                </div>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a href="admin/login.php" class="px-6 py-2.5 rounded-xl bg-[#003580] hover:bg-blue-900 text-white font-semibold text-sm transition">
                        Masuk ke Admin CMS →
                    </a>
                </div>
            </div>
        <?php elseif ($isInstalled): ?>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 text-center">
                <h2 class="text-xl font-bold text-slate-900">Aplikasi Sudah Terpasang</h2>
                <p class="text-slate-600 text-sm mt-2">
                    File kunci <code>config/installed.lock</code> terdeteksi. Demi keamanan, installer dinonaktifkan.
                </p>
                <div class="mt-6">
                    <a href="admin/login.php" class="inline-block px-6 py-2.5 rounded-xl bg-[#003580] hover:bg-blue-900 text-white font-semibold text-sm transition">
                        Buka Admin CMS
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Pre-flight Checks -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-4">1. Pemeriksaan Server</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <?php foreach ($checks as $chk): ?>
                        <div class="flex items-center justify-between px-3.5 py-2.5 rounded-xl border <?= $chk['ok'] ? 'border-emerald-200 bg-emerald-50/50' : 'border-rose-200 bg-rose-50/60' ?>">
                            <span class="text-xs font-medium text-slate-700"><?= htmlspecialchars($chk['label']) ?></span>
                            <span class="text-xs font-bold <?= $chk['ok'] ? 'text-emerald-700' : 'text-rose-700' ?>">
                                <?= htmlspecialchars($chk['val']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($errorMsg): ?>
                <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm">
                    <?= htmlspecialchars($errorMsg) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-4">2. Koneksi Database (Hostinger hPanel)</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Driver Database</label>
                            <select name="db_driver" id="db_driver" onchange="toggleDbFields()" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                                <option value="mysql" selected>MySQL / MariaDB (Rekomendasi Hostinger)</option>
                                <option value="sqlite">SQLite (Khusus Testing Lokal)</option>
                            </select>
                        </div>
                        <div class="mysql-only">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Database Host</label>
                            <input type="text" name="db_host" value="<?= htmlspecialchars($_POST['db_host'] ?? 'localhost') ?>" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div class="mysql-only">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Port</label>
                            <input type="text" name="db_port" value="<?= htmlspecialchars($_POST['db_port'] ?? '3306') ?>" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div class="mysql-only sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Database (contoh: u123456789_propreg)</label>
                            <input type="text" name="db_name" value="<?= htmlspecialchars($_POST['db_name'] ?? '') ?>" placeholder="u123456789_propreg" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div class="mysql-only">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Username MySQL</label>
                            <input type="text" name="db_user" value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>" placeholder="u123456789_admin" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div class="mysql-only">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Password MySQL</label>
                            <input type="password" name="db_pass" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">URL Aplikasi (Opsional, kosongkan untuk auto-detect)</label>
                            <input type="url" name="app_url" value="<?= htmlspecialchars($_POST['app_url'] ?? '') ?>" placeholder="https://registrasi.domainanda.com" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        </div>
                    </div>
                </div>

                <hr class="border-slate-200">

                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-4">3. Akun Admin CMS Pertama</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" name="admin_name" value="<?= htmlspecialchars($_POST['admin_name'] ?? 'Administrator') ?>" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Username</label>
                            <input type="text" name="admin_user" value="<?= htmlspecialchars($_POST['admin_user'] ?? 'admin') ?>" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Password (min 6 char)</label>
                            <input type="password" name="admin_pass" required minlength="6" placeholder="••••••••" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full py-3 px-6 rounded-xl bg-[#003580] hover:bg-blue-900 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                    Install Database &amp; Seed Form Sekarang →
                </button>
            </form>
        <?php endif; ?>
    </div>

    <script>
        function toggleDbFields() {
            const driver = document.getElementById('db_driver')?.value;
            document.querySelectorAll('.mysql-only').forEach(el => {
                el.style.display = driver === 'sqlite' ? 'none' : '';
            });
        }
    </script>
</body>
</html>
