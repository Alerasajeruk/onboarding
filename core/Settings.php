<?php
/**
 * Portal White-Label Branding & Interactive UI Settings Manager
 */

require_once __DIR__ . '/Rbac.php';

class Settings
{
    public const DEFAULTS = [
        'brand_name'        => 'Property Registration',
        'brand_tagline'     => 'Booking.com Property Data Requirement',
        'brand_logo_url'    => '',
        'primary_color'     => '#003580',
        'support_whatsapp'  => '',
        'support_label'     => 'Butuh Bantuan?',
        'welcome_headline'  => 'Formulir Pengumpulan Data & Dokumen Properti',
        'welcome_subtext'   => 'Isi setiap kolom yang relevan dalam satu halaman ini. Seluruh isian tersimpan otomatis sehingga Anda bisa menutup dan melanjutkannya kapan saja.',
        'thankyou_message'  => 'Terima kasih! Data dan dokumen properti Anda telah diterima dan sedang diverifikasi oleh tim onboarding kami.',
    ];

    public static function getAll(PDO $pdo): array
    {
        Rbac::ensureSchema($pdo);
        $settings = self::DEFAULTS;
        try {
            $rows = $pdo->query('SELECT setting_key, setting_value FROM portal_settings')->fetchAll();
            foreach ($rows as $r) {
                $k = $r['setting_key'];
                if (array_key_exists($k, $settings) && $r['setting_value'] !== null) {
                    $settings[$k] = $r['setting_value'];
                }
            }
        } catch (Throwable $e) {
            // Return defaults safely
        }
        return $settings;
    }

    public static function saveMany(PDO $pdo, array $values): void
    {
        Rbac::ensureSchema($pdo);
        $driver = Database::driver();
        $now = date('Y-m-d H:i:s');

        if ($driver === 'sqlite') {
            $stmt = $pdo->prepare(
                'INSERT INTO portal_settings (setting_key, setting_value, updated_at)
                 VALUES (?, ?, ?)
                 ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = excluded.updated_at'
            );
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO portal_settings (setting_key, setting_value, updated_at)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)'
            );
        }

        foreach (self::DEFAULTS as $key => $defaultVal) {
            if (!array_key_exists($key, $values)) {
                continue;
            }
            $val = trim((string) $values[$key]);
            if ($key === 'primary_color' && !preg_match('/^#[0-9A-Fa-f]{6}$/', $val)) {
                $val = '#003580';
            }
            $stmt->execute([$key, $val, $now]);
        }
    }
}
