<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Freshers Registration & Clearance (tertiary/Onboarding): medical screening, registry document
 * verification, bursary, faculty, department, library, ICT/ID card, student affairs, and any custom
 * registration units a school configures for newly admitted students.
 */
class Onboarding extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('Tx_onboarding');
    }

    private function session_id()
    {
        return (int) $this->input->get_post('session') ?: (int) $this->setting_model->getCurrentSession();
    }

    public function index()
    {
        $this->need('tx_onboarding');
        $session = $this->session_id();
        $f = array(
            'session' => $session,
            'programme' => (int) $this->input->get('programme'),
            'unit' => (int) $this->input->get('unit'),
            'status' => (string) $this->input->get('status'),
            'q' => trim((string) $this->input->get('q')),
        );
        $units = $this->tx_onboarding->units(true);
        $rows = $this->tx_onboarding->freshers($f);
        $this->page('tertiary/onboarding/index', array(
            'title' => 'Freshers Registration',
            'f' => $f,
            'units' => $units,
            'rows' => $rows,
            'statuses' => Tx_onboarding::STATUSES,
            'programmes' => $this->db->select('id, name, code')->order_by('name')->get('tx_programmes')->result_array(),
            'sessions' => $this->db->select('id, session')->order_by('session', 'desc')->get('sessions')->result_array(),
            'can_add' => $this->can('tx_onboarding', 'can_add'),
            'can_edit' => $this->can('tx_onboarding', 'can_edit'),
        ), 'tertiary/onboarding');
    }

    public function view($student_id = 0)
    {
        $this->need('tx_onboarding');
        $student = $this->tx_onboarding->student_info((int) $student_id);
        if (!$student) {
            show_404();
        }
        $units = $this->tx_onboarding->units(true);
        $records = $this->tx_onboarding->student_records((int) $student['id']);
        $this->page('tertiary/onboarding/view', array(
            'title' => 'Freshers Registration',
            'student' => $student,
            'units' => $units,
            'records' => $records,
            'summary' => Tx_onboarding::summary($units, $records),
            'statuses' => Tx_onboarding::STATUSES,
            'can_edit' => $this->can('tx_onboarding', 'can_edit'),
        ), 'tertiary/onboarding');
    }

    public function review($student_id = 0)
    {
        $this->need('tx_onboarding', 'can_edit');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $student = $this->tx_onboarding->student_info((int) $student_id);
        if (!$student) {
            show_404();
        }
        $back = 'tertiary/onboarding/view/' . (int) $student['id'];
        $staffId = (int) $this->customlib->getStaffID();
        $mode = (string) $this->input->post('mode');

        if ($mode === 'bulk_clear') {
            $unitIds = array_map('intval', (array) $this->input->post('unit_ids'));
            if (!$unitIds) {
                $this->done($back, 'Tick at least one unit to clear.', 'warning');
            }
            $units = array();
            foreach ($this->tx_onboarding->units(true) as $u) {
                $units[(int) $u['id']] = $u;
            }
            $n = 0;
            foreach ($unitIds as $uid) {
                if (isset($units[$uid])) {
                    $this->tx_onboarding->review_unit((int) $student['id'], $units[$uid], 'cleared', $staffId);
                    $n++;
                }
            }
            $this->done($back, $n . ' unit' . ($n === 1 ? '' : 's') . ' cleared.');
        }

        $unitId = (int) $this->input->post('unit_id');
        $unit = $this->db->where('id', $unitId)->get('tx_onboarding_units')->row_array();
        if (!$unit) {
            $this->done($back, 'Unknown registration unit.', 'danger');
        }
        $decision = (string) $this->input->post('decision');
        $error = $this->tx_onboarding->review_unit(
            (int) $student['id'],
            $unit,
            $decision,
            $staffId,
            (string) $this->input->post('staff_ref'),
            (string) $this->input->post('staff_note')
        );
        if ($error) {
            $this->done($back, $error, 'danger');
        }
        $labels = array('cleared' => 'Cleared', 'returned' => 'Returned for correction', 'pending' => 'Reset to pending');
        $this->done($back, $unit['name'] . ': ' . ($labels[$decision] ?? 'Saved') . '.');
    }

    /** Adds an active student by matric number into the current session's onboarding list. */
    // public function add_student()
    // {
    //     $this->need('tx_onboarding', 'can_add');
    //     if ($this->input->method() !== 'post') {
    //         show_404();
    //     }
    //     $session = $this->session_id();
    //     $matric = trim((string) $this->input->post('admission_no'));
    //     $student = $matric !== '' ? $this->db->select('id')->where('admission_no', $matric)->get('students')->row_array() : null;
    //     if (!$student) {
    //         $this->done('tertiary/onboarding?session=' . $session, 'No student found with that ' . strtolower(Institution::term('matric_no')) . '.', 'danger');
    //     }
    //     $sid = (int) $student['id'];
    //     $units = $this->tx_onboarding->units(true);
    //     if ($units && !$this->db->where('student_id', $sid)->count_all_results('tx_onboarding_records')) {
    //         $now = date('Y-m-d H:i:s');
    //         $this->db->insert('tx_onboarding_records', array(
    //             'student_id' => $sid,
    //             'session_id' => $session,
    //             'unit_id' => (int) $units[0]['id'],
    //             'status' => 'pending',
    //             'form_data' => '{}',
    //             'created_at' => $now,
    //             'updated_at' => $now,
    //         ));
    //     }
    //     $this->done('tertiary/onboarding/view/' . $sid, 'Student opened for freshers registration.');
    // }


    /** Opens onboarding for a single student, or in bulk for a whole faculty, department,
 *  programme, level, or the whole school's new intakes. */
public function add_student()
{
    $this->need('tx_onboarding', 'can_add');
    if ($this->input->method() !== 'post') {
        show_404();
    }

    $session = $this->session_id();
    $scope   = (string) $this->input->post('scope'); // school | faculty | department | programme | level | individual
    $value   = trim((string) $this->input->post('value'));
    $back    = 'tertiary/onboarding?session=' . $session;

    // Resolve the scope to a set of student ids
    $student_ids = $this->resolve_scope_students($session, $scope, $value);
    if ($student_ids === null) {
        $this->done($back, 'Unknown scope.', 'danger');
    }
    if (!$student_ids) {
        $this->done($back, 'No students matched that scope for this session.', 'warning');
    }

    // Open onboarding for each (idempotent: skip if they already have any record)
    $opened  = 0;
    $already = 0;
    $units   = $this->tx_onboarding->units(true);
    if (!$units) {
        $this->done($back, 'Configure at least one active registration unit first.', 'warning');
    }
    $first_unit_id = (int) $units[0]['id'];
    $now = date('Y-m-d H:i:s');

    foreach ($student_ids as $sid) {
        $has_any = $this->db->where(array('student_id' => (int) $sid, 'session_id' => $session))
                            ->count_all_results('tx_onboarding_records');
        if ($has_any) {
            $already++;
            continue;
        }
        // Create a pending record for every active unit, so the review UI has one row per unit.
        foreach ($units as $u) {
            $this->db->insert('tx_onboarding_records', array(
                'student_id' => (int) $sid,
                'session_id' => $session,
                'unit_id'    => (int) $u['id'],
                'status'     => 'pending',
                'form_data'  => '{}',
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }
        $opened++;
    }

    $msg = $opened . ' student' . ($opened === 1 ? '' : 's') . ' opened for onboarding';
    if ($already) {
        $msg .= ', ' . $already . ' already open';
    }
    $this->done($back, $msg . '.');
}

/**
 * Resolve the scope to a list of student ids.
 * Returns null on unknown scope, [] on no matches.
 * @return int[]|null
 */
private function resolve_scope_students($session, $scope, $value)
{
    // Only current/first-year students are "new" for onboarding. Adjust the WHERE if the school
    // wants to include more (e.g. all active students this session).
    $this->db->select('sp.student_id')
        ->from('tx_student_programmes sp')
        ->join('tx_programmes p', 'p.id = sp.programme_id', 'left')
        ->join('tx_departments d', 'd.id = p.department_id', 'left')
        ->join('tx_faculties f', 'f.id = d.faculty_id', 'left')
        ->where('sp.entry_session_id', (int) $session)
        ->where('sp.status', 'active');

    switch ($scope) {
        case 'individual':
            if ($value === '') { return array(); }
            $row = $this->db->select('id')->where('admission_no', $value)->get('students')->row_array();
            return $row ? array((int) $row['id']) : array();
        case 'faculty':
            if ((int) $value <= 0) { return array(); }
            $this->db->where('f.id', (int) $value);
            break;
        case 'department':
            if ((int) $value <= 0) { return array(); }
            $this->db->where('d.id', (int) $value);
            break;
        case 'programme':
            if ((int) $value <= 0) { return array(); }
            $this->db->where('p.id', (int) $value);
            break;
        case 'level':
            if ((int) $value <= 0) { return array(); }
            $this->db->where('sp.current_level_id', (int) $value);
            break;
        case 'school':
            // all active students in the session
            break;
        default:
            return null;
    }

    return array_map('intval', array_column($this->db->get()->result_array(), 'student_id'));
}

    public function download($record_id = 0)
    {
        $this->need('tx_onboarding');
        $rec = $this->db->where('id', (int) $record_id)->get('tx_onboarding_records')->row_array();
        if (!$rec || empty($rec['attachment'])) {
            show_404();
        }
        $this->load->library('media_storage');
        $this->media_storage->filedownload($rec['attachment'], Tx_onboarding::upload_dir());
    }

    /** Printable Freshers' Clearance Certificate / Slip. */
    public function slip($student_id = 0)
    {
        $this->need('tx_onboarding');
        $d = $this->tx_onboarding->document_data((int) $student_id);
        if (!$d) {
            show_404();
        }
        $this->load->view('tertiary/onboarding/slip', $d);
    }

    /** Manage registration units (Medicals, Registry, Bursary, Faculty, Department, Library, etc.). */
    public function units()
    {
        $this->need('tx_onboarding');
        $units = $this->tx_onboarding->units(false);
        $used = array();
        if ($units && $this->db->table_exists('tx_onboarding_records')) {
            foreach ($this->db->select('unit_id, COUNT(*) AS n')->group_by('unit_id')->get('tx_onboarding_records')->result_array() as $r) {
                $used[(int) $r['unit_id']] = (int) $r['n'];
            }
        }
        $this->page('tertiary/onboarding/units', array(
            'title' => 'Registration Units',
            'units' => $units,
            'used' => $used,
            'kinds' => Tx_onboarding::KINDS,
            'can_add' => $this->can('tx_onboarding', 'can_add'),
            'can_edit' => $this->can('tx_onboarding', 'can_edit'),
            'can_delete' => $this->can('tx_onboarding', 'can_delete'),
        ), 'tertiary/onboarding');
    }

    public function save_unit()
    {
        $id = (int) $this->input->post('id');
        $this->need('tx_onboarding', $id ? 'can_edit' : 'can_add');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $name = $this->text('name', 100);
        if ($name === '') {
            $this->done('tertiary/onboarding/units', 'Give the registration unit a name.', 'danger');
        }
        $kind = isset(Tx_onboarding::KINDS[$this->input->post('kind')]) ? (string) $this->input->post('kind') : 'general';
        $code = strtolower(preg_replace('/[^a-z0-9_]+/', '_', strtolower($this->text('code', 30) ?: $name)));
        $code = trim($code, '_') ?: 'unit';
        $row = array(
            'name' => $name,
            'code' => substr($code, 0, 30),
            'kind' => $kind,
            'description' => $this->text('description', 255),
            'requires_upload' => $this->input->post('requires_upload') ? 1 : 0,
            'sort' => max(0, min(9999, (int) $this->input->post('sort'))),
            'active' => $this->input->post('active') ? 1 : 0,
        );
        if ($id) {
            if (!$this->db->where('id', $id)->count_all_results('tx_onboarding_units')) {
                show_404();
            }
            $this->db->where('id', $id)->update('tx_onboarding_units', $row);
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('tx_onboarding_units', $row);
        }
        $this->done('tertiary/onboarding/units', 'Registration unit saved: ' . $name . '.');
    }

    public function delete_unit($id = 0)
    {
        $this->need('tx_onboarding', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $id = (int) $id;
        if ($this->db->where('unit_id', $id)->count_all_results('tx_onboarding_records')) {
            $this->done('tertiary/onboarding/units', 'Students have submissions in this unit, so it cannot be deleted. Untick Active instead.', 'warning');
        }
        $this->db->where('id', $id)->delete('tx_onboarding_units');
        $this->done('tertiary/onboarding/units', 'Registration unit deleted.');
    }
}
