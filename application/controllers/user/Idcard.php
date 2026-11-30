<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * My ID Card in the student and parent portal: the student's ID card from the school's design
 * (Certificate > Student ID Card), to see, print or save as PNG, JPEG or PDF, at the normal card size,
 * half an A4 page or a full A4 page. Its QR code is what QR Code Attendance scans.
 */
class Idcard extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('media_storage');
    }

    public function index()
    {
        $this->session->set_userdata('top_menu', 'user/idcard');
        $cs = $this->customlib->getStudentCurrentClsSection();
        $student = null;
        if (!empty($cs->student_session_id)) {
            $ss = $this->db->select('student_id')->where('id', (int) $cs->student_session_id)->get('student_session')->row();
            if ($ss) {
                $rows = $this->student_model->getStudentsByArray(array((int) $ss->student_id));
                $student = $rows ? $rows[0] : null;
            }
        }
        // the school's active designs, newest first; the one to show: ?design=, else the newest
        $designs = $this->db->where('status', 1)->order_by('id', 'desc')->get('id_card')->result();
        $card = null;
        $want = (int) $this->input->get('design');
        foreach ($designs as $d) {
            if ($card === null || (int) $d->id === $want) {
                $card = $d;
            }
            if ((int) $d->id === $want) {
                break;
            }
        }
        $school = $this->setting_model->getSetting();
        $scan = !empty($school->scan_code_type) && $school->scan_code_type === 'barcode' ? 'barcode' : 'qrcode';
        $barcode = '';
        if ($student && $card && $scan === 'barcode' && !empty($card->enable_student_barcode)) {
            $barcode = $this->media_storage->getImageURL($this->customlib->generatebarcode($student->admission_no, 'barcode'));
        }
        $session = isset($school->session) ? $school->session : '';
        $data = array(
            'student' => $student,
            'card' => $card,
            'designs' => $designs,
            'school' => $school,
            'scan' => $scan,
            'barcode_url' => $barcode,
            'session' => $session,
            'is_parent' => $this->customlib->getUserRole() === 'parent',
        );
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/idcard/index', $data);
        $this->load->view('layout/student/footer', $data);
    }
}
