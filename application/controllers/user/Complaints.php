<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Result complaints in the portal: complain about a grade published in the last days (a setting), pay and give the
 * reference, follow the complaint and see the response. Parents see them. Vocational and primary/secondary schools: not found.
 */
class Complaints extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!Institution::is_tertiary() || Institution::type() === 'vocational') {
            show_404();
        }
        $this->load->library('Tx_complaints');
    }

    private function student_id()
    {
        return (int) $this->customlib->getStudentSessionUserID();
    }

    private function parent()
    {
        return $this->customlib->getUserRole() === 'parent';
    }

    private function back($text, $kind = 'success')
    {
        $this->session->set_flashdata('tx_msg', array($kind, $text));
        redirect('user/complaints');
    }

    public function index()
    {
        $this->session->set_userdata('top_menu', 'user/results');
        $data = array('eligible' => $this->tx_complaints->eligible($this->student_id()), 'rows' => $this->tx_complaints->for_student($this->student_id()),
            'days' => $this->tx_complaints->days(), 'fee' => $this->tx_complaints->fee(), 'is_parent' => $this->parent(), 'msg' => $this->session->flashdata('tx_msg'));
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/complaints/index', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function create()
    {
        if ($this->parent() || $this->input->method() !== 'post') {
            show_404();
        }
        list($id, $error) = $this->tx_complaints->create($this->student_id(), (int) $this->input->post('rc_id'), (string) $this->input->post('reason'));
        $fee = $this->tx_complaints->fee();
        $this->back($error ?: ($fee > 0 ? 'Complaint sent. Pay ' . number_format($fee, 2) . ' and give the payment reference below.' : 'Complaint sent to your department.'), $error ? 'danger' : 'success');
    }

    public function reference($id = 0)
    {
        if ($this->parent() || $this->input->method() !== 'post') {
            show_404();
        }
        $x = $this->tx_complaints->get($id);
        if (!$x || (int) $x['student_id'] !== $this->student_id()) {
            show_404();
        }
        $error = $this->tx_complaints->give_reference($x, (string) $this->input->post('payment_ref'));
        $this->back($error ?: 'Payment reference sent.', $error ? 'danger' : 'success');
    }
}
