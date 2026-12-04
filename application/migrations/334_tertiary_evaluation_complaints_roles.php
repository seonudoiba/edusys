<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Higher institutions: course evaluation, result complaints, ready-made roles, pricing bands.
 *
 *   tx_eval_questions          the school's evaluation questions (ratings 1–5), ready-made ones to start
 *   tx_eval_responses          anonymous answers per course (and its lead lecturer) and semester: no student is stored
 *   tx_eval_done               who has evaluated a course (to stop a second time), kept apart from the answers
 *   tx_result_complaints       a student's complaint about a published grade: reason, fee and payment, remarker,
 *                              outcome (score changed or unchanged, or rejected), the scores before and after
 *   platform_plan_bands.kind   'school' (primary/secondary, as now) or 'tertiary' (higher institutions, their own bands)
 *
 * Existing higher institutions get the menus, permissions, the ready-made roles (Lecturer, HOD, Dean, Exams Officer,
 * Registrar, Bursar) and the evaluation questions (Institution::install).
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_evaluation_complaints_roles extends CI_Migration
{
    const TABLES = array(
        'tx_eval_questions' => "CREATE TABLE `tx_eval_questions` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `text` varchar(255) NOT NULL,
            `sort` int NOT NULL DEFAULT 0, `active` tinyint(1) NOT NULL DEFAULT 1, PRIMARY KEY (`id`), KEY `school_active` (`school_id`, `active`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_eval_responses' => "CREATE TABLE `tx_eval_responses` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `semester_id` int NOT NULL, `course_id` int NOT NULL,
            `staff_id` int DEFAULT NULL, `answers` text, `comment` text, `created_at` date DEFAULT NULL, PRIMARY KEY (`id`),
            KEY `school_semester_course` (`school_id`, `semester_id`, `course_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_eval_done' => "CREATE TABLE `tx_eval_done` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `semester_id` int NOT NULL, `course_id` int NOT NULL,
            `student_id` int NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `school_done` (`school_id`, `semester_id`, `course_id`, `student_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_result_complaints' => "CREATE TABLE `tx_result_complaints` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `student_id` int NOT NULL,
            `registration_course_id` int NOT NULL, `course_id` int NOT NULL, `semester_id` int NOT NULL, `reason` text, `fee` decimal(12,2) NOT NULL DEFAULT 0,
            `payment_ref` varchar(60) DEFAULT NULL, `paid_at` datetime DEFAULT NULL, `status` varchar(16) NOT NULL DEFAULT 'submitted', `remarker_id` int DEFAULT NULL,
            `before_ca` decimal(5,2) DEFAULT NULL, `before_exam` decimal(5,2) DEFAULT NULL, `before_total` decimal(5,2) DEFAULT NULL, `before_letter` varchar(4) DEFAULT NULL,
            `after_ca` decimal(5,2) DEFAULT NULL, `after_exam` decimal(5,2) DEFAULT NULL, `after_total` decimal(5,2) DEFAULT NULL, `after_letter` varchar(4) DEFAULT NULL,
            `response` varchar(500) DEFAULT NULL, `staff_id` int DEFAULT NULL, `resolved_at` datetime DEFAULT NULL, `created_at` datetime DEFAULT NULL, `updated_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `school_status` (`school_id`, `status`), KEY `school_student` (`school_id`, `student_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    );

    /** Higher-institution bands: larger schools, a rate per student per term (a session = three terms). */
    const TERTIARY_BANDS = array(
        array(1, 2000, 2500, 500000),
        array(2001, 5000, 2000, 1000000),
        array(5001, 15000, 1500, 1500000),
        array(15001, 40000, 1000, 2500000),
        array(40001, null, null, 4000000),
    );

    public function up()
    {
        foreach (self::TABLES as $table => $sql) {
            if (!$this->db->table_exists($table)) {
                $this->db->query($sql); // tenancy-lint: ok schema change
            }
        }
        $this->db->without_tenant(function ($db) {
            if (!$db->field_exists('kind', 'platform_plan_bands')) {
                $db->query("ALTER TABLE `platform_plan_bands` ADD `kind` varchar(10) NOT NULL DEFAULT 'school', ADD KEY `kind_min` (`kind`, `min_students`)"); // tenancy-lint: ok schema change
            }
            if (!$db->where('kind', 'tertiary')->count_all_results('platform_plan_bands')) {
                foreach (self::TERTIARY_BANDS as $b) {
                    $db->insert('platform_plan_bands', array('kind' => 'tertiary', 'min_students' => $b[0], 'max_students' => $b[1], 'rate_per_term' => $b[2], 'setup_fee' => $b[3]));
                }
            }
        });
        $this->db->data_cache = array(); // the table list was read before these tables existed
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
            $db->where_in('url', array('tertiary/evaluation', 'tertiary/complaints'))->delete('sidebar_sub_menus');
            $cats = array_column($db->select('id')->where_in('short_code', array('tx_evaluation', 'tx_complaints'))->get('permission_category')->result_array(), 'id');
            if ($cats) {
                $db->where_in('perm_cat_id', $cats)->delete('roles_permissions');
                $db->where_in('id', $cats)->delete('permission_category');
            }
            $roles = array_column($db->select('id')->where('school_id IS NOT NULL', null, false)->where('slug LIKE', 'tx-%')->get('roles')->result_array(), 'id');
            if ($roles && !$db->where_in('role_id', $roles)->count_all_results('staff_roles')) {
                $db->where_in('role_id', $roles)->delete('roles_permissions');
                $db->where_in('id', $roles)->delete('roles');
            }
            if ($db->field_exists('kind', 'platform_plan_bands')) {
                $db->where('kind', 'tertiary')->delete('platform_plan_bands');
                $db->query('ALTER TABLE `platform_plan_bands` DROP KEY `kind_min`, DROP `kind`'); // tenancy-lint: ok schema change
            }
        });
        foreach (array_reverse(array_keys(self::TABLES)) as $table) {
            if ($this->db->table_exists($table)) {
                $this->db->query('DROP TABLE `' . $table . '`'); // tenancy-lint: ok schema change
            }
        }
    }
}
