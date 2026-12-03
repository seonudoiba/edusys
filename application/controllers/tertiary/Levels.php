<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Levels (100 Level… / ND I, ND II, HND I, HND II / NCE I–III): their names and order. Each level is
 * mirrored as a class of the same name (Institution::sync_level). A level is deleted only while no
 * programme starts at it, no course is set at it and no student is in its class.
 */
class Levels extends Tx_Controller
{
    public function index()
    {
        $this->need('tx_structure');
        $levels = $this->levels();
        $students = array();
        foreach ($this->db->select('current_level_id, COUNT(*) AS n')->where('status', 'active')->group_by('current_level_id')->get('tx_student_programmes')->result_array() as $r) {
            $students[(int) $r['current_level_id']] = (int) $r['n'];
        }
        $this->page('tertiary/levels/index', array(
            'title' => 'Levels',
            'levels' => $levels,
            'students' => $students,
            'can_add' => $this->can('tx_structure', 'can_add'),
            'can_edit' => $this->can('tx_structure', 'can_edit'),
            'can_delete' => $this->can('tx_structure', 'can_delete'),
        ), 'tertiary/levels');
    }

    public function save()
    {
        $id = (int) $this->input->post('id');
        $this->need('tx_structure', $id ? 'can_edit' : 'can_add');
        $name = $this->text('name', 40);
        $rank = max(1, min(20, (int) $this->input->post('rank')));
        if ($name === '') {
            $this->done('tertiary/levels', 'Give the level a name, e.g. 500 Level.', 'danger');
        }
        $this->db->where('rank', $rank);
        if ($id) {
            $this->db->where('id <>', $id);
        }
        if ($this->db->count_all_results('tx_levels')) {
            $this->done('tertiary/levels', 'Another level is already number ' . $rank . ' in the order.', 'danger');
        }
        if ($id) {
            $this->db->where('id', $id)->update('tx_levels', array('name' => $name, 'rank' => $rank));
        } else {
            $this->db->insert('tx_levels', array('name' => $name, 'rank' => $rank, 'created_at' => date('Y-m-d H:i:s')));
            $id = (int) $this->db->insert_id();
        }
        $this->institution->sync_level($id);
        $this->done('tertiary/levels', 'Level saved: ' . $name . '.');
    }

    public function delete($id = 0)
    {
        $this->need('tx_structure', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $id = (int) $id;
        $level = $this->db->where('id', $id)->get('tx_levels')->row_array();
        if (!$level) {
            $this->done('tertiary/levels', 'That level is not there any more.', 'warning');
        }
        $used = $this->db->where('first_level_id', $id)->count_all_results('tx_programmes')
            + $this->db->where('level_id', $id)->count_all_results('tx_courses')
            + $this->db->where('level_id', $id)->count_all_results('tx_programme_courses')
            + $this->db->where('current_level_id', $id)->count_all_results('tx_student_programmes')
            + ($level['class_id'] ? $this->db->where('class_id', (int) $level['class_id'])->count_all_results('student_session') : 0);
        if ($used) {
            $this->done('tertiary/levels', 'This level is in use (programmes, courses or students), so it stays.', 'warning');
        }
        if ($level['class_id']) {
            $this->db->where('class_id', (int) $level['class_id'])->delete('class_sections');
            $this->db->where('id', (int) $level['class_id'])->delete('classes');
        }
        $this->db->where('id', $id)->delete('tx_levels');
        $this->done('tertiary/levels', 'Level deleted.');
    }
}
