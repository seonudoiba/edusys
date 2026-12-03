<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Mobile app, phase 1 (MOBILE_APP_PLAN.md): the API's sign-in.
 *
 *   api_tokens          one row per signed-in phone: the token's SHA-256 (the token itself is never stored),
 *                       who (staff, student or parent and their id), the device's name, last use, expiry
 *   api_devices         the phone's push notification token (Firebase), one per signed-in phone
 *   api_login_failures  failed sign-ins by address and username, to slow down guessing
 *   api_webpasses       one-use links (60 seconds) that open a page of the website's portal from the app,
 *                       signed in as the same person (paying fees, a report card's PDF)
 *   plan.mobile_app     whether a plan includes the app (on for every plan; Plan > edit to switch off)
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Mobile_api extends CI_Migration
{
    const TABLES = array(
        'api_tokens' => "CREATE TABLE `api_tokens` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `token_hash` char(64) NOT NULL,
            `user_type` varchar(8) NOT NULL, `user_id` int NOT NULL, `device` varchar(120) NOT NULL DEFAULT '', `platform` varchar(10) NOT NULL DEFAULT '',
            `app_version` varchar(20) NOT NULL DEFAULT '', `ip` varchar(45) NOT NULL DEFAULT '', `created_at` datetime NOT NULL, `last_used_at` datetime DEFAULT NULL,
            `expires_at` datetime NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `token_hash` (`token_hash`), KEY `school_user` (`school_id`, `user_type`, `user_id`))
            ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'api_devices' => "CREATE TABLE `api_devices` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `token_id` int NOT NULL,
            `user_type` varchar(8) NOT NULL, `user_id` int NOT NULL, `platform` varchar(10) NOT NULL DEFAULT '', `push_token` varchar(255) NOT NULL,
            `created_at` datetime NOT NULL, `updated_at` datetime DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `school_token` (`school_id`, `token_id`),
            KEY `school_user` (`school_id`, `user_type`, `user_id`), KEY `push_token` (`push_token`(64))) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'api_login_failures' => "CREATE TABLE `api_login_failures` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `ip` varchar(45) NOT NULL,
            `username` varchar(120) NOT NULL DEFAULT '', `created_at` datetime NOT NULL, PRIMARY KEY (`id`), KEY `school_ip` (`school_id`, `ip`, `created_at`),
            KEY `school_username` (`school_id`, `username`, `created_at`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'api_webpasses' => "CREATE TABLE `api_webpasses` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `code_hash` char(64) NOT NULL,
            `token_id` int NOT NULL, `user_type` varchar(8) NOT NULL, `user_id` int NOT NULL, `student_id` int DEFAULT NULL, `target` varchar(255) NOT NULL,
            `created_at` datetime NOT NULL, `expires_at` datetime NOT NULL, `used_at` datetime DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `code_hash` (`code_hash`))
            ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    );

    public function up()
    {
        foreach (self::TABLES as $table => $sql) {
            if (!$this->db->table_exists($table)) {
                $this->db->query($sql); // tenancy-lint: ok schema change
            }
        }
        if (!$this->db->field_exists('mobile_app', 'plan')) {
            $this->db->query('ALTER TABLE `plan` ADD COLUMN `mobile_app` TINYINT(1) NOT NULL DEFAULT 1'); // tenancy-lint: ok schema change
        }
    }

    public function down()
    {
        foreach (array_keys(self::TABLES) as $table) {
            if ($this->db->table_exists($table)) {
                $this->db->query('DROP TABLE `' . $table . '`'); // tenancy-lint: ok schema change
            }
        }
        if ($this->db->field_exists('mobile_app', 'plan')) {
            $this->db->query('ALTER TABLE `plan` DROP COLUMN `mobile_app`'); // tenancy-lint: ok schema change
        }
    }
}
