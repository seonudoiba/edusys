<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * A K-12 teacher's day for the app (api/v1/classes, api/v1/me/home): today's periods from the timetable and
 * the classes they may take attendance for, with today's progress.
 */
class Api_teacher
{
    private $CI;
    private $setting;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->setting = $this->CI->db->select('session_id, class_teacher')->get('sch_settings')->row();
    }

    /** Today's periods: [time_from, time_to (24-hour), class_id, class, section_id, section, subject, subject_code, room]. */
    public function periods($staff_id)
    {
        $rows = $this->CI->db->select('subject_timetable.time_from, subject_timetable.time_to, subject_timetable.room_no,
                classes.id AS class_id, classes.class, sections.id AS section_id, sections.section, subjects.name AS subject, subjects.code AS subject_code')
            ->from('subject_timetable')->join('classes', 'classes.id = subject_timetable.class_id')->join('sections', 'sections.id = subject_timetable.section_id')
            ->join('subject_group_subjects', 'subject_group_subjects.id = subject_timetable.subject_group_subject_id', 'left')
            ->join('subjects', 'subjects.id = subject_group_subjects.subject_id', 'left')
            ->where('subject_timetable.staff_id', (int) $staff_id)->where('subject_timetable.session_id', (int) $this->setting->session_id)
            ->where('subject_timetable.day', date('l'))->order_by('subject_timetable.start_time')->get()->result_array();
        $out = array();
        foreach ($rows as $p) {
            $out[] = array(
                'time_from' => self::clock($p['time_from']), 'time_to' => self::clock($p['time_to']),
                'class_id' => (int) $p['class_id'], 'class' => $p['class'], 'section_id' => (int) $p['section_id'], 'section' => $p['section'],
                'subject' => (string) $p['subject'], 'subject_code' => (string) $p['subject_code'], 'room' => (string) $p['room_no'],
            );
        }
        return $out;
    }

    /**
     * The class-sections this person may take attendance for, theirs first: [class_id, class, section_id, section,
     * class_teacher, mine (class teacher or on their timetable)], and with $counts students and marked (today).
     * As the website: every class, or only those they are class teacher of when the school limits teachers
     * (General Setting: class teacher restriction) and their role is Teacher.
     */
    public function classes($staff_id, $role, $counts = false)
    {
        $session = (int) $this->setting->session_id;
        $db = $this->CI->db;
        $teacher_of = $teaches = array();
        foreach ($db->select('class_id, section_id')->where('staff_id', (int) $staff_id)->where('session_id', $session)->get('class_teacher')->result_array() as $r) {
            $teacher_of[$r['class_id'] . '-' . $r['section_id']] = true;
        }
        foreach ($db->distinct()->select('class_id, section_id')->where('staff_id', (int) $staff_id)->where('session_id', $session)->get('subject_timetable')->result_array() as $r) {
            $teaches[$r['class_id'] . '-' . $r['section_id']] = true;
        }
        $restricted = $role && empty($role['is_superadmin']) && ((int) $role['id'] === 2 || strcasecmp($role['name'], 'Teacher') === 0)
            && $this->setting->class_teacher === 'yes';
        $all = $db->select('classes.id AS class_id, classes.class, sections.id AS section_id, sections.section')->from('class_sections')
            ->join('classes', 'classes.id = class_sections.class_id')->join('sections', 'sections.id = class_sections.section_id')
            ->order_by('classes.id')->order_by('sections.id')->get()->result_array();
        $out = array();
        foreach ($all as $c) {
            $k = $c['class_id'] . '-' . $c['section_id'];
            if ($restricted && !isset($teacher_of[$k])) {
                continue;
            }
            $out[] = array('class_id' => (int) $c['class_id'], 'class' => $c['class'], 'section_id' => (int) $c['section_id'], 'section' => $c['section'],
                'class_teacher' => isset($teacher_of[$k]), 'mine' => isset($teacher_of[$k]) || isset($teaches[$k]));
        }
        usort($out, function ($a, $b) {
            return ((int) $b['class_teacher'] - (int) $a['class_teacher']) ?: ((int) $b['mine'] - (int) $a['mine']);
        });
        if ($counts && $out) {
            $today = date('Y-m-d');
            $n = array();
            foreach ($db->select('student_session.class_id, student_session.section_id, COUNT(*) AS n, COUNT(student_attendences.id) AS marked', false)
                ->from('student_session')->join('students', 'students.id = student_session.student_id')
                ->join('student_attendences', 'student_attendences.student_session_id = student_session.id AND student_attendences.date = ' . $db->escape($today), 'left')
                ->where('student_session.session_id', $session)->where('students.is_active', 'yes')
                ->where_in('student_session.class_id', array_unique(array_column($out, 'class_id')))
                ->group_by(array('student_session.class_id', 'student_session.section_id'))->get()->result_array() as $r) {
                $n[$r['class_id'] . '-' . $r['section_id']] = $r;
            }
            foreach ($out as &$c) {
                $k = $c['class_id'] . '-' . $c['section_id'];
                $c['students'] = isset($n[$k]) ? (int) $n[$k]['n'] : 0;
                $c['marked'] = isset($n[$k]) ? (int) $n[$k]['marked'] : 0;
            }
            unset($c);
        }
        return $out;
    }

    /** "3:49 PM" or "15:49" -> "15:49". */
    public static function clock($t)
    {
        $ts = strtotime((string) $t);
        return $ts ? date('H:i', $ts) : (string) $t;
    }
}
