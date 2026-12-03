<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Curriculum: a programme's courses by level and semester (CSC101 core in 100 Level first semester;
 * GNS101 shared by many programmes), with the units per semester and the minimum and maximum units a
 * student may register. Each curriculum version is kept: students stay on the version they entered under.
 */
class Curriculum extends Tx_Controller
{
    public function index()
    {
        $this->need('tx_courses');
        $programmes = $this->db->select('p.id, p.name, p.code, p.curriculum_version, d.code AS dept')->from('tx_programmes p')
            ->join('tx_departments d', 'd.id = p.department_id', 'left')->order_by('p.name')->get()->result_array();
        $pid = (int) $this->input->get('programme') ?: ($programmes ? (int) $programmes[0]['id'] : 0);
        $p = $pid ? $this->db->where('id', $pid)->get('tx_programmes')->row_array() : null;
        $data = array('title' => 'Curriculum', 'programmes' => $programmes, 'p' => $p, 'can_edit' => $this->can('tx_courses', 'can_edit'));
        if ($p) {
            $versions = array_column($this->db->distinct()->select('curriculum_version')->where('programme_id', $pid)->get('tx_programme_courses')->result_array(), 'curriculum_version');
            $versions = array_values(array_unique(array_merge(array((string) $p['curriculum_version']), $versions)));
            $version = $this->input->get('version') !== null && in_array((string) $this->input->get('version'), $versions, true) ? (string) $this->input->get('version') : (string) $p['curriculum_version'];
            $rows = $this->db->select('pc.id, pc.level_id, pc.semester_number, pc.kind, c.id AS course_id, c.code, c.title, c.credit_units')
                ->from('tx_programme_courses pc')->join('tx_courses c', 'c.id = pc.course_id')
                ->where(array('pc.programme_id' => $pid, 'pc.curriculum_version' => $version))->order_by('c.code')->get()->result_array();
            $grid = array();
            foreach ($rows as $r) {
                $grid[(int) $r['level_id']][(int) $r['semester_number']][] = $r;
            }
            $limits = array();
            foreach ($this->db->where('programme_id', $pid)->get('tx_credit_limits')->result_array() as $l) {
                $limits[(int) $l['level_id']][(int) $l['semester_number']] = $l;
            }
            $data += array(
                'levels' => $this->institution->programme_levels($p),
                'grid' => $grid,
                'limits' => $limits,
                'versions' => $versions,
                'version' => $version,
                'courses' => $this->db->select('id, code, title, credit_units, level_id, semester_number, kind')->where('active', 1)->order_by('code')->get('tx_courses')->result_array(),
                'kinds' => Courses_kinds::get(),
            );
        }
        $this->page('tertiary/curriculum/index', $data, 'tertiary/curriculum');
    }

    /** Puts courses into a level and semester of the programme's curriculum (version). */
    public function add()
    {
        $this->need('tx_courses', 'can_edit');
        $pid = (int) $this->input->post('programme_id');
        $level = (int) $this->input->post('level_id');
        $sem = max(1, min(3, (int) $this->input->post('semester_number')));
        $version = mb_substr(trim((string) $this->input->post('version')), 0, 20);
        $kind = isset(Courses_kinds::get()[$this->input->post('kind')]) ? $this->input->post('kind') : 'core';
        $back = 'tertiary/curriculum?programme=' . $pid . '&version=' . rawurlencode($version);
        if (!$this->db->where('id', $pid)->count_all_results('tx_programmes') || !$this->db->where('id', $level)->count_all_results('tx_levels')) {
            $this->done('tertiary/curriculum', 'Choose a programme and a level.', 'danger');
        }
        $added = 0;
        foreach (array_unique(array_map('intval', (array) $this->input->post('course_ids'))) as $cid) {
            if (!$cid || !$this->db->where('id', $cid)->count_all_results('tx_courses')) {
                continue;
            }
            $have = $this->db->where(array('programme_id' => $pid, 'curriculum_version' => $version, 'course_id' => $cid))->get('tx_programme_courses')->row_array();
            if ($have) {
                $this->db->where('id', (int) $have['id'])->update('tx_programme_courses', array('level_id' => $level, 'semester_number' => $sem, 'kind' => $kind));
            } else {
                $this->db->insert('tx_programme_courses', array('programme_id' => $pid, 'course_id' => $cid, 'level_id' => $level, 'semester_number' => $sem,
                    'kind' => $kind, 'curriculum_version' => $version, 'created_at' => date('Y-m-d H:i:s')));
            }
            $added++;
        }
        $this->done($back, $added ? $added . ' course' . ($added === 1 ? '' : 's') . ' put in the curriculum.' : 'Choose at least one course.', $added ? 'success' : 'warning');
    }

    public function remove($id = 0)
    {
        $this->need('tx_courses', 'can_edit');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $row = $this->db->where('id', (int) $id)->get('tx_programme_courses')->row_array();
        if ($row) {
            $this->db->where('id', (int) $id)->delete('tx_programme_courses');
        }
        $this->done('tertiary/curriculum?programme=' . ($row ? (int) $row['programme_id'] . '&version=' . rawurlencode($row['curriculum_version']) : ''), 'Course taken out of the curriculum.');
    }

    /** Minimum and maximum units a student may register in a level and semester of the programme. */
    public function limits()
    {
        $this->need('tx_courses', 'can_edit');
        $pid = (int) $this->input->post('programme_id');
        $level = (int) $this->input->post('level_id');
        $sem = max(1, min(3, (int) $this->input->post('semester_number')));
        $min = max(0, (int) $this->input->post('min_units'));
        $max = max(0, (int) $this->input->post('max_units'));
        $back = 'tertiary/curriculum?programme=' . $pid . '&version=' . rawurlencode((string) $this->input->post('version'));
        if ($max && $min > $max) {
            $this->done($back, 'The minimum can\'t be more than the maximum.', 'danger');
        }
        $have = $this->db->where(array('programme_id' => $pid, 'level_id' => $level, 'semester_number' => $sem))->get('tx_credit_limits')->row_array();
        if ($have) {
            $this->db->where('id', (int) $have['id'])->update('tx_credit_limits', array('min_units' => $min, 'max_units' => $max));
        } else {
            $this->db->insert('tx_credit_limits', array('programme_id' => $pid, 'level_id' => $level, 'semester_number' => $sem, 'min_units' => $min, 'max_units' => $max, 'created_at' => date('Y-m-d H:i:s')));
        }
        $this->done($back, 'Unit limits saved.');
    }
}

/** The course kinds (from Courses), without loading that controller. */
class Courses_kinds
{
    public static function get()
    {
        return array('core' => 'Core', 'elective' => 'Elective', 'required' => 'Required', 'general' => 'General studies');
    }
}
