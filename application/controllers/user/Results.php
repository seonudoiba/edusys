<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * My Results in the portal of a higher institution: published results semester by semester with GPA, CGPA
 * and standing, carry-overs, units earned against the programme's total (a simple degree audit), and the
 * statement of result to print. Parents see their child's. When the school requires it, the fees that are
 * due must be paid first. Primary and secondary schools: not found.
 */
class Results extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!Institution::is_tertiary()) {
            show_404();
        }
        $this->load->library(array('Tertiary_results', 'Course_registration', 'media_storage'));
    }

    /** Fees that hold results back (when the school's setting asks for it): the amount, or 0. */
    private function blocked($student_id)
    {
        if ($this->course_registration->setting('results_need_fees') !== '1') {
            return 0;
        }
        $sem = $this->course_registration->current_semester();
        $ss = $sem ? $this->db->select('id')->where(array('student_id' => (int) $student_id, 'session_id' => (int) $sem['session_id']))->get('student_session')->row_array() : null;
        if (!$ss) {
            return 0;
        }
        $this->load->library('Portal_dues');
        $today = date('Y-m-d');
        $due = array_filter($this->portal_dues->owing((int) $ss['id']), function ($r) use ($today) { return !$r['due_date'] || $r['due_date'] <= $today; });
        list($a, $f) = Portal_dues::total($due);
        return $a + $f > 0.004 ? $a + $f : 0;
    }

    public function index()
    {
        $this->session->set_userdata('top_menu', 'user/results');
        $sid = (int) $this->customlib->getStudentSessionUserID();
        $owing = $this->blocked($sid);
        $d = $owing ? null : $this->tertiary_results->document_data($sid);
        $earned = $outstanding = null;
        if ($d && $d['st']['last']) {
            $last = $this->db->where('student_id', $sid)->order_by('id', 'desc')->get('tx_semester_results')->row_array();
            $earned = $last ? (int) $last['cum_tce'] : 0;
            $outstanding = $last ? $last['carry_overs'] : '';
        }
        $data = array('d' => $d, 'owing' => $owing, 'earned' => $earned, 'outstanding' => $outstanding,
            'needed' => $d && $d['rec'] ? (int) $this->db->select('min_credits')->where('id', (int) $d['rec']['programme_id'])->get('tx_programmes')->row('min_credits') : 0,
            'is_parent' => $this->customlib->getUserRole() === 'parent');
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/results/index', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function statement()
    {
        $sid = (int) $this->customlib->getStudentSessionUserID();
        if ($this->blocked($sid)) {
            redirect('user/results');
        }
        $d = $this->tertiary_results->document_data($sid);
        if (!$d) {
            show_404();
        }
        $this->load->view('tertiary/statement', array('d' => $d));
    }
}
