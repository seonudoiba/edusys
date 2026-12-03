<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';

/**
 * A student's attendance (students and parents), by the school's own attendance types.
 *
 *   GET api/v1/attendance[?month=YYYY-MM][&student_id=]
 *     -> month, days: [date, type, key (P, A, L...), remark],
 *        month_totals and session_totals: [type, key, count] (every type of the school, 0 included)
 */
class Attendance extends Api_Controller
{
    public function index()
    {
        $this->need_user(array('student', 'parent'));
        $student = $this->student_unlocked();
        $month = (string) $this->input('month', date('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $this->fail(400, 'month', 'Give the month as YYYY-MM.');
        }
        $from = $month . '-01';
        $to = date('Y-m-t', strtotime($from));
        $ss = (int) $student['student_session_id'];
        $types = $this->db->select('id, type, key_value')->order_by('id')->get('attendence_type')->result_array();
        $key = function ($t) { return trim(html_entity_decode(strip_tags((string) $t['key_value']), ENT_QUOTES, 'UTF-8')); };
        $by_id = array();
        foreach ($types as $t) {
            $by_id[(int) $t['id']] = $t;
        }
        $days = array();
        $month_count = array();
        foreach ($this->db->select('date, attendence_type_id, remark')->where('student_session_id', $ss)->where('date >=', $from)->where('date <=', $to)
            ->order_by('date')->get('student_attendences')->result_array() as $r) {
            $t = isset($by_id[(int) $r['attendence_type_id']]) ? $by_id[(int) $r['attendence_type_id']] : null;
            $days[] = array('date' => $r['date'], 'type' => $t ? $t['type'] : '', 'key' => $t ? $key($t) : '', 'remark' => (string) $r['remark']);
            $month_count[(int) $r['attendence_type_id']] = (isset($month_count[(int) $r['attendence_type_id']]) ? $month_count[(int) $r['attendence_type_id']] : 0) + 1;
        }
        $session_count = array();
        foreach ($this->db->select('attendence_type_id, COUNT(*) AS n')->where('student_session_id', $ss)->group_by('attendence_type_id')->get('student_attendences')->result_array() as $r) {
            $session_count[(int) $r['attendence_type_id']] = (int) $r['n'];
        }
        $totals = function (array $counts) use ($types, $key) {
            $out = array();
            foreach ($types as $t) {
                $out[] = array('type' => $t['type'], 'key' => $key($t), 'count' => isset($counts[(int) $t['id']]) ? $counts[(int) $t['id']] : 0);
            }
            return $out;
        };
        $this->ok(array('student' => $student, 'month' => $month, 'days' => $days,
            'month_totals' => $totals($month_count), 'session_totals' => $totals($session_count)));
    }
}
