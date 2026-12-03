<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Faculties & Departments (a polytechnic's Schools & Departments): the faculties with their departments,
 * the Dean and HOD from the staff list. A faculty or department is deleted only while it is empty.
 */
class Structure extends Tx_Controller
{
    public function index()
    {
        $this->need('tx_structure');
        $faculties = $this->db->order_by('sort')->order_by('name')->get('tx_faculties')->result_array();
        $departments = array();
        foreach ($this->db->order_by('sort')->order_by('name')->get('tx_departments')->result_array() as $d) {
            $departments[(int) $d['faculty_id']][] = $d;
        }
        $counts = array();
        foreach ($this->db->select('department_id, COUNT(*) AS n')->group_by('department_id')->get('tx_programmes')->result_array() as $r) {
            $counts[(int) $r['department_id']] = (int) $r['n'];
        }
        $this->page('tertiary/structure/index', array(
            'title' => Institution::term('faculties') . ' & Departments',
            'faculties' => $faculties,
            'departments' => $departments,
            'programme_counts' => $counts,
            'staff' => $this->staff_options(),
            'can_add' => $this->can('tx_structure', 'can_add'),
            'can_edit' => $this->can('tx_structure', 'can_edit'),
            'can_delete' => $this->can('tx_structure', 'can_delete'),
        ), 'tertiary/structure');
    }

    public function save_faculty()
    {
        $id = (int) $this->input->post('id');
        $this->need('tx_structure', $id ? 'can_edit' : 'can_add');
        $name = $this->text('name');
        if ($name === '') {
            $this->done('tertiary/structure', 'Give the ' . strtolower(Institution::term('faculty')) . ' a name.', 'danger');
        }
        $row = array('name' => $name, 'code' => strtoupper($this->text('code', 20)), 'dean_staff_id' => (int) $this->input->post('dean_staff_id') ?: null,
            'sort' => (int) $this->input->post('sort'));
        if ($id) {
            $this->db->where('id', $id)->update('tx_faculties', $row);
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('tx_faculties', $row);
        }
        $this->done('tertiary/structure', Institution::term('faculty') . ' saved: ' . $name . '.');
    }

    public function save_department()
    {
        $id = (int) $this->input->post('id');
        $this->need('tx_structure', $id ? 'can_edit' : 'can_add');
        $name = $this->text('name');
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $this->text('code', 20)));
        $faculty = (int) $this->input->post('faculty_id');
        if ($name === '' || $code === '' || !$this->db->where('id', $faculty)->count_all_results('tx_faculties')) {
            $this->done('tertiary/structure', 'A department needs a ' . strtolower(Institution::term('faculty')) . ', a name and a code (e.g. CSC).', 'danger');
        }
        $this->db->where('code', $code);
        if ($id) {
            $this->db->where('id <>', $id);
        }
        if ($this->db->count_all_results('tx_departments')) {
            $this->done('tertiary/structure', 'Another department already has the code ' . $code . '.', 'danger');
        }
        $row = array('faculty_id' => $faculty, 'name' => $name, 'code' => $code, 'hod_staff_id' => (int) $this->input->post('hod_staff_id') ?: null,
            'sort' => (int) $this->input->post('sort'));
        if ($id) {
            $this->db->where('id', $id)->update('tx_departments', $row);
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('tx_departments', $row);
        }
        $this->done('tertiary/structure', 'Department saved: ' . $name . ' (' . $code . ').');
    }

    public function delete_faculty($id = 0)
    {
        $this->need('tx_structure', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        if ($this->db->where('faculty_id', (int) $id)->count_all_results('tx_departments')) {
            $this->done('tertiary/structure', 'Move or delete its departments first.', 'warning');
        }
        $this->db->where('id', (int) $id)->delete('tx_faculties');
        $this->done('tertiary/structure', Institution::term('faculty') . ' deleted.');
    }

    public function delete_department($id = 0)
    {
        $this->need('tx_structure', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $id = (int) $id;
        if ($this->db->where('department_id', $id)->count_all_results('tx_programmes') || $this->db->where('department_id', $id)->count_all_results('tx_courses')) {
            $this->done('tertiary/structure', 'This department has programmes or courses: move or delete them first.', 'warning');
        }
        $this->db->where('id', $id)->delete('tx_departments');
        $this->done('tertiary/structure', 'Department deleted.');
    }
}
