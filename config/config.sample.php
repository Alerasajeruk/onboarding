<?php
/**
 * Configuration Template
 * Copy to config.php or use install.php to generate automatically.
 */

return [
    'app_name' => 'Property Registration Portal',
    'app_url'  => '', // Leave empty for auto-detection, or set e.g. 'https://domainanda.com'
    'timezone' => 'Asia/Makassar',

    // Database configuration: 'mysql' (Hostinger) or 'sqlite' (local testing)
    'db' => [
        'driver'   => 'mysql',
        'host'     => 'localhost',
        'port'     => '3306',
        'database' => 'u123456789_property_reg',
        'username' => 'u123456789_admin',
        'password' => '',
        'charset'  => 'utf8mb4',
        // Used only when driver === 'sqlite'
        'sqlite_path' => __DIR__ . '/../database/local_dev.sqlite',
    ],

    'upload' => [
        'max_size_bytes' => 10 * 1024 * 1024, // 10 MB
        'allowed_ext'    => ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
        'allowed_mime'   => [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
        ],
    ],
];
