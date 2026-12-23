<?php
/**
 * Database Connection Singleton (PDO)
 * Supports MySQL/MariaDB (Hostinger production) and SQLite (local testing).
 */

class Database
{
    private static ?PDO $pdo = null;
    private static ?array $config = null;

    public static function getConfig(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }

        $configPath = __DIR__ . '/../config/config.php';
        if (file_exists($configPath)) {
            self::$config = require $configPath;
        } else {
            self::$config = require __DIR__ . '/../config/config.sample.php';
        }

        if (!empty(self::$config['timezone'])) {
            date_default_timezone_set(self::$config['timezone']);
        }

        return self::$config;
    }

    public static function isInstalled(): bool
    {
        return file_exists(__DIR__ . '/../config/config.php')
            && file_exists(__DIR__ . '/../config/installed.lock');
    }

    public static function driver(): string
    {
        $cfg = self::getConfig();
        return $cfg['db']['driver'] ?? 'mysql';
    }

    public static function getConnection(?array $overrideDbConfig = null): PDO
    {
        if ($overrideDbConfig === null && self::$pdo !== null) {
            return self::$pdo;
        }

        $cfg = self::getConfig();
        $db = $overrideDbConfig ?? $cfg['db'];
        $driver = $db['driver'] ?? 'mysql';

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        if ($driver === 'sqlite') {
            $sqlitePath = $db['sqlite_path'] ?? (__DIR__ . '/../database/local_dev.sqlite');
            $dir = dirname($sqlitePath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $pdo = new PDO('sqlite:' . $sqlitePath, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON;');
        } else {
            $host = $db['host'] ?? 'localhost';
            $port = $db['port'] ?? '3306';
            $name = $db['database'] ?? '';
            $charset = $db['charset'] ?? 'utf8mb4';
            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
            $pdo = new PDO($dsn, $db['username'] ?? '', $db['password'] ?? '', $options);
        }

        if ($overrideDbConfig === null) {
            self::$pdo = $pdo;
        }

        return $pdo;
    }

    /**
     * Initialize database schema on either MySQL or SQLite.
     */
    public static function initSchema(PDO $pdo, string $driver = 'mysql'): void
    {
        if ($driver === 'sqlite') {
            $sql = <<<SQL
CREATE TABLE IF NOT EXISTS admins (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    full_name TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS form_sections (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL,
    section_key TEXT NOT NULL UNIQUE,
    title TEXT NOT NULL,
    description TEXT NULL,
    icon TEXT NOT NULL DEFAULT 'building',
    section_type TEXT NOT NULL DEFAULT 'standard',
    conditional_json TEXT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS form_questions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    section_id INTEGER NOT NULL,
    group_label TEXT NULL,
    field_key TEXT NOT NULL UNIQUE,
    label TEXT NOT NULL,
    placeholder TEXT NULL,
    help_text TEXT NULL,
    field_type TEXT NOT NULL DEFAULT 'text',
    options_json TEXT NULL,
    is_required INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    column_span INTEGER NOT NULL DEFAULT 6,
    conditional_json TEXT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0,
    is_system INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (section_id) REFERENCES form_sections(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS registrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    token TEXT NOT NULL UNIQUE,
    property_name TEXT NOT NULL,
    client_name TEXT NULL,
    client_whatsapp TEXT NULL,
    client_email TEXT NULL,
    admin_note TEXT NULL,
    status TEXT NOT NULL DEFAULT 'invited',
    is_locked INTEGER NOT NULL DEFAULT 0,
    progress_percent INTEGER NOT NULL DEFAULT 0,
    answers_json TEXT NULL,
    rooms_json TEXT NULL,
    rates_json TEXT NULL,
    declarant_name TEXT NULL,
    declarant_date TEXT NULL,
    declarant_signature TEXT NULL,
    submitted_at TEXT NULL,
    supervisor_name TEXT NULL,
    supervisor_date TEXT NULL,
    supervisor_checklist_json TEXT NULL,
    supervisor_signature TEXT NULL,
    verified_at TEXT NULL,
    revision_note TEXT NULL,
    first_opened_at TEXT NULL,
    last_autosave_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS registration_files (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    registration_id INTEGER NOT NULL,
    field_key TEXT NOT NULL,
    original_name TEXT NOT NULL,
    stored_name TEXT NOT NULL,
    relative_path TEXT NOT NULL,
    mime_type TEXT NOT NULL,
    file_size INTEGER NOT NULL,
    uploaded_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE ON UPDATE CASCADE
);
SQL;
            $pdo->exec($sql);
            return;
        }

        $schemaFile = __DIR__ . '/../database/schema.sql';
        if (!file_exists($schemaFile)) {
            throw new RuntimeException('Schema file not found: database/schema.sql');
        }
        $sql = file_get_contents($schemaFile);
        // Split statements safely on semicolon + newline
        $statements = preg_split('/;\s*(\r?\n|$)/', $sql);
        foreach ($statements as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '' || str_starts_with($stmt, '--')) {
                continue;
            }
            $pdo->exec($stmt);
        }
    }

    public static function getBaseUrl(): string
    {
        $cfg = self::getConfig();
        if (!empty($cfg['app_url'])) {
            return rtrim($cfg['app_url'], '/');
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
        // Normalize if called from /api/... or /admin/...
        $scriptDir = str_replace('\\', '/', $scriptDir);
        $basePath = preg_replace('#/(api(/admin)?|admin)$#', '', $scriptDir);
        $basePath = rtrim($basePath, '/');

        return $scheme . '://' . $host . $basePath;
    }

    public static function assetUrl(string $relativePath): string
    {
        $clean = ltrim($relativePath, '/');
        $fullPath = __DIR__ . '/../' . $clean;
        $ver = is_file($fullPath) ? (string) filemtime($fullPath) : '1';
        return self::getBaseUrl() . '/' . $clean . '?v=' . $ver;
    }

    public static function sendNoCacheHeaders(): void
    {
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
            header('X-LiteSpeed-Cache-Control: no-cache');
        }
    }
}
