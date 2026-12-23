<?php
/**
 * Idempotent Database Seeder
 * Seeds Sections A-J & all >85 questions from Property_Registration_Requirement_Form.docx
 */

class Seeder
{
    public static function run(PDO $pdo, ?array $adminConfig = null): array
    {
        $stats = [
            'admin_created'     => false,
            'sections_created'  => 0,
            'questions_created' => 0,
        ];

        // 1. Seed default roles & default or installer-configured Admin user
        require_once __DIR__ . '/Rbac.php';
        Rbac::ensureSchema($pdo);

        $username = trim($adminConfig['username'] ?? 'admin');
        $password = $adminConfig['password'] ?? 'Admin123!';
        $fullName = trim($adminConfig['full_name'] ?? 'Administrator');

        $stmtRole = $pdo->prepare('SELECT id FROM roles WHERE name = ? LIMIT 1');
        $stmtRole->execute(['Super Admin']);
        $superRoleId = $stmtRole->fetchColumn() ?: null;

        $stmtCheckAdmin = $pdo->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
        $stmtCheckAdmin->execute([$username]);
        if (!$stmtCheckAdmin->fetch()) {
            $stmtInsertAdmin = $pdo->prepare(
                'INSERT INTO admins (username, password_hash, full_name, role_id, is_active) VALUES (?, ?, ?, ?, 1)'
            );
            $stmtInsertAdmin->execute([
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $fullName,
                $superRoleId,
            ]);
            $stats['admin_created'] = true;
        }

        // 2. Define Sections A - J
        $sections = [
            [
                'code'             => 'A',
                'section_key'      => 'owner_identity',
                'title'            => 'Identitas Pemilik / Badan Usaha',
                'description'      => 'Isi data pemilik atau badan usaha pengelola properti serta siapkan dokumen legalitas yang relevan.',
                'icon'             => 'user-check',
                'section_type'     => 'standard',
                'conditional_json' => null,
                'sort_order'       => 10,
            ],
            [
                'code'             => 'B',
                'section_key'      => 'property_info',
                'title'            => 'Informasi Umum Properti',
                'description'      => 'Lengkapi detail profil properti, alamat akurat, koordinat GPS, serta jam operasional check-in/check-out.',
                'icon'             => 'building-2',
                'section_type'     => 'standard',
                'conditional_json' => null,
                'sort_order'       => 20,
            ],
            [
                'code'             => 'C',
                'section_key'      => 'room_types',
                'title'            => 'Detail Tipe Kamar / Unit',
                'description'      => 'Tambahkan satu blok untuk setiap tipe kamar atau unit yang akan dijual. Pastikan jumlah unit & kapasitas sesuai kondisi aktual.',
                'icon'             => 'bed-double',
                'section_type'     => 'room_repeater',
                'conditional_json' => null,
                'sort_order'       => 30,
            ],
            [
                'code'             => 'D',
                'section_key'      => 'facilities_services',
                'title'            => 'Fasilitas & Layanan Properti',
                'description'      => 'Klik status ketersediaan fasilitas utama dan jelaskan layanan tambahan atau batasan penggunaan fasilitas.',
                'icon'             => 'sparkles',
                'section_type'     => 'standard',
                'conditional_json' => null,
                'sort_order'       => 40,
            ],
            [
                'code'             => 'E',
                'section_key'      => 'photos_visuals',
                'title'            => 'Foto & Materi Visual',
                'description'      => 'Bagikan tautan Google Drive berisi foto aktual beresolusi tinggi dan tandai kategori foto yang sudah tersedia.',
                'icon'             => 'camera',
                'section_type'     => 'standard',
                'conditional_json' => null,
                'sort_order'       => 50,
            ],
            [
                'code'             => 'F',
                'section_key'      => 'pricing_inventory',
                'title'            => 'Harga, Rate Plan & Inventori',
                'description'      => 'Tentukan harga dasar per malam untuk setiap tipe kamar (tersinkron otomatis dari Bagian C) serta aturan pajak & minimum stay.',
                'icon'             => 'badge-dollar-sign',
                'section_type'     => 'rate_table',
                'conditional_json' => null,
                'sort_order'       => 60,
            ],
            [
                'code'             => 'G',
                'section_key'      => 'policies_rules',
                'title'            => 'Kebijakan Reservasi & House Rules',
                'description'      => 'Atur kebijakan pembatalan, metode pembayaran, deposit kerusakan, aturan anak, merokok, dan tata tertib properti.',
                'icon'             => 'shield-check',
                'section_type'     => 'standard',
                'conditional_json' => null,
                'sort_order'       => 70,
            ],
            [
                'code'             => 'H',
                'section_key'      => 'payment_bank',
                'title'            => 'Informasi Pembayaran & Rekening',
                'description'      => 'Isi sesuai metode dan rekening penerima pembayaran yang akan didaftarkan untuk pencairan dana.',
                'icon'             => 'landmark',
                'section_type'     => 'standard',
                'conditional_json' => null,
                'sort_order'       => 80,
            ],
            [
                'code'             => 'I',
                'section_key'      => 'channel_manager',
                'title'            => 'Channel Manager / Sistem Distribusi',
                'description'      => 'Informasi konektivitas PMS atau Channel Manager jika properti sudah menggunakannya.',
                'icon'             => 'network',
                'section_type'     => 'standard',
                'conditional_json' => null,
                'sort_order'       => 90,
            ],
            [
                'code'             => 'J',
                'section_key'      => 'verification_internal',
                'title'            => 'Catatan Tambahan & Verifikasi Internal',
                'description'      => 'Catatan pengisi, pernyataan kebenaran data, serta checklist verifikasi internal oleh Supervisor.',
                'icon'             => 'clipboard-check',
                'section_type'     => 'supervisor_only',
                'conditional_json' => null,
                'sort_order'       => 100,
            ],
        ];

        $sectionIds = [];
        $stmtFindSec = $pdo->prepare('SELECT id FROM form_sections WHERE section_key = ? LIMIT 1');
        $stmtInsSec  = $pdo->prepare(
            'INSERT INTO form_sections (code, section_key, title, description, icon, section_type, conditional_json, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );

        foreach ($sections as $sec) {
            $stmtFindSec->execute([$sec['section_key']]);
            $existing = $stmtFindSec->fetch();
            if ($existing) {
                $sectionIds[$sec['section_key']] = (int) $existing['id'];
            } else {
                $stmtInsSec->execute([
                    $sec['code'],
                    $sec['section_key'],
                    $sec['title'],
                    $sec['description'],
                    $sec['icon'],
                    $sec['section_type'],
                    $sec['conditional_json'],
                    $sec['sort_order'],
                ]);
                $sectionIds[$sec['section_key']] = (int) $pdo->lastInsertId();
                $stats['sections_created']++;
            }
        }

        // 3. Define all Questions across Sections A - J
        $questions = self::getQuestionsDefinition($sectionIds);

        $stmtFindQ = $pdo->prepare('SELECT id FROM form_questions WHERE field_key = ? LIMIT 1');
        $stmtInsQ  = $pdo->prepare(
            'INSERT INTO form_questions
             (section_id, group_label, field_key, label, placeholder, help_text, field_type, options_json, is_required, is_active, column_span, conditional_json, sort_order, is_system)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, 1)'
        );

        foreach ($questions as $q) {
            $stmtFindQ->execute([$q['field_key']]);
            if ($stmtFindQ->fetch()) {
                continue;
            }
            $stmtInsQ->execute([
                $q['section_id'],
                $q['group_label'] ?? null,
                $q['field_key'],
                $q['label'],
                $q['placeholder'] ?? null,
                $q['help_text'] ?? null,
                $q['field_type'],
                isset($q['options']) ? json_encode($q['options'], JSON_UNESCAPED_UNICODE) : null,
                $q['is_required'] ?? 0,
                $q['column_span'] ?? 6,
                isset($q['conditional']) ? json_encode($q['conditional'], JSON_UNESCAPED_UNICODE) : null,
                $q['sort_order'],
            ]);
            $stats['questions_created']++;
        }

        return $stats;
    }

    private static function getQuestionsDefinition(array $s): array
    {
        $q = [];
        $order = 10;
        $add = static function (string $secKey, array $item) use (&$q, &$order, $s): void {
            $item['section_id'] = $s[$secKey];
            $item['sort_order'] = $order;
            $order += 10;
            $q[] = $item;
        };

        // =========================================================
        // SECTION A: Identitas Pemilik / Badan Usaha
        // =========================================================
        $add('owner_identity', [
            'group_label' => 'Data Pemilik / Penanggung Jawab',
            'field_key'   => 'owner_full_name',
            'label'       => 'Nama lengkap pemilik / penanggung jawab',
            'placeholder' => 'Contoh: Budi Santoso',
            'field_type'  => 'text',
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('owner_identity', [
            'group_label' => 'Data Pemilik / Penanggung Jawab',
            'field_key'   => 'company_name',
            'label'       => 'Nama perusahaan / badan usaha (jika ada)',
            'placeholder' => 'Contoh: PT Sinar Hospitality Indonesia',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('owner_identity', [
            'group_label' => 'Data Pemilik / Penanggung Jawab',
            'field_key'   => 'owner_role',
            'label'       => 'Jabatan / hubungan dengan properti',
            'placeholder' => 'Pemilik / Direktur / General Manager / Kuasa Pengelola',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('owner_identity', [
            'group_label' => 'Data Pemilik / Penanggung Jawab',
            'field_key'   => 'owner_city_postal',
            'label'       => 'Kota, provinsi, kode pos, negara',
            'placeholder' => 'Contoh: Badung, Bali, 80361, Indonesia',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('owner_identity', [
            'group_label' => 'Data Pemilik / Penanggung Jawab',
            'field_key'   => 'owner_address',
            'label'       => 'Alamat lengkap pemilik / perusahaan',
            'placeholder' => 'Jl. Raya Canggu No. 88...',
            'field_type'  => 'textarea',
            'column_span' => 12,
        ]);
        $add('owner_identity', [
            'group_label' => 'Data Pemilik / Penanggung Jawab',
            'field_key'   => 'owner_whatsapp',
            'label'       => 'Nomor telepon / WhatsApp aktif',
            'placeholder' => '081234567890',
            'field_type'  => 'phone',
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('owner_identity', [
            'group_label' => 'Data Pemilik / Penanggung Jawab',
            'field_key'   => 'owner_email',
            'label'       => 'Email aktif',
            'placeholder' => 'owner@properti.com',
            'field_type'  => 'email',
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('owner_identity', [
            'group_label' => 'Data Pemilik / Penanggung Jawab',
            'field_key'   => 'company_website',
            'label'       => 'Website perusahaan (jika ada)',
            'placeholder' => 'https://...',
            'field_type'  => 'url',
            'column_span' => 6,
        ]);
        $add('owner_identity', [
            'group_label' => 'Data Pemilik / Penanggung Jawab',
            'field_key'   => 'owner_id_number',
            'label'       => 'Nomor identitas KTP / paspor (sesuai permintaan verifikasi)',
            'placeholder' => '16 digit NIK atau No. Paspor',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('owner_identity', [
            'group_label' => 'Data Pemilik / Penanggung Jawab',
            'field_key'   => 'owner_npwp_number',
            'label'       => 'NPWP (jika diminta)',
            'placeholder' => 'Nomor NPWP pribadi / badan usaha',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('owner_identity', [
            'group_label' => 'Data Pemilik / Penanggung Jawab',
            'field_key'   => 'owner_nib_number',
            'label'       => 'NIB / nomor legalitas usaha (jika ada)',
            'placeholder' => 'Nomor Induk Berusaha (OSS)',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('owner_identity', [
            'group_label' => 'Data Pemilik / Penanggung Jawab',
            'field_key'   => 'alt_contact_info',
            'label'       => 'Nama kontak alternatif dan nomor telepon',
            'placeholder' => 'Contoh: Ibu Sari (081987654321)',
            'field_type'  => 'text',
            'column_span' => 12,
        ]);

        // Sub-group Dokumen yang Disiapkan
        $docItems = [
            'doc_ktp'       => ['KTP / paspor pemilik atau penanggung jawab', 'Wajib untuk verifikasi identitas pemilik/PIC'],
            'doc_company'   => ['Dokumen badan usaha (jika dikelola perusahaan)', 'Akta pendirian / SK Kemenkumham (jika ada)'],
            'doc_nib'       => ['NIB / izin usaha yang relevan (jika ada/diminta)', 'NIB / TDUP / Izin operasional'],
            'doc_npwp'      => ['NPWP / informasi pajak (jika diminta)', 'Kartu NPWP pemilik atau perusahaan'],
            'doc_ownership' => ['Dokumen kepemilikan / pengelolaan properti (jika diminta)', 'SHM / Perjanjian Sewa / Surat Kuasa Pengelolaan'],
        ];
        foreach ($docItems as $key => [$label, $help]) {
            $add('owner_identity', [
                'group_label' => 'Dokumen yang Disiapkan (Upload PDF / Foto Dokumen)',
                'field_key'   => $key,
                'label'       => $label,
                'placeholder' => 'Nomor / keterangan dokumen',
                'help_text'   => $help,
                'field_type'  => 'document_item',
                'column_span' => 12,
            ]);
        }

        // =========================================================
        // SECTION B: Informasi Umum Properti
        // =========================================================
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'property_display_name',
            'label'       => 'Nama properti yang akan ditampilkan',
            'placeholder' => 'Contoh: Villa Sinar Canggu',
            'field_type'  => 'text',
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'accommodation_type',
            'label'       => 'Jenis akomodasi',
            'field_type'  => 'select',
            'options'     => ['Villa', 'Hotel', 'Resort', 'Guest House', 'Cabin', 'Apartemen', 'Homestay', 'Lainnya'],
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'property_country',
            'label'       => 'Negara',
            'placeholder' => 'Indonesia',
            'field_type'  => 'text',
            'column_span' => 4,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'property_province',
            'label'       => 'Provinsi',
            'placeholder' => 'Contoh: Bali',
            'field_type'  => 'text',
            'is_required' => 1,
            'column_span' => 4,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'property_city',
            'label'       => 'Kabupaten / kota',
            'placeholder' => 'Contoh: Kabupaten Badung',
            'field_type'  => 'text',
            'is_required' => 1,
            'column_span' => 4,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'property_district',
            'label'       => 'Kecamatan / area / kelurahan',
            'placeholder' => 'Contoh: Kuta Utara / Canggu',
            'field_type'  => 'text',
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'property_postal_code',
            'label'       => 'Kode pos',
            'placeholder' => '80361',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'property_address',
            'label'       => 'Alamat lengkap properti',
            'placeholder' => 'Jalan, nomor, patokan lokasi...',
            'field_type'  => 'textarea',
            'is_required' => 1,
            'column_span' => 12,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'property_latitude',
            'label'       => 'Latitude (GPS)',
            'placeholder' => '-8.647817',
            'help_text'   => 'Bisa isi manual, gunakan tombol GPS, atau paste link Google Maps pada alat bantu di atas.',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'property_longitude',
            'label'       => 'Longitude (GPS)',
            'placeholder' => '115.138519',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'property_phone',
            'label'       => 'Nomor telepon properti',
            'placeholder' => '0361-xxxxxxx / 0812xxxxxxx',
            'field_type'  => 'phone',
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'property_email',
            'label'       => 'Email properti',
            'placeholder' => 'reservation@namaproperti.com',
            'field_type'  => 'email',
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'onsite_pic_name',
            'label'       => 'Nama PIC / contact person di lokasi',
            'placeholder' => 'Nama pengelola / manajer di lokasi',
            'field_type'  => 'text',
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'spoken_languages',
            'label'       => 'Bahasa yang dapat dilayani',
            'field_type'  => 'checkbox_group',
            'options'     => ['Bahasa Indonesia', 'Inggris', 'Mandarin', 'Jepang', 'Prancis', 'Lainnya'],
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'operating_since_year',
            'label'       => 'Tahun mulai beroperasi (jika relevan)',
            'placeholder' => '2022',
            'field_type'  => 'number',
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Profil & Lokasi Properti',
            'field_key'   => 'total_units_rooms',
            'label'       => 'Jumlah total unit / kamar',
            'placeholder' => 'Contoh: 10',
            'field_type'  => 'number',
            'is_required' => 1,
            'column_span' => 6,
        ]);

        // Sub-group Jam Operasional & Akses Tamu
        $add('property_info', [
            'group_label' => 'Jam Operasional & Akses Tamu',
            'field_key'   => 'checkin_from',
            'label'       => 'Waktu check-in mulai',
            'placeholder' => '14:00',
            'field_type'  => 'time',
            'is_required' => 1,
            'column_span' => 4,
        ]);
        $add('property_info', [
            'group_label' => 'Jam Operasional & Akses Tamu',
            'field_key'   => 'checkin_until',
            'label'       => 'Batas waktu check-in',
            'placeholder' => '22:00',
            'field_type'  => 'time',
            'column_span' => 4,
        ]);
        $add('property_info', [
            'group_label' => 'Jam Operasional & Akses Tamu',
            'field_key'   => 'checkout_time',
            'label'       => 'Waktu check-out',
            'placeholder' => '12:00',
            'field_type'  => 'time',
            'is_required' => 1,
            'column_span' => 4,
        ]);
        $add('property_info', [
            'group_label' => 'Jam Operasional & Akses Tamu',
            'field_key'   => 'reception_type',
            'label'       => 'Resepsionis',
            'field_type'  => 'select',
            'options'     => ['24 Jam', 'Jam Terbatas', 'Tanpa Resepsionis / Self Check-in'],
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Jam Operasional & Akses Tamu',
            'field_key'   => 'guest_emergency_contact',
            'label'       => 'Kontak darurat tamu',
            'placeholder' => 'Nama & No. WhatsApp 24 jam',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('property_info', [
            'group_label' => 'Jam Operasional & Akses Tamu',
            'field_key'   => 'arrival_key_instructions',
            'label'       => 'Instruksi kedatangan / akses kunci',
            'placeholder' => 'Jelaskan cara tamu mengambil kunci atau bertemu staf saat tiba...',
            'field_type'  => 'textarea',
            'column_span' => 12,
        ]);

        // =========================================================
        // SECTION C: Detail Tipe Kamar / Unit (Repeater Fields)
        // =========================================================
        $add('room_types', [
            'field_key'   => 'room_name',
            'label'       => 'Nama tipe kamar / unit',
            'placeholder' => 'Contoh: One Bedroom Pool Villa',
            'field_type'  => 'text',
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('room_types', [
            'field_key'   => 'room_count',
            'label'       => 'Jumlah unit dengan tipe ini',
            'placeholder' => 'Contoh: 4',
            'field_type'  => 'number',
            'is_required' => 1,
            'column_span' => 3,
        ]);
        $add('room_types', [
            'field_key'   => 'room_size_sqm',
            'label'       => 'Luas kamar / unit (m²)',
            'placeholder' => 'Contoh: 65',
            'field_type'  => 'number',
            'column_span' => 3,
        ]);
        $add('room_types', [
            'field_key'   => 'bedroom_count',
            'label'       => 'Jumlah kamar tidur',
            'placeholder' => '1',
            'field_type'  => 'number',
            'column_span' => 3,
        ]);
        $add('room_types', [
            'field_key'   => 'bathroom_count',
            'label'       => 'Jumlah kamar mandi',
            'placeholder' => '1',
            'field_type'  => 'number',
            'column_span' => 3,
        ]);
        $add('room_types', [
            'field_key'   => 'max_adults',
            'label'       => 'Kapasitas maksimum dewasa',
            'placeholder' => '2',
            'field_type'  => 'number',
            'is_required' => 1,
            'column_span' => 3,
        ]);
        $add('room_types', [
            'field_key'   => 'max_children',
            'label'       => 'Kapasitas maksimum anak',
            'placeholder' => '1',
            'field_type'  => 'number',
            'column_span' => 3,
        ]);
        $add('room_types', [
            'field_key'   => 'bed_configuration',
            'label'       => 'Konfigurasi tempat tidur (king / twin / lainnya)',
            'placeholder' => 'Contoh: 1 King Bed atau 2 Twin Beds',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('room_types', [
            'field_key'   => 'extrabed_info',
            'label'       => 'Extra bed tersedia? (ya/tidak; biaya)',
            'placeholder' => 'Contoh: Ya, Rp 250.000/malam',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('room_types', [
            'field_key'   => 'has_private_pool',
            'label'       => 'Private pool?',
            'field_type'  => 'radio_cards',
            'options'     => ['Ya', 'Tidak'],
            'column_span' => 4,
        ]);
        $add('room_types', [
            'field_key'   => 'has_balcony_terrace',
            'label'       => 'Balkon / teras?',
            'field_type'  => 'radio_cards',
            'options'     => ['Ya', 'Tidak'],
            'column_span' => 4,
        ]);
        $add('room_types', [
            'field_key'   => 'room_view',
            'label'       => 'Pemandangan / view',
            'placeholder' => 'Pool View / Garden / Ocean View / City View',
            'field_type'  => 'text',
            'column_span' => 4,
        ]);
        $add('room_types', [
            'field_key'   => 'room_amenities',
            'label'       => 'Fasilitas khusus dalam unit',
            'placeholder' => 'Smart TV, Bathtub, Mini Bar, Coffee Maker, Safe Box, Kitchenette...',
            'field_type'  => 'textarea',
            'column_span' => 6,
        ]);
        $add('room_types', [
            'field_key'   => 'room_notes',
            'label'       => 'Catatan tipe kamar',
            'placeholder' => 'Catatan tambahan khusus tipe kamar ini...',
            'field_type'  => 'textarea',
            'column_span' => 6,
        ]);

        // =========================================================
        // SECTION D: Fasilitas & Layanan Properti
        // =========================================================
        $facilities = [
            'fac_free_wifi'        => 'Wi-Fi gratis',
            'fac_pool'             => 'Kolam renang',
            'fac_free_parking'     => 'Parkir gratis',
            'fac_ac'               => 'AC',
            'fac_restaurant'       => 'Restoran / dining',
            'fac_breakfast'        => 'Sarapan',
            'fac_kitchen'          => 'Dapur / kitchenette',
            'fac_laundry'          => 'Laundry',
            'fac_housekeeping'     => 'Housekeeping',
            'fac_airport_transfer' => 'Airport transfer',
            'fac_reception_24h'    => 'Resepsionis 24 jam',
            'fac_security'         => 'Keamanan',
            'fac_spa'              => 'Spa / wellness',
            'fac_gym'              => 'Gym / fitness',
            'fac_smoking_area'     => 'Area merokok',
            'fac_family_friendly'  => 'Fasilitas ramah keluarga',
            'fac_wheelchair'       => 'Akses kursi roda',
            'fac_pets_allowed'     => 'Hewan peliharaan diizinkan',
        ];
        foreach ($facilities as $key => $label) {
            $add('facilities_services', [
                'group_label' => 'Fasilitas Utama (Klik Ada / Tidak)',
                'field_key'   => $key,
                'label'       => $label,
                'field_type'  => 'facility_toggle',
                'options'     => ['Ada', 'Tidak'],
                'column_span' => 4,
            ]);
        }

        $add('facilities_services', [
            'group_label' => 'Keterangan Fasilitas & Layanan Tambahan',
            'field_key'   => 'other_facilities',
            'label'       => 'Fasilitas lain yang tersedia',
            'placeholder' => 'BBQ area, Rooftop lounge, Penyewaan sepeda/motor...',
            'field_type'  => 'textarea',
            'column_span' => 6,
        ]);
        $add('facilities_services', [
            'group_label' => 'Keterangan Fasilitas & Layanan Tambahan',
            'field_key'   => 'paid_services_rates',
            'label'       => 'Layanan berbayar dan tarifnya',
            'placeholder' => 'Contoh: Airport transfer Rp 300.000/sekali jalan, Laundry Rp 25.000/kg',
            'field_type'  => 'textarea',
            'column_span' => 6,
        ]);
        $add('facilities_services', [
            'group_label' => 'Keterangan Fasilitas & Layanan Tambahan',
            'field_key'   => 'facility_operating_hours',
            'label'       => 'Jam operasional fasilitas',
            'placeholder' => 'Contoh: Kolam renang 07:00 - 21:00, Restoran 07:00 - 22:00',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('facilities_services', [
            'group_label' => 'Keterangan Fasilitas & Layanan Tambahan',
            'field_key'   => 'facility_restrictions',
            'label'       => 'Informasi / batasan penggunaan fasilitas',
            'placeholder' => 'Contoh: Wajib pakaian renang di kolam, parkir terbatas untuk 5 mobil',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);

        // =========================================================
        // SECTION E: Foto & Materi Visual
        // =========================================================
        $add('photos_visuals', [
            'group_label' => 'Tautan Folder Foto (Google Drive)',
            'field_key'   => 'photo_gdrive_link',
            'label'       => 'Folder / tautan Google Drive foto',
            'placeholder' => 'https://drive.google.com/drive/folders/...',
            'help_text'   => 'Pastikan akses link diset ke "Anyone with the link can view" agar tim kami dapat mengunduh foto.',
            'field_type'  => 'url',
            'is_required' => 1,
            'column_span' => 8,
        ]);
        $add('photos_visuals', [
            'group_label' => 'Tautan Folder Foto (Google Drive)',
            'field_key'   => 'photo_source_photographer',
            'label'       => 'Nama fotografer / sumber foto (jika relevan)',
            'placeholder' => 'Internal / Nama studio foto',
            'field_type'  => 'text',
            'column_span' => 4,
        ]);

        $photoChecklist = [
            'photo_hero'         => 'Foto utama / hero properti',
            'photo_exterior'     => 'Tampak luar / exterior',
            'photo_pool'         => 'Kolam renang',
            'photo_bedrooms'     => 'Setiap tipe kamar tidur',
            'photo_bathrooms'    => 'Kamar mandi',
            'photo_living'       => 'Living room / ruang keluarga',
            'photo_dining'       => 'Dining area / restoran',
            'photo_kitchen'      => 'Dapur / kitchenette',
            'photo_public_areas' => 'Fasilitas umum dan area pendukung',
            'photo_surroundings' => 'Pemandangan / lingkungan sekitar',
        ];
        foreach ($photoChecklist as $key => $label) {
            $add('photos_visuals', [
                'group_label' => 'Checklist Kelengkapan Kategori Foto',
                'field_key'   => $key,
                'label'       => $label,
                'placeholder' => 'Nama folder / catatan foto',
                'field_type'  => 'photo_checklist',
                'options'     => ['Ada', 'Belum'],
                'column_span' => 6,
            ]);
        }

        // =========================================================
        // SECTION F: Harga, Rate Plan & Inventori
        // =========================================================
        $add('pricing_inventory', [
            'group_label' => 'Pengaturan Mata Uang, Pajak & Lama Menginap',
            'field_key'   => 'main_currency',
            'label'       => 'Mata uang utama',
            'field_type'  => 'select',
            'options'     => ['IDR', 'USD', 'EUR', 'AUD', 'SGD', 'Lainnya'],
            'is_required' => 1,
            'column_span' => 4,
        ]);
        $add('pricing_inventory', [
            'group_label' => 'Pengaturan Mata Uang, Pajak & Lama Menginap',
            'field_key'   => 'min_stay_nights',
            'label'       => 'Minimum length of stay (malam)',
            'placeholder' => '1',
            'field_type'  => 'number',
            'column_span' => 4,
        ]);
        $add('pricing_inventory', [
            'group_label' => 'Pengaturan Mata Uang, Pajak & Lama Menginap',
            'field_key'   => 'max_stay_nights',
            'label'       => 'Maximum length of stay (jika ada)',
            'placeholder' => 'Contoh: 30',
            'field_type'  => 'number',
            'column_span' => 4,
        ]);
        $add('pricing_inventory', [
            'group_label' => 'Pengaturan Mata Uang, Pajak & Lama Menginap',
            'field_key'   => 'price_tax_explanation',
            'label'       => 'Harga termasuk pajak / biaya? Jelaskan',
            'placeholder' => 'Contoh: Harga sudah termasuk pajak & service 21% (atau Belum termasuk)',
            'field_type'  => 'text',
            'is_required' => 1,
            'column_span' => 12,
        ]);
        $add('pricing_inventory', [
            'group_label' => 'Pengaturan Mata Uang, Pajak & Lama Menginap',
            'field_key'   => 'additional_fees',
            'label'       => 'Biaya tambahan (extra bed / cleaning / lainnya)',
            'placeholder' => 'Contoh: Cleaning fee Rp 150.000/stay, Extra bed Rp 250.000/malam',
            'field_type'  => 'textarea',
            'column_span' => 12,
        ]);
        $add('pricing_inventory', [
            'group_label' => 'Musim & Inventori',
            'field_key'   => 'high_season_period',
            'label'       => 'Periode harga khusus / high season',
            'placeholder' => 'Contoh: 1 Jul - 31 Agu, 20 Des - 5 Jan (+30%)',
            'field_type'  => 'textarea',
            'column_span' => 6,
        ]);
        $add('pricing_inventory', [
            'group_label' => 'Musim & Inventori',
            'field_key'   => 'low_season_period',
            'label'       => 'Periode harga khusus / low season',
            'placeholder' => 'Contoh: Feb - Mar, Okt - Nov',
            'field_type'  => 'textarea',
            'column_span' => 6,
        ]);
        $add('pricing_inventory', [
            'group_label' => 'Musim & Inventori',
            'field_key'   => 'allotment_notes',
            'label'       => 'Keterangan inventori / allotment',
            'placeholder' => 'Catatan pembagian kamar antara direct booking, OTA lain, dan Booking.com...',
            'field_type'  => 'textarea',
            'column_span' => 12,
        ]);

        // =========================================================
        // SECTION G: Kebijakan Reservasi & House Rules
        // =========================================================
        $add('policies_rules', [
            'group_label' => 'Kebijakan Pembatalan & Pembayaran Tamu',
            'field_key'   => 'cancellation_policy',
            'label'       => 'Kebijakan pembatalan',
            'field_type'  => 'select',
            'options'     => ['Flexible (Gratis Batal)', 'Semi-Flexible', 'Non-Refundable', 'Lainnya / Custom'],
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('policies_rules', [
            'group_label' => 'Kebijakan Pembatalan & Pembayaran Tamu',
            'field_key'   => 'free_cancellation_deadline',
            'label'       => 'Batas waktu pembatalan gratis (jika ada)',
            'placeholder' => 'Contoh: 7 hari sebelum check-in / 24 jam sebelum check-in',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('policies_rules', [
            'group_label' => 'Kebijakan Pembatalan & Pembayaran Tamu',
            'field_key'   => 'noshow_policy',
            'label'       => 'Kebijakan no-show',
            'placeholder' => 'Contoh: Dikenakan 100% biaya malam pertama / seluruh total menginap',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('policies_rules', [
            'group_label' => 'Kebijakan Pembatalan & Pembayaran Tamu',
            'field_key'   => 'payment_collection_mode',
            'label'       => 'Pembayaran di properti atau online',
            'field_type'  => 'select',
            'options'     => ['Payments by Booking.com (Online)', 'Bayar di Properti', 'Kombinasi Keduanya'],
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('policies_rules', [
            'group_label' => 'Kebijakan Pembatalan & Pembayaran Tamu',
            'field_key'   => 'accepted_payment_methods',
            'label'       => 'Metode pembayaran yang diterima di properti',
            'field_type'  => 'checkbox_group',
            'options'     => ['Transfer Bank', 'Kartu Kredit / Debit', 'Tunai di Properti', 'QRIS / Virtual Account', 'VCC Booking.com'],
            'column_span' => 6,
        ]);
        $add('policies_rules', [
            'group_label' => 'Kebijakan Pembatalan & Pembayaran Tamu',
            'field_key'   => 'damage_deposit_policy',
            'label'       => 'Deposit / jaminan kerusakan (jumlah dan ketentuan)',
            'placeholder' => 'Contoh: Rp 1.000.000 tunai saat check-in, dikembalikan saat check-out',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('policies_rules', [
            'group_label' => 'House Rules & Ketentuan Tamu',
            'field_key'   => 'child_min_age_policy',
            'label'       => 'Kebijakan anak dan usia minimum check-in',
            'placeholder' => 'Contoh: Anak segala usia diperbolehkan; minimal usia check-in 18 tahun',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('policies_rules', [
            'group_label' => 'House Rules & Ketentuan Tamu',
            'field_key'   => 'extrabed_babycot_policy',
            'label'       => 'Kebijakan extra bed / baby cot',
            'placeholder' => 'Contoh: Baby cot gratis untuk anak <2 tahun (sesuai ketersediaan)',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('policies_rules', [
            'group_label' => 'House Rules & Ketentuan Tamu',
            'field_key'   => 'smoking_policy',
            'label'       => 'Kebijakan merokok',
            'placeholder' => 'Contoh: Dilarang merokok di dalam kamar, hanya di area terbuka/balkon',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('policies_rules', [
            'group_label' => 'House Rules & Ketentuan Tamu',
            'field_key'   => 'pet_policy',
            'label'       => 'Kebijakan hewan peliharaan',
            'placeholder' => 'Contoh: Hewan peliharaan tidak diizinkan',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('policies_rules', [
            'group_label' => 'House Rules & Ketentuan Tamu',
            'field_key'   => 'noise_party_policy',
            'label'       => 'Aturan kebisingan / acara / pesta',
            'placeholder' => 'Contoh: Jam tenang mulai 22:00, tidak diperbolehkan mengadakan pesta',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('policies_rules', [
            'group_label' => 'House Rules & Ketentuan Tamu',
            'field_key'   => 'late_checkin_policy',
            'label'       => 'Ketentuan check-in terlambat',
            'placeholder' => 'Contoh: Harap konfirmasi H-1 jika tiba di atas pukul 22:00',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('policies_rules', [
            'group_label' => 'House Rules & Ketentuan Tamu',
            'field_key'   => 'guest_id_requirement',
            'label'       => 'Ketentuan identitas tamu',
            'placeholder' => 'Contoh: Wajib menunjukkan KTP / Paspor asli saat check-in',
            'field_type'  => 'text',
            'column_span' => 12,
        ]);
        $add('policies_rules', [
            'group_label' => 'House Rules & Ketentuan Tamu',
            'field_key'   => 'additional_house_rules',
            'label'       => 'House rules tambahan',
            'placeholder' => 'Aturan tambahan lainnya jika ada...',
            'field_type'  => 'textarea',
            'column_span' => 12,
        ]);

        // =========================================================
        // SECTION H: Informasi Pembayaran & Rekening
        // =========================================================
        $add('payment_bank', [
            'field_key'   => 'bank_account_holder',
            'label'       => 'Nama pemilik rekening',
            'placeholder' => 'Sesuai buku tabungan / rekening koran',
            'field_type'  => 'text',
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('payment_bank', [
            'field_key'   => 'bank_name',
            'label'       => 'Nama bank',
            'placeholder' => 'Contoh: BCA / Mandiri / BNI / BRI',
            'field_type'  => 'text',
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('payment_bank', [
            'field_key'   => 'bank_account_number',
            'label'       => 'Nomor rekening',
            'placeholder' => 'Nomor rekening tanpa spasi/tanda hubung',
            'field_type'  => 'text',
            'is_required' => 1,
            'column_span' => 6,
        ]);
        $add('payment_bank', [
            'field_key'   => 'bank_branch',
            'label'       => 'Cabang bank (jika diperlukan)',
            'placeholder' => 'Contoh: KCU Denpasar',
            'field_type'  => 'text',
            'column_span' => 6,
        ]);
        $add('payment_bank', [
            'field_key'   => 'bank_country',
            'label'       => 'Negara rekening',
            'placeholder' => 'Indonesia',
            'field_type'  => 'text',
            'column_span' => 4,
        ]);
        $add('payment_bank', [
            'field_key'   => 'bank_currency',
            'label'       => 'Mata uang rekening',
            'field_type'  => 'select',
            'options'     => ['IDR', 'USD', 'EUR', 'AUD', 'Lainnya'],
            'column_span' => 4,
        ]);
        $add('payment_bank', [
            'field_key'   => 'bank_swift_code',
            'label'       => 'SWIFT / kode bank (jika diminta)',
            'placeholder' => 'Contoh: CENAIDJA / BMRIIDJA',
            'field_type'  => 'text',
            'column_span' => 4,
        ]);
        $add('payment_bank', [
            'field_key'   => 'payee_name',
            'label'       => 'Nama penerima pembayaran',
            'placeholder' => 'Nama individu atau perusahaan penerima payout',
            'field_type'  => 'text',
            'column_span' => 12,
        ]);
        $add('payment_bank', [
            'field_key'   => 'bank_holder_address',
            'label'       => 'Alamat pemilik rekening (jika diminta)',
            'placeholder' => 'Alamat sesuai data bank',
            'field_type'  => 'textarea',
            'column_span' => 6,
        ]);
        $add('payment_bank', [
            'field_key'   => 'payment_notes',
            'label'       => 'Catatan pembayaran',
            'placeholder' => 'Catatan tambahan terkait rekening atau verifikasi payout...',
            'field_type'  => 'textarea',
            'column_span' => 6,
        ]);

        // =========================================================
        // SECTION I: Channel Manager / Sistem Distribusi
        // =========================================================
        $add('channel_manager', [
            'field_key'   => 'uses_channel_manager',
            'label'       => 'Menggunakan Channel Manager?',
            'field_type'  => 'radio_cards',
            'options'     => ['Ya', 'Tidak / Belum Ada'],
            'is_required' => 1,
            'column_span' => 12,
        ]);

        $cmCond = ['field_key' => 'uses_channel_manager', 'operator' => 'equals', 'value' => 'Ya'];
        $add('channel_manager', [
            'field_key'   => 'cm_name',
            'label'       => 'Nama Channel Manager',
            'placeholder' => 'Contoh: SiteMinder, STAAH, Cloudbeds, Channex, Little Hotelier',
            'field_type'  => 'text',
            'column_span' => 6,
            'conditional' => $cmCond,
        ]);
        $add('channel_manager', [
            'field_key'   => 'cm_property_id',
            'label'       => 'Property ID / Hotel ID',
            'placeholder' => 'ID properti di sistem Channel Manager',
            'field_type'  => 'text',
            'column_span' => 6,
            'conditional' => $cmCond,
        ]);
        $add('channel_manager', [
            'field_key'   => 'cm_room_type_id',
            'label'       => 'Room ID / Room Type ID',
            'placeholder' => 'ID tipe kamar untuk mapping',
            'field_type'  => 'text',
            'column_span' => 6,
            'conditional' => $cmCond,
        ]);
        $add('channel_manager', [
            'field_key'   => 'cm_rate_plan_id',
            'label'       => 'Rate Plan ID',
            'placeholder' => 'ID rate plan untuk mapping',
            'field_type'  => 'text',
            'column_span' => 6,
            'conditional' => $cmCond,
        ]);
        $add('channel_manager', [
            'field_key'   => 'cm_pms_booking_engine',
            'label'       => 'Nama booking engine / PMS',
            'placeholder' => 'Jika berbeda dengan Channel Manager',
            'field_type'  => 'text',
            'column_span' => 6,
            'conditional' => $cmCond,
        ]);
        $add('channel_manager', [
            'field_key'   => 'cm_support_contact',
            'label'       => 'Kontak support / account manager',
            'placeholder' => 'Email / telepon support Channel Manager',
            'field_type'  => 'text',
            'column_span' => 6,
            'conditional' => $cmCond,
        ]);
        $add('channel_manager', [
            'field_key'   => 'cm_connection_status',
            'label'       => 'Status koneksi Booking.com',
            'field_type'  => 'select',
            'options'     => ['Belum Terkoneksi', 'Menunggu Mapping', 'Sudah Aktif'],
            'column_span' => 12,
            'conditional' => $cmCond,
        ]);

        // =========================================================
        // SECTION J: Catatan Tambahan & Verifikasi Internal (Supervisor Only)
        // =========================================================
        $add('verification_internal', [
            'group_label' => 'Tindak Lanjut & Pemeriksaan Internal',
            'field_key'   => 'missing_data_notes',
            'label'       => 'Kekurangan data / dokumen',
            'field_type'  => 'textarea',
            'column_span' => 6,
        ]);
        $add('verification_internal', [
            'group_label' => 'Tindak Lanjut & Pemeriksaan Internal',
            'field_key'   => 'followup_pic_notes',
            'label'       => 'Tindak lanjut dan PIC',
            'field_type'  => 'textarea',
            'column_span' => 6,
        ]);

        $checklist = [
            'chk_identity' => 'Data identitas dan kontak sudah diperiksa',
            'chk_address'  => 'Alamat dan titik GPS sudah benar',
            'chk_units'    => 'Jumlah unit dan kapasitas sudah sesuai',
            'chk_photos'   => 'Foto sesuai kondisi aktual',
            'chk_pricing'  => 'Harga, kebijakan, dan fasilitas sudah disetujui',
            'chk_payment'  => 'Informasi pembayaran sudah diverifikasi',
            'chk_cm'       => 'Kesiapan Channel Manager sudah diperiksa (jika ada)',
        ];
        foreach ($checklist as $key => $label) {
            $add('verification_internal', [
                'group_label' => 'Pemeriksaan Akhir (Supervisor)',
                'field_key'   => $key,
                'label'       => $label,
                'field_type'  => 'radio_cards',
                'options'     => ['Lengkap', 'Belum'],
                'column_span' => 6,
            ]);
        }

        return $q;
    }
}
