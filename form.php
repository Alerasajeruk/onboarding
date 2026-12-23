<?php
require_once __DIR__ . '/core/Database.php';
Database::sendNoCacheHeaders();

if (!Database::isInstalled()) {
    header('Location: install.php');
    exit;
}

$token = trim((string) ($_GET['token'] ?? ''));
$baseUrl = Database::getBaseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Registrasi Properti — Booking.com Onboarding</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(Database::assetUrl('assets/css/app.css')) ?>">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.2.0/dist/signature_pad.umd.min.js"></script>
    <script>
        window.FORM_TOKEN = <?= json_encode($token) ?>;
        window.API_BASE = <?= json_encode($baseUrl . '/api') ?>;
        window.SITE_BASE = <?= json_encode($baseUrl) ?>;
    </script>
    <script src="<?= htmlspecialchars(Database::assetUrl('assets/js/form-app.js')) ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen" x-data="propertyFormApp()" x-init="init()">

    <!-- Top Sticky Header -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <template x-if="settings.brand_logo_url">
                    <img :src="settings.brand_logo_url" alt="Logo" class="h-9 w-auto object-contain rounded-lg shrink-0">
                </template>
                <template x-if="!settings.brand_logo_url">
                    <div class="w-9 h-9 rounded-xl bg-brand text-white font-bold flex items-center justify-center text-sm shrink-0 shadow-sm">
                        PR
                    </div>
                </template>
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 text-sm truncate" x-text="registration.property_name || settings.brand_name"></div>
                    <div class="text-[11px] text-slate-500 truncate" x-text="settings.brand_tagline"></div>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0" x-show="!loading && !loadError" x-cloak>
                <!-- Manual Save Button -->
                <button type="button" x-show="!registration.is_locked && !registration.is_preview"
                        @click="performAutoSave()"
                        class="hidden md:inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer"
                        title="Simpan Draft Sekarang">
                    💾 Simpan
                </button>
                <!-- Auto-Save Pill -->
                <div class="hidden sm:flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium border"
                     :class="{
                        'bg-amber-50 text-amber-700 border-amber-200': saveState === 'saving',
                        'bg-emerald-50 text-emerald-700 border-emerald-200': saveState === 'saved',
                        'bg-rose-50 text-rose-700 border-rose-200': saveState === 'error',
                        'bg-slate-100 text-slate-600 border-slate-200': saveState === 'idle'
                     }">
                    <span class="w-2 h-2 rounded-full"
                          :class="{
                            'bg-amber-500 animate-pulse': saveState === 'saving',
                            'bg-emerald-500': saveState === 'saved',
                            'bg-rose-500': saveState === 'error',
                            'bg-slate-400': saveState === 'idle'
                          }"></span>
                    <span x-show="saveState === 'saving'">Menyimpan...</span>
                    <span x-show="saveState === 'saved'" x-text="'Tersimpan ' + lastSavedLabel"></span>
                    <span x-show="saveState === 'error'">Gagal simpan</span>
                    <span x-show="saveState === 'idle'">Auto-save aktif</span>
                </div>

                <!-- Overall Progress Pill -->
                <div class="flex items-center gap-2 bg-slate-100 px-3 py-1.5 rounded-full border border-slate-200">
                    <div class="w-16 sm:w-24 h-2 bg-slate-200 rounded-full overflow-hidden">
                        <div class="h-full bg-brand transition-all duration-300 rounded-full"
                             :style="`width: ${registration.progress_percent || 0}%`"></div>
                    </div>
                    <span class="text-xs font-bold text-brand" x-text="(registration.progress_percent || 0) + '%'"></span>
                </div>
            </div>
        </div>
    </header>

    <!-- Loading State -->
    <div x-show="loading" class="max-w-3xl mx-auto px-4 py-24 text-center">
        <div class="inline-block w-10 h-10 border-4 border-[#003580] border-t-transparent rounded-full animate-spin mb-4"></div>
        <p class="text-sm font-medium text-slate-600">Memuat formulir registrasi properti...</p>
    </div>

    <!-- Error State -->
    <div x-show="!loading && loadError" x-cloak class="max-w-xl mx-auto px-4 py-20 text-center">
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-8">
            <div class="w-12 h-12 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mx-auto mb-4 font-bold text-xl">!</div>
            <h1 class="text-lg font-bold text-slate-900">Link Tidak Dapat Dibuka</h1>
            <p class="text-sm text-slate-600 mt-2" x-text="loadError"></p>
            <a href="<?= htmlspecialchars($baseUrl) ?>/" class="inline-block mt-6 px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold">
                Kembali ke Beranda
            </a>
        </div>
    </div>

    <!-- Main Single-Page Form Content -->
    <main x-show="!loading && !loadError" x-cloak class="max-w-7xl mx-auto px-4 sm:px-6 py-8">

        <!-- Status & Notification Banners -->
        <div class="space-y-4 mb-6">
            <!-- Admin Preview Mode Notice -->
            <div x-show="registration.is_preview" class="bg-indigo-50 border border-indigo-200 rounded-2xl px-5 py-3.5 flex items-center justify-between gap-3 no-print">
                <div class="text-xs text-indigo-900">
                    <strong>👁 Mode Live Preview Admin:</strong> Anda sedang melihat tampilan terkini formulir sesuai CMS Pertanyaan &amp; Branding. Input tidak disimpan ke database.
                </div>
                <button type="button" onclick="window.close()" class="px-3 py-1 rounded-lg bg-white border border-indigo-200 text-indigo-700 text-xs font-bold cursor-pointer">Tutup</button>
            </div>

            <!-- Submitted / Locked Banner -->
            <div x-show="registration.is_locked" class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 font-bold">✓</div>
                    <div>
                        <h2 class="font-bold text-emerald-900 text-base">
                            <span x-show="registration.status === 'verified'">Data Properti Telah Diverifikasi</span>
                            <span x-show="registration.status !== 'verified'">Formulir Berhasil Dikirim &amp; Terkunci</span>
                        </h2>
                        <p class="text-xs text-emerald-700 mt-1" x-text="settings.thankyou_message"></p>
                        <p class="text-[11px] text-emerald-600 mt-1">
                            Waktu pengiriman: <strong x-text="registration.submitted_at || '-'"></strong> · Mode Baca (Read-Only).
                        </p>
                    </div>
                </div>
                <button type="button" onclick="window.print()" class="no-print px-4 py-2 rounded-xl bg-white border border-emerald-300 text-emerald-800 hover:bg-emerald-100 text-xs font-semibold shrink-0 cursor-pointer">
                    Cetak / Simpan PDF
                </button>
            </div>

            <!-- Revision Needed Banner -->
            <div x-show="registration.status === 'revision_needed' && registration.revision_note" class="bg-amber-50 border border-amber-300 rounded-2xl p-5">
                <div class="font-bold text-amber-900 text-sm flex items-center gap-2">
                    <span>Catatan Revisi dari Tim Admin:</span>
                </div>
                <p class="text-sm text-amber-800 mt-1 whitespace-pre-line" x-text="registration.revision_note"></p>
            </div>

            <!-- Welcome & Admin Note Banner -->
            <div x-show="!registration.is_locked" class="bg-brand rounded-2xl p-6 text-white shadow-sm">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="text-xs uppercase tracking-wider text-white/75 font-semibold" x-text="settings.welcome_headline"></div>
                        <h1 class="text-xl sm:text-2xl font-bold mt-1">
                            Halo<span x-show="registration.client_name" x-text="', ' + registration.client_name"></span>!
                        </h1>
                        <p class="text-sm text-white/90 mt-1 max-w-2xl" x-text="settings.welcome_subtext"></p>
                    </div>
                    <div class="bg-white/10 border border-white/20 rounded-xl px-4 py-3 text-xs shrink-0">
                        <div class="text-white/75">Properti:</div>
                        <div class="font-bold text-sm text-white" x-text="registration.property_name"></div>
                    </div>
                </div>
                <div x-show="registration.admin_note" class="mt-4 pt-3 border-t border-white/20 text-xs text-white/90">
                    <strong>Catatan Pengantar:</strong> <span x-text="registration.admin_note"></span>
                </div>
            </div>

            <!-- Validation Errors Summary -->
            <div x-show="submitErrors.length > 0" class="bg-rose-50 border border-rose-200 rounded-2xl p-5 no-print">
                <h3 class="text-sm font-bold text-rose-900">Mohon lengkapi kolom wajib berikut sebelum mengirim:</h3>
                <ul class="mt-2 space-y-1 text-xs text-rose-700 list-disc list-inside max-h-40 overflow-y-auto">
                    <template x-for="(err, i) in submitErrors" :key="i">
                        <li>
                            <span class="font-semibold" x-text="'Bagian ' + err.section_code + ': '"></span>
                            <span x-text="err.label"></span>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        <!-- Mobile Quick Section Pills -->
        <div class="lg:hidden mb-6 overflow-x-auto pb-2 no-print">
            <div class="flex gap-2">
                <template x-for="sec in sections" :key="sec.id">
                    <button type="button" @click="scrollToSection(sec)"
                            class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap border transition cursor-pointer"
                            :class="activeSectionCode === sec.code ? 'bg-[#003580] text-white border-[#003580]' : 'bg-white text-slate-600 border-slate-200'">
                        <span x-text="sec.code + '. ' + sec.title"></span>
                    </button>
                </template>
            </div>
        </div>

        <!-- 2-Column Layout: Sticky Sidebar + Main Form Stream -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            <!-- Left Sticky Sidebar Navigator -->
            <aside class="hidden lg:block lg:col-span-4 xl:col-span-3 sticky top-24 no-print">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                    <div class="flex items-center justify-between px-2 mb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Navigasi Bagian</span>
                        <div class="text-[10px] space-x-1.5 text-slate-500">
                            <button type="button" @click="toggleAllSections(true)" class="hover:text-slate-900 font-semibold cursor-pointer">Buka</button>
                            <span>·</span>
                            <button type="button" @click="toggleAllSections(false)" class="hover:text-slate-900 font-semibold cursor-pointer">Tutup</button>
                        </div>
                    </div>
                    <nav class="space-y-1 max-h-[68vh] overflow-y-auto sidebar-scroll pr-1">
                        <template x-for="sec in sections" :key="sec.id">
                            <button type="button" @click="scrollToSection(sec)"
                                    class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-left transition cursor-pointer"
                                    :class="activeSectionCode === sec.code ? 'bg-blue-50 text-[#003580] font-semibold' : 'text-slate-600 hover:bg-slate-50'">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-6 h-6 rounded-lg text-xs font-bold flex items-center justify-center shrink-0"
                                          :class="getSectionCompletion(sec).complete ? 'bg-emerald-100 text-emerald-700' : (activeSectionCode === sec.code ? 'bg-[#003580] text-white' : 'bg-slate-100 text-slate-600')"
                                          x-text="getSectionCompletion(sec).complete ? '✓' : sec.code"></span>
                                    <span class="text-xs truncate" x-text="sec.title"></span>
                                </div>
                                <span class="text-[10px] font-medium text-slate-400 shrink-0"
                                      x-text="getSectionCompletion(sec).filled + '/' + getSectionCompletion(sec).total"></span>
                            </button>
                        </template>

                        <!-- Declaration link -->
                        <button type="button" @click="goToNextSection(sections.length)"
                                class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-left text-slate-600 hover:bg-slate-50 transition cursor-pointer">
                            <span class="w-6 h-6 rounded-lg text-xs font-bold flex items-center justify-center shrink-0 bg-amber-100 text-amber-700">J</span>
                            <span class="text-xs truncate">Pernyataan &amp; Tanda Tangan</span>
                        </button>
                    </nav>
                </div>
            </aside>

            <!-- Right Main Form Stream -->
            <div class="lg:col-span-8 xl:col-span-9 space-y-6">

                <template x-for="(sec, secIdx) in sections" :key="sec.id">
                    <section :id="'section-' + sec.code"
                             class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden print-break-inside-avoid">

                        <!-- Section Accordion Header -->
                        <div @click="openSections[sec.section_key] = !openSections[sec.section_key]; activeSectionCode = sec.code"
                             class="px-6 py-5 bg-slate-50/70 border-b border-slate-200 flex items-center justify-between gap-4 cursor-pointer select-none hover:bg-slate-100/70 transition">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-brand text-white font-bold flex items-center justify-center text-sm shrink-0 shadow-sm"
                                     x-text="sec.code"></div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h2 class="text-base sm:text-lg font-bold text-slate-900" x-text="sec.title"></h2>
                                        <span x-show="getSectionCompletion(sec).complete"
                                              class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold">
                                            ✓ Lengkap
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5" x-show="sec.description" x-text="sec.description"></p>
                                </div>
                            </div>
                            <span class="text-slate-400 text-sm font-bold shrink-0 no-print"
                                  x-text="openSections[sec.section_key] ? '−' : '+'"></span>
                        </div>

                        <!-- Section Body -->
                        <div x-show="openSections[sec.section_key]" x-transition class="p-6 space-y-6">

                            <!-- Special GPS Helper Banner for Section B (property_info) -->
                            <div x-show="sec.section_key === 'property_info' && !registration.is_locked"
                                 class="bg-blue-50/70 border border-blue-200 rounded-xl p-4 no-print">
                                <div class="text-xs font-bold text-[#003580] mb-2">Alat Bantu Koordinat GPS (Opsional)</div>
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <input type="text" x-model="gmapsInput" placeholder="Paste link Google Maps properti di sini..."
                                           class="flex-1 rounded-xl border border-blue-200 bg-white px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    <button type="button" @click="parseGmapsUrl()"
                                            class="px-3.5 py-2 rounded-xl bg-[#003580] text-white text-xs font-semibold hover:bg-blue-900 cursor-pointer shrink-0">
                                        Ambil dari Link
                                    </button>
                                    <button type="button" @click="detectMyLocation()"
                                            class="px-3.5 py-2 rounded-xl bg-white border border-blue-300 text-[#003580] text-xs font-semibold hover:bg-blue-50 cursor-pointer shrink-0">
                                        Gunakan GPS Saya
                                    </button>
                                </div>
                                <p x-show="gpsMessage" class="text-[11px] text-blue-800 mt-1.5 font-medium" x-text="gpsMessage"></p>
                            </div>

                            <!-- ========================================== -->
                            <!-- TYPE 1: ROOM REPEATER (Section C)          -->
                            <!-- ========================================== -->
                            <template x-if="sec.section_type === 'room_repeater'">
                                <div class="space-y-5">
                                    <template x-for="(room, rIdx) in rooms" :key="room.uid">
                                        <div class="rounded-2xl border border-slate-200 bg-slate-50/40 p-5">
                                            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-4 border-b border-slate-200">
                                                <div class="font-bold text-sm text-[#003580]">
                                                    Tipe Kamar / Unit #<span x-text="rIdx + 1"></span>
                                                    <span x-show="room.room_name" class="text-slate-600 font-medium" x-text="'— ' + room.room_name"></span>
                                                </div>
                                                <div class="flex items-center gap-2 no-print" x-show="!registration.is_locked">
                                                    <button type="button" @click="duplicateRoom(rIdx)"
                                                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium cursor-pointer">
                                                        Duplikat
                                                    </button>
                                                    <button type="button" x-show="rooms.length > 1" @click="removeRoom(rIdx)"
                                                            class="px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 text-xs font-medium cursor-pointer">
                                                        Hapus
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                                <template x-for="q in sec.questions" :key="q.id">
                                                    <div :class="`md:col-span-${q.column_span || 6}`" :id="`field-room_${rIdx}_${q.field_key}`">
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                                            <span x-text="q.label"></span>
                                                            <span x-show="q.is_required" class="text-rose-600">*</span>
                                                        </label>

                                                        <template x-if="q.field_type === 'textarea'">
                                                            <textarea rows="2" class="form-input"
                                                                      :class="{'field-error-ring': errorFieldKeys[`room_${rIdx}_${q.field_key}`]}"
                                                                      :disabled="registration.is_locked"
                                                                      :placeholder="q.placeholder || ''"
                                                                      x-model="room[q.field_key]"
                                                                      @input="clearError(`room_${rIdx}_${q.field_key}`); scheduleAutoSave()"></textarea>
                                                        </template>

                                                        <template x-if="q.field_type === 'radio_cards'">
                                                            <div class="flex flex-wrap gap-2">
                                                                <template x-for="opt in q.options" :key="opt">
                                                                    <button type="button"
                                                                            :disabled="registration.is_locked"
                                                                            @click="room[q.field_key] = opt; scheduleAutoSave()"
                                                                            class="px-3.5 py-2 rounded-xl border text-xs font-semibold transition cursor-pointer"
                                                                            :class="room[q.field_key] === opt ? 'bg-[#003580] text-white border-[#003580]' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'"
                                                                            x-text="opt"></button>
                                                                </template>
                                                            </div>
                                                        </template>

                                                        <template x-if="q.field_type !== 'textarea' && q.field_type !== 'radio_cards'">
                                                            <input :type="q.field_type === 'number' ? 'number' : 'text'"
                                                                   class="form-input"
                                                                   :class="{'field-error-ring': errorFieldKeys[`room_${rIdx}_${q.field_key}`]}"
                                                                   :disabled="registration.is_locked"
                                                                   :placeholder="q.placeholder || ''"
                                                                   x-model="room[q.field_key]"
                                                                   @input="clearError(`room_${rIdx}_${q.field_key}`); scheduleAutoSave()">
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <button type="button" x-show="!registration.is_locked" @click="addRoom()"
                                            class="no-print w-full py-3 rounded-xl border-2 border-dashed border-blue-300 bg-blue-50/40 hover:bg-blue-50 text-[#003580] font-semibold text-sm transition cursor-pointer">
                                        + Tambah Tipe Kamar / Unit Lainnya
                                    </button>
                                </div>
                            </template>

                            <!-- ========================================== -->
                            <!-- TYPE 2: AUTO-SYNCED RATE TABLE (Section F) -->
                            <!-- ========================================== -->
                            <template x-if="sec.section_type === 'rate_table'">
                                <div class="space-y-6">
                                    <div class="rounded-xl border border-slate-200 overflow-hidden">
                                        <div class="bg-slate-50 px-4 py-3 border-b border-slate-200 flex items-center justify-between">
                                            <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Harga Dasar Per Tipe Kamar (Sinkron dari Bagian C)</span>
                                            <span class="text-[11px] text-slate-500" x-text="'Mata uang: ' + (answers.main_currency || 'IDR')"></span>
                                        </div>
                                        <div class="overflow-x-auto">
                                            <table class="w-full text-left text-xs">
                                                <thead class="bg-white border-b border-slate-200 text-slate-500">
                                                    <tr>
                                                        <th class="px-4 py-3 font-semibold">Tipe Kamar / Unit</th>
                                                        <th class="px-4 py-3 font-semibold">Harga Dasar / Malam</th>
                                                        <th class="px-4 py-3 font-semibold">Termasuk Sarapan?</th>
                                                        <th class="px-4 py-3 font-semibold">Unit Dijual</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100 bg-white">
                                                    <template x-for="(room, idx) in rooms" :key="room.uid">
                                                        <tr>
                                                            <td class="px-4 py-3 font-semibold text-slate-800">
                                                                <span x-text="room.room_name || ('Tipe Kamar #' + (idx + 1))"></span>
                                                            </td>
                                                            <td class="px-4 py-3">
                                                                <input type="text" inputmode="numeric" class="form-input !py-1.5"
                                                                       :disabled="registration.is_locked"
                                                                       placeholder="Contoh: 1.500.000"
                                                                       :value="formatNumber(rates[room.uid]?.base_price)"
                                                                       @input="if(!rates[room.uid]) rates[room.uid]={}; rates[room.uid].base_price = $event.target.value.replace(/\D/g, ''); $event.target.value = formatNumber(rates[room.uid].base_price); scheduleAutoSave()">
                                                            </td>
                                                            <td class="px-4 py-3">
                                                                <div class="inline-flex rounded-lg border border-slate-200 overflow-hidden">
                                                                    <button type="button" :disabled="registration.is_locked"
                                                                            @click="if(!rates[room.uid]) rates[room.uid]={}; rates[room.uid].breakfast='Ya'; scheduleAutoSave()"
                                                                            class="px-3 py-1.5 text-xs font-semibold cursor-pointer"
                                                                            :class="rates[room.uid]?.breakfast === 'Ya' ? 'bg-[#003580] text-white' : 'bg-white text-slate-600'">Ya</button>
                                                                    <button type="button" :disabled="registration.is_locked"
                                                                            @click="if(!rates[room.uid]) rates[room.uid]={}; rates[room.uid].breakfast='Tidak'; scheduleAutoSave()"
                                                                            class="px-3 py-1.5 text-xs font-semibold cursor-pointer border-l border-slate-200"
                                                                            :class="rates[room.uid]?.breakfast === 'Tidak' ? 'bg-slate-700 text-white' : 'bg-white text-slate-600'">Tidak</button>
                                                                </div>
                                                            </td>
                                                            <td class="px-4 py-3 w-28">
                                                                <input type="number" min="0" class="form-input !py-1.5"
                                                                       :disabled="registration.is_locked"
                                                                       x-model="rates[room.uid].allotment"
                                                                       @input="scheduleAutoSave()">
                                                            </td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- ========================================== -->
                            <!-- STANDARD & RATE GENERAL QUESTIONS          -->
                            <!-- ========================================== -->
                            <template x-if="sec.section_type !== 'room_repeater'">
                                <div class="space-y-6">
                                    <template x-for="(grp, gIdx) in groupQuestions(sec.questions)" :key="gIdx">
                                        <div>
                                            <h3 x-show="grp.label"
                                                class="text-xs font-bold uppercase tracking-wider text-slate-500 pb-2 mb-4 border-b border-slate-200"
                                                x-text="grp.label"></h3>

                                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                                <template x-for="q in grp.items" :key="q.id">
                                                    <div :class="`md:col-span-${q.column_span || 6}`" :id="`field-${q.field_key}`">

                                                        <!-- Facility Toggle Chip -->
                                                        <template x-if="q.field_type === 'facility_toggle'">
                                                            <div class="flex items-center justify-between gap-2 p-3 rounded-xl border transition"
                                                                 :class="answers[q.field_key] === 'Ada' ? 'border-emerald-300 bg-emerald-50/40' : 'border-slate-200 bg-white'">
                                                                <span class="text-xs font-semibold text-slate-800" x-text="q.label"></span>
                                                                <div class="inline-flex rounded-lg border border-slate-200 overflow-hidden shrink-0">
                                                                    <button type="button" :disabled="registration.is_locked"
                                                                            @click="answers[q.field_key] = 'Ada'; clearError(q.field_key); scheduleAutoSave()"
                                                                            class="px-2.5 py-1 text-[11px] font-bold cursor-pointer transition"
                                                                            :class="answers[q.field_key] === 'Ada' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-500 hover:bg-slate-50'">Ada</button>
                                                                    <button type="button" :disabled="registration.is_locked"
                                                                            @click="answers[q.field_key] = 'Tidak'; clearError(q.field_key); scheduleAutoSave()"
                                                                            class="px-2.5 py-1 text-[11px] font-bold cursor-pointer border-l border-slate-200 transition"
                                                                            :class="answers[q.field_key] === 'Tidak' ? 'bg-slate-700 text-white' : 'bg-white text-slate-500 hover:bg-slate-50'">Tidak</button>
                                                                </div>
                                                            </div>
                                                        </template>

                                                        <!-- Document Item (Status + Note + Upload File) -->
                                                        <template x-if="q.field_type === 'document_item'">
                                                            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/40 space-y-3">
                                                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                                                    <div>
                                                                        <div class="text-xs font-bold text-slate-800" x-text="q.label"></div>
                                                                        <div class="text-[11px] text-slate-500" x-show="q.help_text" x-text="q.help_text"></div>
                                                                    </div>
                                                                    <div class="inline-flex rounded-lg border border-slate-200 overflow-hidden shrink-0 bg-white">
                                                                        <button type="button" :disabled="registration.is_locked"
                                                                                @click="answers[q.field_key].available = 'Ya'; scheduleAutoSave()"
                                                                                class="px-3 py-1.5 text-xs font-semibold cursor-pointer"
                                                                                :class="answers[q.field_key]?.available === 'Ya' ? 'bg-emerald-600 text-white' : 'text-slate-600'">Tersedia</button>
                                                                        <button type="button" :disabled="registration.is_locked"
                                                                                @click="answers[q.field_key].available = 'Tidak'; scheduleAutoSave()"
                                                                                class="px-3 py-1.5 text-xs font-semibold border-l border-slate-200 cursor-pointer"
                                                                                :class="answers[q.field_key]?.available === 'Tidak' ? 'bg-slate-700 text-white' : 'text-slate-600'">Belum Ada</button>
                                                                    </div>
                                                                </div>

                                                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                                                                    <div class="sm:col-span-7">
                                                                        <input type="text" class="form-input !py-2 text-xs"
                                                                               :disabled="registration.is_locked"
                                                                               :placeholder="q.placeholder || 'Nomor / keterangan dokumen'"
                                                                               x-model="answers[q.field_key].note"
                                                                               @input="scheduleAutoSave()">
                                                                    </div>
                                                                    <div class="sm:col-span-5 no-print" x-show="!registration.is_locked">
                                                                        <label class="flex items-center justify-center gap-2 px-3 py-2 rounded-xl border border-blue-300 bg-white hover:bg-blue-50 text-[#003580] text-xs font-semibold cursor-pointer transition">
                                                                            <span x-show="uploadingField !== q.field_key">📎 Upload PDF / Foto</span>
                                                                            <span x-show="uploadingField === q.field_key">Mengupload...</span>
                                                                            <input type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                                                                   @change="uploadDocument(q.field_key, $event)">
                                                                        </label>
                                                                    </div>
                                                                </div>

                                                                <!-- Uploaded Files List with Image Thumbnail Preview -->
                                                                <div x-show="(files[q.field_key] || []).length > 0" class="space-y-1.5 pt-1">
                                                                    <template x-for="f in (files[q.field_key] || [])" :key="f.id">
                                                                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-white border border-emerald-200 text-xs">
                                                                            <a :href="SITE_BASE + '/' + f.relative_path" target="_blank"
                                                                               class="flex items-center gap-2.5 text-emerald-700 font-medium hover:underline truncate">
                                                                                <template x-if="(f.mime_type || '').startsWith('image/')">
                                                                                    <img :src="SITE_BASE + '/' + f.relative_path" class="w-8 h-8 rounded object-cover border border-slate-200 shrink-0">
                                                                                </template>
                                                                                <template x-if="!(f.mime_type || '').startsWith('image/')">
                                                                                    <span class="text-base">📄</span>
                                                                                </template>
                                                                                <span class="truncate" x-text="f.original_name"></span>
                                                                                <span class="text-slate-400 text-[10px] shrink-0" x-text="'(' + formatBytes(f.file_size) + ')'"></span>
                                                                            </a>
                                                                            <button type="button" x-show="!registration.is_locked"
                                                                                    @click="deleteDocument(q.field_key, f.id)"
                                                                                    class="text-rose-600 hover:text-rose-800 font-bold px-1.5 cursor-pointer no-print">✕</button>
                                                                        </div>
                                                                    </template>
                                                                </div>
                                                            </div>
                                                        </template>

                                                        <!-- Photo Checklist Item -->
                                                        <template x-if="q.field_type === 'photo_checklist'">
                                                            <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2">
                                                                <div class="flex items-center justify-between gap-2">
                                                                    <span class="text-xs font-semibold text-slate-800" x-text="q.label"></span>
                                                                    <div class="inline-flex rounded-lg border border-slate-200 overflow-hidden shrink-0">
                                                                        <button type="button" :disabled="registration.is_locked"
                                                                                @click="answers[q.field_key].status = 'Ada'; scheduleAutoSave()"
                                                                                class="px-2.5 py-1 text-[11px] font-bold cursor-pointer"
                                                                                :class="answers[q.field_key]?.status === 'Ada' ? 'bg-emerald-600 text-white' : 'text-slate-500'">Ada</button>
                                                                        <button type="button" :disabled="registration.is_locked"
                                                                                @click="answers[q.field_key].status = 'Belum'; scheduleAutoSave()"
                                                                                class="px-2.5 py-1 text-[11px] font-bold border-l border-slate-200 cursor-pointer"
                                                                                :class="answers[q.field_key]?.status === 'Belum' ? 'bg-amber-600 text-white' : 'text-slate-500'">Belum</button>
                                                                    </div>
                                                                </div>
                                                                <input type="text" class="form-input !py-1.5 text-xs"
                                                                       :disabled="registration.is_locked"
                                                                       :placeholder="q.placeholder || 'Nama folder / catatan'"
                                                                       x-model="answers[q.field_key].note"
                                                                       @input="scheduleAutoSave()">
                                                            </div>
                                                        </template>

                                                        <!-- All Standard Labelled Field Types -->
                                                        <template x-if="!['facility_toggle', 'document_item', 'photo_checklist'].includes(q.field_type)">
                                                            <div>
                                                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                                                    <span x-text="q.label"></span>
                                                                    <span x-show="q.is_required" class="text-rose-600">*</span>
                                                                </label>

                                                                <!-- Textarea -->
                                                                <template x-if="q.field_type === 'textarea'">
                                                                    <textarea rows="3" class="form-input"
                                                                              :class="{'field-error-ring': errorFieldKeys[q.field_key]}"
                                                                              :disabled="registration.is_locked"
                                                                              :placeholder="q.placeholder || ''"
                                                                              x-model="answers[q.field_key]"
                                                                              @input="clearError(q.field_key); scheduleAutoSave()"></textarea>
                                                                </template>

                                                                <!-- Select -->
                                                                <template x-if="q.field_type === 'select'">
                                                                    <select class="form-input"
                                                                            :class="{'field-error-ring': errorFieldKeys[q.field_key]}"
                                                                            :disabled="registration.is_locked"
                                                                            x-model="answers[q.field_key]"
                                                                            @change="clearError(q.field_key); scheduleAutoSave()">
                                                                        <option value="">-- Pilih --</option>
                                                                        <template x-for="opt in q.options" :key="opt">
                                                                            <option :value="opt" x-text="opt"></option>
                                                                        </template>
                                                                    </select>
                                                                </template>

                                                                <!-- Radio Cards -->
                                                                <template x-if="q.field_type === 'radio_cards'">
                                                                    <div class="flex flex-wrap gap-2.5">
                                                                        <template x-for="opt in q.options" :key="opt">
                                                                            <button type="button"
                                                                                    :disabled="registration.is_locked"
                                                                                    @click="answers[q.field_key] = opt; clearError(q.field_key); scheduleAutoSave()"
                                                                                    class="px-4 py-2.5 rounded-xl border text-xs font-semibold transition cursor-pointer"
                                                                                    :class="{
                                                                                        'bg-[#003580] text-white border-[#003580] shadow-sm': answers[q.field_key] === opt,
                                                                                        'bg-white text-slate-700 border-slate-300 hover:bg-slate-50': answers[q.field_key] !== opt,
                                                                                        'field-error-ring': errorFieldKeys[q.field_key]
                                                                                    }"
                                                                                    x-text="opt"></button>
                                                                        </template>
                                                                    </div>
                                                                </template>

                                                                <!-- Checkbox Group -->
                                                                <template x-if="q.field_type === 'checkbox_group'">
                                                                    <div class="flex flex-wrap gap-2">
                                                                        <template x-for="opt in q.options" :key="opt">
                                                                            <button type="button"
                                                                                    :disabled="registration.is_locked"
                                                                                    @click="toggleCheckbox(q.field_key, opt)"
                                                                                    class="px-3 py-2 rounded-xl border text-xs font-medium transition cursor-pointer flex items-center gap-1.5"
                                                                                    :class="(answers[q.field_key] || []).includes(opt) ? 'bg-blue-50 text-[#003580] border-blue-400 font-semibold' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'">
                                                                                <span x-text="(answers[q.field_key] || []).includes(opt) ? '☑' : '☐'"></span>
                                                                                <span x-text="opt"></span>
                                                                            </button>
                                                                        </template>
                                                                    </div>
                                                                </template>

                                                                <!-- Standard Input (text, email, phone, url, number, date, time) -->
                                                                <template x-if="!['textarea', 'select', 'radio_cards', 'checkbox_group'].includes(q.field_type)">
                                                                    <input :type="q.field_type === 'phone' ? 'tel' : q.field_type"
                                                                           class="form-input"
                                                                           :class="{'field-error-ring': errorFieldKeys[q.field_key]}"
                                                                           :disabled="registration.is_locked"
                                                                           :placeholder="q.placeholder || ''"
                                                                           x-model="answers[q.field_key]"
                                                                           @input="clearError(q.field_key); scheduleAutoSave()">
                                                                </template>

                                                                <p x-show="q.help_text" class="text-[11px] text-slate-500 mt-1" x-text="q.help_text"></p>
                                                            </div>
                                                        </template>

                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <!-- Footer Next Button -->
                            <div class="pt-3 border-t border-slate-100 flex justify-end no-print">
                                <button type="button" @click="goToNextSection(secIdx)"
                                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer">
                                    Lanjut ke Bagian Berikutnya ↓
                                </button>
                            </div>
                        </div>
                    </section>
                </template>

                <!-- SECTION J (Public Declaration & E-Signature) -->
                <section id="section-declaration" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden print-break-inside-avoid">
                    <div class="px-6 py-5 bg-amber-50/70 border-b border-amber-200 flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-amber-500 text-white font-bold flex items-center justify-center text-sm shrink-0">J</div>
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-slate-900">Catatan Tambahan, Pernyataan &amp; Tanda Tangan</h2>
                            <p class="text-xs text-slate-600">Tahap akhir sebelum mengirimkan formulir ke tim registrasi kami.</p>
                        </div>
                    </div>

                    <div class="p-6 space-y-5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Tambahan Pengisi (Opsional)</label>
                            <textarea rows="3" class="form-input"
                                      :disabled="registration.is_locked"
                                      placeholder="Tulis catatan atau informasi tambahan jika ada..."
                                      x-model="answers.client_additional_notes"
                                      @input="scheduleAutoSave()"></textarea>
                        </div>

                        <div class="bg-slate-50 rounded-xl border border-slate-200 p-4">
                            <p class="text-xs text-slate-700 leading-relaxed">
                                <strong>PERNYATAAN:</strong> Saya menyatakan bahwa informasi yang diisi dalam formulir ini benar sesuai kondisi dan dokumen yang tersedia. Saya memahami bahwa Booking.com dapat meminta informasi atau dokumen tambahan untuk verifikasi dan aktivasi properti.
                            </p>
                            <label class="mt-3 flex items-center gap-2.5 text-xs font-semibold text-slate-800 cursor-pointer" x-show="!registration.is_locked">
                                <input type="checkbox" x-model="agreedStatement" class="w-4 h-4 rounded border-slate-300 text-[#003580]">
                                <span>Saya menyetujui pernyataan di atas dan siap mengirimkan formulir ini.</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div id="field-declarant_name">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Nama Lengkap Pengisi Formulir <span class="text-rose-600">*</span>
                                </label>
                                <input type="text" class="form-input"
                                       :class="{'field-error-ring': errorFieldKeys['declarant_name']}"
                                       :disabled="registration.is_locked"
                                       placeholder="Nama lengkap penanggung jawab"
                                       x-model="declarantName"
                                       @input="clearError('declarant_name'); scheduleAutoSave()">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Pengisian</label>
                                <input type="date" class="form-input"
                                       :disabled="registration.is_locked"
                                       x-model="declarantDate"
                                       @input="scheduleAutoSave()">
                            </div>
                        </div>

                        <!-- Digital Signature Pad -->
                        <div id="field-declarant_signature">
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-semibold text-slate-700">
                                    Tanda Tangan Digital Pengisi <span class="text-rose-600">*</span>
                                </label>
                                <button type="button" x-show="!registration.is_locked" @click="clearSignature()"
                                        class="text-xs text-rose-600 hover:underline font-semibold cursor-pointer no-print">
                                    Ulangi Tanda Tangan
                                </button>
                            </div>
                            <div class="rounded-xl border border-slate-300 bg-white overflow-hidden"
                                 :class="{'field-error-ring': errorFieldKeys['declarant_signature']}">
                                <canvas id="declarant-sig-canvas" class="w-full h-44 signature-canvas"></canvas>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1" x-show="!registration.is_locked">
                                Gunakan jari (layar sentuh) atau mouse untuk menandatangani kotak di atas.
                            </p>
                        </div>

                        <!-- Submit Action -->
                        <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4 no-print"
                             x-show="!registration.is_locked">
                            <p class="text-xs text-slate-500">
                                Setelah dikirim, formulir akan terkunci otomatis untuk proses verifikasi oleh tim kami.
                            </p>
                            <button type="button" @click="submitForm()" :disabled="submitting || registration.is_preview"
                                    class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-brand hover:opacity-95 disabled:opacity-60 text-white font-bold text-sm shadow-md transition cursor-pointer">
                                <span x-show="!submitting">Kirim Formulir Registrasi →</span>
                                <span x-show="submitting">Mengirim Data...</span>
                            </button>
                        </div>
                    </div>
                </section>

            </div>
        </div>
    </main>

    <!-- Floating WhatsApp Help Widget (Configured from Admin Branding Settings) -->
    <a x-show="!loading && settings.support_whatsapp" x-cloak
       :href="getSupportWaUrl()" target="_blank"
       class="no-print fixed bottom-5 right-5 z-40 flex items-center gap-2 px-4 py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-lg transition">
        <span>💬</span>
        <span x-text="settings.support_label || 'Butuh Bantuan?'"></span>
    </a>
</body>
</html>
