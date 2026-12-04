<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Course Evaluation in the portal: while the school has it open, the student rates each course they registered for
 * this semester, once, anonymously. Not for parents. Vocational and primary/secondary schools: not found.
 */
class Evaluation extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!Institution::is_tertiary() || Institution::type() === 'vocational' || $this->customlib->getUserRole() === 'parent') {
            show_404();
        }
        $this->load->library(array('Tx_evaluation', 'Course_registration'));
    }

    private function student_id()
    {
        return (int) $this->customlib->getStudentSessionUserID();
    }

    public function index()
    {
        $this->session->set_userdata('top_menu', 'user/evaluation');
        $sem = $this->course_registration->current_semester();
        $data = array('sem' => $sem, 'open' => $this->tx_evaluation->is_open(), 'questions' => $this->tx_evaluation->questions(),
            'courses' => $sem ? $this->tx_evaluation->student_courses($this->student_id(), (int) $sem['id']) : array(), 'msg' => $this->session->flashdata('tx_msg'),
            'pick' => (int) $this->input->get('course'));
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/evaluation/index', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function submit()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $sem = $this->course_registration->current_semester() ?: show_404();
        $error = $this->tx_evaluation->submit($this->student_id(), $sem, (int) $this->input->post('course_id'), (array) $this->input->post('answer'), (string) $this->input->post('comment'));
        $this->session->set_flashdata('tx_msg', array($error ? 'danger' : 'success', $error ?: 'Thank you: your answers were saved without your name.'));
        redirect('user/evaluation' . ($error ? '?course=' . (int) $this->input->post('course_id') : ''));
    }
}
