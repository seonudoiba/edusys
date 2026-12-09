<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Academic Calendar — Phase 2 module 1/14.
 *
 * Creates `calendar_events` table, unhides the `admin/calendar` sidebar entry
 * and the `academic_calendar` top-level menu (its sole child is now ready).
 */
class Migration_Add_academic_calendar extends CI_Migration
{
    public function up()
    {
        if (!$this->db->table_exists('calendar_events')) {
            $this->db->query("CREATE TABLE `calendar_events` (
                `id` int NOT NULL AUTO_INCREMENT,
                `school_id` int NOT NULL,
                `title` varchar(200) NOT NULL,
                `description` text NULL,
                `start_date` date NOT NULL,
                `end_date` date NOT NULL,
                `type` enum('event','holiday','exam','meeting','other') NOT NULL DEFAULT 'event',
                `audience` enum('all','students','staff','parents') NOT NULL DEFAULT 'all',
                `created_by` int NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_calendar_events_school_id` (`school_id`),
                KEY `idx_calendar_events_dates` (`school_id`, `start_date`, `end_date`),
                CONSTRAINT `fk_calendar_events_school` FOREIGN KEY (`school_id`) REFERENCES `school` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
        }

        $this->db->data_cache = array();
        $this->db->without_tenant(function ($db) {
            $db->where('url', 'admin/calendar')->update('sidebar_sub_menus', array('is_active' => 1));
            $db->where('lang_key', 'academic_calendar')->update('sidebar_menus', array('sidebar_display' => 1));
        });
    }

    public function down()
    {
        $this->db->without_tenant(function ($db) {
            $db->where('url', 'admin/calendar')->update('sidebar_sub_menus', array('is_active' => 0));
            $db->where('lang_key', 'academic_calendar')->update('sidebar_menus', array('sidebar_display' => 0));
        });

        if ($this->db->table_exists('calendar_events')) {
            $this->db->query('DROP TABLE `calendar_events`'); // tenancy-lint: ok schema change
        }
    }
}
