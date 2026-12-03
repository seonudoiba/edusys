<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Higher institutions, phase 1 (TERTIARY_PLAN.md section 3): the institution type and the academic structure.
 *
 *   school.institution_type   secondary (every school until now, and the default), university, polytechnic,
 *                             college_education, monotechnic, vocational, pre_degree
 *   tx_faculties / tx_departments      faculties (a polytechnic's "schools") and their departments
 *   tx_levels                 100 Level, ND1, NCE I... Each level is mirrored as a class (class_id).
 *   tx_programmes             B.Sc Computer Science, ND Accountancy... Each is mirrored as a section
 *                             (section_id), so a student's class/section = level/programme and the
 *                             existing features by class (fees, CBT, attendance, ID cards) keep working.
 *   tx_semesters              semesters of a session, with registration and exam dates
 *   tx_courses, tx_course_prereqs, tx_programme_courses (curriculum by version), tx_credit_limits
 *   tx_student_programmes     a student's programme, entry, level and status (history kept)
 *   tx_fee_rules              fee groups assigned by programme, level, study mode and entry mode
 *
 * No school changes here: every school stays secondary until the platform sets another type
 * (Schools > Edit), which installs the tertiary menus for that school only (libraries/Institution.php).
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_foundation extends CI_Migration
{
    const TABLES = array('tx_fee_rules', 'tx_student_programmes', 'tx_credit_limits', 'tx_programme_courses', 'tx_course_prereqs', 'tx_courses',
        'tx_semesters', 'tx_programmes', 'tx_levels', 'tx_departments', 'tx_faculties');

    public function up()
    {
        if (!$this->db->field_exists('institution_type', 'school')) {
            $this->db->query("ALTER TABLE `school` ADD `institution_type` varchar(20) NOT NULL DEFAULT 'secondary'"); // tenancy-lint: ok schema change
        }
        $tables = array(
            'tx_faculties' => "`name` varchar(150) NOT NULL, `code` varchar(20) NOT NULL DEFAULT '', `dean_staff_id` int DEFAULT NULL, `sort` int NOT NULL DEFAULT 0,
                KEY `school_sort` (`school_id`, `sort`)",
            'tx_departments' => "`faculty_id` int NOT NULL, `name` varchar(150) NOT NULL, `code` varchar(20) NOT NULL, `hod_staff_id` int DEFAULT NULL, `sort` int NOT NULL DEFAULT 0,
                UNIQUE KEY `school_code` (`school_id`, `code`), KEY `school_faculty` (`school_id`, `faculty_id`)",
            'tx_levels' => "`name` varchar(40) NOT NULL, `rank` int NOT NULL, `class_id` int DEFAULT NULL,
                UNIQUE KEY `school_rank` (`school_id`, `rank`)",
            'tx_programmes' => "`department_id` int NOT NULL, `name` varchar(150) NOT NULL, `code` varchar(20) NOT NULL,
                `award` varchar(30) NOT NULL DEFAULT '', `award_title` varchar(200) NOT NULL DEFAULT '',
                `study_mode` varchar(20) NOT NULL DEFAULT 'full_time', `duration_years` int NOT NULL DEFAULT 4,
                `first_level_id` int DEFAULT NULL, `entry_level_ids` varchar(200) NOT NULL DEFAULT '',
                `min_credits` int NOT NULL DEFAULT 0, `curriculum_version` varchar(20) NOT NULL DEFAULT '',
                `section_id` int DEFAULT NULL, `active` tinyint(1) NOT NULL DEFAULT 1,
                UNIQUE KEY `school_code` (`school_id`, `code`), KEY `school_dept` (`school_id`, `department_id`)",
            'tx_semesters' => "`session_id` int NOT NULL, `name` varchar(60) NOT NULL, `number` tinyint NOT NULL,
                `starts` date DEFAULT NULL, `ends` date DEFAULT NULL, `registration_opens` date DEFAULT NULL, `registration_closes` date DEFAULT NULL,
                `add_drop_closes` date DEFAULT NULL, `exams_start` date DEFAULT NULL, `results_release` date DEFAULT NULL,
                `is_current` tinyint(1) NOT NULL DEFAULT 0,
                UNIQUE KEY `school_session_number` (`school_id`, `session_id`, `number`)",
            'tx_courses' => "`department_id` int NOT NULL, `code` varchar(20) NOT NULL, `title` varchar(200) NOT NULL,
                `credit_units` int NOT NULL DEFAULT 0, `hours` int NOT NULL DEFAULT 0, `level_id` int DEFAULT NULL, `semester_number` tinyint NOT NULL DEFAULT 1,
                `kind` varchar(12) NOT NULL DEFAULT 'core', `has_practical` tinyint(1) NOT NULL DEFAULT 0, `description` text,
                `active` tinyint(1) NOT NULL DEFAULT 1,
                UNIQUE KEY `school_code` (`school_id`, `code`), KEY `school_dept` (`school_id`, `department_id`)",
            'tx_course_prereqs' => "`course_id` int NOT NULL, `requires_course_id` int NOT NULL, `kind` varchar(12) NOT NULL DEFAULT 'prerequisite',
                UNIQUE KEY `school_pair` (`school_id`, `course_id`, `requires_course_id`)",
            'tx_programme_courses' => "`programme_id` int NOT NULL, `course_id` int NOT NULL, `level_id` int NOT NULL, `semester_number` tinyint NOT NULL,
                `kind` varchar(12) NOT NULL DEFAULT 'core', `curriculum_version` varchar(20) NOT NULL DEFAULT '',
                UNIQUE KEY `school_prog_course` (`school_id`, `programme_id`, `curriculum_version`, `course_id`),
                KEY `school_prog_level` (`school_id`, `programme_id`, `level_id`, `semester_number`)",
            'tx_credit_limits' => "`programme_id` int DEFAULT NULL, `level_id` int DEFAULT NULL, `semester_number` tinyint NOT NULL DEFAULT 1,
                `min_units` int NOT NULL DEFAULT 0, `max_units` int NOT NULL DEFAULT 0, KEY `school_prog` (`school_id`, `programme_id`)",
            'tx_student_programmes' => "`student_id` int NOT NULL, `programme_id` int NOT NULL, `curriculum_version` varchar(20) NOT NULL DEFAULT '',
                `entry_session_id` int DEFAULT NULL, `entry_mode` varchar(20) NOT NULL DEFAULT 'utme', `entry_level_id` int DEFAULT NULL,
                `current_level_id` int DEFAULT NULL, `status` varchar(20) NOT NULL DEFAULT 'active', `status_reason` varchar(255) DEFAULT NULL,
                `expected_graduation_session_id` int DEFAULT NULL, `graduated_session_id` int DEFAULT NULL, `updated_at` datetime DEFAULT NULL,
                KEY `school_student` (`school_id`, `student_id`), KEY `school_programme` (`school_id`, `programme_id`, `status`)",
            'tx_fee_rules' => "`fee_session_group_id` int NOT NULL, `programme_id` int DEFAULT NULL, `level_id` int DEFAULT NULL,
                `study_mode` varchar(20) DEFAULT NULL, `entry_mode` varchar(20) DEFAULT NULL, KEY `school_group` (`school_id`, `fee_session_group_id`)",
        );
        foreach ($tables as $name => $cols) {
            if (!$this->db->table_exists($name)) {
                $this->db->query("CREATE TABLE `$name` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, $cols,
                    `created_at` datetime DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
            }
        }
    }

    public function down()
    {
        // Tertiary schools go back to secondary first (their menus and mirrored classes are removed).
        $this->load->library('Institution');
        $this->db->without_tenant(function ($db) {
            if ($db->field_exists('institution_type', 'school')) {
                foreach ($db->select('id')->where('institution_type <>', 'secondary')->get('school')->result_array() as $s) {
                    $this->institution->uninstall((int) $s['id']);
                }
            }
        });
        foreach (self::TABLES as $t) {
            if ($this->db->table_exists($t)) {
                $this->db->query('DROP TABLE `' . $t . '`'); // tenancy-lint: ok schema change
            }
        }
        if ($this->db->field_exists('institution_type', 'school')) {
            $this->db->query('ALTER TABLE `school` DROP `institution_type`'); // tenancy-lint: ok schema change
        }
    }
}
