<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Higher institutions, phase 2 (TERTIARY_PLAN.md section 4): course registration.
 *
 *   tx_registrations          a student's registration for a semester: draft → submitted → adviser_approved
 *                             → approved, or returned (with the reason); who approved and when
 *   tx_registration_courses   its courses (normal, elective, carry_over, extra); a dropped course keeps its row
 *                             (dropped_at), so every change during add/drop is kept
 *   tx_course_allocations     which lecturer teaches which course in a semester (lead or assistant)
 *   tx_advisers               level advisers: a member of staff for a level (and a programme, or all)
 *   tx_settings               a higher institution's settings (pay before registration, lecturer load limit)
 *
 * Existing higher institutions get the new menus and permissions (Institution::install); primary and
 * secondary schools get nothing.
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_registration extends CI_Migration
{
    const TABLES = array('tx_registration_courses', 'tx_registrations', 'tx_course_allocations', 'tx_advisers', 'tx_settings');

    public function up()
    {
        $tables = array(
            'tx_registrations' => "`student_id` int NOT NULL, `semester_id` int NOT NULL, `programme_id` int NOT NULL, `level_id` int NOT NULL,
                `status` varchar(20) NOT NULL DEFAULT 'draft', `total_units` int NOT NULL DEFAULT 0, `is_late` tinyint(1) NOT NULL DEFAULT 0,
                `submitted_at` datetime DEFAULT NULL, `adviser_by` int DEFAULT NULL, `adviser_at` datetime DEFAULT NULL,
                `approved_by` int DEFAULT NULL, `approved_at` datetime DEFAULT NULL, `return_reason` varchar(255) DEFAULT NULL,
                `returned_by` int DEFAULT NULL, `returned_at` datetime DEFAULT NULL, `updated_at` datetime DEFAULT NULL,
                UNIQUE KEY `school_student_semester` (`school_id`, `student_id`, `semester_id`), KEY `school_semester_status` (`school_id`, `semester_id`, `status`)",
            'tx_registration_courses' => "`registration_id` int NOT NULL, `course_id` int NOT NULL, `kind` varchar(12) NOT NULL DEFAULT 'normal',
                `units` int NOT NULL DEFAULT 0, `added_at` datetime DEFAULT NULL, `dropped_at` datetime DEFAULT NULL,
                KEY `school_reg` (`school_id`, `registration_id`), KEY `school_course` (`school_id`, `course_id`)",
            'tx_course_allocations' => "`semester_id` int NOT NULL, `course_id` int NOT NULL, `staff_id` int NOT NULL, `role` varchar(12) NOT NULL DEFAULT 'lead',
                UNIQUE KEY `school_sem_course_staff` (`school_id`, `semester_id`, `course_id`, `staff_id`), KEY `school_staff` (`school_id`, `staff_id`, `semester_id`)",
            'tx_advisers' => "`programme_id` int DEFAULT NULL, `level_id` int NOT NULL, `staff_id` int NOT NULL,
                KEY `school_level` (`school_id`, `level_id`), KEY `school_staff` (`school_id`, `staff_id`)",
            'tx_settings' => "`name` varchar(60) NOT NULL, `value` varchar(255) NOT NULL DEFAULT '', UNIQUE KEY `school_name` (`school_id`, `name`)",
        );
        foreach ($tables as $name => $cols) {
            if (!$this->db->table_exists($name)) {
                $this->db->query("CREATE TABLE `$name` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, $cols,
                    `created_at` datetime DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
            }
        }
        // higher institutions already set up get the new menus and permissions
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
            $db->where_in('url', array('tertiary/registrations', 'tertiary/allocation', 'tertiary/mycourses'))->delete('sidebar_sub_menus');
            $cats = array_column($db->select('id')->where_in('short_code', array('tx_registration', 'tx_allocation', 'tx_my_courses'))->get('permission_category')->result_array(), 'id');
            if ($cats) {
                $db->where_in('perm_cat_id', $cats)->delete('roles_permissions');
                $db->where_in('id', $cats)->delete('permission_category');
            }
        });
        foreach (self::TABLES as $t) {
            if ($this->db->table_exists($t)) {
                $this->db->query('DROP TABLE `' . $t . '`'); // tenancy-lint: ok schema change
            }
        }
    }
}
