<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Freshers Registration & Clearance in the student portal (user/Onboarding):
 * newly admitted students complete their medical screening, document verification, bursary,
 * faculty, departmental, library, ICT/ID card and other registrations, track unit review statuses,
 * and print their Freshers' Clearance Certificate once all active units are cleared.
 * Parents see the progress read-only. K-12 schools: not found.
 */
class Onboarding extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!Institution::is_tertiary()) {
            show_404();
        }
        $this->load->library('Tx_onboarding');
    }

    private function student_id()
    {
        return (int) $this->customlib->getStudentSessionUserID();
    }

    private function is_parent()
    {
        return $this->customlib->getUserRole() === 'parent';
    }

    private function back($text, $kind = 'success')
    {
        $this->session->set_flashdata('tx_msg', array($kind, $text));
        redirect('user/onboarding');
    }

    public function index()
    {
        $this->session->set_userdata('top_menu', 'user/onboarding');
        $sid = $this->student_id();
        $units = $this->tx_onboarding->units(true);
        $records = $this->tx_onboarding->student_records($sid);
        $data = array(
            'student' => $this->tx_onboarding->student_info($sid),
            'units' => $units,
            'records' => $records,
            'summary' => Tx_onboarding::summary($units, $records),
            'statuses' => Tx_onboarding::STATUSES,
            'blood_groups' => Tx_onboarding::BLOOD_GROUPS,
            'genotypes' => Tx_onboarding::GENOTYPES,
            'is_parent' => $this->is_parent(),
            'msg' => $this->session->flashdata('tx_msg'),
        );
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/onboarding/index', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function submit($unit_id = 0)
    {
        if ($this->is_parent() || $this->input->method() !== 'post') {
            show_404();
        }
        $unit = $this->db->where(array('id' => (int) $unit_id, 'active' => 1))->get('tx_onboarding_units')->row_array();
        if (!$unit) {
            $this->back('Unknown registration unit.', 'danger');
        }
        $error = $this->tx_onboarding->submit_unit($this->student_id(), $unit, $this->input->post());
        if ($error) {
            $this->back($error, 'danger');
        }
        $this->back($unit['name'] . ' submitted for review.');
    }

    public function download($record_id = 0)
    {
        $rec = $this->db->where(array('id' => (int) $record_id, 'student_id' => $this->student_id()))->get('tx_onboarding_records')->row_array();
        if (!$rec || empty($rec['attachment'])) {
            show_404();
        }
        $this->load->library('media_storage');
        $this->media_storage->filedownload($rec['attachment'], Tx_onboarding::upload_dir());
    }

    /** Printable Freshers' Clearance Slip / Certificate. */
    public function slip()
    {
        $d = $this->tx_onboarding->document_data($this->student_id());
        if (!$d) {
            show_404();
        }
        $this->load->view('tertiary/onboarding/slip', $d);
    }
}
