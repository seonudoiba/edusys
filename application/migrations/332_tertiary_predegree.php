<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Higher institutions, pre-degree track (TERTIARY_PLAN.md section 7b): JUPEB, IJMB, A-Level, pre-degree, pre-ND.
 *
 *   tx_programmes.stream      Science, Arts, Social Sciences, Management… groups the subject combinations
 *   tx_external_candidates    a student's entry for a board's examination: board, candidate number, year, the
 *                             university course they want by direct entry
 *   tx_external_results       the board's final grade per subject (and its points)
 *
 * Pre-degree colleges, universities and polytechnics get the Pre-degree & Direct Entry menu (Institution::install).
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_predegree extends CI_Migration
{
    const TABLES = array(
        'tx_external_candidates' => "CREATE TABLE `tx_external_candidates` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `student_id` int NOT NULL,
            `board` varchar(20) NOT NULL DEFAULT 'JUPEB', `candidate_no` varchar(30) NOT NULL DEFAULT '', `year` int NOT NULL DEFAULT 0,
            `de_choice` varchar(150) DEFAULT NULL, `de_institution` varchar(150) DEFAULT NULL, `created_at` datetime DEFAULT NULL, `updated_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `school_student_board_year` (`school_id`, `student_id`, `board`, `year`), KEY `school_candidate` (`school_id`, `candidate_no`))
            ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_external_results' => "CREATE TABLE `tx_external_results` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `candidate_id` int NOT NULL, `course_id` int NOT NULL,
            `grade` varchar(4) NOT NULL, `points` decimal(4,1) NOT NULL DEFAULT 0, `created_at` datetime DEFAULT NULL, PRIMARY KEY (`id`),
            UNIQUE KEY `school_candidate_course` (`school_id`, `candidate_id`, `course_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    );

    public function up()
    {
        foreach (self::TABLES as $table => $sql) {
            if (!$this->db->table_exists($table)) {
                $this->db->query($sql); // tenancy-lint: ok schema change
            }
        }
        if (!$this->db->field_exists('stream', 'tx_programmes')) {
            $this->db->query("ALTER TABLE `tx_programmes` ADD `stream` varchar(40) NOT NULL DEFAULT ''"); // tenancy-lint: ok schema change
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
            $db->where_in('url', array('tertiary/predegree'))->delete('sidebar_sub_menus');
            $cats = array_column($db->select('id')->where_in('short_code', array('tx_predegree'))->get('permission_category')->result_array(), 'id');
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
        if ($this->db->field_exists('stream', 'tx_programmes')) {
            $this->db->query('ALTER TABLE `tx_programmes` DROP `stream`'); // tenancy-lint: ok schema change
        }
    }
}
