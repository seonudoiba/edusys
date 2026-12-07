<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Higher-institution sidebar reorganization:
 *   - hides primary/secondary-only menus and submenus (Academics, Attendance, QR Attendance, Lesson Plan,
 *     Homework, Behaviour, multi-class students, school houses, teacher ratings, K-12 reports)
 *   - splits the 27 tertiary screens out of the single "Faculties & Courses" menu into:
 *       Faculties & Courses, Timetables & Lectures, Results & Graduation, plus Students & Fees
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_menus_reorg extends CI_Migration
{
    public function up()
    {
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
        $this->load->library('Institution');
        $this->db->without_tenant(function ($db) {
            if (!$db->field_exists('institution_type', 'school')) {
                return;
            }
            foreach ($db->select('id')->where('institution_type <>', 'secondary')->get('school')->result_array() as $s) {
                $sid = (int) $s['id'];
                $acad = $db->select('id')->where(array('school_id' => $sid, 'lang_key' => Institution::GROUP))->get('sidebar_menus')->row_array();
                if ($acad) {
                    $db->where('school_id', $sid)->where_in('url', array_keys(Institution::SUBMENUS))
                        ->update('sidebar_sub_menus', array('sidebar_menu_id' => (int) $acad['id']));
                }
                $db->where('school_id', $sid)->where_in('lang_key', array('tertiary_timetables', 'tertiary_results'))->delete('sidebar_menus');
                $db->where('school_id', $sid)->where_in('lang_key', array('academics', 'attendance', 'qr_code_attendance', 'lesson_plan', 'homework', 'behaviour_records'))
                    ->update('sidebar_menus', array('sidebar_display' => 1));
                $db->where('school_id', $sid)->where_in('url', array(
                    'admin/teacher/subject_teachers', 'admin/timetable/classreport', 'admin/timetable/mytimetable', 'admin/stdtransfer',
                    'student/multiclass', 'admin/schoolhouse', 'admin/staff/rating',
                    'attendencereports/attendance', 'report/lesson_plan', 'homework/homeworkordailyassignmentreport',
                ))->update('sidebar_sub_menus', array('is_active' => 1));
            }
        });
    }
}
