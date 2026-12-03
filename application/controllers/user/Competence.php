<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * My Competence in the portal of a vocational school: the cohort, every unit with its result, hours and tasks,
 * the assessor's comment, portfolio evidence to upload, the statement of competence, and the certificate once
 * issued. Parents see it. Other schools: not found.
 */
class Competence extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (Institution::type() !== 'vocational') {
            show_404();
        }
        $this->load->library('Tx_competence');
    }

    private function student_id()
    {
        return (int) $this->customlib->getStudentSessionUserID();
    }

    public function index()
    {
        $this->session->set_userdata('top_menu', 'user/competence');
        $c = $this->tx_competence->student_cohort($this->student_id());
        $data = array('c' => $c, 'units' => $c ? $this->tx_competence->units((int) $c['programme_id']) : array(),
            'rows' => $c ? ($this->tx_competence->grid((int) $c['id'])[$this->student_id()] ?? array()) : array(),
            'm' => $c ? $this->db->where(array('cohort_id' => (int) $c['id'], 'student_id' => $this->student_id()))->get('tx_cohort_members')->row_array() : null,
            'is_parent' => $this->customlib->getUserRole() === 'parent', 'msg' => $this->session->flashdata('tx_msg'));
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/competence/index', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function upload()
    {
        if ($this->customlib->getUserRole() === 'parent' || $this->input->method() !== 'post') {
            show_404();
        }
        $c = $this->tx_competence->student_cohort($this->student_id());
        $error = $c ? $this->tx_competence->upload_evidence($c, $this->student_id(), (int) $this->input->post('course_id'), (string) $this->input->post('note')) : 'You are not in a cohort yet.';
        $this->session->set_flashdata('tx_msg', array($error ? 'danger' : 'success', $error ?: 'Evidence uploaded: your instructor will see it when assessing you.'));
        redirect('user/competence');
    }

    public function document($doc = 'statement')
    {
        $c = $this->tx_competence->student_cohort($this->student_id()) ?: show_404();
        $d = $this->tx_competence->document_data($c, $this->student_id(), $doc) ?: show_404();
        $this->load->view('tertiary/cohorts/document', $d);
    }
}
