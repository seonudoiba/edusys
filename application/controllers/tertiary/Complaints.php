<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Result Complaints: students' complaints about published grades. HODs see their department's, Deans their faculty's,
 * a remarker those given to them; edit = every complaint, confirming payment, naming the remarker and closing it.
 * Changing the score also needs the Senate / Academic Board approval rights (tx_results_approve, edit).
 */
class Complaints extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (Institution::type() === 'vocational') { // competence-based: no graded results to evaluate or complain about
            show_404();
        }
        $this->load->library(array('Tx_complaints', 'Tertiary_results', 'Course_registration'));
    }

    private function scope()
    {
        if ($this->can('tx_complaints', 'can_edit')) {
            return null;
        }
        $me = (int) $this->customlib->getStaffID();
        $reach = $this->tertiary_results->reach($me);
        return array($reach['heads'], $reach['deans'], $me);
    }

    private function load_complaint($id)
    {
        $x = $this->tx_complaints->get($id) ?: show_404();
        $scope = $this->scope();
        if ($scope !== null && !in_array((int) $x['department_id'], $scope[0], true) && !in_array((int) $x['faculty_id'], $scope[1], true) && (int) $x['remarker_id'] !== (int) $scope[2]) {
            access_denied();
        }
        return $x;
    }

    public function index()
    {
        $this->need('tx_complaints');
        $status = (string) ($this->input->get('status') ?: 'open');
        $this->page('tertiary/complaints/index', array('title' => 'Result Complaints', 'status' => $status, 'rows' => $this->tx_complaints->listing($status, $this->scope()),
            'days' => $this->tx_complaints->days(), 'fee' => $this->tx_complaints->fee(), 'can_edit' => $this->can('tx_complaints', 'can_edit')), 'tertiary/complaints');
    }

    public function view($id = 0)
    {
        $this->need('tx_complaints');
        $x = $this->load_complaint($id);
        $this->page('tertiary/complaints/view', array('title' => 'Complaint', 'x' => $x, 'staff' => $this->staff_options(),
            'can_edit' => $this->can('tx_complaints', 'can_edit'), 'may_change' => $this->can('tx_results_approve', 'can_edit')), 'tertiary/complaints');
    }

    public function act($id = 0)
    {
        $this->need('tx_complaints', 'can_edit');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $x = $this->load_complaint($id);
        $action = (string) $this->input->post('action');
        $error = $this->tx_complaints->act($x, $action, $this->input->post(), (int) $this->customlib->getStaffID(), $this->can('tx_results_approve', 'can_edit'));
        $words = array('paid' => 'Payment confirmed.', 'remark' => 'Remarker named.', 'unchanged' => 'Closed: score unchanged.', 'change' => 'Score changed; GPA and CGPA worked out again.',
            'reject' => 'Closed: not considered.');
        $this->done('tertiary/complaints/view/' . (int) $x['id'], $error ?: ($words[$action] ?? 'Saved.'), $error ? 'danger' : 'success');
    }

    public function settings()
    {
        $this->need('tx_complaints', 'can_edit');
        $this->course_registration->save_setting('complaint_days', (string) max(1, min(365, (int) $this->input->post('complaint_days'))));
        $this->course_registration->save_setting('complaint_fee', (string) max(0, round((float) $this->input->post('complaint_fee'), 2)));
        $this->done('tertiary/complaints', 'Complaint settings saved.');
    }
}
