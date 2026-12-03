<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Graduation: the final-year class and their check (units, outstanding courses, fees, results), the graduating
 * list with clearance by units, Senate / Academic Board approval with its date, notifications of result (one or
 * all, with a QR code for the public check), the convocation list, certificate collection and the NYSC
 * mobilisation list (CSV).
 */
class Graduation extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('Tx_graduation', 'Course_registration'));
    }

    private function session_id()
    {
        return (int) $this->input->get_post('session') ?: (int) $this->setting_model->getCurrentSession();
    }

    public function index()
    {
        $this->need('tx_graduation');
        $session = $this->session_id();
        $tab = in_array($this->input->get('tab'), array('final', 'list', 'approved'), true) ? $this->input->get('tab') : 'list';
        $f = array('session' => $session, 'programme' => (int) $this->input->get('programme'));
        $listed = array();
        foreach ($this->db->select('student_id')->get('tx_graduands')->result_array() as $g) {
            $listed[(int) $g['student_id']] = true;
        }
        $settings = $this->course_registration->settings();
        $this->page('tertiary/graduation/index', array(
            'title' => 'Graduation',
            'tab' => $tab,
            'f' => $f,
            'final' => $tab === 'final' ? $this->tx_graduation->final_year() : array(),
            'listed' => $listed,
            'rows' => $tab !== 'final' ? $this->tx_graduation->graduands($f + array('status' => $tab === 'approved' ? 'approved' : null)) : array(),
            'units' => $this->tx_graduation->units(),
            'sessions' => $this->db->select('id, session')->order_by('session', 'desc')->get('sessions')->result_array(),
            'programmes' => $this->db->select('id, name')->order_by('name')->get('tx_programmes')->result_array(),
            'settings' => $settings,
            'can_add' => $this->can('tx_graduation', 'can_add'),
            'can_edit' => $this->can('tx_graduation', 'can_edit'),
        ), 'tertiary/graduation');
    }

    /** Puts the chosen final-year students on the graduating list (or checks those on it again). */
    public function add()
    {
        $this->need('tx_graduation', 'can_add');
        $ids = array_map('intval', (array) $this->input->post('student_ids'));
        $n = $ids ? $this->tx_graduation->add($ids, $this->session_id()) : 0;
        $this->done('tertiary/graduation?tab=list&session=' . $this->session_id(), $n . ' student' . ($n === 1 ? '' : 's') . ' on the graduating list, checked.');
    }

    public function recheck()
    {
        $this->need('tx_graduation', 'can_edit');
        $ids = array_map('intval', array_column($this->db->select('student_id')->where('session_id', $this->session_id())->where('status <>', 'approved')->get('tx_graduands')->result_array(), 'student_id'));
        $n = $ids ? $this->tx_graduation->add($ids, $this->session_id()) : 0;
        $this->done('tertiary/graduation?tab=list&session=' . $this->session_id(), $n . ' checked again (units, outstanding courses, fees, CGPA).');
    }

    /** Clearance: clear[graduand id][unit] = 1 for the ticks shown on the page (units not ticked are taken off). */
    public function clearance()
    {
        $this->need('tx_graduation', 'can_edit');
        $staff = (int) $this->customlib->getStaffID();
        $units = $this->tx_graduation->units();
        $ticks = (array) $this->input->post('clear');
        foreach (array_map('intval', (array) $this->input->post('shown')) as $id) {
            $g = $this->db->where('id', $id)->get('tx_graduands')->row_array();
            if (!$g) {
                continue;
            }
            foreach ($units as $i => $unit) {
                $this->tx_graduation->clear($g, $unit, !empty($ticks[$id][$i]), $staff);
                $g = $this->db->where('id', $id)->get('tx_graduands')->row_array();
            }
        }
        $this->done('tertiary/graduation?tab=list&session=' . $this->session_id() . '&programme=' . (int) $this->input->post('programme'), 'Clearance saved.');
    }

    public function withhold($id = 0)
    {
        $this->need('tx_graduation', 'can_edit');
        $g = $this->db->where('id', (int) $id)->get('tx_graduands')->row_array() ?: show_404();
        if ($g['status'] === 'approved') {
            $this->done('tertiary/graduation?tab=approved', 'Already approved: take the approval back first.', 'danger');
        }
        $on = $g['status'] !== 'withheld';
        if ($on) {
            $this->db->where('id', (int) $g['id'])->update('tx_graduands', array('status' => 'withheld', 'updated_at' => date('Y-m-d H:i:s')));
        } else {
            $this->tx_graduation->recount($g);
        }
        $this->done('tertiary/graduation?tab=list&session=' . (int) $g['session_id'], $on ? 'Withheld (e.g. a disciplinary case): not approved until released.' : 'Released.');
    }

    public function approve()
    {
        $this->need('tx_graduation', 'can_edit');
        $date = (string) $this->input->post('senate_date');
        $ids = array_map('intval', (array) $this->input->post('ids'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !$ids) {
            $this->done('tertiary/graduation?tab=list&session=' . $this->session_id(), 'Tick the graduands and give the date of the Senate / Academic Board approval.', 'danger');
        }
        list($n, $skipped) = $this->tx_graduation->approve($ids, $date, (int) $this->customlib->getStaffID());
        $this->done('tertiary/graduation?tab=approved&session=' . $this->session_id(), $n . ' approved with effect from ' . date('j F Y', strtotime($date)) . '.'
            . ($skipped ? ' Not approved (not cleared or the check fails): ' . implode(', ', $skipped) . '.' : ''), $skipped ? 'warning' : 'success');
    }

    public function unapprove($id = 0)
    {
        $this->need('tx_graduation', 'can_edit');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $g = $this->db->where('id', (int) $id)->get('tx_graduands')->row_array() ?: show_404();
        if ($g['status'] === 'approved') {
            $this->tx_graduation->unapprove($g);
        }
        $this->done('tertiary/graduation?tab=list&session=' . (int) $g['session_id'], 'Approval taken back: the notification of result no longer checks as valid.');
    }

    /** Notification of result: one (id) or every approved graduand of the session (optionally a programme). */
    public function letter($id = 0)
    {
        $this->need('tx_graduation');
        $f = array('status' => 'approved');
        if ($id) {
            $rows = array_filter($this->tx_graduation->graduands($f), function ($g) use ($id) { return (int) $g['id'] === (int) $id; });
        } else {
            $rows = $this->tx_graduation->graduands($f + array('session' => $this->session_id(), 'programme' => (int) $this->input->get('programme')));
        }
        if (!$rows) {
            show_404();
        }
        $this->load->view('tertiary/graduation/letter', array('rows' => array_values($rows), 'settings' => $this->course_registration->settings(),
            'school' => $this->db->select('name, address, image, phone, email')->get('sch_settings')->row_array()));
    }

    /** The convocation list: approved graduands by programme and class of degree. */
    public function convocation()
    {
        $this->need('tx_graduation');
        $rows = $this->tx_graduation->graduands(array('session' => $this->session_id(), 'status' => 'approved'));
        $this->load->view('tertiary/graduation/convocation', array('rows' => $rows, 'session' => $this->db->select('session')->where('id', $this->session_id())->get('sessions')->row('session'),
            'school' => $this->db->select('name, address, image')->get('sch_settings')->row_array()));
    }

    /** Certificate: number, convocation date, collected (by whom, when). */
    public function certificate($id = 0)
    {
        $this->need('tx_graduation', 'can_edit');
        $g = $this->db->where('id', (int) $id)->get('tx_graduands')->row_array() ?: show_404();
        if ($g['status'] !== 'approved') {
            $this->done('tertiary/graduation?tab=list', 'Only approved graduands get a certificate.', 'danger');
        }
        $by = $this->text('collected_by', 150);
        $conv = (string) $this->input->post('convocation_date');
        $this->db->where('id', (int) $g['id'])->update('tx_graduands', array('certificate_no' => $this->text('certificate_no', 40) ?: null,
            'convocation_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $conv) ? $conv : null,
            'collected_by' => $by ?: null, 'collected_at' => $by !== '' ? ($g['collected_at'] ?: date('Y-m-d H:i:s')) : null, 'updated_at' => date('Y-m-d H:i:s')));
        $this->done('tertiary/graduation?tab=approved&session=' . (int) $g['session_id'], 'Certificate details saved.');
    }

    /** NYSC mobilisation list (CSV) in the usual columns. */
    public function nysc()
    {
        $this->need('tx_graduation');
        $rows = $this->tx_graduation->graduands(array('session' => $this->session_id(), 'status' => 'approved'));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="nysc-mobilisation-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, array('MatricNo', 'Surname', 'FirstName', 'MiddleName', 'Gender', 'DateOfBirth', 'StateOfOrigin', 'CourseOfStudy', 'Qualification', 'ClassOfDegree', 'CGPA', 'DateOfGraduation', 'Phone', 'Email'));
        foreach ($rows as $r) {
            fputcsv($out, array($r['admission_no'], strtoupper($r['lastname']), $r['firstname'], $r['middlename'], $r['gender'], $r['dob'], $r['state'], $r['programme'],
                $r['award'], $r['class_of_degree'], $r['cgpa'], $r['senate_date'], $r['mobileno'], $r['email']));
        }
        fclose($out);
        exit;
    }

    public function settings()
    {
        $this->need('tx_graduation', 'can_edit');
        $lines = array_filter(array_map(function ($l) { return mb_substr(trim(strip_tags($l)), 0, 60); }, preg_split('/[\r\n|]+/', (string) $this->input->post('grad_clearance_units'))), 'strlen');
        $this->course_registration->save_setting('grad_clearance_units', implode('|', $lines));
        foreach (array('nr_signatory_name' => 120, 'nr_signatory_title' => 150, 'nr_signatory_unit' => 150) as $k => $max) {
            $this->course_registration->save_setting($k, $this->text($k, $max));
        }
        $this->course_registration->save_setting('nr_valid_years', (string) max(0, min(20, (int) $this->input->post('nr_valid_years'))));
        $this->done('tertiary/graduation', 'Graduation settings saved.');
    }
}
