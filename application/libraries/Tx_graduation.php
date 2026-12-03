<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Graduation of a higher institution (TERTIARY_PLAN.md phase 6 and 13.2): the final-year check (units earned
 * against the programme's minimum, no outstanding carry-overs, fees cleared, CGPA and class), clearance by units
 * (library, bursary, hostel, department…), Senate / Academic Board approval with its date, after which the
 * student's programme record is graduated and the notification of result can be printed with a code for the
 * public check (verify/result/<code>); convocation list, certificate collection log, NYSC mobilisation list.
 */
class Tx_graduation
{
    const STATUSES = array('candidate' => 'On the list', 'cleared' => 'Cleared', 'approved' => 'Approved by Senate', 'withheld' => 'Withheld');

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->library(array('Course_registration', 'Tertiary_results', 'Tx_grading', 'Institution'));
    }

    public function units()
    {
        return array_values(array_filter(array_map('trim', explode('|', (string) $this->CI->course_registration->setting('grad_clearance_units'))), 'strlen'));
    }

    /** Active students in the last level of their programme (or past it): the final-year class. */
    public function final_year()
    {
        $db = $this->CI->db;
        $rows = $db->select('sp.student_id, sp.programme_id, sp.current_level_id, p.name AS programme, p.code, p.school_id, p.first_level_id, p.duration_years, p.min_credits,
                st.admission_no, st.firstname, st.middlename, st.lastname, l.rank AS level_rank, l.name AS level')
            ->from('tx_student_programmes sp')->join('tx_programmes p', 'p.id = sp.programme_id')->join('students st', 'st.id = sp.student_id')
            ->join('tx_levels l', 'l.id = sp.current_level_id', 'left')->where('sp.status', 'active')->order_by('p.name')->order_by('st.admission_no')->get()->result_array();
        $last = array();
        $out = array();
        foreach ($rows as $r) {
            $pid = (int) $r['programme_id'];
            if (!isset($last[$pid])) {
                $levels = $this->CI->institution->programme_levels($r);
                $last[$pid] = $levels ? (int) end($levels)['rank'] : 0;
            }
            if ((int) $r['level_rank'] >= $last[$pid]) {
                $out[] = $r;
            }
        }
        return $out;
    }

    /** The final-year check of a student: [checks, cgpa, class, units earned]. */
    public function check($student_id, array $programme)
    {
        $db = $this->CI->db;
        $last = $db->where('student_id', (int) $student_id)->order_by('id', 'desc')->get('tx_semester_results')->row_array();
        $st = $this->CI->tertiary_results->statement((int) $student_id);
        $earned = $last ? (int) $last['cum_tce'] : 0;
        $carry = $last ? trim((string) $last['carry_overs']) : '';
        $owing = 0.0;
        $ss = $db->select('id')->where('student_id', (int) $student_id)->order_by('id', 'desc')->get('student_session')->row_array();
        if ($ss) {
            $this->CI->load->library('Portal_dues');
            list($a, $f) = Portal_dues::total($this->CI->portal_dues->owing((int) $ss['id']));
            $owing = round($a + $f, 2);
        }
        $need = (int) $programme['min_credits'];
        $checks = array(
            'units' => array('ok' => $need <= 0 || $earned >= $need, 'text' => $earned . ' units earned' . ($need ? ' of ' . $need . ' needed' : '')),
            'carry_overs' => array('ok' => $carry === '', 'text' => $carry === '' ? 'No outstanding courses' : 'Outstanding: ' . $carry),
            'fees' => array('ok' => $owing <= 0.004, 'text' => $owing <= 0.004 ? 'No fees owing' : number_format($owing, 2) . ' owing'),
            'results' => array('ok' => (bool) $last, 'text' => $last ? 'CGPA ' . number_format((float) $st['cgpa'], 2) : 'No published results'),
        );
        return array($checks, $last ? round((float) $st['cgpa'], 2) : null, $st['class'] ?: null, $earned);
    }

    public static function passes(array $checks)
    {
        foreach ($checks as $c) {
            if (empty($c['ok'])) {
                return false;
            }
        }
        return true;
    }

    /** Puts final-year students on the graduating list (or checks them again). @return int how many */
    public function add(array $student_ids, $session_id)
    {
        $db = $this->CI->db;
        $n = 0;
        foreach ($student_ids as $sid) {
            $rec = $db->where(array('student_id' => (int) $sid, 'status' => 'active'))->order_by('id', 'desc')->get('tx_student_programmes')->row_array();
            if (!$rec) {
                continue;
            }
            $p = $db->where('id', (int) $rec['programme_id'])->get('tx_programmes')->row_array();
            list($checks, $cgpa, $class, $earned) = $this->check((int) $sid, $p);
            $row = array('cgpa' => $cgpa, 'class_of_degree' => $class, 'units_earned' => $earned, 'checks' => json_encode($checks), 'updated_at' => date('Y-m-d H:i:s'));
            $have = $db->where(array('student_id' => (int) $sid, 'programme_id' => (int) $p['id']))->get('tx_graduands')->row_array();
            if ($have) {
                if ($have['status'] !== 'approved') {
                    $db->where('id', (int) $have['id'])->update('tx_graduands', $row);
                }
            } else {
                $db->insert('tx_graduands', $row + array('student_id' => (int) $sid, 'programme_id' => (int) $p['id'], 'session_id' => (int) $session_id,
                    'clearance' => '{}', 'status' => 'candidate', 'created_at' => date('Y-m-d H:i:s')));
            }
            $n++;
        }
        return $n;
    }

    /** Ticks a clearance unit for graduands (or unticks it); all units ticked → cleared. */
    public function clear(array $g, $unit, $on, $staff_id)
    {
        if ($g['status'] === 'approved') {
            return;
        }
        $have = json_decode((string) $g['clearance'], true) ?: array();
        if ($on) {
            $have[$unit] = $have[$unit] ?? array('by' => (int) $staff_id, 'at' => date('Y-m-d H:i:s'));
        } else {
            unset($have[$unit]);
        }
        $all = !array_diff($this->units(), array_keys($have));
        $this->CI->db->where('id', (int) $g['id'])->update('tx_graduands', array('clearance' => json_encode($have),
            'status' => $g['status'] === 'withheld' ? 'withheld' : ($all ? 'cleared' : 'candidate'), 'updated_at' => date('Y-m-d H:i:s')));
    }

    /** Sets candidate or cleared from the units ticked (after a graduand is released from withheld). */
    public function recount(array $g)
    {
        $have = json_decode((string) $g['clearance'], true) ?: array();
        $all = !array_diff($this->units(), array_keys($have));
        $this->CI->db->where('id', (int) $g['id'])->update('tx_graduands', array('status' => $all ? 'cleared' : 'candidate', 'updated_at' => date('Y-m-d H:i:s')));
    }

    /**
     * Senate / Academic Board approval: cleared graduands whose check passes. Their programme record becomes
     * graduated and each gets a code for the notification of result. @return array [approved, skipped names]
     */
    public function approve(array $ids, $senate_date, $staff_id)
    {
        $db = $this->CI->db;
        $done = 0;
        $skipped = array();
        foreach ($ids as $id) {
            $g = $db->select('g.*, st.admission_no')->from('tx_graduands g')->join('students st', 'st.id = g.student_id')->where('g.id', (int) $id)->get()->row_array();
            if (!$g || $g['status'] === 'approved') {
                continue;
            }
            if ($g['status'] !== 'cleared' || !self::passes(json_decode((string) $g['checks'], true) ?: array())) {
                $skipped[] = $g['admission_no'];
                continue;
            }
            $code = $this->new_code();
            $db->where('id', (int) $g['id'])->update('tx_graduands', array('status' => 'approved', 'senate_date' => $senate_date, 'approved_by' => (int) $staff_id,
                'code' => $code, 'revoked_at' => null, 'updated_at' => date('Y-m-d H:i:s')));
            $db->where(array('student_id' => (int) $g['student_id'], 'programme_id' => (int) $g['programme_id']))->where('status', 'active')
                ->update('tx_student_programmes', array('status' => 'graduated', 'status_reason' => trim(($g['class_of_degree'] ?: '') . ', ' . date('j M Y', strtotime($senate_date)), ', '),
                    'graduated_session_id' => (int) $g['session_id'], 'updated_at' => date('Y-m-d H:i:s')));
            $done++;
        }
        return array($done, $skipped);
    }

    /** Takes an approval back (a mistake): the programme record is active again and the letter's code stops working. */
    public function unapprove(array $g)
    {
        $db = $this->CI->db;
        $db->where('id', (int) $g['id'])->update('tx_graduands', array('status' => 'cleared', 'revoked_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
        $db->where(array('student_id' => (int) $g['student_id'], 'programme_id' => (int) $g['programme_id'], 'status' => 'graduated'))
            ->update('tx_student_programmes', array('status' => 'active', 'status_reason' => 'Graduation approval taken back', 'graduated_session_id' => null, 'updated_at' => date('Y-m-d H:i:s')));
    }

    private function new_code()
    {
        do {
            $code = 'NR' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
        } while ($this->CI->db->where('code', $code)->count_all_results('tx_graduands'));
        return $code;
    }

    /** Graduands with names and programme (filters: session, programme, status). */
    public function graduands(array $f)
    {
        $db = $this->CI->db;
        $db->select('g.*, st.admission_no, st.firstname, st.middlename, st.lastname, st.gender, st.dob, st.email, st.mobileno, st.state, st.image,
                p.name AS programme, p.code AS programme_code, p.award, p.award_title, d.name AS department, f.name AS faculty, ss.session')
            ->from('tx_graduands g')->join('students st', 'st.id = g.student_id')->join('tx_programmes p', 'p.id = g.programme_id')
            ->join('tx_departments d', 'd.id = p.department_id', 'left')->join('tx_faculties f', 'f.id = d.faculty_id', 'left')->join('sessions ss', 'ss.id = g.session_id', 'left');
        if (!empty($f['session'])) {
            $db->where('g.session_id', (int) $f['session']);
        }
        if (!empty($f['programme'])) {
            $db->where('g.programme_id', (int) $f['programme']);
        }
        if (!empty($f['status'])) {
            $db->where('g.status', $f['status']);
        }
        return $db->order_by('p.name')->order_by('g.cgpa', 'desc')->order_by('st.admission_no')->get()->result_array();
    }
}
