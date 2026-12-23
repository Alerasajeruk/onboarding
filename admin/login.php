<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';

if (!Database::isInstalled()) {
    header('Location: ../install.php');
    exit;
}

if (Auth::isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$baseUrl = Database::getBaseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin CMS — Property Registration</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(Database::assetUrl('assets/css/app.css')) ?>">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex items-center justify-center p-4"
      x-data="{
          username: '',
          password: '',
          loading: false,
          error: '',
          async submitLogin() {
              this.error = '';
              this.loading = true;
              try {
                  const res = await fetch('<?= htmlspecialchars($baseUrl) ?>/api/admin/auth.php', {
                      method: 'POST',
                      headers: { 'Content-Type': 'application/json' },
                      body: JSON.stringify({ action: 'login', username: this.username, password: this.password })
                  });
                  const json = await res.json();
                  if (!res.ok || !json.success) {
                      this.error = json.message || 'Login gagal.';
                      this.loading = false;
                      return;
                  }
                  window.location.href = 'index.php';
              } catch (e) {
                  this.error = 'Gagal terhubung ke server.';
                  this.loading = false;
              }
          }
      }">

    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-[#003580] text-white font-bold text-lg shadow-sm mb-3">
                PR
            </div>
            <h1 class="text-xl font-bold text-slate-900">Admin CMS Portal</h1>
            <p class="text-xs text-slate-500 mt-1">Kelola Link Registrasi, Data Properti &amp; Pertanyaan Form</p>
        </div>

        <div x-show="error" x-cloak class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium px-4 py-3 rounded-xl" x-text="error"></div>

        <form @submit.prevent="submitLogin()" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Username</label>
                <input type="text" x-model="username" required autofocus class="form-input" placeholder="Masukkan username">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                <input type="password" x-model="password" required class="form-input" placeholder="••••••••">
            </div>
            <button type="submit" :disabled="loading"
                    class="w-full py-3 rounded-xl bg-[#003580] hover:bg-blue-900 disabled:opacity-60 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                <span x-show="!loading">Masuk ke Dashboard →</span>
                <span x-show="loading">Memeriksa...</span>
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="<?= htmlspecialchars($baseUrl) ?>/" class="text-xs text-slate-400 hover:text-slate-600">← Kembali ke Halaman Depan</a>
        </div>
    </div>

</body>
</html>
