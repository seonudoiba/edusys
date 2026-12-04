<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Higher institutions in the mobile app (MOBILE_APP_PLAN.md phase 6): what a student and a lecturer see, from the
 * same records as the website (Course_registration, Tx_timetable, Tertiary_results, lecture attendance).
 * Only this school's rows (the tenant filter applies to every query here).
 */
class Api_campus
{
    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        require_once APPPATH . 'libraries/Institution.php';
        $this->CI->load->library(array('Course_registration', 'Tx_timetable'));
    }

    public function semester()
    {
        return $this->CI->course_registration->current_semester();
    }

    public function min_percent()
    {
        return (float) $this->CI->course_registration->setting('att_min_percent');
    }

    public static function semester_out(?array $sem)
    {
        return $sem ? array('id' => (int) $sem['id'], 'name' => (string) $sem['name'], 'session' => (string) $sem['session'], 'number' => (int) $sem['number'],
            'starts' => $sem['starts'], 'ends' => $sem['ends'], 'exams_start' => $sem['exams_start']) : null;
    }

    private static function hm($t)
    {
        return $t ? substr((string) $t, 0, 5) : null;
    }

    private static function person($name, $surname)
    {
        return trim((string) $name . ' ' . (string) $surname);
    }

    private static function slot(array $t)
    {
        return array('day' => (int) $t['day'], 'start' => self::hm($t['start_time']), 'end' => self::hm($t['end_time']), 'course_id' => (int) $t['course_id'],
            'code' => (string) $t['code'], 'title' => (string) $t['title'], 'kind' => (string) $t['kind'],
            'kind_label' => Tx_timetable::KINDS[$t['kind']] ?? ucfirst((string) $t['kind']), 'venue' => (string) ($t['venue'] ?? ''),
            'lecturer' => self::person($t['staff_name'] ?? '', $t['staff_surname'] ?? ''), 'note' => (string) ($t['note'] ?? ''));
    }

    // ------------------------------------------------------------------ a student

    /**
     * A student's semester: registration (status and courses), the week's lectures, exams with seat, and the
     * attendance in each course against the minimum for the exam.
     */
    public function student_semester($student_id)
    {
        $sem = $this->semester();
        $out = array('semester' => self::semester_out($sem), 'min_percent' => $this->min_percent(), 'registration' => null,
            'week' => array(), 'exams' => array(), 'courses' => array());
        if (!$sem) {
            return $out;
        }
        $cr = $this->CI->course_registration;
        $rec = $cr->record($student_id);
        list($state, $words) = $cr->window($sem);
        $reg = $cr->registration($student_id, (int) $sem['id']);
        $out['registration'] = array(
            'status' => $reg ? (string) $reg['status'] : 'none',
            'label' => $reg ? (Course_registration::STATUSES[$reg['status']] ?? $reg['status']) : 'Not started',
            'return_reason' => $reg ? (string) $reg['return_reason'] : '',
            'total_units' => $reg ? array_sum(array_map('intval', array_column($reg['courses'], 'units'))) : 0,
            'courses' => $reg ? array_map(function ($c) {
                return array('id' => (int) $c['course_id'], 'code' => (string) $c['code'], 'title' => (string) $c['title'], 'units' => (int) $c['units'], 'kind' => (string) $c['kind']);
            }, $reg['courses']) : array(),
            'window' => array('state' => $state, 'words' => $words),
            'programme' => $rec ? array('name' => (string) $rec['programme'], 'department' => (string) $rec['department'], 'level' => (string) $rec['level']) : null,
            'page' => 'user/courseregistration',
            'form_page' => $reg && $reg['status'] !== 'draft' ? 'user/courseregistration/form' : null,
        );
        $w = $this->CI->tx_timetable->student_week($student_id, (int) $sem['id']);
        $out['week'] = array_map(array(__CLASS__, 'slot'), $w['slots']);
        foreach ($w['exams'] as $e) {
            $start = strtotime($e['exam_date'] . ' ' . $e['start_time']);
            $out['exams'][] = array('course_id' => (int) $e['course_id'], 'code' => (string) $e['code'], 'title' => (string) $e['title'], 'date' => $e['exam_date'],
                'start' => self::hm($e['start_time']), 'end' => date('H:i', $start + 60 * (int) $e['duration_min']), 'minutes' => (int) $e['duration_min'],
                'venue' => (string) ($e['seat_venue'] ?? ''), 'seat' => $e['seat_no'] !== null ? (int) $e['seat_no'] : null, 'note' => (string) $e['note']);
        }
        foreach ($w['courses'] as $c) {
            $a = $w['attendance'][(int) $c['id']] ?? array('attended' => 0, 'counted' => 0, 'percent' => null, 'barred' => false, 'allowed' => null);
            $out['courses'][] = array('id' => (int) $c['id'], 'code' => (string) $c['code'], 'title' => (string) $c['title'], 'units' => (int) $c['credit_units'],
                'attended' => (int) $a['attended'], 'held' => (int) $a['counted'], 'percent' => $a['percent'], 'barred' => (bool) $a['barred'],
                'may_sit' => $this->CI->tx_timetable->may_sit($a));
        }
        return $out;
    }

    /** For Today: the student's lectures today and their next exam. */
    public function student_today($student_id)
    {
        $s = $this->student_semester($student_id);
        $day = (int) date('N');
        $today = date('Y-m-d');
        $now = date('H:i');
        $next = null;
        foreach ($s['exams'] as $e) {
            if ($e['date'] > $today || ($e['date'] === $today && $e['end'] >= $now)) {
                $next = $e;
                break;
            }
        }
        $barred = array_values(array_filter($s['courses'], function ($c) { return !$c['may_sit']; }));
        return array('semester' => $s['semester'], 'lectures_today' => array_values(array_filter($s['week'], function ($l) use ($day) { return $l['day'] === $day; })),
            'next_exam' => $next, 'registration' => $s['registration'] ? array_intersect_key($s['registration'], array_flip(array('status', 'label', 'return_reason', 'total_units', 'window'))) : null,
            'below_minimum' => array_map(function ($c) { return $c['code']; }, $barred), 'min_percent' => $s['min_percent']);
    }

    /**
     * Published results by semester (newest first) with GPA, CGPA, standing and carry-overs; the CGPA and class
     * of degree so far; units earned against the programme's.
     */
    public function student_results($student_id)
    {
        $this->CI->load->library(array('Tertiary_results', 'Tx_grading'));
        $d = $this->CI->tertiary_results->document_data($student_id);
        $semesters = array();
        if ($d) {
            foreach ($d['st']['sessions'] as $session => $sems) {
                foreach ($sems as $sem) {
                    $r = $sem['result'];
                    $semesters[] = array('semester_id' => (int) $sem['semester_id'], 'semester' => (string) $sem['semester'], 'session' => (string) $session,
                        'level' => (string) $sem['level'],
                        'courses' => array_map(function ($c) {
                            return array('code' => (string) $c['code'], 'title' => (string) $c['title'], 'units' => (int) $c['units'],
                                'score' => $c['total'] !== null ? round((float) $c['total'], 1) : null, 'grade' => (string) $c['letter'],
                                'point' => $c['point'] !== null ? (float) $c['point'] : null, 'passed' => (bool) $c['passed'],
                                'status' => (string) $c['score_status'], 'carry_over' => $c['reg_kind'] === 'carry_over');
                        }, $sem['courses']),
                        'units' => $r ? (int) $r['tcu'] : null, 'earned' => $r ? (int) $r['tce'] : null,
                        'gpa' => $r ? (float) $r['gpa'] : null, 'cgpa' => $r ? (float) $r['cgpa'] : null,
                        'standing' => $r ? (string) $r['standing'] : null, 'carry_overs' => $r ? (string) $r['carry_overs'] : '');
                }
            }
        }
        $last = $this->CI->db->where('student_id', (int) $student_id)->order_by('id', 'desc')->get('tx_semester_results')->row_array();
        $needed = $d && $d['rec'] ? (int) $this->CI->db->select('min_credits')->where('id', (int) $d['rec']['programme_id'])->get('tx_programmes')->row('min_credits') : 0;
        return array(
            'programme' => $d && $d['rec'] ? array('name' => (string) $d['rec']['programme'], 'department' => (string) $d['rec']['department'],
                'faculty' => (string) $d['rec']['faculty'], 'level' => (string) $d['rec']['level'], 'award' => (string) $d['rec']['award']) : null,
            'cgpa' => $d ? (float) $d['st']['cgpa'] : 0.0, 'class' => $d ? (string) $d['st']['class'] : '',
            'standing' => $last ? (string) $last['standing'] : null, 'carry_overs' => $last ? (string) $last['carry_overs'] : '',
            'earned' => $last ? (int) $last['cum_tce'] : 0, 'needed' => $needed,
            'semesters' => array_reverse($semesters),
            'statement_page' => $semesters ? 'user/results/statement' : null,
        );
    }

    /** Fees that hold results back when the school asks for it (as the portal's My Results): the amount, or 0. */
    public function results_blocked($student_id)
    {
        if ($this->CI->course_registration->setting('results_need_fees') !== '1') {
            return 0;
        }
        $sem = $this->semester();
        $ss = $sem ? $this->CI->db->select('id')->where(array('student_id' => (int) $student_id, 'session_id' => (int) $sem['session_id']))->get('student_session')->row_array() : null;
        if (!$ss) {
            return 0;
        }
        $this->CI->load->library('Portal_dues');
        $today = date('Y-m-d');
        $due = array_filter($this->CI->portal_dues->owing((int) $ss['id']), function ($r) use ($today) { return !$r['due_date'] || $r['due_date'] <= $today; });
        list($a, $f) = Portal_dues::total($due);
        return $a + $f > 0.004 ? round($a + $f, 2) : 0;
    }

    // ------------------------------------------------------------------ a lecturer

    /** Course ids allocated to this member of staff this semester. */
    public function allocated($staff_id, array $sem)
    {
        return array_map('intval', array_column($this->CI->db->select('course_id')->where(array('semester_id' => (int) $sem['id'], 'staff_id' => (int) $staff_id))
            ->get('tx_course_allocations')->result_array(), 'course_id'));
    }

    /** A lecturer's courses this semester: students, lectures held, average attendance, how many are below the minimum. */
    public function lecturer_courses($staff_id, array $sem)
    {
        $rows = $this->CI->db->select('a.role, c.id, c.code, c.title, c.credit_units')->from('tx_course_allocations a')->join('tx_courses c', 'c.id = a.course_id')
            ->where(array('a.semester_id' => (int) $sem['id'], 'a.staff_id' => (int) $staff_id))->order_by('c.code')->get()->result_array();
        $out = array();
        foreach ($rows as $r) {
            $att = $this->CI->tx_timetable->attendance((int) $r['id'], (int) $sem['id']);
            $pcts = array_filter(array_column($att, 'percent'), function ($p) { return $p !== null; });
            $out[] = array('id' => (int) $r['id'], 'code' => (string) $r['code'], 'title' => (string) $r['title'], 'units' => (int) $r['credit_units'],
                'role' => (string) $r['role'], 'students' => count($att),
                'lectures' => $this->CI->db->where(array('course_id' => (int) $r['id'], 'semester_id' => (int) $sem['id']))->count_all_results('tx_lectures'),
                'average' => $pcts ? round(array_sum($pcts) / count($pcts), 1) : null,
                'below' => count(array_filter($att, function ($a) { return $a['barred']; })));
        }
        return $out;
    }

    /** A lecturer's teaching slots today (their own, or of the courses allocated to them). */
    public function lecturer_today($staff_id, array $sem)
    {
        $ids = $this->allocated($staff_id, $sem);
        $db = $this->CI->db;
        $db->select('t.*, c.code, c.title, v.name AS venue, s.name AS staff_name, s.surname AS staff_surname')->from('tx_timetable t')->join('tx_courses c', 'c.id = t.course_id')
            ->join('tx_venues v', 'v.id = t.venue_id', 'left')->join('staff s', 's.id = t.staff_id', 'left')
            ->where(array('t.semester_id' => (int) $sem['id'], 't.day' => (int) date('N')));
        $db->group_start()->where('t.staff_id', (int) $staff_id);
        if ($ids) {
            $db->or_where_in('t.course_id', $ids);
        }
        $db->group_end();
        return array_map(array(__CLASS__, 'slot'), $db->order_by('t.start_time')->get()->result_array());
    }

    public static function student_name(array $s)
    {
        return trim(strtoupper((string) $s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename']), ', ');
    }
}
