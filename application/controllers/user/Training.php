<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Industrial Training in the portal of a higher institution: the student sends their placement (company, address,
 * industry supervisor, dates), and once the school approves it fills the logbook week by week; the link for the
 * industry supervisor to sign, and both supervisors' sign-offs and comments. Parents see it. K-12: not found.
 */
class Training extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!Institution::is_tertiary()) {
            show_404();
        }
        $this->load->library('Tx_training');
    }

    private function student_id()
    {
        return (int) $this->customlib->getStudentSessionUserID();
    }

    private function mine()
    {
        $id = (int) $this->db->select('id')->where('student_id', $this->student_id())->order_by('id', 'desc')->get('tx_placements')->row('id');
        return $id ? $this->tx_training->placement($id) : null;
    }

    private function parent()
    {
        return $this->customlib->getUserRole() === 'parent';
    }

    public function index()
    {
        $this->session->set_userdata('top_menu', 'user/training');
        $pl = $this->mine();
        $data = array('pl' => $pl, 'weeks' => $pl ? $this->tx_training->logbook((int) $pl['id']) : array(), 'is_parent' => $this->parent(),
            'msg' => $this->session->flashdata('tx_msg'), 'link' => $pl ? site_url('siwes/logbook/' . $pl['token']) : '');
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/training/index', $data);
        $this->load->view('layout/student/footer', $data);
    }

    private function back($text, $kind = 'success')
    {
        $this->session->set_flashdata('tx_msg', array($kind, $text));
        redirect('user/training');
    }

    public function placement()
    {
        if ($this->parent() || $this->input->method() !== 'post') {
            show_404();
        }
        $pl = $this->mine();
        if ($pl && !in_array($pl['status'], array('pending', 'rejected'), true)) {
            $this->back('Your placement is approved: ask the school to change it.', 'warning');
        }
        list($row, $error) = $this->tx_training->placement_from_post($this->input->post());
        if ($error) {
            $this->back($error, 'danger');
        }
        if ($pl && $pl['status'] === 'pending') {
            $this->db->where('id', (int) $pl['id'])->update('tx_placements', $row + array('updated_at' => date('Y-m-d H:i:s')));
        } else {
            $this->db->insert('tx_placements', $row + array('student_id' => $this->student_id(), 'session_id' => (int) $this->setting_model->getCurrentSession(),
                'status' => 'pending', 'token' => Tx_training::token(), 'created_at' => date('Y-m-d H:i:s')));
        }
        $this->back('Placement sent: the school will approve it and name your school supervisor.');
    }

    public function week()
    {
        if ($this->parent() || $this->input->method() !== 'post') {
            show_404();
        }
        $pl = $this->mine();
        $error = $pl ? $this->tx_training->save_week($pl, $this->input->post()) : 'Send your placement first.';
        $this->back($error ?: 'Week saved.', $error ? 'danger' : 'success');
    }
}
