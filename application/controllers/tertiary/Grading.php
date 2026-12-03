<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Grading Scales: score bands (letter, grade point, pass), the CGPA below which a student is on probation,
 * and the classes of degree. One is the school's default; a programme can use another (Programmes > Edit).
 * A change applies to scores entered from then on: published results keep the grades they were given.
 */
class Grading extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('Tx_grading');
    }

    public function index()
    {
        $this->need('tx_grading');
        $scales = array();
        foreach ($this->db->order_by('is_default', 'desc')->order_by('name')->get('tx_grading_scales')->result_array() as $s) {
            $scales[] = $this->tx_grading->scale((int) $s['id']);
        }
        $this->page('tertiary/grading/index', array(
            'title' => 'Grading Scales',
            'scales' => $scales,
            'edit' => (int) $this->input->get('edit'),
            'can_edit' => $this->can('tx_grading', 'can_edit'),
            'can_add' => $this->can('tx_grading', 'can_add'),
            'in_use' => array_column($this->db->select('grading_scale_id, COUNT(*) AS n')->where('grading_scale_id IS NOT NULL', null, false)->group_by('grading_scale_id')->get('tx_programmes')->result_array(), 'n', 'grading_scale_id'),
        ), 'tertiary/grading');
    }

    public function save($id = 0)
    {
        $id = (int) $id;
        $this->need('tx_grading', $id ? 'can_edit' : 'can_add');
        $name = $this->text('name', 80);
        $bands = array();
        foreach ((array) $this->input->post('band') as $b) {
            $letter = strtoupper(mb_substr(trim(strip_tags((string) ($b['letter'] ?? ''))), 0, 4));
            if ($letter === '' || !is_numeric($b['min'] ?? '') || !is_numeric($b['max'] ?? '') || !is_numeric($b['point'] ?? '')) {
                continue;
            }
            $bands[] = array('min_score' => max(0, min(100, (float) $b['min'])), 'max_score' => max(0, min(100, (float) $b['max'])), 'letter' => $letter,
                'point' => max(0, min(10, (float) $b['point'])), 'passed' => empty($b['passed']) ? 0 : 1);
        }
        $classes = array();
        foreach ((array) $this->input->post('class') as $c) {
            $cn = mb_substr(trim(strip_tags((string) ($c['name'] ?? ''))), 0, 60);
            if ($cn === '' || !is_numeric($c['min'] ?? '') || !is_numeric($c['max'] ?? '')) {
                continue;
            }
            $classes[] = array('min_cgpa' => (float) $c['min'], 'max_cgpa' => (float) $c['max'], 'name' => $cn);
        }
        $back = 'tertiary/grading' . ($id ? '?edit=' . $id : '');
        if ($name === '' || count($bands) < 2) {
            $this->done($back, 'A scale needs a name and at least two grade bands (e.g. A and F).', 'danger');
        }
        foreach ($bands as $b) {
            if ($b['min_score'] > $b['max_score']) {
                $this->done($back, 'Grade ' . $b['letter'] . ': the lowest score is above the highest.', 'danger');
            }
        }
        $row = array('name' => $name, 'max_point' => max(1, min(10, (float) $this->input->post('max_point'))), 'probation_cgpa' => max(0, (float) $this->input->post('probation_cgpa')));
        if ($id) {
            $this->db->where('id', $id)->update('tx_grading_scales', $row);
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $row['is_default'] = $this->db->count_all_results('tx_grading_scales') ? 0 : 1;
            $this->db->insert('tx_grading_scales', $row);
            $id = (int) $this->db->insert_id();
        }
        $this->db->where('scale_id', $id)->delete('tx_grade_bands');
        $this->db->where('scale_id', $id)->delete('tx_class_bands');
        $now = date('Y-m-d H:i:s');
        foreach ($bands as $b) {
            $this->db->insert('tx_grade_bands', $b + array('scale_id' => $id, 'created_at' => $now));
        }
        foreach ($classes as $c) {
            $this->db->insert('tx_class_bands', $c + array('scale_id' => $id, 'created_at' => $now));
        }
        $this->done('tertiary/grading', 'Scale saved: ' . $name . '. It applies to scores entered from now on; published results keep their grades.');
    }

    public function make_default($id = 0)
    {
        $this->need('tx_grading', 'can_edit');
        if ($this->input->method() !== 'post' || !$this->db->where('id', (int) $id)->count_all_results('tx_grading_scales')) {
            show_404();
        }
        $this->db->where('is_default', 1)->update('tx_grading_scales', array('is_default' => 0));
        $this->db->where('id', (int) $id)->update('tx_grading_scales', array('is_default' => 1));
        $this->done('tertiary/grading', 'Default scale changed: programmes without their own scale use it.');
    }
}
