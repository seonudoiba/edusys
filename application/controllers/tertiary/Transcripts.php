<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Statements of result and transcripts: find a student, print their statement of result (one page per
 * session), issue an official transcript (a code its QR verification page opens: verify/transcript/<code>),
 * see and revoke issued transcripts.
 */
class Transcripts extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('Tertiary_results', 'media_storage', 'Tx_transcript_requests', 'Course_registration'));
    }

    public function index()
    {
        $this->need('tx_transcripts');
        $q = trim((string) $this->input->get('q'));
        $students = array();
        if ($q !== '') {
            $students = $this->db->select('st.id, st.admission_no, st.firstname, st.middlename, st.lastname, p.name AS programme, l.name AS level, sp.status,
                    (SELECT sr.cgpa FROM tx_semester_results sr WHERE sr.student_id = st.id ORDER BY sr.id DESC LIMIT 1) AS cgpa', false) // tenancy-lint: ok subquery on the student's own results
                ->from('tx_student_programmes sp')->join('students st', 'st.id = sp.student_id')->join('tx_programmes p', 'p.id = sp.programme_id', 'left')
                ->join('tx_levels l', 'l.id = sp.current_level_id', 'left')->where('sp.status <>', 'changed')
                ->group_start()->like('st.admission_no', $q)->or_like('st.firstname', $q)->or_like('st.lastname', $q)->group_end()
                ->order_by('st.lastname')->limit(50)->get()->result_array();
        }
        $issued = $this->db->select('t.*, st.admission_no, st.firstname, st.lastname, sf.name AS staff_name, sf.surname AS staff_surname')->from('tx_transcripts t')
            ->join('students st', 'st.id = t.student_id')->join('staff sf', 'sf.id = t.issued_by', 'left')->order_by('t.id', 'desc')->limit(50)->get()->result_array();
        $rstatus = (string) ($this->input->get('requests') ?: 'open');
        $this->page('tertiary/transcripts/index', array(
            'title' => 'Transcripts', 'q' => $q, 'students' => $students, 'issued' => $issued,
            'requests' => $this->tx_transcript_requests->listing($rstatus), 'rstatus' => $rstatus, 'fee' => $this->tx_transcript_requests->fee_per_copy(),
            'can_add' => $this->can('tx_transcripts', 'can_add'), 'can_delete' => $this->can('tx_transcripts', 'can_delete'),
        ), 'tertiary/transcripts');
    }

    public function statement($student_id = 0)
    {
        $this->need('tx_transcripts');
        $d = $this->tertiary_results->document_data((int) $student_id);
        if (!$d) {
            show_404();
        }
        $this->load->view('tertiary/statement', array('d' => $d));
    }

    public function issue()
    {
        $this->need('tx_transcripts', 'can_add');
        $sid = (int) $this->input->post('student_id');
        $d = $this->tertiary_results->document_data($sid);
        if (!$d || !$d['st']['sessions']) {
            $this->done('tertiary/transcripts', 'This student has no published results to put on a transcript.', 'warning');
        }
        do {
            $code = strtoupper(substr(bin2hex(random_bytes(8)), 0, 12));
        } while ($this->db->where('code', $code)->count_all_results('tx_transcripts'));
        $this->db->insert('tx_transcripts', array('student_id' => $sid, 'code' => $code, 'cgpa' => $d['st']['cgpa'], 'class_name' => (string) $d['st']['class'],
            'issued_by' => (int) $this->customlib->getStaffID(), 'purpose' => $this->text('purpose', 150), 'created_at' => date('Y-m-d H:i:s')));
        redirect('tertiary/transcripts/transcript/' . $code);
    }

    public function transcript($code = '')
    {
        $this->need('tx_transcripts');
        $t = $this->db->where('code', (string) $code)->get('tx_transcripts')->row_array();
        if (!$t) {
            show_404();
        }
        $this->load->view('tertiary/transcript', array('d' => $this->tertiary_results->document_data((int) $t['student_id']), 't' => $t));
    }

    /** A request from the portal: paid, processing, issue, sent, collected, reject (note: reference, tracking, reason). */
    public function request($id = 0)
    {
        $this->need('tx_transcripts', 'can_add');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $r = $this->tx_transcript_requests->get($id) ?: show_404();
        $action = (string) $this->input->post('action');
        $error = $this->tx_transcript_requests->act($r, $action, (string) $this->input->post('note'), (int) $this->customlib->getStaffID());
        $words = array('paid' => 'Payment confirmed.', 'processing' => 'Taken up.', 'issue' => 'Transcript issued: the request is ready.', 'sent' => 'Marked sent.',
            'collected' => 'Marked collected.', 'reject' => 'Request not processed; the student sees the reason.');
        $this->done('tertiary/transcripts', $error ?: ($words[$action] ?? 'Saved.'), $error ? 'danger' : 'success');
    }

    public function settings()
    {
        $this->need('tx_transcripts', 'can_add');
        $this->course_registration->save_setting('tr_fee', (string) max(0, round((float) $this->input->post('tr_fee'), 2)));
        $this->done('tertiary/transcripts', 'Transcript fee saved.');
    }

    /** A revoked transcript shows as not valid on its verification page. */
    public function revoke($id = 0)
    {
        $this->need('tx_transcripts', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $this->db->where('id', (int) $id)->update('tx_transcripts', array('revoked' => 1));
        $this->done('tertiary/transcripts', 'Transcript revoked: its verification page now says it is not valid.');
    }
}
