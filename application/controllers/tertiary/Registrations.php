<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Course Registrations: a semester's registrations by programme, level and status. Admins (who may edit
 * Faculties & Courses) see all; a level adviser sees the levels they advise and an HOD their department.
 * Approve (adviser step, then HOD step) or return with a reason, one by one or "approve all that pass the
 * checks"; the students not registered yet; course forms to print; the registration settings.
 */
class Registrations extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('Course_registration', 'media_storage'));
    }

    /** All registrations, or only those of the levels this member of staff advises and the departments they head. */
    private function reach()
    {
        return $this->course_registration->staff_reach((int) $this->customlib->getStaffID(), $this->can('tx_structure', 'can_edit'));
    }

    /** Limits a query on registrations (r) joined to programmes (p) to the staff member's reach. */
    private function scope($reach)
    {
        if ($reach['all']) {
            return;
        }
        $or = array();
        foreach ($reach['advise'] as $a) {
            $or[] = '(r.level_id = ' . (int) $a[1] . ($a[0] ? ' AND r.programme_id = ' . (int) $a[0] : '') . ')';
        }
        if ($reach['heads']) {
            $or[] = 'p.department_id IN (' . implode(',', array_map('intval', $reach['heads'])) . ')';
        }
        $this->db->where($or ? '(' . implode(' OR ', $or) . ')' : '1 = 0', null, false);
    }

    private function semester()
    {
        $id = (int) $this->input->get('semester');
        $sem = $id ? $this->db->select('s.*, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->where('s.id', $id)->get()->row_array() : null;
        return $sem ?: $this->course_registration->current_semester();
    }

    public function index()
    {
        $this->need('tx_registration');
        $sem = $this->semester();
        $reach = $this->reach();
        $f = array('programme' => (int) $this->input->get('programme'), 'level' => (int) $this->input->get('level'), 'status' => (string) $this->input->get('status'));
        $rows = $counts = array();
        if ($sem) {
            $this->db->select("r.*, st.firstname, st.middlename, st.lastname, st.admission_no, p.name AS programme, p.department_id, l.name AS level", false)
                ->from('tx_registrations r')->join('students st', 'st.id = r.student_id')->join('tx_programmes p', 'p.id = r.programme_id', 'left')
                ->join('tx_levels l', 'l.id = r.level_id', 'left')->where('r.semester_id', (int) $sem['id']);
            $this->scope($reach);
            foreach (array('programme' => 'r.programme_id', 'level' => 'r.level_id') as $k => $col) {
                if ($f[$k]) {
                    $this->db->where($col, $f[$k]);
                }
            }
            $all = $this->db->order_by('p.name')->order_by('l.rank')->order_by('st.lastname')->get()->result_array();
            foreach ($all as $r) {
                $counts[$r['status']] = ($counts[$r['status']] ?? 0) + 1;
                if ($f['status'] === '' || $f['status'] === $r['status']) {
                    $r['may_act'] = $this->course_registration->may_act($reach, $r, (int) $r['department_id']);
                    $rows[] = $r;
                }
            }
        }
        $this->page('tertiary/registrations/index', array(
            'title' => 'Course Registrations',
            'sem' => $sem,
            'semesters' => $this->db->select('s.id, s.name, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->order_by('ss.session', 'desc')->order_by('s.number', 'desc')->get()->result_array(),
            'rows' => $rows,
            'counts' => $counts,
            'f' => $f,
            'reach' => $reach,
            'programmes' => $this->db->select('id, name')->order_by('name')->get('tx_programmes')->result_array(),
            'levels' => $this->levels(),
            'statuses' => Course_registration::STATUSES,
            'can_edit' => $this->can('tx_registration', 'can_edit'),
            'settings' => $this->course_registration->settings(),
            'window' => $sem ? $this->course_registration->window($sem) : null,
        ), 'tertiary/registrations');
    }

    public function view($id = 0)
    {
        $this->need('tx_registration');
        list($reg, $dept) = $this->load_reg($id);
        $form = $this->course_registration->form_data($reg);
        $rec = $this->course_registration->record((int) $reg['student_id']);
        $sem = $this->db->where('id', (int) $reg['semester_id'])->get('tx_semesters')->row_array();
        $check = $rec && $sem ? $this->course_registration->check($rec, $sem, array_map('intval', array_column($form['reg']['courses'], 'course_id'))) : array(array(), array(), 0);
        $dropped = $this->db->select('rc.*, c.code, c.title')->from('tx_registration_courses rc')->join('tx_courses c', 'c.id = rc.course_id')
            ->where('rc.registration_id', (int) $reg['id'])->where('rc.dropped_at IS NOT NULL', null, false)->order_by('rc.dropped_at')->get()->result_array();
        $this->page('tertiary/registrations/view', array(
            'title' => 'Course registration',
            'f' => $form,
            'check' => $check,
            'dropped' => $dropped,
            'may_act' => $this->can('tx_registration', 'can_edit') && $this->course_registration->may_act($this->reach(), $reg, $dept),
            'two_step' => $this->course_registration->setting('two_step_approval') === '1',
        ), 'tertiary/registrations');
    }

    public function approve($id = 0)
    {
        $this->need('tx_registration', 'can_edit');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        list($reg, $dept) = $this->load_reg($id);
        if (!$this->course_registration->may_act($this->reach(), $reg, $dept)) {
            $this->done('tertiary/registrations/view/' . (int) $id, 'This registration is not waiting for you.', 'warning');
        }
        $status = $this->course_registration->approve($reg, (int) $this->customlib->getStaffID());
        $this->done('tertiary/registrations?semester=' . (int) $reg['semester_id'], $status === 'approved' ? 'Registration approved.' : 'Approved by the level adviser: it now waits for the HOD.');
    }

    public function return_reg($id = 0)
    {
        $this->need('tx_registration', 'can_edit');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        list($reg, $dept) = $this->load_reg($id);
        $reason = $this->text('reason', 255);
        if ($reason === '') {
            $this->done('tertiary/registrations/view/' . (int) $id, 'Say what the student should change.', 'danger');
        }
        if (!$this->course_registration->may_act($this->reach(), $reg, $dept) && $reg['status'] !== 'approved') {
            $this->done('tertiary/registrations/view/' . (int) $id, 'This registration is not waiting for you.', 'warning');
        }
        $this->course_registration->return_it($reg, (int) $this->customlib->getStaffID(), $reason);
        $this->done('tertiary/registrations?semester=' . (int) $reg['semester_id'], 'Returned to the student with your reason.');
    }

    /** Approves (one step) every registration waiting for this member of staff that passes the checks. */
    public function approve_all()
    {
        $this->need('tx_registration', 'can_edit');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $sem = $this->db->where('id', (int) $this->input->post('semester_id'))->get('tx_semesters')->row_array();
        if (!$sem) {
            $this->done('tertiary/registrations', 'Choose a semester.', 'danger');
        }
        $reach = $this->reach();
        $this->db->select('r.*, p.department_id')->from('tx_registrations r')->join('tx_programmes p', 'p.id = r.programme_id', 'left')
            ->where('r.semester_id', (int) $sem['id'])->where_in('r.status', array('submitted', 'adviser_approved'));
        $this->scope($reach);
        $done = $skipped = 0;
        foreach ($this->db->get()->result_array() as $reg) {
            if (!$this->course_registration->may_act($reach, $reg, (int) $reg['department_id'])) {
                continue;
            }
            $rec = $this->course_registration->record((int) $reg['student_id']);
            $ids = array_map('intval', array_column($this->course_registration->courses((int) $reg['id']), 'course_id'));
            if (!$rec || $this->course_registration->check($rec, $sem, $ids)[0]) {
                $skipped++;
                continue;
            }
            $this->course_registration->approve($reg, (int) $this->customlib->getStaffID());
            $done++;
        }
        $this->done('tertiary/registrations?semester=' . (int) $sem['id'], $done . ' approved.' . ($skipped ? ' ' . $skipped . ' left for you to look at (they don\'t pass the checks).' : ''), $skipped ? 'warning' : 'success');
    }

    /** Students in programmes (within reach) with no submitted registration this semester. */
    public function unregistered()
    {
        $this->need('tx_registration');
        $sem = $this->semester();
        $reach = $this->reach();
        $rows = array();
        if ($sem) {
            $this->db->select('sp.student_id, sp.programme_id, sp.current_level_id AS level_id, st.firstname, st.middlename, st.lastname, st.admission_no, st.mobileno, p.name AS programme, l.name AS level, r.status')
                ->from('tx_student_programmes sp')->join('students st', 'st.id = sp.student_id')->join('tx_programmes p', 'p.id = sp.programme_id', 'left')
                ->join('tx_levels l', 'l.id = sp.current_level_id', 'left')
                ->join('tx_registrations r', 'r.student_id = sp.student_id AND r.semester_id = ' . (int) $sem['id'], 'left')
                ->where('sp.status', 'active')->group_start()->where('r.id IS NULL', null, false)->or_where('r.status', 'draft')->group_end();
            if (!$reach['all']) {
                $or = array();
                foreach ($reach['advise'] as $a) {
                    $or[] = '(sp.current_level_id = ' . (int) $a[1] . ($a[0] ? ' AND sp.programme_id = ' . (int) $a[0] : '') . ')';
                }
                if ($reach['heads']) {
                    $or[] = 'p.department_id IN (' . implode(',', array_map('intval', $reach['heads'])) . ')';
                }
                $this->db->where($or ? '(' . implode(' OR ', $or) . ')' : '1 = 0', null, false);
            }
            $rows = $this->db->order_by('p.name')->order_by('l.rank')->order_by('st.lastname')->get()->result_array();
        }
        $this->page('tertiary/registrations/unregistered', array('title' => 'Not registered', 'sem' => $sem, 'rows' => $rows), 'tertiary/registrations');
    }

    /** Course forms to print: one (id) or every approved registration shown by the filters. */
    public function forms($id = 0)
    {
        $this->need('tx_registration');
        $regs = array();
        if ((int) $id) {
            list($reg) = $this->load_reg($id);
            $regs[] = $this->course_registration->form_data($reg);
        } else {
            $sem = $this->semester();
            if ($sem) {
                $this->db->select('r.*')->from('tx_registrations r')->join('tx_programmes p', 'p.id = r.programme_id', 'left')
                    ->where('r.semester_id', (int) $sem['id'])->where('r.status', 'approved');
                $this->scope($this->reach());
                foreach (array('programme' => 'r.programme_id', 'level' => 'r.level_id') as $k => $col) {
                    if ((int) $this->input->get($k)) {
                        $this->db->where($col, (int) $this->input->get($k));
                    }
                }
                foreach ($this->db->limit(500)->get()->result_array() as $reg) {
                    $regs[] = $this->course_registration->form_data($reg);
                }
            }
        }
        if (!$regs) {
            $this->done('tertiary/registrations', 'No approved registrations to print.', 'warning');
        }
        $this->load->view('tertiary/course_form', array('regs' => $regs));
    }

    public function settings()
    {
        $this->need('tx_structure', 'can_edit'); // the school's admins
        foreach (Course_registration::REGISTRATION_SETTINGS as $name) {
            $v = $this->input->post($name);
            $this->course_registration->save_setting($name, $name === 'lecturer_max_units' ? max(0, (int) $v) : ($v ? '1' : '0'));
        }
        $this->done('tertiary/registrations', 'Registration settings saved.');
    }

    /** The registration and its programme's department; not found outside the staff member's reach. */
    private function load_reg($id)
    {
        $reg = $this->db->select('r.*, p.department_id')->from('tx_registrations r')->join('tx_programmes p', 'p.id = r.programme_id', 'left')->where('r.id', (int) $id)->get()->row_array();
        if (!$reg) {
            show_404();
        }
        $reach = $this->reach();
        if (!$reach['all']) {
            $mine = in_array((int) $reg['department_id'], $reach['heads'], true);
            foreach ($reach['advise'] as $a) {
                $mine = $mine || ($a[1] === (int) $reg['level_id'] && ($a[0] === null || $a[0] === (int) $reg['programme_id']));
            }
            if (!$mine) {
                show_404();
            }
        }
        return array($reg, (int) $reg['department_id']);
    }
}
