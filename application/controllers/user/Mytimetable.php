<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * My Timetable in the portal of a higher institution: the week's lectures of the courses the student registered
 * for this semester, the exam timetable with their seat, and their attendance in each course against the minimum
 * for the exam. Parents see their child's. Primary and secondary schools: not found.
 */
class Mytimetable extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!Institution::is_tertiary()) {
            show_404();
        }
        $this->load->library(array('Tx_timetable', 'Course_registration'));
    }

    public function index()
    {
        $this->session->set_userdata('top_menu', 'user/mytimetable');
        $sid = (int) $this->customlib->getStudentSessionUserID();
        $sem = $this->course_registration->current_semester();
        $data = array('sem' => $sem, 'w' => $sem ? $this->tx_timetable->student_week($sid, (int) $sem['id']) : null,
            'min' => (float) $this->course_registration->setting('att_min_percent'), 'is_parent' => $this->customlib->getUserRole() === 'parent');
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/mytimetable/index', $data);
        $this->load->view('layout/student/footer', $data);
    }
}
