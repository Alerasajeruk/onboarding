# BLUEPRINT & EXECUTION PHASES: Property Registration System + Dynamic CMS

> **Target Deployment:** Hostinger Web Hosting (Shared / Business / Cloud hPanel — `public_html`)  
> **Reference Source:** `Property_Registration_Requirement_Form.docx` (Booking.com Property Data Requirement — Sections A–J)  
> **Document Purpose:** Master engineering specification and step-by-step execution guide designed so **any AI Coding Agent or Developer** can build, test, and deploy the system cleanly phase by phase without ambiguity.

---

## 1. Executive Summary & Product Vision

Aplikasi ini adalah **Single-Page Interactive Property Registration Portal & Lightweight Backend CMS** untuk pengumpulan data dan dokumen onboarding properti (hotel, villa, resort, guest house, cabin) sebelum didaftarkan ke OTA (Booking.com).

### Core Workflows
1. **Admin membuat Link Registrasi Baru** di CMS untuk sebuah properti (misal: *"Villa Sinar Canggu"*) → sistem men-generate **Unique Token Link** (contoh: `https://domain.com/r/villa-sinar-canggu-8f3a2b1c`).
2. **Pemilik Properti membuka Link tersebut** → disajikan **1 halaman form elegan & interaktif** (tanpa pindah-pindah halaman yang membingungkan), dilengkapi:
   - Navigasi section sticky & indikator progres pengisian (`0%` – `100%`).
   - **Auto-Save Draft otomatis** ke server setiap ada perubahan (aman jika browser/HP tertutup; bisa dilanjutkan kapan saja melalui link yang sama).
   - **Dynamic Repeater Tipe Kamar** (Bagian C) yang otomatis tersinkronisasi ke **Tabel Harga Dasar & Rate Plan** (Bagian F).
   - **Upload Dokumen Legalitas langsung** (KTP/Paspor, Akta/Badan Usaha, NIB, NPWP, Bukti Kepemilikan) + **Input Link Google Drive** untuk folder foto beresolusi tinggi (Bagian E).
   - **Conditional Logic** (contoh: detail Channel Manager di Bagian I hanya muncul jika menjawab *"Ya"*).
   - **Digital E-Signature Pad** (tanda tangan langsung di layar sentuh/mouse) sebelum *Final Submit*.
3. **Setelah Submit**, form otomatis terkunci (*Read-Only* bagi pemilik properti, namun Admin bisa *Unlock / Request Revision* dari CMS).
4. **Admin memeriksa hasil inputan di CMS**:
   - Melihat seluruh jawaban dan mendownload dokumen legalitas yang diupload.
   - Mengisi **Checklist Pemeriksaan Akhir & Tanda Tangan Pemeriksa/Supervisor** (Bagian J internal).
   - Mencetak tampilan **Print / Save as PDF** yang rapi atau **Export ke Excel/CSV**.
5. **Dynamic Question CMS**:
   - Admin dapat **Menambah, Mengedit, Mengubah Urutan (Drag & Drop), Menonaktifkan, atau Menghapus** Section maupun Pertanyaan kapan saja tanpa menyentuh kode program.

---

## 2. Architecture & Tech Stack Specification

Dipilih khusus agar **100% plug-and-play di Hostinger hPanel (`public_html`)** tanpa membutuhkan SSH root, Node daemon/PM2, atau build pipeline di server, namun tetap memiliki UX sekelas SPA modern:

| Layer | Technology | Rationale |
| :--- | :--- | :--- |
| **Backend Runtime** | **PHP 8.1+** (Native OOP / Clean Modular API) | Jalan instan di semua paket Hostinger. Ringan, cepat, tanpa dependency Composer berat yang rawan konflik. |
| **Database** | **MySQL 8.0 / MariaDB 10.6+** (via `PDO`) + *Optional SQLite Fallback* | MySQL adalah database standar Hostinger hPanel. Driver `Database.php` mendukung switch `'mysql'` / `'sqlite'` sehingga agent juga mudah mengetes secara lokal. |
| **Frontend State & Reactivity** | **Alpine.js 3.x** + Vanilla Fetch API | Memberikan reaktivitas setara Vue/React (repeater kamar, conditional fields, live progress bar, debounced auto-save, modal CMS) dalam 1 file ringan tanpa perlu `npm run build` di Hostinger. |
| **Styling & UI** | **Tailwind CSS** (CDN Play / Prebuilt CSS) + Custom Hospitality Theme | Desain bersih, modern, responsif sempurna di mobile (HP pemilik villa) maupun desktop. |
| **Interactive Libraries** | **Signature Pad** (HTML5 Canvas), **SortableJS** (CMS drag-drop reorder), **Lucide Icons** | Library ringan via CDN terpercaya (atau dibundle lokal di `/assets/vendor/`). |
| **Routing & Security** | Apache / LiteSpeed `.htaccess` | Clean URLs (`/r/{slug-token}`, `/admin`), proteksi eksekusi script di `/uploads/`, dan proteksi file konfigurasi. |

---

## 3. Target Directory & File Structure

Agent yang mengeksekusi proyek ini **wajib** mengikuti struktur direktori berikut agar modular dan rapi:

```text
PROPERTY REG/
├── BLUEPRINT_AND_PHASES.md          # Dokumen blueprint & panduan eksekusi ini
├── .htaccess                        # Clean URL routing & security headers untuk Hostinger
├── index.php                        # Landing/info singkat atau redirect aman + handler route /r/{token}
├── form.php                         # Halaman utama Single-Page Interactive Property Registration Form
├── install.php                      # 1-Click Web Installer & Database Seeder (auto-lock setelah selesai)
│
├── config/
│   ├── config.sample.php            # Template konfigurasi DB Hostinger & App URL
│   └── config.php                   # Konfigurasi aktif (dibuat oleh install.php atau manual)
│
├── core/
│   ├── Database.php                 # PDO Singleton (mendukung MySQL Hostinger & SQLite local test)
│   ├── Auth.php                     # Session authentication & CSRF token helper untuk Admin CMS
│   ├── Response.php                 # Standardized JSON response helper (`jsonSuccess`, `jsonError`)
│   ├── Uploader.php                 # Validasi MIME, ukuran, sanitasi nama file, simpan ke /uploads/
│   └── Seeder.php                   # Data awal lengkap Bagian A–J dari DOCX + akun Admin default
│
├── database/
│   └── schema.sql                   # Full MySQL / MariaDB DDL schema (siap import via phpMyAdmin juga)
│
├── api/
│   ├── form_load.php                # GET: Muat struktur form aktif + data draft berdasarkan token
│   ├── form_autosave.php            # POST: Auto-save jawaban draft, rooms, rates, & hitung progress %
│   ├── form_upload.php              # POST/DELETE: Upload atau hapus dokumen legalitas per token
│   ├── form_submit.php              # POST: Validasi field wajib, simpan e-signature, kunci registrasi
│   └── admin/
│       ├── auth.php                 # POST: Login / Logout admin
│       ├── registrations.php        # GET/POST/PUT/DELETE: Buat link baru, list, lock/unlock, hapus
│       ├── verification.php         # POST: Simpan checklist verifikasi supervisor & tanda tangan pemeriksa
│       ├── sections.php             # GET/POST/PUT/DELETE: CRUD kategori/section form
│       ├── questions.php            # GET/POST/PUT/DELETE: CRUD pertanyaan dinamis + reorder
│       └── export.php               # GET: Export data registrasi ke CSV / Excel-compatible UTF-8 BOM
│
├── admin/
│   ├── login.php                    # Halaman login Admin CMS
│   ├── index.php                    # Dashboard utama: Statistik, daftar Link Properti, modal Create Link
│   ├── submission.php               # Detail hasil inputan properti + Panel Verifikasi Supervisor (Bagian J)
│   ├── print.php                    # Tampilan cetak dokumen bersih (Print / Save as PDF A4)
│   └── builder.php                  # CMS Question & Section Builder (Add/Edit/Delete/Drag-Reorder)
│
├── assets/
│   ├── css/
│   │   └── app.css                  # Custom styling, animasi transisi, & `@media print` rules
│   └── js/
│       ├── form-app.js              # Alpine.js controller untuk Single-Page Form, Auto-save, Signature
│       └── admin-app.js             # Alpine.js controller untuk CMS Dashboard & Question Builder
│
└── uploads/
    ├── .htaccess                    # Wajib: `php_flag engine off` & blokir eksekusi `.php/.phar/.phtml`
    └── documents/                   # Penyimpanan file dokumen per folder `{registration_id}/`
```

---

## 4. Database Schema Specification (MySQL / MariaDB)

Gunakan engine `InnoDB` dan charset `utf8mb4_unicode_ci`. Untuk kolom JSON, gunakan tipe `LONGTEXT` agar kompatibel penuh baik di MySQL 8.0 maupun MariaDB versi lama di shared hosting, dengan validasi `json_encode`/`json_decode` di PHP.

### 4.1. Tabel `admins`
Menyimpan akun pengelola CMS.
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `username` VARCHAR(60) NOT NULL UNIQUE
- `password_hash` VARCHAR(255) NOT NULL *(gunakan `password_hash(..., PASSWORD_DEFAULT)`)*
- `full_name` VARCHAR(120) NOT NULL
- `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP

### 4.2. Tabel `form_sections`
Menyimpan daftar bagian form (default: Bagian A s/d J).
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `code` VARCHAR(10) NOT NULL *(contoh: `'A'`, `'B'`, ..., `'J'`)*
- `section_key` VARCHAR(60) NOT NULL UNIQUE *(contoh: `'owner_identity'`, `'property_info'`, `'room_types'`)*
- `title` VARCHAR(180) NOT NULL *(contoh: `'Identitas Pemilik / Badan Usaha'`)*
- `description` TEXT NULL *(instruksi pengisian di bawah judul section)*
- `icon` VARCHAR(50) DEFAULT `'building'` *(nama icon Lucide)*
- `section_type` ENUM('standard', 'room_repeater', 'rate_table', 'supervisor_only') NOT NULL DEFAULT `'standard'`
  - `'standard'`: Merender pertanyaan dinamis dari tabel `form_questions`.
  - `'room_repeater'`: Merender blok repeatable Tipe Kamar (namun daftar sub-pertanyaannya tetap diambil dari `form_questions` di section tersebut sehingga **tetap bisa diedit/ditambah dari CMS**!).
  - `'rate_table'`: Merender tabel harga dasar otomatis per tipe kamar dari Bagian C + pertanyaan umum Bagian F dari `form_questions`.
  - `'supervisor_only'`: Hanya tampil di halaman Admin Verification & Print PDF (tidak membingungkan pemilik properti), kecuali blok Pernyataan & Tanda Tangan Pemilik.
- `conditional_json` LONGTEXT NULL *(contoh: `{"field_key":"uses_channel_manager","operator":"equals","value":"Ya"}`)*
- `sort_order` INT NOT NULL DEFAULT 0
- `is_active` TINYINT(1) NOT NULL DEFAULT 1
- `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP

### 4.3. Tabel `form_questions`
Menyimpan seluruh butir pertanyaan yang dapat dikelola via CMS.
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `section_id` INT UNSIGNED NOT NULL *(FK ke `form_sections.id` ON DELETE CASCADE)*
- `group_label` VARCHAR(120) NULL *(sub-header opsional di dalam section, misal: `'Jam Operasional & Akses Tamu'` atau `'Dokumen yang Disiapkan'`)*
- `field_key` VARCHAR(100) NOT NULL UNIQUE *(slug unik, misal: `'owner_full_name'`, `'doc_ktp'`)*
- `label` VARCHAR(255) NOT NULL
- `placeholder` VARCHAR(255) NULL
- `help_text` VARCHAR(500) NULL
- `field_type` VARCHAR(40) NOT NULL
  - Tipe yang wajib didukung:
    1. `'text'` (Input teks 1 baris)
    2. `'textarea'` (Teks panjang multi-baris)
    3. `'number'` (Angka, mendukung suffix unit seperti `m²` atau `IDR`)
    4. `'email'` (Input email)
    5. `'phone'` (Nomor telepon / WhatsApp)
    6. `'url'` (Link website / Google Drive)
    7. `'date'` (Tanggal)
    8. `'time'` (Jam check-in / check-out, contoh `14:00`)
    9. `'select'` (Dropdown pilihan tunggal)
    10. `'radio_cards'` (Pilihan tunggal bergaya pill/card interaktif, misal `Ada / Tidak` atau `Ya / Tidak`)
    11. `'facility_toggle'` (Chip fasilitas interaktif klik `Ada` / `Tidak` dengan tampilan grid kompak)
    12. `'checkbox_group'` (Pilihan ganda multi-centang)
    13. `'document_item'` (Kombinasi khusus Bagian A: Status `Ya / Tidak`, Nomor/Keterangan teks, dan **Tombol Upload File Dokumen** dalam 1 baris elegan)
    14. `'photo_checklist'` (Kombinasi khusus Bagian E: Status `Ada / Belum` + Catatan/Nama file)
- `options_json` LONGTEXT NULL *(array JSON untuk opsi select/radio/checkbox, misal: `["Villa","Hotel","Resort","Guest House","Cabin","Lainnya"]`)*
- `is_required` TINYINT(1) NOT NULL DEFAULT 0
- `is_active` TINYINT(1) NOT NULL DEFAULT 1
- `column_span` TINYINT NOT NULL DEFAULT 6 *(Grid 12 kolom: `6` = setengah lebar desktop, `12` = lebar penuh, `4` = sepertiga)*
- `conditional_json` LONGTEXT NULL *(tampil hanya jika pertanyaan lain bernilai tertentu)*
- `sort_order` INT NOT NULL DEFAULT 0
- `is_system` TINYINT(1) NOT NULL DEFAULT 0 *(penanda field bawaan seed; tetap boleh diedit label/aktif/required-nya, dengan peringatan jika ingin dihapus)*
- `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP

### 4.4. Tabel `registrations`
Menyimpan setiap sesi/link pendaftaran properti beserta hasil inputannya.
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `token` VARCHAR(64) NOT NULL UNIQUE *(32-char hex acak kriptografis atau `{slug}-{12hex}` untuk URL)*
- `property_name` VARCHAR(180) NOT NULL *(nama awal yang diinput Admin saat membuat link; otomatis ter-update jika klien mengisi nama properti)*
- `client_name` VARCHAR(150) NULL *(nama pemilik/PIC untuk sapaan personal di header form)*
- `client_whatsapp` VARCHAR(40) NULL *(untuk tombol 1-klik kirim link via WhatsApp dari CMS)*
- `client_email` VARCHAR(150) NULL
- `admin_note` TEXT NULL *(catatan pengantar opsional yang tampil di banner atas form klien)*
- `status` ENUM('invited', 'draft', 'submitted', 'revision_needed', 'verified') NOT NULL DEFAULT `'invited'`
- `is_locked` TINYINT(1) NOT NULL DEFAULT 0 *(1 saat `submitted` atau `verified`; 0 saat `invited`, `draft`, `revision_needed`)*
- `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0
- `answers_json` LONGTEXT NULL *(key-value seluruh jawaban standard: `{"owner_full_name": "...", "doc_ktp": {"available":"Ya","note":"...","file_id":12}}`)*
- `rooms_json` LONGTEXT NULL *(array objek Tipe Kamar Bagian C: `[{"uid":"rm_1","room_name":"Deluxe Villa", ...}]`)*
- `rates_json` LONGTEXT NULL *(map/array harga per `uid` kamar Bagian F: `{"rm_1":{"base_price":1500000,"breakfast":"Ya","allotment":4}}`)*
- `declarant_name` VARCHAR(150) NULL
- `declarant_date` DATE NULL
- `declarant_signature` LONGTEXT NULL *(Data URL PNG Base64 dari Canvas E-Signature pengisi)*
- `submitted_at` DATETIME NULL
- `supervisor_name` VARCHAR(150) NULL
- `supervisor_date` DATE NULL
- `supervisor_checklist_json` LONGTEXT NULL *(hasil 7 poin pemeriksaan akhir Bagian J + kekurangan dokumen + tindak lanjut)*
- `supervisor_signature` LONGTEXT NULL *(Data URL PNG Base64 tanda tangan pemeriksa di CMS)*
- `verified_at` DATETIME NULL
- `revision_note` TEXT NULL *(pesan revisi dari Admin jika status dikembalikan ke `revision_needed`)*
- `first_opened_at` DATETIME NULL
- `last_autosave_at` DATETIME NULL
- `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
- `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 4.5. Tabel `registration_files`
Menyimpan metadata file dokumen legalitas yang diupload klien.
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `registration_id` INT UNSIGNED NOT NULL *(FK ke `registrations.id` ON DELETE CASCADE)*
- `field_key` VARCHAR(100) NOT NULL *(contoh: `'doc_ktp'`, `'doc_nib'`, `'doc_npwp'`)*
- `original_name` VARCHAR(255) NOT NULL
- `stored_name` VARCHAR(255) NOT NULL
- `relative_path` VARCHAR(350) NOT NULL
- `mime_type` VARCHAR(100) NOT NULL
- `file_size` INT UNSIGNED NOT NULL
- `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP

---

## 5. Complete Question & Section Seed Mapping (From DOCX)

Seeder (`core/Seeder.php`) **wajib** mengisi seluruh 10 bagian (**A s/d J**) persis sesuai dokumen `Property_Registration_Requirement_Form.docx`:

### Section A — Identitas Pemilik / Badan Usaha (`standard`)
- **Fields Identitas:**
  1. `owner_full_name` — Nama lengkap pemilik / penanggung jawab (`text`, required)
  2. `company_name` — Nama perusahaan / badan usaha (jika ada) (`text`)
  3. `owner_role` — Jabatan / hubungan dengan properti (`text`, placeholder: *Pemilik / Direktur / General Manager*)
  4. `owner_address` — Alamat lengkap pemilik / perusahaan (`textarea`, span 12)
  5. `owner_city_postal` — Kota, provinsi, kode pos, negara (`text`)
  6. `owner_whatsapp` — Nomor telepon / WhatsApp aktif (`phone`, required)
  7. `owner_email` — Email aktif (`email`, required)
  8. `company_website` — Website perusahaan (jika ada) (`url`)
  9. `owner_id_number` — Nomor identitas KTP / paspor (`text`)
  10. `owner_npwp_number` — NPWP (jika diminta) (`text`)
  11. `owner_nib_number` — NIB / nomor legalitas usaha (jika ada) (`text`)
  12. `alt_contact_info` — Nama kontak alternatif dan nomor telepon (`text`)
- **Sub-Group: Dokumen yang Disiapkan (`field_type = 'document_item'`, mendukung status Ya/Tidak + Keterangan + Upload PDF/JPG/PNG):**
  13. `doc_ktp` — KTP / paspor pemilik atau penanggung jawab
  14. `doc_company` — Dokumen badan usaha (jika dikelola perusahaan)
  15. `doc_nib` — NIB / izin usaha yang relevan (jika ada/diminta)
  16. `doc_npwp` — NPWP / informasi pajak (jika diminta)
  17. `doc_ownership` — Dokumen kepemilikan / pengelolaan properti (SHM / Kontrak Sewa / Surat Kuasa)

### Section B — Informasi Umum Properti (`standard`)
- **Fields Info Properti:**
  1. `property_display_name` — Nama properti yang akan ditampilkan (`text`, required)
  2. `accommodation_type` — Jenis akomodasi (`select`, required: *Villa, Hotel, Resort, Guest House, Cabin, Apartemen, Homestay, Lainnya*)
  3. `property_country` — Negara (`text`, default/placeholder: *Indonesia*)
  4. `property_province` — Provinsi (`text`, required)
  5. `property_city` — Kabupaten / kota (`text`, required)
  6. `property_district` — Kecamatan / area / kelurahan (`text`, required)
  7. `property_address` — Alamat lengkap properti (`textarea`, required, span 12)
  8. `property_postal_code` — Kode pos (`text`)
  9. `property_latitude` — Latitude (GPS) (`text`, placeholder: *-8.650000* + tombol helper *"Ambil Lokasi Saat Ini / Paste Google Maps"*)
  10. `property_longitude` — Longitude (GPS) (`text`, placeholder: *115.130000*)
  11. `property_phone` — Nomor telepon properti (`phone`)
  12. `property_email` — Email properti (`email`)
  13. `onsite_pic_name` — Nama PIC / contact person di lokasi (`text`, required)
  14. `spoken_languages` — Bahasa yang dapat dilayani (`checkbox_group` / `text`: *Bahasa Indonesia, Inggris, Mandarin, Lainnya*)
  15. `operating_since_year` — Tahun mulai beroperasi (`number`)
  16. `total_units_rooms` — Jumlah total unit / kamar (`number`, required)
- **Sub-Group: Jam Operasional & Akses Tamu:**
  17. `checkin_from` — Waktu check-in mulai (`time`, placeholder `14:00`, required)
  18. `checkin_until` — Batas waktu check-in (`time`, placeholder `22:00 / 24 Jam`)
  19. `checkout_time` — Waktu check-out (`time`, placeholder `12:00`, required)
  20. `reception_type` — Resepsionis (`select`: *24 Jam, Jam Terbatas, Tanpa Resepsionis / Self Check-in*)
  21. `arrival_key_instructions` — Instruksi kedatangan / akses kunci (`textarea`, span 12)
  22. `guest_emergency_contact` — Kontak darurat tamu (`text`)

### Section C — Detail Tipe Kamar / Unit (`room_repeater`)
Dapat ditambah dinamis (`+ Tambah Tipe Kamar / Unit`, minimal 1 blok aktif, bisa duplikat blok agar cepat):
1. `room_name` — Nama tipe kamar / unit (`text`, required, contoh: *One Bedroom Pool Villa*)
2. `room_count` — Jumlah unit dengan tipe ini (`number`, required)
3. `room_size_sqm` — Luas kamar / unit (m²) (`number`)
4. `bedroom_count` — Jumlah kamar tidur (`number`)
5. `bathroom_count` — Jumlah kamar mandi (`number`)
6. `max_adults` — Kapasitas maksimum dewasa (`number`, required)
7. `max_children` — Kapasitas maksimum anak (`number`)
8. `bed_configuration` — Konfigurasi tempat tidur (`text`, placeholder: *1 King Bed / 2 Twin Beds*)
9. `extrabed_info` — Extra bed tersedia? (ya/tidak; biaya) (`text`)
10. `has_private_pool` — Private pool? (`radio_cards`: *Ya, Tidak*)
11. `has_balcony_terrace` — Balkon / teras? (`radio_cards`: *Ya, Tidak*)
12. `room_view` — Pemandangan / view (`text`, placeholder: *Ocean View / Garden / Pool View*)
13. `room_amenities` — Fasilitas khusus dalam unit (`textarea`, span 12)
14. `room_notes` — Catatan tipe kamar (`textarea`, span 12)

### Section D — Fasilitas & Layanan Properti (`standard`)
- **18 Interactive Facility Toggles (`facility_toggle`: klik *Ada* / *Tidak*):**
  `fac_free_wifi` (Wi-Fi gratis), `fac_pool` (Kolam renang), `fac_free_parking` (Parkir gratis), `fac_ac` (AC), `fac_restaurant` (Restoran / dining), `fac_breakfast` (Sarapan), `fac_kitchen` (Dapur / kitchenette), `fac_laundry` (Laundry), `fac_housekeeping` (Housekeeping), `fac_airport_transfer` (Airport transfer), `fac_reception_24h` (Resepsionis 24 jam), `fac_security` (Keamanan), `fac_spa` (Spa / wellness), `fac_gym` (Gym / fitness), `fac_smoking_area` (Area merokok), `fac_family_friendly` (Fasilitas ramah keluarga), `fac_wheelchair` (Akses kursi roda), `fac_pets_allowed` (Hewan peliharaan diizinkan).
- **Detail Tambahan Fasilitas:**
  19. `other_facilities` — Fasilitas lain yang tersedia (`textarea`)
  20. `paid_services_rates` — Layanan berbayar dan tarifnya (`textarea`)
  21. `facility_operating_hours` — Jam operasional fasilitas (`text`)
  22. `facility_restrictions` — Informasi / batasan penggunaan fasilitas (`text`)

### Section E — Foto & Materi Visual (`standard`)
- **Input Utama Link Google Drive (di paling atas section & highlighted):**
  1. `photo_gdrive_link` — Folder / tautan Google Drive foto resolusi tinggi (`url`, required, span 8, dengan helper pengingat *"Pastikan akses link diset ke Anyone with the link can view"*)
  2. `photo_source_photographer` — Nama fotografer / sumber foto (`text`, span 4)
- **Checklist Ketersediaan 10 Kategori Foto (`photo_checklist`: Status `Ada / Belum` + Nama file / catatan):**
  3. `photo_hero` — Foto utama / hero properti
  4. `photo_exterior` — Tampak luar / exterior
  5. `photo_pool` — Kolam renang
  6. `photo_bedrooms` — Setiap tipe kamar tidur
  7. `photo_bathrooms` — Kamar mandi
  8. `photo_living` — Living room / ruang keluarga
  9. `photo_dining` — Dining area / restoran
  10. `photo_kitchen` — Dapur / kitchenette
  11. `photo_public_areas` — Fasilitas umum dan area pendukung
  12. `photo_surroundings` — Pemandangan / lingkungan sekitar

### Section F — Harga, Rate Plan & Inventori (`rate_table`)
- **Auto-Synced Room Pricing Table:** Otomatis membaca daftar Tipe Kamar dari Section C! Untuk setiap kamar menampilkan baris input:
  - Nama Tipe Kamar *(otomatis dari Section C)*
  - `base_price` — Harga dasar per malam (`number`)
  - `includes_breakfast` — Termasuk sarapan? (`Ya` / `Tidak`)
  - `units_for_sale` — Jumlah unit dijual (`number`, default menyalin `room_count`)
- **Fields Rate Plan Umum:**
  1. `main_currency` — Mata uang utama (`select`: *IDR, USD, EUR, AUD, Lainnya*, default `IDR`)
  2. `price_tax_explanation` — Harga termasuk pajak / biaya pelayanan? Jelaskan (`text`, placeholder: *Termasuk pajak 21% / Belum termasuk*)
  3. `additional_fees` — Biaya tambahan (extra bed / cleaning / lainnya) (`textarea`)
  4. `min_stay_nights` — Minimum length of stay (malam) (`number`, placeholder: *1*)
  5. `max_stay_nights` — Maximum length of stay (jika ada) (`number`)
  6. `high_season_period` — Periode harga khusus / high season (`textarea`)
  7. `low_season_period` — Periode harga khusus / low season (`textarea`)
  8. `allotment_notes` — Keterangan inventori / allotment (`textarea`, span 12)

### Section G — Kebijakan Reservasi & House Rules (`standard`)
1. `cancellation_policy` — Kebijakan pembatalan (`select`: *Flexible, Semi-Flexible, Non-Refundable, Custom / Lainnya*)
2. `free_cancellation_deadline` — Batas waktu pembatalan gratis (`text`, placeholder: *H-7 / 24 jam sebelum check-in*)
3. `noshow_policy` — Kebijakan no-show (`text`, placeholder: *Dikenakan biaya 100% malam pertama / total menginap*)
4. `accepted_payment_methods` — Metode pembayaran yang diterima (`checkbox_group`: *Transfer Bank, Kartu Kredit/Debit, Tunai di Properti, Virtual Account / QRIS, VCC Booking.com*)
5. `payment_collection_mode` — Pembayaran di properti atau online (`select`: *Payments by Booking.com (Online), Bayar di Properti, Kombinasi Keduanya*)
6. `damage_deposit_policy` — Deposit / jaminan kerusakan (jumlah dan ketentuan) (`text`)
7. `child_min_age_policy` — Kebijakan anak dan usia minimum check-in (`text`)
8. `extrabed_babycot_policy` — Kebijakan extra bed / baby cot (`text`)
9. `smoking_policy` — Kebijakan merokok (`text`)
10. `pet_policy` — Kebijakan hewan peliharaan (`text`)
11. `noise_party_policy` — Aturan kebisingan / acara / pesta (`text`)
12. `late_checkin_policy` — Ketentuan check-in terlambat (`text`)
13. `guest_id_requirement` — Ketentuan identitas tamu saat check-in (`text`)
14. `additional_house_rules` — House rules tambahan (`textarea`, span 12)

### Section H — Informasi Pembayaran & Rekening (`standard`)
1. `bank_account_holder` — Nama pemilik rekening (`text`, required)
2. `bank_name` — Nama bank (`text`, required)
3. `bank_account_number` — Nomor rekening (`text`, required)
4. `bank_branch` — Cabang bank (jika diperlukan) (`text`)
5. `bank_country` — Negara rekening (`text`, default: *Indonesia*)
6. `bank_currency` — Mata uang rekening (`select`: *IDR, USD, Lainnya*)
7. `bank_swift_code` — SWIFT / kode bank (jika diminta) (`text`)
8. `payee_name` — Nama penerima pembayaran (`text`)
9. `bank_holder_address` — Alamat pemilik rekening (jika diminta) (`textarea`, span 12)
10. `payment_notes` — Catatan pembayaran (`textarea`, span 12)

### Section I — Channel Manager / Sistem Distribusi (`standard` + Conditional Fields)
1. `uses_channel_manager` — Menggunakan Channel Manager? (`radio_cards`: *Ya*, *Tidak / Belum Ada*, required, span 12)
- *7 Field berikut memiliki `conditional_json` → hanya muncul dengan animasi smooth jika `uses_channel_manager == "Ya"`*:
  2. `cm_name` — Nama Channel Manager (`text`, contoh: *SiteMinder, STAAH, Cloudbeds, Channex, Little Hotelier*)
  3. `cm_property_id` — Property ID / Hotel ID (`text`)
  4. `cm_room_type_id` — Room ID / Room Type ID (`text`)
  5. `cm_rate_plan_id` — Rate Plan ID (`text`)
  6. `cm_pms_booking_engine` — Nama booking engine / PMS (`text`)
  7. `cm_support_contact` — Kontak support / account manager (`text`)
  8. `cm_connection_status` — Status koneksi Booking.com (`select`: *Belum Terkoneksi, Menunggu Mapping, Sudah Aktif*)

### Section J — Pernyataan Pengisi (Public Form) & Verifikasi Internal (Admin CMS Only)
- **Tampil di Halaman Form Klien (Bagian Penutup & Submit):**
  - `client_additional_notes` — Catatan tambahan dari pemilik/pengisi formulir (`textarea`, span 12)
  - Kotak Teks Pernyataan Resmi: *"Saya menyatakan bahwa informasi yang diisi dalam formulir ini benar sesuai kondisi dan dokumen yang tersedia. Saya memahami bahwa Booking.com dapat meminta informasi atau dokumen tambahan untuk verifikasi dan aktivasi properti."* + Checkbox Persetujuan.
  - `declarant_name` — Nama lengkap pengisi formulir (`text`, required)
  - `declarant_date` — Tanggal pengisian (`date`, auto-fill hari ini)
  - **Interactive Canvas E-Signature** — Tanda tangan digital pengisi (mendukung jari di layar HP & kursor mouse + tombol *Ulangi Tanda Tangan*).
- **Tampil Khusus di Admin CMS (`admin/submission.php` & Print PDF — `supervisor_only`):**
  - `supervisor_name` — Nama pemeriksa / supervisor
  - `supervisor_date` — Tanggal pemeriksaan
  - `missing_data_notes` — Kekurangan data / dokumen
  - `followup_pic_notes` — Tindak lanjut dan PIC
  - **7 Poin Pemeriksaan Akhir (`Lengkap` / `Belum`):**
    1. Data identitas dan kontak sudah diperiksa
    2. Alamat dan titik GPS sudah benar
    3. Jumlah unit dan kapasitas sudah sesuai
    4. Foto sesuai kondisi aktual
    5. Harga, kebijakan, dan fasilitas sudah disetujui
    6. Informasi pembayaran sudah diverifikasi
    7. Kesiapan Channel Manager sudah diperiksa (jika ada)
  - **Canvas E-Signature Pemeriksa / Supervisor** + Tombol **"Tandai Terverifikasi"** atau **"Minta Revisi ke Klien"**.

---

## 6. UI/UX & Aesthetic Blueprint

Untuk memastikan form **1 halaman** terasa mewah, ringan, dan tidak membuat user kewalahan:

1. **Color Palette & Typography:**
   - Font: `Plus Jakarta Sans` atau `Inter` (Google Fonts).
   - Primary Accent: **Hospitality Navy** (`#003580`) & **Royal Cobalt** (`#1D4ED8`) dengan aksen hangat **Amber Gold** (`#F59E0B`) untuk highlight penting, serta **Emerald** (`#10B981`) untuk indikator section selesai & auto-saved.
   - Surface: Background halaman `#F8FAFC`, Card putih bersih `#FFFFFF` dengan border halus `#E2E8F0` dan shadow lembut.
2. **Layout Single-Page Form (`form.php`):**
   - **Top Sticky Bar:** Logo/Brand, Nama Properti yang sedang didaftarkan, Progress Bar keseluruhan (`%`), dan **Live Auto-Save Pill** (*"Tersimpan otomatis 14:22"* / *"Menyimpan..."*).
   - **2-Column Desktop / 1-Column Mobile:**
     - **Kiri (Sticky Sidebar Navigator, 280px di Desktop):** Daftar Section A–J lengkap dengan badge jumlah field terisi / tanda centang hijau jika section sudah lengkap. Klik langsung *smooth-scroll* ke section tersebut.
     - **Kanan (Main Form Stream, max-width 860px):** Setiap Section berupa *Accordion Card* elegan (secara default semua terbuka atau bisa di-collapse/expand satu klik, dilengkapi tombol *"Lanjut ke Bagian Berikutnya ↓"* di kaki setiap card).
3. **Micro-Interactions:**
   - **Auto-Save Debounce:** Setiap perubahan input men-trigger auto-save `1500ms` setelah berhenti mengetik via `POST /api/form_autosave.php` tanpa mengganggu fokus kursor.
   - **GPS Helper di Bagian B:** Input Latitude/Longitude dilengkapi tombol *"Gunakan Titik GPS Saya"* (`navigator.geolocation`) dan parser pintar jika user mem-paste URL Google Maps (`@lat,lng`), otomatis mengekstrak angka Latitude & Longitude!
   - **Currency Formatter di Bagian F:** Input harga otomatis menampilkan pemisah ribuan (`1.500.000`) agar pemilik properti tidak salah ketik jumlah nol.
   - **Validation Scroll-to-Error:** Saat klik *Final Submit*, jika ada field wajib yang belum diisi, halaman otomatis *smooth-scroll* ke field pertama yang kosong, menyorotnya dengan ring merah lembut dan pesan bahasa Indonesia yang ramah.

---

## 7. Security & Hostinger Compatibility Standards

1. **Zero Command-Line Requirement on Hostinger:**
   - User cukup upload ZIP ke `public_html`, ekstrak, buat 1 MySQL Database di hPanel, lalu buka `https://domain.com/install.php`.
   - `install.php` akan mengecek permission folder `uploads/` & `config/`, mengetes koneksi MySQL, membuat seluruh tabel (`schema.sql`), menjalankan `Seeder.php` (Section A–J + akun admin pertama), menuliskan `config/config.php`, lalu mengunci dirinya sendiri (`config/installed.lock`).
2. **Upload Hardening (`core/Uploader.php` & `uploads/.htaccess`):**
   - Hanya izinkan ekstensi: `pdf`, `jpg`, `jpeg`, `png`, `webp`.
   - Validasi MIME sesungguhnya menggunakan `finfo_file(FILEINFO_MIME_TYPE)` (bukan sekadar `$_FILES['type']`).
   - Batas ukuran per file: `10 MB`.
   - Nama file disimpan dengan nama acak aman (`doc_{field_key}_{bin2hex(random_bytes(8))}.{ext}`), sedangkan nama asli disimpan di kolom `original_name`.
   - `uploads/.htaccess` wajib berisi penonaktifan eksekusi script PHP.
3. **Unpredictable Token URL:**
   - Format token registrasi: `{slug-nama-properti}-{16-char-random-hex}` (contoh: `villa-harmoni-ubud-9a4f21c8e3b07d12`). Mudah dikenali dari URL, tetapi mustahil ditebak orang luar.
4. **Admin Security:**
   - Session cookie `HttpOnly`, `SameSite=Lax`, regenerasi session ID saat login (`session_regenerate_id(true)`), dan header `X-CSRF-Token` pada seluruh endpoint `/api/admin/*`.

---

## 8. Phased Execution Plan (For AI Agents)

Proyek dibagi menjadi **6 Phase terstruktur**. Agent pelaksana dapat mengeksekusi satu per satu atau berurutan dalam satu sesi sambil memverifikasi *Checklist Definition of Done* di tiap akhir phase.

---

### PHASE 1: Core Infrastructure, Database Schema, Seeder & Hostinger Web Installer
**Goal:** Membangun fondasi backend PHP, abstraksi PDO (mendukung MySQL untuk Hostinger + SQLite untuk pengetesan lokal), skema database lengkap, seeder Bagian A–J, dan wizard instalasi `install.php`.

- **Files to Create:**
  - `.htaccess` & `uploads/.htaccess`
  - `config/config.sample.php`
  - `database/schema.sql`
  - `core/Database.php`, `core/Response.php`, `core/Auth.php`, `core/Uploader.php`, `core/Seeder.php`
  - `install.php`
- **Key Implementation Rules:**
  - Pastikan `Seeder.php` memuat **seluruh pertanyaan Bagian A s/d J** secara lengkap sesuai Section 5 dokumen ini (idempotent: tidak duplikat jika dijalankan ulang).
  - Buat `Database.php` mendukung `DB_DRIVER = 'mysql'` (default Hostinger) dan `'sqlite'` (fallback otomatis ke `database/local_dev.sqlite` jika diminta saat testing lokal tanpa MySQL).
- **Definition of Done (Phase 1):**
  - [ ] `schema.sql` valid tanpa syntax error untuk MySQL 8 / MariaDB 10.6.
  - [ ] `Seeder.php` memiliki 10 sections (A–J) dan >85 butir pertanyaan/item sesuai DOCX.
  - [ ] `install.php` dapat membuat tabel, membuat akun Admin awal, dan mengunci instalasi setelah selesai.

---

### PHASE 2: Public Form Backend APIs (Load, Auto-Save, Document Upload, Final Submit)
**Goal:** Menyediakan RESTful JSON endpoints yang cepat dan aman untuk halaman pendaftaran klien berdasarkan `token`.

- **Files to Create:**
  - `api/form_load.php`
  - `api/form_autosave.php`
  - `api/form_upload.php`
  - `api/form_submit.php`
- **Key Implementation Rules:**
  - `form_load.php`: Validasi `token`, catat `first_opened_at` dan ubah status `'invited'` → `'draft'` saat pertama kali dibuka. Kembalikan sections aktif, questions aktif, jawaban tersimpan, daftar file yang sudah terupload, serta status `is_locked`.
  - `form_autosave.php`: Tolak jika `is_locked == 1`. Simpan `answers_json`, `rooms_json`, `rates_json`, hitung `progress_percent` berdasarkan jumlah field `is_required` yang sudah terisi, update `property_name` jika `property_display_name` sudah diisi, dan update `last_autosave_at`.
  - `form_upload.php`: Handle `POST` multipart upload untuk `document_item` dan `DELETE` untuk menghapus file sebelum submit.
  - `form_submit.php`: Validasi semua field `is_required` yang aktif (memperhitungkan conditional logic agar field tersembunyi tidak dianggap wajib!), pastikan tanda tangan (`declarant_signature`) terisi, set `status = 'submitted'`, `is_locked = 1`, `submitted_at = NOW()`.
- **Definition of Done (Phase 2):**
  - [ ] Semua endpoint merespons dengan JSON bersih (`{success: true, data: ...}`) dan HTTP status code yang tepat.
  - [ ] File berbahaya (`.php`, `.exe`, >10MB) ditolak oleh `Uploader.php`.
  - [ ] Form yang sudah `is_locked = 1` tidak bisa ditimpa lewat `form_autosave.php` atau `form_upload.php`.

---

### PHASE 3: Single-Page Interactive Registration Form UI (`form.php`)
**Goal:** Membangun antarmuka halaman pengisian properti yang elegan, responsif (mobile-first & desktop luxury), dan super intuitif.

- **Files to Create:**
  - `index.php` (router bersih untuk `/r/{token}` serta tampilan halaman depan profesional jika diakses tanpa token)
  - `form.php`
  - `assets/css/app.css`
  - `assets/js/form-app.js`
- **Key Implementation Rules:**
  - Render seluruh tipe field dinamis dari database (`text`, `textarea`, `number`, `email`, `phone`, `url`, `date`, `time`, `select`, `radio_cards`, `facility_toggle`, `checkbox_group`, `document_item`, `photo_checklist`).
  - Implementasikan **Dynamic Room Repeater (Section C)** dengan tombol `+ Tambah Tipe Kamar`, `Duplikat Kamar`, dan `Hapus Kamar`, yang secara *real-time* meng-update baris **Tabel Harga Dasar (Section F)**.
  - Tambahkan fitur cerdas: **Parser Link Google Maps → Latitude/Longitude**, **Pemisah Ribuan Harga**, **Debounced Auto-Save Indicator**, **Sticky Progress Sidebar**, dan **HTML5 Canvas E-Signature Pad**.
  - Jika `is_locked == 1` (`submitted` / `verified`), tampilkan banner konfirmasi sukses yang elegan + mode *Read-Only Summary* dan tombol Cetak Bukti Pengisian. Jika status `revision_needed`, tampilkan kotak pesan revisi dari Admin di bagian atas agar klien tahu apa yang perlu diperbaiki.
- **Definition of Done (Phase 3):**
  - [ ] Klien dapat mengisi Bagian A–J dalam 1 halaman dengan mulus di layar desktop maupun layar HP 375px.
  - [ ] Refresh browser tidak menghilangkan satupun isian (auto-save bekerja untuk input biasa, repeater kamar, harga, dan dokumen terupload).
  - [ ] Conditional section/fields (Channel Manager Bagian I) muncul/sembunyi secara reaktif.
  - [ ] E-Signature berfungsi dengan mouse maupun layar sentuh (touchscreen).

---

### PHASE 4: Admin CMS — Authentication & Registration Link Management Dashboard
**Goal:** Membangun portal Admin untuk login, membuat link registrasi properti baru, membagikan link ke WhatsApp, dan memantau progres seluruh properti.

- **Files to Create:**
  - `api/admin/auth.php`
  - `api/admin/registrations.php`
  - `admin/login.php`
  - `admin/index.php`
  - `assets/js/admin-app.js`
- **Key Implementation Rules:**
  - Dashboard menampilkan kartu statistik ringkas: *Total Properti, Sedang Mengisi (Draft), Menunggu Verifikasi (Submitted), Selesai Diverifikasi (Verified)*.
  - Fitur **"+ Buat Link Registrasi Baru"**: Input Nama Properti, Nama Pemilik/PIC, Nomor WhatsApp, Email, dan Catatan Pengantar Opsional → langsung menghasilkan link siap klik **Copy Link** dan tombol **Kirim via WhatsApp** (otomatis menyusun teks pesan sopan berisi link pendaftaran).
  - Filter berdasarkan status & pencarian nama properti.
  - Aksi cepat per baris: *Lihat Hasil Inputan*, *Copy Link*, *Unlock / Minta Revisi*, *Hapus*.
- **Definition of Done (Phase 4):**
  - [ ] Halaman `/admin` terproteksi login session + CSRF.
  - [ ] Admin bisa membuat link baru untuk properti A, Properti B, dst. dalam hitungan 5 detik.
  - [ ] Status & persentase progres setiap properti tampil akurat secara real-time di tabel dashboard.

---

### PHASE 5: Admin CMS — Dynamic Question & Section Builder
**Goal:** Memberikan kebebasan penuh kepada Admin untuk menambah, mengedit, mengubah urutan, menonaktifkan, atau menghapus pertanyaan & section tanpa coding.

- **Files to Create:**
  - `api/admin/sections.php`
  - `api/admin/questions.php`
  - `admin/builder.php`
- **Key Implementation Rules:**
  - Antarmuka 2 panel di `admin/builder.php`:
    - **Panel Kiri:** Daftar Section (A–J, bisa tambah section baru, edit judul/deskripsi, toggle aktif/nonaktif, ubah urutan).
    - **Panel Kanan:** Daftar Pertanyaan di dalam section terpilih dengan **Drag & Drop Reorder (SortableJS)**, toggle cepat *Wajib (Required)* dan *Aktif*, serta tombol *+ Tambah Pertanyaan* & *Edit*.
  - Modal Editor Pertanyaan mendukung: Label, Sub-group header, Tipe Input (14 tipe), Pilihan Opsi (untuk dropdown/radio/checkbox), Lebar Kolom (`Full Width` / `Half Width`), Placeholder, Help Text, dan Conditional Rule sederhana (*"Tampilkan hanya jika field X bernilai Y"*).
  - Perubahan di CMS Builder langsung berefek seketika pada seluruh form klien yang aktif!
- **Definition of Done (Phase 5):**
  - [ ] Admin dapat menambah pertanyaan baru (misal: *"Link Instagram Properti"* di Bagian B), mengubah urutannya, dan pertanyaan tersebut langsung muncul di `form.php` serta tersimpan di database saat diisi klien.
  - [ ] Admin dapat mengedit opsi dropdown/fasilitas atau menonaktifkan pertanyaan yang tidak diperlukan tanpa merusak data submission lama.

---

### PHASE 6: Submission Viewer, Supervisor Verification, Print/PDF & Excel Export + Final Testing
**Goal:** Menyelesaikan alur kerja pemeriksaan akhir (Bagian J internal), ekspor data siap pakai untuk input ke Extranet Booking.com, dan panduan deploy ke Hostinger.

- **Files to Create:**
  - `api/admin/verification.php`
  - `api/admin/export.php`
  - `admin/submission.php`
  - `admin/print.php`
  - `DEPLOYMENT_HOSTINGER.md`
- **Key Implementation Rules:**
  - `admin/submission.php`: Menampilkan seluruh jawaban Bagian A–I dengan tata letak bersih, tombol *Copy Value* cepat per field (sangat membantu tim saat copy-paste data ke Extranet Booking.com!), preview/download dokumen legalitas yang diupload, serta **Form Pemeriksaan Supervisor Bagian J** (7 checklist verifikasi + catatan kekurangan + tanda tangan pemeriksa + tombol *Set Verified* atau *Minta Revisi*).
  - `admin/print.php`: Layout A4 profesional berformat dokumen resmi seperti `Property_Registration_Requirement_Form.docx` lengkap dengan tanda tangan digital Pengisi dan Pemeriksa, siap di-*Print / Save as PDF* dari browser.
  - `api/admin/export.php`: Export ke CSV/Excel (UTF-8 BOM agar rapi dibuka langsung di Microsoft Excel Indonesia) baik untuk 1 properti maupun rekap seluruh properti.
  - Jalankan pengujian end-to-end dan tulis panduan ringkas `DEPLOYMENT_HOSTINGER.md` (langkah upload ZIP ke `public_html`, buat MySQL DB di hPanel, dan jalankan `install.php`).
- **Definition of Done (Phase 6):**
  - [ ] Supervisor dapat mengisi 7 poin checklist Bagian J, membubuhkan e-signature pemeriksa, dan mengubah status menjadi `Verified` atau `Revision Needed`.
  - [ ] `admin/print.php` menghasilkan cetakan PDF A4 yang rapi tanpa elemen navigasi yang bocor.
  - [ ] Export Excel/CSV dapat diunduh dan dibuka dengan kolom yang terstruktur rapi.
  - [ ] Seluruh file PHP bebas dari syntax error dan siap di-zip ke Hostinger `public_html`.

---

## 9. Quick Prompt Guide for Executing Agents

Jika dokumen ini dieksekusi oleh AI Agent baru di sesi terpisah, berikan instruksi singkat berikut:

- **Untuk mengeksekusi bertahap:**
  > *"Baca `BLUEPRINT_AND_PHASES.md` secara menyeluruh. Sekarang kerjakan **Phase 1 dan Phase 2** sampai tuntas sesuai spesifikasi, pastikan semua checklist Definition of Done terpenuhi."*
- **Untuk melanjutkan ke phase berikutnya:**
  > *"Lanjutkan eksekusi **Phase 3** sesuai `BLUEPRINT_AND_PHASES.md`, pastikan integrasi penuh dengan API yang sudah dibuat di Phase 2."*
- **Untuk mengeksekusi keseluruhan sekaligus:**
  > *"Baca `BLUEPRINT_AND_PHASES.md` dan bangun keseluruhan aplikasi dari **Phase 1 sampai Phase 6** secara lengkap, rapi, dan siap upload ke Hostinger."*
