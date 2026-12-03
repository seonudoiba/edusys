<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Higher institutions, phase 6 (TERTIARY_PLAN.md section 6, phase 6): SIWES, projects, graduation, returns.
 *
 *   tx_placements       industrial training (SIWES/IT) or apprenticeship: company, address, industry supervisor,
 *                       school supervisor, dates, a private link for the industry supervisor, the assessment
 *   tx_logbook          the weekly logbook: the student's entry, the industry and school supervisors' sign-off
 *   tx_projects         final-year (and postgraduate) projects: title, supervisors, external examiner, committee, scores
 *   tx_project_stages   proposal, chapters, seminars, defence, final copy: the file, the supervisor's decision
 *   tx_graduands        the graduating list: final-year check, clearance by units, Senate approval and its date,
 *                       the notification of result (with a code for the public check), convocation, certificate
 *
 * Existing higher institutions get the menus and permissions (Institution::install).
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_graduation extends CI_Migration
{
    const TABLES = array(
        'tx_placements' => "CREATE TABLE `tx_placements` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `student_id` int NOT NULL, `session_id` int NOT NULL,
            `course_id` int DEFAULT NULL, `kind` varchar(12) NOT NULL DEFAULT 'siwes', `company` varchar(150) NOT NULL, `address` varchar(255) NOT NULL DEFAULT '',
            `state` varchar(60) NOT NULL DEFAULT '', `industry_supervisor` varchar(120) NOT NULL DEFAULT '', `industry_phone` varchar(30) NOT NULL DEFAULT '',
            `industry_email` varchar(120) NOT NULL DEFAULT '', `staff_id` int DEFAULT NULL, `starts` date DEFAULT NULL, `ends` date DEFAULT NULL,
            `token` varchar(40) NOT NULL, `status` varchar(12) NOT NULL DEFAULT 'pending', `ca_score` decimal(5,2) DEFAULT NULL, `exam_score` decimal(5,2) DEFAULT NULL,
            `note` varchar(255) DEFAULT NULL, `created_at` datetime DEFAULT NULL, `updated_at` datetime DEFAULT NULL, PRIMARY KEY (`id`),
            UNIQUE KEY `token` (`token`), KEY `school_session` (`school_id`, `session_id`), KEY `school_student` (`school_id`, `student_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_logbook' => "CREATE TABLE `tx_logbook` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `placement_id` int NOT NULL, `week_no` int NOT NULL,
            `week_start` date DEFAULT NULL, `activities` text, `skills` varchar(255) DEFAULT NULL, `submitted_at` datetime DEFAULT NULL,
            `industry_ok_at` datetime DEFAULT NULL, `industry_comment` varchar(255) DEFAULT NULL, `school_ok_at` datetime DEFAULT NULL, `school_comment` varchar(255) DEFAULT NULL,
            `school_by` int DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `school_week` (`school_id`, `placement_id`, `week_no`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_projects' => "CREATE TABLE `tx_projects` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `student_id` int NOT NULL, `session_id` int NOT NULL,
            `course_id` int DEFAULT NULL, `kind` varchar(4) NOT NULL DEFAULT 'ug', `title` varchar(255) NOT NULL DEFAULT '', `abstract` text,
            `supervisor_id` int DEFAULT NULL, `co_supervisor_id` int DEFAULT NULL, `external_examiner` varchar(150) DEFAULT NULL, `committee` varchar(255) DEFAULT NULL,
            `status` varchar(12) NOT NULL DEFAULT 'proposed', `ca_score` decimal(5,2) DEFAULT NULL, `exam_score` decimal(5,2) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL, `updated_at` datetime DEFAULT NULL, PRIMARY KEY (`id`), KEY `school_session` (`school_id`, `session_id`),
            KEY `school_supervisor` (`school_id`, `supervisor_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_project_stages' => "CREATE TABLE `tx_project_stages` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `project_id` int NOT NULL, `stage` varchar(20) NOT NULL,
            `file` varchar(255) DEFAULT NULL, `note` varchar(255) DEFAULT NULL, `status` varchar(10) NOT NULL DEFAULT 'submitted', `comment` varchar(255) DEFAULT NULL,
            `submitted_at` datetime DEFAULT NULL, `reviewed_by` int DEFAULT NULL, `reviewed_at` datetime DEFAULT NULL, PRIMARY KEY (`id`),
            UNIQUE KEY `school_stage` (`school_id`, `project_id`, `stage`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_graduands' => "CREATE TABLE `tx_graduands` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `student_id` int NOT NULL, `programme_id` int NOT NULL,
            `session_id` int NOT NULL, `cgpa` decimal(4,2) DEFAULT NULL, `class_of_degree` varchar(60) DEFAULT NULL, `units_earned` int NOT NULL DEFAULT 0,
            `checks` text, `clearance` text, `status` varchar(12) NOT NULL DEFAULT 'candidate', `senate_date` date DEFAULT NULL, `approved_by` int DEFAULT NULL,
            `code` varchar(16) DEFAULT NULL, `revoked_at` datetime DEFAULT NULL, `convocation_date` date DEFAULT NULL, `certificate_no` varchar(40) DEFAULT NULL,
            `collected_at` datetime DEFAULT NULL, `collected_by` varchar(150) DEFAULT NULL, `created_at` datetime DEFAULT NULL, `updated_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `school_student_programme` (`school_id`, `student_id`, `programme_id`), UNIQUE KEY `code` (`code`),
            KEY `school_session_status` (`school_id`, `session_id`, `status`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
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
            $db->where_in('url', array('tertiary/placements', 'tertiary/projects', 'tertiary/graduation', 'tertiary/returns'))->delete('sidebar_sub_menus');
            $cats = array_column($db->select('id')->where_in('short_code', array('tx_placements', 'tx_projects', 'tx_graduation', 'tx_returns'))->get('permission_category')->result_array(), 'id');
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
