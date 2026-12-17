-- Schema for Jestmore Nangabo Khapwondi Personal Profile
-- Compatible with MySQL 5.7+ / 8.0+ / MariaDB (XAMPP & InfinityFree)
-- Note: On InfinityFree, create your database in Control Panel first,
-- select it in phpMyAdmin, and then import this file.

CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `reference_code` CHAR(16) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(160) NOT NULL,
    `subject` VARCHAR(140) NOT NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('unread', 'read', 'archived') NOT NULL DEFAULT 'unread',
    `ip_hash` CHAR(64) DEFAULT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_reference_code` (`reference_code`),
    KEY `idx_status_created` (`status`, `created_at`),
    KEY `idx_ip_created` (`ip_hash`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
