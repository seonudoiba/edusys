<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Transcripts in the portal of a higher institution: ask for a student copy or an official transcript to an
 * institution, pay and give the payment reference, follow each request, and open a student copy once it is ready.
 * Parents see the requests. Vocational and primary/secondary schools: not found.
 */
class Mytranscripts extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!Institution::is_tertiary() || Institution::type() === 'vocational') {
            show_404();
        }
        $this->load->library('Tx_transcript_requests');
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
        redirect('user/mytranscripts');
    }

    public function index()
    {
        $this->session->set_userdata('top_menu', 'user/results');
        $data = array('rows' => $this->tx_transcript_requests->for_student($this->student_id()), 'fee' => $this->tx_transcript_requests->fee_per_copy(),
            'is_parent' => $this->parent(), 'msg' => $this->session->flashdata('tx_msg'));
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/mytranscripts/index', $data);
        $this->load->view('layout/student/footer', $data);
    }

    public function request()
    {
        if ($this->parent() || $this->input->method() !== 'post') {
            show_404();
        }
        list($row, $error) = $this->tx_transcript_requests->from_post($this->student_id(), $this->input->post());
        if ($error) {
            $this->back($error, 'danger');
        }
        $this->tx_transcript_requests->create($row);
        $this->back($row['status'] === 'awaiting_payment' ? 'Request sent. Pay ' . number_format((float) $row['fee'], 2) . ' and give the payment reference below.' : 'Request sent to the registry.');
    }

    public function reference($id = 0)
    {
        if ($this->parent() || $this->input->method() !== 'post') {
            show_404();
        }
        $r = $this->tx_transcript_requests->get($id);
        if (!$r || (int) $r['student_id'] !== $this->student_id()) {
            show_404();
        }
        $error = $this->tx_transcript_requests->give_reference($r, (string) $this->input->post('payment_ref'));
        $this->back($error ?: 'Payment reference sent: the registry confirms it.', $error ? 'danger' : 'success');
    }

    /** A student copy that is ready (or collected): the transcript itself. */
    public function copy($id = 0)
    {
        $r = $this->tx_transcript_requests->get($id);
        if (!$r || (int) $r['student_id'] !== $this->student_id() || $r['kind'] !== 'student_copy' || !$r['transcript_id'] || $r['transcript_revoked']
            || !in_array($r['status'], array('ready', 'collected'), true)) {
            show_404();
        }
        $t = $this->db->where('id', (int) $r['transcript_id'])->get('tx_transcripts')->row_array() ?: show_404();
        $this->load->library(array('Tertiary_results', 'media_storage'));
        $this->load->view('tertiary/transcript', array('d' => $this->tertiary_results->document_data((int) $t['student_id']), 't' => $t));
    }
}
