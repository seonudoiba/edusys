<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Course Allocation: the courses taught in a semester (those in a curriculum for its number), by
 * department, with their lecturers (lead and assistants) and how many students registered; each
 * lecturer's load in units against the school's limit. Level advisers (a member of staff for a level, of
 * one programme or all) are chosen here too: they approve registrations first.
 */
class Allocation extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('Course_registration');
    }

    public function index()
    {
        $this->need('tx_allocation');
        $sem = $this->course_registration->current_semester();
        $id = (int) $this->input->get('semester');
        if ($id) {
            $sem = $this->db->select('s.*, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->where('s.id', $id)->get()->row_array() ?: $sem;
        }
        $dept = (int) $this->input->get('department');
        $courses = $alloc = $regs = $load = array();
        if ($sem) {
            $this->db->select('DISTINCT c.id, c.code, c.title, c.credit_units, c.department_id, d.name AS department', false)
                ->from('tx_courses c')->join('tx_programme_courses pc', 'pc.course_id = c.id')->join('tx_departments d', 'd.id = c.department_id', 'left')
                ->where('pc.semester_number', (int) $sem['number'])->where('c.active', 1);
            if ($dept) {
                $this->db->where('c.department_id', $dept);
            }
            $courses = $this->db->order_by('d.name')->order_by('c.code')->get()->result_array();
            foreach ($this->db->select('a.*, s.name, s.surname, s.employee_id')->from('tx_course_allocations a')->join('staff s', 's.id = a.staff_id')
                ->where('a.semester_id', (int) $sem['id'])->order_by('a.role')->get()->result_array() as $a) {
                $alloc[(int) $a['course_id']][] = $a;
            }
            foreach ($this->db->select('rc.course_id, COUNT(*) AS n')->from('tx_registration_courses rc')->join('tx_registrations r', 'r.id = rc.registration_id')
                ->where('r.semester_id', (int) $sem['id'])->where('r.status <>', 'draft')->where('rc.dropped_at IS NULL', null, false)
                ->group_by('rc.course_id')->get()->result_array() as $r) {
                $regs[(int) $r['course_id']] = (int) $r['n'];
            }
            // each lecturer's units this semester (all courses, not only the department shown)
            foreach ($this->db->select('a.staff_id, s.name, s.surname, SUM(c.credit_units) AS units, COUNT(*) AS courses', false)
                ->from('tx_course_allocations a')->join('tx_courses c', 'c.id = a.course_id')->join('staff s', 's.id = a.staff_id')
                ->where('a.semester_id', (int) $sem['id'])->group_by('a.staff_id')->order_by('units', 'desc')->get()->result_array() as $l) {
                $load[] = $l;
            }
        }
        $this->page('tertiary/allocation/index', array(
            'title' => 'Course Allocation',
            'sem' => $sem,
            'semesters' => $this->db->select('s.id, s.name, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->order_by('ss.session', 'desc')->order_by('s.number', 'desc')->get()->result_array(),
            'courses' => $courses,
            'alloc' => $alloc,
            'regs' => $regs,
            'load' => $load,
            'max_units' => (int) $this->course_registration->setting('lecturer_max_units'),
            'departments' => $this->department_options(),
            'department' => $dept,
            'staff' => $this->staff_options(),
            'can_edit' => $this->can('tx_allocation', 'can_add') || $this->can('tx_allocation', 'can_edit'),
            'can_delete' => $this->can('tx_allocation', 'can_delete'),
        ), 'tertiary/allocation');
    }

    public function add()
    {
        $this->need('tx_allocation', 'can_add');
        $sem = (int) $this->input->post('semester_id');
        $course = (int) $this->input->post('course_id');
        $staff = (int) $this->input->post('staff_id');
        $role = $this->input->post('role') === 'assistant' ? 'assistant' : 'lead';
        $back = 'tertiary/allocation?semester=' . $sem . ((int) $this->input->post('department') ? '&department=' . (int) $this->input->post('department') : '') . '#c' . $course;
        if (!$this->db->where('id', $sem)->count_all_results('tx_semesters') || !$this->db->where('id', $course)->count_all_results('tx_courses')
            || !$this->db->where('id', $staff)->count_all_results('staff')) {
            $this->done($back, 'Choose a course and a lecturer.', 'danger');
        }
        if ($this->db->where(array('semester_id' => $sem, 'course_id' => $course, 'staff_id' => $staff))->count_all_results('tx_course_allocations')) {
            $this->done($back, 'That lecturer already has this course.', 'warning');
        }
        $this->db->insert('tx_course_allocations', array('semester_id' => $sem, 'course_id' => $course, 'staff_id' => $staff, 'role' => $role, 'created_at' => date('Y-m-d H:i:s')));
        $max = (int) $this->course_registration->setting('lecturer_max_units');
        $units = (int) $this->db->select('SUM(c.credit_units) AS u', false)->from('tx_course_allocations a')->join('tx_courses c', 'c.id = a.course_id')
            ->where(array('a.semester_id' => $sem, 'a.staff_id' => $staff))->get()->row()->u;
        $over = $max && $units > $max;
        $this->done($back, 'Lecturer allocated.' . ($over ? ' Their load is now ' . $units . ' units, above the limit of ' . $max . '.' : ''), $over ? 'warning' : 'success');
    }

    public function remove($id = 0)
    {
        $this->need('tx_allocation', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $a = $this->db->where('id', (int) $id)->get('tx_course_allocations')->row_array();
        if ($a) {
            $this->db->where('id', (int) $id)->delete('tx_course_allocations');
        }
        $this->done('tertiary/allocation' . ($a ? '?semester=' . (int) $a['semester_id'] . '#c' . (int) $a['course_id'] : ''), 'Allocation removed.');
    }

    // ------------------------------------------------------------------ level advisers

    public function advisers()
    {
        $this->need('tx_allocation');
        $rows = $this->db->select('a.*, s.name, s.surname, s.employee_id, l.name AS level, p.name AS programme')->from('tx_advisers a')
            ->join('staff s', 's.id = a.staff_id')->join('tx_levels l', 'l.id = a.level_id', 'left')->join('tx_programmes p', 'p.id = a.programme_id', 'left')
            ->order_by('l.rank')->order_by('p.name')->get()->result_array();
        $this->page('tertiary/allocation/advisers', array(
            'title' => 'Level Advisers',
            'rows' => $rows,
            'levels' => $this->levels(),
            'programmes' => $this->db->select('id, name')->order_by('name')->get('tx_programmes')->result_array(),
            'staff' => $this->staff_options(),
            'can_edit' => $this->can('tx_allocation', 'can_add'),
            'can_delete' => $this->can('tx_allocation', 'can_delete'),
        ), 'tertiary/allocation');
    }

    public function add_adviser()
    {
        $this->need('tx_allocation', 'can_add');
        $level = (int) $this->input->post('level_id');
        $staff = (int) $this->input->post('staff_id');
        $prog = (int) $this->input->post('programme_id') ?: null;
        if (!$this->db->where('id', $level)->count_all_results('tx_levels') || !$this->db->where('id', $staff)->count_all_results('staff')) {
            $this->done('tertiary/allocation/advisers', 'Choose a level and a member of staff.', 'danger');
        }
        $this->db->insert('tx_advisers', array('level_id' => $level, 'staff_id' => $staff, 'programme_id' => $prog, 'created_at' => date('Y-m-d H:i:s')));
        $this->done('tertiary/allocation/advisers', 'Level adviser added. They see and approve the registrations of their students.');
    }

    public function remove_adviser($id = 0)
    {
        $this->need('tx_allocation', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $this->db->where('id', (int) $id)->delete('tx_advisers');
        $this->done('tertiary/allocation/advisers', 'Level adviser removed.');
    }
}
