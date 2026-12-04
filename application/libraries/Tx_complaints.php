<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Result complaints: within a number of days after a course's results are published, a student complains about the
 * grade with a reason (and pays the fee per course, a setting, giving the payment reference). The department's HOD
 * or the exams office confirms the payment and names a remarker. The complaint is closed with the score unchanged, or
 * with the score changed: that needs the Senate / Academic Board approval rights (tx_results_approve, edit) like an
 * unlock, is logged against the score ("complaint #id") and recomputes the student's GPA and CGPA. Rejected needs a reason.
 */
class Tx_complaints
{
    const STATUSES = array('awaiting_payment' => 'Awaiting payment', 'submitted' => 'Submitted', 'remarking' => 'Being remarked', 'changed' => 'Score changed',
        'unchanged' => 'Score unchanged', 'rejected' => 'Not considered');
    const OPEN = array('awaiting_payment', 'submitted', 'remarking');

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->library(array('Course_registration', 'Tertiary_results', 'Tx_grading'));
    }

    public function days()
    {
        return max(1, (int) $this->CI->course_registration->setting('complaint_days'));
    }

    public function fee()
    {
        return max(0, (float) $this->CI->course_registration->setting('complaint_fee'));
    }

    /** A student's published grades that can still be complained about (within the days, no open complaint). */
    public function eligible($student_id)
    {
        $db = $this->CI->db;
        $since = date('Y-m-d H:i:s', time() - $this->days() * 86400);
        $rows = $db->select('rc.id AS rc_id, c.id AS course_id, c.code, c.title, r.semester_id, s.total, s.letter, cr.published_at, sem.name AS semester, ss.session')
            ->from('tx_registration_courses rc')->join('tx_registrations r', 'r.id = rc.registration_id')->join('tx_courses c', 'c.id = rc.course_id')
            ->join('tx_scores s', 's.registration_course_id = rc.id')
            ->join('tx_course_results cr', "cr.course_id = rc.course_id AND cr.semester_id = r.semester_id AND cr.stage = 'published'")
            ->join('tx_semesters sem', 'sem.id = r.semester_id')->join('sessions ss', 'ss.id = sem.session_id', 'left')
            ->where('r.student_id', (int) $student_id)->where('rc.dropped_at IS NULL', null, false)->where('cr.published_at >=', $since)
            ->order_by('c.code')->get()->result_array();
        $open = array_flip(array_map('intval', array_column($db->select('registration_course_id')->where('student_id', (int) $student_id)->where_in('status', self::OPEN)->get('tx_result_complaints')->result_array(), 'registration_course_id')));
        return array_values(array_filter($rows, function ($r) use ($open) { return !isset($open[(int) $r['rc_id']]); }));
    }

    /** A new complaint. @return array [id, error] */
    public function create($student_id, $rc_id, $reason)
    {
        $reason = mb_substr(trim(strip_tags((string) $reason)), 0, 2000);
        $row = null;
        foreach ($this->eligible((int) $student_id) as $e) {
            if ((int) $e['rc_id'] === (int) $rc_id) {
                $row = $e;
            }
        }
        if (!$row) {
            return array(null, 'Choose one of your published grades from the last ' . $this->days() . ' days (one complaint at a time per course).');
        }
        if (mb_strlen($reason) < 10) {
            return array(null, 'Say why you think the grade is wrong.');
        }
        $s = $this->CI->db->where('registration_course_id', (int) $rc_id)->get('tx_scores')->row_array();
        $fee = $this->fee();
        $this->CI->db->insert('tx_result_complaints', array('student_id' => (int) $student_id, 'registration_course_id' => (int) $rc_id, 'course_id' => (int) $row['course_id'],
            'semester_id' => (int) $row['semester_id'], 'reason' => $reason, 'fee' => $fee, 'status' => $fee > 0 ? 'awaiting_payment' : 'submitted',
            'before_ca' => $s['ca_score'], 'before_exam' => $s['exam_score'], 'before_total' => $s['total'], 'before_letter' => $s['letter'],
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
        return array((int) $this->CI->db->insert_id(), null);
    }

    public function get($id)
    {
        return $this->CI->db->select('x.*, st.admission_no, st.firstname, st.middlename, st.lastname, c.code, c.title, c.ca_max, c.exam_max, c.department_id, d.faculty_id,
                sem.name AS semester, ss.session, rm.name AS remarker_name, rm.surname AS remarker_surname')
            ->from('tx_result_complaints x')->join('students st', 'st.id = x.student_id')->join('tx_courses c', 'c.id = x.course_id')
            ->join('tx_departments d', 'd.id = c.department_id', 'left')->join('tx_semesters sem', 'sem.id = x.semester_id')->join('sessions ss', 'ss.id = sem.session_id', 'left')
            ->join('staff rm', 'rm.id = x.remarker_id', 'left')->where('x.id', (int) $id)->get()->row_array();
    }

    public function for_student($student_id)
    {
        return $this->CI->db->select('x.*, c.code, c.title')->from('tx_result_complaints x')->join('tx_courses c', 'c.id = x.course_id')
            ->where('x.student_id', (int) $student_id)->order_by('x.id', 'desc')->get()->result_array();
    }

    /** Complaints the viewer may see: $scope null = all; else [departments, faculties, staff id (as remarker)]. */
    public function listing($status, $scope)
    {
        $db = $this->CI->db;
        $db->select('x.*, st.admission_no, st.firstname, st.lastname, c.code, c.department_id, d.faculty_id')->from('tx_result_complaints x')
            ->join('students st', 'st.id = x.student_id')->join('tx_courses c', 'c.id = x.course_id')->join('tx_departments d', 'd.id = c.department_id', 'left');
        if ($status === 'open') {
            $db->where_in('x.status', self::OPEN);
        } elseif (isset(self::STATUSES[$status])) {
            $db->where('x.status', $status);
        }
        $rows = $db->order_by('x.id', 'desc')->limit(500)->get()->result_array();
        if ($scope === null) {
            return $rows;
        }
        return array_values(array_filter($rows, function ($r) use ($scope) {
            return in_array((int) $r['department_id'], $scope[0], true) || in_array((int) $r['faculty_id'], $scope[1], true) || (int) $r['remarker_id'] === (int) $scope[2];
        }));
    }

    public function give_reference(array $x, $ref)
    {
        if ($x['status'] !== 'awaiting_payment') {
            return 'This complaint is not waiting for payment.';
        }
        $ref = mb_substr(trim(strip_tags((string) $ref)), 0, 60);
        if ($ref === '') {
            return 'Give the payment reference.';
        }
        $this->CI->db->where('id', (int) $x['id'])->update('tx_result_complaints', array('payment_ref' => $ref, 'updated_at' => date('Y-m-d H:i:s')));
        return null;
    }

    /**
     * paid (note: reference), remark (remarker), unchanged (response), change (ca, exam, response; $may_change: approval
     * rights), reject (response). @return string|null an error
     */
    public function act(array $x, $action, array $p, $staff_id, $may_change)
    {
        $db = $this->CI->db;
        $now = date('Y-m-d H:i:s');
        $response = mb_substr(trim(strip_tags((string) ($p['response'] ?? ''))), 0, 500);
        $set = array('updated_at' => $now, 'staff_id' => (int) $staff_id ?: null);
        switch ($action) {
            case 'paid':
                if ($x['status'] !== 'awaiting_payment') {
                    return 'Payment is confirmed only while the complaint awaits it.';
                }
                $ref = mb_substr(trim(strip_tags((string) ($p['note'] ?? ''))), 0, 60);
                $set += array('status' => 'submitted', 'paid_at' => $now, 'payment_ref' => $ref !== '' ? $ref : $x['payment_ref']);
                break;
            case 'remark':
                if (!in_array($x['status'], array('submitted', 'remarking'), true)) {
                    return 'Confirm the payment first.';
                }
                if (!(int) ($p['remarker_id'] ?? 0)) {
                    return 'Choose who remarks the script.';
                }
                $set += array('status' => 'remarking', 'remarker_id' => (int) $p['remarker_id']);
                break;
            case 'unchanged':
            case 'reject':
                if (!in_array($x['status'], $action === 'reject' ? self::OPEN : array('submitted', 'remarking'), true)) {
                    return $action === 'reject' ? 'This complaint is closed.' : 'Confirm the payment first.';
                }
                if ($response === '') {
                    return 'Give the response the student will see.';
                }
                $set += array('status' => $action, 'response' => $response, 'resolved_at' => $now, 'after_ca' => $x['before_ca'], 'after_exam' => $x['before_exam'],
                    'after_total' => $x['before_total'], 'after_letter' => $x['before_letter']);
                if ($action === 'reject') {
                    $set = array_diff_key($set, array_flip(array('after_ca', 'after_exam', 'after_total', 'after_letter')));
                }
                break;
            case 'change':
                if (!in_array($x['status'], array('submitted', 'remarking'), true)) {
                    return 'Confirm the payment first.';
                }
                if (!$may_change) {
                    return 'Changing a published score needs the Senate / Academic Board approval rights (Results approval).';
                }
                if ($response === '') {
                    return 'Give the response the student will see.';
                }
                $ca = trim((string) ($p['ca'] ?? ''));
                $exam = trim((string) ($p['exam'] ?? ''));
                foreach (array('CA' => array($ca, (int) $x['ca_max']), 'Exam' => array($exam, (int) $x['exam_max'])) as $label => $v) {
                    if ($v[0] === '' || !is_numeric($v[0]) || (float) $v[0] < 0 || (float) $v[0] > $v[1]) {
                        return $label . ' must be a number from 0 to ' . $v[1] . '.';
                    }
                }
                $score = $db->where('registration_course_id', (int) $x['registration_course_id'])->get('tx_scores')->row_array();
                $prog = (int) $db->select('r.programme_id')->from('tx_registration_courses rc')->join('tx_registrations r', 'r.id = rc.registration_id')->where('rc.id', (int) $x['registration_course_id'])->get()->row('programme_id');
                $total = round((float) $ca + (float) $exam, 2);
                $scale = $this->CI->tx_grading->scale_for_programme($prog);
                list($letter, $point, $passed) = $scale ? Tx_grading::grade($scale, $total) : array('', 0.0, 0);
                if ((float) $total === (float) $score['total'] && (float) $ca === (float) $score['ca_score']) {
                    return 'That is the same score: close it as unchanged instead.';
                }
                $db->where('id', (int) $score['id'])->update('tx_scores', array('ca_score' => round((float) $ca, 2), 'exam_score' => round((float) $exam, 2), 'total' => $total,
                    'letter' => $letter, 'point' => $point, 'passed' => $passed, 'status' => 'normal', 'entered_by' => (int) $staff_id, 'updated_at' => $now));
                foreach (array('ca_score' => $ca, 'exam_score' => $exam) as $field => $new) {
                    if ((float) $score[$field] !== (float) $new) {
                        $db->insert('tx_scores_audit', array('score_id' => (int) $score['id'], 'registration_course_id' => (int) $x['registration_course_id'], 'field' => $field,
                            'before' => $score[$field], 'after' => (string) round((float) $new, 2), 'staff_id' => (int) $staff_id, 'source' => 'complaint',
                            'note' => 'Result complaint #' . (int) $x['id'] . ': ' . mb_substr($response, 0, 150), 'created_at' => $now));
                    }
                }
                $this->CI->tertiary_results->recompute_student((int) $x['student_id']);
                $set += array('status' => 'changed', 'response' => $response, 'resolved_at' => $now, 'after_ca' => round((float) $ca, 2), 'after_exam' => round((float) $exam, 2),
                    'after_total' => $total, 'after_letter' => $letter);
                break;
            default:
                return 'Unknown action.';
        }
        $db->where('id', (int) $x['id'])->update('tx_result_complaints', $set);
        return null;
    }
}
