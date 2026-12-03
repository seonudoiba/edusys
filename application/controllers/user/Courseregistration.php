<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Course Registration in the student portal of a higher institution: this semester's courses from the
 * student's curriculum (compulsory ones ticked and fixed, electives to choose), the units against the
 * limits as they tick, then Save or Submit; the status (adviser, HOD, approved, returned with the reason);
 * the course form to print. Parents see their child's registration. Primary and secondary schools: not found.
 */
class Courseregistration extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!Institution::is_tertiary()) {
            show_404();
        }
        $this->load->library(array('Course_registration', 'media_storage'));
    }

    public function index()
    {
        $this->session->set_userdata('top_menu', 'user/courseregistration');
        $student_id = (int) $this->customlib->getStudentSessionUserID();
        $sem = $this->course_registration->current_semester();
        $rec = $this->course_registration->record($student_id);
        $data = array('sem' => $sem, 'rec' => $rec, 'is_parent' => $this->customlib->getUserRole() === 'parent', 'msg' => $this->session->flashdata('cr_msg'));
        if ($sem && $rec) {
            $reg = $this->course_registration->registration($student_id, (int) $sem['id']);
            $offer = $this->course_registration->offer($rec, $sem);
            $chosen = $reg ? array_map('intval', array_column($reg['courses'], 'course_id')) : array_keys(array_filter($offer, function ($c) { return $c['compulsory']; }));
            list($state, $words) = $this->course_registration->window($sem);
            $data += array(
                'reg' => $reg,
                'offer' => $offer,
                'chosen' => $chosen,
                'limits' => $this->course_registration->limits($rec, $sem),
                'window' => array($state, $words),
                'fees_block' => $this->course_registration->fees_block($student_id, $sem),
                'statuses' => Course_registration::STATUSES,
                'check' => $reg ? $this->course_registration->check($rec, $sem, $chosen) : null,
            );
        }
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/courseregistration/index', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function save()
    {
        if ($this->input->method() !== 'post' || $this->customlib->getUserRole() === 'parent') {
            redirect('user/courseregistration');
        }
        $student_id = (int) $this->customlib->getStudentSessionUserID();
        $sem = $this->course_registration->current_semester();
        $rec = $this->course_registration->record($student_id);
        if (!$sem || !$rec) {
            redirect('user/courseregistration');
        }
        list($ok, $msg) = $this->course_registration->save($rec, $sem, (array) $this->input->post('course_ids'), (bool) $this->input->post('submit'));
        $this->session->set_flashdata('cr_msg', array($ok ? 'success' : 'danger', $msg));
        redirect('user/courseregistration');
    }

    /** The course form (to print or save as PDF). */
    public function form()
    {
        $student_id = (int) $this->customlib->getStudentSessionUserID();
        $sem = $this->course_registration->current_semester();
        $reg = $sem ? $this->course_registration->registration($student_id, (int) $sem['id']) : null;
        if (!$reg) {
            redirect('user/courseregistration');
        }
        $this->load->view('tertiary/course_form', array('regs' => array($this->course_registration->form_data($reg))));
    }
}
