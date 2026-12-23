# Panduan Deploy ke Hostinger (hPanel)

Aplikasi **Property Registration Portal + Dynamic CMS** dirancang agar **100% plug-and-play** di paket Hostinger Shared, Business, maupun Cloud Hosting tanpa memerlukan akses terminal/SSH.

---

## Langkah 1: Siapkan File ZIP
1. Pilih seluruh file & folder di dalam direktori project ini **kecuali** file lokal yang tidak diperlukan (`Property_Registration_Requirement_Form.docx`, `BLUEPRINT_AND_PHASES.md`, atau `database/local_dev.sqlite` jika ada).
2. Pastikan file `.htaccess`, `uploads/.htaccess`, `install.php`, dan folder `config/`, `core/`, `database/`, `api/`, `admin/`, `assets/`, `uploads/` ikut terkompres ke dalam 1 file `.zip` (misal: `property-reg.zip`).

---

## Langkah 2: Buat Database MySQL di Hostinger hPanel
1. Login ke **hPanel Hostinger** → pilih **Databases** → **Management**.
2. Buat database baru:
   - **Database Name** (misal: `u123456789_propreg`)
   - **MySQL Username** (misal: `u123456789_admin`)
   - **Password** (catat baik-baik)
3. Klik **Create**.

---

## Langkah 3: Upload & Ekstrak ke `public_html`
1. Buka **File Manager** di hPanel Hostinger → masuk ke folder `public_html/` (atau folder subdomain jika menggunakan subdomain seperti `registrasi.domainanda.com`).
2. Upload file `property-reg.zip` → klik kanan **Extract** langsung di folder tersebut.
3. Pastikan file `install.php`, `index.php`, `form.php`, dan `.htaccess` berada tepat di root folder domain/subdomain Anda.
4. Pastikan folder `config/` dan `uploads/` memiliki permission `755`.

---

## Langkah 4: Jalankan 1-Click Web Installer
1. Buka browser dan akses:
   `https://domainanda.com/install.php`
2. Pastikan seluruh **Pemeriksaan Server** berwarna hijau (PHP >= 8.0, PDO MySQL aktif, `config/` & `uploads/` writable).
3. Masukkan detail **Database Host** (`localhost`), **Nama Database**, **Username MySQL**, dan **Password MySQL** dari Langkah 2.
4. Isi **Username & Password Admin CMS** pertama Anda.
5. Klik **Install Database & Seed Form Sekarang →**.
6. Installer akan otomatis:
   - Membuat seluruh 5 tabel MySQL (`admins`, `form_sections`, `form_questions`, `registrations`, `registration_files`).
   - Mengisi **10 Section (A–J)** dan **136 pertanyaan** sesuai form Booking.com.
   - Menyimpan `config/config.php` dan mengunci installer via `config/installed.lock`.

---

## Langkah 5: Mulai Menggunakan Sistem
- **Admin CMS:** `https://domainanda.com/admin/login.php`
  - Klik **+ Buat Link Registrasi Baru** untuk membuat link unik properti dan kirim langsung ke WhatsApp pemilik.
  - Buka menu **CMS Pertanyaan** untuk menambah, mengedit, atau menggeser urutan pertanyaan kapan saja.
- **Link Klien:** `https://domainanda.com/r/{token-properti}`
