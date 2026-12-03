<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Higher institutions, phase 5 (TERTIARY_PLAN.md section 6, phase 5): timetables, exams, attendance.
 *
 *   tx_venues               lecture halls, labs, workshops, exam halls with their capacity
 *   tx_timetable            the lecture timetable of a semester: course, day, start and end, venue, lecturer, kind
 *   tx_exams                the exam timetable: course, date, start, duration, venues, invigilators
 *   tx_exam_seats           seats given to the students of an exam (by venue, in matric number order)
 *   tx_lectures             a lecture held (course, date, time, topic, lecturer)
 *   tx_lecture_attendance   who was at a lecture: present, late, absent or excused, by list or QR scan
 *   tx_exam_overrides       students allowed to sit an exam although their attendance is below the minimum
 *
 * Existing higher institutions get the menus and permissions (Institution::install).
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_timetables extends CI_Migration
{
    const TABLES = array(
        'tx_venues' => "CREATE TABLE `tx_venues` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `name` varchar(120) NOT NULL, `code` varchar(20) NOT NULL DEFAULT '',
            `type` varchar(20) NOT NULL DEFAULT 'lecture_hall', `capacity` int NOT NULL DEFAULT 0, `exam_capacity` int NOT NULL DEFAULT 0, `active` tinyint(1) NOT NULL DEFAULT 1,
            `created_at` datetime DEFAULT NULL, PRIMARY KEY (`id`), KEY `school_venue` (`school_id`, `active`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_timetable' => "CREATE TABLE `tx_timetable` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `semester_id` int NOT NULL, `course_id` int NOT NULL,
            `day` tinyint NOT NULL, `start_time` time NOT NULL, `end_time` time NOT NULL, `venue_id` int DEFAULT NULL, `staff_id` int DEFAULT NULL,
            `kind` varchar(12) NOT NULL DEFAULT 'lecture', `note` varchar(150) DEFAULT NULL, `created_at` datetime DEFAULT NULL, PRIMARY KEY (`id`),
            KEY `school_semester_day` (`school_id`, `semester_id`, `day`), KEY `school_course` (`school_id`, `course_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_exams' => "CREATE TABLE `tx_exams` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `semester_id` int NOT NULL, `course_id` int NOT NULL,
            `exam_date` date NOT NULL, `start_time` time NOT NULL, `duration_min` int NOT NULL DEFAULT 120, `venue_ids` varchar(255) NOT NULL DEFAULT '',
            `invigilator_ids` varchar(255) NOT NULL DEFAULT '', `note` varchar(150) DEFAULT NULL, `seats_at` datetime DEFAULT NULL, `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `school_semester_course` (`school_id`, `semester_id`, `course_id`), KEY `school_date` (`school_id`, `exam_date`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_exam_seats' => "CREATE TABLE `tx_exam_seats` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `exam_id` int NOT NULL, `student_id` int NOT NULL,
            `venue_id` int NOT NULL, `seat_no` int NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `school_exam_student` (`school_id`, `exam_id`, `student_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_lectures' => "CREATE TABLE `tx_lectures` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `semester_id` int NOT NULL, `course_id` int NOT NULL,
            `held_on` date NOT NULL, `start_time` time DEFAULT NULL, `topic` varchar(255) DEFAULT NULL, `staff_id` int DEFAULT NULL, `created_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `school_course_semester` (`school_id`, `course_id`, `semester_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_lecture_attendance' => "CREATE TABLE `tx_lecture_attendance` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `lecture_id` int NOT NULL, `student_id` int NOT NULL,
            `status` varchar(10) NOT NULL DEFAULT 'present', `method` varchar(6) NOT NULL DEFAULT 'list', `marked_by` int DEFAULT NULL, `marked_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `school_lecture_student` (`school_id`, `lecture_id`, `student_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'tx_exam_overrides' => "CREATE TABLE `tx_exam_overrides` (`id` int NOT NULL AUTO_INCREMENT, `school_id` int NOT NULL, `semester_id` int NOT NULL, `course_id` int NOT NULL,
            `student_id` int NOT NULL, `staff_id` int DEFAULT NULL, `reason` varchar(255) NOT NULL DEFAULT '', `created_at` datetime DEFAULT NULL, PRIMARY KEY (`id`),
            UNIQUE KEY `school_override` (`school_id`, `semester_id`, `course_id`, `student_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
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
            $db->where_in('url', array('tertiary/venues', 'tertiary/timetable', 'tertiary/exams', 'tertiary/lectures'))->delete('sidebar_sub_menus');
            $cats = array_column($db->select('id')->where_in('short_code', array('tx_timetable', 'tx_exams', 'tx_attendance'))->get('permission_category')->result_array(), 'id');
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
