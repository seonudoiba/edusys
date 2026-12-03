<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Industrial Training (SIWES / IT, apprenticeship, teaching practice): placements the students sent from the portal
 * (or added here), approval, the school supervisor and the course, the weekly logbook with both sign-offs, the
 * industry supervisor's private link, the assessment and sending it to the course's scores. Edit = every
 * placement; otherwise a school supervisor sees the students they supervise.
 */
class Placements extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('Tx_training', 'Course_registration'));
    }

    private function all()
    {
        return $this->can('tx_placements', 'can_edit');
    }

    private function load_placement($id)
    {
        $all = $this->all();
        $pl = $this->tx_training->placement($id) ?: show_404();
        if (!$all && (int) $pl['staff_id'] !== (int) $this->customlib->getStaffID()) {
            access_denied();
        }
        return $pl;
    }

    public function index()
    {
        $this->need('tx_placements');
        $all = $this->all();
        $session = (int) $this->input->get('session') ?: (int) $this->setting_model->getCurrentSession();
        $status = (string) $this->input->get('status');
        $this->db->select('pl.*, st.admission_no, st.firstname, st.middlename, st.lastname, s.name AS staff_name, s.surname AS staff_surname, c.code AS course_code', false)
            ->from('tx_placements pl')->join('students st', 'st.id = pl.student_id')->join('staff s', 's.id = pl.staff_id', 'left')->join('tx_courses c', 'c.id = pl.course_id', 'left')
            ->where('pl.session_id', $session);
        if (!$all) {
            $this->db->where('pl.staff_id', (int) $this->customlib->getStaffID());
        }
        if (isset(Tx_training::PLACEMENT_STATUSES[$status])) {
            $this->db->where('pl.status', $status);
        }
        $rows = $this->db->order_by("pl.status = 'pending'", 'desc', false)->order_by('st.admission_no')->get()->result_array();
        $weeks = array();
        if ($rows) {
            foreach ($this->db->select('placement_id, COUNT(*) AS n, SUM(industry_ok_at IS NOT NULL) AS ind, SUM(school_ok_at IS NOT NULL) AS sch', false)
                ->where_in('placement_id', array_map('intval', array_column($rows, 'id')))->group_by('placement_id')->get('tx_logbook')->result_array() as $w) {
                $weeks[(int) $w['placement_id']] = $w;
            }
        }
        $this->page('tertiary/placements/index', array('title' => 'Industrial Training', 'rows' => $rows, 'weeks' => $weeks, 'session' => $session, 'status' => $status, 'all' => $all,
            'sessions' => $this->db->select('id, session')->order_by('session', 'desc')->get('sessions')->result_array(),
            'can_add' => $this->can('tx_placements', 'can_add')), 'tertiary/placements');
    }

    /** Adds a placement for a student (by matric number). */
    public function add()
    {
        $this->need('tx_placements', 'can_add');
        $student = $this->db->select('id')->where('admission_no', trim((string) $this->input->post('admission_no')))->get('students')->row_array();
        list($row, $error) = $this->tx_training->placement_from_post($this->input->post());
        if (!$student || $error) {
            $this->done('tertiary/placements', $student ? $error : 'No student with that matric number.', 'danger');
        }
        $this->db->insert('tx_placements', $row + array('student_id' => (int) $student['id'], 'session_id' => (int) $this->setting_model->getCurrentSession(),
            'status' => 'active', 'token' => Tx_training::token(), 'created_at' => date('Y-m-d H:i:s')));
        $this->done('tertiary/placements/view/' . (int) $this->db->insert_id(), 'Placement added: name the school supervisor and the course.');
    }

    public function view($id = 0)
    {
        $this->need('tx_placements');
        $pl = $this->load_placement($id);
        $sem = $this->course_registration->current_semester();
        $this->page('tertiary/placements/view', array('title' => 'Placement', 'pl' => $pl, 'weeks' => $this->tx_training->logbook((int) $pl['id']), 'all' => $this->all(),
            'staff' => $this->staff_options(), 'link' => site_url('siwes/logbook/' . $pl['token']),
            'courses' => $this->db->select('id, code, title, ca_max, exam_max')->where('active', 1)->order_by('code')->get('tx_courses')->result_array(),
            'sem' => $sem), 'tertiary/placements');
    }

    /** approve, reject, complete, assign (staff, course), sign (week), assess (ca, exam, send). */
    public function act($id = 0)
    {
        $this->need('tx_placements');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $pl = $this->load_placement($id);
        $all = $this->all();
        $back = 'tertiary/placements/view/' . (int) $pl['id'];
        $staff = (int) $this->customlib->getStaffID();
        switch ((string) $this->input->post('action')) {
            case 'approve':
            case 'reject':
            case 'complete':
                if (!$all) {
                    access_denied();
                }
                $map = array('approve' => 'active', 'reject' => 'rejected', 'complete' => 'completed');
                $this->db->where('id', (int) $pl['id'])->update('tx_placements', array('status' => $map[$this->input->post('action')], 'note' => $this->text('note', 255) ?: $pl['note'], 'updated_at' => date('Y-m-d H:i:s')));
                $this->done($back, 'Saved.');
                break;
            case 'assign':
                if (!$all) {
                    access_denied();
                }
                $this->db->where('id', (int) $pl['id'])->update('tx_placements', array('staff_id' => (int) $this->input->post('staff_id') ?: null,
                    'course_id' => (int) $this->input->post('course_id') ?: null, 'updated_at' => date('Y-m-d H:i:s')));
                $this->done($back, 'School supervisor and course saved.');
                break;
            case 'sign':
                $error = $this->tx_training->sign_week($pl, (int) $this->input->post('week_id'), 'school', (string) $this->input->post('comment'), $staff);
                $this->done($back, $error ?: 'Week signed.', $error ? 'danger' : 'success');
                break;
            case 'assess':
                $ca = trim((string) $this->input->post('ca_score'));
                $exam = trim((string) $this->input->post('exam_score'));
                if (($ca !== '' && !is_numeric($ca)) || ($exam !== '' && !is_numeric($exam))) {
                    $this->done($back, 'Scores are numbers.', 'danger');
                }
                $this->db->where('id', (int) $pl['id'])->update('tx_placements', array('ca_score' => $ca === '' ? null : (float) $ca, 'exam_score' => $exam === '' ? null : (float) $exam, 'updated_at' => date('Y-m-d H:i:s')));
                if ($this->input->post('send')) {
                    $error = $this->tx_training->send_scores((int) $pl['student_id'], (int) $pl['course_id'], $ca, $exam, $staff, 'siwes');
                    $this->done($back, $error ?: 'Assessment saved and sent to ' . $pl['course_code'] . ' scores (Results).', $error ? 'danger' : 'success');
                }
                $this->done($back, 'Assessment saved.');
                break;
        }
        $this->done($back, 'Unknown action.', 'danger');
    }
}
