<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Higher institutions, phase 4 (TERTIARY_PLAN.md section 6, phase 4): admissions.
 *
 *   tx_applications           the tertiary part of an online application (online_admissions): entry mode,
 *                             JAMB registration number, UTME score and subjects, first and second choice of
 *                             programme, O'Level results (two sittings), direct entry qualification;
 *                             screening (post-UTME score, aggregate, O'Level check); the offer, acceptance fee,
 *                             clearance checklist and enrolment (the student record and matric number)
 *   tx_programmes.admission_cutoff, admission_places   a programme's cut-off aggregate and number of places
 *
 * Existing higher institutions get the Admissions menu and permission (Institution::install).
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_admissions extends CI_Migration
{
    public function up()
    {
        if (!$this->db->table_exists('tx_applications')) {
            $this->db->query("CREATE TABLE `tx_applications` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL,
                `online_admission_id` int NOT NULL, `entry_mode` varchar(20) NOT NULL DEFAULT 'utme',
                `first_choice_id` int DEFAULT NULL, `second_choice_id` int DEFAULT NULL,
                `jamb_no` varchar(20) NOT NULL DEFAULT '', `utme_score` int DEFAULT NULL, `utme_subjects` text, `olevel` text, `de_qualification` text,
                `post_utme_score` decimal(5,2) DEFAULT NULL, `aggregate` decimal(6,2) DEFAULT NULL, `olevel_ok` tinyint(1) DEFAULT NULL, `olevel_note` varchar(255) DEFAULT NULL,
                `status` varchar(16) NOT NULL DEFAULT 'applied', `offered_programme_id` int DEFAULT NULL, `offered_level_id` int DEFAULT NULL,
                `offered_at` datetime DEFAULT NULL, `offered_by` int DEFAULT NULL, `decision_note` varchar(255) DEFAULT NULL,
                `acceptance_paid_at` datetime DEFAULT NULL, `acceptance_amount` decimal(12,2) DEFAULT NULL, `acceptance_ref` varchar(60) DEFAULT NULL,
                `clearance` text, `cleared_at` datetime DEFAULT NULL, `cleared_by` int DEFAULT NULL,
                `student_id` int DEFAULT NULL, `enrolled_at` datetime DEFAULT NULL, `session_id` int DEFAULT NULL,
                `created_at` datetime DEFAULT NULL, `updated_at` datetime DEFAULT NULL, PRIMARY KEY (`id`),
                UNIQUE KEY `school_application` (`school_id`, `online_admission_id`), KEY `school_choice_status` (`school_id`, `first_choice_id`, `status`),
                KEY `school_jamb` (`school_id`, `jamb_no`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
        }
        if (!$this->db->field_exists('admission_cutoff', 'tx_programmes')) {
            $this->db->query('ALTER TABLE `tx_programmes` ADD `admission_cutoff` decimal(5,2) NOT NULL DEFAULT 0, ADD `admission_places` int NOT NULL DEFAULT 0'); // tenancy-lint: ok schema change
        }
        $this->db->data_cache = array(); // the table list was read before tx_applications existed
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
            $db->where_in('url', array('tertiary/admissions'))->delete('sidebar_sub_menus');
            $cats = array_column($db->select('id')->where_in('short_code', array('tx_admissions'))->get('permission_category')->result_array(), 'id');
            if ($cats) {
                $db->where_in('perm_cat_id', $cats)->delete('roles_permissions');
                $db->where_in('id', $cats)->delete('permission_category');
            }
        });
        if ($this->db->table_exists('tx_applications')) {
            $this->db->query('DROP TABLE `tx_applications`'); // tenancy-lint: ok schema change
        }
        if ($this->db->field_exists('admission_cutoff', 'tx_programmes')) {
            $this->db->query('ALTER TABLE `tx_programmes` DROP `admission_cutoff`, DROP `admission_places`'); // tenancy-lint: ok schema change
        }
    }
}
