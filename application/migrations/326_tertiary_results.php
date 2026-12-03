<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Higher institutions, phase 3 (TERTIARY_PLAN.md section 5): results.
 *
 *   tx_grading_scales / tx_grade_bands / tx_class_bands   grading scales (5-point university, 4-point
 *                             polytechnic, NCE, pre-degree), their grade bands and classes of degree
 *   tx_programmes.grading_scale_id                       a programme's scale (empty: the school's default)
 *   tx_courses.ca_max, exam_max                          the CA / exam split (default 30 / 70)
 *   tx_scores                 a registered course's score: CA, exam, total, grade, point, status
 *   tx_scores_audit           every change of a score: who, when, before, after, from where
 *   tx_course_results         a course's results in a semester: draft → submitted → HOD → Dean →
 *                             approved (Senate / Academic Board) → published; returned or unlocked with a reason
 *   tx_semester_results       each student's semester: TCU, TCE, TGP, GPA and the cumulative CGPA, standing
 *   tx_transcripts            transcripts issued, with the code their QR verification page uses
 *
 * Existing higher institutions get the default scales, menus and permissions (Institution::install).
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_results extends CI_Migration
{
    const TABLES = array('tx_transcripts', 'tx_semester_results', 'tx_course_results', 'tx_scores_audit', 'tx_scores', 'tx_class_bands', 'tx_grade_bands', 'tx_grading_scales');

    public function up()
    {
        $tables = array(
            'tx_grading_scales' => "`name` varchar(80) NOT NULL, `max_point` decimal(4,2) NOT NULL DEFAULT 5.00, `probation_cgpa` decimal(4,2) NOT NULL DEFAULT 0.00,
                `is_default` tinyint(1) NOT NULL DEFAULT 0",
            'tx_grade_bands' => "`scale_id` int NOT NULL, `min_score` decimal(5,2) NOT NULL, `max_score` decimal(5,2) NOT NULL, `letter` varchar(4) NOT NULL,
                `point` decimal(4,2) NOT NULL, `passed` tinyint(1) NOT NULL DEFAULT 1, `remark` varchar(40) NOT NULL DEFAULT '', KEY `school_scale` (`school_id`, `scale_id`)",
            'tx_class_bands' => "`scale_id` int NOT NULL, `min_cgpa` decimal(4,2) NOT NULL, `max_cgpa` decimal(4,2) NOT NULL, `name` varchar(60) NOT NULL,
                KEY `school_scale` (`school_id`, `scale_id`)",
            'tx_scores' => "`registration_course_id` int NOT NULL, `ca_score` decimal(5,2) DEFAULT NULL, `exam_score` decimal(5,2) DEFAULT NULL,
                `total` decimal(5,2) DEFAULT NULL, `letter` varchar(4) NOT NULL DEFAULT '', `point` decimal(4,2) NOT NULL DEFAULT 0.00, `passed` tinyint(1) NOT NULL DEFAULT 0,
                `status` varchar(12) NOT NULL DEFAULT 'normal', `entered_by` int DEFAULT NULL, `updated_at` datetime DEFAULT NULL,
                UNIQUE KEY `school_regcourse` (`school_id`, `registration_course_id`)",
            'tx_scores_audit' => "`score_id` int NOT NULL, `registration_course_id` int NOT NULL, `field` varchar(20) NOT NULL, `before` varchar(40) DEFAULT NULL,
                `after` varchar(40) DEFAULT NULL, `staff_id` int DEFAULT NULL, `source` varchar(12) NOT NULL DEFAULT 'entry', `note` varchar(255) DEFAULT NULL,
                KEY `school_regcourse` (`school_id`, `registration_course_id`)",
            'tx_course_results' => "`semester_id` int NOT NULL, `course_id` int NOT NULL, `stage` varchar(16) NOT NULL DEFAULT 'draft',
                `submitted_by` int DEFAULT NULL, `submitted_at` datetime DEFAULT NULL, `hod_by` int DEFAULT NULL, `hod_at` datetime DEFAULT NULL,
                `dean_by` int DEFAULT NULL, `dean_at` datetime DEFAULT NULL, `approved_by` int DEFAULT NULL, `approved_at` datetime DEFAULT NULL,
                `published_by` int DEFAULT NULL, `published_at` datetime DEFAULT NULL, `note` varchar(255) DEFAULT NULL, `updated_at` datetime DEFAULT NULL,
                UNIQUE KEY `school_sem_course` (`school_id`, `semester_id`, `course_id`)",
            'tx_semester_results' => "`student_id` int NOT NULL, `semester_id` int NOT NULL, `programme_id` int NOT NULL, `level_id` int NOT NULL,
                `tcu` int NOT NULL DEFAULT 0, `tce` int NOT NULL DEFAULT 0, `tgp` decimal(7,2) NOT NULL DEFAULT 0, `gpa` decimal(4,2) NOT NULL DEFAULT 0,
                `cum_tcu` int NOT NULL DEFAULT 0, `cum_tce` int NOT NULL DEFAULT 0, `cum_tgp` decimal(8,2) NOT NULL DEFAULT 0, `cgpa` decimal(4,2) NOT NULL DEFAULT 0,
                `standing` varchar(16) NOT NULL DEFAULT 'good', `carry_overs` varchar(500) NOT NULL DEFAULT '', `computed_at` datetime DEFAULT NULL,
                UNIQUE KEY `school_student_sem` (`school_id`, `student_id`, `semester_id`)",
            'tx_transcripts' => "`student_id` int NOT NULL, `code` varchar(24) NOT NULL, `cgpa` decimal(4,2) NOT NULL DEFAULT 0, `class_name` varchar(60) NOT NULL DEFAULT '',
                `issued_by` int DEFAULT NULL, `purpose` varchar(150) NOT NULL DEFAULT '', `revoked` tinyint(1) NOT NULL DEFAULT 0,
                UNIQUE KEY `code` (`code`), KEY `school_student` (`school_id`, `student_id`)",
        );
        foreach ($tables as $name => $cols) {
            if (!$this->db->table_exists($name)) {
                $this->db->query("CREATE TABLE `$name` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, $cols,
                    `created_at` datetime DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
            }
        }
        if (!$this->db->field_exists('grading_scale_id', 'tx_programmes')) {
            $this->db->query('ALTER TABLE `tx_programmes` ADD `grading_scale_id` int DEFAULT NULL'); // tenancy-lint: ok schema change
        }
        if (!$this->db->field_exists('ca_max', 'tx_courses')) {
            $this->db->query('ALTER TABLE `tx_courses` ADD `ca_max` int NOT NULL DEFAULT 30, ADD `exam_max` int NOT NULL DEFAULT 70'); // tenancy-lint: ok schema change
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
            $db->where_in('url', array('tertiary/results', 'tertiary/grading', 'tertiary/transcripts'))->delete('sidebar_sub_menus');
            $cats = array_column($db->select('id')->where_in('short_code', array('tx_results', 'tx_results_approve', 'tx_grading', 'tx_transcripts'))->get('permission_category')->result_array(), 'id');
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
        if ($this->db->field_exists('grading_scale_id', 'tx_programmes')) {
            $this->db->query('ALTER TABLE `tx_programmes` DROP `grading_scale_id`'); // tenancy-lint: ok schema change
        }
        if ($this->db->field_exists('ca_max', 'tx_courses')) {
            $this->db->query('ALTER TABLE `tx_courses` DROP `ca_max`, DROP `exam_max`'); // tenancy-lint: ok schema change
        }
    }
}
