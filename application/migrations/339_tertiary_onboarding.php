<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Newly admitted / fresh students' registrations & clearance (medicals, registry, bursary, faculty,
 * department, library, ICT/ID card, student affairs, and configurable units):
 *   tx_onboarding_units     school-configurable registration units and medical form flag
 *   tx_onboarding_records   each student's submission, attachment, and unit review/clearance status
 *
 * Existing higher institutions get the menu, permission category (tx_onboarding) and default units
 * via Institution::install().
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_onboarding extends CI_Migration
{
    public function up()
    {
        if (!$this->db->table_exists('tx_onboarding_units')) {
            $this->db->query("CREATE TABLE `tx_onboarding_units` (
                `id` int NOT NULL AUTO_INCREMENT,
                `school_id` int NOT NULL,
                `code` varchar(30) NOT NULL,
                `name` varchar(100) NOT NULL,
                `kind` varchar(20) NOT NULL DEFAULT 'general',
                `description` varchar(255) NOT NULL DEFAULT '',
                `requires_upload` tinyint(1) NOT NULL DEFAULT 0,
                `sort` int NOT NULL DEFAULT 0,
                `active` tinyint(1) NOT NULL DEFAULT 1,
                `created_at` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `school_sort` (`school_id`, `sort`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
        }
        if (!$this->db->table_exists('tx_onboarding_records')) {
            $this->db->query("CREATE TABLE `tx_onboarding_records` (
                `id` int NOT NULL AUTO_INCREMENT,
                `school_id` int NOT NULL,
                `student_id` int NOT NULL,
                `session_id` int NOT NULL,
                `unit_id` int NOT NULL,
                `status` varchar(20) NOT NULL DEFAULT 'pending',
                `form_data` text,
                `attachment` varchar(255) DEFAULT NULL,
                `staff_ref` varchar(80) DEFAULT NULL,
                `staff_note` varchar(255) DEFAULT NULL,
                `submitted_at` datetime DEFAULT NULL,
                `reviewed_by` int DEFAULT NULL,
                `reviewed_at` datetime DEFAULT NULL,
                `created_at` datetime DEFAULT NULL,
                `updated_at` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `school_student_unit` (`school_id`, `student_id`, `unit_id`),
                KEY `school_session_status` (`school_id`, `session_id`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
        }
        $this->db->data_cache = array();

        $this->load->library('Institution');
        $this->db->without_tenant(function ($db) {
            if ($db->field_exists('institution_type', 'school')) {
                foreach ($db->select('id')->where('institution_type <>', 'secondary')->get('school')->result_array() as $s) {
                    if ($db->where('school_id', (int) $s['id'])->count_all_results('sch_settings')) {
                        $this->institution->install((int) $s['id']);
                    }
                }
            }
        });
    }

    public function down()
    {
        $this->db->without_tenant(function ($db) {
            $db->where_in('url', array('tertiary/onboarding'))->delete('sidebar_sub_menus');
            $cats = array_column($db->select('id')->where_in('short_code', array('tx_onboarding'))->get('permission_category')->result_array(), 'id');
            if ($cats) {
                $db->where_in('perm_cat_id', $cats)->delete('roles_permissions');
                $db->where_in('id', $cats)->delete('permission_category');
            }
        });
        if ($this->db->table_exists('tx_onboarding_records')) {
            $this->db->query('DROP TABLE `tx_onboarding_records`'); // tenancy-lint: ok schema change
        }
        if ($this->db->table_exists('tx_onboarding_units')) {
            $this->db->query('DROP TABLE `tx_onboarding_units`'); // tenancy-lint: ok schema change
        }
    }
}
