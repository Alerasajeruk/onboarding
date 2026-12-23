-- Property Registration System + Dynamic CMS
-- Target: MySQL 8.0+ / MariaDB 10.6+ (Hostinger Shared/Business/Cloud)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(80) NOT NULL,
    `description` VARCHAR(255) NULL,
    `permissions_json` LONGTEXT NOT NULL,
    `is_system` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(60) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `role_id` INT UNSIGNED NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `deletion_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `registration_id` INT UNSIGNED NOT NULL,
    `property_name` VARCHAR(180) NOT NULL,
    `token` VARCHAR(64) NOT NULL,
    `deleter_name` VARCHAR(120) NOT NULL,
    `admin_id` INT UNSIGNED NOT NULL,
    `admin_username` VARCHAR(60) NOT NULL,
    `deleted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_deletion_logs_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `form_sections` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(10) NOT NULL,
    `section_key` VARCHAR(60) NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT NULL,
    `icon` VARCHAR(50) NOT NULL DEFAULT 'building',
    `section_type` ENUM('standard', 'room_repeater', 'rate_table', 'supervisor_only') NOT NULL DEFAULT 'standard',
    `conditional_json` LONGTEXT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_form_sections_key` (`section_key`),
    KEY `idx_form_sections_order` (`sort_order`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `form_questions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `section_id` INT UNSIGNED NOT NULL,
    `group_label` VARCHAR(120) NULL,
    `field_key` VARCHAR(100) NOT NULL,
    `label` VARCHAR(255) NOT NULL,
    `placeholder` VARCHAR(255) NULL,
    `help_text` VARCHAR(500) NULL,
    `field_type` VARCHAR(40) NOT NULL DEFAULT 'text',
    `options_json` LONGTEXT NULL,
    `is_required` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `column_span` TINYINT NOT NULL DEFAULT 6,
    `conditional_json` LONGTEXT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_system` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_form_questions_key` (`field_key`),
    KEY `idx_form_questions_section` (`section_id`, `sort_order`, `is_active`),
    CONSTRAINT `fk_questions_section`
        FOREIGN KEY (`section_id`) REFERENCES `form_sections` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `registrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `token` VARCHAR(64) NOT NULL,
    `property_name` VARCHAR(180) NOT NULL,
    `client_name` VARCHAR(150) NULL,
    `client_whatsapp` VARCHAR(40) NULL,
    `client_email` VARCHAR(150) NULL,
    `admin_note` TEXT NULL,
    `status` ENUM('invited', 'draft', 'submitted', 'revision_needed', 'verified') NOT NULL DEFAULT 'invited',
    `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
    `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `answers_json` LONGTEXT NULL,
    `rooms_json` LONGTEXT NULL,
    `rates_json` LONGTEXT NULL,
    `declarant_name` VARCHAR(150) NULL,
    `declarant_date` DATE NULL,
    `declarant_signature` LONGTEXT NULL,
    `submitted_at` DATETIME NULL,
    `supervisor_name` VARCHAR(150) NULL,
    `supervisor_date` DATE NULL,
    `supervisor_checklist_json` LONGTEXT NULL,
    `supervisor_signature` LONGTEXT NULL,
    `verified_at` DATETIME NULL,
    `revision_note` TEXT NULL,
    `first_opened_at` DATETIME NULL,
    `last_autosave_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_registrations_token` (`token`),
    KEY `idx_registrations_status` (`status`),
    KEY `idx_registrations_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `registration_files` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `registration_id` INT UNSIGNED NOT NULL,
    `field_key` VARCHAR(100) NOT NULL,
    `original_name` VARCHAR(255) NOT NULL,
    `stored_name` VARCHAR(255) NOT NULL,
    `relative_path` VARCHAR(350) NOT NULL,
    `mime_type` VARCHAR(100) NOT NULL,
    `file_size` INT UNSIGNED NOT NULL,
    `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reg_files_reg_field` (`registration_id`, `field_key`),
    CONSTRAINT `fk_files_registration`
        FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
