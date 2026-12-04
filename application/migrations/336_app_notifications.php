<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Mobile app, phase 3 (MOBILE_APP_PLAN.md section 5): notifications.
 *
 *   api_notifications   what the app shows in its inbox and pushes to the person's phones (App_push): who, the
 *                       kind (attendance, payment, fees_due, results, notice, message), a reference that makes
 *                       it once only, title, text, the student it is about, read, and how the push went
 *   api_push_marks      events already handled per school (a published exam, a notice, the day's fee reminder),
 *                       and when the school's notifications started (nothing older is announced)
 *   sch_settings.app_push_off   the kinds the school switched off (System Settings > App Notifications)
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_App_notifications extends CI_Migration
{
    const TABLES = array(
        'api_notifications' => "CREATE TABLE `api_notifications` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL,
            `user_type` varchar(8) NOT NULL, `user_id` int NOT NULL, `kind` varchar(20) NOT NULL, `ref` varchar(80) NOT NULL,
            `title` varchar(150) NOT NULL, `body` varchar(500) NOT NULL DEFAULT '', `student_id` int DEFAULT NULL, `data` text,
            `created_at` datetime NOT NULL, `read_at` datetime DEFAULT NULL,
            `push_state` tinyint NOT NULL DEFAULT 0 COMMENT '0 waiting, 1 sent, 2 no phone, 3 failed',
            `push_tries` tinyint NOT NULL DEFAULT 0, `pushed_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `once` (`school_id`, `user_type`, `user_id`, `ref`),
            KEY `inbox` (`school_id`, `user_type`, `user_id`, `id`), KEY `waiting` (`school_id`, `push_state`, `created_at`))
            ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'api_push_marks' => "CREATE TABLE `api_push_marks` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `mark` varchar(80) NOT NULL,
            `created_at` datetime NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `school_mark` (`school_id`, `mark`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    );

    public function up()
    {
        foreach (self::TABLES as $table => $sql) {
            if (!$this->db->table_exists($table)) {
                $this->db->query($sql); // tenancy-lint: ok schema change
            }
        }
        if (!$this->db->field_exists('app_push_off', 'sch_settings')) {
            $this->db->query("ALTER TABLE `sch_settings` ADD COLUMN `app_push_off` VARCHAR(255) NOT NULL DEFAULT ''"); // tenancy-lint: ok schema change
        }
    }

    public function down()
    {
        foreach (array_keys(self::TABLES) as $table) {
            if ($this->db->table_exists($table)) {
                $this->db->query('DROP TABLE `' . $table . '`'); // tenancy-lint: ok schema change
            }
        }
        if ($this->db->field_exists('app_push_off', 'sch_settings')) {
            $this->db->query('ALTER TABLE `sch_settings` DROP COLUMN `app_push_off`'); // tenancy-lint: ok schema change
        }
    }
}
