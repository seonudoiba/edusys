<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Higher institutions, vocational track (TERTIARY_PLAN.md section 7): cohorts and competency assessment.
 *
 *   tx_cohorts          a batch of a trade (programme): name, start and end (any month), instructor, capacity, status
 *   tx_cohort_members   the students of a cohort; the certificate's code once every unit is competent
 *   tx_unit_tasks       the practical tasks of a unit (course)
 *   tx_competence       a student's assessment in a unit: not assessed / not yet competent / competent, hours logged,
 *                       tasks done, the portfolio evidence they uploaded, the assessor
 *
 * Vocational schools get the Cohorts menu and permission (Institution::install).
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_vocational extends CI_Migration
{
    const TABLES = array(
        'tx_cohorts' => "CREATE TABLE `tx_cohorts` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `programme_id` int NOT NULL, `name` varchar(120) NOT NULL,
            `starts` date DEFAULT NULL, `ends` date DEFAULT NULL, `staff_id` int DEFAULT NULL, `capacity` int NOT NULL DEFAULT 0, `status` varchar(12) NOT NULL DEFAULT 'planned',
            `created_at` datetime DEFAULT NULL, PRIMARY KEY (`id`), KEY `school_programme` (`school_id`, `programme_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_cohort_members' => "CREATE TABLE `tx_cohort_members` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `cohort_id` int NOT NULL, `student_id` int NOT NULL,
            `status` varchar(12) NOT NULL DEFAULT 'active', `joined_at` datetime DEFAULT NULL, `code` varchar(16) DEFAULT NULL, `certified_at` datetime DEFAULT NULL,
            `revoked_at` datetime DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `school_cohort_student` (`school_id`, `cohort_id`, `student_id`), UNIQUE KEY `code` (`code`))
            ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_unit_tasks' => "CREATE TABLE `tx_unit_tasks` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `course_id` int NOT NULL, `title` varchar(200) NOT NULL,
            `sort` int NOT NULL DEFAULT 0, PRIMARY KEY (`id`), KEY `school_course` (`school_id`, `course_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_competence' => "CREATE TABLE `tx_competence` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `cohort_id` int NOT NULL, `student_id` int NOT NULL,
            `course_id` int NOT NULL, `status` varchar(14) NOT NULL DEFAULT 'not_assessed', `hours` decimal(6,1) NOT NULL DEFAULT 0, `tasks_done` text,
            `evidence` varchar(255) DEFAULT NULL, `evidence_note` varchar(255) DEFAULT NULL, `comment` varchar(255) DEFAULT NULL, `assessor_id` int DEFAULT NULL,
            `assessed_at` datetime DEFAULT NULL, `updated_at` datetime DEFAULT NULL, PRIMARY KEY (`id`),
            UNIQUE KEY `school_unit` (`school_id`, `cohort_id`, `student_id`, `course_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    );

    public function up()
    {
        foreach (self::TABLES as $table => $sql) {
            if (!$this->db->table_exists($table)) {
                $this->db->query($sql); // tenancy-lint: ok schema change
            }
        }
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
            $db->where_in('url', array('tertiary/cohorts'))->delete('sidebar_sub_menus');
            $cats = array_column($db->select('id')->where_in('short_code', array('tx_cohorts'))->get('permission_category')->result_array(), 'id');
            if ($cats) {
                $db->where_in('perm_cat_id', $cats)->delete('roles_permissions');
                $db->where_in('id', $cats)->delete('permission_category');
            }
        });
        foreach (array_reverse(array_keys(self::TABLES)) as $table) {
            if ($this->db->table_exists($table)) {
                $this->db->query('DROP TABLE `' . $table . '`'); // tenancy-lint: ok schema change
            }
        }
    }
}
