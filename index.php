<?php
/**
 * Entry Point & Fallback Router
 * Supports clean URL /r/{token} even if mod_rewrite passes to index.php,
 * and shows a clean portal landing page when accessed directly.
 */

require_once __DIR__ . '/core/Database.php';
Database::sendNoCacheHeaders();

if (!Database::isInstalled()) {
    header('Location: install.php');
    exit;
}

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (preg_match('#/r/([A-Za-z0-9_-]+)/?$#', $requestUri, $matches)) {
    $_GET['token'] = $matches[1];
    require __DIR__ . '/form.php';
    exit;
}

if (!empty($_GET['token'])) {
    require __DIR__ . '/form.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Registration Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(Database::assetUrl('assets/css/app.css')) ?>">
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col justify-between">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#003580] text-white font-bold flex items-center justify-center text-sm shadow-sm">
                    PR
                </div>
                <div>
                    <div class="font-bold text-slate-900 text-sm leading-tight">Property Registration</div>
                    <div class="text-[11px] text-slate-500">OTA Onboarding &amp; Data Collection</div>
                </div>
            </div>
            <a href="admin/login.php" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition">
                Admin CMS →
            </a>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-16 text-center">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-[#003580] text-xs font-semibold border border-blue-100 mb-5">
            Portal Pendaftaran Properti Resmi
        </span>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
            Lengkapi Data Properti Anda dalam Satu Halaman
        </h1>
        <p class="text-slate-600 mt-4 text-base leading-relaxed max-w-xl mx-auto">
            Jika Anda adalah pemilik atau pengelola properti, silakan buka <strong>link pendaftaran unik</strong> yang telah dikirimkan oleh tim kami melalui WhatsApp atau Email.
        </p>

        <div class="mt-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 max-w-md mx-auto text-left">
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                Punya Kode / Token Link Registrasi?
            </label>
            <form action="form.php" method="GET" class="flex gap-2">
                <input type="text" name="token" required placeholder="Contoh: villa-sinar-8f3a2b1c"
                       class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-[#003580] hover:bg-blue-900 text-white font-semibold text-sm transition cursor-pointer">
                    Buka
                </button>
            </form>
        </div>
    </main>

    <footer class="py-6 text-center text-xs text-slate-400">
        &copy; <?= date('Y') ?> Property Registration Portal. All rights reserved.
    </footer>
</body>
</html>
